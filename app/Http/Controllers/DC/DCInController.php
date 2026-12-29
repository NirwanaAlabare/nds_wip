<?php

namespace App\Http\Controllers\DC;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\Dc\DCIn;
use App\Models\Dc\SecondaryInhouse;
use App\Models\Stocker\Stocker;
use App\Models\Dc\Trolley;
use App\Models\Dc\TrolleyStocker;

use App\Exports\DC\ExportDcIn;
use App\Exports\DC\ExportDcInDetail;

use Yajra\DataTables\Facades\DataTables;
use Maatwebsite\Excel\Facades\Excel;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use Carbon\Carbon;
use App\Services\DcService;
use App\Services\CuttingService;
use DB;

class DCInController extends Controller
{
    /**
     * Satu-satunya sumber query DC In (tabel, filter dropdown, total, export).
     * Mengembalikan query builder di atas subquery `dc_in` (dc_in_input UNION ALL dc_in_dump)
     * sehingga paging/sort/sum/distinct dikerjakan database, bukan PHP.
     */
    private function dcInQuery(Request $request, $from = null, $to = null)
    {
        $where = [];
        $bindings = [];

        // kondisi "ekspresi IN (?, ?, ...)"
        $addIn = function ($expr, $values) use (&$where, &$bindings) {
            $values = array_values(array_filter((array) $values, fn ($v) => $v !== null && $v !== ''));
            if (count($values) < 1) {
                return;
            }
            $where[] = "$expr in (" . implode(',', array_fill(0, count($values), '?')) . ")";
            foreach ($values as $v) {
                $bindings[] = trim($v);
            }
        };

        // kondisi "ekspresi LIKE ?"
        $addLike = function ($expr, $value) use (&$where, &$bindings) {
            if ($value !== null && $value !== '') {
                $where[] = "$expr like ?";
                $bindings[] = "%" . $value . "%";
            }
        };

        if ($from) {
            $where[] = "a.tgl_trans >= ?";
            $bindings[] = $from;
        }
        if ($to) {
            $where[] = "a.tgl_trans <= ?";
            $bindings[] = $to;
        }

        // filter dropdown (multi select)
        $addIn("(CASE WHEN fp.id > 0 THEN 'PIECE' ELSE (CASE WHEN fr.id > 0 THEN 'REJECT' ELSE 'NORMAL' END) END)", $request->dc_filter_tipe);
        $addIn("COALESCE(msb.buyer, p.buyer)", $request->dc_filter_buyer);
        $addIn("COALESCE(msb.ws, s.act_costing_ws)", $request->dc_filter_ws);
        $addIn("COALESCE(msb.styleno, p.style)", $request->dc_filter_style);
        $addIn("COALESCE(msb.color, s.color)", $request->dc_filter_color);
        $addIn("mp.nama_part", $request->dc_filter_part);
        $addIn("pd.part_status", $request->dc_filter_part_status);
        $addIn("p.panel", $request->dc_filter_panel);
        $addIn("p.panel_status", $request->dc_filter_panel_status);
        $addIn("COALESCE(msb.size, s.size)", $request->dc_filter_size);
        $addIn("COALESCE(msb.size, s.size)", $request->size_filter);
        $addIn("COALESCE(f.no_cut, fp.no_cut, '-')", $request->dc_filter_no_cut);
        $addIn("a.tujuan", $request->dc_filter_tujuan);
        $addIn("a.tempat", $request->dc_filter_tempat);
        $addIn("a.lokasi", $request->dc_filter_lokasi);

        // filter teks per kolom
        $addLike("a.tgl_trans", $request->tgl_trans);
        $addLike("a.id_qr_stocker", $request->id_qr);
        $addLike("COALESCE(msb.ws, s.act_costing_ws)", $request->ws);
        $addLike("COALESCE(msb.styleno, p.style)", $request->style);
        $addLike("COALESCE(msb.color, s.color)", $request->color);
        $addLike("mp.nama_part", $request->part);
        $addLike("COALESCE(f.no_cut, fp.no_cut, '-')", $request->no_cut);
        $addLike("a.tujuan", $request->tujuan);
        $addLike("a.tempat", $request->tempat);
        $addLike("a.lokasi", $request->lokasi);
        $addLike("a.qty_awal", $request->qty_awal);
        $addLike("a.qty_reject", $request->qty_reject);
        $addLike("a.qty_replace", $request->qty_replace);
        $addLike("(a.qty_awal - a.qty_reject + a.qty_replace)", $request->qty_in);
        $addLike("COALESCE(msb.buyer, p.buyer)", $request->buyer);
        $addLike("a.user", $request->user);
        $addLike("a.created_at", $request->created_at);

        $additionalQuery = count($where) > 0 ? " and " . implode(" and ", $where) : "";

        // bagian dc_in_dump (INJECT) hanya dibatasi tanggal
        $dumpWhere = [];
        $dumpBindings = [];
        if ($from) {
            $dumpWhere[] = "tgl_trans >= ?";
            $dumpBindings[] = $from;
        }
        if ($to) {
            $dumpWhere[] = "tgl_trans <= ?";
            $dumpBindings[] = $to;
        }
        $dumpQuery = count($dumpWhere) > 0 ? "where " . implode(" and ", $dumpWhere) : "";

        $sql = "
            SELECT
                UPPER(a.id_qr_stocker) id_qr_stocker,
                (CASE WHEN fp.id > 0 THEN 'PIECE' ELSE (CASE WHEN fr.id > 0 THEN 'REJECT' ELSE 'NORMAL' END) END) tipe,
                DATE_FORMAT(a.tgl_trans, '%d-%m-%Y') tgl_trans_fix,
                a.tgl_trans,
                COALESCE(msb.ws, s.act_costing_ws) act_costing_ws,
                COALESCE(msb.color, s.color) color,
                COALESCE(msb.buyer, p.buyer) buyer,
                COALESCE(msb.styleno, p.style) style,
                a.qty_awal,
                a.qty_reject,
                a.qty_replace,
                (a.qty_awal - a.qty_reject + a.qty_replace) qty_in,
                a.tujuan,
                a.lokasi,
                a.tempat,
                a.created_at,
                a.user,
                s.shade,
                s.group_stocker,
                CONCAT(s.range_awal, ' - ', s.range_akhir) stocker_range,
                COALESCE(f.no_cut, fp.no_cut, '-') no_cut,
                COALESCE(msb.size, s.size) size,
                mp.nama_part,
                s.notes,
                reject_source.id_qr_stocker stocker_reject,
                UPPER(COALESCE(pcust.set_part_status, pd.part_status, '-')) part_status,
                (CASE WHEN COALESCE(pcust.set_part_status, pd.part_status) = 'complement' THEN COALESCE(p_com.panel, p.panel) ELSE p.panel END) as panel,
                (CASE WHEN COALESCE(pcust.set_part_status, pd.part_status) = 'complement' THEN COALESCE(p_com.panel_status, p.panel_status) ELSE p.panel_status END) as panel_status
            from
                dc_in_input a
                left join stocker_input s on a.id_qr_stocker = s.id_qr_stocker
                left join master_sb_ws msb on msb.id_so_det = s.so_det_id
                left join form_cut_input f on f.id = s.form_cut_id
                left join form_cut_reject fr on fr.id = s.form_reject_id
                left join form_cut_piece fp on fp.id = s.form_piece_id
                left join part_detail pd on s.part_detail_id = pd.id
                left join part p on pd.part_id = p.id
                left join part_detail pd_com on pd_com.id = pd.from_part_detail
                left join part p_com on p_com.id = pd_com.part_id
                left join master_part mp on mp.id = pd.master_part_id
                left join part_custom pcust on pcust.part_id = p.id and pcust.part_detail_id = pd.id and pcust.color = msb.color AND ".DcService::partCustomCondition('a.tgl_trans', 'f', 's', 'CASE WHEN pcust.tanggal_berlaku IS NOT NULL THEN pcust.tanggal_berlaku <= a.tgl_trans ELSE 1=1 END')."
                LEFT JOIN stocker_reject srej ON srej.id = s.stocker_reject
                LEFT JOIN dc_in_input dc ON dc.id = srej.dc_in_id
                LEFT JOIN secondary_inhouse_input sii ON sii.id = srej.secondary_inhouse_id
                LEFT JOIN secondary_in_input si ON si.id = srej.secondary_in_id
                LEFT JOIN stocker_input reject_source ON reject_source.id_qr_stocker = COALESCE(dc.id_qr_stocker, sii.id_qr_stocker, si.id_qr_stocker)
            where
                a.tgl_trans is not null and (s.cancel IS NULL OR s.cancel != 'y')
                " . $additionalQuery . "
            UNION ALL
            select
                id_qr_stocker,
                'INJECT' tipe,
                DATE_FORMAT(tgl_trans, '%d-%m-%Y') tgl_trans_fix,
                tgl_trans,
                ws,
                color,
                buyer,
                style,
                qty_awal,
                qty_reject,
                qty_replace,
                qty_in,
                tujuan,
                lokasi,
                tempat,
                created_at,
                user,
                shade,
                group_stocker,
                `range` as stocker_range,
                no_cut,
                size,
                part as nama_part,
                'INJECT' notes,
                null stocker_reject,
                part_status,
                panel,
                panel_status
            from
                dc_in_dump
            " . $dumpQuery . "
        ";

        return DB::query()->fromRaw("($sql) as dc_in", array_merge($bindings, $dumpBindings));
    }

    public function index(Request $request)
    {
        $tgl_skrg = Carbon::now()->isoFormat('D MMMM Y hh:mm:ss');

        $data_rak = DB::select("select nama_detail_rak isi, nama_detail_rak tampil from rack_detail");
        if ($request->ajax()) {
            ini_set('memory_limit', '1024M');
            ini_set('max_execution_time', '3600');

            // paging, sorting & searching dilakukan di database (butuh serverSide: true di DataTable)
            // (client memakai ordering: false, jadi urutan default ditentukan di sini)
            $query = $this->dcInQuery($request, $request->dateFrom, $request->dateTo)->orderByDesc('tgl_trans');

            return DataTables::query($query)->toJson();
        }

        return view('dc.dc-in.dc-in', ['page' => 'dashboard-dc', "subPageGroup" => "dcin-dc", "subPage" => "dc-in", "data_rak" => $data_rak], ['tgl_skrg' => $tgl_skrg]);
    }

    public function filter_dc_in(Request $request)
    {
        // hanya batasi tanggal, filter dropdown tidak ikut dipakai di sini
        $base = $this->dcInQuery(new Request(), $request->dateFrom, $request->dateTo);

        $distinct = fn ($column) => (clone $base)->whereNotNull($column)->distinct()->orderBy($column)->pluck($column)->values();

        return array(
            "tipe" => $distinct("tipe"),
            "ws" => $distinct("act_costing_ws"),
            "color" => $distinct("color"),
            "buyer" => $distinct("buyer"),
            "style" => $distinct("style"),
            "tujuan" => $distinct("tujuan"),
            "lokasi" => $distinct("lokasi"),
            "tempat" => $distinct("tempat"),
            "part" => $distinct("nama_part"),
            "panel" => $distinct("panel"),
            "no_cut" => $distinct("no_cut"),
            "size" => $distinct("size")
        );
    }

    public function total_dc_in(Request $request)
    {
        return $this->dcInQuery($request, $request->dateFrom, $request->dateTo)
            ->selectRaw("
                SUM(qty_awal) qty_awal,
                SUM(qty_reject) qty_reject,
                SUM(qty_replace) qty_replace,
                SUM(qty_in) qty_in
            ")
            ->get();
    }

    public function exportExcel(Request $request)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        $from = $request->from ? $request->from : date('Y-m-d');
        $to = $request->to ? $request->to : date('Y-m-d');

        $data = $this->dcInQuery($request, $from, $to)
            // jangan tampilkan stocker inject part STK (notes INJECT 10-11-2026 10:00)
            ->whereRaw("NOT (COALESCE(notes, '') = ? AND COALESCE(nama_part, '') = ?)", ['INJECT 10-11-2026 10:00', 'STK'])
            ->whereRaw("COALESCE(notes, '') <> ?", ['STOCKER MANUAL SM-10112026 9:15'])
            ->orderByDesc('tgl_trans')
            ->get();

        // Calculate totals
        $totalQtyAwal = 0;
        $totalQtyReject = 0;
        $totalQtyReplace = 0;
        $totalQtyIn = 0;

        foreach ($data as $d) {
            $totalQtyAwal += $d->qty_awal;
            $totalQtyReject += $d->qty_reject;
            $totalQtyReplace += $d->qty_replace;
            $totalQtyIn += $d->qty_in;
        }

        // Create Excel file using FastExcel
        $excel = FastExcel::create('data');
        $sheet = $excel->getSheet();

        // Title
        $sheet->writeTo('A1', 'Check Input Detail', ['font-size' => 16]);
        $sheet->mergeCells('A1:W1');

        // Headers
        $sheet->writeTo('A2', 'Tgl Transaksi')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('B2', 'ID QR')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('C2', 'WS')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('D2', 'Style')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('E2', 'Color')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('F2', 'Part')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('G2', 'Part Status')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('H2', 'Panel')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('I2', 'Panel Status')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('J2', 'Size')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('K2', 'Shade')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('L2', 'Group Stocker')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('M2', 'No. Cut')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('N2', 'Tujuan')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('O2', 'Tempat')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('P2', 'Lokasi')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('Q2', 'Range')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('R2', 'Qty Awal')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('S2', 'Qty Reject')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('T2', 'Qty Replace')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('U2', 'Qty In')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('V2', 'Buyer')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('W2', 'Notes')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('X2', 'User')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('Y2', 'Created At')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->writeTo('Z2', 'Stocker Reject')->applyFontStyleBold()->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        collect($data)->chunk(1000)->each(function ($rows) use ($sheet) {
            $sheet->writeAreas();

            foreach ($rows as $row) {
                $rowArr = [
                    $row->tgl_trans_fix ?? "-",
                    $row->id_qr_stocker ?? "-",
                    $row->act_costing_ws ?? "-",
                    $row->style ?? "-",
                    $row->color ?? "-",
                    $row->nama_part ? $row->nama_part :  "-",
                    $row->part_status ?? "-",
                    $row->panel ? $row->panel : "-",
                    $row->panel_status ?? "-",
                    $row->size ?? "-",
                    $row->shade ?? "-",
                    $row->group_stocker ?? "-",
                    $row->no_cut ?? "-",
                    $row->tujuan ?? "-",
                    $row->tempat ?? "-",
                    $row->lokasi ?? "-",
                    $row->stocker_range ?? "-",
                    $row->qty_awal,
                    $row->qty_reject,
                    $row->qty_replace,
                    $row->qty_in,
                    $row->buyer ?? "-",
                    $row->notes ?? "-",
                    $row->user ?? "-",
                    $row->created_at ?? "-",
                    $row->stocker_reject ? "Reject dari " . $row->stocker_reject : "-",
                ];

                $sheet->writeRow($rowArr)->applyBorder(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
            }
        });

        $filename = 'Laporan dc in ' . $from . ' - ' . $to . ' (' . Carbon::now()->format('Y-m-d H:i:s') . ').xlsx';

        return $excel->download($filename);
    }

    public function detail_dc_in(Request $request)
    {
        $tgl_skrg = Carbon::now()->isoFormat('D MMMM Y hh:mm:ss');

        if ($request->ajax()) {
            $additionalQuery = '';

            if ($request->dateFrom) {
                $additionalQuery .= " and (dc.tgl_trans >= '" . $request->dateFrom . "') ";
            }

            if ($request->dateTo) {
                $additionalQuery .= " and (dc.tgl_trans <= '" . $request->dateTo . "') ";
            }

            if ($request->detail_dc_filter_buyer && count($request->detail_dc_filter_buyer) > 0) {
                $additionalQuery .= " and m.buyer in (" . addQuotesAround(implode("\n", $request->detail_dc_filter_buyer)) . ")";
            }
            if ($request->detail_dc_filter_ws && count($request->detail_dc_filter_ws) > 0) {
                $additionalQuery .= " and COALESCE(m.ws, s.act_costing_ws) in (" . addQuotesAround(implode("\n", $request->detail_dc_filter_ws)) . ")";
            }
            if ($request->detail_dc_filter_style && count($request->detail_dc_filter_style) > 0) {
                $additionalQuery .= " and styleno in (" . addQuotesAround(implode("\n", $request->detail_dc_filter_style)) . ")";
            }
            if ($request->detail_dc_filter_color && count($request->detail_dc_filter_color) > 0) {
                $additionalQuery .= " and COALESCE(m.color, s.color) in (" . addQuotesAround(implode("\n", $request->detail_dc_filter_color)) . ")";
            }
            if ($request->detail_dc_filter_lokasi && count($request->detail_dc_filter_lokasi) > 0) {
                $additionalQuery .= " and dc.lokasi in (" . addQuotesAround(implode("\n", $request->detail_dc_filter_lokasi)) . ")";
            }

            $data_detail = DB::select("
                select
                    COALESCE(m.ws, s.act_costing_ws) act_costing_ws, m.buyer, COALESCE(m.color, s.color) color, styleno, COALESCE(sum(dc.qty_awal), 0) qty_in, COALESCE(sum(dc.qty_reject), 0) qty_reject, COALESCE(sum(dc.qty_replace), 0) qty_replace, COALESCE(sum(dc.qty_awal - dc.qty_reject + dc.qty_replace), 0) qty_out, COALESCE(sum(dc.qty_awal - dc.qty_reject + dc.qty_replace), 0) balance, dc.lokasi
                from
                    dc_in_input dc
                    left join stocker_input s on dc.id_qr_stocker = s.id_qr_stocker
                    left join master_sb_ws m on s.so_det_id = m.id_so_det
                where
                    dc.tgl_trans is not null and (s.cancel IS NULL OR s.cancel != 'y')
                    " . $additionalQuery . "
                group by
                    m.ws,m.buyer,m.styleno,m.color,dc.lokasi
            ");

            return DataTables::of($data_detail)->toJson();
        }

        return view('dc.dc-in.dc-in', ['page' => 'dashboard-dc', "subPageGroup" => "dcin-dc", "subPage" => "dc-in"], ['tgl_skrg' => $tgl_skrg]);
    }

    public function filter_detail_dc_in(Request $request)
    {
        $additionalQuery = '';

        if ($request->dateFrom) {
            $additionalQuery .= " and (dc.tgl_trans >= '" . $request->dateFrom . "') ";
        }

        if ($request->dateTo) {
            $additionalQuery .= " and (dc.tgl_trans <= '" . $request->dateTo . "') ";
        }

        $data_detail = collect(DB::select("
            select
                COALESCE(m.ws, s.act_costing_ws) act_costing_ws, m.buyer, COALESCE(m.color, s.color) color, styleno, COALESCE(sum(dc.qty_awal), 0) qty_in, COALESCE(sum(dc.qty_reject), 0) qty_reject, COALESCE(sum(dc.qty_replace), 0) qty_replace, COALESCE(sum(dc.qty_awal - dc.qty_reject + dc.qty_replace), 0) qty_out, COALESCE(sum(dc.qty_awal - dc.qty_reject + dc.qty_replace), 0) balance, dc.lokasi
            from
                dc_in_input dc
                left join stocker_input s on dc.id_qr_stocker = s.id_qr_stocker
                left join master_sb_ws m on s.so_det_id = m.id_so_det
            where
                dc.tgl_trans is not null and (s.cancel IS NULL OR s.cancel != 'y')
                " . $additionalQuery . "
            group by
                m.ws,m.buyer,m.styleno,m.color,dc.lokasi
        "));

        $act_costing_ws = $data_detail->groupBy("act_costing_ws")->keys();
        $color = $data_detail->groupBy("color")->keys();
        $buyer = $data_detail->groupBy("buyer")->keys();
        $style = $data_detail->groupBy("styleno")->keys();
        $lokasi = $data_detail->groupBy("lokasi")->keys();

        return array(
            "ws" => $act_costing_ws,
            "color" => $color,
            "buyer" => $buyer,
            "style" => $style,
            "lokasi" => $lokasi,
        );
    }

    public function exportExcelDetail(Request $request)
    {
        return Excel::download(new ExportDcInDetail($request->from, $request->to), 'Laporan dc in detail ' . $request->from . ' - ' . $request->to . ' (' . Carbon::now() . ').xlsx');
    }

    public function show_data_header(Request $request)
    {
        $data_header = DB::select("
            SELECT
                msb.id_act_cost act_costing_id,
                COALESCE(msb.ws, a.act_costing_ws) act_costing_ws,
                COALESCE(msb.buyer, m.buyer, fp.buyer, fr.buyer) buyer,
                COALESCE(msb.styleno, m.style, fp.style, fr.style) styleno,
                COALESCE(msb.color, a.color) color,
                COALESCE(msb.size, a.size) size,
                COALESCE(CONCAT(p_com.panel, (CASE WHEN p_com.panel_status IS NOT NULL THEN CONCAT(' - ', p_com.panel_status) ELSE '' END)), CONCAT(p.panel, (CASE WHEN p.panel_status IS NOT NULL THEN CONCAT(' - ', p.panel_status) ELSE '' END))) panel,
                CONCAT(mp.nama_part, (CASE WHEN pd.part_status IS NOT NULL THEN CONCAT(' - ', pd.part_status) ELSE '' END)) nama_part,
                COALESCE(f.no_cut, fp.no_cut, '-') no_cut,
                COALESCE(f.id, fr.id, fp.id) id,
                a.shade,
                a.qty_ply,
                a.range_awal,
                a.range_akhir,
                concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) kode,
                COALESCE(ms.tujuan, ms_old.tujuan) tujuan,
                CASE WHEN pds.id is null THEN (IF(ms_old.tujuan = 'non secondary', a.lokasi, ms_old.proses)) ELSE (IF(ms.tujuan = 'non secondary', '-', ms.proses)) END lokasi,
                CASE WHEN pds.id is null THEN (IF(ms_old.tujuan = 'non secondary', ms_old.proses, '-')) ELSE (IF(ms.tujuan = 'non secondary', ms.proses, '-')) END tempat,
                a.stocker_reject,
                a.id_qr_stocker,
                dc.id dc_id
            FROM
                `stocker_input` a
                left join master_sb_ws msb on msb.id_so_det = a.so_det_id
                left join form_cut_input f on a.form_cut_id = f.id
                left join form_cut_reject fr on a.form_reject_id = fr.id
                left join form_cut_piece fp on a.form_piece_id = fp.id
                left JOIN marker_input m ON m.kode = f.id_marker
                left join part_detail pd on a.part_detail_id = pd.id
                left join part p on p.id = pd.part_id
                left join part_detail pd_com on pd_com.id = pd.from_part_detail and pd.part_status = 'complement'
                left join part p_com on p_com.id = pd_com.part_id
                left join part_detail_secondary pds on pds.part_detail_id = pd.id
                left join master_part mp on mp.id = pd.master_part_id
                left join master_secondary ms on pds.master_secondary_id = ms.id
                left join master_secondary ms_old on pd.master_secondary_id = ms_old.id
                left join dc_in_input dc on dc.id_qr_stocker = a.id_qr_stocker
            WHERE
                a.id_qr_stocker = '$request->txtqrstocker'
                and (a.cancel != 'y' or a.cancel IS NULL)
                and (CASE WHEN pds.id IS NOT NULL THEN pds.urutan = 1 ELSE pd.id IS NOT NULL END)
            GROUP BY
                a.id
        ");

        if ($data_header && $data_header[0]) {
            // Check Close Order
            if (checkCloseOrder($data_header[0]->act_costing_id)) {
                return array(
                    "status" => 400,
                    "message" => "WS '".$data_header[0]->act_costing_ws."' sudah close order."
                );
            }

            // Cannot Rescan on Stocker Reject
            if ($data_header[0]->stocker_reject && $data_header[0]->dc_id) {
                return array(
                    "status" => 400,
                    "message" => "Stocker reject tidak dapat discan ulang."
                );
            }
        }

        return json_encode($data_header ? $data_header[0] : null);
    }

    public function get_tempat(Request $request)
    {
        $tujuan = $request->tujuan;
        if ($tujuan == 'NON SECONDARY') {
            $data_tempat = DB::select("select 'RAK' isi, 'RAK' tampil");
            //             union
            // select 'TROLLEY', 'TROLLEY'
            $html = "<option value=''>Pilih Tempat</option>";
            foreach ($data_tempat as $datatempat) {
                $html .= " <option value='" . $datatempat->tampil . "'>" . $datatempat->tampil . "</option> ";
            }
        } else {
            $data_tempat = DB::select("select '-' isi, '-' tampil");
            $html = "<option value = '-' selected> - </option>";
        }

        return $html;
    }


    public function get_lokasi(Request $request)
    {
        $tujuan = $request->tujuan;
        $tempat = $request->tempat;
        if ($tujuan == 'NON SECONDARY' && $tempat == 'RAK') {
            $data_alokasi = DB::select("select kode isi, nama_detail_rak tampil from rack_detail");
            $html = "<option value=''>Pilih Rak</option>";
            foreach ($data_alokasi as $dataalokasi) {
                $html .= " <option value='" . $dataalokasi->tampil . "'>" . $dataalokasi->tampil . "</option> ";
            }
        } else if ($tujuan == 'NON SECONDARY' && $tempat == 'TROLLEY') {
            $data_alokasi = DB::select("select kode isi, nama_trolley tampil from trolley");
            $html = "<option value=''>Pilih Trolley</option>";
            foreach ($data_alokasi as $dataalokasi) {
                $html .= " <option value='" . $dataalokasi->tampil . "'>" . $dataalokasi->tampil . "</option> ";
            }
        } else {
            $data_alokasi = DB::select("select proses isi, proses tampil from master_secondary where tujuan = '$tujuan'");
            $html = "<option value=''>Pilih Lokasi</option>";
            foreach ($data_alokasi as $dataalokasi) {
                $html .= " <option value='" . $dataalokasi->tampil . "'>" . $dataalokasi->tampil . "</option> ";
            }
        }

        return $html;
    }

    public function create(Request $request)
    {
        return view('dc.dc-in.create-dc-in', ['page' => 'dashboard-dc', "subPageGroup" => "dcin-dc", "subPage" => "dc-in"]);
    }

    public function get_tmp_dc_in(Request $request)
    {
        $user = Auth::user()->name;

        // $tmpDcIn = DB::select("
        //     select
        //         ms.id_qr_stocker,
        //         mp.nama_part,
        //         concat(ms.id_qr_stocker,' - ',mp.nama_part) kode_stocker,
        //         ifnull(s.tujuan,'-') tujuan,
        //         ifnull(tmp.tempat,'-') tempat,
        //         ifnull(tmp.lokasi,'-') lokasi,
        //         concat(coalesce(ms.qty_ply_mod, ms.qty_ply) - coalesce(tmp.qty_reject,0) + coalesce(tmp.qty_replace,0), concat(' (', (coalesce(tmp.qty_replace,0) - coalesce(tmp.qty_reject,0)), ')')) qty_in,
        //         mmsb.act_costing_ws,
        //         ms.size,
        //         ms.color,
        //         ms.panel,
        //         concat(ms.range_awal, '-', ms.range_akhir) rangeAwalAkhir,
        //         ifnull(tmp.id_qr_stocker,'x') cek_stat
        //     from
        //         (
        //             select
        //                 *,
        //                 concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) kode
        //             from
        //                 stocker_input
        //         ) ms
        //         left join
        //             (
        //                 select
        //                     concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) kode
        //                 from
        //                     tmp_dc_in_input_new x
        //                     left join stocker_input y on x.id_qr_stocker = y.id_qr_stocker
        //                 where
        //                     user = '$user'
        //                 group by
        //                     concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade)
        //             )
        //         a on ms.kode = a.kode
        //         left join part_detail pd on ms.part_detail_id = pd.id
        //         left join master_part mp  on pd.master_part_id = mp.id
        //         left join master_secondary s on pd.master_secondary_id = s.id
        //         left join tmp_dc_in_input_new tmp on ms.id_qr_stocker = tmp.id_qr_stocker
        //     order by
        //         ifnull(tmp.id_qr_stocker,'x') asc
        // ");

        $tmpDcIn = DB::select("
            SELECT
                ms.id_qr_stocker,
                COALESCE(CONCAT(p_com.panel, (CASE WHEN p_com.panel_status IS NOT NULL THEN CONCAT(' - ', p_com.panel_status) ELSE '' END)), CONCAT(p.panel, (CASE WHEN p.panel_status IS NOT NULL THEN CONCAT(' - ', p.panel_status) ELSE '' END))) panel,
                CONCAT(mp.nama_part, (CASE WHEN pd.part_status IS NOT NULL THEN CONCAT(' - ', pd.part_status) ELSE '' END)) nama_part,
                concat( ms.id_qr_stocker, ' - ', mp.nama_part ) kode_stocker,
                ifnull( tmp.tujuan, '-' ) tujuan,
                ifnull( tmp.tempat, '-' ) tempat,
                ifnull( tmp.lokasi, '-' ) lokasi,
                concat(COALESCE ( ms.qty_ply_mod, ms.qty_ply ) - COALESCE ( tmp.qty_reject, 0 ) + COALESCE ( tmp.qty_replace, 0 ),
                concat( ' (', ( COALESCE ( tmp.qty_replace, 0 ) - COALESCE ( tmp.qty_reject, 0 )), ')' )) qty_in,
                msb.ws act_costing_ws,
                msb.size,
                ms.color,
                ms.panel,
                concat( ms.range_awal, '-', ms.range_akhir ) rangeAwalAkhir,
                ifnull( tmp.id_qr_stocker, 'x' ) cek_stat,
                dc_in_input.id as dc,
                COALESCE(
                    (
                        SELECT rds.nm_rak
                        FROM rack_detail_stocker rds
                        WHERE rds.stocker_id = ms.id_qr_stocker
                        AND rds.status = 'active'
                        ORDER BY rds.id DESC
                        LIMIT 1
                    ),
                    (
                        SELECT dci.lokasi
                        FROM dc_in_input dci
                        WHERE dci.id_qr_stocker = ms.id_qr_stocker
                        AND dci.lokasi IS NOT NULL
                        AND dci.lokasi != ''
                        ORDER BY dci.id DESC
                        LIMIT 1
                    ),
                    '-'
                ) AS lokasi_terkini,
                reject_source.id_qr_stocker stocker_reject
            FROM
                tmp_dc_in_input_new x
                left JOIN stocker_input y ON x.id_qr_stocker = y.id_qr_stocker
                LEFT JOIN stocker_input ms ON ms.form_cut_id = y.form_cut_id AND ms.so_det_id = y.so_det_id AND COALESCE(ms.group_stocker, '') = COALESCE(y.group_stocker, '') AND COALESCE(ms.shade, '') = COALESCE(y.shade, '') AND ms.ratio = y.ratio AND COALESCE(ms.stocker_reject, '') = COALESCE(y.stocker_reject, '')
                LEFT JOIN stocker_reject srej ON srej.id = y.stocker_reject
                LEFT JOIN dc_in_input dc ON dc.id = srej.dc_in_id
                LEFT JOIN secondary_inhouse_input sii ON sii.id = srej.secondary_inhouse_id
                LEFT JOIN secondary_in_input si ON si.id = srej.secondary_in_id
                LEFT JOIN stocker_input reject_source ON reject_source.id_qr_stocker = COALESCE(dc.id_qr_stocker, sii.id_qr_stocker, si.id_qr_stocker)
                LEFT JOIN master_sb_ws msb ON msb.id_so_det = ms.so_det_id
                LEFT JOIN tmp_dc_in_input_new tmp ON tmp.id_qr_stocker = ms.id_qr_stocker
                left join part_detail pd on ms.part_detail_id = pd.id
                left join part p on p.id = pd.part_id
                left join part_detail pd_com on pd_com.id = pd.from_part_detail and pd.part_status = 'complement'
                left join part p_com on p_com.id = pd_com.part_id
                left JOIN master_part mp ON pd.master_part_id = mp.id
                LEFT JOIN master_secondary s ON pd.master_secondary_id = s.id
                LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = ms.id_qr_stocker
            WHERE
                x.`user` = '" . $user . "' and
                (y.cancel != 'y' or y.cancel IS NULL)
                and (ms.cancel != 'y' or ms.cancel IS NULL) and
                y.id is not null and
                ms.id is not null and
                y.form_reject_id is null and
                (pd.status is null OR pd.status = 'active')
            group by
                ms.id_qr_stocker
            UNION
            SELECT
                ms.id_qr_stocker,
                COALESCE(CONCAT(p_com.panel, (CASE WHEN p_com.panel_status IS NOT NULL THEN CONCAT(' - ', p_com.panel_status) ELSE '' END)), CONCAT(p.panel, (CASE WHEN p.panel_status IS NOT NULL THEN CONCAT(' - ', p.panel_status) ELSE '' END))) panel,
                CONCAT(mp.nama_part, (CASE WHEN pd.part_status IS NOT NULL THEN CONCAT(' - ', pd.part_status) ELSE '' END)) nama_part,
                concat( ms.id_qr_stocker, ' - ', mp.nama_part ) kode_stocker,
                ifnull( tmp.tujuan, '-' ) tujuan,
                ifnull( tmp.tempat, '-' ) tempat,
                ifnull( tmp.lokasi, '-' ) lokasi,
                concat(COALESCE ( ms.qty_ply_mod, ms.qty_ply ) - COALESCE ( tmp.qty_reject, 0 ) + COALESCE ( tmp.qty_replace, 0 ),
                concat( ' (', ( COALESCE ( tmp.qty_replace, 0 ) - COALESCE ( tmp.qty_reject, 0 )), ')' )) qty_in,
                msb.ws act_costing_ws,
                msb.size,
                ms.color,
                ms.panel,
                concat( ms.range_awal, '-', ms.range_akhir ) rangeAwalAkhir,
                ifnull( tmp.id_qr_stocker, 'x' ) cek_stat,
                dc_in_input.id as dc,
                COALESCE(
                    (
                        SELECT rds.nm_rak
                        FROM rack_detail_stocker rds
                        WHERE rds.stocker_id = ms.id_qr_stocker
                        AND rds.status = 'active'
                        ORDER BY rds.id DESC
                        LIMIT 1
                    ),
                    (
                        SELECT dci.lokasi
                        FROM dc_in_input dci
                        WHERE dci.id_qr_stocker = ms.id_qr_stocker
                        AND dci.lokasi IS NOT NULL
                        AND dci.lokasi != ''
                        ORDER BY dci.id DESC
                        LIMIT 1
                    ),
                    '-'
                ) AS lokasi_terkini,
                reject_source.id_qr_stocker stocker_reject
            FROM
                tmp_dc_in_input_new x
                left JOIN stocker_input y ON x.id_qr_stocker = y.id_qr_stocker
                LEFT JOIN stocker_input ms ON ms.form_reject_id = y.form_reject_id AND ms.so_det_id = y.so_det_id AND ms.shade = y.shade AND COALESCE(ms.stocker_reject, '') = COALESCE(y.stocker_reject, '')
                LEFT JOIN stocker_reject srej ON srej.id = y.stocker_reject
                LEFT JOIN dc_in_input dc ON dc.id = srej.dc_in_id
                LEFT JOIN secondary_inhouse_input sii ON sii.id = srej.secondary_inhouse_id
                LEFT JOIN secondary_in_input si ON si.id = srej.secondary_in_id
                LEFT JOIN stocker_input reject_source ON reject_source.id_qr_stocker = COALESCE(dc.id_qr_stocker, sii.id_qr_stocker, si.id_qr_stocker)
                LEFT JOIN master_sb_ws msb ON msb.id_so_det = ms.so_det_id
                LEFT JOIN tmp_dc_in_input_new tmp ON tmp.id_qr_stocker = ms.id_qr_stocker
                left join part_detail pd on ms.part_detail_id = pd.id
                left join part p on p.id = pd.part_id
                left join part_detail pd_com on pd_com.id = pd.from_part_detail and pd.part_status = 'complement'
                left join part p_com on p_com.id = pd_com.part_id
                left JOIN master_part mp ON pd.master_part_id = mp.id
                LEFT JOIN master_secondary s ON pd.master_secondary_id = s.id
                LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = ms.id_qr_stocker
            WHERE
                x.`user` = '" . $user . "' and
                (y.cancel != 'y' or y.cancel IS NULL)
                and (ms.cancel != 'y' or ms.cancel IS NULL) and
                y.id is not null and
                ms.id is not null and
                y.form_reject_id is not null and
                (pd.status is null OR pd.status = 'active')
            group by
                ms.id_qr_stocker
            UNION
            SELECT
                ms.id_qr_stocker,
                COALESCE(CONCAT(p_com.panel, (CASE WHEN p_com.panel_status IS NOT NULL THEN CONCAT(' - ', p_com.panel_status) ELSE '' END)), CONCAT(p.panel, (CASE WHEN p.panel_status IS NOT NULL THEN CONCAT(' - ', p.panel_status) ELSE '' END))) panel,
                CONCAT(mp.nama_part, (CASE WHEN pd.part_status IS NOT NULL THEN CONCAT(' - ', pd.part_status) ELSE '' END)) nama_part,
                concat( ms.id_qr_stocker, ' - ', mp.nama_part ) kode_stocker,
                ifnull( x.tujuan, '-' ) tujuan,
                ifnull( tmp.tempat, '-' ) tempat,
                ifnull( tmp.lokasi, '-' ) lokasi,
                concat(COALESCE ( ms.qty_ply_mod, ms.qty_ply ) - COALESCE ( tmp.qty_reject, 0 ) + COALESCE ( tmp.qty_replace, 0 ),
                concat( ' (', ( COALESCE ( tmp.qty_replace, 0 ) - COALESCE ( tmp.qty_reject, 0 )), ')' )) qty_in,
                msb.ws act_costing_ws,
                msb.size,
                ms.color,
                ms.panel,
                concat( ms.range_awal, '-', ms.range_akhir ) rangeAwalAkhir,
                ifnull( tmp.id_qr_stocker, 'x' ) cek_stat,
                dc_in_input.id as dc,
                COALESCE(
                    (
                        SELECT rds.nm_rak
                        FROM rack_detail_stocker rds
                        WHERE rds.stocker_id = ms.id_qr_stocker
                        AND rds.status = 'active'
                        ORDER BY rds.id DESC
                        LIMIT 1
                    ),
                    (
                        SELECT dci.lokasi
                        FROM dc_in_input dci
                        WHERE dci.id_qr_stocker = ms.id_qr_stocker
                        AND dci.lokasi IS NOT NULL
                        AND dci.lokasi != ''
                        ORDER BY dci.id DESC
                        LIMIT 1
                    ),
                    '-'
                ) AS lokasi_terkini,
                reject_source.id_qr_stocker stocker_reject
            FROM
                tmp_dc_in_input_new x
                left JOIN stocker_input y ON x.id_qr_stocker = y.id_qr_stocker
                LEFT JOIN stocker_input ms ON ms.form_piece_id = y.form_piece_id AND ms.so_det_id = y.so_det_id AND COALESCE(ms.stocker_reject, '') = COALESCE(y.stocker_reject, '')
                LEFT JOIN stocker_reject srej ON srej.id = y.stocker_reject
                LEFT JOIN dc_in_input dc ON dc.id = srej.dc_in_id
                LEFT JOIN secondary_inhouse_input sii ON sii.id = srej.secondary_inhouse_id
                LEFT JOIN secondary_in_input si ON si.id = srej.secondary_in_id
                LEFT JOIN stocker_input reject_source ON reject_source.id_qr_stocker = COALESCE(dc.id_qr_stocker, sii.id_qr_stocker, si.id_qr_stocker)
                LEFT JOIN master_sb_ws msb ON msb.id_so_det = ms.so_det_id
                LEFT JOIN tmp_dc_in_input_new tmp ON tmp.id_qr_stocker = ms.id_qr_stocker
                left join part_detail pd on ms.part_detail_id = pd.id
                left join part p on p.id = pd.part_id
                left join part_detail pd_com on pd_com.id = pd.from_part_detail and pd.part_status = 'complement'
                left join part p_com on p_com.id = pd_com.part_id
                left JOIN master_part mp ON pd.master_part_id = mp.id
                LEFT JOIN master_secondary s ON pd.master_secondary_id = s.id
                LEFT JOIN dc_in_input ON dc_in_input.id_qr_stocker = ms.id_qr_stocker
            WHERE
                x.`user` = '" . $user . "' and
                (y.cancel != 'y' or y.cancel IS NULL)
                and (ms.cancel != 'y' or ms.cancel IS NULL) and
                y.id is not null and
                ms.id is not null and
                (y.form_cut_id < 1 or y.form_cut_id is null) and
                (y.form_reject_id < 1 or y.form_reject_id is null) and
                (pd.status is null OR pd.status = 'active')
            group by
                ms.id_qr_stocker
        ");

        return DataTables::of($tmpDcIn)->toJson();
    }

    public function insert_tmp_dc_in(Request $request)
    {
        $user = Auth::user()->name;
        if ($request->txttuj_h == 'NON SECONDARY') {
            $tujuan = $request->txttuj_h;
            $lokasi = $request->txtlok_h;
            $tempat = $request->txttempat_h;
        } else {
            $tujuan = $request->txttuj_h;
            $lokasi = $request->txtlok_h;
            $tempat = '-';
        }

        // Check Close Order
        $stockerOrder = Stocker::selectRaw("master_sb_ws.id_act_cost, COALESCE(master_sb_ws.ws, stocker_input.act_costing_ws) ws")->
            leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->
            where("stocker_input.id_qr_stocker", $request->txtqrstocker)->
            first();
        if ($stockerOrder && checkCloseOrder($stockerOrder->id_act_cost)) {
            return array(
                'status' => 400,
                'message' => "WS '".$stockerOrder->ws."' sudah close order.",
                'redirect' => '',
                'table' => 'datatable-scan',
            );
        }

        $cekdata =  DB::select("
            select
                *
            from
                tmp_dc_in_input_new
                left join dc_in_input on dc_in_input.id_qr_stocker = tmp_dc_in_input_new.id_qr_stocker
            where
                tmp_dc_in_input_new.id_qr_stocker = '" . $request->txtqrstocker . "' and tmp_dc_in_input_new.user = '" . Auth::user()->username . "'
        ");

        $cekdata_fix = $cekdata ? $cekdata[0] : null;
        if ($cekdata_fix ==  null) {

            DB::insert("
                insert into tmp_dc_in_input_new
                (
                    id_qr_stocker,
                    qty_reject,
                    qty_replace,
                    tujuan,
                    tempat,
                    lokasi,
                    user
                )
                values
                (
                    '" . $request->txtqrstocker . "',
                    '0',
                    '0',
                    '$tujuan',
                    '$tempat',
                    '$lokasi',
                    '$user'
                )
            ");

            DB::update(
                "update stocker_input set status = 'dc' where id_qr_stocker = '" . $request->txtqrstocker . "'"
            );

            return array(
                'status' => 200,
                'message' => 'Data Stocker berhasil disimpan',
                'redirect' => '',
                'table' => 'datatable-scan',
            );
        }

        return array(
            'status' => 400,
            'message' => 'Data Stocker gagal disimpan',
            'redirect' => '',
            'table' => 'datatable-scan',
        );
    }

    // mass insert tmp dc in
    public function mass_insert_tmp_dc_in(Request $request)
    {
        $thisStocker = Stocker::selectRaw("stocker_input.id_qr_stocker, stocker_input.act_costing_ws, stocker_input.color, COALESCE(form_cut_input.no_cut, form_cut_piece.no_cut) no_cut")->leftJoin("form_cut_input", "form_cut_input.id", "=", "stocker_input.form_cut_id")->leftJoin("form_cut_piece", "form_cut_piece.id", "=", "stocker_input.form_piece_id")->where("id_qr_stocker", $request->txtqrstocker)->whereRaw("(stocker_input.cancel is null or stocker_input.cancel != 'y')")->first();

        if ($thisStocker) {
            // Check Close Order
            $stockerOrder = Stocker::selectRaw("master_sb_ws.id_act_cost, COALESCE(master_sb_ws.ws, stocker_input.act_costing_ws) ws")->
                leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->
                where("stocker_input.id_qr_stocker", $thisStocker->id_qr_stocker)->
                first();
            if ($stockerOrder && checkCloseOrder($stockerOrder->id_act_cost)) {
                return array(
                    'status' => 400,
                    'message' => "WS '".$stockerOrder->ws."' sudah close order.",
                    'redirect' => '',
                    'table' => 'datatable-scan',
                    'additional' => [],
                    'callback' => 'resetCheckedStocker()'
                );
            }

            $data_header = DB::select("
                SELECT
                    COALESCE(msb.ws, a.act_costing_ws) act_costing_ws,
                    COALESCE(msb.buyer, m.buyer, fp.buyer, fr.buyer) buyer,
                    COALESCE(msb.styleno, m.style, fp.style, fr.style) styleno,
                    COALESCE(msb.color, a.color) color,
                    COALESCE(msb.size, a.size) size,
                    a.panel,
                    COALESCE(f.no_cut, fp.no_cut, '-') no_cut,
                    COALESCE(f.id, fp.id, fr.id) id,
                    a.shade,
                    a.qty_ply,
                    a.range_awal,
                    a.range_akhir,
                    concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) kode,
                    COALESCE(ms.tujuan, ms_old.tujuan) tujuan,
                    CASE WHEN pds.id is null THEN (IF(ms_old.tujuan = 'non secondary', a.lokasi, ms_old.proses)) ELSE (IF(ms.tujuan = 'non secondary', '-', ms.proses)) END lokasi,
                    CASE WHEN pds.id is null THEN (IF(ms_old.tujuan = 'non secondary', ms_old.proses, '-')) ELSE (IF(ms.tujuan = 'non secondary', ms.proses, '-')) END tempat,
                    a.id_qr_stocker,
                    (CASE WHEN fp.id > 0 THEN 'PIECE' ELSE (CASE WHEN fr.id > 0 THEN 'REJECT' ELSE 'NORMAL' END) END) tipe
                FROM
                    `stocker_input` a
                    left join master_sb_ws msb on msb.id_so_det = a.so_det_id
                    left join form_cut_input f on a.form_cut_id = f.id
                    left join form_cut_reject fr on a.form_reject_id = fr.id
                    left join form_cut_piece fp on a.form_piece_id = fp.id
                    left JOIN marker_input m ON m.kode = f.id_marker
                    left join part_detail pd on a.part_detail_id = pd.id
                    left join part_detail_secondary pds on pds.part_detail_id = pd.id
                    left join master_secondary ms on pds.master_secondary_id = ms.id
                    left join master_secondary ms_old on pds.master_secondary_id = ms_old.id
                WHERE
                    a.act_costing_ws = '" . $thisStocker->act_costing_ws . "' AND
                    a.color = '" . $thisStocker->color . "' AND
                    COALESCE(f.no_cut, fp.no_cut) = '" . $thisStocker->no_cut . "' AND
                    (a.cancel IS NULL OR a.cancel != 'y') and
                    (CASE WHEN pds.id IS NOT NULL THEN pds.urutan = 1 ELSE pd.id IS NOT NULL END)
            ");

            $user = Auth::user()->name;
            foreach ($data_header as $d) {
                if ($d->tujuan == 'NON SECONDARY') {
                    $tujuan = $d->tujuan;
                    $lokasi = $d->lokasi;
                    $tempat = $d->tempat;
                } else {
                    $tujuan = $d->tujuan;
                    $lokasi = $d->lokasi;
                    $tempat = '-';
                }

                $cekdata =  DB::select("
                    select
                        *
                    from
                        tmp_dc_in_input_new
                        left join dc_in_input on dc_in_input.id_qr_stocker = tmp_dc_in_input_new.id_qr_stocker
                    where
                        tmp_dc_in_input_new.id_qr_stocker = '" . $d->id_qr_stocker . "'
                ");

                $cekdata_fix = $cekdata ? $cekdata[0] : null;
                if ($cekdata_fix ==  null) {

                    $cekdata_fix = $cekdata ? $cekdata[0] : null;
                    if ($cekdata_fix ==  null) {

                        DB::insert("
                            insert into tmp_dc_in_input_new
                            (
                                id_qr_stocker,
                                qty_reject,
                                qty_replace,
                                tujuan,
                                tempat,
                                lokasi,
                                user
                            )
                            values
                            (
                                '" . $d->id_qr_stocker . "',
                                '0',
                                '0',
                                '$tujuan',
                                '$tempat',
                                '$lokasi',
                                '$user'
                            )
                        ");
                    }
                }
            }

            return array(
                'status' => 200,
                'message' => 'Data Stocker berhasil disimpan',
                'redirect' => '',
                'table' => 'datatable-scan',
                'additional' => [],
                'callback' => 'resetCheckedStocker()'
            );
        }

        return array(
            'status' => 400,
            'message' => 'Data Stocker gagal disimpan',
            'redirect' => '',
            'table' => 'datatable-scan',
            'additional' => [],
            'callback' => 'resetCheckedStocker()'
        );
    }

    public function show_tmp_dc_in(Request $request)
    {
        $data_tmp_dc_in = DB::select("
            SELECT
                s.id_qr_stocker,
                (case when s.qty_ply_mod > 0 THEN s.qty_ply_mod ELSE s.qty_ply END) - coalesce(tmp.qty_reject,0) + coalesce(tmp.qty_replace,0) qty_in,
                tmp.qty_reject,
                tmp.qty_replace,
                COALESCE(ms.tujuan, ms_old.tujuan) tujuan,
                tmp.tempat,
                tmp.lokasi,
                tmp.ket,
                concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade)kode
            from
                stocker_input s
                left join part_detail pd on s.part_detail_id = pd.id
                left join part_detail_secondary pds on pds.part_detail_id = pd.id
                left join master_secondary ms on pds.master_secondary_id = ms.id
                left join master_secondary ms_old on ms_old.id = pd.master_secondary_id
                left join tmp_dc_in_input_new tmp on s.id_qr_stocker = tmp.id_qr_stocker
            where
                s.id_qr_stocker= '$request->id_c' and
                (s.cancel is null or s.cancel != 'y') and
                (CASE WHEN pds.id IS NOT NULL THEN pds.urutan = 1 ELSE pd.id IS NOT NULL END)
            group by
                s.id
        ");

        return json_encode($data_tmp_dc_in[0]);
    }

    public function update_tmp_dc_in(Request $request)
    {
        if ($request->txttuj == 'NON SECONDARY') {
            $update_stocker_input = DB::update("
                update
                    stocker_input
                set
                    tempat = '" . $request->cbotempat . "',
                    tujuan = '" . $request->txttuj . "',
                    lokasi = '" . $request->cbolokasi . "'
                where
                    concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) = '" . $request->id_kode . "'
            ");

            // // Trolley Things
            // if ($request->cbotempat == "TROLLEY") {
            //     $lastTrolleyStock = TrolleyStocker::select('kode')->orderBy('id', 'desc')->first();
            //     $trolleyStockNumber = $lastTrolleyStock ? intval(substr($lastTrolleyStock->kode, -5)) + 1 : 1;

            //     $stockerData = Stocker::whereRaw("concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) = '" . $request->id_kode . "'")->get();

            //     $trolleyStockArr = [];

            //     $thisTrolley = Trolley::where("nama_trolley", $request->cbolokasi)->first();
            //     if ($thisTrolley) {

            //         $i = 0;
            //         foreach ($stockerData as $stocker) {
            //             $trolleyCheck = TrolleyStocker::where('stocker_id', $stocker->id)->first();
            //             if (!$trolleyCheck) {
            //                 array_push($trolleyStockArr, [
            //                     "kode" => "TLS".sprintf('%05s', ($trolleyStockNumber+$i)),
            //                     "trolley_id" => $thisTrolley->id,
            //                     "stocker_id" => $stocker->id,
            //                     "status" => "active",
            //                     "tanggal_alokasi" => date('Y-m-d'),
            //                     "created_at" => Carbon::now(),
            //                     "updated_at" => Carbon::now(),
            //                 ]);

            //                 $i++;
            //             }
            //         }

            //         $storeTrolleyStock = TrolleyStocker::insert($trolleyStockArr);

            //         if (count($trolleyStockArr) > 0) {
            //             $updateStocker = Stocker::whereRaw("concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) = '" . $request->id_kode . "'")->
            //                 update([
            //                     "status" => "trolley",
            //                     "latest_alokasi" => Carbon::now()
            //                 ]);
            //         }
            //     }
            // }
        }

        $update_tmp_dc_in = DB::table("tmp_dc_in_input_new")->where("id_qr_stocker", $request->id_c)->update([
                "qty_reject" => $request->txtqtyreject,
                "qty_replace" => $request->txtqtyreplace,
                "tujuan" => $request->txttuj,
                "tempat" => $request->cbotempat,
                "lokasi" => $request->cbolokasi,
                "ket" => $request->txtket
            ]);

        if (!(is_nan($update_tmp_dc_in))) {
            return array(
                'status' => 300,
                'message' => 'Data Stocker "' . $request->id_c . '" berhasil diubah',
                'redirect' => '',
                'table' => 'datatable-scan',
                'additional' => [],
                'callback' => 'resetCheckedStocker()'
            );
        }
    }

    public function update_mass_tmp_dc_in(Request $request)
    {
        ini_set('max_execution_time', 36000);

        $massStockerIds = explode(",", $request->mass_id_c);

        if (count($massStockerIds) > 0) {
            $stockerCodes = Stocker::selectRaw("concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) kode")->whereIn("id_qr_stocker", $massStockerIds)->pluck('kode')->toArray();
            $stockerCodeRaw = "(";
            for ($i = 0; $i < count($stockerCodes); $i++) {
                if ($i > 0) {
                    $stockerCodeRaw .= ", '" . $stockerCodes[$i] . "'";
                } else {
                    $stockerCodeRaw .= "'" . $stockerCodes[$i] . "'";
                }
            }
            $stockerCodeRaw .= ")";

            if ($request->mass_txttuj == 'NON SECONDARY') {
                $update_stocker_input = DB::update("
                    update
                        stocker_input
                    set
                        tempat = '" . $request->mass_cbotempat . "',
                        tujuan = '" . $request->mass_txttuj . "',
                        lokasi = '" . $request->mass_cbolokasi . "'
                    where
                        concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) in " . $stockerCodeRaw . "
                ");

                // Trolley Things
                // if ($request->mass_cbotempat == "TROLLEY") {
                //     $lastTrolleyStock = TrolleyStocker::select('kode')->orderBy('id', 'desc')->first();
                //     $trolleyStockNumber = $lastTrolleyStock ? intval(substr($lastTrolleyStock->kode, -5)) + 1 : 1;

                //     $stockerData = Stocker::whereRaw("concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) in " . $stockerCodeRaw)->get();

                //     $trolleyStockArr = [];

                //     $thisTrolley = Trolley::where("nama_trolley", $request->mass_cbolokasi)->first();
                //     if ($thisTrolley) {

                //         $i = 0;
                //         foreach ($stockerData as $stocker) {
                //             $trolleyCheck = TrolleyStocker::where('stocker_id', $stocker->id)->first();
                //             if (!$trolleyCheck) {
                //                 array_push($trolleyStockArr, [
                //                     "kode" => "TLS".sprintf('%05s', ($trolleyStockNumber+$i)),
                //                     "trolley_id" => $thisTrolley->id,
                //                     "stocker_id" => $stocker->id,
                //                     "status" => "active",
                //                     "tanggal_alokasi" => date('Y-m-d'),
                //                     "created_at" => Carbon::now(),
                //                     "updated_at" => Carbon::now(),
                //                 ]);

                //                 $i++;
                //             }
                //         }

                //         $storeTrolleyStock = TrolleyStocker::insert($trolleyStockArr);

                //         if (count($trolleyStockArr) > 0) {
                //             $updateStocker = Stocker::whereRaw("concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) in " . $stockerCodeRaw)->
                //                 update([
                //                     "status" => "trolley",
                //                     "latest_alokasi" => Carbon::now()
                //                 ]);
                //         }
                //     }
                // }
            }

            $update_tmp_dc_in = DB::table("tmp_dc_in_input_new")->whereIn("id_qr_stocker", $massStockerIds)->update([
                    "tujuan" => $request->mass_txttuj,
                    "tempat" => $request->mass_cbotempat,
                    "lokasi" => $request->mass_cbolokasi,
                ]);

            if (!(is_nan($update_tmp_dc_in))) {
                return array(
                    'status' => 300,
                    'message' => 'Data Stocker "' . $request->mass_id_c . '" berhasil diubah',
                    'redirect' => '',
                    'table' => 'datatable-scan',
                    'additional' => [],
                    'callback' => 'resetCheckedStocker()'
                );
            }
        }

        return array(
            'status' => 400,
            'message' => 'Data Stocker "' . $request->mass_id_c . '" gagal diubah',
            'redirect' => '',
            'table' => 'datatable-scan',
            'additional' => [],
            'callback' => 'resetCheckedStocker()'
        );
    }

    public function delete_mass_tmp_dc_in(Request $request)
    {
        ini_set('max_execution_time', 36000);

        $massStockerIds = explode(",", $request->ids);

        if (count($massStockerIds) > 0) {
            $delete_tmp_dc_in = DB::table("tmp_dc_in_input_new")->whereIn("id_qr_stocker", $massStockerIds)->delete();

            if ($delete_tmp_dc_in) {
                return array(
                    "status" => 200,
                    "message" => "Stock DC berhasil dihapus"
                );
            }
        }

        return array(
            "status" => 200,
            "message" => "Stock DC gagal dihapus"
        );
    }

    public function store(Request $request)
    {
        $tgltrans = date('Y-m-d');
        $timestamp = Carbon::now();
        $user = Auth::user()->name;

        // Log : stocker yang akan disimpan (list tmp milik user)
        $tmpToSave = $this->getTmpDcInToSave($user);

        // Check Close Order
        $tmpOrder = collect(DB::select("
            select
                msb.id_act_cost,
                COALESCE(msb.ws, ms.act_costing_ws) ws,
                GROUP_CONCAT(tmp.id_qr_stocker SEPARATOR ', ') id_qr_stocker
            from
                tmp_dc_in_input_new tmp
                left join stocker_input ms on tmp.id_qr_stocker = ms.id_qr_stocker
                left join master_sb_ws msb on msb.id_so_det = ms.so_det_id
            where
                tmp.tujuan > '' and
                tmp.lokasi > '' and
                tmp.tempat > '' and
                tmp.user = '$user'
            group by
                msb.id_act_cost,
                COALESCE(msb.ws, ms.act_costing_ws)
        "));
        $closeOrderMessage = "";
        foreach ($tmpOrder as $order) {
            if ($order->id_act_cost && checkCloseOrder($order->id_act_cost)) {
                $closeOrderMessage .= "<br> WS <b>'".$order->ws."'</b> sudah close order. <br> Stocker : <b>".$order->id_qr_stocker."</b> <br>";
            }
        }
        if ($closeOrderMessage) {
            $failedMessage = 'Data gagal disimpan. Hapus stocker berikut dari List Data : <br>'.$closeOrderMessage;

            return array(
                'status' => 400,
                'message' => $failedMessage,
            );
        }

        // Check DC
        $tmpDc = collect(DB::select("
            select
                tmp.id_qr_stocker,
                dc.id dc_id,
                dc.tgl_trans
            from
                tmp_dc_in_input_new tmp
                left join stocker_input ms on tmp.id_qr_stocker = ms.id_qr_stocker
                left join dc_in_input dc on dc.id_qr_stocker = ms.id_qr_stocker
            where
                tmp.tujuan > '' and
                tmp.lokasi > '' and
                tmp.tempat > '' and
                tmp.user = '$user'
        "));
        $dcRescan = $tmpDc->whereNotNull("dc_id");

        // Generate Rescan Message
        $message = "<br>";
        foreach ($dcRescan as $rescan) {
            if (checkClosingDate($rescan->tgl_trans)) {
                $failedMessage = 'Stocker <b>'.$rescan->id_qr_stocker.'</b> tidak dapat di rescan karena periode sudah ditutup. <br><br> Tanggal scan : <b>'.$rescan->tgl_trans.'</b>';

                return array(
                    'status' => 400,
                    'message' => $failedMessage,
                );
            }
            $message .= "<br> <span class='text-danger fw-bold'>" . $rescan->id_qr_stocker . " sudah discan pada tanggal " . $rescan->tgl_trans . "</span>";
        }

        // Check Saldo WIP Cutting (config dc.wip_cutting_check : off / warn / block)
        $wipCuttingCheck = $this->checkWipCuttingSaldo($user);
        if ($wipCuttingCheck && $wipCuttingCheck['insufficient']) {
            $saldoMessage = $this->wipCuttingSaldoMessage($wipCuttingCheck['insufficient']);

            if (config('dc.wip_cutting_check', 'off') === 'block') {
                return array(
                    'status' => 400,
                    'message' => 'Data gagal disimpan. Saldo WIP Cutting tidak cukup : <br><br>'.$saldoMessage,
                );
            }

            $message .= "<br><br><span class='text-danger fw-bold'>Peringatan : saldo WIP Cutting tidak cukup</span><br>".$saldoMessage;
        }

        // Log : data dc in lama dari stocker yang di-rescan (sebelum ditimpa REPLACE)
        $rescanOldData = [];
        $rescanIds = $dcRescan->pluck("dc_id")->toArray();
        if (count($rescanIds) > 0) {
            $rescanOldData = DB::table("dc_in_input")->
                select("id", "id_qr_stocker", "tgl_trans", "tujuan", "lokasi", "tempat", "qty_awal", "qty_reject", "qty_replace", "created_by_username", "created_at")->
                whereIn("id", $rescanIds)->
                get()->
                toArray();
        }

        DB::beginTransaction();
        try {
            // DC In Input Insert
            // affectingStatement : supaya tahu ada baris yang berubah atau tidak (REPLACE menghitung 2 baris untuk tiap rescan)
            $affected = DB::affectingStatement("
                REPLACE INTO dc_in_input
                (
                    id_qr_stocker,
                    tgl_trans,
                    tujuan,
                    lokasi,
                    tempat,
                    qty_awal,
                    qty_reject,
                    qty_replace,
                    user,
                    status,
                    created_by,
                    created_by_username,
                    created_at,
                    updated_at,
                    rescanned,
                    rescanned_by,
                    rescanned_by_username,
                    rescanned_at
                )
                select
                    tmp.id_qr_stocker,
                    COALESCE(dc.tgl_trans, '$tgltrans') tgl_trans,
                    tmp.tujuan,
                    tmp.lokasi,
                    tmp.tempat,
                    (case when ms.qty_ply_mod > 0 THEN ms.qty_ply_mod ELSE ms.qty_ply END) qty_awal,
                    tmp.qty_reject,
                    tmp.qty_replace,
                    tmp.user,
                    'N',
                    COALESCE(dc.created_by, '" . Auth::user()->id . "') created_by,
                    COALESCE(dc.created_by_username,'" . Auth::user()->username . "') created_by_username,
                    COALESCE(dc.created_at, '$timestamp') created_at,
                    '$timestamp' updated_at,
                    (CASE WHEN dc.id IS NOT NULL THEN 1 ELSE 0 END) rescanned,
                    (CASE WHEN dc.id IS NOT NULL THEN '" . Auth::user()->id . "' ELSE null END) rescanned_by,
                    (CASE WHEN dc.id IS NOT NULL THEN '" . Auth::user()->username . "' ELSE null END) rescanned_by_username,
                    '$timestamp' rescanned_at
                from
                    tmp_dc_in_input_new tmp
                    left join stocker_input ms on tmp.id_qr_stocker = ms.id_qr_stocker
                    left join dc_in_input dc on dc.id_qr_stocker = ms.id_qr_stocker
                where
                    tmp.tujuan > '' and
                    tmp.lokasi > '' and
                    tmp.tempat > '' and
                    tmp.user = '$user'
            ");

            // Update Stocker
            $data_tmp_dc_in = DB::select("
                SELECT
                    s.id_qr_stocker,
                    (case when s.qty_ply_mod > 0 THEN s.qty_ply_mod ELSE s.qty_ply END) - coalesce(tmp.qty_reject,0) + coalesce(tmp.qty_replace,0) qty_in,
                    tmp.qty_reject,
                    tmp.qty_replace,
                    COALESCE(ms.tujuan, ms_old.tujuan) tujuan,
                    tmp.tempat,
                    tmp.lokasi,
                    tmp.ket,
                    concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) kode
                from
                    stocker_input s
                    left join part_detail pd on s.part_detail_id = pd.id
                    left join part_detail_secondary pds on pds.part_detail_id = pd.id
                    left join master_secondary ms on pds.master_secondary_id = ms.id
                    left join master_secondary ms_old on ms_old.id = pd.master_secondary_id
                    left join tmp_dc_in_input_new tmp on s.id_qr_stocker = tmp.id_qr_stocker
                where
                    (s.cancel is null or s.cancel != 'y') and
                    (CASE WHEN pds.id IS NOT NULL THEN pds.urutan = 1 ELSE pd.id IS NOT NULL END) and
                    tmp.user = '" . $user . "' and
                    ms.tujuan = 'NON SECONDARY'
                group by
                    concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade)
            ");
            foreach ($data_tmp_dc_in as $data_tmp) {
                if ($data_tmp) {
                    Stocker::whereRaw("concat(so_det_id,'_',range_awal,'_',range_akhir,'_',shade) = '" . $data_tmp->kode . "'")->update([
                        "tempat" => $data_tmp->tempat,
                        "lokasi" => $data_tmp->lokasi,
                    ]);
                }
            }

            // Rack Detail Stocker Insert
            DB::insert("
                INSERT INTO rack_detail_stocker
                (
                    detail_rack_id,
                    nm_rak,
                    stocker_id,
                    qty_in,
                    status,
                    created_at,
                    updated_at
                )
                select
                    r.id,nama_detail_rak,
                    tmp.id_qr_stocker,
                    (case when s.qty_ply_mod > 0 THEN s.qty_ply_mod ELSE s.qty_ply END) - qty_reject + qty_replace qty_in,
                    'active',
                    '$timestamp',
                    '$timestamp'
                from
                    tmp_dc_in_input_new tmp
                    left join rack_detail r on tmp.lokasi = r.nama_detail_rak
                    left join stocker_input s on tmp.id_qr_stocker = s.id_qr_stocker
                where
                    tmp.tujuan = 'NON SECONDARY' and
                    tmp.tempat = 'RAK' and
                    tmp.tujuan > '' and
                    tmp.lokasi > '' and
                    tmp.tempat > '' and
                    (s.cancel is null or s.cancel != 'y') and
                    user = '$user'
            ");

            DB::commit();
        } catch (\Throwable $e) {
            // Batalkan semua perubahan, lalu lempar ulang supaya perilaku error tetap sama seperti sebelumnya
            DB::rollBack();
            throw $e;
        }

        // Log : hanya jika ada data dc in yang benar-benar berubah
        if ($affected > 0) {
            $this->writeDcInLog([
                "status" => "success",
                "message" => "Data DC In disimpan.",
                "total" => count($tmpToSave),
                "rescan_total" => count($rescanOldData),
                "stockers" => $tmpToSave,
                "rescan_old" => $rescanOldData,
                // Hasil cek saldo WIP Cutting (null = tidak dicek / gagal dicek)
                "wip_cutting_check" => $wipCuttingCheck,
            ]);
        }

        // Trolley Stocker Insert
        // $lastKode = DB::table('trolley_stocker')
        //     ->select('kode')
        //     ->orderBy('id', 'desc')
        //     ->value('kode');
        // $startNumber = $lastKode ? intval(substr($lastKode, -5)) + 1 : 1;
        // DB::statement("SET @rownum := 0");
        // DB::statement("SET @kodeStart := {$startNumber}");
        // DB::statement("
        //     INSERT INTO trolley_stocker (
        //         kode,
        //         stocker_id,
        //         trolley_id,
        //         status,
        //         tanggal_alokasi,
        //         created_by,
        //         created_by_username,
        //         created_at,
        //         updated_at
        //     )
        //     SELECT
        //         CONCAT('TLS', LPAD(@kodeStart + (@rownum := @rownum + 1), 5, '0')) AS kode,
        //         s.id,
        //         tr.id,
        //         'active',
        //         tmp.id_qr_stocker,
        //         '$tgltrans',
        //         (CASE WHEN s.qty_ply_mod > 0 THEN s.qty_ply_mod ELSE s.qty_ply END) - qty_reject + qty_replace AS qty_in,
        //         '".Auth::user()->id."'
        //         '".Auth::user()->username."'
        //         '$timestamp',
        //         '$timestamp'
        //     FROM tmp_dc_in_input_new tmp
        //     LEFT JOIN trolley tr ON tr.nama_trolley = tmp.lokasi
        //     LEFT JOIN stocker_input s ON tmp.id_qr_stocker = s.id_qr_stocker
        //     WHERE
        //         tmp.tujuan = 'NON SECONDARY'
        //         AND tmp.tujuan > ''
        //         AND tmp.lokasi > ''
        //         AND tmp.tempat > ''
        //         AND (s.cancel IS NULL OR s.cancel != 'y')
        //         AND user = '$user'
        // ");

        return array(
            'status' => 900,
            'message' => 'Data Disimpan ' . $message,
            'redirect' => 'reload',
            'table' => '',
            'additional' => [],
            'callback' => 'cleard()',
        );
    }

    public function destroy(Request $request)
    {
        $user = Auth::user()->name;

        // Log : simpan dulu data yang akan dihapus (setelah dihapus tidak bisa dilacak lagi)
        $tmpToDelete = $this->getTmpDcInToSave($user);

        $deleted = DB::delete(
            "DELETE FROM tmp_dc_in_input_new where tujuan > '' and lokasi > '' and tempat > '' and user = '$user'"
        );

        // Log : hanya jika ada baris yang benar-benar terhapus
        if ($deleted > 0) {
            $this->writeDcInLog([
                "status" => "success",
                "message" => "List DC In dihapus.",
                "total" => $deleted,
                "stockers" => $tmpToDelete,
            ]);
        }
    }

    /**
     * Ambil list tmp DC In milik user yang siap disimpan
     * (kondisinya sama dengan query di store() & destroy()).
     */
    private function getTmpDcInToSave($user)
    {
        return DB::table("tmp_dc_in_input_new")->
            select("id_qr_stocker", "tujuan", "tempat", "lokasi", "qty_reject", "qty_replace", "ket")->
            where("tujuan", ">", "")->
            where("lokasi", ">", "")->
            where("tempat", ">", "")->
            where("user", $user)->
            get()->
            toArray();
    }

    /**
     * Cek saldo akhir WIP Cutting saat store, untuk stocker BARU di tmp DC In milik user
     * yang siap disimpan. Hanya jalan kalau config dc.wip_cutting_check = warn / block.
     *
     * @return array|null  null kalau tidak dicek / gagal dicek; selain itu
     *                     ['insufficient' => [...], 'checked' => int, 'duration_ms' => int]
     */
    private function checkWipCuttingSaldo($user)
    {
        $mode = config('dc.wip_cutting_check', 'off');
        if (!in_array($mode, ['warn', 'block'], true)) {
            return null;
        }

        $startedAt = microtime(true);

        try {
            $result = $this->getWipCuttingSaldoTmp($user, true);
            if ($result['checked'] == 0) {
                return null;
            }

            // Ambil yang qty-nya melebihi saldo saja
            $insufficient = [];
            foreach ($result['rows'] as $row) {
                if (!$row['cukup']) {
                    $insufficient[] = $row;
                }
            }

            return [
                'insufficient' => $insufficient,
                'checked'      => $result['checked'],
                'duration_ms'  => (int) round((microtime(true) - $startedAt) * 1000),
            ];
        } catch (\Throwable $e) {
            // Checker gagal: jangan hentikan DC In, cukup catat
            \Log::warning("Cek saldo WIP Cutting (DC In) gagal : ".$e->getMessage());

            return null;
        }
    }

    /**
     * Tombol "Cek Stock" di halaman Scan DC IN: saldo WIP Cutting untuk stocker di tmp milik user
     * (DataTable serverside, tidak tergantung config dc.wip_cutting_check).
     */
    public function cek_stock_tmp_dc_in(Request $request)
    {
        $user = Auth::user()->name;

        try {
            // Hasil disimpan sebentar (1 menit) supaya ganti halaman / sort / search di tabel
            // tidak menjalankan query stock checker berulang. Kunci cache berubah kalau isi tmp berubah.
            $result = $this->getWipCuttingSaldoTmp($user, false, 60);
        } catch (\Throwable $e) {
            \Log::warning("Cek stock tmp DC In gagal : ".$e->getMessage());

            return response()->json(['message' => 'Cek stock gagal : '.$e->getMessage()], 500);
        }

        return DataTables::of(collect($result['rows']))
            ->addColumn('jumlah_stocker', fn ($row) => count($row['stockers']))
            ->editColumn('stockers', fn ($row) => implode(', ', $row['stockers']))
            ->toJson();
    }

    /**
     * Hitung saldo WIP Cutting untuk stocker baru di tmp DC In milik user.
     * Stocker rescan (sudah pernah DC In), cancel, dan stocker manual dilewati.
     *
     * Kunci perbandingan = ws / color / size / panel / nama part (lewat CuttingService::getSaldoAkhirWipCutting).
     * Panel & part mengikuti aturan laporan: complement, part_custom, STK-bag.
     *
     * @param  string $user
     * @param  bool   $onlyReady     true = hanya tmp yang tujuan / tempat / lokasi-nya sudah diisi (yang akan disimpan)
     * @param  int    $cacheSeconds  0 = tanpa cache
     * @return array  ['checked' => jumlah stocker, 'rows' => [[ws, color, size, panel, part, qty, saldo, sisa, found, cukup, stockers], ...]]
     */
    private function getWipCuttingSaldoTmp($user, $onlyReady = true, $cacheSeconds = 0)
    {
        $readyCondition = $onlyReady ? "tmp.tujuan > '' AND tmp.lokasi > '' AND tmp.tempat > '' AND" : "";

        // Stocker baru (belum pernah DC In) di tmp milik user, beserta ws / color / size / panel / part-nya
        $stockers = DB::select("
            SELECT
                tmp.id_qr_stocker,
                MAX(msb.ws) ws,
                MAX(msb.color) color,
                MAX(msb.size) size,
                MAX(CASE WHEN COALESCE(pcust.set_part_status, pd.part_status) = 'complement' THEN COALESCE(pcom.panel, p.panel) ELSE p.panel END) panel,
                MAX(CASE WHEN mp.nama_part = 'STK' THEN CONCAT(mp.nama_part, '-', mp.bag) ELSE mp.nama_part END) nama_part,
                MAX(CASE WHEN s.qty_ply_mod > 0 THEN s.qty_ply_mod ELSE s.qty_ply END) qty
            FROM
                tmp_dc_in_input_new tmp
                INNER JOIN stocker_input s ON s.id_qr_stocker = tmp.id_qr_stocker
                LEFT JOIN dc_in_input dc ON dc.id_qr_stocker = tmp.id_qr_stocker
                LEFT JOIN master_sb_ws msb ON msb.id_so_det = s.so_det_id
                LEFT JOIN part_detail pd ON pd.id = s.part_detail_id
                LEFT JOIN part p ON p.id = pd.part_id
                LEFT JOIN part_detail pdcom ON pdcom.id = pd.from_part_detail
                LEFT JOIN part pcom ON pcom.id = pdcom.part_id
                LEFT JOIN master_part mp ON mp.id = pd.master_part_id
                LEFT JOIN part_custom pcust ON pcust.part_id = p.id AND pcust.part_detail_id = pd.id AND pcust.color = s.color
                    AND (pcust.tanggal_berlaku IS NULL OR pcust.tanggal_berlaku <= CURDATE())
            WHERE
                {$readyCondition}
                tmp.user = ? AND
                dc.id IS NULL AND
                (s.cancel IS NULL OR s.cancel != 'y') AND
                (s.notes IS NULL OR s.notes NOT LIKE '%STOCKER MANUAL%')
            GROUP BY
                tmp.id_qr_stocker
        ", [$user]);

        if (count($stockers) == 0) {
            return ['checked' => 0, 'rows' => []];
        }

        // 1. Kelompokkan stocker per ws / color / size / panel / part, jumlahkan qty-nya
        $needed = [];
        $combos = [];
        foreach ($stockers as $stocker) {
            $key = $this->wipCuttingKey($stocker->ws, $stocker->color, $stocker->size, $stocker->panel, $stocker->nama_part);

            if (!isset($needed[$key])) {
                $needed[$key] = [
                    'ws'       => $stocker->ws,
                    'color'    => $stocker->color,
                    'size'     => $stocker->size,
                    'panel'    => $stocker->panel,
                    'part'     => $stocker->nama_part,
                    'qty'      => 0,
                    'stockers' => [],
                ];
            }

            $needed[$key]['qty'] += (float) $stocker->qty;
            $needed[$key]['stockers'][] = $stocker->id_qr_stocker;

            // ws / color / size untuk filter saldo (bukan so_det, karena laporan
            // menggabungkan semua dest dari size yang sama)
            $combos[] = [$stocker->ws, $stocker->color, $stocker->size];
        }

        // 2. Ambil saldo akhir WIP Cutting hari ini untuk ws / color / size tersebut
        $getSaldo = fn () => app(CuttingService::class)->getSaldoAkhirWipCutting(date('Y-m-d'), ['combos' => $combos]);

        if ($cacheSeconds > 0) {
            $cacheKey  = 'dc-in-cek-stock:' . md5($user . '|' . date('Y-m-d') . '|' . json_encode($stockers));
            $saldoRows = \Cache::remember($cacheKey, $cacheSeconds, $getSaldo);
        } else {
            $saldoRows = $getSaldo();
        }

        $saldo = [];
        foreach ($saldoRows as $row) {
            $key = $this->wipCuttingKey($row->ws, $row->color, $row->size, $row->panel, $row->nama_part);
            $saldo[$key] = ($saldo[$key] ?? 0) + (float) $row->saldo_akhir;
        }

        // 3. Bandingkan: qty yang mau di-DC In tidak boleh lebih dari saldo
        $rows = [];
        foreach ($needed as $key => $item) {
            $available = $saldo[$key] ?? 0;

            $item['saldo'] = $available;
            $item['sisa']  = $available - $item['qty'];   // saldo setelah DC In
            $item['found'] = isset($saldo[$key]);         // false = saldo tidak ditemukan sama sekali
            $item['cukup'] = $item['qty'] <= $available;

            $rows[] = $item;
        }

        return ['checked' => count($stockers), 'rows' => $rows];
    }

    /**
     * Kunci pembanding saldo: "WS|COLOR|SIZE|PANEL|PART" (huruf besar, tanpa spasi di ujung).
     * Part kosong dan '-' dianggap sama (laporan lama pakai '', laporan baru pakai '-').
     */
    private function wipCuttingKey($ws, $color, $size, $panel, $part)
    {
        $part = trim((string) $part);
        if ($part === '-') {
            $part = '';
        }

        $values = [$ws, $color, $size, $panel, $part];
        foreach ($values as $i => $value) {
            $values[$i] = mb_strtoupper(trim((string) $value));
        }

        return implode('|', $values);
    }

    /**
     * Pesan HTML kekurangan saldo WIP Cutting untuk ditampilkan ke user.
     */
    private function wipCuttingSaldoMessage(array $insufficient)
    {
        $lines = array_map(function ($item) {
            return "<b>".e($item['ws'])." / ".e($item['color'])." / ".e($item['size'])." / ".e($item['panel'])." / ".e($item['part'] ?: '-')."</b>"
                ." : qty ".$item['qty'].", saldo ".($item['found'] ? $item['saldo'] : 'tidak ditemukan')
                ."<br><small>".e(implode(', ', $item['stockers']))."</small>";
        }, $insufficient);

        return implode("<br>", $lines);
    }

    /**
     * Simpan log DC In ke activity_log_history (lewat helper logHistory).
     * activity, subject_type & route_name terisi otomatis dari route.
     * Kalau log gagal disimpan, transaksi tetap jalan (error hanya dicatat di laravel.log).
     */
    private function writeDcInLog(array $properties)
    {
        try {
            logHistory(null, $properties);
        } catch (\Throwable $e) {
            \Log::warning("Log DC In gagal disimpan : ".$e->getMessage());
        }
    }

    public function dcInList(Request $request)
    {
        $idQrStockers = explode("\n", $request->stocker_ids);

        $dcInList = DCIn::selectRaw("
                dc_in_input.tgl_trans,
                dc_in_input.id_qr_stocker,
                master_sb_ws.ws,
                master_sb_ws.styleno,
                master_sb_ws.color,
                master_sb_ws.size,
                dc_in_input.qty_awal,
                dc_in_input.qty_reject,
                dc_in_input.qty_replace,
                (dc_in_input.qty_awal - dc_in_input.qty_reject + dc_in_input.qty_replace) qty_in,
                dc_in_input.tujuan,
                dc_in_input.lokasi,
                secondary_inhouse_in_input.created_at sec_inhouse_in,
                secondary_inhouse_input.created_at sec_inhouse_out,
                secondary_in_input.created_at sec_in,
                CONCAT(COALESCE(trolley.nama_trolley,'-'), ' (', COALESCE(trolley_stocker.created_at, '-'), ')') trolley,
                CONCAT(COALESCE(loading_line.nama_line,'-'), ' (', COALESCE(loading_line.created_at, '-'), ')') line,
                dc_in_input.created_at,
                dc_in_input.updated_at
            ")->leftJoin("stocker_input", "stocker_input.id_qr_stocker", "=", "dc_in_input.id_qr_stocker")->leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input.so_det_id")->leftJoin("secondary_inhouse_in_input", "secondary_inhouse_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->leftJoin("secondary_inhouse_input", "secondary_inhouse_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->leftJoin("secondary_in_input", "secondary_in_input.id_qr_stocker", "=", "stocker_input.id_qr_stocker")->leftJoin("trolley_stocker", "trolley_stocker.stocker_id", "=", "stocker_input.id")->leftJoin("trolley", "trolley.id", "=", "trolley_stocker.trolley_id")->leftJoin("loading_line", "loading_line.stocker_id", "=", "stocker_input.id")->whereIn("dc_in_input.id_qr_stocker", $idQrStockers)->get();

        return DataTables::of($dcInList)->toJson();
    }
}
