<?php

namespace App\Services;

use App\Models\Part\Part;
use App\Models\Part\PartDetail;
use App\Models\Part\PartDetailSecondary;
use App\Models\Stocker\Stocker;
use App\Models\DC\DCIn;
use App\Models\DC\SecondaryIn;
use App\Models\DC\SecondaryInhouseIn;
use App\Models\DC\SecondaryInhouse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use DB;

class PartService
{
    public function checkRemainingPanel($act_costing_id, $current_panel_id, $current_panel, $current_panel_status)
    {
        $notInclude = "";

        $mainPanel = Part::where("act_costing_id", $act_costing_id)->where("panel_status", "main")->first();

        // Check Current Panel status
        if ($current_panel_status == "main") {
            if ($mainPanel) {
                return array(
                    "status" => 400,
                    "message" => "Main Panel sudah ada"
                );
            }
        }
        // Check if there is any remaining panel
        else {
            $existParts = Part::where("act_costing_id", $act_costing_id)->get();
            if ($existParts->count() > 0) {
                $i = 0;
                $notInclude = "and nama_panel not in (";
                foreach ($existParts as $existPart) {
                    $notInclude .= ($i == 0 ? "'" . $existPart->panel . "'" : ", '" . $existPart->panel . "'");
                    $i++;
                }
                $notInclude .= ")";
            }
            $panels = DB::connection('mysql_sb')->select("
                select mp.id, nama_panel panel from
                    (select id_panel from bom_jo_item k
                        inner join so_det sd on k.id_so_det = sd.id
                        inner join so on sd.id_so = so.id
                        inner join act_costing ac on so.id_cost = ac.id
                        inner join masteritem mi on k.id_item = mi.id_gen
                        where ac.id = '" . $act_costing_id . "' and k.status = 'M' and k.cancel = 'N' and sd.cancel = 'N' and so.cancel_h = 'N' and mi.mattype = 'F'
                        group by id_panel
                    ) a
                inner join masterpanel mp on a.id_panel = mp.id
                where nama_panel != '".$current_panel."'
                " . $notInclude . "
            ");

            if (!$mainPanel && count($panels) < 1) {
                return array(
                    "status" => 400,
                    "message" => "Harap tentukan salah satu panel sebagai Main Panel."
                );
            }
        }

        return array(
                "status" => 200,
                "message" => "Validasi."
            );
    }

    /**
     * Kondisi part detail & urutan secondary saat ini, untuk log update part secondary.
     */
    public function partSecondarySnapshot($partDetailID): array
    {
        $partDetail = PartDetail::select("master_part.nama_part", "part_detail.tujuan", "part_detail.cons", "part_detail.part_status", "part_detail.notes", "part_detail.master_secondary_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            where("part_detail.id", $partDetailID)->
            first();

        $secondaries = DB::table("part_detail_secondary")->
            select("part_detail_secondary.urutan", "part_detail_secondary.master_secondary_id", "master_secondary.tujuan", "master_secondary.proses")->
            leftJoin("master_secondary", "master_secondary.id", "=", "part_detail_secondary.master_secondary_id")->
            where("part_detail_secondary.part_detail_id", $partDetailID)->
            orderBy("part_detail_secondary.urutan")->
            get();

        // Data lama : secondary masih tersimpan di part_detail
        if ($secondaries->isEmpty() && $partDetail) {
            $secondaries = DB::table("master_secondary")->
                selectRaw("0 as urutan, id as master_secondary_id, tujuan, proses")->
                where("id", $partDetail->master_secondary_id)->
                get();
        }

        return [
            "part_detail" => $partDetail ? $partDetail->getAttributes() : [],
            "secondaries" => $secondaries->map(fn ($row) => (array) $row)->all(),
        ];
    }

    /**
     * Apakah semua part detail (part yang diedit & complement-nya) asalnya non secondary, atau secondary-nya tidak berubah.
     *
     * @param  string|null  $newSecondaries  id master secondary sesuai urutan, dipisah koma. Kosong = tidak diubah
     */
    public function isNonSecondaryOrUnchanged($editedPartDetailID, $partDetailIDs, $newSecondaries): bool
    {
        $currentSecondaries = fn ($id) => $this->partSecondarySnapshot($id)["secondaries"];

        $newIds = $newSecondaries ? explode(",", $newSecondaries) : array_column($currentSecondaries($editedPartDetailID), "master_secondary_id");

        return collect($partDetailIDs)->every(function ($id) use ($currentSecondaries, $newIds) {
            $secondaries = $currentSecondaries($id);

            return collect($secondaries)->every(fn ($row) => $row["tujuan"] == "NON SECONDARY")
                || array_column($secondaries, "master_secondary_id") == $newIds;
        });
    }

    /**
     * @param  bool  $keepTransaction  true = transaksi secondary tidak dihapus (DC In sudah closing)
     * @return array  transaksi yang dihapus : [nama tabel => baris]
     */
    public function updateDcTransaction($partDetailID, $keepTransaction = false)
    {
        $deleted = [];
        $collectDeleted = function ($rows) use (&$deleted) {
            foreach ($rows as $row) {
                $deleted[$row->getTable()][] = $row->getAttributes();
            }
        };

        $actor = Auth::user() ? Auth::user()->id . " " . Auth::user()->username : "System";

        Log::channel("updateDcTransaction")->info("Starting updateDcTransaction", [
            "part_detail_id" => $partDetailID,
            "by" => $actor,
        ]);

        // Check Part Detail
        $partDetail = PartDetail::where("id", $partDetailID)->first();

        if (!$partDetail) {
            Log::channel("updateDcTransaction")->warning("Part Detail not found", [
                "part_detail_id" => $partDetailID,
            ]);
            return $deleted;
        }

        // Part Detail Secondary
        $partDetailSecondary = PartDetailSecondary::select("part_detail_secondary.part_detail_id", "master_secondary.id as master_secondary_id", "master_secondary.tujuan", "master_secondary.proses", 'part_detail_secondary.urutan')->leftJoin("master_secondary", "master_secondary.id", "=", "part_detail_secondary.master_secondary_id")->where("part_detail_id", $partDetail->id)->orderBy("urutan", "asc")->get();
        if ($partDetailSecondary->count() < 1) {
            $partDetailSecondary = PartDetail::selectRaw("part_detail.id as part_detail_id, master_secondary.id as master_secondary_id, master_secondary.tujuan, master_secondary.proses, 0 as urutan")->leftJoin("master_secondary", "master_secondary.id", "=", "part_detail.master_secondary_id")->where("id", $partDetail->id)->get();
        }

        Log::channel("updateDcTransaction")->info("Part Detail Secondary loaded", [
            "part_detail_id" => $partDetail->id,
            "secondary_count" => $partDetailSecondary->count(),
            "secondaries" => $partDetailSecondary->toArray(),
        ]);

        // Secondary Dalam dan Luar
        $withSecondaryInhouse = $partDetailSecondary->where("tujuan", "SECONDARY DALAM")->count();
        $withSecondaryIn = $partDetailSecondary->where("tujuan", "SECONDARY LUAR")->count();

        // Loop over Stockers
        $stockers = Stocker::where("part_detail_id", $partDetail->id)->get();

        Log::channel("updateDcTransaction")->info("Processing Stockers", [
            "part_detail_id" => $partDetail->id,
            "stocker_count" => $stockers->count(),
            "with_secondary_inhouse" => $withSecondaryInhouse,
            "with_secondary_in" => $withSecondaryIn,
        ]);

        foreach ($stockers as $stocker) {
            // Stocker Update
            if ($stocker->urutan > 0) {
                $currentPartDetailSecondary = $partDetailSecondary->where("urutan", $stocker->urutan+1)->first();
                if (!$currentPartDetailSecondary) {
                    $currentPartDetailSecondary = $partDetailSecondary->where("urutan", $stocker->urutan)->first();
                }
            } else {
                $currentPartDetailSecondary = $partDetailSecondary->first();
            }

            Log::channel("updateDcTransaction")->info("Updating Stocker", [
                "stocker_id" => $stocker->id,
                "id_qr_stocker" => $stocker->id_qr_stocker,
                "urutan" => $stocker->urutan,
                "tujuan_lama" => $stocker->tujuan,
                "tujuan_baru" => $currentPartDetailSecondary->tujuan ?? null,
                "tempat_lama" => $stocker->tempat,
                "tempat_baru" => $currentPartDetailSecondary->proses ?? null,
            ]);

            // Update Part Detail Secondary Tujuan
            $stocker->tujuan = $currentPartDetailSecondary->tujuan ?? null;
            $stocker->tempat = $currentPartDetailSecondary->proses ?? null;
            $stocker->save();

            // Delete Secondary Dalam
            if ($withSecondaryInhouse < 1 && !$keepTransaction) {
                Log::channel("updateDcTransaction")->info("Deleting Secondary Inhouse (Dalam)", [
                    "id_qr_stocker" => $stocker->id_qr_stocker,
                ]);

                // Secondary Inhouse IN
                $collectDeleted(SecondaryInhouseIn::where("id_qr_stocker", $stocker->id_qr_stocker)->get());
                $deleteSecondaryInhouseIn = SecondaryInhouseIn::where("id_qr_stocker", $stocker->id_qr_stocker)->delete();

                // Get Secondary Inhouse OUT
                $getSecondaryInhouse = SecondaryInhouse::where("id_qr_stocker", $stocker->id_qr_stocker)->get();

                Log::channel("updateDcTransaction")->info("Secondary Inhouse OUT found", [
                    "id_qr_stocker" => $stocker->id_qr_stocker,
                    "count" => $getSecondaryInhouse->count(),
                ]);

                // Delete Secondary Inhouse OUT & Secondary IN
                foreach ($getSecondaryInhouse as $secInhouse) {
                    // Secondary IN
                    $secondaryInQuery = SecondaryIn::where("id_qr_stocker", $stocker->id_qr_stocker)->where(DB::raw("IFNULL(urutan, '-')"), ($secInhouse->urutan ?? '-'));
                    $collectDeleted((clone $secondaryInQuery)->get());
                    $collectDeleted([$secInhouse]);
                    $deleteSecondaryIn = $secondaryInQuery->delete();
                    $deleteSecondaryInhouse = $secInhouse->delete();

                    Log::channel("updateDcTransaction")->info("Deleted Secondary Inhouse OUT & Secondary IN", [
                        "id_qr_stocker" => $stocker->id_qr_stocker,
                        "urutan" => $secInhouse->urutan ?? null,
                    ]);
                }
            }

            // Delete Secondary Luar
            if ($withSecondaryIn < 1 && !$keepTransaction) {
                Log::channel("updateDcTransaction")->info("Processing Secondary Luar deletion", [
                    "id_qr_stocker" => $stocker->id_qr_stocker,
                ]);

                // Secondary IN
                $secondaryIn = SecondaryIn::where("id_qr_stocker", $stocker->id_qr_stocker)->get();

                foreach ($secondaryIn as $sec) {
                    // Check Secondary Inhouse
                    $totalSecondaryInhouse = SecondaryInhouse::where("id_qr_stocker", $stocker->id_qr_stocker)->where(DB::raw("IFNULL(urutan, '-')"), ($sec->urutan ?? '-'))->count();

                    // When it doesn't have secondary inhouse then it is secondary luar
                    if ($totalSecondaryInhouse < 1) {
                        $collectDeleted([$sec]);
                        $deleteSecondaryIn = $sec->delete();

                        Log::channel("updateDcTransaction")->info("Deleted Secondary Luar", [
                            "id_qr_stocker" => $stocker->id_qr_stocker,
                            "secondary_in_id" => $sec->id,
                        ]);
                    }
                }
            }

            // Update DC
            $dc = DCIn::where("id_qr_stocker", $stocker->id_qr_stocker)->first();

            if ($dc) {
                $firstPartDetailSecondary = $partDetailSecondary->first();

                Log::channel("updateDcTransaction")->info("Updating DC", [
                    "id_qr_stocker" => $stocker->id_qr_stocker,
                    "dc_id" => $dc->id,
                    "tujuan_lama" => $dc->tujuan,
                    "tujuan_baru" => $firstPartDetailSecondary->tujuan ?? null,
                    "lokasi_lama" => $dc->lokasi,
                    "lokasi_baru" => $firstPartDetailSecondary->proses ?? null,
                ]);

                $dc->tujuan = $firstPartDetailSecondary->tujuan;
                $dc->lokasi = $firstPartDetailSecondary->proses;
                $dc->save();
            } else {
                Log::channel("updateDcTransaction")->info("No DC found for stocker", [
                    "id_qr_stocker" => $stocker->id_qr_stocker,
                ]);
            }
        }

        Log::channel("updateDcTransaction")->info("Finished updateDcTransaction", [
            "part_detail_id" => $partDetailID,
        ]);

        return $deleted;
    }
}
