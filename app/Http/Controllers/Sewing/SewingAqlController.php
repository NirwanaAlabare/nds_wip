<?php

namespace App\Http\Controllers\Sewing;

use App\Http\Controllers\Controller;
use App\Models\ActivityLogHistory;
use App\Models\SignalBit\MasterPlan;
use App\Models\SignalBit\OutputAql;
use App\Models\SignalBit\OutputAqlMaster;
use App\Models\SignalBit\UserLine;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;
use DB;

class SewingAqlController extends Controller
{
    /**
     * Daftar AQL per line per tanggal.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $aql = OutputAql::selectRaw("output_aql.*, userpassword.username as line_name")->
                leftJoin("userpassword", "userpassword.line_id", "=", "output_aql.line_id")->
                when($request->from, fn ($query) => $query->where("output_aql.tanggal", ">=", $request->from))->
                when($request->to, fn ($query) => $query->where("output_aql.tanggal", "<=", $request->to))->
                when($request->line_id, fn ($query) => $query->where("output_aql.line_id", $request->line_id))->
                orderBy("output_aql.tanggal", "desc")->
                orderBy("output_aql.line_id", "asc");

            $masters = OutputAqlMaster::with("details")->get();

            return DataTables::eloquent($aql)->
                addColumn("tarif", function ($row) use ($masters) {
                    $master = $masters->first(fn ($master) => $master->isActiveAt($row->tanggal));
                    $tier = $master ? $master->tierFor($row->defect_rate) : null;

                    return [
                        "master" => (bool) $master,
                        "pay_rate" => $tier ? $tier->pay_rate : null,
                        "pay_amount" => $tier ? $tier->pay_amount : null,
                    ];
                })->
                // "Line 01" di tampilan = "line_01" di database
                filterColumn("line_name", fn ($query, $keyword) => $query->where("userpassword.username", "like", "%".str_replace(" ", "_", $keyword)."%"))->
                toJson();
        }

        $lines = $this->activeLines()->get();

        return view("sewing.aql.aql", ["page" => "dashboard-sewing-eff", "subPageGroup" => "sewing-master", "subPage" => "master-aql", "containerFluid" => true, "lines" => $lines]);
    }

    /**
     * Line yang diisi untuk satu tanggal beserta AQL yang sudah ada.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function lines(Request $request)
    {
        $request->validate(["tanggal" => "required|date_format:Y-m-d"]);

        $aql = OutputAql::where("tanggal", $request->tanggal)->pluck("defect_rate", "line_id");
        $plan = MasterPlan::where("tgl_plan", $request->tanggal)->where("cancel", "N")->distinct()->pluck("sewing_line");

        // Line yang punya plan di tanggal itu, kalau belum ada plan tampilkan semua line
        $lines = $this->activeLines()->
            when(
                $plan->isNotEmpty(),
                fn ($query) => $query->whereIn('username', $plan),
                fn ($query) => $query->where('username', 'like', 'line_%')->where("username", "not like", '%sample%')
            )->
            get()->
            concat(UserLine::select("line_id", "username")->whereIn("line_id", $aql->keys())->get())->
            unique("line_id")->
            sortBy("line_id")->
            values()->
            map(fn ($line) => [
                "line_id" => $line->line_id,
                "line_name" => $line->username,
                "defect_rate" => $aql->get($line->line_id),
            ]);

        return response()->json(["status" => 200, "data" => $lines, "histories" => $this->aqlHistories($request->tanggal)]);
    }

    /**
     * Riwayat AQL satu line di satu tanggal.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function history(Request $request)
    {
        $request->validate(["tanggal" => "required|date_format:Y-m-d", "line_id" => "required|integer"]);

        return response()->json(["status" => 200, "data" => $this->aqlHistories($request->tanggal, $request->line_id)]);
    }

    /**
     * Simpan AQL. Halaman hanya mengirim line yang berubah; isian yang dikosongkan berarti dihapus.
     *
     * @return array
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "tanggal" => "required|date_format:Y-m-d|before_or_equal:today",
            "user" => "required|string|max:255",
            "defect_rate" => "required|array|min:1",
        ], [
            "tanggal.required" => "Isi tanggal dulu",
            "tanggal.before_or_equal" => "Tanggal tidak boleh lebih dari hari ini",
            "user.required" => "Isi nama user dulu",
            "defect_rate.required" => "Belum ada yang diisi atau diubah",
        ]);

        if ($validator->fails()) {
            return $this->failed($validator->errors()->first());
        }

        $lines = UserLine::where("Groupp", "SEWING")->whereIn("line_id", array_keys($request->defect_rate))->pluck("username", "line_id");

        $rates = [];
        foreach ($request->defect_rate as $lineId => $value) {
            if (!$lines->has($lineId)) {
                return $this->failed("Line tidak ditemukan");
            }

            $rate = $this->toNumber($value);

            if ($rate === false || $rate > 100) {
                return $this->failed("Belum disimpan. Isi ".$this->lineLabel($lines[$lineId])." dengan angka 0 sampai 100");
            }

            $rates[$lineId] = $rate;
        }

        [$saved, $deleted] = $this->historyTransaction(function () use ($request, $rates) {
            $batch = (string) Str::uuid();
            $existing = OutputAql::where("tanggal", $request->tanggal)->whereIn("line_id", array_keys($rates))->lockForUpdate()->get()->keyBy("line_id");
            $saved = 0;
            $deleted = 0;

            foreach ($rates as $lineId => $rate) {
                $aql = $existing->get($lineId);

                if ($rate === null) {
                    if ($aql) {
                        $aql->delete();
                        $this->logAql("dihapus", $request->tanggal, $lineId, $aql->defect_rate, null, $request->user);
                        $deleted++;
                    }

                    continue;
                }

                $oldRate = $aql ? (float) $aql->defect_rate : null;

                if ($aql) {
                    $aql->update([
                        "defect_rate" => $rate,
                        "batch" => $batch,
                        "user" => $request->user,
                    ]);
                } else {
                    OutputAql::create([
                        "tanggal" => $request->tanggal,
                        "line_id" => $lineId,
                        "defect_rate" => $rate,
                        "batch" => $batch,
                        "user" => $request->user,
                        "created_by" => Auth::user()->id,
                        "created_by_username" => Auth::user()->username,
                    ]);
                }

                if ($oldRate !== $rate) {
                    $this->logAql($aql ? "diubah" : "diisi", $request->tanggal, $lineId, $oldRate, $rate, $request->user);
                }

                $saved++;
            }

            return [$saved, $deleted];
        });

        return array(
            'status' => 300,
            'message' => 'AQL '.$this->dateLabel($request->tanggal).': '.$saved.' line tersimpan'.($deleted > 0 ? ', '.$deleted.' line dihapus' : ''),
            'redirect' => '',
            'table' => 'datatable-aql',
            'additional' => [],
        );
    }

    public function destroy(Request $request, $id)
    {
        if (!$request->user) {
            return $this->failed("Isi nama user dulu");
        }

        $destroyAql = $this->historyTransaction(function () use ($request, $id) {
            $aql = OutputAql::where("id", $id)->lockForUpdate()->first();

            if (!$aql) {
                return false;
            }

            $this->logAql("dihapus", $aql->tanggal, $aql->line_id, $aql->defect_rate, null, $request->user);

            return $aql->delete();
        });

        if ($destroyAql) {
            return array(
                'status' => 200,
                'message' => 'AQL berhasil dihapus',
                'redirect' => '',
                'table' => 'datatable-aql',
                'callback' => '',
                'additional' => [],
            );
        }

        return $this->failed("AQL gagal dihapus", "datatable-aql");
    }

    /**
     * Master AQL: tarif pembayaran menurut % defect per masa aktif.
     *
     * @return \Illuminate\Http\Response
     */
    public function master(Request $request)
    {
        if ($request->ajax()) {
            $masters = OutputAqlMaster::with("details")->orderBy("tanggal_awal", "desc")->get()->
                sortByDesc(fn ($master) => $master->isActive())->
                values();
            $histories = ActivityLogHistory::where("subject_type", "OutputAqlMaster")->
                whereIn("subject_id", $masters->map(fn ($master) => (string) $master->id))->
                orderBy("id", "desc")->
                get()->
                groupBy("subject_id");

            return DataTables::of($masters)->
                editColumn("is_active", fn ($master) => $master->isActive())->
                addColumn("histories", fn ($master) => $this->masterHistories($master, $histories->get($master->id, collect())))->
                toJson();
        }

        return view("sewing.aql.master-aql", ["page" => "dashboard-sewing-eff", "subPageGroup" => "sewing-master", "subPage" => "master-aql", "containerFluid" => true]);
    }

    public function storeMaster(Request $request)
    {
        return $this->saveMaster($request);
    }

    public function updateMaster(Request $request)
    {
        $master = OutputAqlMaster::find($request->id);

        if (!$master) {
            return $this->failed("Master AQL tidak ditemukan", "datatable-master-aql");
        }

        return $this->saveMaster($request, $master);
    }

    /**
     * Aktifkan / nonaktifkan master.
     *
     * @return array
     */
    public function toggleMaster(Request $request, $id)
    {
        if (!$request->user) {
            return $this->failed("Isi nama user dulu");
        }

        return $this->historyTransaction(function () use ($request, $id) {
            $masters = OutputAqlMaster::lockForUpdate()->get();
            $master = $masters->firstWhere("id", $id);

            if (!$master) {
                return $this->failed("Master AQL tidak ditemukan", "datatable-master-aql");
            }

            $activate = !$master->isActive();

            if ($activate) {
                $others = $masters->filter(fn ($other) => $other->id != $master->id && $other->isActive());
                $conflict = $this->findConflict($others, $master->tanggal_awal, $master->tanggal_akhir);

                if ($conflict) {
                    return $this->failed("Belum bisa diaktifkan. Masa aktifnya bentrok dengan master ".$this->periodLabel($conflict->tanggal_awal, $conflict->tanggal_akhir).". Nonaktifkan master itu atau ubah tanggalnya dulu");
                }
            }

            $master->update(["is_active" => $activate ? 1 : 0]);
            $this->logMaster($master, $activate ? "diaktifkan" : "dinonaktifkan", $activate ? "Diaktifkan" : "Dinonaktifkan", $request->user);

            return array(
                'status' => 200,
                'message' => 'Master '.$this->periodLabel($master->tanggal_awal, $master->tanggal_akhir).($activate ? ' diaktifkan' : ' dinonaktifkan'),
                'redirect' => '',
                'table' => 'datatable-master-aql',
                'additional' => [],
            );
        });
    }

    private function saveMaster(Request $request, $master = null)
    {
        $validator = Validator::make($request->all(), [
            "tanggal_awal" => "required|date_format:Y-m-d",
            "tanggal_akhir" => "nullable|date_format:Y-m-d|after_or_equal:tanggal_awal",
            "user" => "required|string|max:255",
            "rate_to" => "required|array|min:1",
            "pay_rate" => "required|array",
            "pay_amount" => "required|array",
        ], [
            "tanggal_awal.required" => "Isi tanggal mulai masa aktif",
            "tanggal_akhir.after_or_equal" => "Tanggal akhir harus sama atau setelah tanggal mulai",
            "user.required" => "Isi nama user dulu",
            "rate_to.required" => "Isi minimal 1 tingkat tarif",
        ]);

        if ($validator->fails()) {
            return $this->failed($validator->errors()->first());
        }

        $standard = [
            "defect_standard" => $this->toNumber($request->defect_standard),
            "defect_amount" => $this->toNumber(preg_replace('/[.\s]/', '', $request->defect_amount ?? '')),
        ];

        if (!is_float($standard["defect_standard"]) || $standard["defect_standard"] > 100) {
            return $this->failed("Isi batas defect dengan angka 0 sampai 100");
        }

        if (!is_float($standard["defect_amount"])) {
            return $this->failed("Isi charge dengan angka");
        }

        $tiers = [];
        $rateFrom = 0;
        foreach ($request->rate_to as $i => $value) {
            $rateTo = $this->toNumber($value);
            $payRate = $this->toNumber($request->pay_rate[$i] ?? null);
            $payAmount = $this->toNumber(preg_replace('/[.\s]/', '', $request->pay_amount[$i] ?? ''));

            if (!is_float($rateTo) || !is_float($payRate) || !is_float($payAmount)) {
                return $this->failed("Lengkapi semua batas AQL, % pembayaran, dan amount dengan angka");
            }

            if ($rateTo <= $rateFrom || $rateTo > 100) {
                return $this->failed("Batas AQL harus naik dari atas ke bawah, di antara 0% dan 100%");
            }

            $tiers[] = ["rate_from" => $rateFrom, "rate_to" => $rateTo, "pay_rate" => $payRate, "pay_amount" => $payAmount];
            $rateFrom = $rateTo;
        }

        return $this->historyTransaction(function () use ($request, $master, $standard, $tiers) {
            $awal = $request->tanggal_awal;
            $akhir = $request->tanggal_akhir ?: null;

            $changes = $master ? $this->masterChanges($master, $awal, $akhir, $standard, $tiers) : [];

            if ($master && count($changes) < 1) {
                return $this->failed("Tidak ada yang diubah");
            }

            $info = "";

            // Master nonaktif tidak dipakai, jadi tidak perlu dicek dengan master lain
            if (!$master || $master->isActive()) {
                // Dikunci supaya dua master tidak bisa disimpan bersamaan untuk tanggal yang sama
                $others = OutputAqlMaster::lockForUpdate()->get()->filter(fn ($other) => $other->isActive() && (!$master || $other->id != $master->id));

                // Master yang berlaku seterusnya otomatis berakhir sehari sebelum master ini mulai
                [$continuing, $others] = $others->partition(fn ($other) => !$other->tanggal_akhir && $other->tanggal_awal < $awal);

                $conflict = $this->findConflict($others, $awal, $akhir);

                if ($conflict) {
                    return $this->failed("Masa aktif bentrok dengan master ".$this->periodLabel($conflict->tanggal_awal, $conflict->tanggal_akhir).". Ubah tanggalnya atau nonaktifkan master itu dulu");
                }

                foreach ($continuing as $other) {
                    $other->update(["tanggal_akhir" => Carbon::parse($awal)->subDay()->format("Y-m-d")]);
                    $this->logMaster($other, "berakhir_otomatis", "Berakhir otomatis ".$this->dateLabel($other->tanggal_akhir)." karena ada master baru", $request->user);
                    $info = ". Master sebelumnya otomatis berakhir ".$this->dateLabel($other->tanggal_akhir);
                }
            }

            $creator = ["created_by" => Auth::user()->id, "created_by_username" => Auth::user()->username];
            $period = ["tanggal_awal" => $awal, "tanggal_akhir" => $akhir];
            $isNew = !$master;

            if ($isNew) {
                $master = OutputAqlMaster::create($period + $standard + ["is_active" => 1, "user" => $request->user] + $creator);
            } else {
                $master->update($period + $standard);
                $master->details()->delete();
            }

            foreach ($tiers as $tier) {
                $master->details()->create($tier + $creator);
            }

            $this->logMaster($master, $isNew ? "dibuat" : "diubah", $isNew ? "Dibuat" : "Diubah: ".implode("; ", $changes), $request->user, $period + $standard + ["tarif" => $tiers]);

            return array(
                'status' => 300,
                'message' => 'Master AQL berhasil disimpan'.$info,
                'redirect' => '',
                'table' => 'datatable-master-aql',
                'additional' => [],
            );
        });
    }

    private function findConflict($masters, $awal, $akhir)
    {
        return $masters->first(fn ($master) => $master->tanggal_awal <= ($akhir ?? "9999-12-31") && ($master->tanggal_akhir ?? "9999-12-31") >= $awal);
    }

    // Riwayat AQL dicatat per tanggal dan line, jadi tetap ada walaupun AQL-nya dihapus lalu diisi lagi
    private function logAql($activity, $tanggal, $lineId, $oldRate, $newRate, $user)
    {
        $keterangan = [
            "diisi" => fn () => "Diisi ".$this->percentLabel($newRate),
            "diubah" => fn () => "Diubah dari ".$this->percentLabel($oldRate)." menjadi ".$this->percentLabel($newRate),
            "dihapus" => fn () => "Dihapus, sebelumnya ".$this->percentLabel($oldRate),
        ][$activity]();

        logHistory($tanggal."|".$lineId, [
            "keterangan" => $keterangan,
            "user" => $user,
            "tanggal" => $tanggal,
            "line_id" => (int) $lineId,
            "defect_rate_lama" => $oldRate,
            "defect_rate" => $newRate,
        ], $activity, "OutputAql");
    }

    private function aqlHistories($tanggal, $lineId = null)
    {
        $histories = ActivityLogHistory::where("subject_type", "OutputAql")->
            where("subject_id", "like", $tanggal."|".($lineId ?? "%"))->
            orderBy("id", "desc")->
            get()->
            groupBy(fn ($history) => $history->properties["line_id"]);
        $aqls = OutputAql::where("tanggal", $tanggal)->when($lineId, fn ($query) => $query->where("line_id", $lineId))->get()->keyBy("line_id");
        $lines = UserLine::select("line_id", "username")->whereIn("line_id", $histories->keys()->merge($aqls->keys()))->orderBy("line_id", "asc")->get()->unique("line_id");

        return $lines->toBase()->
            flatMap(function ($line) use ($histories, $aqls) {
                $lineHistories = $histories->get($line->line_id, collect());
                $aql = $aqls->get($line->line_id);
                $rows = $this->historyRows($lineHistories);

                // AQL yang diisi sebelum riwayat dicatat
                if ($aql && !$lineHistories->contains("activity", "diisi")) {
                    $first = $lineHistories->last();

                    $rows->push([
                        "keterangan" => "Diisi ".$this->percentLabel($first ? $first->properties["defect_rate_lama"] : $aql->defect_rate),
                        // Kolom user ikut berganti saat AQL diubah
                        "user" => $aql->created_at == $aql->updated_at ? $aql->user : $aql->created_by_username,
                        "created_at" => $aql->created_at,
                    ]);
                }

                // Nama user diketik bebas dan langsung dipasang di halaman, jadi di-escape di sini
                return $rows->map(fn ($row) => ["line" => $this->lineLabel($line->username), "user" => e($row["user"])] + $row);
            })->
            sortByDesc(fn ($row) => (string) $row["created_at"])->
            values();
    }

    private function historyRows($histories)
    {
        return $histories->map(fn ($history) => [
            // Riwayat lama tersimpan dengan koma desimal, contoh 2,5%
            "keterangan" => preg_replace('/(\d),(\d+%)/', '$1.$2', $history->properties["keterangan"] ?? $history->activity),
            "user" => $history->properties["user"] ?? "-",
            "created_at" => $history->created_at,
        ])->toBase()->values();
    }

    // Riwayat master disimpan di activity_log_history
    private function logMaster($master, $activity, $keterangan, $user, array $data = [])
    {
        logHistory($master->id, ["keterangan" => $keterangan, "user" => $user] + $data, $activity, "OutputAqlMaster");
    }

    private function masterHistories($master, $histories)
    {
        $rows = $this->historyRows($histories);

        // Master yang dibuat sebelum riwayat dicatat
        if (!$histories->contains("activity", "dibuat")) {
            $rows->push(["keterangan" => "Dibuat", "user" => $master->user, "created_at" => $master->created_at]);
        }

        return $rows->toArray();
    }

    // Uraian perubahan untuk riwayat, kosong kalau tidak ada yang berubah
    private function masterChanges($master, $awal, $akhir, $standard, $tiers)
    {
        $changes = [];
        $old = $master->details->map(fn ($detail) => [
            "rate_from" => (float) $detail->rate_from,
            "rate_to" => (float) $detail->rate_to,
            "pay_rate" => (float) $detail->pay_rate,
            "pay_amount" => (float) $detail->pay_amount,
        ])->values()->all();

        if ($master->tanggal_awal != $awal || $master->tanggal_akhir != $akhir) {
            $changes[] = "masa aktif ".$this->periodLabel($master->tanggal_awal, $master->tanggal_akhir)." menjadi ".$this->periodLabel($awal, $akhir);
        }

        if ((float) $master->defect_standard != $standard["defect_standard"]) {
            $changes[] = "batas defect dari ".$this->percentLabel((float) $master->defect_standard)." menjadi ".$this->percentLabel($standard["defect_standard"]);
        }

        if ((float) $master->defect_amount != $standard["defect_amount"]) {
            $changes[] = "charge dari ".$this->rupiahLabel((float) $master->defect_amount)." menjadi ".$this->rupiahLabel($standard["defect_amount"]);
        }

        if (array_column($old, "rate_to") == array_column($tiers, "rate_to")) {
            foreach ($tiers as $i => $tier) {
                if ($old[$i]["pay_rate"] != $tier["pay_rate"] || $old[$i]["pay_amount"] != $tier["pay_amount"]) {
                    $changes[] = $this->tierLabel($tiers, $i)." dari ".$this->payLabel($old[$i])." menjadi ".$this->payLabel($tier);
                }
            }
        } else {
            $changes[] = "tarif dari (".$this->tiersLabel($old).") menjadi (".$this->tiersLabel($tiers).")";
        }

        return $changes;
    }

    // Data AQL ada di signalbit_erp dan riwayatnya di laravel_nds, jadi keduanya dibungkus transaksi
    private function historyTransaction($callback)
    {
        return DB::connection("mysql")->transaction(fn () => DB::connection("mysql_sb")->transaction($callback));
    }

    private function activeLines()
    {
        return UserLine::select("line_id", "username")->where("Groupp", "SEWING")->whereRaw("(Locked IS NULL OR Locked != 1)")->where('username', 'like', 'line_%')->where("username", "not like", '%sample%')->orderBy("line_id", "asc");
    }

    // Kosong = null, bukan angka = false. Koma desimal diterima
    private function toNumber($value)
    {
        $value = str_replace(",", ".", trim(str_replace("%", "", is_scalar($value) ? (string) $value : "")));

        if ($value === "") {
            return null;
        }

        return preg_match('/^\d+(\.\d+)?$/', $value) ? (float) $value : false;
    }

    private function lineLabel($username)
    {
        return ucwords(str_replace("_", " ", strtolower($username)));
    }

    private function dateLabel($tanggal)
    {
        $months = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
        $date = Carbon::parse($tanggal);

        return $date->day." ".$months[$date->month - 1]." ".$date->year;
    }

    private function periodLabel($awal, $akhir)
    {
        return $this->dateLabel($awal)." – ".($akhir ? $this->dateLabel($akhir) : "seterusnya");
    }

    private function percentLabel($value)
    {
        return rtrim(rtrim(number_format($value, 2, ".", ""), "0"), ".")."%";
    }

    private function payLabel($tier)
    {
        return $this->percentLabel($tier["pay_rate"]).", ".$this->rupiahLabel($tier["pay_amount"]);
    }

    private function rupiahLabel($value)
    {
        return "Rp".number_format($value, 0, ",", ".");
    }

    private function tierLabel($tiers, $i)
    {
        $isLast = $i == count($tiers) - 1;
        $to = $this->percentLabel($tiers[$i]["rate_to"]);

        if ($i == 0) {
            return $isLast ? "0% – ".$to : "Kurang dari ".$to;
        }

        return $this->percentLabel($tiers[$i]["rate_from"])." – ".($isLast ? "" : "di bawah ").$to;
    }

    private function tiersLabel($tiers)
    {
        return implode("; ", array_map(fn ($i) => $this->tierLabel($tiers, $i).": ".$this->payLabel($tiers[$i]), array_keys($tiers)));
    }

    private function failed($message, $table = '')
    {
        return array(
            'status' => 400,
            'message' => $message,
            'redirect' => '',
            'table' => $table,
            'additional' => [],
        );
    }
}
