<?php

namespace App\Services;

use App\Models\Cutting\FormCutInput;
use App\Models\Marker\Marker;
use App\Models\Marker\MarkerDetail;
use App\Models\Part\Part;
use App\Models\Part\PartForm;
use App\Models\Stocker\Stocker;
use App\Models\Stocker\StockerAdditional;
use App\Scopes\ThisYearScope;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Update marker yang sudah punya form selesai (bypass) beserta restore-nya.
 * Penolakan yang boleh ditampilkan ke user dilempar sebagai \DomainException.
 */
class MarkerBypassService
{
    const LOG_NAME = 'marker_bypass_completed_form';
    const LOG_DESCRIPTION = 'bypass completed form';
    const FORM_COMPLETED = 'SELESAI PENGERJAAN';

    // Kolom marker yang tidak dikembalikan langsung dari snapshot (gelar_qty_balance lihat restoreMarker)
    const SKIPPED_MARKER_COLUMNS = ['id', 'kode', 'gelar_qty_balance', 'created_by', 'created_by_username', 'created_at', 'updated_at'];

    /**
     * Bypass & restore hanya untuk superadmin.
     */
    public function isAllowed(): bool
    {
        return Auth::check() && Auth::user()->roles->where("nama_role", "superadmin")->isNotEmpty();
    }

    /**
     * Seluruh form milik marker, termasuk yang lebih dari 1 tahun.
     */
    public function markerForms($markerCode)
    {
        return FormCutInput::withoutGlobalScope(ThisYearScope::class)->where("id_marker", $markerCode)->orderBy("waktu_selesai")->orderBy("no_cut")->get();
    }

    /**
     * Cek form selesai yang tidak boleh diubah walaupun di-bypass.
     *
     * @return string|null  alasan penolakan, null jika boleh
     */
    public function blockedReason($completedForms)
    {
        foreach ($completedForms as $completedForm) {
            if (checkClosingDate($completedForm->waktu_selesai)) {
                return "Form ".$completedForm->no_form." ada pada periode yang sudah ditutup.";
            }
        }

        $completedFormIds = $completedForms->pluck("id")->toArray();

        // Output hasil switching akan hangus kalau output digenerate ulang
        $hasSwitching = DB::table("form_cut_input_detail_output_logs")->
            where("is_active", 1)->
            where(function ($query) use ($completedFormIds) {
                $query->whereIn("form_cut_input_id_asal", $completedFormIds)->orWhereIn("form_cut_input_id_tujuan", $completedFormIds);
            })->
            exists();
        if ($hasSwitching) {
            return "Form sudah ada transfer switching.";
        }

        // Stocker additional menyimpan panel & ratio sendiri
        if (StockerAdditional::whereIn("form_cut_id", $completedFormIds)->exists()) {
            return "Form sudah ada Stocker Additional.";
        }

        return null;
    }

    public function regenerateOutput($completedForms)
    {
        $cuttingService = new CuttingService();

        foreach ($completedForms as $completedForm) {
            $result = $cuttingService->generateFormCutInputDetailOutput($completedForm->id);

            if (($result["status"] ?? 400) != 200) {
                throw new \DomainException("Output cutting gagal digenerate : ".($result["message"] ?? "penyebab tidak diketahui"));
            }
        }
    }

    /**
     * Pindahkan part form dan no. cut form mengikuti panel marker saat ini.
     * Jika part untuk panel tersebut belum ada, form dilepas dari part lama
     * (form selesai otomatis masuk saat part panel tersebut dibuat, lihat PartController@store).
     *
     * @return Part|null  part panel marker saat ini
     */
    public function adjustFormToMarkerPanel(Marker $marker, $forms)
    {
        $part = $this->panelPart($marker);
        $lastNoCut = $this->lastNoCut($marker, $forms->pluck("id")->toArray());

        foreach ($forms as $form) {
            $isCompleted = $form->status == self::FORM_COMPLETED;

            // Form yang belum selesai baru masuk part saat selesai
            if ($isCompleted || PartForm::where("form_id", $form->id)->exists()) {
                $this->setPartForm($form->id, $part ? $part->id : null);
            }

            if ($isCompleted) {
                $form->update(["no_cut" => ++$lastNoCut]);
            }
        }

        return $part;
    }

    /**
     * Kondisi marker, ratio, dan form (part, no. cut, output) saat ini.
     */
    public function captureState($markerId): array
    {
        $marker = (array) DB::table("marker_input")->where("id", $markerId)->first();

        $details = DB::table("marker_input_detail")->
            select("id", "so_det_id", "size", "ratio", "cut_qty", "cancel")->
            where("marker_id", $markerId)->
            orderBy("id")->
            get();

        $forms = DB::table("form_cut_input")->
            selectRaw("
                form_cut_input.id,
                form_cut_input.no_form,
                form_cut_input.status,
                form_cut_input.no_cut,
                part_form.kode part_form_kode,
                part_form.part_id,
                CONCAT(part.kode, ' - ', part.panel) part,
                (SELECT SUM(output.qty_output_aktual) FROM form_cut_input_detail_output output WHERE output.form_cut_input_id = form_cut_input.id) output
            ")->
            leftJoin("part_form", "part_form.form_id", "=", "form_cut_input.id")->
            leftJoin("part", "part.id", "=", "part_form.part_id")->
            where("form_cut_input.id_marker", $marker["kode"])->
            orderBy("form_cut_input.id")->
            get();

        return [
            "marker"  => $marker,
            "details" => $details->keyBy("id")->map(fn ($row) => (array) $row)->all(),
            "forms"   => $forms->keyBy("id")->map(fn ($row) => (array) $row)->all(),
        ];
    }

    /**
     * Simpan kondisi sebelum & sesudah bypass ke activity_log, dipakai oleh restore().
     */
    public function logBypass(Marker $marker, array $before)
    {
        $after = $this->captureState($marker->id);
        $diff = $this->diffState($before, $after);

        activity(self::LOG_NAME)->
            performedOn($marker)->
            causedBy(Auth::user())->
            withProperties([
                // old & attributes : format standar activity_log, untuk ditampilkan di tabel log
                "old"        => array_map(fn ($row) => $row["from"] ?? "-", $diff),
                "attributes" => array_map(fn ($row) => $row["to"] ?? "-", $diff),
                "before"     => $before,
                "after"      => $after,
            ])->
            log(self::LOG_DESCRIPTION);
    }

    /**
     * Kembalikan marker ke kondisi sebelum bypass.
     *
     * @param  bool  $preview  jalankan proses yang sama lalu rollback, untuk melihat hasilnya tanpa menyimpan
     */
    public function restore($logId, $preview = false): array
    {
        DB::beginTransaction();
        try {
            $log = DB::table("activity_log")->where("id", $logId)->lockForUpdate()->first();
            [$properties, $marker, $forms, $completedForms] = $this->checkRestore($log);

            $before = $properties["before"];
            $after = $properties["after"];
            $current = $this->captureState($marker->id);
            $notes = [];

            // Data hasil bypass yang sudah berubah lagi
            $bypassed = $this->diffState($before, $after);
            $changedLater = array_filter(
                array_keys(array_intersect_key($this->diffState($after, $current), $bypassed)),
                fn ($field) => $field != "gelar_qty_balance" && substr($field, -6) != "output"
            );
            if ($changedLater) {
                $notes[] = "Data sudah berubah lagi setelah bypass (".implode(", ", $changedLater)."). Restore akan menimpa perubahan tersebut.";
            }

            $this->restoreMarker($marker, $before, $after);
            $this->restoreDetails($marker, $before["details"], $after["details"]);

            // Part & no. cut hanya ikut berubah kalau panelnya berubah
            if (!$this->same($before["marker"]["panel"], $after["marker"]["panel"])) {
                $notes = array_merge($notes, $this->restoreForms($marker, $forms, $before["forms"]));
            }

            $this->regenerateOutput($completedForms);

            $rows = [];
            foreach ($this->diffState($current, $this->captureState($marker->id)) as $field => $row) {
                $rows[] = ["field" => $field, "current" => $row["from"], "restored" => $row["to"]];
            }

            if ($preview) {
                DB::rollBack();
            } else {
                $properties["restored_at"] = Carbon::now()->toDateTimeString();
                $properties["restored_by"] = Auth::user() ? Auth::user()->username : null;
                DB::table("activity_log")->where("id", $log->id)->update(["properties" => json_encode($properties)]);

                DB::commit();
            }

            return [
                "log" => [
                    "id"         => $log->id,
                    "created_at" => $log->created_at,
                    "user"       => $log->causer_id ? DB::table("users")->where("id", $log->causer_id)->value("username") : null,
                ],
                "kode"  => $marker->kode,
                "rows"  => $rows,
                "notes" => $notes,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }
    }

    private function checkRestore($log): array
    {
        if (!$this->isAllowed()) {
            throw new \DomainException("Hanya superadmin yang bisa restore bypass marker.");
        }

        if (!$log || $log->log_name != self::LOG_NAME) {
            throw new \DomainException("Log bypass marker tidak ditemukan.");
        }

        $properties = json_decode($log->properties, true);
        if (empty($properties["before"]["marker"]) || empty($properties["after"]["marker"])) {
            throw new \DomainException("Snapshot bypass marker tidak lengkap.");
        }

        if (!empty($properties["restored_at"])) {
            throw new \DomainException("Bypass ini sudah di-restore pada ".$properties["restored_at"].".");
        }

        $marker = Marker::find($log->subject_id);
        if (!$marker) {
            throw new \DomainException("Marker ".$properties["before"]["marker"]["kode"]." tidak ditemukan.");
        }

        // Snapshot hanya berlaku berurutan, dari bypass yang paling baru
        $newerLog = DB::table("activity_log")->
            where("log_name", self::LOG_NAME)->
            where("subject_type", $log->subject_type)->
            where("subject_id", $log->subject_id)->
            where("id", ">", $log->id)->
            orderByDesc("id")->
            get(["id", "properties"])->
            first(fn ($row) => empty(json_decode($row->properties, true)["restored_at"]));
        if ($newerLog) {
            throw new \DomainException("Marker sudah di-bypass lagi setelah log ini. Restore log #".$newerLog->id." terlebih dahulu.");
        }

        
        $forms = $this->markerForms($marker->kode);

        $movedForms = array_diff_key($properties["before"]["forms"], $forms->keyBy("id")->all());
        if ($movedForms) {
            throw new \DomainException("Form ".implode(", ", array_column($movedForms, "no_form"))." sudah dihapus atau pindah ke marker lain.");
        }

        if (Stocker::whereIn("form_cut_id", $forms->pluck("id"))->exists()) {
            throw new \DomainException("Marker tidak dapat di-restore karena sudah diproses di Stocker.");
        }

        $completedForms = $forms->where("status", self::FORM_COMPLETED)->values();
        $blockedReason = $this->blockedReason($completedForms);
        if ($blockedReason) {
            throw new \DomainException("Marker tidak dapat di-restore. ".$blockedReason);
        }

        return [$properties, $marker, $forms, $completedForms];
    }

    private function restoreMarker(Marker $marker, array $before, array $after)
    {
        $values = [];
        foreach ($before["marker"] as $column => $value) {
            if (!in_array($column, self::SKIPPED_MARKER_COLUMNS) && !$this->same($value, $after["marker"][$column] ?? null)) {
                $values[$column] = $value;
            }
        }

        $marker->fill($values);

        if ($this->same($marker->gelar_qty_balance, $after["marker"]["gelar_qty_balance"])) {
            $marker->gelar_qty_balance = $before["marker"]["gelar_qty_balance"];
        } else {
            // Sudah berubah lagi setelah bypass (ada pemakaian form baru), nilai lama tidak berlaku
            $usedLembar = DB::table("form_cut_input")->where("id_marker", $marker->kode)->sum("total_lembar");
            $marker->gelar_qty_balance = max(0, intval($marker->gelar_qty) - intval($usedLembar));
        }

        $marker->save();
    }

    private function restoreDetails(Marker $marker, array $before, array $after)
    {
        foreach ($before as $id => $detail) {
            if (isset($after[$id]) && !array_filter($detail, fn ($value, $column) => !$this->same($value, $after[$id][$column] ?? null), ARRAY_FILTER_USE_BOTH)) {
                continue;
            }

            MarkerDetail::updateOrCreate(["id" => $id], array_merge($detail, ["marker_id" => $marker->id]));
        }

        // Size yang baru ditambahkan saat bypass
        MarkerDetail::where("marker_id", $marker->id)->whereIn("id", array_keys(array_diff_key($after, $before)))->get()->each->delete();
    }

    /**
     * @return array  catatan untuk form yang tidak bisa kembali persis seperti semula
     */
    private function restoreForms(Marker $marker, $forms, array $before): array
    {
        $notes = [];
        $panelPart = $this->panelPart($marker);
        $formIds = $forms->pluck("id")->toArray();

        // Form yang saat bypass sudah selesai / sudah masuk part
        [$snapshotForms, $otherForms] = $forms->partition(fn ($form) => isset($before[$form->id]) && ($before[$form->id]["status"] == self::FORM_COMPLETED || $before[$form->id]["part_id"]));

        foreach ($snapshotForms as $form) {
            $snapshot = $before[$form->id];

            $partId = $snapshot["part_id"];
            if (!$partId || !Part::where("id", $partId)->exists()) {
                if ($partId) {
                    $notes[] = "Part lama form ".$form->no_form." (".$snapshot["part"].") sudah dihapus.";
                }

                $partId = $panelPart ? $panelPart->id : null;
            }
            $this->setPartForm($form->id, $partId, $snapshot["part_form_kode"]);

            if ($snapshot["status"] == self::FORM_COMPLETED) {
                $noCut = $snapshot["no_cut"];

                // No. cut lama sudah dipakai form lain selama form ini ada di panel lain
                if ($noCut && $this->panelForms($marker, $formIds)->where("form_cut_input.no_cut", $noCut)->exists()) {
                    $noCut = max($this->lastNoCut($marker, $formIds), intval($snapshotForms->max("no_cut_restored")), intval(max(array_column($before, "no_cut")))) + 1;
                    $notes[] = "No. Cut ".$snapshot["no_cut"]." sudah dipakai form lain, form ".$form->no_form." mendapat No. Cut ".$noCut.".";
                }

                FormCutInput::withoutGlobalScope(ThisYearScope::class)->find($form->id)->update(["no_cut" => $noCut]);
                $form->no_cut_restored = $noCut;
            }
        }

        // Form yang baru selesai setelah bypass ikut ke panel lama
        $otherForms = $otherForms->filter(fn ($form) => $form->status == self::FORM_COMPLETED || PartForm::where("form_id", $form->id)->exists());
        if ($otherForms->count() > 0) {
            $this->adjustFormToMarkerPanel($marker, $otherForms);

            $notes[] = "Form ".$otherForms->pluck("no_form")->implode(", ")." diproses setelah bypass, part dan No. Cut-nya ikut menyesuaikan panel ".$marker->panel.".";
        }

        return $notes;
    }

    private function panelPart(Marker $marker)
    {
        return Part::where("act_costing_id", $marker->act_costing_id)->where("panel", $marker->panel)->orderBy("id")->first();
    }

    /**
     * Form selesai lain pada ws - color - panel yang sama (lingkup penomoran no. cut).
     */
    private function panelForms(Marker $marker, array $exceptFormIds)
    {
        return DB::table("form_cut_input")->
            join("marker_input", "marker_input.id", "=", "form_cut_input.marker_id")->
            where("marker_input.act_costing_ws", $marker->act_costing_ws)->
            where("marker_input.color", $marker->color)->
            where("marker_input.panel", $marker->panel)->
            where("form_cut_input.status", self::FORM_COMPLETED)->
            whereNotIn("form_cut_input.id", $exceptFormIds);
    }

    private function lastNoCut(Marker $marker, array $exceptFormIds): int
    {
        return intval($this->panelForms($marker, $exceptFormIds)->max("form_cut_input.no_cut"));
    }

    /**
     * @param  int|null     $partId  null = lepas form dari part
     * @param  string|null  $code    kode part form lama, dipakai lagi kalau masih tersedia
     */
    private function setPartForm($formId, $partId, $code = null)
    {
        $partForm = PartForm::where("form_id", $formId)->first();

        if (!$partId) {
            if ($partForm) {
                $partForm->delete();
            }
        } else if ($partForm) {
            $partForm->update(["part_id" => $partId]);
        } else {
            if (!$code || PartForm::where("kode", $code)->exists()) {
                $lastPartForm = PartForm::select("kode")->orderBy("kode", "desc")->first();
                $code = "PFM" . sprintf('%05s', $lastPartForm ? intval(substr($lastPartForm->kode, -5)) + 1 : 1);
            }

            PartForm::create([
                "kode" => $code,
                "part_id" => $partId,
                "form_id" => $formId,
            ]);
        }
    }

    /**
     * @return array  [nama kolom => ["from", "to"]], hanya yang berbeda
     */
    private function diffState(array $from, array $to): array
    {
        $from = $this->flattenState($from);
        $to = $this->flattenState($to);

        $diff = [];
        foreach (array_keys($from + $to) as $field) {
            if (!$this->same($from[$field] ?? null, $to[$field] ?? null)) {
                $diff[$field] = ["from" => $from[$field] ?? null, "to" => $to[$field] ?? null];
            }
        }

        return $diff;
    }

    private function flattenState(array $state): array
    {
        $flat = array_diff_key($state["marker"], array_flip(["id", "created_at", "updated_at"]));

        foreach ($state["details"] as $id => $detail) {
            foreach (["ratio", "cut_qty", "cancel"] as $column) {
                $flat["Size ".$detail["size"]." (#".$id.") ".$column] = $detail[$column];
            }
        }

        foreach ($state["forms"] as $form) {
            foreach (["part", "no_cut", "output"] as $column) {
                $flat["Form ".$form["no_form"]." ".$column] = $form[$column];
            }
        }

        return $flat;
    }

    // Dibandingkan sebagai string supaya null / kosong tidak dianggap sama dengan 0
    private function same($a, $b): bool
    {
        return (string) $a === (string) $b;
    }
}
