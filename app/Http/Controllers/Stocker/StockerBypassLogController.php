<?php

namespace App\Http\Controllers\Stocker;

use App\Http\Controllers\Controller;
use App\Models\Stocker\Stocker;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use DB;

// Riwayat print stocker yang bypass stock part complement (stocker_input_bypass_log)
class StockerBypassLogController extends Controller
{
    // Kolom tabel & export (kolom => header)
    private $columns = [
        'tanggal' => 'Tanggal',
        'no_form' => 'No. Form',
        'no_cut' => 'No. Cut',
        'ws' => 'WS',
        'style' => 'Style',
        'color' => 'Color',
        'size' => 'Size',
        'panel' => 'Panel',
        'part' => 'Part',
        'group_stocker' => 'Group Stocker',
        'ratio' => 'Ratio',
        'range_stocker' => 'Range',
        'stocker' => 'Stocker',
        'notes' => 'Notes',
        'created_by_username' => 'User',
    ];

    private function bypassLogQuery($dateFrom, $dateTo)
    {
        $logs = DB::table("stocker_input_bypass_log")->
            selectRaw("
                stocker_input_bypass_log.id,
                stocker_input_bypass_log.created_at tanggal,
                form_cut_input.no_form,
                form_cut_input.id form_cut_id,
                form_cut_input.no_cut,
                master_sb_ws.ws,
                master_sb_ws.styleno style,
                master_sb_ws.color,
                master_sb_ws.size,
                part.panel,
                master_part.nama_part part,
                stocker_input_bypass_log.group_stocker,
                stocker_input_bypass_log.ratio,
                CONCAT(stocker_input_bypass_log.range_awal, ' - ', stocker_input_bypass_log.range_akhir) range_stocker,
                stocker_input_bypass_log.stocker_ids,
                stocker_input_bypass_log.notes,
                stocker_input_bypass_log.created_by_username
            ")->
            leftJoin("form_cut_input", "form_cut_input.id", "=", "stocker_input_bypass_log.form_cut_id")->
            leftJoin("master_sb_ws", "master_sb_ws.id_so_det", "=", "stocker_input_bypass_log.so_det_id")->
            leftJoin("part_detail", "part_detail.id", "=", "stocker_input_bypass_log.part_detail_id")->
            leftJoin("part", "part.id", "=", "part_detail.part_id")->
            leftJoin("master_part", "master_part.id", "=", "part_detail.master_part_id")->
            whereBetween("stocker_input_bypass_log.created_at", [$dateFrom." 00:00:00", $dateTo." 23:59:59"]);

        // Dibungkus supaya search & filter bisa langsung pakai nama kolom hasil
        return DB::query()->fromSub($logs, "bypass_log")->orderBy("tanggal", "desc");
    }

    // stocker_ids (id stocker_input dipisah koma) => kode stocker
    private function stockerCodes($stockerIds)
    {
        $ids = collect($stockerIds)->
            flatMap(fn ($value) => explode(",", (string) $value))->
            map(fn ($id) => trim($id))->
            filter()->
            unique()->
            values();

        if ($ids->count() < 1) {
            return collect();
        }

        return Stocker::whereIn("id", $ids)->pluck("id_qr_stocker", "id");
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $dateFrom = $request->dateFrom ?? date("Y-m-d");
            $dateTo = $request->dateTo ?? date("Y-m-d");

            $dataTable = DataTables::query($this->bypassLogQuery($dateFrom, $dateTo));

            // Search per kolom langsung ke kolom hasil query
            foreach (array_keys($this->columns) as $column) {
                if ($column == "stocker") {
                    continue;
                }

                $dataTable->filterColumn($column, function ($query, $keyword) use ($column) {
                    $query->whereRaw("CAST(`$column` AS CHAR) LIKE ?", ['%' . $keyword . '%']);
                });
            }

            return $dataTable->
                addColumn("stocker", function ($row) {
                    return $this->stockerCodes([$row->stocker_ids])->implode(", ");
                })->
                toJson();
        }

        return view("stocker.bypass-log.index", ["page" => "dashboard-stocker", "subPageGroup" => "proses-stocker", "subPage" => "stocker-bypass-log"]);
    }

    public function export(Request $request)
    {
        $dateFrom = $request->dateFrom ?? date("Y-m-d");
        $dateTo = $request->dateTo ?? date("Y-m-d");

        $query = $this->bypassLogQuery($dateFrom, $dateTo);

        // Filter keyword (search global tabel)
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $columns = array_diff(array_keys($this->columns), ["stocker"]);

            $query->where(function ($q) use ($keyword, $columns) {
                foreach ($columns as $column) {
                    $q->orWhereRaw("CAST(`$column` AS CHAR) LIKE ?", ['%' . $keyword . '%']);
                }
            });
        }

        $data = $query->get();
        $stockerCodes = $this->stockerCodes($data->pluck("stocker_ids"));

        $excel = FastExcel::create('report-stocker-bypass-log.xlsx');
        $sheet = $excel->sheet();

        $sheet->writeRow(['Report Stocker Bypass Log'], ['font-style' => 'bold', 'font-size' => 14]);
        $sheet->writeRow(['Periode ' . $dateFrom . ' s/d ' . $dateTo], ['font-size' => 12]);
        $sheet->writeRow(['']);

        $sheet->writeRow(array_values($this->columns), ['font-style' => 'bold', 'border' => 'thin']);

        foreach ($data as $row) {
            $rows = [];
            foreach (array_keys($this->columns) as $column) {
                if ($column == "stocker") {
                    $rows[] = collect(explode(",", (string) $row->stocker_ids))->map(fn ($id) => $stockerCodes[trim($id)] ?? null)->filter()->implode(", ");
                } else {
                    $rows[] = (string) ($row->$column ?? '');
                }
            }

            $sheet->writeRow($rows, ['border' => 'thin']);
        }

        for ($i = 0; $i < count($this->columns); $i++) {
            $sheet->setColWidth(chr(65 + $i), 18);
        }

        return $excel->download();
    }
}
