<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ExportLaporanTrfGarment;
use App\Exports\ExportStokTemporaryTrfGarment;

class PackingTransferGarmentController extends Controller
{
    private const TANPA_LINE = 'TANPA LINE';
    private const TANPA_PO = 'TANPA PO';

    public function index(Request $request)
    {
        $tgl_awal = $request->dateFrom;
        $tgl_akhir = $request->dateTo;
        $sumber = $request->sumber;
        $user = Auth::user()->name;

        if ($request->ajax()) {
            $additionalQuery = '';
            $data_input = DB::select("
                SELECT *
                    FROM (
                        SELECT
                            a.no_trans,
                            CONCAT(
                                DATE_FORMAT(tgl_trans, '%d'), '-',
                                LEFT(DATE_FORMAT(tgl_trans, '%M'), 3), '-',
                                DATE_FORMAT(tgl_trans, '%Y')
                            ) AS tgl_trans_fix,
                            a.line,
                            UPPER(a.po) AS po,
                            m.ws,
                            m.color,
                            m.size,
                            m.styleno,
                            a.qty,
                            IF(a.qty - c.qty_in = 0, 'Full', '-') AS status,
                            a.id,
                            UPPER(
                                CASE
                                    WHEN a.tujuan = 'Packing' THEN 'Packing Central'
                                    ELSE a.tujuan
                                END
                            ) AS tujuan,
                            'PACKING LINE' AS sumber,
                            a.created_at,
                            a.created_by
                        FROM packing_trf_garment a
                        LEFT JOIN ppic_master_so p ON a.id_ppic_master_so = p.id
                        INNER JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                        LEFT JOIN (
                            SELECT
                                id_trf_garment,
                                SUM(qty) AS qty_in
                            FROM packing_packing_in
                            WHERE sumber = 'Sewing'
                            GROUP BY id_trf_garment
                        ) c ON a.id = c.id_trf_garment
                        WHERE tgl_trans >= '$tgl_awal'
                        AND tgl_trans <= '$tgl_akhir'

                        UNION

                        SELECT
                            a.no_trans,
                            CONCAT(
                                DATE_FORMAT(tgl_trans, '%d'), '-',
                                LEFT(DATE_FORMAT(tgl_trans, '%M'), 3), '-',
                                DATE_FORMAT(tgl_trans, '%Y')
                            ) AS tgl_trans_fix,
                            'TEMPORARY PACKING' AS line,
                            UPPER(a.po) AS po,
                            m.ws,
                            m.color,
                            m.size,
                            m.styleno,
                            a.qty,
                            IF(a.qty - c.qty_in = 0, 'Full', '-') AS status,
                            a.id,
                            'PACKING CENTRAL' AS tujuan,
                            'TEMPORARY PACKING' AS sumber,
                            a.created_at,
                            a.created_by
                        FROM packing_trf_garment_out_temporary a
                        INNER JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                        LEFT JOIN (
                            SELECT
                                packing_trf_garment_out_temporary_id,
                                SUM(qty) AS qty_in
                            FROM packing_packing_in
                            WHERE sumber = 'TEMPORARY PACKING'
                            GROUP BY packing_trf_garment_out_temporary_id
                        ) c ON a.id = c.packing_trf_garment_out_temporary_id
                        WHERE tgl_trans >= '$tgl_awal'
                        AND tgl_trans <= '$tgl_akhir'
                    ) x
                    WHERE x.sumber = '$sumber'
                    ORDER BY x.created_at DESC
            ");

            return DataTables::of($data_input)->toJson();
        }

        return view('packing.packing_transfer_garment', ['page' => 'dashboard-packing', "subPageGroup" => "packing-transfer-garment", "subPage" => "transfer-garment", "containerFluid" => true]);
    }

    public function create(Request $request)
    {
        $user = Auth::user()->name;

        $data_tujuan = DB::select("SELECT 'Packing' isi, 'Packing Central' tampil UNION ALL SELECT 'Temporary Packing' isi, 'Temporary Packing' tampil");

        $data_line = DB::connection('mysql_sb')->select("SELECT username isi, username tampil from userpassword
        where groupp = 'sewing' and locked != '1' or groupp = 'sewing' and locked is null
order by isi asc");

        return view('packing.create_packing_transfer_garment', [
            'page' => 'dashboard-packing',
            "subPageGroup" => "packing-transfer-garment",
            "subPage" => "transfer-garment",
            "containerFluid" => true,
            "data_tujuan" => $data_tujuan,
            "data_line" => $data_line,
            "user" => $user
        ]);
    }

    public function get_po(Request $request)
    {
        $line = $request->cbo_line;
        $tgl_shipment_min_setahun = date('Y-m-d', strtotime('-360 days'));

        $opsi_tanpa_po = "<option value='" . self::TANPA_PO . "'>" . self::TANPA_PO . "</option>";

        if ($line == self::TANPA_LINE) {
            // PO dari baris TANPA LINE di WIP, ditambah pilihan TANPA PO
            $data_po = $this->po_central_wip($line);
        } else if ($line) {
            // Filter by line: only POs that have output from this line
            if($request->cbo_tujuan == 'Temporary Packing'){
                $data_po = $this->po_temporary_wip($line);
            }else if($request->cbo_tujuan == 'Packing'){
                $data_po = $this->po_central_wip($line);
            }else{
                $data_po = DB::select("
                    SELECT
                        p.po AS isi,
                        m.styleno,
                        m.styleno_prod
                    FROM signalbit_erp.output_rfts_packing_po o
                    INNER JOIN ppic_master_so p ON o.po_id = p.id
                    INNER JOIN master_sb_ws m ON p.id_so_det = m.id_so_det
                    WHERE o.created_by_line = '$line'
                    AND p.tgl_shipment >= '$tgl_shipment_min_setahun'
                    GROUP BY p.po, m.styleno, m.styleno_prod
                    ORDER BY p.po ASC
                ");
            }
        } else {
            // No line filter: show all POs
            if($request->cbo_tujuan == 'Temporary Packing'){
                $data_po = $this->po_temporary_wip(null);
            }else{
                $data_po = DB::select("
                    SELECT p.po isi, m.styleno, m.styleno_prod
                    FROM ppic_master_so p
                    INNER JOIN master_sb_ws m ON p.id_so_det = m.id_so_det
                    WHERE tgl_shipment >= '$tgl_shipment_min_setahun'
                    GROUP BY p.po
                    ORDER BY p.po ASC
                ");
            }
        }

        $html = "<option value=''>-- Pilih PO --</option>";
        if ($request->cbo_tujuan == 'Packing' && (!$line || $line == self::TANPA_LINE
            || in_array($line, app(PackingLineController::class)->wipPackingLineTanpaPoLines(), true))) {
            $html .= $opsi_tanpa_po;
        }
        foreach ($data_po as $datapo) {
            $styleno     = htmlspecialchars($datapo->styleno      ?? '');
            $stylenoProd = htmlspecialchars($datapo->styleno_prod ?? '');

            if ($request->cbo_tujuan == 'Temporary Packing') {
                $html .= "<option value='Temporary Packing'"
                    . " data-so-det-id='{$datapo->so_det_id}'"
                    . " data-styleno='{$styleno}'"
                    . " data-stylenoprod='{$stylenoProd}'>"
                    . "Temporary Packing"
                    . "</option>";
            } else {
                // if ($datapo->close_order === 'Y') {
                //     $html .= "<option value='{$datapo->isi}' disabled style='color: #dc3545; font-weight: bold;'"
                //         . " data-styleno='{$styleno}'"
                //         . " data-stylenoprod='{$stylenoProd}'>"
                //         . "{$datapo->isi} (Close Order)"
                //         . "</option>";
                // } else {
                    $html .= "<option value='{$datapo->isi}'"
                        . " data-styleno='{$styleno}'"
                        . " data-stylenoprod='{$stylenoProd}'>"
                        . "{$datapo->isi}"
                        . "</option>";
                // }
            }
        }

        return $html;
    }

    public function get_line_by_po(Request $request)
    {
        $po = $request->cbo_po;

        if ($po == self::TANPA_PO) {
            // TANPA LINE + line yang punya saldo TANPA PO di WIP
            $html = '<option value="">-- Pilih Line --</option>'
                . "<option value='" . self::TANPA_LINE . "'>" . self::TANPA_LINE . "</option>";
            foreach (app(PackingLineController::class)->wipPackingLineTanpaPoLines() as $l) {
                $html .= "<option value='{$l}'>{$l}</option>";
            }
            return $html;
        }

        // Cari lines yang punya output untuk PO ini via output_rfts_packing_po
        if($request->cbo_tujuan == 'Temporary Packing'){
            $data_line = $this->line_temporary_wip($request->so_det_id);
        }else if($request->cbo_tujuan == 'Packing'){
            $data_line = $this->line_central_wip($po);
        }else{
            $data_line = DB::select("
                SELECT DISTINCT o.created_by_line isi, o.created_by_line tampil
                FROM signalbit_erp.output_rfts_packing_po o
                INNER JOIN ppic_master_so p ON o.po_id = p.id
                WHERE p.po = '$po'
                AND o.created_by_line IS NOT NULL
                ORDER BY o.created_by_line ASC
            ");
        }

        $html = '<option value="">-- Pilih Line --</option>';
        foreach ($data_line as $d) {
            $html .= "<option value='{$d->isi}'>{$d->tampil}</option>";
        }

        return $html;
    }

    // Packing Central: pilihan PO mengikuti baris line di WIP packing line
    private function po_central_wip($line)
    {
        $rows = app(PackingLineController::class)->wipPackingLineCentralByLine($line);

        $soDetList = array_values(array_unique(array_column($rows, 'so_det_id')));
        if (empty($soDetList)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($soDetList), '?'));
        $data_master = DB::select("
            SELECT id_so_det, styleno_prod
            FROM master_sb_ws
            WHERE id_so_det IN ($placeholders)
        ", $soDetList);

        $stylenoProd = [];
        foreach ($data_master as $d) {
            $stylenoProd[$d->id_so_det] = $d->styleno_prod;
        }

        $data_po = [];
        foreach ($rows as $row) {
            $prod = $stylenoProd[$row->so_det_id] ?? null;
            $data_po[$row->po . '|' . $row->styleno . '|' . $prod] = (object) [
                'isi'          => $row->po,
                'styleno'      => $row->styleno,
                'styleno_prod' => $prod,
            ];
        }
        ksort($data_po);

        return array_values($data_po);
    }

    // Packing Central: pilihan line mengikuti baris PO di WIP packing line
    private function line_central_wip($po)
    {
        $data_line = [];
        foreach (app(PackingLineController::class)->wipPackingLineCentralByPo($po) as $row) {
            $data_line[$row->line] = (object) [
                'isi'    => $row->line,
                'tampil' => $row->line,
            ];
        }
        ksort($data_line);

        return array_values($data_line);
    }

    // so_det_id dari option PO Temporary berupa daftar dipisah koma
    private function so_det_list($value)
    {
        return array_values(array_unique(array_filter(array_map('intval', explode(',', (string) $value)))));
    }

    // Temporary Packing: pilihan per style dari baris TEMPORARY PACKING di WIP packing line
    private function po_temporary_wip($line)
    {
        $rows = app(PackingLineController::class)->wipPackingLineTemporaryRows($line);

        $soDetList = array_values(array_unique(array_column($rows, 'so_det_id')));
        if (empty($soDetList)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($soDetList), '?'));
        $stylenoProd = [];
        foreach (DB::select("SELECT id_so_det, styleno_prod FROM master_sb_ws WHERE id_so_det IN ($placeholders)", $soDetList) as $d) {
            $stylenoProd[$d->id_so_det] = $d->styleno_prod;
        }

        $data_po = [];
        foreach ($rows as $row) {
            $prod = $stylenoProd[$row->so_det_id] ?? null;
            $key  = $row->styleno . '|' . $prod;
            if (!isset($data_po[$key])) {
                $data_po[$key] = (object) [
                    'isi'          => 'Temporary Packing',
                    'so_det_id'    => [],
                    'styleno'      => $row->styleno,
                    'styleno_prod' => $prod,
                ];
            }
            $data_po[$key]->so_det_id[] = $row->so_det_id;
        }
        ksort($data_po);

        foreach ($data_po as $d) {
            $d->so_det_id = implode(',', array_unique($d->so_det_id));
        }

        return array_values($data_po);
    }

    // Temporary Packing: pilihan line dari baris TEMPORARY PACKING di WIP untuk so_det yang dipilih
    private function line_temporary_wip($soDetIds)
    {
        $soDetList = $this->so_det_list($soDetIds);

        $data_line = [];
        foreach (app(PackingLineController::class)->wipPackingLineTemporaryRows() as $row) {
            if (in_array((int) $row->so_det_id, $soDetList, true)) {
                $data_line[$row->line] = (object) [
                    'isi'    => $row->line,
                    'tampil' => $row->line,
                ];
            }
        }
        ksort($data_line);

        return array_values($data_line);
    }

    // Temporary Packing: qty = saldo akhir baris TEMPORARY PACKING di WIP (line + so_det), dikurangi tmp
    private function garment_temporary_wip($line, $soDetIds, $user)
    {
        $soDetList = $this->so_det_list($soDetIds);

        $items = array_values(array_filter(
            app(PackingLineController::class)->wipPackingLineTemporaryRows($line),
            function ($row) use ($soDetList) {
                return in_array((int) $row->so_det_id, $soDetList, true);
            }
        ));
        if (empty($items)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($soDetList), '?'));

        $dest = [];
        foreach (DB::select("SELECT id_so_det, dest FROM master_sb_ws WHERE id_so_det IN ($placeholders)", $soDetList) as $d) {
            $dest[$d->id_so_det] = $d->dest;
        }

        $terpakai = [];
        foreach (DB::select("
            SELECT id_so_det, SUM(qty_tmp_trf_garment) AS qty
            FROM packing_trf_garment_tmp
            WHERE created_by = ? AND line = ? AND id_ppic_master_so IS NULL AND id_so_det IN ($placeholders)
            GROUP BY id_so_det
        ", array_merge([$user, $line], $soDetList)) as $d) {
            $terpakai[$d->id_so_det] = (int) $d->qty;
        }

        $data_garment = [];
        foreach ($items as $item) {
            $qty = (int) $item->saldo_akhir - ($terpakai[$item->so_det_id] ?? 0);

            $data_garment[] = (object) [
                'isi'       => 0,
                'id_so_det' => $item->so_det_id,
                'ws'        => $item->ws,
                'color'     => $item->color,
                'size'      => $item->size,
                'dest'      => $dest[$item->so_det_id] ?? null,
                'qty_sisa'  => $qty,
                'selisih'   => $qty,
            ];
        }

        usort($data_garment, function ($a, $b) {
            return [$a->ws, $a->color] <=> [$b->ws, $b->color];
        });

        return $data_garment;
    }

    // Sumbernya baris TANPA PO di WIP packing line untuk line terpilih (transfer sudah dikurangi di sana), dikurangi tmp
    private function garment_tanpa_line($user, $line)
    {
        $wip = app(PackingLineController::class);
        $items = $line == self::TANPA_LINE
            ? $wip->wipPackingLineTanpaLineData()
            : $wip->wipPackingLineByLinePo($line, self::TANPA_PO);

        $wsList = array_values(array_unique(array_filter(array_column($items, 'ws'))));
        if (empty($wsList)) {
            return [];
        }

        $itemKey = function ($ws, $color, $style, $size, $buyer) {
            return implode('|', array_map(function ($value) {
                return strtoupper(trim((string) $value));
            }, [$ws, $color, $style, $size, $buyer]));
        };

        // Report tidak punya so_det_id, ambil dari master yang punya data di ppic_master_so
        $placeholders = implode(',', array_fill(0, count($wsList), '?'));
        $data_so_det = DB::select("
            SELECT
                MIN(m.id_so_det) AS id_so_det,
                m.ws,
                m.color,
                m.styleno,
                m.size,
                m.buyer,
                MAX(p.dest) AS dest
            FROM master_sb_ws m
            INNER JOIN ppic_master_so p ON p.id_so_det = m.id_so_det
            WHERE m.ws IN ($placeholders)
            GROUP BY m.ws, m.color, m.styleno, m.size, m.buyer
        ", $wsList);

        $so_det = [];
        foreach ($data_so_det as $d) {
            $so_det[$itemKey($d->ws, $d->color, $d->styleno, $d->size, $d->buyer)] = $d;
        }

        $data_terpakai = DB::select("
            SELECT m.ws, m.color, m.styleno, m.size, m.buyer, SUM(x.qty) AS qty
            FROM (
                SELECT id_so_det, qty_tmp_trf_garment AS qty
                FROM packing_trf_garment_tmp
                WHERE created_by = ? AND line = ? AND id_ppic_master_so IS NULL
            ) x
            INNER JOIN master_sb_ws m ON x.id_so_det = m.id_so_det
            GROUP BY m.ws, m.color, m.styleno, m.size, m.buyer
        ", [$user, $line]);

        $terpakai = [];
        foreach ($data_terpakai as $d) {
            $terpakai[$itemKey($d->ws, $d->color, $d->styleno, $d->size, $d->buyer)] = (int) $d->qty;
        }

        // baris line biasa belum digabung per item (snapshot vs transfer bisa terpisah), jumlahkan per item
        $saldo = [];
        $unik  = [];
        foreach ($items as $item) {
            $key = $itemKey($item->ws, $item->color, $item->styleno, $item->size, $item->buyer);
            $saldo[$key] = ($saldo[$key] ?? 0) + (int) $item->saldo_akhir;
            $unik[$key]  = $unik[$key] ?? $item;
        }

        $data_garment = [];
        foreach ($unik as $key => $item) {
            $qty = $saldo[$key] - ($terpakai[$key] ?? 0);

            if ($qty <= 0 || !isset($so_det[$key])) {
                continue;
            }

            $data_garment[] = (object) [
                'isi'       => 0,
                'id_so_det' => $so_det[$key]->id_so_det,
                'ws'        => $item->ws,
                'color'     => $item->color,
                'size'      => $item->size,
                'dest'      => $so_det[$key]->dest,
                'qty_sisa'  => $qty,
                'selisih'   => $qty,
            ];
        }

        return $data_garment;
    }

    // Packing Central: qty mengikuti baris line + PO di WIP packing line, dikurangi tmp
    private function garment_central_wip($po, $line, $user)
    {
        $items = app(PackingLineController::class)->wipPackingLineByLinePo($line, $po);

        if (empty($items)) {
            return [];
        }

        // PO di WIP sudah dirapikan, sedangkan di ppic_master_so bisa ada spasi di depan
        $poKey = function ($value) {
            return strtoupper(trim(preg_replace('/\s+/', ' ', (string) $value)));
        };

        // utamakan id_ppic dari baris WIP; cadangan cocokkan so_det + tgl_shipment + PO
        $ppicById = [];
        $idList = array_values(array_unique(array_filter(array_map(function ($item) {
            return (int) ($item->id_ppic ?? 0);
        }, $items))));
        if (!empty($idList)) {
            $placeholders = implode(',', array_fill(0, count($idList), '?'));
            foreach (DB::select("SELECT id, dest FROM ppic_master_so WHERE id IN ($placeholders)", $idList) as $d) {
                $ppicById[$d->id] = $d;
            }
        }

        $ppic = [];
        $soDetList = array_values(array_unique(array_filter(array_column($items, 'so_det_id'))));
        if (!empty($soDetList)) {
            $placeholders = implode(',', array_fill(0, count($soDetList), '?'));
            $data_ppic = DB::select("
                SELECT MIN(id) AS id, id_so_det, tgl_shipment, po, MAX(dest) AS dest
                FROM ppic_master_so
                WHERE id_so_det IN ($placeholders)
                GROUP BY id_so_det, tgl_shipment, po
            ", $soDetList);

            foreach ($data_ppic as $d) {
                if ($poKey($d->po) === $poKey($po)) {
                    $ppic[$d->id_so_det . '|' . $d->tgl_shipment] = $d;
                }
            }
        }

        $data_terpakai = DB::select("
            SELECT id_ppic_master_so, SUM(qty_tmp_trf_garment) AS qty
            FROM packing_trf_garment_tmp
            WHERE created_by = ? AND line = ? AND id_ppic_master_so IS NOT NULL
            GROUP BY id_ppic_master_so
        ", [$user, $line]);


        $terpakai = [];
        foreach ($data_terpakai as $d) {
            $terpakai[$d->id_ppic_master_so] = ($terpakai[$d->id_ppic_master_so] ?? 0) + (int) $d->qty;
        }

        $data_garment = [];
        foreach ($items as $item) {
            $idPpic = (int) ($item->id_ppic ?? 0);
            $data   = $ppicById[$idPpic] ?? ($ppic[$item->so_det_id . '|' . $item->tgl_shipment] ?? null);
            if (!$data) {
                continue;
            }

            $qty = (int) $item->saldo_akhir - ($terpakai[$data->id] ?? 0);

            $data_garment[] = (object) [
                'isi'      => $data->id,
                'ws'       => $item->ws,
                'color'    => $item->color,
                'size'     => $item->size,
                'dest'     => $data->dest,
                'qty_sisa' => $qty,
                'selisih'  => $qty,
            ];
        }

        return $data_garment;
    }

    public function get_garment(Request $request)
    {
        $po = $request->cbo_po;
        $line = $request->cbo_line;
        $tujuan = $request->cbo_tujuan;
        $user = Auth::user()->name;

        if($po == self::TANPA_PO){
            $data_garment = $this->garment_tanpa_line($user, $line);

        }else if($tujuan == 'Temporary Packing'){
            $data_garment = $this->garment_temporary_wip($line, $request->so_det_id, $user);

        }else if($tujuan == 'Packing'){
            $data_garment = $this->garment_central_wip($po, $line, $user);

        }else{

            $data_garment = DB::select("WITH m as (
                SELECT a.po_id, a.created_by_line AS line, COUNT(*) AS qty_packing_line
                FROM signalbit_erp.output_rfts_packing_po a
                INNER JOIN laravel_nds.ppic_master_so p ON a.po_id = p.id
                WHERE po = '$po' and a.created_by_line = '$line'
                GROUP BY a.po_id
                ),
                g AS (
                    SELECT id_ppic_master_so, line, SUM(qty) AS qty_trf_gmt
                    FROM packing_trf_garment a
                    INNER JOIN ppic_master_so p on a.id_ppic_master_so = p.id
                    WHERE a.po = '$po' and line = '$line'
                    GROUP BY id_ppic_master_so, line
                ),
                t AS (
                    SELECT id_ppic_master_so, line, SUM(qty_tmp_trf_garment) AS qty_trf_gmt
                    FROM packing_trf_garment_tmp a
                    INNER JOIN ppic_master_so p on a.id_ppic_master_so = p.id
                    WHERE a.created_by = '$user' and line = '$line'
                    GROUP BY id_ppic_master_so, line
                ),
                c AS (
                    SELECT po_id as id_ppic_master_so, line, qty_packing_line AS qty_packing, 0 AS qty_trf_gmt FROM m
                    UNION ALL
                    SELECT id_ppic_master_so, line, 0, qty_trf_gmt FROM g
                    UNION ALL
                    SELECT id_ppic_master_so, line, 0, qty_trf_gmt FROM t
                )

                SELECT
                    id_ppic_master_so isi,
                    m.ws,
                    m.color,
                    m.size,
                    p.dest,
                    coalesce(SUM(qty_packing) - SUM(qty_trf_gmt),0) AS qty_sisa,
                    line,
                    SUM(qty_packing)            AS qty_packing,
                    SUM(qty_trf_gmt)            AS qty_trf_gmt,
                    SUM(qty_packing) - SUM(qty_trf_gmt) AS selisih
                FROM c
                left join ppic_master_so p on c.id_ppic_master_so = p.id
                left join master_sb_ws m on p.id_so_det = m.id_so_det
                left join master_size_new msn on m.size = msn.size
                group by id_ppic_master_so
                order by ws asc, color asc, urutan asc
            ");
        }

        $html = "<option value=''>Pilih Garment</option>";

        foreach ($data_garment as $datagarment) {
            $selisih = $datagarment->selisih ?? 0;
            $ws      = htmlspecialchars($datagarment->ws    ?? '');
            $color   = htmlspecialchars($datagarment->color ?? '');
            $size    = htmlspecialchars($datagarment->size  ?? '');
            $dest    = htmlspecialchars($datagarment->dest  ?? '');
            $id_so_det    = htmlspecialchars($datagarment->id_so_det  ?? '');
            $qtySisa = $datagarment->qty_sisa ?? 0;
            $html .= "<option value='{$datagarment->isi}'"
                   . " data-selisih='{$selisih}'"
                   . " data-ws='{$ws}'"
                   . " data-color='{$color}'"
                   . " data-size='{$size}'"
                   . " data-dest='{$dest}'"
                   . " data-id_so_det='{$id_so_det}'"
                   . " data-qty='{$qtySisa}'>"
                   . "{$ws} / {$color} / {$size}"   // tampil ringkas, detail via template
                   . "</option>";
        }

        return $html;
    }

    public function store_tmp_trf_garment(Request $request)
    {

        $user = Auth::user()->name;
        $timestamp = Carbon::now();
        $validatedRequest = $request->validate([
            "cboline"   => "required",
            "cbopo"     => "required",
            "cbogarment"=> "required",
            "txtqty"    => "required|numeric|min:1",
        ]);

        // $cek_data = DB::select("
        // select * from ppic_master_so p
        // where id = '" . $validatedRequest['cbogarment'] . "'
        // ");

        // $barcode = $cek_data[0]->barcode;
        // $id_so_det = $cek_data[0]->id_so_det;

        $cbogarment = $validatedRequest['cbogarment'] == 0
            ? 'NULL'
            : "'" . $validatedRequest['cbogarment'] . "'";

        $insert_tmp = DB::insert("
            INSERT INTO packing_trf_garment_tmp
            (
                id_ppic_master_so,
                id_so_det,
                qty_tmp_trf_garment,
                line,
                created_by,
                created_at,
                updated_at
            )
            VALUES
            (
                $cbogarment,
                '" . $request->id_so_det . "',
                '" . $validatedRequest['txtqty'] . "',
                '" . $validatedRequest['cboline'] . "',
                '$user',
                '$timestamp',
                '$timestamp'
            )
        ");

        if ($insert_tmp) {
            return array(
                'icon' => 'benar',
                'msg' => 'Data Produk Berhasil Ditambahkan',
            );
        } else {
            return array(
                'icon' => 'salah',
                'msg' => 'Tidak ada yang ditambahkan',
            );
        }
    }

    public function show_tmp_trf_garment(Request $request)
    {
        $user = Auth::user()->name;

        if ($request->ajax()) {

            if($request->cbo_tujuan == 'Temporary Packing'){
                $data_list = DB::select("
                    select
                        a.id_tmp_trf_garment,
                        line,
                        'Temporary Packing' po,
                        qty_tmp_trf_garment,
                        m.ws,
                        m.color,
                        m.size
                    from packing_trf_garment_tmp a
                    inner join master_sb_ws m on a.id_so_det = m.id_so_det
                    where a.created_by = '$user' AND id_ppic_master_so is null AND a.line != '" . self::TANPA_LINE . "'
                ");
            }else{
                $data_list = DB::select("
                    select
                        a.id_tmp_trf_garment,
                        line,
                        po,
                        qty_tmp_trf_garment,
                        m.ws,
                        m.color,
                        m.size
                    from packing_trf_garment_tmp a
                    inner join ppic_master_so b on a.id_ppic_master_so = b.id
                    inner join master_sb_ws m on b.id_so_det = m.id_so_det
                    where a.created_by = '$user'

                    union all

                    select
                        a.id_tmp_trf_garment,
                        line,
                        '" . self::TANPA_PO . "' po,
                        qty_tmp_trf_garment,
                        m.ws,
                        m.color,
                        m.size
                    from packing_trf_garment_tmp a
                    inner join master_sb_ws m on a.id_so_det = m.id_so_det
                    where a.created_by = '$user' AND id_ppic_master_so is null
                ");
            }

            return DataTables::of($data_list)->toJson();
        }
    }

    public function hapus_tmp_trf_garment(Request $request)
    {
        $id = $request->id;

        $del_tmp =  DB::delete("
        delete from packing_trf_garment_tmp where id_tmp_trf_garment = '$id'");
    }

    public function store(Request $request)
    {
        $user = Auth::user()->name;
        $timestamp = Carbon::now();
        $tgltrans = date('Y-m-d');
        $cbotuj = $request->cbotuj;
        $tahun = date('Y', strtotime($tgltrans));
        $bulan = date('m', strtotime($tgltrans));
        $tgl = date('d', strtotime($tgltrans));
        $no = date('dmy', strtotime($tgltrans));
        $kode = 'SEW/OUT/';
        $cek_nomor = DB::select("
            SELECT MAX(
                CAST(SUBSTR(no_trans, 16, 3) AS UNSIGNED)
            ) AS nomor
            FROM packing_trf_garment
            WHERE YEAR(tgl_trans) = '$tahun'
            AND MONTH(tgl_trans) = '$bulan'
            AND DAY(tgl_trans) = '$tgl'
        ");
        $nomor_tr = $cek_nomor[0]->nomor;
        $urutan = (int)($nomor_tr);
        $urutan++;
        $kodepay = sprintf("%01s", $urutan);

        $kode_trans = $kode . $no . '/' . $kodepay;

        $cek = DB::select("select * from packing_trf_garment_tmp where created_by = '$user'");

        $cekinput = $cek[0]->id_tmp_trf_garment;

        if ($cekinput == '') {
            return array(
                'icon' => 'salah',
                'msg' => 'Tidak ada yang disimpan',
            );
        } else {

            if($request->cbotuj == 'Temporary Packing'){
                $insert = DB::affectingStatement(
                    "
                    insert into packing_trf_garment
                    (no_trans,tgl_trans,id_ppic_master_so,id_so_det,qty,line,po,barcode,dest,tujuan,created_by,created_at,updated_at)
                    SELECT '$kode_trans','$tgltrans',
                    a.id_ppic_master_so,
                    a.id_so_det,
                    a.qty_tmp_trf_garment,
                    a.line,
                    'Temporary Packing' AS po,
                    COALESCE(p.barcode, l.barcode) AS barcode,
                    COALESCE(p.dest, l.dest) AS dest,
                    '$cbotuj',
                    '$user',
                    '$timestamp',
                    '$timestamp'
                    from packing_trf_garment_tmp a
                    left join (
                        select id_so_det, max(barcode) barcode, max(dest) dest
                        from ppic_master_so
                        group by id_so_det
                    ) p on a.id_so_det = p.id_so_det
                    left join (
                        select id_so_det, max(barcode) barcode, max(dest) dest
                        from ppic_master_so_log
                        group by id_so_det
                    ) l on a.id_so_det = l.id_so_det
                    where a.created_by = '$user' and a.id_ppic_master_so is null and a.line != '" . self::TANPA_LINE . "'
                    "
                );
            }else{
                $insert = DB::affectingStatement(
                    "
                    insert into packing_trf_garment
                    (no_trans,tgl_trans,id_ppic_master_so,id_so_det,qty,line,po,barcode,dest,tujuan,created_by,created_at,updated_at)
                    SELECT '$kode_trans','$tgltrans',
                    a.id_ppic_master_so,
                    p.id_so_det,
                    a.qty_tmp_trf_garment,
                    a.line,
                    p.po,
                    p.barcode,
                    p.dest,
                    '$cbotuj',
                    '$user',
                    '$timestamp',
                    '$timestamp'
                    from packing_trf_garment_tmp a
                    inner join ppic_master_so p on a.id_ppic_master_so = p.id
                    where a.created_by = '$user'

                    UNION ALL

                    SELECT '$kode_trans','$tgltrans',
                    a.id_ppic_master_so,
                    a.id_so_det,
                    a.qty_tmp_trf_garment,
                    a.line,
                    '" . self::TANPA_PO . "' AS po,
                    COALESCE(p.barcode, l.barcode) AS barcode,
                    COALESCE(p.dest, l.dest) AS dest,
                    '$cbotuj',
                    '$user',
                    '$timestamp',
                    '$timestamp'
                    from packing_trf_garment_tmp a
                    left join (
                        select id_so_det, max(barcode) barcode, max(dest) dest
                        from ppic_master_so
                        group by id_so_det
                    ) p on a.id_so_det = p.id_so_det
                    left join (
                        select id_so_det, max(barcode) barcode, max(dest) dest
                        from ppic_master_so_log
                        group by id_so_det
                    ) l on a.id_so_det = l.id_so_det
                    where a.created_by = '$user' and a.id_ppic_master_so is null
                    "
                );
            }

            if ($insert) {
                $delete =  DB::delete(
                    "DELETE FROM packing_trf_garment_tmp where created_by = '$user'"
                );
                // qty WIP berubah, hapus cache supaya form langsung pakai saldo terbaru
                app(PackingLineController::class)->wipLupakanCache();
                return array(
                    'icon' => 'benar',
                    'title' => $kode_trans,
                    'msg' => 'No Transaksi Sudah Terbuat',
                );
            }

            return array(
                'icon' => 'salah',
                'msg' => 'Data gagal disimpan, tidak ada baris yang masuk',
            );
        }
    }

    public function undo(Request $request)
    {
        $user = Auth::user()->name;

        $undo =  DB::delete(
            "DELETE FROM packing_trf_garment_tmp where created_by = '$user'"
        );

        if ($undo) {
            return array(
                'icon' => 'benar',
                'msg' => 'Data berhasil diundo',
            );
        } else {
            return array(
                'icon' => 'salah',
                'msg' => 'Tidak ada yang diundo',
            );
        }
    }

    public function reset(Request $request)
    {
        $user = Auth::user()->name;

        $undo =  DB::delete(
            "DELETE FROM packing_trf_garment_tmp where created_by = '$user'"
        );
    }

    public function create_transfer_garment_temporary(Request $request)
    {
        $user = Auth::user()->name;

        $data_style = DB::connection('mysql')->select("
            SELECT DISTINCT
                m.styleno
            FROM (" . $this->stok_temporary_subquery() . ") a
            INNER JOIN master_sb_ws m
                ON a.id_so_det = m.id_so_det
            WHERE a.stok > 0
            ORDER BY m.styleno ASC
        ");

        return view('packing.create_packing_transfer_garment_temporary', [
            'page' => 'dashboard-packing',
            "subPageGroup" => "packing-transfer-garment",
            "subPage" => "transfer-garment",
            "data_style" => $data_style,
            "user" => $user
        ]);
    }

    public function get_garment_temporary(Request $request)
    {
        $data_garment_tmp = DB::select("SELECT
p.id isi,
concat (m.ws, ' - ', m.color, ' - ', m.size, ' => ', sum(a.qty_in) - sum(a.qty_tmp) - sum(a.qty_out), ' PCS' ) tampil
from
(
select a.id_ppic_master_so,m.id_so_det, sum(a.qty) qty_in, '0' qty_tmp, '0' qty_out
from packing_trf_garment a
inner join ppic_master_so p on a.id_ppic_master_so = p.id
inner join master_sb_ws m on p.id_so_det = m.id_so_det
where tujuan = 'Temporary' and p.po = '" . $request->cbo_po . "'
group by a.id_ppic_master_so
union
select tmp.id_ppic_master_so,p.id_so_det, '0' qty_in, sum(qty_tmp_trf_garment) qty_tmp, '0' qty_out from packing_trf_garment_tmp_out_temporary tmp
inner join ppic_master_so p on tmp.id_ppic_master_so = p.id
where p.po = '" . $request->cbo_po . "'
group by tmp.id_ppic_master_so
union
select o.id_ppic_master_so,p.id_so_det, '0' qty_in, '0' qty_tmp, sum(qty) qty_out from packing_trf_garment_out_temporary o
inner join ppic_master_so p on o.id_ppic_master_so = p.id
where p.po = '" . $request->cbo_po . "'
group by o.id_ppic_master_so
) a
left join ppic_master_so p on a.id_ppic_master_so = p.id
left join master_sb_ws m on p.id_so_det = m.id_so_det
left join master_size_new msn on m.size = msn.size
group by a.id_ppic_master_so
having sum(a.qty_in) - sum(a.qty_tmp) - sum(a.qty_out) >= '1'
order by msn.urutan asc
        ");

        $html = "<option value=''>Pilih Garment</option>";

        foreach ($data_garment_tmp as $datagarmenttmp) {
            $html .= " <option value='" . $datagarmenttmp->isi . "'>" . $datagarmenttmp->tampil . "</option> ";
        }

        return $html;
    }

    public function store_tmp_trf_garment_temporary(Request $request)
    {
        $user = Auth::user()->name;
        $timestamp = Carbon::now();
        $validatedRequest = $request->validate([
            "id_so_det" => "required",
            "qty_transfer" => "required",
        ]);

        $insert_tmp = DB::insert("
            INSERT INTO packing_trf_garment_tmp_out_temporary
            (
                id_ppic_master_so,
                id_so_det,
                qty_tmp_trf_garment,
                created_by,
                created_at,
                updated_at
            )
            VALUES
            (
                NULL,
                '" . $validatedRequest['id_so_det'] . "',
                '" . $validatedRequest['qty_transfer'] . "',
                '$user',
                '$timestamp',
                '$timestamp'
            )
        ");

        if ($insert_tmp) {
            return array(
                'icon' => 'benar',
                'msg' => 'Data Produk Berhasil Ditambahkan',
            );
        } else {
            return array(
                'icon' => 'salah',
                'msg' => 'Tidak ada yang ditambahkan',
            );
        }
    }

    public function show_tmp_trf_garment_temporary(Request $request)
    {
        $user = Auth::user()->name;
        if ($request->ajax()) {

            $data_list = DB::select("
                select 
                    a.id_tmp_trf_garment,
                    'TEMPORARY PACKING' tipe,
                    m.ws,
                    m.styleno,
                    m.color,
                    m.size,
                    a.qty_tmp_trf_garment
                from packing_trf_garment_tmp_out_temporary a
                inner join master_sb_ws m on a.id_so_det = m.id_so_det
                where a.created_by = '$user'
            ");

            return DataTables::of($data_list)->toJson();
        }
    }

    public function hapus_tmp_trf_garment_temporary(Request $request)
    {
        $id = $request->id;

        $del_tmp =  DB::delete("
        delete from packing_trf_garment_tmp_out_temporary where id_tmp_trf_garment = '$id'");
    }

    public function store_trf_garment_temporary(Request $request)
    {
        $user = Auth::user()->name;
        $timestamp = Carbon::now();
        $tgltrans = date('Y-m-d');
        $tahun = date('Y', strtotime($tgltrans));
        $bulan = date('m', strtotime($tgltrans));
        $tgl = date('d', strtotime($tgltrans));
        $no = date('dmy', strtotime($tgltrans));
        $kode = 'TMP/OUT/';
        $cek_nomor = DB::select("
            SELECT MAX(CAST(SUBSTRING_INDEX(no_trans, '/', -1) AS UNSIGNED)) AS nomor
            FROM packing_trf_garment_out_temporary
            WHERE YEAR(tgl_trans) = '$tahun'
            AND MONTH(tgl_trans) = '$bulan'
            AND DAY(tgl_trans) = '$tgl'
        ");
        $nomor_tr = $cek_nomor[0]->nomor;
        $urutan = (int)($nomor_tr);
        $urutan++;
        $kodepay = sprintf("%01s", $urutan);

        $kode_trans = $kode . $no . '/' . $kodepay;

        $cek = DB::select("select * from packing_trf_garment_tmp_out_temporary where created_by = '$user'");

        $cekinput = $cek[0]->id_tmp_trf_garment;

        if ($cekinput == '') {
            return array(
                'icon' => 'salah',
                'msg' => 'Tidak ada yang disimpan',
            );
        } else {
            $insert = DB::affectingStatement(
                "
                insert into packing_trf_garment_out_temporary
                (no_trans,tgl_trans,id_ppic_master_so,id_so_det,qty,po,barcode,dest,created_by,created_at,updated_at)
                SELECT '$kode_trans','$tgltrans',
                a.id_ppic_master_so,
                a.id_so_det,
                SUM(a.qty_tmp_trf_garment),
                'TEMPORARY PACKING' AS po,
                COALESCE(p.barcode, l.barcode) AS barcode,
                COALESCE(p.dest, l.dest) AS dest,
                '$user',
                '$timestamp',
                '$timestamp'
                from packing_trf_garment_tmp_out_temporary a
                left join (
                    select id_so_det, max(barcode) barcode, max(dest) dest
                    from ppic_master_so
                    group by id_so_det
                ) p on a.id_so_det = p.id_so_det
                left join (
                    select id_so_det, max(barcode) barcode, max(dest) dest
                    from ppic_master_so_log
                    group by id_so_det
                ) l on a.id_so_det = l.id_so_det
                where a.created_by = '$user'
                group by a.id_ppic_master_so, a.id_so_det, COALESCE(p.barcode, l.barcode), COALESCE(p.dest, l.dest)
                "
            );
            if ($insert) {
                $delete =  DB::delete(
                    "DELETE FROM packing_trf_garment_tmp_out_temporary where created_by = '$user'"
                );
                return array(
                    'icon' => 'benar',
                    'title' => $kode_trans,
                    'msg' => 'No Transaksi Sudah Terbuat',
                );
            }

            return array(
                'icon' => 'salah',
                'msg' => 'Data gagal disimpan, tidak ada baris yang masuk',
            );
        }
    }

    public function undo_trf_garment_temporary(Request $request)
    {
        $user = Auth::user()->name;

        $undo =  DB::delete(
            "DELETE FROM packing_trf_garment_tmp_out_temporary where created_by = '$user'"
        );

        if ($undo) {
            return array(
                'icon' => 'benar',
                'msg' => 'Data berhasil diundo',
            );
        } else {
            return array(
                'icon' => 'salah',
                'msg' => 'Tidak ada yang diundo',
            );
        }
    }

    public function reset_trf_garment_temporary(Request $request)
    {
        $user = Auth::user()->name;

        $undo =  DB::delete(
            "DELETE FROM packing_trf_garment_tmp_out_temporary where created_by = '$user'"
        );
    }

    public function stok_temporary_transfer_garment(Request $request)
    {
        $user = Auth::user()->name;
        // $data_stok = DB::select("
        //     SELECT
        //         m.buyer,
        //         'TEMPORARY PACKING' AS po,
        //         m.ws,
        //         m.styleno,
        //         m.color,
        //         m.size,
        //         m.dest,
        //         a.stok
        //     FROM (
        //         SELECT
        //             id_so_det,
        //             SUM(qty_in) - SUM(qty_out) - SUM(qty_out_gudang) AS stok
        //         FROM (
        //             SELECT
        //                 id_so_det,
        //                 SUM(qty) AS qty_in,
        //                 0 AS qty_out,
        //                 0 AS qty_out_gudang
        //             FROM packing_trf_garment
        //             WHERE tujuan = 'TEMPORARY PACKING'
        //             GROUP BY id_so_det

        //             UNION ALL

        //             SELECT
        //                 id_so_det,
        //                 0 AS qty_in,
        //                 SUM(qty) AS qty_out,
        //                 0 AS qty_out_gudang
        //             FROM packing_trf_garment_out_temporary
        //             WHERE po = 'TEMPORARY PACKING'
        //             GROUP BY id_so_det

        //             UNION ALL

        //             SELECT
        //                 so_det_id AS id_so_det,
        //                 0 AS qty_in,
        //                 0 AS qty_out,
        //                 SUM(qty) AS qty_out_gudang
        //             FROM packing_out_gudang_stok
        //             WHERE lokasi_asal = 'TEMPORARY PACKING'
        //             GROUP BY so_det_id
        //         ) data_mut
        //         GROUP BY id_so_det
        //     ) a
        //     INNER JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
        //     LEFT JOIN master_size_new msn ON m.size = msn.size
        //     WHERE a.stok > 0
        //     ORDER BY
        //         m.buyer ASC,
        //         m.ws ASC,
        //         m.color ASC,
        //         msn.urutan ASC
        // ");
        $data_stok = $this->data_stok_temporary();

        return DataTables::of($data_stok)->toJson();
    }

    public function export_excel_stok_temporary(Request $request)
    {
        return Excel::download(new ExportStokTemporaryTrfGarment($this->data_stok_temporary()), 'Stok_Temporary.xlsx');
    }

    // Data stok temporary per buyer/ws/style/color/size/dest, dipakai datatable & export excel
    private function data_stok_temporary()
    {
        return DB::select("
            SELECT
                IF(ac.close_order = 'Y', 'Close Order', 'Open Order') AS status_order,
                m.buyer,
                'TEMPORARY PACKING' AS po,
                m.ws,
                m.styleno,
                m.color,
                m.size,
                m.dest,
                a.stok
            FROM (" . $this->stok_temporary_subquery() . ") a
            INNER JOIN master_sb_ws m
                ON a.id_so_det = m.id_so_det
            LEFT JOIN master_size_new msn
                ON m.size = msn.size
            LEFT JOIN (
                SELECT
                    kpno,
                    MAX(close_order) AS close_order
                FROM signalbit_erp.act_costing
                GROUP BY kpno
            ) ac ON ac.kpno = m.ws
            WHERE a.stok > 0
            ORDER BY
                m.buyer ASC,
                m.ws ASC,
                m.color ASC,
                msn.urutan ASC
        ");
    }

    public function get_stok_temporary_count()
    {
        // $data = DB::selectOne("
        //     SELECT COALESCE(SUM(a.stok), 0) AS total_stok
        //     FROM (
        //         SELECT
        //             id_so_det,
        //             SUM(qty_in) - SUM(qty_out) - SUM(qty_out_gudang) AS stok
        //         FROM (
        //             SELECT
        //                 id_so_det,
        //                 SUM(qty) AS qty_in,
        //                 0 AS qty_out,
        //                 0 AS qty_out_gudang
        //             FROM packing_trf_garment
        //             WHERE tujuan = 'TEMPORARY PACKING'
        //             GROUP BY id_so_det

        //             UNION ALL

        //             SELECT
        //                 id_so_det,
        //                 0 AS qty_in,
        //                 SUM(qty) AS qty_out,
        //                 0 AS qty_out_gudang
        //             FROM packing_trf_garment_out_temporary
        //             WHERE po = 'TEMPORARY PACKING'
        //             GROUP BY id_so_det

        //             UNION ALL

        //             SELECT
        //                 so_det_id AS id_so_det,
        //                 0 AS qty_in,
        //                 0 AS qty_out,
        //                 SUM(qty) AS qty_out_gudang
        //             FROM packing_out_gudang_stok
        //             WHERE lokasi_asal = 'TEMPORARY PACKING'
        //             GROUP BY so_det_id
        //         ) data_mut
        //         GROUP BY id_so_det
        //     ) a
        //     WHERE a.stok > 0
        // ");
        $data = DB::selectOne("
            SELECT COALESCE(SUM(a.stok), 0) AS total_stok
            FROM (" . $this->stok_temporary_subquery() . ") a
        ");

        return response()->json([
            'total_stok' => (int) $data->total_stok
        ]);
    }


    public function export_excel_trf_garment(Request $request)
    {
        return Excel::download(new ExportLaporanTrfGarment($request->from, $request->to, $request->sumber), 'Laporan_Trf_Garment.xlsx');
    }

    public function get_ws_trf_garment_temporary(Request $request)
    {
        $data = DB::select("
            SELECT DISTINCT
                m.ws,
                IF(ac.close_order = 'Y', 'Y', 'N') AS close_order
            FROM (" . $this->stok_temporary_subquery() . ") a
            INNER JOIN master_sb_ws m
                ON a.id_so_det = m.id_so_det
            LEFT JOIN (
                SELECT
                    kpno,
                    MAX(close_order) AS close_order
                FROM signalbit_erp.act_costing
                GROUP BY kpno
            ) ac ON ac.kpno = m.ws
            WHERE a.stok > 0
            AND m.styleno = ?
            ORDER BY m.ws ASC
        ", [$request->style]);

        return response()->json($data);
    }

    public function get_color_trf_garment_temporary(Request $request)
    {
        $data = DB::select("
            SELECT DISTINCT
                m.color
            FROM (" . $this->stok_temporary_subquery() . ") a
            INNER JOIN master_sb_ws m
                ON a.id_so_det = m.id_so_det
            WHERE a.stok > 0
            AND m.styleno = ?
            AND m.ws = ?
            ORDER BY m.color ASC
        ", [$request->style, $request->ws]);

        return response()->json($data);
    }

    public function get_size_trf_garment_temporary(Request $request)
    {
        $data = DB::select("
            SELECT
                m.size,
                a.id_so_det,
                a.stok - COALESCE(tmp_out.qty_tmp, 0) AS qty
            FROM (" . $this->stok_temporary_subquery() . ") a
            INNER JOIN master_sb_ws m
                ON a.id_so_det = m.id_so_det
            LEFT JOIN (
                SELECT id_so_det, SUM(qty_tmp_trf_garment) AS qty_tmp
                FROM packing_trf_garment_tmp_out_temporary
                GROUP BY id_so_det
            ) tmp_out
                ON tmp_out.id_so_det = a.id_so_det
            WHERE m.styleno = ?
            AND m.ws = ?
            AND m.color = ?
            HAVING qty > 0
        ", [
            $request->style,
            $request->ws,
            $request->color
        ]);

        return response()->json($data);
    }

    public function get_qty_trf_garment_temporary(Request $request)
    {
        $data = DB::selectOne("
            SELECT
                COALESCE(SUM(a.stok - COALESCE(tmp_out.qty_tmp, 0)), 0) AS qty
            FROM (" . $this->stok_temporary_subquery() . ") a
            INNER JOIN master_sb_ws m
                ON a.id_so_det = m.id_so_det
            LEFT JOIN (
                SELECT id_so_det, SUM(qty_tmp_trf_garment) AS qty_tmp
                FROM packing_trf_garment_tmp_out_temporary
                GROUP BY id_so_det
            ) tmp_out
                ON tmp_out.id_so_det = a.id_so_det
            WHERE m.styleno = ?
            AND m.ws = ?
            AND m.color = ?
            AND m.size = ?
        ", [
            $request->style,
            $request->ws,
            $request->color,
            $request->size
        ]);

        return response()->json($data);
    }

    // Stok TEMPORARY PACKING per id_so_det
    // stok = masuk - keluar temporary - keluar gudang + adjustment (wip_adjustment PACKING_TEMPORARY)
    private function stok_temporary_subquery()
    {
        return "
            WITH adj AS (
                SELECT
                    no_ws,
                    buyer,
                    style,
                    color,
                    size,
                    SUM(qty) AS qty_adj
                FROM wip_adjustment
                WHERE type_report = 'PACKING_TEMPORARY'
                AND status = 'Y'
                GROUP BY
                    no_ws,
                    buyer,
                    style,
                    color,
                    size
            ),
            m AS (
                SELECT
                    master_sb_ws.ws,
                    master_sb_ws.buyer,
                    master_sb_ws.styleno,
                    master_sb_ws.color,
                    master_sb_ws.size,
                    MIN(master_sb_ws.id_so_det) AS id_so_det
                FROM master_sb_ws
                INNER JOIN adj
                    ON adj.no_ws = master_sb_ws.ws
                    AND adj.buyer = master_sb_ws.buyer
                    AND adj.style = master_sb_ws.styleno
                    AND adj.color = master_sb_ws.color
                    AND adj.size = master_sb_ws.size
                GROUP BY
                    master_sb_ws.ws,
                    master_sb_ws.buyer,
                    master_sb_ws.styleno,
                    master_sb_ws.color,
                    master_sb_ws.size
            )
            SELECT
                id_so_det,
                SUM(qty_in) - SUM(qty_out) - SUM(qty_out_gudang) + SUM(qty_adj) AS stok
            FROM (
                SELECT
                    id_so_det,
                    SUM(qty) AS qty_in,
                    0 AS qty_out,
                    0 AS qty_out_gudang,
                    0 AS qty_adj
                FROM packing_trf_garment
                WHERE tujuan = 'TEMPORARY PACKING'
                GROUP BY id_so_det

                UNION ALL

                SELECT
                    id_so_det,
                    0 AS qty_in,
                    SUM(qty) AS qty_out,
                    0 AS qty_out_gudang,
                    0 AS qty_adj
                FROM packing_trf_garment_out_temporary
                WHERE po = 'TEMPORARY PACKING'
                GROUP BY id_so_det

                UNION ALL

                SELECT
                    so_det_id AS id_so_det,
                    0 AS qty_in,
                    0 AS qty_out,
                    SUM(qty) AS qty_out_gudang,
                    0 AS qty_adj
                FROM packing_out_gudang_stok
                WHERE lokasi_asal = 'TEMPORARY PACKING'
                GROUP BY so_det_id

                UNION ALL

                SELECT
                    m.id_so_det,
                    0 AS qty_in,
                    0 AS qty_out,
                    0 AS qty_out_gudang,
                    adj.qty_adj
                FROM adj
                INNER JOIN m
                    ON m.ws = adj.no_ws
                    AND m.buyer = adj.buyer
                    AND m.styleno = adj.style
                    AND m.color = adj.color
                    AND m.size = adj.size
            ) data_mut
            GROUP BY id_so_det
        ";
    }
}
