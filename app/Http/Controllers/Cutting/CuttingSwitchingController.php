<?php

namespace App\Http\Controllers\Cutting;

use App\Http\Controllers\Controller;
use App\Models\Cutting\FormCutInput;
use App\Models\Cutting\FormCutInputDetailOutput;
use App\Models\Cutting\FormCutInputDetailOutputLog;
use App\Models\Marker\Marker;
use App\Models\Marker\MarkerDetail;
use App\Models\Stocker\Stocker;
use App\Models\Part\Part;
use App\Models\Part\PartForm;
use App\Models\Part\PartDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use DB;

class CuttingSwitchingController extends Controller
{
    // Kolom hasil query log switching => header export (urutan sama dengan tabel di view)
    private $switchingLogColumns = [
        'tanggal_form_asal' => 'Tgl Saldo Asal', 'no_form_asal' => 'No. Form Asal', 'ws_asal' => 'WS Asal', 'buyer_asal' => 'Buyer Asal',
        'styleno_asal' => 'Style Asal', 'color_asal' => 'Color Asal', 'size_asal' => 'Size Asal',
        'panel_asal' => 'Panel Asal', 'part_asal' => 'Part Asal', 'total_out' => 'Qty Asal',
        'tanggal_form_tujuan' => 'Tgl Saldo Tujuan', 'no_form_tujuan' => 'No. Form Tujuan', 'ws_tujuan' => 'WS Tujuan', 'buyer_tujuan' => 'Buyer Tujuan',
        'styleno_tujuan' => 'Style Tujuan', 'color_tujuan' => 'Color Tujuan', 'size_tujuan' => 'Size Tujuan',
        'panel_tujuan' => 'Panel Tujuan', 'part_tujuan' => 'Part Tujuan', 'total_in' => 'Qty Tujuan',
        'is_active' => 'Status',
    ];

    // BACKUP: kolom query log switching versi lama
    private $switchingLogColumnsBackup = [
        'group_roll' => 'Group Roll', 'no_form' => 'No Form', 'tanggal_form' => 'Tgl Form', 'ws' => 'WS',
        'styleno' => 'Style', 'color' => 'Color', 'size' => 'Size', 'panel' => 'Panel', 'part' => 'Part',
        'total_out' => 'Total Out', 'total_in' => 'Total In', 'is_active' => 'Status',
        'created_by' => 'Created By', 'created_at' => 'Created At', 'updated_at' => 'Updated At',
    ];

    // BACKUP: query log switching versi lama (dipakai halaman & export backup)
    // Log switching per form/size/part: sisi asal = out, sisi tujuan = in
    private function switchingLogQueryBackup($dateFrom, $dateTo)
    {
        $start = $dateFrom . " 00:00:00";
        $end = $dateTo . " 23:59:59";

        // Log masuk periode jika waktu selesai form asal / form tujuan / update log ada di rentang tanggal.
        // Dipakai di kedua sisi UNION supaya out & in dari log yang sama selalu ikut bersamaan.
        $logFilter = "
            form_cut_input_detail_output_logs.id IN (
                SELECT l.id
                FROM form_cut_input_detail_output_logs l
                LEFT JOIN form_cut_input fa ON fa.id = l.form_cut_input_id_asal
                LEFT JOIN form_cut_input ft ON ft.id = l.form_cut_input_id_tujuan
                WHERE l.updated_at BETWEEN ? AND ?
            )
        ";
        $logFilterBindings = [$start, $end];

        $sql = "
            SELECT
                group_roll,
                no_form,
                tanggal_form,
                ws,
                styleno,
                color,
                size,
                panel,
                part,
                SUM(`out`) total_out,
                SUM(`in`) total_in,
                is_active,
                created_by,
                created_at,
                updated_at
            FROM (
                /* -------------------------------------------------------------
                1. LOGS ASAL (OUT) - Standard Form
                ------------------------------------------------------------- */
                SELECT
                    form_cut_input_detail_output_logs.group_roll_asal group_roll,
                    form_asal.no_form no_form,
                    DATE(form_asal.waktu_selesai) tanggal_form,
                    msb_asal.ws ws,
                    msb_asal.styleno styleno,
                    msb_asal.color color,
                    msb_asal.size size,
                    (CASE WHEN COALESCE(pcust.set_part_status, pd_asal.part_status) = 'complement' THEN COALESCE(p_com.panel, part_asal.panel) ELSE part_asal.panel END) panel,
                    mp_asal.nama_part part,
                    form_cut_input_detail_output_logs.qty_transfer `out`,
                    0 `in`,
                    form_cut_input_detail_output_logs.`is_active`,
                    form_cut_input_detail_output_logs.created_by,
                    form_cut_input_detail_output_logs.created_at,
                    form_cut_input_detail_output_logs.updated_at
                FROM
                    form_cut_input_detail_output_logs
                    LEFT JOIN form_cut_input form_asal ON form_asal.id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                    LEFT JOIN marker_input marker_asal ON marker_asal.id = form_asal.marker_id
                    LEFT JOIN marker_input_detail marker_detail_asal ON marker_detail_asal.marker_id = marker_asal.id AND marker_detail_asal.size = form_cut_input_detail_output_logs.size_asal
                    LEFT JOIN master_sb_ws msb_asal ON msb_asal.id_so_det = (CASE WHEN form_cut_input_detail_output_logs.so_det_id_asal IS NOT NULL THEN form_cut_input_detail_output_logs.so_det_id_asal ELSE marker_detail_asal.so_det_id END)
                    LEFT JOIN part part_asal ON part_asal.act_costing_id = marker_asal.act_costing_id AND part_asal.panel = marker_asal.panel
                    LEFT JOIN part_detail pd_asal ON pd_asal.part_id = part_asal.id AND (pd_asal.status IS NULL OR pd_asal.status = 'active')
                    LEFT JOIN part_detail pd_com ON pd_com.id = pd_asal.from_part_detail AND pd_asal.part_status = 'complement'
                    LEFT JOIN master_part mp_asal ON mp_asal.id = pd_asal.master_part_id
                    LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                    LEFT JOIN master_part mp_com ON mp_com.id = pd_com.master_part_id
                    LEFT JOIN part_custom pcust ON pcust.part_detail_id = pd_asal.id AND pcust.color = msb_asal.color
                WHERE
                    (pd_asal.part_status != 'complement' OR pd_asal.part_status IS NULL)
                    AND ".$logFilter."

                UNION ALL

                /* -------------------------------------------------------------
                2. LOGS TUJUAN (IN) - Standard Form
                ------------------------------------------------------------- */
                SELECT
                    form_cut_input_detail_output_logs.group_roll_asal group_roll,
                    form_tujuan.no_form no_form,
                    DATE(form_tujuan.waktu_selesai) tanggal_form,
                    msb_tujuan.ws ws,
                    msb_tujuan.styleno styleno,
                    msb_tujuan.color color,
                    msb_tujuan.size size,
                    (CASE WHEN COALESCE(pcust.set_part_status, pd_tujuan.part_status) = 'complement' THEN COALESCE(p_com.panel, part_tujuan.panel) ELSE part_tujuan.panel END) panel,
                    mp_tujuan.nama_part part,
                    0 `out`,
                    form_cut_input_detail_output_logs.qty_transfer `in`,
                    form_cut_input_detail_output_logs.`is_active`,
                    form_cut_input_detail_output_logs.created_by,
                    form_cut_input_detail_output_logs.created_at,
                    form_cut_input_detail_output_logs.updated_at
                FROM
                    form_cut_input_detail_output_logs
                    LEFT JOIN form_cut_input form_tujuan ON form_tujuan.id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                    LEFT JOIN marker_input marker_tujuan ON marker_tujuan.id = form_tujuan.marker_id
                    LEFT JOIN marker_input_detail marker_detail_tujuan ON marker_detail_tujuan.marker_id = marker_tujuan.id AND marker_detail_tujuan.size = form_cut_input_detail_output_logs.size_tujuan
                    LEFT JOIN master_sb_ws msb_tujuan ON msb_tujuan.id_so_det = (CASE WHEN form_cut_input_detail_output_logs.so_det_id_tujuan IS NOT NULL THEN form_cut_input_detail_output_logs.so_det_id_tujuan ELSE marker_detail_tujuan.so_det_id END)
                    LEFT JOIN part part_tujuan ON part_tujuan.act_costing_id = marker_tujuan.act_costing_id AND part_tujuan.panel = marker_tujuan.panel
                    LEFT JOIN part_detail pd_tujuan ON pd_tujuan.part_id = part_tujuan.id AND (pd_tujuan.status IS NULL OR pd_tujuan.status = 'active')
                    LEFT JOIN part_detail pd_com ON pd_com.id = pd_tujuan.from_part_detail AND pd_tujuan.part_status = 'complement'
                    LEFT JOIN master_part mp_tujuan ON mp_tujuan.id = pd_tujuan.master_part_id
                    LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                    LEFT JOIN master_part mp_com ON mp_com.id = pd_com.master_part_id
                    LEFT JOIN part_custom pcust ON pcust.part_detail_id = pd_tujuan.id AND pcust.color = msb_tujuan.color
                WHERE
                    (pd_tujuan.part_status != 'complement' OR pd_tujuan.part_status IS NULL)
                    AND ".$logFilter."

                UNION ALL

                /* -------------------------------------------------------------
                3. LOGS ASAL (OUT) - Additional Stocker (stocker_ws_additional)
                ------------------------------------------------------------- */
                SELECT
                    form_cut_input_detail_output_logs.group_roll_asal group_roll,
                    form_asal.no_form no_form,
                    DATE(form_asal.waktu_selesai) tanggal_form,
                    stocker_ws_additional_asal.act_costing_ws ws,
                    stocker_ws_additional_asal.style styleno,
                    stocker_ws_additional_asal.color color,
                    stocker_ws_additional_detail_asal.size size,
                    (CASE WHEN COALESCE(pcust.set_part_status, pd_asal.part_status) = 'complement' THEN COALESCE(p_com.panel, part_asal.panel) ELSE part_asal.panel END) panel,
                    mp_asal.nama_part part,
                    form_cut_input_detail_output_logs.qty_transfer `out`,
                    0 `in`,
                    form_cut_input_detail_output_logs.`is_active`,
                    form_cut_input_detail_output_logs.created_by,
                    form_cut_input_detail_output_logs.created_at,
                    form_cut_input_detail_output_logs.updated_at
                FROM
                    form_cut_input_detail_output_logs
                    INNER JOIN stocker_ws_additional stocker_ws_additional_asal ON stocker_ws_additional_asal.form_cut_id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                    INNER JOIN stocker_ws_additional_detail stocker_ws_additional_detail_asal ON stocker_ws_additional_detail_asal.stocker_additional_id = stocker_ws_additional_asal.id
                        AND stocker_ws_additional_detail_asal.so_det_id = form_cut_input_detail_output_logs.so_det_id_asal
                    LEFT JOIN form_cut_input form_asal ON form_asal.id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                    LEFT JOIN master_sb_ws msb_asal ON msb_asal.id_so_det = stocker_ws_additional_detail_asal.so_det_id
                    LEFT JOIN part part_asal ON part_asal.act_costing_ws = stocker_ws_additional_asal.act_costing_ws AND part_asal.panel = stocker_ws_additional_asal.panel
                    LEFT JOIN part_detail pd_asal ON pd_asal.part_id = part_asal.id AND (pd_asal.status IS NULL OR pd_asal.status = 'active')
                    LEFT JOIN part_detail pd_com ON pd_com.id = pd_asal.from_part_detail AND pd_asal.part_status = 'complement'
                    LEFT JOIN master_part mp_asal ON mp_asal.id = pd_asal.master_part_id
                    LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                    LEFT JOIN master_part mp_com ON mp_com.id = pd_com.master_part_id
                    LEFT JOIN part_custom pcust ON pcust.part_detail_id = pd_asal.id AND pcust.color = stocker_ws_additional_asal.color
                WHERE
                    (pd_asal.part_status != 'complement' OR pd_asal.part_status IS NULL)
                    AND ".$logFilter."

                UNION ALL

                /* -------------------------------------------------------------
                4. LOGS TUJUAN (IN) - Additional Stocker (stocker_ws_additional)
                ------------------------------------------------------------- */
                SELECT
                    form_cut_input_detail_output_logs.group_roll_asal group_roll,
                    form_tujuan.no_form no_form,
                    DATE(form_tujuan.waktu_selesai) tanggal_form,
                    stocker_ws_additional_tujuan.act_costing_ws ws,
                    stocker_ws_additional_tujuan.style styleno,
                    stocker_ws_additional_tujuan.color color,
                    stocker_ws_additional_detail_tujuan.size size,
                    (CASE WHEN COALESCE(pcust.set_part_status, pd_tujuan.part_status) = 'complement' THEN COALESCE(p_com.panel, part_tujuan.panel) ELSE part_tujuan.panel END) panel,
                    mp_tujuan.nama_part part,
                    0 `out`,
                    form_cut_input_detail_output_logs.qty_transfer `in`,
                    form_cut_input_detail_output_logs.`is_active`,
                    form_cut_input_detail_output_logs.created_by,
                    form_cut_input_detail_output_logs.created_at,
                    form_cut_input_detail_output_logs.updated_at
                FROM
                    form_cut_input_detail_output_logs
                    INNER JOIN stocker_ws_additional stocker_ws_additional_tujuan ON stocker_ws_additional_tujuan.form_cut_id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                    INNER JOIN stocker_ws_additional_detail stocker_ws_additional_detail_tujuan ON stocker_ws_additional_detail_tujuan.stocker_additional_id = stocker_ws_additional_tujuan.id
                        AND stocker_ws_additional_detail_tujuan.so_det_id = form_cut_input_detail_output_logs.so_det_id_tujuan
                    LEFT JOIN form_cut_input form_tujuan ON form_tujuan.id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                    LEFT JOIN master_sb_ws msb_tujuan ON msb_tujuan.id_so_det = stocker_ws_additional_detail_tujuan.so_det_id
                    LEFT JOIN part part_tujuan ON part_tujuan.act_costing_ws = stocker_ws_additional_tujuan.act_costing_ws AND part_tujuan.panel = stocker_ws_additional_tujuan.panel
                    LEFT JOIN part_detail pd_tujuan ON pd_tujuan.part_id = part_tujuan.id AND (pd_tujuan.status IS NULL OR pd_tujuan.status = 'active')
                    LEFT JOIN part_detail pd_com ON pd_com.id = pd_tujuan.from_part_detail AND pd_tujuan.part_status = 'complement'
                    LEFT JOIN master_part mp_tujuan ON mp_tujuan.id = pd_tujuan.master_part_id
                    LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                    LEFT JOIN master_part mp_com ON mp_com.id = pd_com.master_part_id
                    LEFT JOIN part_custom pcust ON pcust.part_detail_id = pd_tujuan.id AND pcust.color = stocker_ws_additional_tujuan.color
                WHERE
                    (pd_tujuan.part_status != 'complement' OR pd_tujuan.part_status IS NULL)
                    AND ".$logFilter."
            ) form_cut_input_detail_output_logs
            GROUP BY
                group_roll,
                no_form,
                tanggal_form,
                ws,
                styleno,
                color,
                size,
                panel,
                part,
                is_active,
                created_by,
                created_at,
                updated_at
        ";

        return DB::query()
            ->fromRaw("($sql) as switching_log", array_merge($logFilterBindings, $logFilterBindings, $logFilterBindings, $logFilterBindings))
            ->orderBy('created_at')
            ->orderBy('no_form')
            ->orderBy('size')
            ->orderBy('part');
    }

    // Cutoff query log switching (sementara nonaktif, pakai kondisional part log saja) :
    // - log sebelum cutoff  : query lama, part asal/tujuan = semua part dari part form
    // - log mulai cutoff    : query baru, part dari part_detail_id_asal / part_detail_id_tujuan di log
    //                         (kalau masih kosong tetap fallback ke semua part dari part form)
    // Isi dengan tanggal (mis. "2026-11-01 00:00:00") untuk mengaktifkan cutoff lagi.
    private $switchingLogCutoff = null;

    private function switchingLogMergeQuery($dateFrom, $dateTo)
    {
        $start = $dateFrom . " 00:00:00";
        $end = $dateTo . " 23:59:59";

        // Tanpa cutoff : semua log pakai query baru (kondisional ketika part log null)
        if (!$this->switchingLogCutoff) {
            $sql = $this->switchingLogMergeSql(null, true);

            // 4 filter log (asal, tujuan, additional asal, additional tujuan)
            $bindings = [$start, $end, $start, $end, $start, $end, $start, $end];

            return DB::query()
                ->fromRaw("(".$sql.") as switching_log", $bindings)
                ->orderBy('created_at')
                ->orderBy('id');
        }

        $oldSql = $this->switchingLogMergeSql("<", false);
        $newSql = $this->switchingLogMergeSql(">=", true);

        // Tiap query punya 4 filter log (asal, tujuan, additional asal, additional tujuan)
        $logFilterBindings = [$start, $end, $this->switchingLogCutoff];
        $bindings = array_merge(
            $logFilterBindings, $logFilterBindings, $logFilterBindings, $logFilterBindings,
            $logFilterBindings, $logFilterBindings, $logFilterBindings, $logFilterBindings
        );

        return DB::query()
            ->fromRaw("(".$oldSql." UNION ALL ".$newSql.") as switching_log", $bindings)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    private function switchingLogMergeSql($cutoffOperator, $usePartLog)
    {
        // Log masuk periode jika waktu selesai form asal / form tujuan / update log ada di rentang tanggal.
        // Dipakai di kedua sisi UNION supaya out & in dari log yang sama selalu ikut bersamaan.
        $logFilter = "
            form_cut_input_detail_output_logs.id IN (
                SELECT l.id
                FROM form_cut_input_detail_output_logs l
                LEFT JOIN form_cut_input fa ON fa.id = l.form_cut_input_id_asal
                LEFT JOIN form_cut_input ft ON ft.id = l.form_cut_input_id_tujuan
                WHERE l.created_at BETWEEN ? AND ?".($cutoffOperator ? " AND l.created_at ".$cutoffOperator." ?" : "")."
            )
        ";

        // Query baru : part sesuai part yang tercatat di log
        $partAsalFilter = $usePartLog ? " AND (form_cut_input_detail_output_logs.part_detail_id_asal IS NULL OR pd_asal.id = form_cut_input_detail_output_logs.part_detail_id_asal)" : "";
        $partTujuanFilter = $usePartLog ? " AND (form_cut_input_detail_output_logs.part_detail_id_tujuan IS NULL OR pd_tujuan.id = form_cut_input_detail_output_logs.part_detail_id_tujuan)" : "";

        // Part complement tetap tampil kalau memang part itu yang tercatat di log
        $complementAsal = $usePartLog ? " OR form_cut_input_detail_output_logs.part_detail_id_asal IS NOT NULL" : "";
        $complementTujuan = $usePartLog ? " OR form_cut_input_detail_output_logs.part_detail_id_tujuan IS NOT NULL" : "";

        $sql = "
            SELECT
                id,
                MAX(group_roll_asal) group_roll_asal,
                MAX(no_form_asal) no_form_asal,
                MAX(DATE(created_at)) tanggal_form_asal,
                MAX(ws_asal) ws_asal,
                MAX(buyer_asal) buyer_asal,
                MAX(styleno_asal) styleno_asal,
                MAX(color_asal) color_asal,
                MAX(size_asal) size_asal,
                GROUP_CONCAT(DISTINCT panel_asal SEPARATOR ', ') panel_asal,
                GROUP_CONCAT(DISTINCT part_asal SEPARATOR ', ') part_asal,
                MAX(group_roll_tujuan) group_roll_tujuan,
                MAX(no_form_tujuan) no_form_tujuan,
                MAX(DATE(created_at)) tanggal_form_tujuan,
                MAX(ws_tujuan) ws_tujuan,
                MAX(buyer_tujuan) buyer_tujuan,
                MAX(styleno_tujuan) styleno_tujuan,
                MAX(color_tujuan) color_tujuan,
                MAX(size_tujuan) size_tujuan,
                GROUP_CONCAT(DISTINCT panel_tujuan SEPARATOR ', ') panel_tujuan,
                GROUP_CONCAT(DISTINCT part_tujuan SEPARATOR ', ') part_tujuan,
                -- Satu log bisa muncul di beberapa baris (per part), jadi pakai MAX bukan SUM
                MAX(`out`) total_out,
                MAX(`in`) total_in,
                MAX(is_active) is_active,
                MAX(created_at) created_at
            FROM (
                /* -------------------------------------------------------------
                1. LOGS ASAL (OUT) - Standard Form
                ------------------------------------------------------------- */
                SELECT
                        form_cut_input_detail_output_logs.id,
                        (form_cut_input_detail_output_logs.part_detail_id_asal IS NOT NULL AND form_cut_input_detail_output_logs.part_detail_id_tujuan IS NOT NULL) part_log,
                        form_cut_input_detail_output_logs.group_roll_asal group_roll_asal,
                        form_asal.no_form no_form_asal,
                        DATE(form_asal.waktu_selesai) tanggal_form_asal,
                        msb_asal.ws ws_asal,
                        msb_asal.buyer buyer_asal,
                        msb_asal.styleno styleno_asal,
                        msb_asal.color color_asal,
                        msb_asal.size size_asal,
                        (CASE WHEN COALESCE(pcust.set_part_status, pd_asal.part_status) = 'complement' THEN COALESCE(p_com.panel, part_asal.panel) ELSE part_asal.panel END) panel_asal,
                        mp_asal.nama_part part_asal,
                        null as group_roll_tujuan,
                        null as no_form_tujuan,
                        null as tanggal_form_tujuan,
                        null as ws_tujuan,
                        null as buyer_tujuan,
                        null as styleno_tujuan,
                        null as color_tujuan,
                        null as size_tujuan,
                        null as panel_tujuan,
                        null as part_tujuan,
                        form_cut_input_detail_output_logs.qty_transfer `out`,
                        0 `in`,
                        form_cut_input_detail_output_logs.`is_active`,
                        form_cut_input_detail_output_logs.created_by,
                        form_cut_input_detail_output_logs.created_at,
                        form_cut_input_detail_output_logs.updated_at
                FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_asal ON form_asal.id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        LEFT JOIN marker_input marker_asal ON marker_asal.id = form_asal.marker_id
                        LEFT JOIN marker_input_detail marker_detail_asal ON marker_detail_asal.marker_id = marker_asal.id AND marker_detail_asal.size = form_cut_input_detail_output_logs.size_asal
                        LEFT JOIN master_sb_ws msb_asal ON msb_asal.id_so_det = (CASE WHEN form_cut_input_detail_output_logs.so_det_id_asal IS NOT NULL THEN form_cut_input_detail_output_logs.so_det_id_asal ELSE marker_detail_asal.so_det_id END)
                        LEFT JOIN part part_asal ON part_asal.act_costing_id = marker_asal.act_costing_id AND part_asal.panel = marker_asal.panel
                        LEFT JOIN part_detail pd_asal ON pd_asal.part_id = part_asal.id AND (pd_asal.status IS NULL OR pd_asal.status = 'active')".$partAsalFilter."
                        LEFT JOIN part_detail pd_com ON pd_com.id = pd_asal.from_part_detail AND pd_asal.part_status = 'complement'
                        LEFT JOIN master_part mp_asal ON mp_asal.id = pd_asal.master_part_id
                        LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                        LEFT JOIN master_part mp_com ON mp_com.id = pd_com.master_part_id
                        LEFT JOIN part_custom pcust ON pcust.part_id = part_asal.id AND pcust.part_detail_id = pd_asal.id AND pcust.color = msb_asal.color AND (CASE WHEN pcust.tanggal_berlaku IS NOT NULL THEN pcust.tanggal_berlaku <= COALESCE(DATE(form_asal.waktu_selesai), DATE(form_asal.waktu_mulai), DATE(form_asal.tgl_input)) ELSE 1=1 END)
                WHERE
                        (COALESCE(pcust.set_part_status, pd_asal.part_status) != 'complement' OR COALESCE(pcust.set_part_status, pd_asal.part_status) IS NULL)
                        AND ".$logFilter."

                UNION ALL

                /* -------------------------------------------------------------
                2. LOGS TUJUAN (IN) - Standard Form
                ------------------------------------------------------------- */
                SELECT
                        form_cut_input_detail_output_logs.id,
                        (form_cut_input_detail_output_logs.part_detail_id_asal IS NOT NULL AND form_cut_input_detail_output_logs.part_detail_id_tujuan IS NOT NULL) part_log,
                        null as group_roll_asal,
                        null as no_form_asal,
                        null as tanggal_form_asal,
                        null as ws_asal,
                        null as buyer_asal,
                        null as styleno_asal,
                        null as color_asal,
                        null as size_asal,
                        null as panel_asal,
                        null as part_asal,
                        form_cut_input_detail_output_logs.group_roll_asal group_roll,
                        form_tujuan.no_form no_form,
                        DATE(form_tujuan.waktu_selesai) tanggal_form,
                        msb_tujuan.ws ws,
                        msb_tujuan.buyer buyer,
                        msb_tujuan.styleno styleno,
                        msb_tujuan.color color,
                        msb_tujuan.size size,
                        (CASE WHEN COALESCE(pcust.set_part_status, pd_tujuan.part_status) = 'complement' THEN COALESCE(p_com.panel, part_tujuan.panel) ELSE part_tujuan.panel END) panel,
                        mp_tujuan.nama_part part,
                        0 `out`,
                        form_cut_input_detail_output_logs.qty_transfer `in`,
                        form_cut_input_detail_output_logs.`is_active`,
                        form_cut_input_detail_output_logs.created_by,
                        form_cut_input_detail_output_logs.created_at,
                        form_cut_input_detail_output_logs.updated_at
                FROM
                        form_cut_input_detail_output_logs
                        LEFT JOIN form_cut_input form_tujuan ON form_tujuan.id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        LEFT JOIN marker_input marker_tujuan ON marker_tujuan.id = form_tujuan.marker_id
                        LEFT JOIN marker_input_detail marker_detail_tujuan ON marker_detail_tujuan.marker_id = marker_tujuan.id AND marker_detail_tujuan.size = form_cut_input_detail_output_logs.size_tujuan
                        LEFT JOIN master_sb_ws msb_tujuan ON msb_tujuan.id_so_det = (CASE WHEN form_cut_input_detail_output_logs.so_det_id_tujuan IS NOT NULL THEN form_cut_input_detail_output_logs.so_det_id_tujuan ELSE marker_detail_tujuan.so_det_id END)
                        LEFT JOIN part part_tujuan ON part_tujuan.act_costing_id = marker_tujuan.act_costing_id AND part_tujuan.panel = marker_tujuan.panel
                        LEFT JOIN part_detail pd_tujuan ON pd_tujuan.part_id = part_tujuan.id AND (pd_tujuan.status IS NULL OR pd_tujuan.status = 'active')".$partTujuanFilter."
                        LEFT JOIN part_detail pd_com ON pd_com.id = pd_tujuan.from_part_detail AND pd_tujuan.part_status = 'complement'
                        LEFT JOIN master_part mp_tujuan ON mp_tujuan.id = pd_tujuan.master_part_id
                        LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                        LEFT JOIN master_part mp_com ON mp_com.id = pd_com.master_part_id
                        LEFT JOIN part_custom pcust ON pcust.part_id = part_tujuan.id AND pcust.part_detail_id = pd_tujuan.id AND pcust.color = msb_tujuan.color AND (CASE WHEN pcust.tanggal_berlaku IS NOT NULL THEN pcust.tanggal_berlaku <= COALESCE(DATE(form_tujuan.waktu_selesai), DATE(form_tujuan.waktu_mulai), DATE(form_tujuan.tgl_input)) ELSE 1=1 END)
                WHERE
                        (COALESCE(pcust.set_part_status, pd_tujuan.part_status) != 'complement' OR COALESCE(pcust.set_part_status, pd_tujuan.part_status) IS NULL)
                        AND ".$logFilter."

                UNION ALL

                /* -------------------------------------------------------------
                3. LOGS ASAL (OUT) - Additional Stocker (stocker_ws_additional)
                ------------------------------------------------------------- */
                SELECT
                        form_cut_input_detail_output_logs.id,
                        (form_cut_input_detail_output_logs.part_detail_id_asal IS NOT NULL AND form_cut_input_detail_output_logs.part_detail_id_tujuan IS NOT NULL) part_log,
                        form_cut_input_detail_output_logs.group_roll_asal group_roll,
                        form_asal.no_form no_form,
                        DATE(form_asal.waktu_selesai) tanggal_form,
                        stocker_ws_additional_asal.act_costing_ws ws,
                        stocker_ws_additional_asal.buyer buyer,
                        stocker_ws_additional_asal.style styleno,
                        stocker_ws_additional_asal.color color,
                        stocker_ws_additional_detail_asal.size size,
                        (CASE WHEN COALESCE(pcust.set_part_status, pd_asal.part_status) = 'complement' THEN COALESCE(p_com.panel, part_asal.panel) ELSE part_asal.panel END) panel,
                        mp_asal.nama_part part,
                        null as group_roll_tujuan,
                        null as no_form_tujuan,
                        null as tanggal_form_tujuan,
                        null as ws_tujuan,
                        null as buyer_tujuan,
                        null as styleno_tujuan,
                        null as color_tujuan,
                        null as size_tujuan,
                        null as panel_tujuan,
                        null as part_tujuan,
                        form_cut_input_detail_output_logs.qty_transfer `out`,
                        0 `in`,
                        form_cut_input_detail_output_logs.`is_active`,
                        form_cut_input_detail_output_logs.created_by,
                        form_cut_input_detail_output_logs.created_at,
                        form_cut_input_detail_output_logs.updated_at
                FROM
                        form_cut_input_detail_output_logs
                        INNER JOIN stocker_ws_additional stocker_ws_additional_asal ON stocker_ws_additional_asal.form_cut_id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        INNER JOIN stocker_ws_additional_detail stocker_ws_additional_detail_asal ON stocker_ws_additional_detail_asal.stocker_additional_id = stocker_ws_additional_asal.id
                                AND stocker_ws_additional_detail_asal.so_det_id = form_cut_input_detail_output_logs.so_det_id_asal
                        LEFT JOIN form_cut_input form_asal ON form_asal.id = form_cut_input_detail_output_logs.form_cut_input_id_asal
                        LEFT JOIN master_sb_ws msb_asal ON msb_asal.id_so_det = stocker_ws_additional_detail_asal.so_det_id
                        LEFT JOIN part part_asal ON part_asal.act_costing_ws = stocker_ws_additional_asal.act_costing_ws AND part_asal.panel = stocker_ws_additional_asal.panel
                        LEFT JOIN part_detail pd_asal ON pd_asal.part_id = part_asal.id AND (pd_asal.status IS NULL OR pd_asal.status = 'active')".$partAsalFilter."
                        LEFT JOIN part_detail pd_com ON pd_com.id = pd_asal.from_part_detail AND pd_asal.part_status = 'complement'
                        LEFT JOIN master_part mp_asal ON mp_asal.id = pd_asal.master_part_id
                        LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                        LEFT JOIN master_part mp_com ON mp_com.id = pd_com.master_part_id
                        LEFT JOIN part_custom pcust ON pcust.part_id = part_asal.id AND pcust.part_detail_id = pd_asal.id AND pcust.color = stocker_ws_additional_asal.color AND (CASE WHEN pcust.tanggal_berlaku IS NOT NULL THEN pcust.tanggal_berlaku <= COALESCE(DATE(form_asal.waktu_selesai), DATE(form_asal.waktu_mulai), DATE(form_asal.tgl_input)) ELSE 1=1 END)
                WHERE
                        (COALESCE(pcust.set_part_status, pd_asal.part_status) != 'complement' OR COALESCE(pcust.set_part_status, pd_asal.part_status) IS NULL)
                        AND ".$logFilter."

                UNION ALL

                /* -------------------------------------------------------------
                4. LOGS TUJUAN (IN) - Additional Stocker (stocker_ws_additional)
                ------------------------------------------------------------- */
                SELECT
                        form_cut_input_detail_output_logs.id,
                        (form_cut_input_detail_output_logs.part_detail_id_asal IS NOT NULL AND form_cut_input_detail_output_logs.part_detail_id_tujuan IS NOT NULL) part_log,
                        null as group_roll_asal,
                        null as no_form_asal,
                        null as tanggal_form_asal,
                        null as ws_asal,
                        null as buyer_asal,
                        null as styleno_asal,
                        null as color_asal,
                        null as size_asal,
                        null as panel_asal,
                        null as part_asal,
                        form_cut_input_detail_output_logs.group_roll_asal group_roll,
                        form_tujuan.no_form no_form,
                        DATE(form_tujuan.waktu_selesai) tanggal_form,
                        stocker_ws_additional_tujuan.act_costing_ws ws,
                        stocker_ws_additional_tujuan.buyer buyer,
                        stocker_ws_additional_tujuan.style styleno,
                        stocker_ws_additional_tujuan.color color,
                        stocker_ws_additional_detail_tujuan.size size,
                        (CASE WHEN COALESCE(pcust.set_part_status, pd_tujuan.part_status) = 'complement' THEN COALESCE(p_com.panel, part_tujuan.panel) ELSE part_tujuan.panel END) panel,
                        mp_tujuan.nama_part part,
                        0 `out`,
                        form_cut_input_detail_output_logs.qty_transfer `in`,
                        form_cut_input_detail_output_logs.`is_active`,
                        form_cut_input_detail_output_logs.created_by,
                        form_cut_input_detail_output_logs.created_at,
                        form_cut_input_detail_output_logs.updated_at
                FROM
                        form_cut_input_detail_output_logs
                        INNER JOIN stocker_ws_additional stocker_ws_additional_tujuan ON stocker_ws_additional_tujuan.form_cut_id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        INNER JOIN stocker_ws_additional_detail stocker_ws_additional_detail_tujuan ON stocker_ws_additional_detail_tujuan.stocker_additional_id = stocker_ws_additional_tujuan.id
                                AND stocker_ws_additional_detail_tujuan.so_det_id = form_cut_input_detail_output_logs.so_det_id_tujuan
                        LEFT JOIN form_cut_input form_tujuan ON form_tujuan.id = form_cut_input_detail_output_logs.form_cut_input_id_tujuan
                        LEFT JOIN master_sb_ws msb_tujuan ON msb_tujuan.id_so_det = stocker_ws_additional_detail_tujuan.so_det_id
                        LEFT JOIN part part_tujuan ON part_tujuan.act_costing_ws = stocker_ws_additional_tujuan.act_costing_ws AND part_tujuan.panel = stocker_ws_additional_tujuan.panel
                        LEFT JOIN part_detail pd_tujuan ON pd_tujuan.part_id = part_tujuan.id AND (pd_tujuan.status IS NULL OR pd_tujuan.status = 'active')".$partTujuanFilter."
                        LEFT JOIN part_detail pd_com ON pd_com.id = pd_tujuan.from_part_detail AND pd_tujuan.part_status = 'complement'
                        LEFT JOIN master_part mp_tujuan ON mp_tujuan.id = pd_tujuan.master_part_id
                        LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                        LEFT JOIN master_part mp_com ON mp_com.id = pd_com.master_part_id
                        LEFT JOIN part_custom pcust ON pcust.part_id = part_tujuan.id AND pcust.part_detail_id = pd_tujuan.id AND pcust.color = stocker_ws_additional_tujuan.color AND (CASE WHEN pcust.tanggal_berlaku IS NOT NULL THEN pcust.tanggal_berlaku <= COALESCE(DATE(form_tujuan.waktu_selesai), DATE(form_tujuan.waktu_mulai), DATE(form_tujuan.tgl_input)) ELSE 1=1 END)
                WHERE
                        (COALESCE(pcust.set_part_status, pd_tujuan.part_status) != 'complement' OR COALESCE(pcust.set_part_status, pd_tujuan.part_status) IS NULL)
                        AND ".$logFilter."
        ) form_cut_input_detail_output_logs
        GROUP BY
            form_cut_input_detail_output_logs.id,
            -- Baris asal hanya berisi kolom *_asal, baris tujuan hanya *_tujuan.
            -- COALESCE jadi kunci bersama supaya asal & tujuan dengan panel/part yang sama jadi 1 baris.
            ".($usePartLog
                // Query baru : log dengan part tercatat jadi 1 baris (asal & tujuan bisa beda part)
                ? "IF(part_log, '', COALESCE(panel_asal, panel_tujuan)), IF(part_log, '', COALESCE(part_asal, part_tujuan))"
                : "COALESCE(panel_asal, panel_tujuan), COALESCE(part_asal, part_tujuan)")."
        ";

        return $sql;
    }

    // Datatable log switching dari query yang diberikan
    private function switchingLogDataTable($query, $columns) {
        $dataTable = DataTables::query($query);

        // Search global & per kolom langsung ke kolom hasil query (binding, tanpa prefix tabel)
        foreach (array_keys($columns) as $column) {
            $dataTable->filterColumn($column, function ($query, $keyword) use ($column) {
                $query->whereRaw("CAST(`$column` AS CHAR) LIKE ?", ['%' . $keyword . '%']);
            });
        }

        return $dataTable->toJson();
    }

    public function index(Request $request) {
        if ($request->ajax()) {
            $dateFrom = $request->dateFrom ?? date("Y-m-d");
            $dateTo = $request->dateTo ?? date("Y-m-d");

            return $this->switchingLogDataTable($this->switchingLogMergeQuery($dateFrom, $dateTo), $this->switchingLogColumns);
        }

        return view('cutting.switching.index', ["page" => "dashboard-cutting"]);
    }

    // BACKUP: halaman log switching versi lama
    public function indexBackup(Request $request) {
        if ($request->ajax()) {
            $dateFrom = $request->dateFrom ?? date("Y-m-d");
            $dateTo = $request->dateTo ?? date("Y-m-d");

            return $this->switchingLogDataTable($this->switchingLogQueryBackup($dateFrom, $dateTo), $this->switchingLogColumnsBackup);
        }

        return view('cutting.switching.index-backup', ["page" => "dashboard-cutting"]);
    }

    public function create(Request $request) {
        if ($request->ajax()) {
            $additionalQuery = "";

            $dateFrom = $request->dateFrom ?? date("Y-m-d");
            $dateTo = $request->dateTo ?? date("Y-m-d");

            if ($dateFrom) {
                $additionalQuery .= " and (cutting_plan.tgl_plan >= '" . $dateFrom . "' or a.updated_at >= '". $dateFrom ."')";
            }

            if ($dateTo) {
                $additionalQuery .= " and (cutting_plan.tgl_plan <= '" . $dateTo . "' or a.updated_at <= '". $dateTo ."')";
            }

            if (Auth::user()->type == "meja") {
                $additionalQuery .= " and a.no_meja = '" . Auth::user()->id . "' ";
            }

            $keywordQuery = "";
            if ($request->search["value"]) {
                $keywordQuery = "
                    and (
                        a.id_marker like '%" . $request->search["value"] . "%' OR
                        a.no_meja like '%" . $request->search["value"] . "%' OR
                        a.no_form like '%" . $request->search["value"] . "%' OR
                        COALESCE(DATE(a.waktu_selesai), DATE(a.waktu_mulai), a.tgl_form_cut) like '%" . $request->search["value"] . "%' OR
                        b.act_costing_ws like '%" . $request->search["value"] . "%' OR
                        panel like '%" . $request->search["value"] . "%' OR
                        b.color like '%" . $request->search["value"] . "%' OR
                        a.status like '%" . $request->search["value"] . "%' OR
                        users.name like '%" . $request->search["value"] . "%'
                    )
                ";
            }

            $data_spreading = DB::select("
                SELECT
                    a.id,
                    a.no_meja,
                    a.id_marker,
                    a.no_form,
                    COALESCE(DATE(a.waktu_selesai), DATE(a.waktu_mulai), a.tgl_form_cut) tgl_form_cut,
                    b.id marker_id,
                    b.act_costing_ws ws,
                    b.style,
                    CONCAT(b.panel, ' - ', b.urutan_marker) panel,
                    b.color color,
                    a.status,
                    UPPER(users.name) nama_meja,
                    b.panjang_marker panjang_marker,
                    UPPER(b.unit_panjang_marker) unit_panjang_marker,
                    b.comma_marker comma_marker,
                    UPPER(b.unit_comma_marker) unit_comma_marker,
                    b.lebar_marker lebar_marker,
                    UPPER(b.unit_lebar_marker) unit_lebar_marker,
                    CONCAT(COALESCE(a2.total_lembar, a.total_lembar, '0'), '/', a.qty_ply) ply_progress,
                    COALESCE(a.qty_ply, 0) qty_ply,
                    COALESCE(b.gelar_qty, 0) gelar_qty,
                    COALESCE(a2.total_lembar, a.total_lembar, '0') total_lembar,
                    b.po_marker po_marker,
                    b.urutan_marker urutan_marker,
                    b.cons_marker cons_marker,
                    b.unit_cons_marker unit_cons_marker,
                    UPPER(b.tipe_marker) tipe_marker,
                    cutting_plan.app,
                    a.tipe_form_cut,
                    COALESCE(b.notes, '-') notes,
                    GROUP_CONCAT(DISTINCT CONCAT(COALESCE(master_size_new.size, master_sb_ws.size, marker_input_detail.size), '(', marker_input_detail.ratio, ')') ORDER BY master_size_new.urutan ASC SEPARATOR ' / ') marker_details,
                    a.created_by_username,
                    a.created_at,
                    a.updated_at,
                    user_app.username as app_by
                FROM form_cut_input a
                left join cutting_plan on a.id = cutting_plan.form_cut_id
                left join (select form_cut_input_detail.form_cut_id, SUM(form_cut_input_detail.lembar_gelaran) total_lembar from form_cut_input_detail group by form_cut_input_detail.form_cut_id) a2 on a2.form_cut_id = a.id
                left outer join marker_input b on a.id_marker = b.kode and b.cancel = 'N'
                left outer join marker_input_detail on b.id = marker_input_detail.marker_id and marker_input_detail.ratio > 0
                left join master_sb_ws on master_sb_ws.id_so_det = marker_input_detail.so_det_id
                left join master_size_new on master_size_new.size = master_sb_ws.size
                left join users on users.id = a.no_meja
                left join users as user_app on user_app.id = cutting_plan.app_by
                where
                    a.id is not null
                    AND a.tgl_form_cut >= DATE(NOW()-INTERVAL 6 MONTH)
                    AND a.status = 'SELESAI PENGERJAAN'
                    " . $additionalQuery . "
                    " . $keywordQuery . "
                GROUP BY a.id
                ORDER BY
                    FIELD(a.status, 'PENGERJAAN MARKER', 'PENGERJAAN FORM CUTTING', 'PENGERJAAN FORM CUTTING DETAIL', 'PENGERJAAN FORM CUTTING SPREAD', 'SPREADING', 'SELESAI PENGERJAAN'),
                    FIELD(a.tipe_form_cut, null, 'NORMAL', 'MANUAL'),
                    FIELD(cutting_plan.app, 'Y', 'N', null),
                    a.no_form desc,
                    a.updated_at desc
            ");

            return DataTables::of($data_spreading)->toJson();
        }

        return view('cutting.switching.switching', ["page" => "dashboard-cutting"]);
    }

    // Status part (part_custom sesuai color & tanggal form menimpa part_detail.part_status) dan panel asal part complement.
    // $partDetailAlias / $formAlias : alias tabel part_detail & form_cut_input pada query pemanggil.
    private function partComplementSelect($partDetailAlias, $formAlias, $prefix = "")
    {
        return "
            COALESCE((
                SELECT pc.set_part_status
                FROM part_custom pc
                WHERE pc.part_detail_id = {$partDetailAlias}.id
                    AND pc.color = (SELECT mi.color FROM marker_input mi WHERE mi.id = {$formAlias}.marker_id)
                    AND (pc.tanggal_berlaku IS NULL OR pc.tanggal_berlaku <= COALESCE(DATE({$formAlias}.waktu_selesai), DATE({$formAlias}.waktu_mulai), DATE({$formAlias}.tgl_input)))
                ORDER BY pc.tanggal_berlaku DESC
                LIMIT 1
            ), {$partDetailAlias}.part_status) {$prefix}part_status,
            (
                SELECT p_com.panel
                FROM part_detail pd_com
                LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                WHERE pd_com.id = {$partDetailAlias}.from_part_detail
            ) {$prefix}panel_com
        ";
    }

    public function show($id = 0) {
        $form = FormCutInput::where("id", $id)->first();

        // Keterangan complement per part detail output form ini (untuk judul section part)
        $partDetailIds = $form ? $form->formCutInputDetailOutputs()->whereNotNull("part_detail_id")->distinct()->pluck("part_detail_id") : collect();
        $partComplements = $partDetailIds->count() > 0 ? PartDetail::selectRaw("part_detail.id, ".$this->partComplementSelect("part_detail", "form_cut_input"))->
            leftJoin("form_cut_input", function ($join) use ($id) {
                $join->where("form_cut_input.id", $id);
            })->
            whereIn("part_detail.id", $partDetailIds)->
            get()->
            keyBy("id") : collect();

        // Get Costing List (From act_costing SB) by Buyer
        $orders = DB::select("select id_act_cost, ws from master_sb_ws where tgl_kirim >= DATE_SUB( CURRENT_DATE, INTERVAL 1 YEAR ) group by id_act_cost");

        // Ambil data log transfer yang melibatkan form ini sebagai asal maupun tujuan
        $logs = FormCutInputDetailOutputLog::selectRaw("
                form_cut_input_detail_output_logs.*,
                asal.id as form_id_asal,
                asal.no_form as no_form_asal,
                tujuan.id as form_id_tujuan,
                tujuan.no_form as no_form_tujuan,
                master_part_asal.nama_part as part_asal,
                master_part_tujuan.nama_part as part_tujuan,
                ".$this->partComplementSelect("part_detail_asal", "asal", "asal_").",
                ".$this->partComplementSelect("part_detail_tujuan", "tujuan", "tujuan_")."
            ")
            ->leftJoin("form_cut_input as asal", "asal.id", "=", "form_cut_input_detail_output_logs.form_cut_input_id_asal")
            ->leftJoin("form_cut_input as tujuan", "tujuan.id", "=", "form_cut_input_detail_output_logs.form_cut_input_id_tujuan")
            ->leftJoin("part_detail as part_detail_asal", "part_detail_asal.id", "=", "form_cut_input_detail_output_logs.part_detail_id_asal")
            ->leftJoin("master_part as master_part_asal", "master_part_asal.id", "=", "part_detail_asal.master_part_id")
            ->leftJoin("part_detail as part_detail_tujuan", "part_detail_tujuan.id", "=", "form_cut_input_detail_output_logs.part_detail_id_tujuan")
            ->leftJoin("master_part as master_part_tujuan", "master_part_tujuan.id", "=", "part_detail_tujuan.master_part_id")
            ->where(function ($query) use ($id) {
                $query->where('form_cut_input_id_asal', $id)->orWhere('form_cut_input_id_tujuan', $id);
            })
            ->orderBy('form_cut_input_detail_output_logs.created_at', 'desc')
            ->get();

        return view("cutting.switching.switching-detail", ["page" => "dashboard-cutting", "form" => $form, "orders" => $orders, "logs" => $logs, "partComplements" => $partComplements]);
    }

    public function getFormList(Request $request) {
        $forms = FormCutInput::select("form_cut_input.id", "form_cut_input.no_form")->
            leftJoin("marker_input", "marker_input.id", "=", "form_cut_input.marker_id")->
            where("marker_input.act_costing_id", $request->act_costing_id)->
            where("form_cut_input.status", "SELESAI PENGERJAAN")->
            whereNotNull("form_cut_input.waktu_selesai")->
            get();

        return $forms;
    }

    public function getFormSizeList(Request $request) {
        // Generate form baru : size diambil dari so_det WS tujuan (value = so_det_id, bukan marker_detail_id)
        if ($request->form_cut_id == "GENERATE") {
            $sizes = DB::table("master_sb_ws")->selectRaw("
                    master_sb_ws.id_so_det id,
                    CONCAT(master_sb_ws.color, ' / ', master_sb_ws.size, (CASE WHEN master_sb_ws.dest IS NOT NULL AND master_sb_ws.dest != '-' THEN CONCAT(' - ', master_sb_ws.dest) ELSE '' END)) size
                ")->
                leftJoin("master_size_new", "master_size_new.size", "=", "master_sb_ws.size")->
                where("master_sb_ws.id_act_cost", $request->act_costing_id)->
                groupBy("master_sb_ws.id_so_det")->
                orderBy("master_sb_ws.color")->
                orderBy("master_size_new.urutan")->
                get();

            return $sizes;
        }

        $sizes = FormCutInput::select("marker_input_detail.id", "marker_input_detail.size")->
            leftJoin("marker_input", "marker_input.id", "=", "form_cut_input.marker_id")->
            leftJoin("marker_input_detail", "marker_input_detail.marker_id", "=", "marker_input.id")->
            where("form_cut_input.id", $request->form_cut_id)->
            // where("marker_input_detail.ratio", ">", 0)->
            where("form_cut_input.status", "SELESAI PENGERJAAN")->
            whereNotNull("form_cut_input.waktu_selesai")->
            groupBy("marker_input_detail.id")->
            get();

        return $sizes;
    }

    public function getFormPartList(Request $request) {
        // Generate form baru : part diambil dari seluruh part WS tujuan (panel ikut part yang dipilih)
        if ($request->form_cut_id == "GENERATE") {
            // Panel form asal ditaruh paling atas, supaya default part (master part sama) jatuh ke panel yang sama
            $fromForm = FormCutInput::with("marker")->find($request->from_form_cut_id);
            $fromPanel = $fromForm && $fromForm->marker ? $fromForm->marker->panel : "";

            $parts = PartDetail::selectRaw("
                    part_detail.id,
                    part_detail.master_part_id,
                    CONCAT(part.panel, ' - ', master_part.nama_part) nama_part,
                    master_part.bag,
                    part_detail.part_status,
                    (
                        SELECT p_com.panel
                        FROM part_detail pd_com
                        LEFT JOIN part p_com ON p_com.id = pd_com.part_id
                        WHERE pd_com.id = part_detail.from_part_detail
                    ) panel_com
                ")->
                leftJoin("part", "part.id", "=", "part_detail.part_id")->
                leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
                where("part.act_costing_id", $request->act_costing_id)->
                where("part_detail.status", "active")->
                groupBy("part_detail.id")->
                orderByRaw("part.panel = ? DESC", [$fromPanel])->
                orderBy("part.panel")->
                get();

            return $parts;
        }

        $parts = PartForm::selectRaw("part_detail.id, part_detail.master_part_id, master_part.nama_part, master_part.bag, ".$this->partComplementSelect("part_detail", "form_cut_input"))->
            leftJoin("part_detail", "part_detail.part_id", "=", "part_form.part_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            leftJoin("form_cut_input", "form_cut_input.id", "=", "part_form.form_id")->
            where("part_form.form_id", $request->form_cut_id)->
            where("part_detail.status", "active")->
            groupBy("part_detail.id")->
            get();

        return $parts;
    }

    /**
     * Cari stocker (aktif) yang terkena switching : form x group roll (stocker.shade) x so_det x part detail.
     * Part detail null (form lama / belum terhubung ke part) = semua part pada size tsb ikut dicek.
     * So det null (log lama) = fallback ke size.
     */
    private function findSwitchingStocker($formCutId, $groupRoll, $soDetId, $partDetailId = null, $size = null)
    {
        $query = Stocker::where("form_cut_id", $formCutId)->
            where("shade", $groupRoll);

        if ($soDetId) {
            $query->where("so_det_id", $soDetId);
        } else {
            $query->where("size", $size);
        }

        if ($partDetailId) {
            $query->where("part_detail_id", $partDetailId);
        }

        return $query->first();
    }

    /**
     * Generate form baru sebagai tujuan switching (tanpa roll / pemakaian kain, output murni dari switching).
     * - Marker baru : WS x color so_det tujuan x panel part tujuan, detail berisi semua size color tsb (ratio 0),
     *   supaya form ini bisa dipilih lagi sebagai tujuan untuk size lain.
     * - Waktu selesai = waktu transaksi switching, no. cut = no. cut terakhir (WS x color x panel) + 1.
     * - Penanda : notes diawali "GENERATE SWITCHING".
     * $generatedForms : cache per request (mass store), WS x color x part yang sama memakai satu form.
     */
    private function generateSwitchingForm($fromForm, $actCostingId, $soDetId, $partDetailId, &$generatedForms = [])
    {
        $soDet = DB::table("master_sb_ws")->where("id_so_det", $soDetId)->where("id_act_cost", $actCostingId)->first();
        if (!$soDet) {
            return array(
                "status" => 400,
                "message" => "Size tujuan tidak ditemukan pada WS tujuan."
            );
        }

        $partDetail = PartDetail::find($partDetailId);
        $part = $partDetail ? Part::find($partDetail->part_id) : null;
        if (!$part) {
            return array(
                "status" => 400,
                "message" => "Part tujuan size ".$soDet->size." belum dipilih."
            );
        }
        if ($part->act_costing_id != $actCostingId) {
            return array(
                "status" => 400,
                "message" => "Part tujuan tidak sesuai dengan WS tujuan."
            );
        }

        $generateKey = $actCostingId."|".$soDet->color."|".$part->id;

        if (!isset($generatedForms[$generateKey])) {
            $now = Carbon::now();
            $date = date('Y-m-d');
            $hari = substr($date, 8, 2);
            $bulan = substr($date, 5, 2);

            // Marker
            $markerCount = Marker::selectRaw("MAX(kode) latest_kode")->whereRaw("kode LIKE 'MRK/" . date('ym') . "/%'")->first();
            $markerNumber = intval(substr($markerCount->latest_kode, -5)) + 1;
            $markerCode = 'MRK/' . date('ym') . '/' . sprintf('%05s', $markerNumber);

            $markerStore = Marker::create([
                'tgl_cutting' => $date,
                'kode' => $markerCode,
                'act_costing_id' => $soDet->id_act_cost,
                'act_costing_ws' => $soDet->ws,
                'buyer' => $soDet->buyer,
                'style' => $soDet->styleno,
                'cons_ws' => '0',
                'unit_cons_ws' => '0',
                'color' => $soDet->color,
                'panel_id' => $part->panel_id,
                'panel' => $part->panel,
                'gelar_qty' => 0,
                'gelar_qty_balance' => 0,
                'po_marker' => '-',
                'tipe_marker' => 'regular marker',
                'notes' => "GENERATE SWITCHING dari form ".$fromForm->no_form,
                'cancel' => 'N',
                'created_by' => Auth::user()->id,
                'created_by_username' => Auth::user()->username
            ]);

            // Marker Detail : semua size dari color tujuan, ratio 0 (qty murni dari output switching)
            $soDetList = DB::table("master_sb_ws")->select("id_so_det", "size")->
                where("id_act_cost", $soDet->id_act_cost)->
                where("color", $soDet->color)->
                groupBy("id_so_det")->
                get();

            $markerDetailData = [];
            foreach ($soDetList as $soDetItem) {
                array_push($markerDetailData, [
                    "marker_id" => $markerStore->id,
                    "so_det_id" => $soDetItem->id_so_det,
                    "size" => $soDetItem->size,
                    "ratio" => 0,
                    "cut_qty" => 0,
                    "cancel" => 'N',
                    "created_at" => $now,
                    "updated_at" => $now,
                ]);
            }
            MarkerDetail::insert($markerDetailData);

            // No. Form
            $lastForm = FormCutInput::select("no_form")->whereRaw("no_form LIKE '".$hari."-".$bulan."%'")->orderByRaw("CAST(SUBSTR(no_form, 7) as unsigned) desc")->first();
            $urutan = $lastForm ? (str_replace($hari."-".$bulan."-", "", $lastForm->no_form) + 1) : 1;
            $noForm = "$hari-$bulan-$urutan";

            // No. Cut : lanjut dari form terakhir WS x color x panel
            $formCutInputSimilarLatestData = DB::table("form_cut_input")->leftJoin("marker_input", "marker_input.id", "=", "form_cut_input.marker_id")->
                where("marker_input.act_costing_ws", $markerStore->act_costing_ws)->
                where("marker_input.color", $markerStore->color)->
                where("marker_input.panel", $markerStore->panel)->
                where("form_cut_input.status", "SELESAI PENGERJAAN")->
                orderBy("form_cut_input.waktu_selesai", "desc")->
                first();

            $formCutInputSimilarLatest = $formCutInputSimilarLatestData ? $formCutInputSimilarLatestData->no_cut : 0;

            // Form
            $formStore = FormCutInput::create([
                "tgl_form_cut" => $date,
                "no_form" => $noForm,
                "no_meja" => $fromForm->no_meja,
                "marker_id" => $markerStore->id,
                "id_marker" => $markerCode,
                "status" => "SELESAI PENGERJAAN",
                "tipe_form_cut" => $fromForm->tipe_form_cut,
                "shell" => $fromForm->shell,
                "waktu_mulai" => $now,
                "waktu_selesai" => $now,
                "qty_ply" => 0,
                "total_lembar" => 0,
                "no_cut" => $formCutInputSimilarLatest + 1,
                "app" => "Y",
                "app_by" => Auth::user()->id,
                "app_notes" => "GENERATE SWITCHING",
                "app_at" => $now,
                "notes" => "GENERATE SWITCHING dari form ".$fromForm->no_form,
                "created_by" => Auth::user()->id,
                "created_by_username" => Auth::user()->username,
            ]);

            // Part Form
            $lastPartForm = DB::table("part_form")->select("kode")->orderBy("kode", "desc")->first();
            $urutanPartForm = $lastPartForm ? intval(substr($lastPartForm->kode, -5)) + 1 : 1;
            $kodePartForm = "PFM" . sprintf('%05s', $urutanPartForm);

            PartForm::create([
                "kode" => $kodePartForm,
                "part_id" => $part->id,
                "form_id" => $formStore->id,
                "created_at" => $now,
                "updated_at" => $now,
            ]);

            $generatedForms[$generateKey] = $formStore;
        }

        $toForm = $generatedForms[$generateKey];
        $toMarkerDetail = MarkerDetail::where("marker_id", $toForm->marker_id)->where("so_det_id", $soDet->id_so_det)->first();

        return array(
            "status" => 200,
            "form" => $toForm,
            "markerDetail" => $toMarkerDetail,
        );
    }

    /**
     * Hapus form hasil generate switching kalau sudah tidak ada sisa :
     * output 0, tidak ada log switching aktif, belum ada stocker & roll.
     * Ikut dihapus : output, log switching (sudah tidak aktif), part form, marker & marker detail.
     */
    private function deleteEmptyGeneratedForm($form)
    {
        if (!$form || !Str::startsWith($form->notes, "GENERATE SWITCHING")) {
            return false;
        }

        $remainingQty = FormCutInputDetailOutput::where("form_cut_input_id", $form->id)->sum("qty_output_aktual");
        if ($remainingQty > 0) {
            return false;
        }

        $activeLog = FormCutInputDetailOutputLog::where(function ($query) use ($form) {
                $query->where("form_cut_input_id_asal", $form->id)->orWhere("form_cut_input_id_tujuan", $form->id);
            })->
            whereRaw("(is_active IS NULL OR is_active > 0)")->
            exists();
        if ($activeLog) {
            return false;
        }

        if (Stocker::where("form_cut_id", $form->id)->exists() || DB::table("form_cut_input_detail")->where("form_cut_id", $form->id)->exists()) {
            return false;
        }

        FormCutInputDetailOutputLog::where(function ($query) use ($form) {
            $query->where("form_cut_input_id_asal", $form->id)->orWhere("form_cut_input_id_tujuan", $form->id);
        })->delete();
        FormCutInputDetailOutput::where("form_cut_input_id", $form->id)->delete();
        PartForm::where("form_id", $form->id)->delete();

        // Marker hanya dihapus kalau tidak dipakai form lain
        if ($form->marker_id && !FormCutInput::where("marker_id", $form->marker_id)->where("id", "!=", $form->id)->exists()) {
            MarkerDetail::where("marker_id", $form->marker_id)->delete();
            Marker::where("id", $form->marker_id)->delete();
        }

        $form->delete();

        return true;
    }

    public function store(Request $request) {
        $validatedRequest = $request->validate([
            "id" => "required",
            "form_cut_id" => "required",
            "marker_detail_id" => "required",
            "part_detail_id" => "nullable",
            "group_roll" => "required",
            "qty" => "required|numeric|gt:0"
        ]);

        // $checkStocker = Stocker::where("form_cut_id", $validatedRequest['form_cut_id'])->first();
        // if ($checkStocker) {
        //     return array(
        //         "status" => 400,
        //         "message" => "Form sudah memiliki Stocker."
        //     );
        // }

        // Check Form Cut Input Detail Output
        DB::beginTransaction();
        try {
            // 1. Ambil data output asal (Source)
            $fromOutput = FormCutInputDetailOutput::lockForUpdate()->find($validatedRequest["id"]);
            if (!$fromOutput) {
                DB::rollBack();
                return response()->json(["status" => 404, "message" => "Data asal tidak ditemukan"], 404);
            }

            // if (Stocker::where("form_cut_id", $fromOutput->form_cut_input_id)->exists()) {
            //     DB::rollBack();
            //     return response()->json(["status" => 400, "message" => "Form asal sudah memiliki Stocker."], 400);
            // }

            // Ambil informasi form dan marker detail asal (untuk keperluan pesan sukses)
            $fromForm = FormCutInput::find($fromOutput->form_cut_input_id);
            $fromMarkerDetail = MarkerDetail::find($fromOutput->marker_input_detail_id);

            if (!$fromForm || !$fromMarkerDetail) {
                DB::rollBack();
                return response()->json(["status" => 400, "message" => "Informasi data asal tidak lengkap"], 400);
            }
            if ($fromForm->status != 'SELESAI PENGERJAAN' || $fromForm->waktu_selesai == null) {
                DB::rollBack();
                return response()->json(["status" => 400, "message" => "Form belum selesai"], 400);
            }

            $checkStockerFrom = $this->findSwitchingStocker($fromForm->id, $fromOutput->group_roll, $fromMarkerDetail->so_det_id, $fromOutput->part_detail_id, $fromMarkerDetail->size);
            if ($checkStockerFrom) {
                DB::rollBack();
                return array(
                    "status" => 400,
                    "message" => "Form asal sudah memiliki Stocker (".$checkStockerFrom->id_qr_stocker.") untuk group ".$fromOutput->group_roll." size ".$fromMarkerDetail->size."."
                );
            }

            if (checkClosingDate($fromForm->waktu_selesai)) {
                DB::rollBack();

                return array(
                    "status" => 400,
                    "message" => "Periode sudah ditutup."
                );
            }

            // 2. Ambil data tujuan (Destination)
            $isGenerate = $validatedRequest["form_cut_id"] == "GENERATE";
            if ($isGenerate) {
                // Generate form baru, size yang dipilih berisi so_det_id
                $generatedForm = $this->generateSwitchingForm($fromForm, $request->act_costing_id, $validatedRequest["marker_detail_id"], $validatedRequest["part_detail_id"] ?? null);
                if ($generatedForm["status"] != 200) {
                    DB::rollBack();
                    return $generatedForm;
                }

                $toForm = $generatedForm["form"];
                $toMarkerDetail = $generatedForm["markerDetail"];
            } else {
                $toForm = FormCutInput::find($validatedRequest["form_cut_id"]);
                $toMarkerDetail = MarkerDetail::find($validatedRequest["marker_detail_id"]);
            }

            if (!$toForm || !$toMarkerDetail) {
                DB::rollBack();
                return response()->json(["status" => 404, "message" => "Data tujuan tidak ditemukan"], 404);
            }
            if ($toForm->status != 'SELESAI PENGERJAAN' || $toForm->waktu_selesai == null) {
                DB::rollBack();
                return response()->json(["status" => 400, "message" => "Form belum selesai"], 400);
            }

            $toPartDetailId = $validatedRequest["part_detail_id"] ?? null;

            $checkStockerTo = $this->findSwitchingStocker($toForm->id, $validatedRequest["group_roll"], $toMarkerDetail->so_det_id, $toPartDetailId, $toMarkerDetail->size);
            if ($checkStockerTo) {
                DB::rollBack();
                return array(
                    "status" => 400,
                    "message" => "Form tujuan sudah memiliki Stocker (".$checkStockerTo->id_qr_stocker.") untuk group ".$validatedRequest["group_roll"]." size ".$toMarkerDetail->size."."
                );
            }

            if (checkClosingDate($toForm->waktu_selesai)) {
                DB::rollBack();

                return array(
                    "status" => 400,
                    "message" => "Periode sudah ditutup."
                );
            }

            // Part tujuan harus milik form tujuan
            $toPartDetail = PartDetail::find($toPartDetailId);
            if ($toPartDetail) {
                if (!PartForm::where("form_id", $toForm->id)->where("part_id", $toPartDetail->part_id)->exists()) {
                    DB::rollBack();
                    return response()->json(["status" => 400, "message" => "Part tujuan tidak sesuai dengan form tujuan"], 400);
                }
            } else if (PartForm::where("form_id", $toForm->id)->exists()) {
                DB::rollBack();
                return response()->json(["status" => 400, "message" => "Part tujuan belum dipilih"], 400);
            }

            $qty = $validatedRequest["qty"];
            $groupRoll = $validatedRequest["group_roll"];

            $toOutput = FormCutInputDetailOutput::where("form_cut_input_id", $toForm->id)
                ->where("marker_input_detail_id", $toMarkerDetail->id)
                ->where("part_detail_id", $toPartDetailId)
                ->where("group_roll", $groupRoll)
                ->first();

            if ($toOutput && $toOutput->id == $fromOutput->id) {
                DB::rollBack();
                return response()->json(["status" => 400, "message" => "Tujuan sama dengan asal"], 400);
            }

            // 3. Validasi kuantitas sumber (Source)
            if ($fromOutput->qty_output_aktual < $qty) {
                DB::rollBack();
                return response()->json(["status" => 400, "message" => "Kuantitas sumber (".$fromOutput->qty_output_aktual.") tidak mencukupi untuk ditransfer (".$qty.")"], 400);
            }

            // 4. Update data sumber (Source)
            $fromOutput->qty_output_aktual -= $qty; // Langsung kurangi dari qty aktual
            $fromOutput->save();

            // 5. Update atau Buat data tujuan (Destination)
            if ($toOutput) {
                $toOutput->qty_output_aktual += $qty; // Langsung tambahkan ke qty aktual
                $toOutput->save();
            } else {
                FormCutInputDetailOutput::create([
                    "form_cut_input_id" => $toForm->id,
                    "group_roll" => $groupRoll,
                    "marker_input_detail_id" => $toMarkerDetail->id,
                    "part_detail_id" => $toPartDetailId,
                    "size_asal" => $toMarkerDetail->size,
                    "ratio" => $toMarkerDetail->ratio,
                    "total_lembar_gelaran" => 0, // Awalnya 0 karena ini adalah hasil transfer
                    "qty_output_original" => 0, // Awalnya 0 karena ini adalah hasil transfer
                    "qty_output_aktual" => $qty,
                    "is_active" => 1,
                    "created_by" => Auth::user()->username
                ]);
            }

            // 6. Log
            FormCutInputDetailOutputLog::create([
                "form_cut_input_id_asal" => $fromForm->id,
                "form_cut_input_id_tujuan" => $toForm->id,
                "group_roll_asal" => $fromOutput->group_roll,
                "size_asal" => $fromMarkerDetail->size,
                "size_tujuan" => $toMarkerDetail->size,
                "so_det_id_asal" => $fromMarkerDetail->so_det_id,
                "so_det_id_tujuan" => $toMarkerDetail->so_det_id,
                "part_detail_id_asal" => $fromOutput->part_detail_id,
                "part_detail_id_tujuan" => $toPartDetailId,
                "qty_transfer" => $qty,
                "is_active" => 1,
                "created_by" => Auth::user()->username
            ]);

            DB::commit();

            return response()->json([
                "status" => 200,
                "message" => "Data size " . $fromMarkerDetail->size . " form " . $fromForm->no_form . " berhasil di transfer ke size " . $toMarkerDetail->size . " form " . $toForm->no_form . ($isGenerate ? " (form baru)" : ""),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                "status" => 500,
                "message" => "Terjadi kesalahan: " . $e->getMessage(),
            ], 500);
        }
    }

    public function massStore(Request $request) {
        $validatedRequest = $request->validate([
            'transfers' => 'required|array|min:1',
            'transfers.*.id' => 'required|exists:form_cut_input_detail_output,id',
            'transfers.*.from_form_cut_id' => 'required|exists:form_cut_input,id',
            // form_cut_id = "GENERATE" : generate form baru, marker_detail_id berisi so_det_id
            'transfers.*.form_cut_id' => 'required',
            'transfers.*.marker_detail_id' => 'required',
            'transfers.*.act_costing_id' => 'nullable',
            'transfers.*.part_detail_id' => 'nullable',
            'transfers.*.group_roll' => 'required',
            'transfers.*.qty' => 'required|numeric|gt:0',
        ]);

        DB::beginTransaction();
        try {
            $successCount = 0;
            $messages = [];
            $generatedForms = [];

            foreach ($validatedRequest['transfers'] as $transfer) {
                // 1. Ambil data output asal (Source)
                $fromOutput = FormCutInputDetailOutput::lockForUpdate()->find($transfer["id"]);
                if (!$fromOutput) {
                    // This should not happen due to validation, but as a safeguard
                    continue;
                }

                // Ambil informasi form dan marker detail asal
                $fromForm = FormCutInput::find($fromOutput->form_cut_input_id);
                $fromMarkerDetail = MarkerDetail::find($fromOutput->marker_input_detail_id);

                if (!$fromForm || !$fromMarkerDetail) {
                    DB::rollBack();
                    return response()->json(["status" => 400, "message" => "Informasi data asal tidak lengkap"], 400);
                }
                if ($fromForm->status != 'SELESAI PENGERJAAN' || $fromForm->waktu_selesai == null) {
                    DB::rollBack();
                    return response()->json(["status" => 400, "message" => "Form belum selesai"], 400);
                }

                $checkStockerFrom = $this->findSwitchingStocker($fromForm->id, $fromOutput->group_roll, $fromMarkerDetail->so_det_id, $fromOutput->part_detail_id, $fromMarkerDetail->size);
                if ($checkStockerFrom) {
                    DB::rollBack();
                    return array(
                        "status" => 400,
                        "message" => "Form asal ".$fromForm->no_form." sudah memiliki Stocker (".$checkStockerFrom->id_qr_stocker.") untuk group ".$fromOutput->group_roll." size ".$fromMarkerDetail->size."."
                    );
                }

                if (checkClosingDate($fromForm->waktu_selesai)) {
                    DB::rollBack();
                    return array(
                        "status" => 400,
                        "message" => "Periode sudah ditutup."
                    );
                }

                // 2. Ambil data tujuan (Destination)
                if ($transfer["form_cut_id"] == "GENERATE") {
                    // Generate form baru (WS x color x part yang sama dalam satu kiriman memakai satu form)
                    $generatedForm = $this->generateSwitchingForm($fromForm, $transfer["act_costing_id"] ?? null, $transfer["marker_detail_id"], $transfer["part_detail_id"] ?? null, $generatedForms);
                    if ($generatedForm["status"] != 200) {
                        DB::rollBack();
                        return $generatedForm;
                    }

                    $toForm = $generatedForm["form"];
                    $toMarkerDetail = $generatedForm["markerDetail"];
                } else {
                    $toForm = FormCutInput::find($transfer["form_cut_id"]);
                    $toMarkerDetail = MarkerDetail::find($transfer["marker_detail_id"]);
                }

                if (!$toForm || !$toMarkerDetail) {
                    DB::rollBack();
                    return response()->json(["status" => 404, "message" => "Data tujuan tidak ditemukan"], 404);
                }
                if ($toForm->status != 'SELESAI PENGERJAAN' || $toForm->waktu_selesai == null) {
                    DB::rollBack();
                    return response()->json(["status" => 400, "message" => "Form belum selesai"], 400);
                }

                if (checkClosingDate($toForm->waktu_selesai)) {
                    DB::rollBack();
                    return array(
                        "status" => 400,
                        "message" => "Periode sudah ditutup."
                    );
                }

                $toPartDetailId = $transfer["part_detail_id"] ?? null;

                $checkStockerTo = $this->findSwitchingStocker($toForm->id, $transfer["group_roll"], $toMarkerDetail->so_det_id, $toPartDetailId, $toMarkerDetail->size);
                if ($checkStockerTo) {
                    DB::rollBack();
                    return array(
                        "status" => 400,
                        "message" => "Form tujuan ".$toForm->no_form." sudah memiliki Stocker (".$checkStockerTo->id_qr_stocker.") untuk group ".$transfer["group_roll"]." size ".$toMarkerDetail->size."."
                    );
                }

                // Part tujuan harus milik form tujuan
                $toPartDetail = PartDetail::find($toPartDetailId);
                if ($toPartDetail) {
                    if (!PartForm::where("form_id", $toForm->id)->where("part_id", $toPartDetail->part_id)->exists()) {
                        DB::rollBack();
                        return response()->json(["status" => 400, "message" => "Part tujuan size ".$toMarkerDetail->size." tidak sesuai dengan form tujuan"], 400);
                    }
                } else if (PartForm::where("form_id", $toForm->id)->exists()) {
                    DB::rollBack();
                    return response()->json(["status" => 400, "message" => "Part tujuan size ".$toMarkerDetail->size." belum dipilih"], 400);
                }

                $qty = $transfer["qty"];

                $toOutput = FormCutInputDetailOutput::where("form_cut_input_id", $toForm->id)
                    ->where("marker_input_detail_id", $toMarkerDetail->id)
                    ->where("part_detail_id", $toPartDetailId)
                    ->where("group_roll", $transfer["group_roll"])
                    ->first();

                if ($toOutput && $toOutput->id == $fromOutput->id) {
                    DB::rollBack();
                    return response()->json(["status" => 400, "message" => "Tujuan size ".$fromMarkerDetail->size." sama dengan asal"], 400);
                }

                // 3. Validasi kuantitas
                if ($fromOutput->qty_output_aktual < $qty) {
                    DB::rollBack();
                    return response()->json(["status" => 400, "message" => "Kuantitas untuk size ".$fromMarkerDetail->size." (".$fromOutput->qty_output_aktual.") tidak mencukupi untuk ditransfer (".$qty.")"], 400);
                }

                // 4. Update data sumber (Source)
                $fromOutput->qty_output_aktual -= $qty;
                $fromOutput->save();

                // 5. Update atau Buat data tujuan (Destination)
                if ($toOutput) {
                    $toOutput->qty_output_aktual += $qty;
                    $toOutput->save();
                } else {
                    // Logika create sama seperti di fungsi store
                    FormCutInputDetailOutput::create([ "form_cut_input_id" => $toForm->id, "group_roll" => $transfer["group_roll"], "marker_input_detail_id" => $toMarkerDetail->id, "part_detail_id" => $toPartDetailId, "size_asal" => $toMarkerDetail->size, "ratio" => $toMarkerDetail->ratio, "total_lembar_gelaran" => 0, "qty_output_original" => 0, "qty_output_aktual" => $qty, "is_active" => 1, "created_by" => Auth::user()->username ]);
                }

                // 6. Log
                FormCutInputDetailOutputLog::create([ "form_cut_input_id_asal" => $fromForm->id, "form_cut_input_id_tujuan" => $toForm->id, "group_roll_asal" => $fromOutput->group_roll, "size_asal" => $fromMarkerDetail->size, "size_tujuan" => $toMarkerDetail->size, "so_det_id_asal" => $fromMarkerDetail->so_det_id, "so_det_id_tujuan" => $toMarkerDetail->so_det_id, "part_detail_id_asal" => $fromOutput->part_detail_id, "part_detail_id_tujuan" => $toPartDetailId, "qty_transfer" => $qty, "is_active" => 1, "created_by" => Auth::user()->username ]);
                $successCount++;
            }

            DB::commit();

            return response()->json([
                "status" => 200,
                "message" => $successCount . " data output berhasil ditransfer." . (count($generatedForms) > 0 ? " Form baru : " . collect($generatedForms)->pluck("no_form")->implode(", ") . "." : ""),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                "status" => 500,
                "message" => "Terjadi kesalahan saat transfer massal: " . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy($id = 0)
    {
        DB::beginTransaction();
        try {
            // 1. Find the log entry
            $log = FormCutInputDetailOutputLog::lockForUpdate()->find($id);
            if (!$log) {
                DB::rollBack();
                return response()->json(['status' => 404, 'message' => 'Log transfer tidak ditemukan.'], 404);
            }
            if (!$log->is_active) {
                DB::rollBack();
                return response()->json(['status' => 400, 'message' => 'Transfer ini sudah dibatalkan.'], 400);
            }

            $qty = $log->qty_transfer;

            // 2. Get source and destination forms
            $fromForm = FormCutInput::with('marker')->find($log->form_cut_input_id_asal);
            $toForm = FormCutInput::with('marker')->find($log->form_cut_input_id_tujuan);

            if (!$fromForm || !$toForm) {
                DB::rollBack();
                return response()->json(['status' => 404, 'message' => 'Form asal atau tujuan tidak ditemukan.'], 404);
            }

            // Log tidak menyimpan group roll tujuan, tujuan memakai group roll asal (sama seperti pengembalian qty di bawah)
            $checkStockerFrom = $this->findSwitchingStocker($log->form_cut_input_id_asal, $log->group_roll_asal, $log->so_det_id_asal, $log->part_detail_id_asal, $log->size_asal);
            if ($checkStockerFrom) {
                DB::rollBack();
                return array(
                    "status" => 400,
                    "message" => "Form asal sudah memiliki Stocker (".$checkStockerFrom->id_qr_stocker.") untuk group ".$log->group_roll_asal." size ".$log->size_asal."."
                );
            }
            if (checkClosingDate($fromForm->waktu_selesai)) {
                DB::rollBack();
                return array(
                    "status" => 400,
                    "message" => "Periode sudah ditutup."
                );
            }
            $checkStockerTo = $this->findSwitchingStocker($log->form_cut_input_id_tujuan, $log->group_roll_asal, $log->so_det_id_tujuan, $log->part_detail_id_tujuan, $log->size_tujuan);
            if ($checkStockerTo) {
                DB::rollBack();
                return array(
                    "status" => 400,
                    "message" => "Form tujuan sudah memiliki Stocker (".$checkStockerTo->id_qr_stocker.") untuk group ".$log->group_roll_asal." size ".$log->size_tujuan."."
                );
            }
            if (checkClosingDate($toForm->waktu_selesai)) {
                DB::rollBack();
                return array(
                    "status" => 400,
                    "message" => "Periode sudah ditutup."
                );
            }

            // 3. Find source and destination marker details
            $fromMarkerDetail = MarkerDetail::where('marker_id', $fromForm->marker_id)->where('size', $log->size_asal)->first();
            $toMarkerDetail = MarkerDetail::where('marker_id', $toForm->marker_id)->where('size', $log->size_tujuan)->first();

            if (!$fromMarkerDetail || !$toMarkerDetail) {
                DB::rollBack();
                return response()->json(['status' => 404, 'message' => 'Detail marker asal atau tujuan tidak ditemukan.'], 404);
            }

            // 4. Find and revert destination output (subtract from destination)
            $toOutput = FormCutInputDetailOutput::where('form_cut_input_id', $toForm->id)
                ->where('marker_input_detail_id', $toMarkerDetail->id)
                ->where('part_detail_id', $log->part_detail_id_tujuan)
                ->where('group_roll', $log->group_roll_asal) // Assuming destination group_roll is same as source
                ->first();

            if (!$toOutput || $toOutput->qty_output_aktual < $qty) {
                DB::rollBack();
                return response()->json(['status' => 400, 'message' => 'Kuantitas pada form tujuan tidak mencukupi untuk dibatalkan.'], 400);
            }

            $toOutput->qty_output_aktual -= $qty;
            $toOutput->save();

            // 5. Find and revert source output (add back to source)
            $fromOutput = FormCutInputDetailOutput::where('form_cut_input_id', $fromForm->id)
                ->where('marker_input_detail_id', $fromMarkerDetail->id)
                ->where('part_detail_id', $log->part_detail_id_asal)
                ->where('group_roll', $log->group_roll_asal)
                ->first();

            if ($fromOutput) {
                $fromOutput->qty_output_aktual += $qty;
                $fromOutput->save();
            } else {
                // This case should be rare, but as a safeguard if the source record was deleted.
                DB::rollBack();
                return response()->json(['status' => 404, 'message' => 'Data output asal tidak ditemukan untuk pengembalian.'], 404);
            }

            // 6. Set inactive to the log
            $log->is_active = 0;
            $log->save();

            // 7. Form tujuan hasil generate switching yang sudah tidak ada sisa ikut dihapus
            $deletedGeneratedForm = $this->deleteEmptyGeneratedForm($toForm);

            DB::commit();

            return response()->json([
                'status' => 200,
                'message' => 'Transfer berhasil dibatalkan dan kuantitas telah dikembalikan.' . ($deletedGeneratedForm ? ' Form ' . $toForm->no_form . ' (generate switching) dihapus karena sudah tidak ada sisa.' : ''),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error deleting switching log: " . $e->getMessage());
            return response()->json(['status' => 500, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function exportFormCutInputDetailOutputLog(Request $request) {
        $dateFrom = $request->dateFrom ?? date("Y-m-d");
        $dateTo = $request->dateTo ?? date("Y-m-d");

        return $this->switchingLogExport($request, $this->switchingLogMergeQuery($dateFrom, $dateTo), $this->switchingLogColumns, $dateFrom, $dateTo);
    }

    // BACKUP: export log switching versi lama
    public function exportFormCutInputDetailOutputLogBackup(Request $request) {
        $dateFrom = $request->dateFrom ?? date("Y-m-d");
        $dateTo = $request->dateTo ?? date("Y-m-d");

        return $this->switchingLogExport($request, $this->switchingLogQueryBackup($dateFrom, $dateTo), $this->switchingLogColumnsBackup, $dateFrom, $dateTo);
    }

    // Export excel log switching dari query yang diberikan ($columns = kolom => header)
    private function switchingLogExport(Request $request, $query, $columns, $dateFrom, $dateTo) {
        // 1. Filter keyword (keyword = search global tabel)

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword, $columns) {
                foreach (array_keys($columns) as $column) {
                    $q->orWhereRaw("CAST(`$column` AS CHAR) LIKE ?", ['%' . $keyword . '%']);
                }
            });
        }

        // 2. Eksekusi SQL Query
        $data_spreading = $query->get();

        // 3. Set Up FastExcel
        $fileName = 'report-log-switching-cutting.xlsx';
        $excel = FastExcel::create($fileName);
        $sheet =$excel->sheet();

        // Judul Laporan
        $sheet->writeRow(
            ['Report Log Switching Cutting'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
            ]
        );

        // Menggunakan variabel $dateFrom dan $dateTo yang benar
        $sheet->writeRow(
            ['Periode ' . $dateFrom . ' s/d ' .$dateTo],
            [
                'font-size' => 12,
            ]
        );

        $sheet->writeRow(['']);

        // Header tabel sesuai daftar kolom
        $sheet->writeRow(array_values($columns),
            [
                'font-style' => 'bold',
                'border'     => 'thin',
            ]
        );

        // Loop data, urutan kolom sama dengan header
        foreach ($data_spreading as $row) {
            $rows = [];
            foreach (array_keys($columns) as $column) {
                $value = $row->$column ?? null;

                if ($column == 'total_out' || $column == 'total_in') {
                    $rows[] = (int) ($value ?? 0);
                } else if ($column == 'is_active') {
                    $rows[] = ($value > 0 || $value === null) ? 'Aktif' : 'Tidak Aktif';
                } else {
                    $rows[] = (string) ($value ?? '');
                }
            }

            $sheet->writeRow($rows,
                [
                    'border' => 'thin',
                ]
            );
        }

        // Mengatur lebar kolom agar tampilan Excel rapi
        for ($i = 0; $i < count($columns); $i++) {
            $sheet->setColWidth(chr(65 + $i), 18);
        }

        return $excel->download();
    }
}
