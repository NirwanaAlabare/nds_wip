<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat Undo tools sewing (output_modify_logs per batch_id).
 *
 * Arti baris log dalam satu batch :
 *  - before ada, after kosong  : baris dihapus  -> restore insert ulang dengan id asli
 *  - before ada, after ada     : baris diubah   -> restore kembalikan changed_fields
 *  - before kosong, after ada  : baris dibuat   -> restore hapus lagi (mis. output_undo)
 * Batch yang sudah direstore ditandai satu baris log action_type 'restore'.
 */
class UndoHistoryService
{
    const UNDO_ACTIONS = ["undo", "delete"];

    // Label tool => output_modify_logs.type
    const TOOLS = [
        "Modify Output" => ["rft", "defect", "rework", "reject"],
        "Undo Output (QR)" => ["rft_qr", "defect_qr", "rework_qr", "reject_qr", "undo_packing_return"],
        "Modify Defect In Out" => ["defect_in", "defect_out"],
        "Undo Defect In Out (QR)" => ["defect_in_out_qr"],
        "Modify Secondary In Out" => ["secondary_wip", "secondary_rft", "secondary_defect", "secondary_rework", "secondary_reject"],
        "Undo Secondary In (QR)" => ["secondary_in_qr"],
        "Modify Reject In Out" => ["reject_in", "reject_out", "reject_reworked"],
        "Undo Reject In Out (QR)" => ["undo_reject_qr"],
        "Hapus Packing PO" => ["packing_po_delete"],
        "Hapus Inject Mutasi Sewing" => ["inject_mutasi_sewing"],
    ];

    // Tabel yang boleh direstore => label
    const TABLES = [
        "output_rfts" => "RFT",
        "output_rfts_packing" => "RFT Finishing",
        "output_rfts_packing_po" => "Packing PO",
        "output_defects" => "Defect",
        "output_defects_packing" => "Defect Finishing",
        "output_reworks" => "Rework",
        "output_reworks_packing" => "Rework Finishing",
        "output_rejects" => "Reject",
        "output_rejects_packing" => "Reject Finishing",
        "output_gudang_stok" => "Gudang Stok",
        "output_defect_in_out" => "Defect In Out",
        "output_secondary_in" => "Secondary In",
        "output_secondary_out" => "Secondary Out",
        "output_secondary_out_defect" => "Secondary Out Defect",
        "output_secondary_out_reject" => "Secondary Out Reject",
        "output_reject_in" => "Reject In",
        "output_reject_in_detail" => "Reject In Detail",
        "output_reject_in_detail_position" => "Reject In Posisi",
        "output_reject_out" => "Reject Out",
        "output_reject_out_detail" => "Reject Out Detail",
        "output_rfts_packing_po_return" => "Return Packing",
        "output_defect_packing_po_return" => "Defect Return",
        "output_reject_packing_po_return" => "Reject Return",
        "inject_mutasi_sewing" => "Inject Mutasi",
        "output_undo" => "Data Undo",
        "output_undo_packing" => "Data Undo",
        "output_undo_packing_po" => "Data Undo",
        "output_undo_packing_po_return" => "Data Undo",
        "output_undo_gudang_stok" => "Data Undo",
    ];

    // Satu kode numbering hanya boleh ada di satu alur output
    const KODE_FAMILIES = [
        ["output_rfts", "output_defects", "output_rejects"],
        ["output_rfts_packing", "output_defects_packing", "output_rejects_packing"],
    ];

    // Tabel lain : kode boleh berulang jika kolom ini berbeda (null = tidak boleh berulang)
    const KODE_SCOPES = [
        "output_rfts_packing_po" => "department",
        "output_defect_in_out" => "output_type",
        "output_reject_in" => "output_type",
        "output_rfts_packing_po_return" => null,
        "output_secondary_in" => "secondary_id",
        "output_gudang_stok" => null,
    ];

    // Data tanpa kode (manual) : sumber yang sama tidak boleh diproses dua kali
    const SOURCE_KEYS = [
        "output_secondary_in" => ["rft_id", "secondary_id"],
        "output_secondary_out" => ["secondary_in_id"],
        "output_reject_in" => ["reject_id", "output_type"],
        "output_reject_out_detail" => ["reject_in_id"],
        "output_defect_in_out" => ["defect_id", "output_type"],
    ];

    const PARENTS = [
        "output_rfts" => ["rework_id" => "output_reworks"],
        "output_rfts_packing" => ["rework_id" => "output_reworks_packing"],
        "output_reworks" => ["defect_id" => "output_defects"],
        "output_reworks_packing" => ["defect_id" => "output_defects_packing"],
        "output_rejects" => ["defect_id" => "output_defects"],
        "output_rejects_packing" => ["defect_id" => "output_defects_packing"],
        "output_gudang_stok" => ["packing_po_id" => "output_rfts_packing_po", "reject_out_id" => "output_reject_out_detail"],
        "output_secondary_in" => ["rft_id" => "output_rfts"],
        "output_secondary_out" => ["secondary_in_id" => "output_secondary_in"],
        "output_secondary_out_defect" => ["secondary_out_id" => "output_secondary_out"],
        "output_secondary_out_reject" => ["secondary_out_id" => "output_secondary_out"],
        "output_reject_in_detail" => ["reject_in_id" => "output_reject_in"],
        "output_reject_in_detail_position" => ["reject_in_detail_id" => "output_reject_in_detail"],
        "output_reject_out_detail" => ["reject_in_id" => "output_reject_in", "reject_out_id" => "output_reject_out"],
        "output_defect_packing_po_return" => ["output_rfts_packing_po_return_id" => "output_rfts_packing_po_return"],
        "output_reject_packing_po_return" => ["output_rfts_packing_po_return_id" => "output_rfts_packing_po_return", "defect_return_id" => "output_defect_packing_po_return"],
    ];

    // Induk defect / reject in out tergantung output_type
    const TYPED_PARENTS = [
        "output_defect_in_out" => ["defect_id", [
            "qc" => "output_defects",
            "packing" => "output_defects_packing",
            "finishing_proses" => "output_secondary_out_defect",
            "qc_fns_pck_return" => "output_defect_packing_po_return",
        ]],
        "output_reject_in" => ["reject_id", [
            "qc" => "output_rejects",
            "packing" => "output_rejects_packing",
            "finishing_proses" => "output_secondary_out_reject",
            "qc_fns_pck_return" => "output_reject_packing_po_return",
        ]],
    ];

    const PLAN_TABLES = [
        "output_rfts", "output_rfts_packing", "output_rfts_packing_po",
        "output_defects", "output_defects_packing",
        "output_rejects", "output_rejects_packing",
        "output_rfts_packing_po_return", "output_defect_packing_po_return", "output_reject_packing_po_return",
    ];

    const CHUNK = 500;

    private static $hasBatchColumn = null;

    // Migration batch_id belum tentu sudah dijalankan, tools lain harus tetap jalan
    public static function hasBatchColumn()
    {
        return self::$hasBatchColumn ??= Schema::connection("mysql_sb")->hasColumn("output_modify_logs", "batch_id");
    }

    private function db()
    {
        return DB::connection("mysql_sb");
    }

    private static function isUndoTable($table)
    {
        return strpos($table, "output_undo") === 0;
    }

    private static function key($table)
    {
        return $table == "inject_mutasi_sewing" ? "no" : "id";
    }

    // null dan string kosong dianggap sama
    private static function same($a, $b)
    {
        return (string) $a === (string) $b;
    }

    // PDO mengirim float dengan 14 digit saja (koordinat defect / reject terpotong), kirim sebagai teks utuh
    private static function exactFloats($row)
    {
        return array_map(fn ($value) => is_float($value) ? json_encode($value) : $value, $row);
    }

    private function whereInChunk($table, $column, $values, $select = ["*"])
    {
        return collect($values)->filter(fn ($value) => $value !== null && $value !== "")->unique()->chunk(self::CHUNK)
            ->flatMap(fn ($chunk) => $this->db()->table($table)->whereIn($column, $chunk->values()->all())->get($select))
            ->values();
    }

    /* ---------------------------------------------------------------- LIST */

    public function list($filter, $start = 0, $length = 25)
    {
        $types = self::TOOLS[$filter["tool"] ?? ""] ?? null;

        $query = $this->db()->table("output_modify_logs")
            ->whereNotNull("batch_id")
            ->whereIn("action_type", self::UNDO_ACTIONS)
            ->where("modified_at", ">=", $filter["tgl_awal"]." 00:00:00")
            ->where("modified_at", "<=", $filter["tgl_akhir"]." 23:59:59")
            ->when($types, fn ($q) => $q->whereIn("type", $types))
            ->when($filter["kode_numbering"] ?? null, fn ($q, $kode) => $q->where("before_data", "like", '%"kode_numbering":"'.addcslashes($kode, '%_\\').'%'));

        $total = (clone $query)->distinct()->count("batch_id");
        $batchIds = $query->selectRaw("batch_id, max(id) as last_id")->groupBy("batch_id")->orderByDesc("last_id")
            ->offset(max(0, (int) $start))->limit(min(100, max(1, (int) $length)))->get()->pluck("batch_id");

        $logs = $this->db()->table("output_modify_logs")->whereIn("batch_id", $batchIds)->orderBy("id")->get()->groupBy("batch_id");
        $users = DB::table("users")->whereIn("id", $logs->flatten(1)->pluck("modified_by")->unique()->values())->pluck("username", "id");
        $soDetIds = $logs->map(fn ($rows) => $this->soDetIds($rows));

        $soDets = $this->db()->table("so_det")
            ->leftJoin("so", "so.id", "=", "so_det.id_so")
            ->leftJoin("act_costing", "act_costing.id", "=", "so.id_cost")
            ->whereIn("so_det.id", $soDetIds->flatten()->unique()->values())
            ->get(["so_det.id", "act_costing.kpno as ws", "act_costing.styleno as style", "so_det.color", "so_det.size"])->keyBy("id");

        $data = $batchIds->map(function ($batchId) use ($logs, $users, $soDetIds, $soDets) {
            $rows = $logs[$batchId];
            $undo = $rows->whereIn("action_type", self::UNDO_ACTIONS)->values();
            $restore = $rows->firstWhere("action_type", "restore");
            $orders = collect($soDetIds[$batchId])->map(fn ($id) => $soDets[$id] ?? null)->filter();
            $kode = $undo->map(fn ($row) => json_decode($row->before_data)->kode_numbering ?? null);

            return [
                "batch_id" => $batchId,
                "undo_at" => $undo->last()->modified_at,
                "tool" => $this->toolLabel($undo->first()->type),
                "department" => $this->departmentLabel($undo->first()->dept),
                "isi" => $this->summary($undo),
                "kode_numbering" => $this->shorten($kode),
                "ws" => $this->shorten($orders->pluck("ws")),
                "style" => $this->shorten($orders->pluck("style")),
                "color" => $this->shorten($orders->pluck("color")),
                "size" => $this->shorten($orders->pluck("size")),
                "undo_by" => $users[$undo->first()->modified_by] ?? "-",
                "status" => $restore ? "restored" : ($this->restoredElsewhere($rows) ? "elsewhere" : "undo"),
                "restored_at" => $restore->modified_at ?? null,
                "restored_by" => $restore ? ($users[$restore->modified_by] ?? "-") : null,
            ];
        });

        return ["total" => $total, "data" => $data->values()->all()];
    }

    private function toolLabel($type)
    {
        foreach (self::TOOLS as $label => $types) {
            if (in_array($type, $types)) {
                return $label;
            }
        }

        return $type;
    }

    private function departmentLabel($dept)
    {
        return [
            "qc" => "QC",
            "" => "QC",
            "packing" => "Finishing",
            "_packing" => "Finishing",
            "_packing_po" => "Packing",
            "finishing_proses" => "Finishing Proses",
            "secondary" => "Secondary",
            "qc_fns_pck_return" => "QC Fns Pck Retur",
        ][(string) $dept] ?? $dept;
    }

    // Contoh : "3 Rework dihapus, 3 RFT dihapus, 3 Defect diubah"
    private function summary($undo)
    {
        return $undo->filter(fn ($row) => !self::isUndoTable($row->table_name))
            ->groupBy(fn ($row) => $row->table_name."|".($row->after_data ? "diubah" : "dihapus"))
            ->map(function ($rows, $key) {
                [$table, $verb] = explode("|", $key);

                return $rows->count()." ".(self::TABLES[$table] ?? $table)." ".$verb;
            })->implode(", ");
    }

    private function shorten($values, $max = 3)
    {
        $values = $values->filter(fn ($value) => $value !== null && $value !== "")->unique()->values();

        return $values->take($max)->implode(", ").($values->count() > $max ? " +".($values->count() - $max)." lainnya" : "");
    }

    // Baris output_undo yang dibuat saat undo sudah hilang = sudah direstore di List Output Undo / Undo Output
    private function restoredElsewhere($rows)
    {
        $inserted = $rows->where("action_type", "insert")
            ->filter(fn ($row) => self::isUndoTable($row->table_name) && isset(self::TABLES[$row->table_name]))
            ->groupBy("table_name");

        foreach ($inserted as $table => $undoRows) {
            $ids = $undoRows->pluck("record_id")->unique();

            if ($this->whereInChunk($table, "id", $ids, ["id"])->count() < $ids->count()) {
                return true;
            }
        }

        return false;
    }

    // Size order dari baris log, atau dari data sumbernya untuk tabel yang tidak menyimpan so_det_id
    private function soDetIds($rows)
    {
        $ids = [];
        $refs = [];

        foreach ($rows as $row) {
            $data = json_decode($row->before_data);

            if (!$data || self::isUndoTable($row->table_name)) {
                continue;
            }

            if (!empty($data->so_det_id)) {
                $ids[] = $data->so_det_id;
            } else if ($row->table_name == "output_secondary_in") {
                $refs["output_rfts"][] = $data->rft_id;
            } else if ($row->table_name == "output_secondary_out") {
                $refs["output_secondary_in"][] = $data->secondary_in_id;
            } else if ($row->table_name == "output_reject_out_detail") {
                $refs["output_reject_in"][] = $data->reject_in_id;
            } else if ($row->table_name == "output_defect_in_out" && isset(self::TYPED_PARENTS["output_defect_in_out"][1][$data->output_type])) {
                $refs[self::TYPED_PARENTS["output_defect_in_out"][1][$data->output_type]][] = $data->defect_id;
            }
        }

        // Urutan penting : secondary out defect -> secondary out -> secondary in -> rft
        $chain = [
            "output_secondary_out_defect" => ["secondary_out_id", "output_secondary_out"],
            "output_secondary_out" => ["secondary_in_id", "output_secondary_in"],
            "output_secondary_in" => ["rft_id", "output_rfts"],
        ];

        foreach ($chain as $table => [$column, $parent]) {
            if (!empty($refs[$table])) {
                $refs[$parent] = array_merge($refs[$parent] ?? [], $this->whereInChunk($table, "id", $refs[$table], [$column])->pluck($column)->all());
                unset($refs[$table]);
            }
        }

        foreach ($refs as $table => $parentIds) {
            $ids = array_merge($ids, $this->whereInChunk($table, "id", $parentIds, ["so_det_id"])->pluck("so_det_id")->all());
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /* ------------------------------------------------------------- RESTORE */

    // Semua baris dalam batch direstore, atau tidak sama sekali
    public function restore($batchId)
    {
        try {
            return $this->db()->transaction(fn () => $this->restoreBatch($batchId));
        } catch (UndoRestoreException $e) {
            return ["status" => 400, "message" => $e->getMessage()];
        } catch (QueryException $e) {
            Log::error("Restore Riwayat Undo ".$batchId." error: ".$e->getMessage());

            // Bentrok unique key : kode sudah dipakai lagi
            if (($e->errorInfo[0] ?? null) == "23000") {
                return ["status" => 400, "message" => "Data tidak dapat direstore karena kode numbering / data sumbernya sudah dipakai lagi setelah di-undo."];
            }

            return ["status" => 500, "message" => "Terjadi kesalahan sistem, tidak ada data yang diubah."];
        }
    }

    private function restoreBatch($batchId)
    {
        $logs = $this->db()->table("output_modify_logs")->where("batch_id", $batchId)->orderBy("id")->lockForUpdate()->get();
        $undoLogs = $logs->whereIn("action_type", self::UNDO_ACTIONS)->values();

        if (!$batchId || $undoLogs->isEmpty()) {
            throw new UndoRestoreException("Riwayat undo tidak ditemukan.");
        }

        if ($logs->contains("action_type", "restore")) {
            throw new UndoRestoreException("Undo ini sudah direstore.");
        }

        $inserted = $deleted = $changed = [];

        foreach ($logs as $log) {
            $before = json_decode($log->before_data, true);
            $after = json_decode($log->after_data ?? "", true);

            if (!isset(self::TABLES[$log->table_name]) || (!$before && !$after)) {
                throw new UndoRestoreException("Log undo ".$log->table_name." ID ".$log->record_id." tidak lengkap, data tidak dapat direstore.");
            }

            if (!$before) {
                $inserted[$log->table_name][$log->record_id] = $after;
            } else if (!$after) {
                $deleted[$log->table_name][$log->record_id] = $before;
            } else {
                $changed[$log->table_name][$log->record_id][] = ["before" => $before, "fields" => json_decode($log->changed_fields, true) ?: []];
            }
        }

        // Id baris yang termasuk batch ini per tabel
        $batchRows = $logs->groupBy("table_name")->map(fn ($rows) => $rows->pluck("record_id")->flip()->all())->all();

        $this->checkNewerUndo($logs);
        $this->checkClosing($deleted, $changed);
        $this->checkMasterPlan($deleted);

        $this->deleteInserted($inserted, $batchRows);
        $this->checkConflict($deleted, $batchRows);
        $this->insertDeleted($deleted);
        $this->revertChanged($changed);
        $this->checkParents($deleted);

        $first = $undoLogs->first();

        $this->db()->table("output_modify_logs")->insert([
            "batch_id" => $batchId,
            "type" => $first->type,
            "action_type" => "restore",
            "table_name" => $first->table_name,
            "dept" => $first->dept,
            "modified_by" => Auth::user()->id,
            "modified_at" => Carbon::now(),
            "created_at" => Carbon::now(),
            "updated_at" => Carbon::now(),
        ]);

        return ["status" => 200, "message" => "Undo berhasil direstore (".$this->summary($undoLogs).")."];
    }

    // Baris yang sama di-undo lagi setelah batch ini : yang terbaru harus direstore dulu
    private function checkNewerUndo($logs)
    {
        foreach ($logs->filter(fn ($log) => !self::isUndoTable($log->table_name))->groupBy("table_name") as $table => $rows) {
            foreach ($rows->pluck("record_id")->unique()->chunk(self::CHUNK) as $ids) {
                $newer = $this->db()->table("output_modify_logs as newer")
                    ->where("newer.id", ">", $logs->last()->id)
                    ->where("newer.table_name", $table)
                    ->whereIn("newer.record_id", $ids->values()->all())
                    ->whereIn("newer.action_type", self::UNDO_ACTIONS)
                    ->whereNotNull("newer.batch_id")
                    ->whereNotExists(function ($q) {
                        $q->selectRaw("1")->from("output_modify_logs as restored")
                            ->whereColumn("restored.batch_id", "newer.batch_id")
                            ->where("restored.action_type", "restore");
                    })
                    ->first(["newer.type", "newer.modified_at"]);

                if ($newer) {
                    throw new UndoRestoreException("Data yang sama di-undo lagi pada ".$newer->modified_at." (".$this->toolLabel($newer->type)."). Restore undo yang lebih baru terlebih dahulu.");
                }
            }
        }
    }

    private function checkClosing($deleted, $changed)
    {
        $dates = [];

        foreach ($deleted as $table => $rows) {
            if (!self::isUndoTable($table)) {
                foreach ($rows as $row) {
                    array_push($dates, $row["created_at"] ?? null, $row["reworked_at"] ?? null);
                }
            }
        }

        // Baris yang hanya berubah status : yang kembali adalah tanggal prosesnya, bukan tanggal baris dibuat
        foreach ($changed as $table => $records) {
            foreach ($records as $changes) {
                $row = $changes[0]["before"];
                $dates[] = $row["reworked_at"] ?? ($table == "output_defect_in_out" ? $row["updated_at"] ?? null : null);
            }
        }

        foreach (array_unique(array_map(fn ($date) => substr($date, 0, 10), array_filter($dates))) as $date) {
            if (checkClosingDate($date)) {
                throw new UndoRestoreException("Data tidak dapat direstore karena periode tanggal ".$date." sudah ditutup.");
            }
        }
    }

    // Sama dengan restore di List Output Undo : plan cancel, atau WS & warna plan sudah diubah
    private function checkMasterPlan($deleted)
    {
        $rows = collect($deleted)->only(self::PLAN_TABLES)->flatMap(fn ($rows) => array_values($rows))
            ->filter(fn ($row) => !empty($row["master_plan_id"]))
            ->unique(fn ($row) => $row["master_plan_id"]."|".($row["so_det_id"] ?? ""));

        $plans = $this->whereInChunk("master_plan", "id", $rows->pluck("master_plan_id"), ["id", "id_ws", "color", "cancel"])->keyBy("id");
        $soDets = $rows->pluck("so_det_id")->filter()->unique()->chunk(self::CHUNK)->flatMap(
            fn ($ids) => $this->db()->table("so_det")->join("so", "so.id", "=", "so_det.id_so")
                ->whereIn("so_det.id", $ids->values()->all())
                ->get(["so_det.id", "so_det.color", "so.id_cost"])
        )->keyBy("id");

        foreach ($rows as $row) {
            $plan = $plans[$row["master_plan_id"]] ?? null;

            if (!$plan) {
                continue;
            }

            if ($plan->cancel == "Y") {
                throw new UndoRestoreException("Data tidak dapat direstore karena master plan sudah di-cancel.");
            }

            if (empty($row["so_det_id"])) {
                continue;
            }

            $soDet = $soDets[$row["so_det_id"]] ?? null;

            if (!$soDet || $soDet->id_cost != $plan->id_ws || mb_strtolower(trim($soDet->color)) !== mb_strtolower(trim($plan->color))) {
                throw new UndoRestoreException("Data tidak dapat direstore karena WS/warna master plan tidak sesuai dengan output (master plan kemungkinan sudah diubah).");
            }
        }
    }

    // Baris yang dibuat saat undo (output_undo, atau reject yang dikembalikan oleh undo reject in)
    private function deleteInserted($inserted, $batchRows)
    {
        foreach ($inserted as $table => $rows) {
            $current = $this->whereInChunk($table, "id", array_keys($rows))->keyBy("id");

            foreach ($rows as $id => $after) {
                if (!isset($current[$id])) {
                    throw new UndoRestoreException(self::isUndoTable($table)
                        ? "Undo ini (atau sebagian datanya) sudah direstore lewat halaman lain. Jika masih ada sisanya, restore dari List Output Undo / List Undo Packing PO."
                        : self::TABLES[$table]." ID ".$id." sudah tidak ada, data tidak dapat direstore.");
                }

                if (self::isUndoTable($table)) {
                    continue;
                }

                foreach ($after as $field => $value) {
                    if (property_exists($current[$id], $field) && !self::same($current[$id]->$field, $value)) {
                        throw new UndoRestoreException(self::TABLES[$table]." ID ".$id." sudah berubah setelah di-undo, data tidak dapat direstore.");
                    }
                }
            }

            // Reject yang dikembalikan sudah diterima lagi di Reject In
            foreach (self::TYPED_PARENTS as $child => [$column, $parents]) {
                foreach (array_keys($parents, $table) as $outputType) {
                    $used = $this->whereInChunk($child, $column, array_keys($rows))
                        ->first(fn ($row) => $row->output_type == $outputType && !isset($batchRows[$child][$row->id]));

                    if ($used) {
                        throw new UndoRestoreException(self::TABLES[$table]." ID ".$used->$column." sudah masuk ".self::TABLES[$child].". Undo data tersebut terlebih dahulu.");
                    }
                }
            }

            foreach (array_chunk(array_keys($rows), self::CHUNK) as $ids) {
                $this->db()->table($table)->whereIn("id", $ids)->delete();
            }
        }
    }

    private function checkConflict($deleted, $batchRows)
    {
        foreach ($deleted as $table => $rows) {
            $key = self::key($table);
            $exists = $this->whereInChunk($table, $key, array_keys($rows), [$key])->first();

            if ($exists) {
                throw new UndoRestoreException(self::TABLES[$table]." ID ".$exists->$key." sudah ada lagi (kemungkinan sudah direstore lewat halaman lain).");
            }

            if (!self::isUndoTable($table)) {
                $this->checkKodeConflict($table, $rows, $batchRows);
                $this->checkSourceConflict($table, $rows, $batchRows);
            }
        }
    }

    // Kode sudah di-input ulang setelah di-undo
    private function checkKodeConflict($table, $rows, $batchRows)
    {
        $kodeRows = collect($rows)->filter(fn ($row) => !empty($row["kode_numbering"]))->groupBy("kode_numbering");
        $family = collect(self::KODE_FAMILIES)->first(fn ($tables) => in_array($table, $tables));

        if ($kodeRows->isEmpty() || (!$family && !array_key_exists($table, self::KODE_SCOPES))) {
            return;
        }

        $scope = $family ? null : self::KODE_SCOPES[$table];

        foreach ($family ?: [$table] as $target) {
            $used = $this->whereInChunk($target, "kode_numbering", $kodeRows->keys()->map(fn ($kode) => (string) $kode), array_filter(["id", "kode_numbering", $scope]))
                ->first(fn ($row) => !isset($batchRows[$target][$row->id])
                    && (!$scope || $kodeRows->get($row->kode_numbering, collect())->contains(fn ($deletedRow) => self::same($deletedRow[$scope] ?? null, $row->$scope))));

            if ($used) {
                throw new UndoRestoreException("Kode ".$used->kode_numbering." sudah di-input ulang (".self::TABLES[$target].") setelah di-undo, data tidak dapat direstore.");
            }
        }
    }

    // Data manual : sumbernya sudah diproses ulang
    private function checkSourceConflict($table, $rows, $batchRows)
    {
        if (!isset(self::SOURCE_KEYS[$table])) {
            return;
        }

        $keys = self::SOURCE_KEYS[$table];
        $source = fn ($row) => implode("|", array_map(fn ($key) => $row[$key] ?? "", $keys));
        $sources = collect($rows)->filter(fn ($row) => !empty($row[$keys[0]]))->keyBy($source);

        $used = $this->whereInChunk($table, $keys[0], $sources->pluck($keys[0]), array_merge(["id"], $keys))
            ->first(fn ($row) => !isset($batchRows[$table][$row->id]) && $sources->has($source((array) $row)));

        if ($used) {
            throw new UndoRestoreException("Data sumbernya sudah diproses ulang (".self::TABLES[$table]." ID ".$used->id.") setelah di-undo, data tidak dapat direstore.");
        }
    }

    private function insertDeleted($deleted)
    {
        foreach ($deleted as $table => $rows) {
            foreach (array_chunk(array_values($rows), 200) as $chunk) {
                $this->db()->table($table)->insert(array_map([self::class, 'exactFloats'], $chunk));
            }
        }
    }

    private function revertChanged($changed)
    {
        foreach ($changed as $table => $records) {
            $key = self::key($table);
            $current = $this->whereInChunk($table, $key, array_keys($records))->keyBy($key);
            $updates = [];

            foreach ($records as $id => $changes) {
                if (!isset($current[$id])) {
                    throw new UndoRestoreException(self::TABLES[$table]." ID ".$id." sudah tidak ada, data tidak dapat direstore.");
                }

                $row = (array) $current[$id];
                $update = [];

                foreach (array_reverse($changes) as $change) {
                    foreach ($change["fields"] as $field => $value) {
                        if (!self::same($row[$field] ?? null, $value["after"])) {
                            throw new UndoRestoreException(self::TABLES[$table]." ID ".$id." sudah berubah setelah di-undo (".$field." : ".($row[$field] ?? "kosong")."), data tidak dapat direstore.");
                        }

                        $row[$field] = $update[$field] = $value["before"];
                    }
                }

                if ($update) {
                    $updates[json_encode($update)][] = $id;
                }
            }

            foreach ($updates as $update => $ids) {
                foreach (array_chunk($ids, self::CHUNK) as $chunk) {
                    $this->db()->table($table)->whereIn($key, $chunk)->update(self::exactFloats(json_decode($update, true)));
                }
            }
        }
    }

    // Baris yang kembali harus tetap punya induk (mis. secondary out tanpa secondary in)
    private function checkParents($deleted)
    {
        foreach ($deleted as $table => $rows) {
            $needs = [];

            foreach (self::PARENTS[$table] ?? [] as $column => $parent) {
                $needs[$parent] = array_column($rows, $column);
            }

            if (isset(self::TYPED_PARENTS[$table])) {
                [$column, $parents] = self::TYPED_PARENTS[$table];

                foreach ($rows as $row) {
                    // Reject in 'reworked' : reject asalnya memang sudah di-undo
                    $isReworkedReject = $table == "output_reject_in" && ($row["status"] ?? null) == "reworked";

                    if (isset($parents[$row["output_type"] ?? ""]) && !$isReworkedReject) {
                        $needs[$parents[$row["output_type"]]][] = $row[$column] ?? null;
                    }
                }
            }

            foreach ($needs as $parent => $ids) {
                $ids = array_unique(array_filter($ids));
                $missing = array_diff($ids, $this->whereInChunk($parent, "id", $ids, ["id"])->pluck("id")->all());

                if (count($missing) > 0) {
                    throw new UndoRestoreException("Data asalnya (".self::TABLES[$parent]." ID ".reset($missing).") sudah tidak ada. Restore undo data tersebut terlebih dahulu.");
                }
            }
        }
    }
}
