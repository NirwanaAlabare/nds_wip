<?php

namespace App\Http\Controllers\Sewing;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;
use DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\Report_eff_new_export;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use PhpOffice\PhpSpreadsheet\Style\Style;

class ReportEfficiencyNewController extends Controller
{
    public function index(Request $request)
    {

        $tgl_skrg = date('Y-m-d');
        $tgl_awal_n = $request->tgl_awal;
        $tgl_akhir_n = $request->tgl_akhir;
        $start_date = $tgl_awal_n . ' 00:00:00';
        $end_date = $tgl_akhir_n . ' 23:59:59';

        $user = Auth::user()->name;

        if ($request->ajax()) {

            $sql = $this->buildEfficiencySql($tgl_awal_n, $tgl_akhir_n);

            if ($request->has('debug_sql')) {
                dd($sql);
            }

            $data_input = DB::connection('mysql_sb')->select($sql);

            return DataTables::of($data_input)->toJson();
        }


        return view(
            'sewing.report.report_efficiency_new',
            [
                'page' => 'dashboard-sewing-eff',
                "subPageGroup" => "sewing-report",
                "subPage" => "reportEfficiencynew",
                "user" => $user
            ]
        );
    }

    /**
     * Query report efficiency (dipakai index/datatable dan dashboard).
     * < 30 hari: data temp (mgt_rep_tmp_earn) + realtime 3 hari terakhir; selebihnya dari mgt_rep_tmp_earn.
     */
    private function buildEfficiencySql($tgl_awal_n, $tgl_akhir_n)
    {
        $start_date = $tgl_awal_n . ' 00:00:00';
        $end_date = $tgl_akhir_n . ' 23:59:59';

        $selisih_hari = Carbon::parse($tgl_akhir_n)->diffInDays(now());

        if ($selisih_hari < 30) {

            $realtimeStartDate = date('Y-m-d', strtotime($end_date . ' -3 day'));
            $queryTemp = "";

            if ($start_date < $realtimeStartDate) {
                $tempEndDate = date('Y-m-d', strtotime($realtimeStartDate . ' -1 day'));

                $queryTemp = "
                    SELECT
                        tgl_trans,
                        concat((DATE_FORMAT(tgl_trans, '%d')), '-', left(DATE_FORMAT(tgl_trans, '%M'),3), '-', DATE_FORMAT(tgl_trans, '%Y')) tgl_trans_fix,
                        concat((DATE_FORMAT(tgl_plan, '%d')), '-', left(DATE_FORMAT(tgl_plan, '%M'),3), '-', DATE_FORMAT(tgl_plan, '%Y')) tgl_plan_fix,
                        sewing_line,
                        buyer,
                        kpno,
                        styleno,
                        color,
                        id,
                        smv,
                        man_power_ori,
                        man_power,
                        jam_kerja_awal,
                        istirahat,
                        jam_akhir_input_line,
                        jam_kerja_act_line,
                        target,
                        tot_output,
                        tot_rfts,
                        tot_output_line,
                        curr,
                        cm_price,
                        earning,
                        kurs_tengah,
                        tot_earning_rupiah,
                        mins_avail,
                        mins_prod,
                        eff_line,
                        jam_kerja_act,
                        rfts
                    FROM mgt_rep_tmp_earn
                    WHERE tgl_trans >= '$start_date'
                    AND tgl_trans <= '$tempEndDate'
                ";
            }


            $realStart = $start_date >= $realtimeStartDate . ' 00:00:00'
                ? $start_date
                : $realtimeStartDate . ' 00:00:00';

            $queryRealtime = "
                SELECT
                    a.tgl_trans,
                    concat((DATE_FORMAT(a.tgl_trans, '%d')), '-',left(DATE_FORMAT(a.tgl_trans, '%M'),3),'-',DATE_FORMAT(a.tgl_trans, '%Y')) tgl_trans_fix,
                    concat((DATE_FORMAT(mp.tgl_plan, '%d')), '-',left(DATE_FORMAT(mp.tgl_plan, '%M'),3),'-',DATE_FORMAT(mp.tgl_plan, '%Y')) tgl_plan_fix,
                    ul.username sewing_line,
                    ms.supplier buyer,
                    ac.kpno,
                    ac.styleno,
                    mp.color,
                    mp.id,
                    mp.smv,
                    mp.man_power man_power_ori,
                    cmp.man_power,
                    mp.jam_kerja_awal,
                    istirahat,
                    op.jam_akhir_input_line,

                    round(
                        TIME_TO_SEC(
                            TIMEDIFF(
                                TIMEDIFF(jam_akhir_input_line, istirahat),
                                mp.jam_kerja_awal
                            )
                        ) / 3600,2
                    ) AS jam_kerja_act_line,

                    round(
                        (
                            (
                                (
                                    (sum(a.tot_output) / op.tot_output_line)
                                    *
                                    (
                                        TIME_TO_SEC(
                                            TIMEDIFF(
                                                TIMEDIFF(jam_akhir_input_line, istirahat),
                                                mp.jam_kerja_awal
                                            )
                                        ) / 3600
                                    )
                                ) * 60
                            ) * cmp.man_power
                        ) / mp.smv
                    ) target,

                    sum(a.tot_output) tot_output,
                    sum(d_rfts.tot_rfts) tot_rfts,
                    op.tot_output_line,
                    ac.curr,
                    acm.price AS cm_price,
                    ROUND(
                        SUM(a.tot_output) * acm.price
                    , 2) AS earning,
                                        COALESCE(mr.kurs_tengah,mkb.kurs_tengah) kurs_tengah,
                    
                    ROUND(
                        SUM(a.tot_output) * CASE
                            WHEN acm.jenis_rate = 'B'
                                THEN acm.price
                            ELSE
                                acm.price * COALESCE(mr.kurs_tengah,mkb.kurs_tengah)
                        END
                    , 2) tot_earning_rupiah,
                    round(
                        (
                            cmp.man_power *
                            (sum(a.tot_output) / op.tot_output_line) *
                            (
                                TIME_TO_SEC(
                                    TIMEDIFF(
                                        TIMEDIFF(jam_akhir_input_line, istirahat),
                                        mp.jam_kerja_awal
                                    )
                                ) / 3600
                            ) * 60
                        ),2
                    ) mins_avail,

                    round(sum(a.tot_output) * mp.smv,2) mins_prod,

                    round(
                        (
                            (
                                (sum(a.tot_output) * mp.smv)
                                /
                                (
                                    (
                                        cmp.man_power *
                                        (sum(a.tot_output) / op.tot_output_line) *
                                        (
                                            TIME_TO_SEC(
                                                TIMEDIFF(
                                                    TIMEDIFF(jam_akhir_input_line, istirahat),
                                                    mp.jam_kerja_awal
                                                )
                                            ) / 3600
                                        ) * 60
                                    )
                                )
                            ) * 100
                        ),2
                    ) eff_line,

                    round(
                        (
                            (sum(a.tot_output) / op.tot_output_line)
                            *
                            (
                                TIME_TO_SEC(
                                    TIMEDIFF(
                                        TIMEDIFF(jam_akhir_input_line, istirahat),
                                        mp.jam_kerja_awal
                                    )
                                ) / 3600
                            )
                        ),2
                    ) jam_kerja_act,

                    round((sum(d_rfts.tot_rfts) / sum(a.tot_output)) * 100,2) rfts

                from
                (
                    select
                        date(a.updated_at) tgl_trans,
                        so_det_id,
                        master_plan_id,
                        count(so_det_id) tot_output,
                        time(max(a.updated_at)) jam_akhir_input,
                        userpassword.username

                    from output_rfts a

                    left join user_sb_wip
                        on user_sb_wip.id = a.created_by

                    left join userpassword
                        on userpassword.line_id = user_sb_wip.line_id

                    where a.updated_at >= '$realStart'
                    and a.updated_at <= '$end_date'

                    group by master_plan_id, userpassword.username, date(a.updated_at)

                ) a

                inner join so_det sd on a.so_det_id = sd.id
                inner join so on sd.id_so = so.id
                inner join act_costing ac on so.id_cost = ac.id
                inner join userpassword ul on ul.username = a.username
                inner join master_plan mp on a.master_plan_id = mp.id
                inner join mastersupplier ms on ac.id_buyer = ms.Id_Supplier

                left join (
                    select
                        date(output_rfts.updated_at) tgl_trans_line,
                        max(time(output_rfts.updated_at)) jam_akhir_input_line,
                        count(output_rfts.so_det_id) tot_output_line,

                        case
                            when time(max(output_rfts.updated_at)) >= '12:00:00'
                            and time(max(output_rfts.updated_at)) <= '18:44:59'
                            THEN '01:00:00'

                            when time(max(output_rfts.updated_at)) <= '12:00:00'
                            THEN '00:00:00'

                            when time(max(output_rfts.updated_at)) >= '18:45:00'
                            THEN '01:30:00'
                        END as istirahat,

                        userpassword.username

                    from output_rfts

                    left join user_sb_wip
                        on user_sb_wip.id = output_rfts.created_by

                    left join userpassword
                        on userpassword.line_id = user_sb_wip.line_id

                    where output_rfts.updated_at >= '$realStart'
                    and output_rfts.updated_at <= '$end_date'

                    group by userpassword.username, date(output_rfts.updated_at)

                ) op
                on a.tgl_trans = op.tgl_trans_line
                and ul.username = op.username

                left join (
                    select * from act_costing_mfg where id_item = '8' group by id_act_cost
                ) acm on ac.id = acm.id_act_cost
                left join (
                    select * from masterrate where  curr='USD' and v_codecurr IN('COSTING3','COSTING6','COSTING8','COSTING12') group by tanggal
                ) konv_sb on ac.deldate = konv_sb.tanggal
                left join (
                    select * from masterrate where  curr='USD' and v_codecurr IN('COSTING3','COSTING6','COSTING8','COSTING12') group by tanggal ORDER BY tanggal DESC limit 1
                ) last_konv_sb on ac.deldate >= last_konv_sb.tanggal
                left join (
                    SELECT
                            master_plan_id,
                            tgl_trans_rfts,
                            sum(tot_rfts)tot_rfts
                    from
                    (
                            select
                            date(a.updated_at)tgl_trans_rfts,
                            master_plan_id,
                            count(so_det_id) tot_rfts,
                            userpassword.username
                            from output_rfts a
                            left join user_sb_wip on user_sb_wip.id = a.created_by
                            left join userpassword on userpassword.line_id = user_sb_wip.line_id
                            where a.updated_at >= '$start_date' and a.updated_at <= '$end_date' and status = 'NORMAL'
                            group by master_plan_id, userpassword.username, date(a.updated_at)
                    ) a
                    inner join master_plan mp on a.master_plan_id = mp.id
                    group by tgl_trans_rfts, master_plan_id
                ) d_rfts on a.tgl_trans = d_rfts.tgl_trans_rfts and a.master_plan_id = d_rfts.master_plan_id
                left join
                (
                    select min(id), man_power, sewing_line, tgl_plan from master_plan
                    where tgl_plan >= '$tgl_awal_n' and  tgl_plan <= '$tgl_akhir_n' and cancel = 'N'
                    group by sewing_line, tgl_plan
                ) cmp on a.tgl_trans = cmp.tgl_plan and ul.username = cmp.sewing_line

                -- Kurs join for pre-MySQL 8
                LEFT JOIN (
                    SELECT x.tgl_trans, x.max_kurs_date, k.kurs_tengah
                    FROM (
                            SELECT a_dates.tgl_trans, MAX(mkb.tanggal_kurs_bi) AS max_kurs_date
                            FROM (
                                    SELECT DISTINCT date(updated_at) AS tgl_trans
                                    FROM output_rfts
                                    WHERE updated_at >= '$start_date' AND updated_at <= '$end_date'
                            ) a_dates
                            JOIN master_kurs_bi mkb
                            ON mkb.tanggal_kurs_bi <= a_dates.tgl_trans
                            GROUP BY a_dates.tgl_trans
                    ) x
                    JOIN master_kurs_bi k
                    ON k.tanggal_kurs_bi = x.max_kurs_date
                ) mkb ON a.tgl_trans = mkb.tgl_trans

                LEFT JOIN (
                    SELECT x.tgl_trans, x.max_kurs_date, k.rate as kurs_tengah
                    FROM (
                        SELECT a_dates.tgl_trans, MAX(mr.tanggal) AS max_kurs_date
                        FROM (
                            SELECT DISTINCT date(updated_at) AS tgl_trans
                            FROM output_rfts
                            WHERE updated_at >= '$start_date' AND updated_at <= '$end_date'
                        ) a_dates
                        JOIN masterrate mr
                        ON mr.tanggal <= a_dates.tgl_trans
                        GROUP BY a_dates.tgl_trans
                    ) x
                    JOIN masterrate k
                    ON k.tanggal = x.max_kurs_date
                    WHERE k.v_codecurr = 'HARIAN'
                ) mr ON a.tgl_trans = mr.tgl_trans

                group by
                    ul.username,
                    ac.kpno,
                    ac.Styleno,
                    a.tgl_trans
            ";

            if ($queryTemp != "") {

                $sql = "
                    $queryTemp
                    UNION ALL
                    $queryRealtime
                    ORDER BY tgl_trans ASC, sewing_line ASC, kpno ASC
                ";
            } else {

                $sql = "
                    $queryRealtime
                    ORDER BY tgl_trans ASC, sewing_line ASC, kpno ASC
                ";
            }
        }else{
            $sql = "
                SELECT
                    tgl_trans,
                    concat((DATE_FORMAT(tgl_trans, '%d')), '-', left(DATE_FORMAT(tgl_trans, '%M'),3), '-', DATE_FORMAT(tgl_trans, '%Y')) tgl_trans_fix,
                    concat((DATE_FORMAT(tgl_plan, '%d')), '-', left(DATE_FORMAT(tgl_plan, '%M'),3), '-', DATE_FORMAT(tgl_plan, '%Y')) tgl_plan_fix,
                    sewing_line,
                    buyer,
                    kpno,
                    styleno,
                    color,
                    id,
                    smv,
                    man_power_ori,
                    man_power,
                    jam_kerja_awal,
                    istirahat,
                    jam_akhir_input_line,
                    jam_kerja_act_line,
                    target,
                    tot_output,
                    tot_rfts,
                    tot_output_line,
                    curr,
                    cm_price,
                    earning,
                    kurs_tengah,
                    tot_earning_rupiah,
                    mins_avail,
                    mins_prod,
                    eff_line,
                    jam_kerja_act,
                    rfts
                FROM mgt_rep_tmp_earn
                WHERE tgl_trans >= '$tgl_awal_n'
                AND tgl_trans <= '$tgl_akhir_n'
                ORDER BY tgl_trans ASC, sewing_line ASC, kpno ASC
            ";
        }

        return $sql;
    }

    /**
     * Data dashboard efficiency: sumber sama dengan report-efficiency-new,
     * dikirim ringkas berupa array sesuai urutan COLS di view dashboard:
     * plan, trans, line, ws, buyer, style, smv, mp, avail, target, output, cur, cm, earn, prod, rft, jam, kurs, color
     */
    public function dashboardData(Request $request)
    {
        $request->validate([
            'tgl_awal' => 'required|date_format:Y-m-d',
            'tgl_akhir' => 'required|date_format:Y-m-d|after_or_equal:tgl_awal',
        ]);

        $rows = DB::connection('mysql_sb')->select(
            $this->buildEfficiencySql($request->tgl_awal, $request->tgl_akhir)
        );

        $num = function ($v) {
            return $v === null || $v === '' ? 0 : (float) $v;
        };

        $data = array_map(function ($r) use ($num) {
            $trans = substr((string) $r->tgl_trans, 0, 10);
            $plan = $trans;
            if (!empty($r->tgl_plan_fix)) {
                try {
                    $plan = Carbon::createFromFormat('d-M-Y', $r->tgl_plan_fix)->format('Y-m-d');
                } catch (\Exception $e) {
                    $plan = $trans;
                }
            }

            return [
                $plan,
                $trans,
                (string) $r->sewing_line,
                (string) $r->kpno,
                (string) $r->buyer,
                (string) $r->styleno,
                $num($r->smv),
                $num($r->man_power),
                $num($r->mins_avail),
                $num($r->target),
                $num($r->tot_output),
                (string) $r->curr,
                $num($r->cm_price),
                $num($r->tot_earning_rupiah),
                $num($r->mins_prod),
                $num($r->rfts),
                $num($r->jam_kerja_act),
                $num($r->kurs_tengah),
                (string) $r->color,
            ];
        }, $rows);

        return response()->json([
            'data' => $data,
            'ws' => $this->dashboardWsInfo(array_column($data, 3), $request->tgl_awal),
        ]);
    }

    /**
     * Info per WS untuk Rekap output per WS:
     * - order: qty SO ERP = SUM(so_det.qty), so_det & so tidak cancel
     * - prev : output sewing sebelum periode = COUNT(output_rfts) dengan updated_at < tgl_awal
     *          (cara hitung sama dengan tot_output di report efficiency)
     * - first/last: tanggal output sewing pertama & terakhir WS sepanjang waktu
     */
    private function dashboardWsInfo(array $kpnos, $tglAwal)
    {
        $kpnos = array_values(array_unique(array_filter($kpnos)));
        if (!$kpnos) {
            return (object) [];
        }

        $in = implode(',', array_fill(0, count($kpnos), '?'));

        $order = DB::connection('mysql_sb')->select("
            SELECT ac.kpno, SUM(sd.qty) qty
            FROM act_costing ac
            INNER JOIN so ON so.id_cost = ac.id
            INNER JOIN so_det sd ON sd.id_so = so.id
            WHERE ac.kpno IN ($in)
            AND sd.cancel = 'N' AND so.cancel_h = 'N'
            GROUP BY ac.kpno
        ", $kpnos);

        // prev + tanggal output pertama/terakhir WS sepanjang waktu (tidak ikut filter periode)
        $prev = DB::connection('mysql_sb')->select("
            SELECT ac.kpno,
                SUM(o.updated_at < ?) qty,
                DATE(MIN(o.updated_at)) first_out,
                DATE(MAX(o.updated_at)) last_out
            FROM output_rfts o
            INNER JOIN so_det sd ON o.so_det_id = sd.id
            INNER JOIN so ON sd.id_so = so.id
            INNER JOIN act_costing ac ON so.id_cost = ac.id
            WHERE ac.kpno IN ($in)
            GROUP BY ac.kpno
        ", array_merge([$tglAwal . ' 00:00:00'], $kpnos));

        $info = [];
        foreach ($kpnos as $k) {
            $info[$k] = ['order' => 0, 'prev' => 0, 'first' => null, 'last' => null];
        }
        foreach ($order as $r) {
            $info[$r->kpno]['order'] = (float) $r->qty;
        }
        foreach ($prev as $r) {
            $info[$r->kpno]['prev'] = (int) $r->qty;
            $info[$r->kpno]['first'] = $r->first_out;
            $info[$r->kpno]['last'] = $r->last_out;
        }

        return $info;
    }

    /**
     * Rincian output per WS · color · size untuk popup line di Peta Efisiensi Line.
     * Sumber sama dengan tot_output report efficiency: COUNT(output_rfts) per tanggal updated_at,
     * line = userpassword.username via user_sb_wip.line_id; color & size dari so_det.
     */
    public function dashboardLineDetail(Request $request)
    {
        $request->validate([
            'line' => 'required|string',
            'tgl' => 'required|date_format:Y-m-d',
        ]);

        $rows = DB::connection('mysql_sb')->select("
            SELECT ac.kpno ws, sd.color, sd.size, COUNT(o.so_det_id) qty, MIN(msn.urutan) urutan
            FROM output_rfts o
            LEFT JOIN user_sb_wip u ON u.id = o.created_by
            LEFT JOIN userpassword up ON up.line_id = u.line_id
            INNER JOIN so_det sd ON o.so_det_id = sd.id
            INNER JOIN so ON sd.id_so = so.id
            INNER JOIN act_costing ac ON so.id_cost = ac.id
            LEFT JOIN (
                SELECT size, MIN(urutan) urutan FROM master_size_new GROUP BY size
            ) msn ON msn.size = sd.size
            WHERE o.updated_at >= ? AND o.updated_at <= ?
            AND up.username = ?
            GROUP BY ac.kpno, sd.color, sd.size
            ORDER BY ac.kpno, sd.color, urutan IS NULL, urutan, sd.size
        ", [$request->tgl . ' 00:00:00', $request->tgl . ' 23:59:59', $request->line]);

        return response()->json([
            'data' => array_map(function ($r) {
                return [
                    'ws' => (string) $r->ws,
                    'color' => (string) $r->color,
                    'size' => (string) $r->size,
                    'qty' => (int) $r->qty,
                ];
            }, $rows),
        ]);
    }

    /**
     * Perubahan CM price untuk ticker dashboard (sumber sama dengan /laporan/IE_lap_recap_cm_price).
     * act_costing_mfg_log menyimpan harga LAMA (snapshot sebelum update) + created_at waktu perubahan.
     * Urutan harga per WS: log1.price -> log2.price -> ... -> act_costing_mfg.price (harga sekarang).
     * Yang dikirim: WS (ada di master_plan) yang CM price-nya berubah di 7 hari s/d tgl_akhir, beserta riwayat lengkapnya.
     * jenis_rate: J = USD, B = Rupiah.
     */
    public function dashboardCm(Request $request)
    {
        $request->validate([
            'tgl_akhir' => 'required|date_format:Y-m-d',
        ]);

        $end = $request->tgl_akhir;
        $start = date('Y-m-d', strtotime($end . ' -6 day'));

        $logs = DB::connection('mysql_sb')->select("
            SELECT l.id_act_cost, l.price, l.jenis_rate, l.created_at
            FROM act_costing_mfg_log l
            WHERE l.id_item = '8'
            AND l.id_act_cost IN (
                SELECT DISTINCT id_act_cost FROM act_costing_mfg_log
                WHERE id_item = '8' AND created_at >= ? AND created_at <= ?
            )
            AND l.id_act_cost IN (
                SELECT id_ws FROM master_plan WHERE cancel = 'N' AND id_ws IS NOT NULL GROUP BY id_ws
            )
            ORDER BY l.id_act_cost ASC, l.created_at ASC
        ", [$start . ' 00:00:00', $end . ' 23:59:59']);

        if (!$logs) {
            return response()->json(['data' => []]);
        }

        $ids = array_values(array_unique(array_map(function ($l) {
            return $l->id_act_cost;
        }, $logs)));

        $current = collect(DB::connection('mysql_sb')->select("
            SELECT acm.id_act_cost, acm.price, acm.jenis_rate, ac.kpno, ac.styleno, ms.supplier buyer
            FROM act_costing_mfg acm
            INNER JOIN act_costing ac ON ac.id = acm.id_act_cost
            INNER JOIN mastersupplier ms ON ac.id_buyer = ms.Id_Supplier
            WHERE acm.id_item = '8'
            AND acm.id_act_cost IN (" . implode(',', array_fill(0, count($ids), '?')) . ")
        ", $ids))->keyBy('id_act_cost');

        $cur = function ($jenisRate) {
            return $jenisRate === 'B' ? 'IDR' : 'USD';
        };

        $data = [];
        foreach (collect($logs)->groupBy('id_act_cost') as $id => $rows) {
            $now = $current->get($id);
            if (!$now) {
                continue;
            }

            $rows = $rows->values();
            // harga setelah perubahan ke-i = harga log berikutnya, atau harga sekarang untuk log terakhir
            $steps = [['d' => '', 'cm' => (float) $rows[0]->price, 'cur' => $cur($rows[0]->jenis_rate)]];
            foreach ($rows as $i => $log) {
                $next = $rows[$i + 1] ?? $now;
                $last = $steps[count($steps) - 1];
                if (abs((float) $next->price - $last['cm']) > 0.000001) {
                    $steps[] = [
                        'd' => substr((string) $log->created_at, 0, 10),
                        'cm' => (float) $next->price,
                        'cur' => $cur($next->jenis_rate),
                    ];
                }
            }

            $inWindow = collect($steps)->slice(1)->contains(function ($s) use ($start, $end) {
                return $s['d'] >= $start && $s['d'] <= $end;
            });
            if (!$inWindow) {
                continue;
            }

            $data[] = [
                'ws' => (string) $now->kpno,
                'style' => (string) $now->styleno,
                'buyer' => (string) $now->buyer,
                'steps' => $steps,
            ];
        }

        return response()->json(['data' => $data]);
    }

    public function dashboard(Request $request)
    {
        $user = Auth::user()->name;

        $data_buyer = DB::connection('mysql_sb')->select("SELECT supplier isi, supplier tampil from signalbit_erp.so
                                inner join signalbit_erp.act_costing ac on so.id_cost = ac.id
                                inner join signalbit_erp.mastersupplier ms on ac.id_buyer = ms.Id_Supplier
                                where so_date >= '2024-05-01' and ac.status = 'CONFIRM'
                                GROUP BY supplier
                                order by supplier asc");

        $data_line = array_map(function ($r) {
            return (object) [
                'isi' => (string) $r->username,
                'tampil' => (string) $r->username,
            ];
        }, DB::connection('mysql_sb')->select("SELECT username FROM userpassword WHERE Groupp = 'SEWING' AND username LIKE 'line\\_%' ORDER BY username ASC"));

        return view(
            'sewing.report.report_dashboard_efficiency',
            [
                'page' => 'dashboard-sewing-eff',
                "subPageGroup" => "sewing-report",
                "subPage" => "reportDashboardEfficiency",
                "user" => $user,
                "data_buyer" => $data_buyer,
                "data_line" => $data_line,
                "containerFluid" => true
            ]
        );
    }

    // public function export_excel_rep_eff_new(Request $request)
    // {
    //     $user = Auth::user()->name;
    //     return Excel::download(new Report_eff_new_export($request->tgl_awal, $request->tgl_akhir), 'Laporan_Tracking.xlsx');
    // }

    public function export_excel_rep_eff_new(Request $request)
    {
        $tgl_skrg = date('Y-m-d');
        $tgl_awal_n = $request->tgl_awal;
        $tgl_akhir_n = $request->tgl_akhir;
        $start_date = $tgl_awal_n . ' 00:00:00';
        $end_date = $tgl_akhir_n . ' 23:59:59';

        $selisih_hari = Carbon::parse($tgl_akhir_n)->diffInDays(now());

        if ($selisih_hari < 30) {
            $realtimeStartDate = date('Y-m-d', strtotime($end_date . ' -3 day'));
            $queryTemp = "";
    
            if ($start_date < $realtimeStartDate) {
                $tempEndDate = date('Y-m-d', strtotime($realtimeStartDate . ' -1 day'));
    
                $queryTemp = "
                    SELECT
                        tgl_trans,
                        concat((DATE_FORMAT(tgl_trans, '%d')), '-', left(DATE_FORMAT(tgl_trans, '%M'),3), '-', DATE_FORMAT(tgl_trans, '%Y')) tgl_trans_fix,
                        concat((DATE_FORMAT(tgl_plan, '%d')), '-', left(DATE_FORMAT(tgl_plan, '%M'),3), '-', DATE_FORMAT(tgl_plan, '%Y')) tgl_plan_fix,
                        sewing_line,
                        buyer,
                        kpno,
                        styleno,
                        color,
                        id,
                        smv,
                        man_power_ori,
                        man_power,
                        jam_kerja_awal,
                        istirahat,
                        jam_akhir_input_line,
                        jam_kerja_act_line,
                        target,
                        tot_output,
                        tot_rfts,
                        tot_output_line,
                        curr,
                        cm_price,
                        earning,
                        kurs_tengah,
                        tot_earning_rupiah,
                        mins_avail,
                        mins_prod,
                        eff_line,
                        jam_kerja_act,
                        rfts
                    FROM mgt_rep_tmp_earn
                    WHERE tgl_trans >= '$start_date'
                    AND tgl_trans <= '$tempEndDate'
                ";
            }
    
    
            $realStart = $start_date >= $realtimeStartDate . ' 00:00:00'
                ? $start_date
                : $realtimeStartDate . ' 00:00:00';
    
            $queryRealtime = "
                SELECT
                    a.tgl_trans,
                    concat((DATE_FORMAT(a.tgl_trans, '%d')), '-',left(DATE_FORMAT(a.tgl_trans, '%M'),3),'-',DATE_FORMAT(a.tgl_trans, '%Y')) tgl_trans_fix,
                    concat((DATE_FORMAT(mp.tgl_plan, '%d')), '-',left(DATE_FORMAT(mp.tgl_plan, '%M'),3),'-',DATE_FORMAT(mp.tgl_plan, '%Y')) tgl_plan_fix,
                    ul.username sewing_line,
                    ms.supplier buyer,
                    ac.kpno,
                    ac.styleno,
                    mp.color,
                    mp.id,
                    mp.smv,
                    mp.man_power man_power_ori,
                    cmp.man_power,
                    mp.jam_kerja_awal,
                    istirahat,
                    op.jam_akhir_input_line,
    
                    round(
                        TIME_TO_SEC(
                            TIMEDIFF(
                                TIMEDIFF(jam_akhir_input_line, istirahat),
                                mp.jam_kerja_awal
                            )
                        ) / 3600,2
                    ) AS jam_kerja_act_line,
    
                    round(
                        (
                            (
                                (
                                    (sum(a.tot_output) / op.tot_output_line)
                                    *
                                    (
                                        TIME_TO_SEC(
                                            TIMEDIFF(
                                                TIMEDIFF(jam_akhir_input_line, istirahat),
                                                mp.jam_kerja_awal
                                            )
                                        ) / 3600
                                    )
                                ) * 60
                            ) * cmp.man_power
                        ) / mp.smv
                    ) target,
    
                    sum(a.tot_output) tot_output,
                    sum(d_rfts.tot_rfts) tot_rfts,
                    op.tot_output_line,
                    ac.curr,
                    acm.price AS cm_price,
                    ROUND(
                        SUM(a.tot_output) * acm.price
                    , 2) AS earning,
                    COALESCE(mr.kurs_tengah,mkb.kurs_tengah) kurs_tengah,
                    ROUND(
                        SUM(a.tot_output) * CASE
                            WHEN acm.jenis_rate = 'B'
                                THEN acm.price
                            ELSE
                                acm.price * COALESCE(mr.kurs_tengah,mkb.kurs_tengah)
                        END
                    , 2) tot_earning_rupiah,
                    round(
                        (
                            cmp.man_power *
                            (sum(a.tot_output) / op.tot_output_line) *
                            (
                                TIME_TO_SEC(
                                    TIMEDIFF(
                                        TIMEDIFF(jam_akhir_input_line, istirahat),
                                        mp.jam_kerja_awal
                                    )
                                ) / 3600
                            ) * 60
                        ),2
                    ) mins_avail,
                    round(sum(a.tot_output) * mp.smv,2) mins_prod,
                    round(
                        (
                            (
                                (sum(a.tot_output) * mp.smv)
                                /
                                (
                                    (
                                        cmp.man_power *
                                        (sum(a.tot_output) / op.tot_output_line) *
                                        (
                                            TIME_TO_SEC(
                                                TIMEDIFF(
                                                    TIMEDIFF(jam_akhir_input_line, istirahat),
                                                    mp.jam_kerja_awal
                                                )
                                            ) / 3600
                                        ) * 60
                                    )
                                )
                            ) * 100
                        ),2
                    ) eff_line,
                    round(
                        (
                            (sum(a.tot_output) / op.tot_output_line)
                            *
                            (
                                TIME_TO_SEC(
                                    TIMEDIFF(
                                        TIMEDIFF(jam_akhir_input_line, istirahat),
                                        mp.jam_kerja_awal
                                    )
                                ) / 3600
                            )
                        ),2
                    ) jam_kerja_act,
                    round((sum(d_rfts.tot_rfts) / sum(a.tot_output)) * 100,2) rfts
                from
                (
                    select
                        date(a.updated_at) tgl_trans,
                        so_det_id,
                        master_plan_id,
                        count(so_det_id) tot_output,
                        time(max(a.updated_at)) jam_akhir_input,
                        userpassword.username
    
                    from output_rfts a
    
                    left join user_sb_wip
                        on user_sb_wip.id = a.created_by
    
                    left join userpassword
                        on userpassword.line_id = user_sb_wip.line_id
    
                    where a.updated_at >= '$realStart'
                    and a.updated_at <= '$end_date'
    
                    group by master_plan_id, userpassword.username, date(a.updated_at)
    
                ) a
    
                inner join so_det sd on a.so_det_id = sd.id
                inner join so on sd.id_so = so.id
                inner join act_costing ac on so.id_cost = ac.id
                inner join userpassword ul on ul.username = a.username
                inner join master_plan mp on a.master_plan_id = mp.id
                inner join mastersupplier ms on ac.id_buyer = ms.Id_Supplier
    
                left join (
                    select
                        date(output_rfts.updated_at) tgl_trans_line,
                        max(time(output_rfts.updated_at)) jam_akhir_input_line,
                        count(output_rfts.so_det_id) tot_output_line,
    
                        case
                            when time(max(output_rfts.updated_at)) >= '12:00:00'
                            and time(max(output_rfts.updated_at)) <= '18:44:59'
                            THEN '01:00:00'
    
                            when time(max(output_rfts.updated_at)) <= '12:00:00'
                            THEN '00:00:00'
    
                            when time(max(output_rfts.updated_at)) >= '18:45:00'
                            THEN '01:30:00'
                        END as istirahat,
    
                        userpassword.username
    
                    from output_rfts
    
                    left join user_sb_wip
                        on user_sb_wip.id = output_rfts.created_by
    
                    left join userpassword
                        on userpassword.line_id = user_sb_wip.line_id
    
                    where output_rfts.updated_at >= '$realStart'
                    and output_rfts.updated_at <= '$end_date'
    
                    group by userpassword.username, date(output_rfts.updated_at)
    
                ) op
                on a.tgl_trans = op.tgl_trans_line
                and ul.username = op.username
    
                left join (
                    select * from act_costing_mfg where id_item = '8' group by id_act_cost
                ) acm on ac.id = acm.id_act_cost
                left join (
                    select * from masterrate where  curr='USD' and v_codecurr IN('COSTING3','COSTING6','COSTING8','COSTING12') group by tanggal
                ) konv_sb on ac.deldate = konv_sb.tanggal
                left join (
                    select * from masterrate where  curr='USD' and v_codecurr IN('COSTING3','COSTING6','COSTING8','COSTING12') group by tanggal ORDER BY tanggal DESC limit 1
                ) last_konv_sb on ac.deldate >= last_konv_sb.tanggal
                left join (
                    SELECT
                            master_plan_id,
                            tgl_trans_rfts,
                            sum(tot_rfts)tot_rfts
                    from
                    (
                            select
                            date(a.updated_at)tgl_trans_rfts,
                            master_plan_id,
                            count(so_det_id) tot_rfts,
                            userpassword.username
                            from output_rfts a
                            left join user_sb_wip on user_sb_wip.id = a.created_by
                            left join userpassword on userpassword.line_id = user_sb_wip.line_id
                            where a.updated_at >= '$start_date' and a.updated_at <= '$end_date' and status = 'NORMAL'
                            group by master_plan_id, userpassword.username, date(a.updated_at)
                    ) a
                    inner join master_plan mp on a.master_plan_id = mp.id
                    group by tgl_trans_rfts, master_plan_id
                ) d_rfts on a.tgl_trans = d_rfts.tgl_trans_rfts and a.master_plan_id = d_rfts.master_plan_id
                left join
                (
                    select min(id), man_power, sewing_line, tgl_plan from master_plan
                    where tgl_plan >= '$tgl_awal_n' and  tgl_plan <= '$tgl_akhir_n' and cancel = 'N'
                    group by sewing_line, tgl_plan
                ) cmp on a.tgl_trans = cmp.tgl_plan and ul.username = cmp.sewing_line
    
                -- Kurs join for pre-MySQL 8
                LEFT JOIN (
                    SELECT x.tgl_trans, x.max_kurs_date, k.kurs_tengah
                    FROM (
                            SELECT a_dates.tgl_trans, MAX(mkb.tanggal_kurs_bi) AS max_kurs_date
                            FROM (
                                    SELECT DISTINCT date(updated_at) AS tgl_trans
                                    FROM output_rfts
                                    WHERE updated_at >= '$start_date' AND updated_at <= '$end_date'
                            ) a_dates
                            JOIN master_kurs_bi mkb
                            ON mkb.tanggal_kurs_bi <= a_dates.tgl_trans
                            GROUP BY a_dates.tgl_trans
                    ) x
                    JOIN master_kurs_bi k
                    ON k.tanggal_kurs_bi = x.max_kurs_date
                ) mkb ON a.tgl_trans = mkb.tgl_trans
    
                LEFT JOIN (
                    SELECT x.tgl_trans, x.max_kurs_date, k.rate as kurs_tengah
                    FROM (
                        SELECT a_dates.tgl_trans, MAX(mr.tanggal) AS max_kurs_date
                        FROM (
                            SELECT DISTINCT date(updated_at) AS tgl_trans
                            FROM output_rfts
                            WHERE updated_at >= '$start_date' AND updated_at <= '$end_date'
                        ) a_dates
                        JOIN masterrate mr
                        ON mr.tanggal <= a_dates.tgl_trans
                        GROUP BY a_dates.tgl_trans
                    ) x
                    JOIN masterrate k
                    ON k.tanggal = x.max_kurs_date
                    WHERE k.v_codecurr = 'HARIAN'
                ) mr ON a.tgl_trans = mr.tgl_trans
    
                group by
                    ul.username,
                    ac.kpno,
                    ac.Styleno,
                    a.tgl_trans
            ";
    
            if ($queryTemp != "") {
    
                $sql = "
                    $queryTemp
                    UNION ALL
                    $queryRealtime
                    ORDER BY tgl_trans ASC, sewing_line ASC, kpno ASC
                ";
            } else {
    
                $sql = "
                    $queryRealtime
                    ORDER BY tgl_trans ASC, sewing_line ASC, kpno ASC
                ";
            }

        }else{
            $sql = "
                SELECT
                    tgl_trans,
                    concat((DATE_FORMAT(tgl_trans, '%d')), '-', left(DATE_FORMAT(tgl_trans, '%M'),3), '-', DATE_FORMAT(tgl_trans, '%Y')) tgl_trans_fix,
                    concat((DATE_FORMAT(tgl_plan, '%d')), '-', left(DATE_FORMAT(tgl_plan, '%M'),3), '-', DATE_FORMAT(tgl_plan, '%Y')) tgl_plan_fix,
                    sewing_line,
                    buyer,
                    kpno,
                    styleno,
                    color,
                    id,
                    smv,
                    man_power_ori,
                    man_power,
                    jam_kerja_awal,
                    istirahat,
                    jam_akhir_input_line,
                    jam_kerja_act_line,
                    target,
                    tot_output,
                    tot_rfts,
                    tot_output_line,
                    curr,
                    cm_price,
                    earning,
                    kurs_tengah,
                    tot_earning_rupiah,
                    mins_avail,
                    mins_prod,
                    eff_line,
                    jam_kerja_act,
                    rfts
                FROM mgt_rep_tmp_earn
                WHERE tgl_trans >= '$tgl_awal_n'
                AND tgl_trans <= '$tgl_akhir_n'
                ORDER BY tgl_trans ASC, sewing_line ASC, kpno ASC
            ";
        }


        $data = DB::connection('mysql_sb')->select($sql);

        $totalManPower = collect($data)->groupBy('sewing_line')->flatMap(function ($group) {

            return $group->pluck('man_power')->unique();
        })->sum();

        // $totalManPower = collect($data)->sum('man_power');
        $totalTarget = collect($data)->sum('target');
        $totalOutput = collect($data)->sum('tot_output');
        $totalMinsAvail = collect($data)->sum('mins_avail');
        $totalEarningRupiah = collect($data)->sum('tot_earning_rupiah');
        $formattedEarningRupiah = 'Rp ' . number_format($totalEarningRupiah, 2, ',', '.');
        $totalMinsProd = collect($data)->sum('mins_prod');

        $fileName = 'report-efficiency';

        $excel = FastExcel::create($fileName);

        $sheet = $excel->sheet();

        $sheet->writeRow(
            ['Report Efficiency'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
            ]
        );

        $sheet->writeRow(
            ['Periode ' . $tgl_awal_n . ' s/d ' . $tgl_akhir_n],
            [
                'font-size' => 12,
            ]
        );

        $sheet->writeRow(['']);

        $headerTop = [
            '',
            '',
            '',
            '',
            '',
            '',
            'Jumlah',
            $totalManPower,
            $totalMinsAvail,
            $totalTarget,
            $totalOutput,
            '',
            '',
            '',
            '',
            $formattedEarningRupiah,
            $totalMinsProd,
            '',
            '',
            ''
        ];

        $sheet->writeRow(
            $headerTop,
            [
                'font-style' => 'bold',
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->mergeCells('A4:F4');
        $sheet->mergeCells('L4:O4');
        $sheet->mergeCells('R4:T4');

        $header = [
            'Tgl. Plan',
            'Tgl. Trans',
            'Line',
            'WS',
            'Buyer',
            'Style',
            'SMV',
            'MP',
            'Mins Avail',
            'Target',
            'Output',
            'Currency',
            'CM Price',
            'Earning',
            'Kurs Tengah BI',
            'Earning Rupiah',
            'Mins. Prod',
            'Efficiency',
            'RFT',
            'Jam Kerja Aktual',
        ];

        $sheet->writeRow(
            $header,
            [
                'font-style' => 'bold',
                'border'     => 'thin',
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->setCellStyle('A5:T5', [
            'fill' => '#ADD8E6',
        ]);

        foreach ($data as $row) {

            $rows = [
                $row->tgl_plan_fix ?? '',
                $row->tgl_trans_fix ?? '',
                $row->sewing_line ?? '',
                $row->kpno ?? '',
                $row->buyer ?? '',
                $row->styleno ?? '',

                (float) ($row->smv ?? 0),
                (float) ($row->man_power ?? 0),
                (float) ($row->mins_avail ?? 0),
                (float) ($row->target ?? 0),
                (float) ($row->tot_output ?? 0),

                $row->curr ?? '',

                (float) ($row->cm_price ?? 0),
                (float) ($row->earning ?? 0),
                (float) ($row->kurs_tengah ?? 0),
                (float) ($row->tot_earning_rupiah ?? 0),
                (float) ($row->mins_prod ?? 0),
                (float) ($row->eff_line ?? 0),
                (float) ($row->rfts ?? 0),
                (float) ($row->jam_kerja_act ?? 0),
            ];

            $sheet->writeRow(
                $rows,
                [
                    'border' => 'thin',
                ],
                [
                    'D' => ['format' => '@'],
                ]
            );
        }

        foreach (range('A', 'T') as $col) {
            $sheet->setColWidth($col, 20);
        }

        return $excel->download();
    }
}
