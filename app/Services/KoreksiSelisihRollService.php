<?php

namespace App\Services;

use App\Http\Controllers\Cutting\ReportCuttingController;
use App\Models\Cutting\ScannedItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use DB;

/**
 * Koreksi selisih qty scanned_item dengan saldo akhir Report Mutasi Fabric Barcode.
 *
 * Alurnya :
 * 1. cariRoll() -> roll yang qty scanned_item-nya beda dengan report, khusus roll yang sedang tidak aktif.
 * 2. proses()   -> per roll : sync dulu (fixChainedQty / fixRollQty, sudah termasuk adjustment),
 *                  kalau masih beda sisanya dicatat di koreksi_selisih_roll lalu qty roll dihitung ulang.
 *
 * Koreksi ikut alur qty roll (CuttingService::qtyKoreksiRoll) tapi tidak dihitung di report,
 * jadi setelah dikoreksi qty scanned_item = saldo report. Satu roll hanya dikoreksi sekali selama koreksinya aktif.
 *
 * Roll tidak aktif = tidak ada form cutting (yang tidak cancel) yang belum SELESAI PENGERJAAN,
 * tidak ada detail roll yang masih 'not complete', dan tidak ada form piece yang belum complete.
 * Roll PCS dilewati karena ikut alur piece sendiri.
 */
class KoreksiSelisihRollService
{
    // Selisih di bawah ini dianggap pembulatan
    const BATAS_SELISIH = 0.01;

    const YARD_KE_METER = 0.9144;

    protected $cuttingService;

    public function __construct(CuttingService $cuttingService)
    {
        $this->cuttingService = $cuttingService;
    }

    /**
     * Daftar roll tidak aktif yang qty scanned_item-nya beda dengan saldo report hari ini.
     * Query report-nya untuk semua roll, jadi agak lama.
     */
    public function cariRoll()
    {
        $hariIni = date('Y-m-d');

        $query = app(ReportCuttingController::class)->buildMutasiFabricBarcodeQueryNew($hariIni, $hariIni, 'Barcode');
        $mutasiPerRoll = collect(DB::select($query))->groupBy('barcode');

        $rollAktif = $this->daftarRollAktif();
        $rollSudahDikoreksi = DB::table('koreksi_selisih_roll')->where('status', 'aktif')->distinct()->pluck('id_roll')->flip();

        $rekap = ['dicek' => 0, 'roll_aktif' => 0, 'sudah_dikoreksi' => 0, 'qty_nol' => 0, 'pcs' => 0];
        $daftar = [];

        foreach ($mutasiPerRoll->keys()->chunk(1000) as $sebagianRoll) {
            $scannedItems = ScannedItem::select('id_roll', 'id_item', 'detail_item', 'qty', 'unit')->
                whereIn('id_roll', $sebagianRoll->all())->
                get()->
                keyBy('id_roll');

            foreach ($sebagianRoll as $idRoll) {
                $scannedItem = $scannedItems->get($idRoll);

                // Belum pernah di-scan di cutting, tidak ada yang dibandingkan
                if (!$scannedItem) {
                    continue;
                }

                if ($this->satuanPcs($scannedItem->unit)) {
                    $rekap['pcs']++;
                    continue;
                }

                if (isset($rollAktif[$idRoll])) {
                    $rekap['roll_aktif']++;
                    continue;
                }

                if (isset($rollSudahDikoreksi[$idRoll])) {
                    $rekap['sudah_dikoreksi']++;
                    continue;
                }

                if (round((float) $scannedItem->qty, 2) <= 0) {
                    $rekap['qty_nol']++;
                    continue;
                }

                $rekap['dicek']++;

                $hasil = $this->bandingkan($scannedItem, $mutasiPerRoll->get($idRoll));
                if (abs($hasil['selisih']) <= self::BATAS_SELISIH) {
                    continue;
                }

                $daftar[] = [
                    'id_roll' => $idRoll,
                    'id_item' => $scannedItem->id_item,
                    'detail_item' => $scannedItem->detail_item,
                    'unit' => $scannedItem->unit,
                    'qty_scanned_item' => round((float) $scannedItem->qty, 2),
                    'saldo_mutasi' => $hasil['saldo_mutasi'],
                    'selisih' => $hasil['selisih'],
                ];
            }
        }

        // Selisih terbesar di atas
        usort($daftar, fn ($a, $b) => abs($b['selisih']) <=> abs($a['selisih']));

        return ['rekap' => $rekap, 'daftar' => $daftar];
    }

    /**
     * Sync satu roll, lalu sisa selisihnya (kalau ada) dicatat sebagai koreksi.
     */
    public function proses($idRoll)
    {
        $scannedItem = ScannedItem::where('id_roll', $idRoll)->first();
        if (!$scannedItem) {
            return ['status' => 400, 'message' => "Roll <b>".$idRoll."</b> tidak ada di scanned item."];
        }

        if ($this->satuanPcs($scannedItem->unit)) {
            return ['status' => 400, 'message' => "Roll <b>".$idRoll."</b> satuannya PCS, ikut alur piece."];
        }

        // Dicek ulang, bisa saja sejak dicari roll-nya sudah dipakai lagi
        $formAktif = $this->daftarRollAktif($idRoll);
        if (isset($formAktif[$idRoll])) {
            return ['status' => 400, 'message' => "Roll <b>".$idRoll."</b> masih dipakai di form yang belum selesai : <b>".implode(', ', $formAktif[$idRoll])."</b>."];
        }

        if (DB::table('koreksi_selisih_roll')->where('id_roll', $idRoll)->where('status', 'aktif')->exists()) {
            return ['status' => 400, 'message' => "Roll <b>".$idRoll."</b> sudah pernah dikoreksi."];
        }

        $qtySebelum = round((float) $scannedItem->qty, 2);

        DB::beginTransaction();
        try {
            // 1. Sync dulu, supaya yang jadi koreksi hanya selisih yang tidak bisa dijelaskan rantai
            if ($this->cuttingService->isRollUsed($idRoll)) {
                // fixChainedQty sudah sekalian memanggil fixRollQty di akhir
                $this->cuttingService->fixChainedQty($idRoll, null);
            } else {
                $this->cuttingService->fixRollQty($idRoll);
            }

            // 2. Bandingkan lagi dengan report (report juga bisa berubah karena short roll ikut dihitung ulang)
            $hasil = $this->cekRoll($idRoll);
            $qtySetelahSync = $hasil['qty_scanned_item'];

            if (abs($hasil['selisih']) <= self::BATAS_SELISIH) {
                DB::commit();

                Log::channel('fixChainedQty')->info("Koreksi selisih roll '".$idRoll."' : sesuai setelah sync, qty ".$qtySebelum." -> ".$qtySetelahSync);

                return [
                    'status' => 200,
                    'hasil' => 'sync',
                    'message' => "Roll <b>".$idRoll."</b> sudah sesuai setelah sync. Qty : <b>".$qtySebelum."</b> &rarr; <b>".$qtySetelahSync."</b>",
                ];
            }

            // 3. Sisanya dicatat sebagai koreksi, posisinya sekarang (setelah pemakaian terakhir)
            $qtyKoreksi = round($hasil['saldo_mutasi'] - $hasil['qty_scanned_item'], 2);

            DB::table('koreksi_selisih_roll')->insert([
                'id_roll' => $idRoll,
                'id_item' => $scannedItem->id_item,
                'unit' => $scannedItem->unit,
                'qty_scanned_item' => $hasil['qty_scanned_item'],
                'saldo_mutasi' => $hasil['saldo_mutasi'],
                'qty_koreksi' => $qtyKoreksi,
                'koreksi_at' => now(),
                'status' => 'aktif',
                'keterangan' => "Qty sebelum sync ".$qtySebelum,
                'created_by' => Auth::id(),
                'created_by_username' => $this->namaUser(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->cuttingService->fixRollQty($idRoll);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return ['status' => 400, 'message' => "Gagal proses roll <b>".$idRoll."</b>.<br>".$e->getMessage()];
        }

        $qtySetelah = round((float) ScannedItem::where('id_roll', $idRoll)->value('qty'), 2);

        Log::channel('fixChainedQty')->info("Koreksi selisih roll '".$idRoll."' oleh ".$this->namaUser()." : qty ".$qtySebelum." -> sync ".$qtySetelahSync." -> koreksi ".$qtyKoreksi." -> ".$qtySetelah);

        return [
            'status' => 200,
            'hasil' => 'koreksi',
            'message' => "Roll <b>".$idRoll."</b> dikoreksi <b>".($qtyKoreksi > 0 ? '+' : '').$qtyKoreksi."</b>. Qty : <b>".$qtySebelum."</b> &rarr; <b>".$qtySetelah."</b>",
        ];
    }

    /**
     * Batalkan koreksi, lalu qty roll dihitung ulang tanpa koreksi itu.
     */
    public function batal($id, $alasan)
    {
        $koreksi = DB::table('koreksi_selisih_roll')->where('id', $id)->first();
        if (!$koreksi || $koreksi->status != 'aktif') {
            return ['status' => 400, 'message' => 'Koreksi tidak ditemukan atau sudah dibatalkan.'];
        }

        DB::beginTransaction();
        try {
            DB::table('koreksi_selisih_roll')->where('id', $id)->update([
                'status' => 'batal',
                'keterangan' => trim($koreksi->keterangan."\nDibatalkan : ".$alasan),
                'dibatalkan_by_username' => $this->namaUser(),
                'dibatalkan_at' => now(),
                'updated_at' => now(),
            ]);

            if ($this->cuttingService->isRollUsed($koreksi->id_roll)) {
                $this->cuttingService->fixChainedQty($koreksi->id_roll, null);
            } else {
                $this->cuttingService->fixRollQty($koreksi->id_roll);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return ['status' => 400, 'message' => "Gagal membatalkan koreksi roll <b>".$koreksi->id_roll."</b>.<br>".$e->getMessage()];
        }

        Log::channel('fixChainedQty')->info("Koreksi selisih roll '".$koreksi->id_roll."' (".$koreksi->qty_koreksi.") dibatalkan oleh ".$this->namaUser()." : ".$alasan);

        return ['status' => 200, 'message' => "Koreksi roll <b>".$koreksi->id_roll."</b> dibatalkan."];
    }

    /**
     * Selisih satu roll saja (query report difilter per roll).
     */
    public function cekRoll($idRoll)
    {
        $scannedItem = ScannedItem::select('id_roll', 'qty', 'unit')->where('id_roll', $idRoll)->first();

        $hariIni = date('Y-m-d');
        $query = app(ReportCuttingController::class)->buildMutasiFabricBarcodeQueryNew($hariIni, $hariIni, 'Barcode', $idRoll);

        return $this->bandingkan($scannedItem, collect(DB::select($query)));
    }

    /**
     * Saldo report dijumlah per roll (bisa terpecah ke beberapa id_item), satuannya disamakan dengan scanned_item.
     * Roll yang tidak muncul di report berarti saldonya 0.
     */
    protected function bandingkan($scannedItem, $barisMutasi)
    {
        $saldo = $barisMutasi->sum(function ($baris) use ($scannedItem) {
            return $this->samakanSatuan((float) $baris->saldo_akhir, $baris->satuan, $scannedItem->unit);
        });

        $saldo = round($saldo, 2);
        $qty = round((float) $scannedItem->qty, 2);

        return [
            'qty_scanned_item' => $qty,
            'saldo_mutasi' => $saldo,
            'selisih' => round($qty - $saldo, 2),
        ];
    }

    /**
     * [id_roll => [no_form, ...]] roll yang masih aktif :
     * - ada di form cutting (form & marker tidak cancel) yang belum SELESAI PENGERJAAN, atau detail roll-nya masih 'not complete'
     * - ada di form piece yang belum complete
     */
    protected function daftarRollAktif($idRoll = null)
    {
        $formCutting = DB::table('form_cut_input_detail as fd')->
            join('form_cut_input as f', 'f.id', '=', 'fd.form_cut_id')->
            select('fd.id_roll', 'f.no_form')->
            whereNotNull('fd.id_roll')->
            whereRaw($this->cuttingService->sqlFormCutTidakCancel('fd.form_cut_id'))->
            where(function ($q) {
                $q->whereRaw("COALESCE(f.status, '') != 'SELESAI PENGERJAAN'")->
                    orWhere('fd.status', 'not complete');
            })->
            when($idRoll, fn ($q) => $q->where('fd.id_roll', $idRoll))->
            distinct()->
            get();

        $formPiece = DB::table('form_cut_piece_detail as pd')->
            leftJoin('form_cut_piece as p', 'p.id', '=', 'pd.form_id')->
            select('pd.id_roll', 'p.no_form')->
            whereNotNull('pd.id_roll')->
            whereRaw("COALESCE(pd.status, '') != 'complete'")->
            when($idRoll, fn ($q) => $q->where('pd.id_roll', $idRoll))->
            distinct()->
            get();

        $hasil = [];
        foreach ($formCutting->concat($formPiece) as $form) {
            $hasil[$form->id_roll][] = $form->no_form ?? '-';
        }

        foreach ($hasil as $roll => $noForm) {
            $hasil[$roll] = array_values(array_unique($noForm));
        }

        return $hasil;
    }

    protected function samakanSatuan($qty, $dariSatuan, $keSatuan)
    {
        $dari = strtoupper(trim((string) $dariSatuan));
        $ke = strtoupper(trim((string) $keSatuan));

        if (in_array($dari, ['YRD', 'YARD']) && $ke == 'METER') {
            return $qty * self::YARD_KE_METER;
        }

        if ($dari == 'METER' && in_array($ke, ['YRD', 'YARD'])) {
            return $qty / self::YARD_KE_METER;
        }

        return $qty;
    }

    protected function satuanPcs($satuan)
    {
        return in_array(strtoupper(trim((string) $satuan)), ['PCS', 'PCE']);
    }

    protected function namaUser()
    {
        return Auth::user() ? Auth::user()->username : 'System';
    }
}
