<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use \avadim\FastExcelLaravel\Excel as FastExcel;

class PengeluaranBarangJadiSoController extends Controller
{
    // Penanda bppb retur, sama dengan FinishGoodReturController::store & yang dibaca pemasukan
    // (remark tidak dicek: retur lama remark-nya berisi catatan user)
    private $retur = "coalesce(bppb.status_retur, '') = 'Y'";

    // Daftar pengeluaran (pola sama dengan PemasukanBarangJadiSoController::index)
    public function index(Request $request)
    {
        if ($request->ajax()) {
            return response()->json(['data' => $this->getListBppb($request->dateFrom, $request->dateTo)]);
        }

        return view(
            'finish_good.pengeluaran_barang_jadi_so',
            [
                'page' => 'dashboard_finish_good',
                "subPageGroup" => "finish_good_pengeluaran",
                "subPage" => "finish_good_pengeluaran",
                "containerFluid" => true,
            ]
        );
    }

    public function export_excel(Request $request)
    {
        $from = $request->from ?: date('Y-m-d');
        $to = $request->to ?: date('Y-m-d');
        $rows = $this->getList($from, $to);
        $border = \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN;

        $excel = FastExcel::create('Pengeluaran Barang Jadi SO');
        $sheet = $excel->getSheet();
        $sheet->setColWidth('A:S', 20); // 19 kolom, lebar sama semua

        $sheet->writeRow(['Laporan Pengeluaran Barang Jadi SO'])->applyFontStyleBold()->applyFontSize(14);
        $sheet->writeRow(['Periode ' . date('d-M-Y', strtotime($from)) . ' s/d ' . date('d-M-Y', strtotime($to))])->applyFontStyleBold();
        $sheet->writeRow(['']);

        $sheet->writeRow([
            'No. BPPB', 'No. Trans', 'Tgl. BPPB', 'Buyer', 'Sent To', 'Jenis Pengeluaran', 'Jenis Dok', 'Invoice', 'Remark', 'PO',
            'WS', 'Style', 'Color', 'Size', 'Qty', 'Unit', 'Grade', 'User', 'Tgl. Input',
        ])->applyFontStyleBold()->applyBorder($border);

        $total = 0;
        foreach ($rows as $r) {
            $total += (int) $r->qty;
            $sheet->writeRow(array_map(fn ($v) => $v ?? '', [
                $r->bppbno_int, $r->bppbno, $r->bppbdate, $r->buyer, $r->sent_to, $r->jenis_trans, $r->jenis_dok, $r->invno, $r->remark, $r->po,
                $r->ws, $r->styleno, $r->color, $r->size, (int) $r->qty, $r->unit, $r->grade, $r->username, $r->dateinput,
            ]))->applyBorder($border);
        }

        $sheet->writeRow([
            'Total', '', '', '', '', '', '', '', '', '', '', '', '', '', $total, 'PCS', '', '', '',
        ])->applyFontStyleBold()->applyBorder($border);

        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('xlsx_export_') . '.xlsx';
        $excel->save($tmpFile);

        return response()->download($tmpFile, "Laporan Pengeluaran Barang Jadi SO {$from} sampai {$to}.xlsx")->deleteFileAfterSend(true);
    }

    // Cetak Surat Jalan per BPPB, sama dengan ERP cetaksj_fg.php?mode=Out (list mod=32z)
    public function export_pdf(Request $request)
    {
        $bppbno = (string) $request->bppbno;
        $sb = DB::connection('mysql_sb');

        $company = $sb->selectOne("select * from mastercompany where company != '' limit 1");

        // Header BPPB (SJ/Inv, Tgl BPPB, Dok BC, notes)
        $head = $sb->selectOne("
            select a.invno, a.bppbdate, a.jenis_dok, a.bcno, a.bcdate, a.remark, a.bpbno_ro
            from bppb a
            where a.bppbno = ?
            limit 1
        ", [$bppbno]);
        abort_if(! $head, 404, 'BPPB tidak ditemukan');

        // BPPB retur (akhiran R): tampilkan juga BC In dari bpb asalnya
        $bcIn = null;
        if (substr($bppbno, -1) == 'R') {
            $bcIn = $sb->selectOne("select jenis_dok, bcno, bcdate from bpb where bpbno = ? limit 1", [$head->bpbno_ro]);
        }

        // No transaksi, sent to, pembuat & yang konfirmasi
        $trans = $sb->selectOne("
            select if(a.bppbno_int <> '', a.bppbno_int, a.bppbno) as trans_no, a.bppbdate as trans_date, a.dateinput,
                s.supplier, s.alamat, s.alamat2, a.username, a.confirm_by, a.confirm_date
            from bppb a
            inner join mastersupplier s on a.id_supplier = s.id_supplier
            where a.bppbno = ?
            limit 1
        ", [$bppbno]);

        // Detail FG: WS, Style, Nama Barang, PO (buyerno), Dest, Color, Size, Jumlah, Satuan, No. SO
        $rows = $sb->select("
            select ac.kpno as ws,
                ifnull(ac.styleno, s.styleno) as styleno,
                concat(s.goods_code, ' - ', s.itemname) as nama_barang,
                ifnull(so.buyerno, s.buyerno) as po,
                ifnull(sod.dest, '-') as dest,
                ifnull(sod.color, s.color) as color,
                ifnull(sod.size, s.size) as size,
                a.qty,
                a.unit,
                so.so_no
            from bppb a
            inner join masterstyle s on a.id_item = s.id_item
            left join so_det sod on sod.id = a.id_so_det
            left join so on so.id = sod.id_so
            left join act_costing ac on so.id_cost = ac.id
            where a.bppbno = ?
            order by a.id
        ", [$bppbno]);

        $tgl = fn ($d) => ($d && $d != '0000-00-00') ? date('d M Y', strtotime($d)) : '';
        $remark = trim((string) $head->remark);
        $data = [
            'company' => $company,
            'head' => $head,
            'bcIn' => $bcIn,
            'trans' => $trans,
            'tgl' => $tgl,
            'notes' => in_array($remark, ['', '*', '-']) ? '' : $remark,
            'qr' => base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(140)->margin(1)->errorCorrection('L')
                ->generate($trans->trans_no ?? $bppbno)),
        ];

        $total = collect($rows)->sum('qty');

        $build = function ($pindah) use ($data, $rows, $total, &$sendiri) {
            $mpdf = new \Mpdf\Mpdf([
                'tempDir' => storage_path('app/mpdf'),
                'format' => 'A4',
                'orientation' => 'P',
                'default_font_size' => 9,
                'default_font' => 'dejavusanscondensed',
                'margin_left' => 5,
                'margin_right' => 5,
                'margin_top' => 10,
                'setAutoTopMargin' => 'stretch', 
                'autoMarginPadding' => 4,
                'margin_bottom' => 5,
                'margin_header' => 5,
                'margin_footer' => 1,
            ]);
            $mpdf->SetTitle('Laporan');
            $mpdf->SetHTMLHeader(view('finish_good.pdf.pengeluaran_barang_jadi_so_header', $data)->render());

            $view = 'finish_good.pdf.pengeluaran_barang_jadi_so_pdf';
            $awal = array_slice($rows, 0, count($rows) - $pindah);
            $mpdf->WriteHTML(view($view, array_merge($data, ['part' => 'table', 'rows' => $awal, 'start' => 0, 'showTotal' => $pindah == 0, 'total' => $total]))->render());
            if ($pindah > 0) {
                $mpdf->AddPage();
                $mpdf->WriteHTML(view($view, array_merge($data, ['part' => 'table', 'rows' => array_slice($rows, -$pindah), 'start' => count($awal), 'showTotal' => true, 'total' => $total]))->render());
            }
            $halTabel = $mpdf->page;
            $mpdf->WriteHTML(view($view, array_merge($data, ['part' => 'sign']))->render());
            $sendiri = $mpdf->page > $halTabel; // tanda tangan terlempar sendirian ke halaman baru

            return $mpdf;
        };

        $mpdf = $build(0);
        if ($sendiri && count($rows) > 1) {
            // Jangan ada halaman yang isinya cuma tanda tangan: 3 baris terakhir ikut pindah ke halaman terakhir
            $mpdf = $build(min(3, count($rows) - 1));
        }

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . preg_replace('/[^A-Za-z0-9]/', '_', $trans->trans_no ?? $bppbno) . '.pdf"',
        ]);
    }

    // List index: 1 baris per BPPB, qty dijumlah; PO & WS digabung (style/color/size per item tidak ditampilkan).
    // Dikelompokkan dari getList supaya PO (fg_fg_out) tetap sama dengan export.
    private function getListBppb($from, $to)
    {
        $gab = fn ($items, $f) => $items->pluck($f)->filter(fn ($v) => $v !== null && $v !== '' && $v !== '-')
            ->flatMap(fn ($v) => explode(', ', $v))->unique()->sort()->implode(', ') ?: '-';

        return collect($this->getList($from, $to))
            ->groupBy('bppbno')
            ->map(function ($items) use ($gab) {
                $r = clone $items->first();
                unset($r->styleno, $r->color, $r->size);
                $r->po = $gab($items, 'po');
                $r->ws = $gab($items, 'ws');
                $r->qty = $items->sum('qty');
                $r->dateinput = $items->max('dateinput');
                if ($r->cancel == 'Y') {
                    $r->status = 'Cancelled';
                } elseif ($r->confirm == 'Y') {
                    $r->status = trim("{$r->confirm_by} {$r->confirm_date}"); 
                } else {
                    $r->status = '-';
                }
                $r->can_print = $r->cancel != 'Y' && ($r->out_to == 'INTERNAL' || $r->confirm == 'Y');

                return $r;
            })
            ->values()
            ->all();
    }

    // bppb SJ-FG per tanggal. PO dari fg_fg_out (no_sb = bppbno_int, atau bppbno kalau bppbno_int kosong; sama dengan store).
    // PO diambil terpisah lewat koneksi laravel_nds dengan no_sb sebagai parameter (bukan subquery antar database,
    // yang membuat index no_sb tidak terpakai -> full scan fg_fg_out per baris), lalu dipasangkan di PHP.
    private function getList($from, $to)
    {
        $from = $from ?: date('Y-m-d');
        $to = $to ?: date('Y-m-d');

        $rows = DB::connection('mysql_sb')->select("
            select a.bppbno_int,
                a.bppbno,
                a.bppbdate,
                b.supplier as buyer,
                s.supplier as sent_to,
                a.jenis_trans,
                a.jenis_dok,
                a.invno,
                a.remark,
                a.id_so_det,
                ws.ws,
                ws.styleno,
                ws.color,
                ws.size,
                a.qty,
                a.unit,
                a.grade,
                a.username,
                a.dateinput,
                a.confirm,
                a.confirm_by,
                a.confirm_date,
                a.cancel,
                if(s.area = 'F' or s.area = 'LINE', 'INTERNAL', 'EXTERNAL') as out_to
            from bppb a
            left join mastersupplier s on s.id_supplier = a.id_supplier
            left join mastersupplier b on b.id_supplier = a.id_buyer
            left join laravel_nds.master_sb_ws ws on ws.id_so_det = a.id_so_det
            where left(a.bppbno, 5) = 'SJ-FG'
                and a.bppbdate >= ? and a.bppbdate <= ?
            order by a.dateinput desc, a.bppbdate desc, a.bppbno desc, a.id
        ", [$from, $to]);

        $noSb = fn ($r) => trim((string) $r->bppbno_int) !== '' ? $r->bppbno_int : $r->bppbno;
        $nos = array_values(array_unique(array_map($noSb, $rows)));

        $poMap = [];
        foreach (array_chunk($nos, 500) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            foreach (DB::select("
                select no_sb, id_so_det, group_concat(distinct po order by po separator ', ') po
                from fg_fg_out
                where no_sb in ($in) and coalesce(po, '') <> ''
                group by no_sb, id_so_det
            ", $chunk) as $p) {
                $poMap[$p->no_sb . '|' . $p->id_so_det] = $p->po;
            }
        }

        foreach ($rows as $r) {
            $r->po = $poMap[$noSb($r) . '|' . $r->id_so_det] ?? '-';
            unset($r->id_so_det);
        }

        return $rows;
    }

    public function create(Request $request)
    {
        // Sent To = semua customer, sama dengan ERP bppb_so_new.php (mod=321, mode=FG)
        $customers = DB::connection('mysql_sb')->select("
            select id_supplier, supplier
            from mastersupplier
            where tipe_sup = 'C'
            order by supplier
        ");

        // Buyer = customer yang punya WS (act_costing, cost_date sama dengan get_ref; PO selalu dari WS tsb),
        // ditambah buyer otomatis SEWING (Retur ke Produksi) & BARANG JADI STOCK (Pengiriman ke Gudang Barang Jadi).
        // Penanda untuk saring buyer per jenis di halaman (sama dengan saringan WS di setupRef):
        // ws_sm = jumlah WS berawalan SM/, ws_non_sm = WS selain SM/, ada_po = punya PO di ppic_master_so (sama dengan get_ref)
        $buyers = DB::connection('mysql_sb')->select("
            select ms.id_supplier, ms.supplier,
                coalesce(w.ws_sm, 0) ws_sm,
                coalesce(w.ws_non_sm, 0) ws_non_sm,
                coalesce(pp.ada_po, 0) ada_po
            from mastersupplier ms
            left join (
                select id_buyer,
                    sum(upper(trim(kpno)) like 'SM/%') ws_sm,
                    sum(upper(trim(kpno)) not like 'SM/%') ws_non_sm
                from act_costing
                where cost_date >= '2022-01-01'
                group by id_buyer
            ) w on w.id_buyer = ms.id_supplier
            left join (
                select ac.id_buyer, 1 ada_po
                from laravel_nds.master_sb_ws m
                inner join laravel_nds.ppic_master_so p on p.id_so_det = m.id_so_det
                inner join act_costing ac on ac.id = m.id_act_cost
                where ac.cost_date >= '2022-01-01' and p.po is not null and p.po != ''
                group by ac.id_buyer
            ) pp on pp.id_buyer = ms.id_supplier
            where ms.tipe_sup = 'C'
                and (w.id_buyer is not null or upper(ms.supplier) in ('SEWING', 'BARANG JADI STOCK'))
            order by ms.supplier
        ");

        // Jenis pengeluaran gudang FG (ERP bppb_so_new.php)
        $jenisPengeluaran = DB::connection('mysql_sb')->select("
            select nama_trans
            from mastertransaksi
            where jenis_trans = 'OUT' and jns_gudang = 'FG'
            order by id
        ");

        // Type document, sama dengan ERP bppb_so_new.php: kode_pilihan tergantung status perusahaan
        $company = DB::connection('mysql_sb')->selectOne("select status_company from mastercompany where company != '' limit 1");
        $stCompany = $company->status_company ?? '';
        if ($stCompany == 'KITE') {
            $statusKb = 'Status KITE Out';
        } elseif ($stCompany == 'PLB') {
            $statusKb = 'Status PLB Out';
        } else {
            $statusKb = 'Status KB Out';
        }
        $jenisDokumen = DB::connection('mysql_sb')->select("
            select nama_pilihan
            from masterpilihan
            where kode_pilihan = ?
            order by nama_pilihan
        ", [$statusKb]);

        return view(
            'finish_good.pengeluaran_barang_jadi_so_create',
            [
                'buyers' => $buyers,
                'customers' => $customers,
                'jenisPengeluaran' => $jenisPengeluaran,
                'jenisDokumen' => $jenisDokumen,
                'page' => 'dashboard_finish_good',
                "subPageGroup" => "finish_good_pengeluaran",
                "subPage" => "finish_good_pengeluaran",
                "containerFluid" => true,
            ]
        );
    }

    // Agent milik buyer (master_agent), bagian kedua ERP ajax_bppb_so_new.php (modeajax=cari_list_sent).
    // Buyer sendiri & customer lain sudah ada di halaman, jadi di sini cukup agent-nya.
    public function get_sent_to(Request $request)
    {
        $idBuyer = $request->id_buyer;
        if (! $idBuyer) {
            return response()->json([]);
        }

        $rows = DB::connection('mysql_sb')->select("
            select id_agent as id, agent as text from master_agent where id_buyer = ?
            order by agent asc
        ", [$idBuyer]);

        return response()->json($rows);
    }


    // Pilihan Referensi Order milik buyer (sama sumbernya dengan ERP bppb_so_new.php, tanpa filter status_input):
    // - ws: act_costing buyer tsb (cost_date >= 2022-01-01, sama dengan combo WS di ERP), value = id act_costing
    // - po: PO dari laravel_nds.ppic_master_so (so.id_cost -> master_sb_ws.id_act_cost -> ppic_master_so.id_so_det),
    //   beserta id WS di dalamnya
    public function get_ref(Request $request)
    {
        // Buyer BARANG JADI STOCK (all_ws=1, otomatis saat Pengiriman ke Gudang Barang Jadi): WS semua buyer
        // (act_costing, cost_date sama dengan WS buyer biasa), tanpa PO -> detail pakai detailPerSo
        if ($request->boolean('all_ws')) {
            $ws = DB::connection('mysql_sb')->select("
                select id, kpno, styleno
                from act_costing
                where cost_date >= '2022-01-01'
                order by kpno
            ");

            return response()->json(['ws' => $ws, 'po' => []]);
        }

        // Buyer SEWING (all=1, otomatis saat Retur ke Produksi): PO & WS diambil dari sumber detailPerPo
        // (master_sb_ws + ppic_master_so) semuanya, tanpa filter buyer
        if ($request->boolean('all')) {
            $ws = DB::connection('mysql_sb')->select("
                select m.id_act_cost as id, max(m.ws) as kpno, max(m.styleno) as styleno
                from laravel_nds.master_sb_ws m
                inner join laravel_nds.ppic_master_so p on p.id_so_det = m.id_so_det
                where p.po is not null and p.po != ''
                group by m.id_act_cost
                order by kpno
            ");

            $po = DB::connection('mysql_sb')->select("
                select p.po,
                    group_concat(distinct m.id_act_cost order by m.ws separator ',') as ws_ids
                from laravel_nds.master_sb_ws m
                inner join laravel_nds.ppic_master_so p on p.id_so_det = m.id_so_det
                where p.po is not null and p.po != ''
                group by p.po
                order by p.po
            ");

            return response()->json(['ws' => $ws, 'po' => $po]);
        }

        $idBuyer = $request->id_buyer;
        if (! $idBuyer) {
            return response()->json(['ws' => [], 'po' => []]);
        }

        $ws = DB::connection('mysql_sb')->select("
            select id, kpno, styleno
            from act_costing
            where cost_date >= '2022-01-01' and id_buyer = ?
            order by kpno
        ", [$idBuyer]);

        $po = DB::connection('mysql_sb')->select("
            select p.po,
                group_concat(distinct ac.id order by ac.kpno separator ',') as ws_ids
            from laravel_nds.master_sb_ws m
            inner join laravel_nds.ppic_master_so p on p.id_so_det = m.id_so_det
            inner join act_costing ac on ac.id = m.id_act_cost
            where ac.cost_date >= '2022-01-01' and ac.id_buyer = ?
                and p.po is not null and p.po != ''
            group by p.po
            order by p.po
        ", [$idBuyer]);

        return response()->json(['ws' => $ws, 'po' => $po]);
    }

    // Detail barang. Pilih berdasarkan WS -> ws_ids (id act_costing). Pilih berdasarkan PO -> ppic_master_so.po = po (WS milik buyer).
    // Dua query terpisah:
    // - detailPerPo: mode PO, atau mode WS untuk Retur ke Produksi (per_po=1). Satu baris per so_det + PO dari ppic_master_so.
    // - detailPerSo: selain itu (termasuk Penjualan Lokal / Ekspor mode WS), sama dengan ERP (Signalbit) yang tidak punya PO. Satu baris per so_det.
    public function get_detail(Request $request)
    {
        return response()->json($this->detailRows($request)[0]);
    }

    // Baris detail + mode per PO, dipakai get_detail & store (store menghitung ulang stok dari data terbaru)
    private function detailRows(Request $request)
    {
        // PO bisa lebih dari satu (po[]); tetap terima string tunggal
        $po = array_values(array_unique(array_filter(array_map(fn ($p) => trim((string) $p), (array) $request->input('po', [])), 'strlen')));
        $perPo = $po || $request->boolean('per_po');
        $inPo = implode(',', array_fill(0, count($po), '?'));

        if ($po && $request->boolean('all')) {
            // Buyer SEWING: PO tidak difilter buyer, sama dengan get_ref all=1
            $ids = array_map(fn ($r) => (int) $r->id_cost, DB::connection('mysql_sb')->select("
                select distinct m.id_act_cost as id_cost
                from laravel_nds.master_sb_ws m
                inner join laravel_nds.ppic_master_so p on p.id_so_det = m.id_so_det
                where p.po in ($inPo)
            ", $po));
        } elseif ($po) {
            $ids = array_map(fn ($r) => (int) $r->id_cost, DB::connection('mysql_sb')->select("
                select distinct m.id_act_cost as id_cost
                from laravel_nds.master_sb_ws m
                inner join laravel_nds.ppic_master_so p on p.id_so_det = m.id_so_det
                inner join act_costing ac on ac.id = m.id_act_cost
                where p.po in ($inPo) and ac.id_buyer = ?
            ", array_merge($po, [$request->id_buyer])));
        } else {
            $ids = array_map('intval', (array) $request->input('ws_ids', []));
        }
        $ids = array_values(array_filter($ids));
        if (! $ids) {
            return [[], $perPo];
        }
        $idCost = implode(',', $ids); // sudah di-intval, aman dipakai di IN (...)
        $tgl = date('Y-m-d');

        $rows = $perPo
            ? $this->detailPerPo($idCost, $tgl, $po)
            : $this->detailPerSo($idCost, $tgl);

        return [$rows, $perPo];
    }

    // Carton untuk Retur ke Produksi, per baris (id_so_det + PO): keys[] = "id_so_det|po".
    // Respon: {"id_so_det|po": [{id, id_ppic, dest, no_carton, barcode, qty}, ...]}
    public function get_carton(Request $request)
    {
        return response()->json($this->cartonRows((array) $request->input('keys', [])));
    }

    // Carton full per id_ppic + id_so_det + carton (PO + dest + no_carton) dari packing_master_packing_list.
    // Full = jumlah scan packing_packing_out_scan >= qty packing list carton tsb.
    // Scan dicocokkan per carton + id_so_det, scan lama yang id_so_det-nya kosong / tidak cocok lewat barcode
    // (sama dengan PackingListController::show_preview_packing_list).
    // Carton yang sudah diretur scan-nya dihapus (lihat store), jadi otomatis tidak full lagi sampai di-scan ulang.
    // id carton = "id_ppic|dest|no_carton".
    private function cartonRows(array $keys)
    {
        $pairs = [];
        foreach ($keys as $k) {
            [$soDet, $po] = array_pad(explode('|', (string) $k, 2), 2, '');
            if ((int) $soDet && trim($po) !== '') {
                $pairs[(int) $soDet . '|' . trim($po)] = [(int) $soDet, trim($po)];
            }
        }
        if (! $pairs) {
            return (object) [];
        }
        $pos = array_values(array_unique(array_column($pairs, 1)));
        $soDets = implode(',', array_unique(array_column($pairs, 0))); // sudah int
        $inPo = implode(',', array_fill(0, count($pos), '?'));
        // Carton yang berisi so_det yang ditampilkan; scan & isi carton hanya diambil dari carton ini
        $ctn = "select distinct po, dest, no_carton from packing_master_packing_list where po in ($inPo) and id_so_det in ($soDets)";

        // Dipecah jadi query sederhana yang langsung pakai index (po, dest, no_carton, id_so_det, barcode):
        // idx_pl_carton (packing list) & idx_pl_scan (scan, covering). Pencocokan k1/k2 dikerjakan di PHP.
        // 1) Isi lengkap carton tsb (termasuk so_det lain di carton yang sama, untuk pencocokan barcode)
        $plRows = DB::select("
            select straight_join x.po, x.dest, x.no_carton, x.id_so_det, x.barcode,
                max(x.id_ppic_master_so) as id_ppic, sum(x.qty) as qty
            from ($ctn) c
            inner join packing_master_packing_list x on x.po = c.po and x.dest = c.dest and x.no_carton = c.no_carton
            group by x.po, x.dest, x.no_carton, x.id_so_det, x.barcode
        ", $pos);
        if (! $plRows) {
            return (object) [];
        }
        // 2) Jumlah scan per carton + id_so_det + barcode
        $scanRows = DB::select("
            select straight_join s.po, s.dest, s.no_carton, s.id_so_det, s.barcode, count(*) as n
            from ($ctn) c
            inner join packing_packing_out_scan s on s.po = c.po and s.dest = c.dest and s.no_carton = c.no_carton
            group by s.po, s.dest, s.no_carton, s.id_so_det, s.barcode
        ", $pos);

        // Kunci dinormalisasi (MySQL membandingkan tanpa beda huruf besar/kecil & spasi di belakang)
        $nk = fn (...$v) => implode("\0", array_map(fn ($x) => strtoupper(rtrim((string) $x)), $v));

        // Per carton + so_det: qty, id_ppic, barcode; k1 = so_det di carton, k2 = barcode -> min so_det di carton
        $items = [];
        $k1 = [];
        $k2 = [];
        foreach ($plRows as $r) {
            $c = $nk($r->po, $r->dest, $r->no_carton);
            $so = (int) $r->id_so_det;
            $it = &$items[$c . "\0" . $so];
            $it = $it ?? ['po' => $r->po, 'dest' => $r->dest, 'no_carton' => $r->no_carton, 'id_so_det' => $so,
                'id_ppic' => null, 'barcode' => '', 'qty' => 0, 'scan' => 0];
            $it['qty'] += (int) $r->qty;
            $it['id_ppic'] = max($it['id_ppic'] ?? 0, (int) $r->id_ppic) ?: null;
            $it['barcode'] = max($it['barcode'], (string) $r->barcode);
            unset($it);
            $k1[$c][$so] = true;
            $b = $nk($r->barcode);
            $k2[$c][$b] = isset($k2[$c][$b]) ? min($k2[$c][$b], $so) : $so;
        }

        // Scan masuk ke so_det lewat id_so_det (kalau ada di carton), selain itu lewat barcode
        // (sama dengan PackingOutScanController::getCartonData)
        foreach ($scanRows as $s) {
            $c = $nk($s->po, $s->dest, $s->no_carton);
            $so = $s->id_so_det !== null && isset($k1[$c][(int) $s->id_so_det]) ? (int) $s->id_so_det : ($k2[$c][$nk($s->barcode)] ?? null);
            if ($so !== null && isset($items[$c . "\0" . $so])) {
                $items[$c . "\0" . $so]['scan'] += (int) $s->n;
            }
        }

        // Barcode '-' diganti barcode ppic_master_so (sama dengan getCartonData)
        $pp = [];
        if (collect($items)->contains(fn ($it) => $it['barcode'] === '-')) {
            foreach (DB::select("
                select po, dest, id_so_det, max(barcode) as barcode
                from ppic_master_so
                where po in ($inPo) and id_so_det in ($soDets)
                group by po, dest, id_so_det
            ", $pos) as $p) {
                $pp[$nk($p->po, $p->dest, $p->id_so_det)] = $p->barcode;
            }
        }

        // Hanya so_det + PO baris detail, carton full (scan >= qty packing list)
        $out = [];
        foreach ($items as $it) {
            $k = $it['id_so_det'] . '|' . $it['po'];
            if (! isset($pairs[$k]) || $it['qty'] <= 0 || $it['scan'] < $it['qty']) {
                continue;
            }
            $barcode = $it['barcode'] === '-' ? ($pp[$nk($it['po'], $it['dest'], $it['id_so_det'])] ?? '-') : $it['barcode'];
            $out[$k][] = [
                'id'        => $it['id_ppic'] . '|' . $it['dest'] . '|' . $it['no_carton'],
                'id_ppic'   => $it['id_ppic'],
                'dest'      => $it['dest'],
                'no_carton' => $it['no_carton'],
                'barcode'   => $barcode,
                'qty'       => $it['qty'],
            ];
        }
        foreach ($out as &$list) {
            usort($list, fn ($a, $b) => [$a['dest'], (int) $a['no_carton'], $a['no_carton']] <=> [$b['dest'], (int) $b['no_carton'], $b['no_carton']]);
        }
        unset($list);

        return (object) $out;
    }

    // Kondisi scan milik satu carton + id_so_det (alias s = packing_packing_out_scan), pencocokan sama dengan cartonRows.
    // Binding: po, dest, no_carton, id_so_det
    private function scanCartonWhere()
    {
        return "s.po = ? and s.dest = ? and s.no_carton = ?
            and coalesce(
                (select k1.id_so_det from packing_master_packing_list k1
                    where k1.po = s.po and k1.dest = s.dest and k1.no_carton = s.no_carton and k1.id_so_det = s.id_so_det limit 1),
                (select min(k2.id_so_det) from packing_master_packing_list k2
                    where k2.po = s.po and k2.dest = s.dest and k2.no_carton = s.no_carton and k2.barcode = s.barcode)
            ) = ?";
    }

    // Simpan BPPB FG, sama dengan ERP s_bppb_so_new.php (mod=321, mode=FG):
    // - bppbno     : urutkan("Add_BPPB","FG") -> tempbpb 'O.FG' + 1, format SJ-FG00001
    //                buyer 1384 -> urutkan("Add_RO","FG") -> tempbpb 'RO.FG' + 1, format SJ-FG00001-R
    // - bppbno_int : kalau gen_nomor_int = 'Y' -> urutkan_inq("{MAP_MAT_FG}-OUT-yyyy", "{MAP_MAT_FG}/OUT/mmyy") (buyer 1384: /RO/),
    //                tahun & bulan dari BPPB Date
    // - Retur ke Produksi: bppbno_int /RO/, bppb.remark 'RETUR', status_retur 'Y', fg_fg_out status 'RETUR'
    //                (sama dengan FinishGoodReturController::store, dibaca pemasukan sebagai retur)
    // - bppb       : 1 baris per so_det, id_supplier = Sent To (id customer / id agent), id_buyer = Buyer
    // - act_hist   : log setiap query (insert_log)
    // Tambahan NDS: baris per PO ikut dicatat ke laravel_nds.fg_fg_out (no_sb = bppbno_int) supaya stok per PO berkurang.
    // Qty divalidasi ulang di server: tidak boleh melebihi Stok Grade terpilih.
    public function store(Request $request)
    {
        // TRIAL: aktif (tidak di-comment) = selalu gagal, tidak ada yang disimpan. Di-comment = simpan jalan.
        // return response()->json(['message' => 'Trial: simpan dinonaktifkan sementara.'], 422);

        $request->validate([
            'id_buyer'          => 'required|integer',
            'sent_to'           => ['required', 'regex:/^[CA]\|\d+$/'],
            'jenis_pengeluaran' => 'required',
            'jenis_dokumen'     => 'required',
            'invoice'           => 'required',
            'grade'             => 'required|in:A,B,C',
            'bppb_date'         => 'required|date_format:Y-m-d',
            'lines'             => 'required|array|min:1',
            'lines.*.id_so_det' => 'required|integer',
            'lines.*.qty'       => 'required|integer|min:1',
        ]);

        if (checkClosingDate($request->bppb_date)) {
            return response()->json(['message' => 'BPPB Date sudah masuk periode closing (sampai ' . periodeClosing() . ').'], 422);
        }

        // Kunci simpan (sama dengan PemasukanBarangJadiSoController::store): dua tab / user yang simpan bersamaan harus antri,
        // supaya cek stok di storeLocked selalu melihat BPPB yang baru saja tersimpan (tidak bisa lolos dua-duanya)
        $lockName = 'pbj_out_store';
        $lock = DB::selectOne("SELECT GET_LOCK(?, 30) AS acquired", [$lockName]);
        if (! $lock || $lock->acquired != 1) {
            return response()->json(['message' => 'Sedang ada proses simpan lain, silakan coba lagi.'], 423);
        }

        try {
            return $this->storeLocked($request);
        } finally {
            DB::select("SELECT RELEASE_LOCK(?)", [$lockName]);
        }
    }

    // Isi store (dipanggil di dalam kunci GET_LOCK): cek stok terbaru lalu insert bppb / fg_fg_out
    private function storeLocked(Request $request)
    {
        // Stok dihitung ulang dengan parameter yang sama dengan tampilan (po / ws_ids / per_po)
        [$rows, $perPo] = $this->detailRows($request);
        $g = strtolower($request->grade);
        $key = fn ($idSoDet, $po) => $perPo ? $idSoDet . '|' . $po : (string) $idSoDet;
        $detail = collect($rows)->keyBy(fn ($r) => $key($r->id, $r->po_ppic ?? ''));

        $isRetur = trim(str_replace("'", '', $request->jenis_pengeluaran)) === 'Retur ke Produksi';
        $lines = collect($request->lines)->map(fn ($l) => [
            'id_so_det' => (int) $l['id_so_det'],
            'po'        => $perPo ? trim((string) ($l['po'] ?? '')) : '',
            'qty'       => (int) $l['qty'],
            // Retur: id carton terpilih ("id_ppic|dest|no_carton"), qty = total qty carton
            'cartons'   => $isRetur ? array_values(array_unique(array_map('strval', (array) ($l['cartons'] ?? [])))) : [],
        ]);

        $errors = [];
        foreach ($lines as $l) {
            $r = $detail->get($key($l['id_so_det'], $l['po']));
            if (! $r) {
                $errors[] = "so_det {$l['id_so_det']}" . ($l['po'] !== '' ? " PO {$l['po']}" : '') . ' tidak ditemukan di referensi yang dipilih';
                continue;
            }
            $stok = max(0, (int) $r->{"qty_in_$g"} - (int) $r->{"qty_out_$g"} - (int) $r->{"qty_ret_$g"});
            if ($l['qty'] > $stok) {
                $errors[] = ($perPo ? "PO {$l['po']} " : '') . "{$r->color} {$r->size}: qty {$l['qty']} melebihi stok grade {$request->grade} ({$stok})";
            }
        }
        // bppb tidak punya kolom PO; stok keluar per PO dihitung dari bppb (so_det) + fg_fg_out (so_det + PO) dengan no_sb sama,
        // jadi satu so_det dengan 2 PO dalam satu BPPB akan terhitung dobel -> harus disimpan terpisah
        if ($perPo) {
            foreach ($lines->groupBy('id_so_det') as $items) {
                if ($items->pluck('po')->unique()->count() > 1) {
                    $r = $detail->get($key($items[0]['id_so_det'], $items[0]['po']));
                    $errors[] = "{$r->color} {$r->size} diisi untuk lebih dari satu PO (" . $items->pluck('po')->unique()->implode(', ') . '), simpan terpisah per PO';
                }
            }
        }
        // Retur: carton dicek ulang dari data terbaru (masih full & milik baris tsb), qty baris harus = total qty carton
        $cartonPick = []; // "id_so_det|po" => [carton, ...]
        if ($isRetur) {
            $avail = $this->cartonRows($lines->map(fn ($l) => $l['id_so_det'] . '|' . $l['po'])->all());
            foreach ($lines as $l) {
                $k = $l['id_so_det'] . '|' . $l['po'];
                $r = $detail->get($key($l['id_so_det'], $l['po']));
                $label = "PO {$l['po']} " . ($r ? "{$r->color} {$r->size}" : "so_det {$l['id_so_det']}");
                if (! $l['cartons']) {
                    $errors[] = "$label: carton belum dipilih";
                    continue;
                }
                $byId = collect($avail->{$k} ?? [])->keyBy('id');
                $pick = [];
                foreach ($l['cartons'] as $id) {
                    if (! $byId->has($id)) {
                        $errors[] = "$label: carton " . (explode('|', $id)[2] ?? $id) . ' sudah tidak tersedia (belum full / sudah diretur)';
                        continue;
                    }
                    $pick[] = $byId->get($id);
                }
                if (count($pick) === count($l['cartons']) && array_sum(array_column($pick, 'qty')) !== $l['qty']) {
                    $errors[] = "$label: qty {$l['qty']} tidak sama dengan total carton (" . array_sum(array_column($pick, 'qty')) . ')';
                }
                $cartonPick[$k] = $pick;
            }
        }
        if ($errors) {
            return response()->json(['message' => implode('<br>', array_unique($errors))], 422);
        }

        $sb = DB::connection('mysql_sb');
        $user = Auth::user()->name;
        $ip = $request->ip();
        $ipHost = $ip . '/' . gethostbyaddr($ip); // Trans_Host act_hist = "{user}/{ip}/{hostname}"
        $tgl = $request->bppb_date;
        $grade = 'GRADE ' . $request->grade;
        $idBuyer = (int) $request->id_buyer;
        $idSupplier = (int) explode('|', $request->sent_to)[1]; // ERP: id customer atau id agent langsung
        $invoice = strtoupper(trim(str_replace("'", '', $request->invoice))); // nb() ERP
        $remark = mb_substr(trim(str_replace("'", '', (string) $request->remark)), 0, 80);
        $jenisTrans = trim(str_replace("'", '', $request->jenis_pengeluaran));
        $ro = $idBuyer == 1384;
        // Retur ke Produksi -> dicatat sebagai retur, sama dengan modul finish_good_retur (FinishGoodReturController::store)
        // dan yang dibaca pemasukan (bppbno_int FG/RO%, bppb.remark RETUR, status_retur Y, fg_fg_out status RETUR)
        $retur = $jenisTrans === 'Retur ke Produksi';

        // unit / curr / price dari so (sama dengan isian itemunit/itemcurr/itemprice ERP)
        $soIds = $lines->pluck('id_so_det')->unique()->implode(',');
        $so = collect($sb->select("
            select sd.id, so.unit, so.curr, sd.price
            from so_det sd inner join so on sd.id_so = so.id
            where sd.id in ($soIds)
        "))->keyBy('id');

        $no = $sb->transaction(function () use ($sb, $lines, $detail, $key, $so, $request, $user, $ipHost, $tgl, $grade, $idBuyer, $idSupplier, $invoice, $remark, $jenisTrans, $ro, $retur, $perPo, $cartonPick) {
            // bppbno = urutkan(...) (di ERP tanpa act_hist)
            $n = $this->nextTempbpb($sb, $ro ? 'RO.FG' : 'O.FG', null);
            $bppbno = 'SJ-FG' . sprintf('%05d', $n) . ($ro ? '-R' : '');

            // bppbno_int = urutkan_inq(...) kalau gen_nomor_int = Y
            $bppbno_int = '';
            $comp = $sb->selectOne("select gen_nomor_int from mastercompany limit 1");
            if (($comp->gen_nomor_int ?? '') == 'Y') {
                $mat = $sb->selectOne("select nama_pilihan from masterpilihan where kode_pilihan = 'MAP_MAT_FG'")->nama_pilihan ?? 'FG';
                $time = strtotime($tgl);
                $n = $this->nextTempbpb($sb, $mat . '-OUT-' . date('Y', $time), '/' . $ipHost); // insert_log($sql,'')
                $bppbno_int = $mat . '/' . ($ro || $retur ? 'RO' : 'OUT') . '/' . date('my', $time) . '/' . sprintf('%05d', $n);
            }

            // bppb 1 baris per so_det. Retur: remark = 'RETUR' & status_retur = 'Y' (remark user pindah ke fg_fg_out)
            foreach ($lines->groupBy('id_so_det') as $idSoDet => $items) {
                $s = $so->get($idSoDet);
                $id_item = $this->cekMasterstyle($sb, $idSoDet, 'Function/' . $ipHost); // insert_log($sql,'Function')

                $this->execLog($sb, "insert into bppb (username,bppbno,bppbno_int,bppbdate,id_supplier,invno,jenis_dok,tujuan,
                    subtujuan,nomor_aju,tanggal_aju,bcno,bcdate,no_fp,tgl_fp,nomor_kk_bc,
                    id_item,id_so_det,qty,unit,curr,price,grade,stat_inv,id_buyer,jenis_trans,remark,status_retur)
                    values (?,?,?,?,?,?,?,'','','','','','','','','',?,?,?,?,?,?,?,'0',?,?,?,?)", [
                    $user, $bppbno, $bppbno_int, $tgl, $idSupplier, $invoice, $request->jenis_dokumen,
                    $id_item, $idSoDet, $items->sum('qty'), $s->unit ?? 'PCS', $s->curr ?? '', $s->price ?? 0, $grade,
                    $idBuyer, $jenisTrans, $retur ? 'RETUR' : $remark, $retur ? 'Y' : 'N',
                ], $user . '/' . $ipHost);
            }

            // Baris per PO -> fg_fg_out (pola sama dengan FinishGoodPengeluaranController::store, tanpa karton)
            // buyer = buyer milik PO (master_sb_ws.buyer per id_so_det, sama dengan FinishGoodReturController), bukan buyer terpilih: bppb boleh SEWING, fg_fg_out tetap buyer PO
            // (sama dengan FinishGoodReturController::store). Kalau kosong, pakai nama buyer terpilih.
            if ($perPo) {
                $buyerName = $sb->selectOne("select supplier from mastersupplier where id_supplier = ?", [$idBuyer])->supplier ?? '';
                $now = now();
                DB::transaction(function () use ($lines, $detail, $key, $bppbno_int, $bppbno, $tgl, $buyerName, $request, $invoice, $remark, $user, $now, $retur, $cartonPick) {
                    foreach ($lines as $l) {
                        $r = $detail->get($key($l['id_so_det'], $l['po']));
                        // Retur: 1 baris fg_fg_out per carton (id_ppic + id_so_det + carton), supaya tahu carton mana yang diretur.
                        // Scan carton tsb dicatat ke packing_packing_out_scan_log lalu dihapus dari packing_packing_out_scan
                        // (sama dengan FinishGoodReturController::store) -> carton bisa di-scan ulang.
                        if ($retur) {
                            foreach ($cartonPick[$l['id_so_det'] . '|' . $l['po']] ?? [] as $c) {
                                $buyerPo = trim((string) (DB::selectOne("select max(buyer) buyer from master_sb_ws where id_so_det = ?", [$l['id_so_det']])->buyer ?? '')) ?: $buyerName;
                                DB::insert("insert into fg_fg_out
                                    (no_sb,tgl_pengeluaran,buyer,id_ppic_master_so,id_so_det,barcode,qty,po,no_carton,dest,jenis_dok,invno,remark,status,created_at,updated_at,created_by)
                                    values (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [
                                    $bppbno_int ?: $bppbno, $tgl, $buyerPo, $c['id_ppic'], $l['id_so_det'], $c['barcode'], $c['qty'], $l['po'], $c['no_carton'], $c['dest'],
                                    $request->jenis_dokumen, $invoice, $remark ?: '-', 'RETUR', $now, $now, $user,
                                ]);
                                $bind = [$l['po'], $c['dest'], $c['no_carton'], $l['id_so_det']];
                                DB::insert("insert into packing_packing_out_scan_log
                                    (id_packing_Packing_out_scan, tgl_trans, barcode, po, dest, no_carton, created_at, updated_at, created_by)
                                    select s.id, s.tgl_trans, s.barcode, s.po, s.dest, s.no_carton, s.created_at, s.updated_at, s.created_by
                                    from packing_packing_out_scan s
                                    where {$this->scanCartonWhere()}", $bind);
                                DB::delete("delete s from packing_packing_out_scan s where {$this->scanCartonWhere()}", $bind);
                            }
                            continue;
                        }
                        $idPpic = DB::selectOne("select min(id) id from ppic_master_so where id_so_det = ? and po = ?", [$l['id_so_det'], $l['po']])->id ?? null;
                        $buyerPo = trim((string) (DB::selectOne("select max(buyer) buyer from master_sb_ws where id_so_det = ?", [$l['id_so_det']])->buyer ?? '')) ?: $buyerName;
                        DB::insert("insert into fg_fg_out
                            (no_sb,tgl_pengeluaran,buyer,id_ppic_master_so,id_so_det,qty,po,dest,jenis_dok,invno,remark,status,created_at,updated_at,created_by)
                            values (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [
                            $bppbno_int ?: $bppbno, $tgl, $buyerPo, $idPpic, $l['id_so_det'], $l['qty'], $l['po'], $r->dest,
                            $request->jenis_dokumen, $invoice, $remark ?: '-', $retur ? 'RETUR' : 'NORMAL', $now, $now, $user,
                        ]);
                    }
                });
            }

            return $bppbno_int ?: $bppbno;
        });

        return response()->json(['bppbno_int' => $no, 'qty' => $lines->sum('qty')]);
    }

    // Nomor urut tempbpb (urutkan / urutkan_inq ERP): +1, kalau mattype belum ada dibuat dengan nilai 1
    // $host null = tanpa act_hist (urutkan), diisi = dicatat (urutkan_inq)
    private function nextTempbpb($sb, $mattype, $host)
    {
        $row = $sb->selectOne("select bpbno from tempbpb where mattype = ? for update", [$mattype]);
        $n = ($row ? (int) $row->bpbno : 0) + 1;
        if ($n == 1) {
            $this->execLog($sb, "insert into tempbpb (mattype,bpbno) values (?, '1')", [$mattype], $host);
        } else {
            $this->execLog($sb, "update tempbpb set bpbno = ? where mattype = ?", [$n, $mattype], $host);
        }

        return $n;
    }

    // Jalankan query + catat ke act_hist kalau $host diisi (sama dengan insert_log ERP: kutip diganti '!')
    private function execLog($sb, $sql, $bindings, $host)
    {
        $sb->statement($sql, $bindings);
        if ($host === null) {
            return;
        }
        $text = preg_replace_callback('/\?/', function () use (&$bindings) {
            return "'" . array_shift($bindings) . "'";
        }, $sql);
        $sb->insert("insert into act_hist (Trans_Date,Trans_Desc,Trans_Host) values (?,?,?)", [
            date('Y-m-d H:i:s'), str_replace("'", '!', $text), $host,
        ]);
    }

    // id_item dari masterstyle; kalau belum ada, dibuat dari so_det (sama dengan cek_masterstyle ERP, dicatat ke act_hist)
    private function cekMasterstyle($sb, $id_so_det, $logHost)
    {
        $ms = $sb->selectOne("select id_item from masterstyle where id_so_det = ?", [$id_so_det]);
        if (! $ms) {
            $this->execLog($sb, "insert into masterstyle
                (Styleno,Buyerno,DelDate,unit,itemname,Color,Size,id_so_det,KPNo,country,goods_code)
                select Styleno,so.Buyerno,DelDate_det,sod.unit,product_item,Color,Size,sod.id,KPNo,sod.dest,product_group from
                so_det sod inner join so on sod.id_so=so.id
                inner join act_costing ac on ac.id=so.id_cost
                inner join masterproduct mp on ac.id_product=mp.id
                where sod.cancel='N' and sod.id = ?", [$id_so_det], $logHost);
            $ms = $sb->selectOne("select id_item from masterstyle where id_so_det = ?", [$id_so_det]);
        }

        return $ms->id_item;
    }

    // Data so_det untuk WS terpilih dari signalbit (dipakai detailPerSo; detailPerPo pakai master_sb_ws)
    private function masterSoSql($idCost)
    {
        return "
            select sd.id,
                ac.id as id_cost,
                so.so_no,
                so.buyerno,
                sd.dest,
                sd.color,
                sd.size,
                sd.sku,
                sd.qty,
                so.unit,
                so.curr,
                sd.price,
                so.fob,
                mp.product_group,
                mp.product_item,
                ac.kpno,
                ac.styleno,
                sd.reff_no,
                sd.styleno_prod
            from so_det sd
            inner join so on sd.id_so = so.id
            inner join act_costing ac on so.id_cost = ac.id
            inner join masterproduct mp on ac.id_product = mp.id
            where so.id_cost in ($idCost)
            group by sd.id";
    }

    // Detail per so_det, sama dengan ERP ajax_bppb_so_new.php (modeajax=view_list_jo_new), tanpa PO:
    // saldo awal (saldoawal_fg periode 2022-10-01) + penerimaan (bpb FG) - pengeluaran (bppb SJ-FG) = bal.
    // Stok Grade = bpb FG per grade - bppb SJ-FG per grade (saldoawal_fg tidak punya grade, sudah habis keluar semua).
    private function detailPerSo($idCost, $tgl)
    {
        return DB::connection('mysql_sb')->select("
            select master_so.*,
                coalesce(sum(mutasi.saldo_awal), 0) qtysa,
                coalesce(sum(mutasi.penerimaan), 0) qtyprev,
                coalesce(sum(mutasi.pengeluaran), 0) qtyout,
                coalesce(max(bpbg.qty_a), 0) qty_in_a,
                coalesce(max(bpbg.qty_b), 0) qty_in_b,
                coalesce(max(bpbg.qty_c), 0) qty_in_c,
                coalesce(max(bppbg.qty_a), 0) qty_out_a,
                coalesce(max(bppbg.qty_b), 0) qty_out_b,
                coalesce(max(bppbg.qty_c), 0) qty_out_c,
                0 qty_ret_a, 0 qty_ret_b, 0 qty_ret_c -- retur khusus per PO (detailPerPo)
            from ({$this->masterSoSql($idCost)}
            ) master_so
            left join (
                select id_item, id_so_det, saldo as saldo_awal, '0' as penerimaan, '0' as pengeluaran
                from saldoawal_fg
                inner join so_det sd on saldoawal_fg.id_so_det = sd.id
                inner join so on sd.id_so = so.id
                where periode = '2022-10-01' and so.id_cost in ($idCost)
                union
                select id_item, id_so_det, '0' as saldo_awal, sum(bpb.qty) as penerimaan, '0' as pengeluaran
                from bpb
                inner join so_det sd on bpb.id_so_det = sd.id
                inner join so on sd.id_so = so.id
                where bpbdate >= '2022-10-01' and bpbdate <= ?
                    and bpbno like 'FG%' and bpb.cancel != 'Y' and so.id_cost in ($idCost)
                group by id_item, id_so_det
                union
                select id_item, id_so_det, '0' as saldo_awal, '0' as penerimaan, sum(bppb.qty) as pengeluaran
                from bppb
                inner join so_det sd on bppb.id_so_det = sd.id
                inner join so on sd.id_so = so.id
                where bppbdate >= '2022-10-01' and bppbdate <= ?
                    and bppbno like 'SJ-FG%' and bppb.cancel != 'Y' and so.id_cost in ($idCost)
                group by id_item, id_so_det
            ) mutasi on master_so.id = mutasi.id_so_det
            -- Masuk per grade = bpb FG tanpa PO (bpb nds ber-po_fg milik detailPerPo, tidak digabung).
            -- Pakai max() karena mutasi bisa >1 baris per so_det.
            left join (
                select bpb.id_so_det,
                    sum(case when bpb.grade = 'GRADE A' then bpb.qty else 0 end) qty_a,
                    sum(case when bpb.grade = 'GRADE B' then bpb.qty else 0 end) qty_b,
                    sum(case when bpb.grade = 'GRADE C' then bpb.qty else 0 end) qty_c
                from bpb
                inner join so_det sd on bpb.id_so_det = sd.id
                inner join so on sd.id_so = so.id
                where bpbdate >= '2022-10-01' and bpbdate <= ?
                    and bpbno like 'FG%' and bpb.cancel != 'Y' and so.id_cost in ($idCost)
                    and not (coalesce(bpb.status_input, '') = 'nds' and coalesce(bpb.po_fg, '') <> '')
                group by bpb.id_so_det
            ) bpbg on master_so.id = bpbg.id_so_det
            -- Sudah keluar per grade = bppb SJ-FG tanpa PO (yang tercatat ber-PO di fg_fg_out milik detailPerPo, tidak digabung)
            left join (
                select bppb.id_so_det,
                    sum(case when bppb.grade = 'GRADE A' then bppb.qty else 0 end) qty_a,
                    sum(case when bppb.grade = 'GRADE B' then bppb.qty else 0 end) qty_b,
                    sum(case when bppb.grade = 'GRADE C' then bppb.qty else 0 end) qty_c
                from bppb
                inner join so_det sd on bppb.id_so_det = sd.id
                inner join so on sd.id_so = so.id
                where bppbdate >= '2022-10-01' and bppbdate <= ?
                    and bppbno like 'SJ-FG%' and bppb.cancel != 'Y' and so.id_cost in ($idCost)
                    and not exists (
                        select 1 from laravel_nds.fg_fg_out o
                        where o.no_sb = bppb.bppbno_int and o.id_so_det = bppb.id_so_det
                            and coalesce(o.po, '') <> ''
                    )
                group by bppb.id_so_det
            ) bppbg on master_so.id = bppbg.id_so_det
            group by master_so.id
            order by master_so.kpno, master_so.color, master_so.id
        ", [$tgl, $tgl, $tgl, $tgl]);
    }

    // Detail per so_det + PO dari laravel_nds.ppic_master_so
    // (so.id_cost -> master_sb_ws.id_act_cost, lalu master_sb_ws.id_so_det -> ppic_master_so.id_so_det).
    // $po diisi (mode PO, bisa lebih dari satu) -> hanya PO tsb. Pola stok sama dengan pemasukan:
    // masuk = bpb nds (po_fg), keluar = bppb SJ-FG yang no_sb-nya ada di fg_fg_out dengan PO tsb (NORMAL & RETUR).
    private function detailPerPo($idCost, $tgl, array $po = [])
    {
        $soDetWs = "select id_so_det from laravel_nds.master_sb_ws where id_act_cost in ($idCost)";
        $wherePpicPo = $po ? 'and p.po in (' . implode(',', array_fill(0, count($po), '?')) . ')' : '';
        $bindPo = $po;

        return DB::connection('mysql_sb')->select("
            select m.*,
                ppo.po as po_ppic,
                ppo.qty_po,
                coalesce(bpbg.qty_a, 0) qty_in_a,
                coalesce(bpbg.qty_b, 0) qty_in_b,
                coalesce(bpbg.qty_c, 0) qty_in_c,
                coalesce(bppbg.qty_a, 0) qty_out_a,
                coalesce(bppbg.qty_b, 0) qty_out_b,
                coalesce(bppbg.qty_c, 0) qty_out_c,
                coalesce(bppbg.ret_a, 0) qty_ret_a,
                coalesce(bppbg.ret_b, 0) qty_ret_b,
                coalesce(bppbg.ret_c, 0) qty_ret_c
            from (
                select id_so_det as id,
                    id_act_cost as id_cost,
                    so_no,
                    dest,
                    color,
                    size,
                    qty,
                    curr,
                    price,
                    product_group,
                    product_item,
                    ws as kpno,
                    styleno,
                    reff_no,
                    styleno_prod
                from laravel_nds.master_sb_ws
                where id_act_cost in ($idCost)
            ) m
            -- No PO & Qty PO, satu baris per so_det + PO
            inner join (
                select p.id_so_det, p.po, sum(p.qty_po) qty_po
                from laravel_nds.ppic_master_so p
                where p.id_so_det in ($soDetWs) $wherePpicPo
                group by p.id_so_det, p.po
            ) ppo on m.id = ppo.id_so_det
            -- Masuk per grade per PO = bpb FG nds (po_fg)
            left join (
                select bpb.id_so_det, bpb.po_fg as po,
                    sum(case when bpb.grade = 'GRADE A' then bpb.qty else 0 end) qty_a,
                    sum(case when bpb.grade = 'GRADE B' then bpb.qty else 0 end) qty_b,
                    sum(case when bpb.grade = 'GRADE C' then bpb.qty else 0 end) qty_c
                from bpb
                where bpbdate >= '2022-10-01' and bpbdate <= ?
                    and bpbno like 'FG%' and bpb.status_input = 'nds' and bpb.cancel != 'Y'
                    and bpb.id_so_det in ($soDetWs)
                group by bpb.id_so_det, bpb.po_fg
            ) bpbg on bpbg.id_so_det = ppo.id_so_det and bpbg.po = ppo.po
            -- Sudah keluar per grade per PO = bppb SJ-FG, PO dari fg_fg_out (no_sb = bppbno_int)
            left join (
                select bppb.id_so_det, o.po,
                    -- Retur dipisah dari sudah keluar
                    sum(case when bppb.grade = 'GRADE A' and not ({$this->retur}) then bppb.qty else 0 end) qty_a,
                    sum(case when bppb.grade = 'GRADE B' and not ({$this->retur}) then bppb.qty else 0 end) qty_b,
                    sum(case when bppb.grade = 'GRADE C' and not ({$this->retur}) then bppb.qty else 0 end) qty_c,
                    sum(case when bppb.grade = 'GRADE A' and ({$this->retur}) then bppb.qty else 0 end) ret_a,
                    sum(case when bppb.grade = 'GRADE B' and ({$this->retur}) then bppb.qty else 0 end) ret_b,
                    sum(case when bppb.grade = 'GRADE C' and ({$this->retur}) then bppb.qty else 0 end) ret_c
                from bppb
                inner join (
                    select distinct no_sb, id_so_det, po
                    from laravel_nds.fg_fg_out
                    where id_so_det in ($soDetWs)
                ) o on o.no_sb = bppb.bppbno_int and o.id_so_det = bppb.id_so_det
                where bppbdate >= '2022-10-01' and bppbdate <= ?
                    and bppbno like 'SJ-FG%' and bppb.cancel != 'Y'
                group by bppb.id_so_det, o.po
            ) bppbg on bppbg.id_so_det = ppo.id_so_det and bppbg.po = ppo.po
            order by m.kpno, m.color, m.id, ppo.po
        ", array_merge($bindPo, [$tgl, $tgl]));
    }
}
