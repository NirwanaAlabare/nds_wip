<?php

namespace App\Services\ReportBc;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use \avadim\FastExcelLaravel\Excel as FastExcel;

class PengeluaranService
{

    public function __construct()
    {
    }

    // public function getDataRekap($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang)
    // {
    //     $dateField = 'a.bppbdate';
    //     $mysql_sb = DB::connection('mysql_sb');

    //     $wsExpr = "(SELECT sub_ac.kpno
    //                 FROM so_det sub_sd
    //                 LEFT JOIN so sub_so ON sub_sd.id_so = sub_so.id
    //                 LEFT JOIN act_costing sub_ac ON sub_so.id_cost = sub_ac.id
    //                 WHERE sub_sd.id = a.id_so_det LIMIT 1)";

    //     $selectData = fn ($kodeBrgExpr, $itemdescExpr, $idContentsExpr, $matclassExpr, $wsValueExpr) => [
    //         DB::raw("a.jenis_dok as jenis_dokumen"),
    //         DB::raw("LPAD(a.bcno, 6, '0') as bcno"),
    //         'a.bcdate',
    //         DB::raw("IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no"),
    //         'a.bppbdate',
    //         'd.supplier',
    //         DB::raw("$kodeBrgExpr as kode_brg"),
    //         DB::raw("$itemdescExpr as itemdesc"),
    //         'a.unit',
    //         DB::raw("SUM(a.qty) as qty"),
    //         DB::raw("IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr"),
    //         DB::raw("ROUND(SUM(a.qty * a.price)), 2) as nilai_barang"),
    //         DB::raw("$idContentsExpr as id_contents"),
    //         DB::raw("$matclassExpr as matclass"),
    //         DB::raw("$wsValueExpr as ws")
    //     ];

    //     $rateSubQuery = $mysql_sb->table('masterrate')
    //         ->select('tanggal', 'curr', 'rate')
    //         ->whereRaw("TRIM(UPPER(v_codecurr)) = 'PAJAK'")
    //         ->groupBy('tanggal', 'curr');

    //     $kategori = strtolower($kategoriBarang);
    //     $result = collect();

    //     if (in_array($kategori, ['all', 'barang_jadi', 'barang jadi'])) {
    //         $queryBarangJadi = $mysql_sb->table('bppb as a')
    //             ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
    //             ->join('so_det as sd', 'a.id_so_det', '=', 'sd.id')
    //             ->join('so as so', 'sd.id_so', '=', 'so.id')
    //             ->join('act_costing as ac', 'so.id_cost', '=', 'ac.id')
    //             ->leftJoin('laravel_nds.master_sb_ws as msw', 'a.id_so_det', '=', 'msw.id_so_det')
    //             ->whereIn('a.jenis_dok', ['BC 3.0', 'BC 2.6.1', 'BC 2.6.2', 'BC 2.7', 'BC 3.3', 'BC 4.1', 'INHOUSE', 'BC 2.5'])
    //             ->where(function ($query) {
    //                 $query->where('a.jenis_dok', '!=', 'BC 2.7')
    //                     ->orWhereNotIn('a.tujuan', ['DIKEMBALIKAN', 'DISUBKONTRAKKAN']);
    //             })
    //             ->whereRaw("IFNULL(d.supplier, '') != 'BARANG JADI STOCK'")
    //             ->where('a.bppbno_int', 'LIKE', 'FG%')
    //             ->where('a.cancel', 'N')
    //             ->where('so.cancel_h', 'N')
    //             ->where('ac.aktif', 'Y')
    //             ->whereBetween($dateField, [$fromDate, $toDate])
    //             ->select($selectData(
    //                 "msw.styleno",
    //                 "msw.product_item",
    //                 "a.id_item",
    //                 "'BARANG JADI'",
    //                 "IFNULL(msw.ws, ac.kpno)"
    //             ))
    //             ->groupBy('a.bcno', 'a.bppbno', 'a.id_item', 'a.price', 'a.jenis_dok', 'a.remark', 'a.tujuan');

    //         $barangJadiDetail = $mysql_sb->table(DB::raw("({$queryBarangJadi->toSql()}) as a"))
    //             ->mergeBindings($queryBarangJadi)
    //             ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
    //                 $join->on('mr.tanggal', '=', 'a.bcdate')
    //                     ->on('mr.curr', '=', 'a.curr');
    //             })
    //             ->select(
    //                 DB::raw("'' as kode_kantor"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.jenis_dokumen ORDER BY a.jenis_dokumen SEPARATOR ', ') as jenis_dokumen"),
    //                 DB::raw("MAX(a.ws) as ws"),
    //                 DB::raw("MAX(a.matclass) as kategori_barang"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.bcno ORDER BY a.bcno SEPARATOR ', ') as nomor_daftar"),
    //                 DB::raw("MIN(a.bcdate) as tanggal_daftar"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.trans_no ORDER BY a.trans_no SEPARATOR ', ') as nomor_bpb"),
    //                 DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
    //                 'a.id_contents as id_item',
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as uraian_barang"),
    //                 DB::raw("MAX(a.unit) as jenis_satuan"),
    //                 DB::raw("SUM(a.qty) as jumlah_satuan"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
    //                 DB::raw("SUM(a.nilai_barang) as nilai_barang"),
    //                 DB::raw('COALESCE(mr.rate, 1) as kurs'),
    //                 DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
    //             )
    //             ->groupBy('a.ws', 'a.trans_no')
    //             ->orderBy('a.ws', 'ASC')
    //             ->get();

    //         $result = $result->concat($barangJadiDetail);

    //         $queryFgStokBppb = $mysql_sb->table('laravel_nds.fg_stok_bppb as a')
    //             ->join('so_det as sd', 'a.id_so_det', '=', 'sd.id')
    //             ->join('so as so', 'sd.id_so', '=', 'so.id')
    //             ->join('act_costing as ac', 'so.id_cost', '=', 'ac.id')
    //             ->leftJoin('laravel_nds.master_sb_ws as m', 'a.id_so_det', '=', 'm.id_so_det')
    //             ->whereBetween('a.tgl_pengeluaran', [$fromDate, $toDate])
    //             ->where('a.cancel', 'N')
    //             ->where('so.cancel_h', 'N')
    //             ->where('ac.aktif', 'Y')
    //             ->whereNotIn('a.tujuan', ['EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL'])
    //             ->select([
    //                 DB::raw("'INHOUSE' as jenis_dokumen"),
    //                 DB::raw("'-' as bcno"),
    //                 DB::raw("a.tgl_pengeluaran as bcdate"),
    //                 DB::raw("a.no_trans_out as trans_no"),
    //                 DB::raw("a.tgl_pengeluaran as bpbdate"),
    //                 DB::raw("'PRODUCTION-SEWING' as supplier"),
    //                 DB::raw("IFNULL(m.styleno, ac.styleno) as kode_brg"),
    //                 DB::raw("CONCAT(IFNULL(m.styleno, ac.styleno), ' - ', IFNULL(m.color,'-')) as itemdesc"),
    //                 DB::raw("'PCS' as unit"),
    //                 DB::raw("SUM(a.qty_out) as qty"),
    //                 DB::raw("'-' as curr"),
    //                 DB::raw("0 as nilai_barang"),
    //                 DB::raw("'-' as nomor_aju"),
    //                 DB::raw("a.tujuan"),
    //                 DB::raw("a.id_so_det as id_contents"),
    //                 DB::raw("'BARANG JADI' as matclass"),
    //                 DB::raw("IFNULL(m.ws, ac.kpno) as ws"),
    //             ])
    //             ->groupBy('ws', 'a.no_trans_out');

    //         $fgStokBppbDetail = $mysql_sb->table(DB::raw("({$queryFgStokBppb->toSql()}) as a"))
    //             ->mergeBindings($queryFgStokBppb)
    //             ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
    //                 $join->on('mr.tanggal', '=', 'a.bcdate')
    //                     ->on('mr.curr', '=', 'a.curr');
    //             })
    //             ->select(
    //                 DB::raw("'' as kode_kantor"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.jenis_dokumen ORDER BY a.jenis_dokumen SEPARATOR ', ') as jenis_dokumen"),
    //                 DB::raw("MAX(a.ws) as ws"),
    //                 DB::raw("MAX(a.matclass) as kategori_barang"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.bcno ORDER BY a.bcno SEPARATOR ', ') as nomor_daftar"),
    //                 DB::raw("MIN(a.bcdate) as tanggal_daftar"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.trans_no ORDER BY a.trans_no SEPARATOR ', ') as nomor_bpb"),
    //                 DB::raw("MIN(a.bpbdate) as tanggal_bpb"),
    //                 'a.id_contents as id_item',
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as uraian_barang"),
    //                 DB::raw("MAX(a.unit) as jenis_satuan"),
    //                 DB::raw("SUM(a.qty) as jumlah_satuan"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
    //                 DB::raw("SUM(a.nilai_barang) as nilai_barang"),
    //                 DB::raw('COALESCE(mr.rate, 1) as kurs'),
    //                 DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
    //             )
    //             ->groupBy('a.ws', 'a.trans_no')
    //             ->orderBy('a.ws', 'ASC')
    //             ->get();

    //         $result = $result->concat($fgStokBppbDetail);
    //     }

    //     if (in_array($kategori, ['all', 'fabric'])) {

    //         $contentsJoin = "
    //             LEFT JOIN masterdesc sd ON s.id_gen = sd.id
    //             LEFT JOIN mastercolor sc ON sd.id_color = sc.id
    //             LEFT JOIN masterweight sw ON sc.id_weight = sw.id
    //             LEFT JOIN masterlength sl ON sw.id_length = sl.id
    //             LEFT JOIN masterwidth swd ON sl.id_width = swd.id
    //             LEFT JOIN mastercontents mcnt ON swd.id_contents = mcnt.id
    //         ";

    //         $sqlFabric = "
    //             SELECT
    //                 a.dok_bc AS jenis_dokumen,
    //                 LPAD(a.no_daftar, 6, '0') AS bcno,
    //                 a.tgl_daftar AS bcdate,
    //                 a.no_bppb AS trans_no,
    //                 a.tgl_bppb AS bppbdate,
    //                 a.tujuan AS supplier,
    //                 b.id_item AS id_item,
    //                 IFNULL(mcnt.id, CONCAT('item_', s.id_item)) AS id_contents,
    //                 IFNULL(mcnt.nama_contents, s.itemdesc) AS itemdesc,
    //                 b.satuan AS unit,
    //                 SUM(b.qty_out) AS qty,
    //                 b.curr AS curr,
    //                 ROUND(SUM(b.qty_out * IFNULL(b.price, 0)), 2) AS nilai_barang,
    //                 ac.kpno AS ws,
    //                 s.matclass AS matclass
    //             FROM whs_bppb_h a
    //             INNER JOIN whs_bppb_det b ON b.no_bppb = a.no_bppb
    //             INNER JOIN masteritem s ON b.id_item = s.id_item
    //             {$contentsJoin}
    //             LEFT JOIN (SELECT id_jo, id_so FROM jo_det GROUP BY id_jo) tmpjod ON tmpjod.id_jo = b.id_jo
    //             LEFT JOIN so ON tmpjod.id_so = so.id
    //             LEFT JOIN act_costing ac ON so.id_cost = ac.id
    //             WHERE LEFT(a.no_bppb, 2) = 'GK'
    //             AND b.status != 'N'
    //             AND a.status != 'cancel'
    //             AND a.tgl_bppb BETWEEN ? AND ?
    //             GROUP BY b.id_jo, b.id_item, b.satuan, b.no_bppb
    //         ";

    //         $fabric = $mysql_sb->query()
    //             ->fromRaw("({$sqlFabric}) as a", [$fromDate, $toDate])
    //             ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
    //                 $join->on('mr.tanggal', '=', 'a.bcdate')
    //                     ->on('mr.curr', '=', 'a.curr');
    //             })
    //             ->select(
    //                 DB::raw("'' as kode_kantor"),
    //                 DB::raw("MAX(a.jenis_dokumen) as jenis_dokumen"),
    //                 DB::raw("MAX(a.ws) as ws"),
    //                 DB::raw("MAX(a.matclass) as kategori_barang"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.bcno ORDER BY a.bcno SEPARATOR ', ') as nomor_daftar"),
    //                 DB::raw("MIN(a.bcdate) as tanggal_daftar"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.trans_no ORDER BY a.trans_no SEPARATOR ', ') as nomor_bpb"),
    //                 DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
    //                 'a.id_contents as id_item',
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as uraian_barang"),
    //                 DB::raw("MAX(a.unit) as jenis_satuan"),
    //                 DB::raw("SUM(a.qty) as jumlah_satuan"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
    //                 DB::raw("SUM(a.nilai_barang) as nilai_barang"),
    //                 DB::raw('COALESCE(mr.rate, 1) as kurs'),
    //                 DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
    //             )
    //             ->groupBy('a.id_contents', 'a.trans_no')
    //             ->orderBy('a.bcdate', 'ASC')
    //             ->orderBy('a.bcno', 'ASC')
    //             ->orderBy('a.trans_no', 'ASC')
    //             ->get();

    //         $result = $result->concat($fabric);
    //     }

    //     if (in_array($kategori, ['all', 'accesories'])) {

    //         $queryAcc = $mysql_sb->table('bppb as a')
    //             ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
    //             ->leftJoin('masterdesc as sd', 's.id_gen', '=', 'sd.id')
    //             ->leftJoin('mastercolor as sc', 'sd.id_color', '=', 'sc.id')
    //             ->leftJoin('masterweight as sw', 'sc.id_weight', '=', 'sw.id')
    //             ->leftJoin('masterlength as sl', 'sw.id_length', '=', 'sl.id')
    //             ->leftJoin('masterwidth as swd', 'sl.id_width', '=', 'swd.id')
    //             ->leftJoin('mastercontents as mcnt', 'swd.id_contents', '=', 'mcnt.id')
    //             ->join('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
    //             ->whereIn('a.jenis_dok', ['BC 3.0', 'BC 2.6.1', 'BC 2.6.2', 'BC 2.7', 'BC 4.1', 'INHOUSE', 'BC 2.5'])
    //             ->where(function ($query) {
    //                 $query->where('a.jenis_dok', '!=', 'BC 2.7')
    //                     ->orWhereNotIn('a.tujuan', ['DIKEMBALIKAN', 'DISUBKONTRAKKAN']);
    //             })
    //             ->where('a.bppbno_int', 'NOT LIKE', 'FG%')
    //             ->where('a.bppbno_int', 'NOT LIKE', 'OFC%')
    //             ->where('a.bppbno_int', 'NOT LIKE', 'GK%')
    //             ->where('a.bppbno_int', 'NOT LIKE', 'WIP%')
    //             ->where('a.cancel', 'N')
    //             ->whereBetween('a.bppbdate', [$fromDate, $toDate]);

    //         if ($kategori !== 'all') {
    //             $searchTerm = '%' . $kategori . '%';
    //             $queryAcc->whereRaw("LOWER(s.matclass) LIKE ?", [$searchTerm]);
    //         }

    //         $queryAcc->select($selectData(
    //             "IFNULL(mcnt.kode_contents, IF(s.goods_code != '' AND s.goods_code != '-' AND s.goods_code != '0', s.goods_code, CONCAT(s.mattype, s.id_item)))",
    //             "IFNULL(mcnt.nama_contents, s.itemdesc)",
    //             "IFNULL(mcnt.id, CONCAT('item_', s.id_item))",
    //             "s.matclass",
    //             $wsExpr
    //         ))
    //         ->groupBy('a.bcno', 'a.bppbno', DB::raw('IFNULL(mcnt.id, s.id_item)'), 'a.price', 'a.jenis_dok', 'a.remark', 'a.tujuan');

    //         $accesories = $mysql_sb->table(DB::raw("({$queryAcc->toSql()}) as a"))
    //             ->mergeBindings($queryAcc)
    //             ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
    //                 $join->on('mr.tanggal', '=', 'a.bcdate')
    //                     ->on('mr.curr', '=', 'a.curr');
    //             })
    //             ->select(
    //                 DB::raw("'' as kode_kantor"),
    //                 DB::raw("MAX(a.jenis_dokumen) as jenis_dokumen"),
    //                 DB::raw("MAX(a.ws) as ws"),
    //                 DB::raw("MAX(a.matclass) as kategori_barang"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.bcno ORDER BY a.bcno SEPARATOR ', ') as nomor_daftar"),
    //                 DB::raw("MIN(a.bcdate) as tanggal_daftar"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.trans_no ORDER BY a.trans_no SEPARATOR ', ') as nomor_bpb"),
    //                 DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
    //                 'a.id_contents as id_item',
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as uraian_barang"),
    //                 DB::raw("MAX(a.unit) as jenis_satuan"),
    //                 DB::raw("SUM(a.qty) as jumlah_satuan"),
    //                 DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
    //                 DB::raw("SUM(a.nilai_barang) as nilai_barang"),
    //                 DB::raw('COALESCE(mr.rate, 1) as kurs'),
    //                 DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
    //             )
    //             ->groupBy('a.id_contents', 'a.trans_no')
    //             ->orderBy('a.bcdate', 'ASC')
    //             ->orderBy('a.bcno', 'ASC')
    //             ->orderBy('a.trans_no', 'ASC')
    //             ->get();

    //         $result = $result->concat($accesories);
    //     }

    //     return $result;
    // }

    // public function getDataRekap($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang)
    // {
    //     $kategori = strtolower(trim($kategoriBarang));
    //     $queries = [];

    //     // 1. BARANG JADI
    //     if (in_array($kategori, ['all', 'barang_jadi', 'barang jadi'])) {

    //         $queries[] = "
    //             SELECT
    //                 '' as kode_kantor,
    //                 a.jenis_dokumen as jenis_dokumen,
    //                 a.ws as ws,
    //                 'BARANG JADI' as kategori_barang,
    //                 a.bcno as nomor_daftar,
    //                 MIN(a.bcdate) as tanggal_daftar,
    //                 a.supplier as nama_pengirim,
    //                 a.trans_no as nomor_bpb,
    //                 MIN(a.bppbdate) as tanggal_bpb,
    //                 a.ws as id_item,
    //                 a.itemdesc as uraian_barang,
    //                 a.unit as jenis_satuan,
    //                 SUM(a.qty) as jumlah_satuan,
    //                 GROUP_CONCAT(DISTINCT a.curr) as kode_valuta,
    //                 SUM(a.nilai_barang) as nilai_barang
    //             FROM (
    //                 SELECT
    //                     a.jenis_dok as jenis_dokumen,
    //                     LPAD(a.bcno, 6, '0') as bcno,
    //                     a.bcdate,
    //                     IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no,
    //                     a.bppbdate,
    //                     d.supplier,
    //                     ac.kpno as kode_brg,
    //                     CONCAT_WS(' - ', msp.product_item, ac.styleno) AS itemdesc,
    //                     a.unit,
    //                     SUM(ROUND(IFNULL(a.qty, 0))) as qty,
    //                     SUM(ROUND(IFNULL(a.price, 0) * IFNULL(a.qty, 0), 2)) as nilai_barang,
    //                     IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr,
    //                     a.id_item as id_contents,
    //                     'BARANG JADI' as matclass,
    //                     ac.kpno as ws
    //                 FROM bppb as a
    //                 LEFT JOIN mastersupplier as d ON a.id_supplier = d.id_supplier
    //                 JOIN so_det as sd ON a.id_so_det = sd.id
    //                 JOIN so as so ON sd.id_so = so.id
    //                 JOIN act_costing as ac ON so.id_cost = ac.id
    //                 LEFT JOIN masterproduct as msp ON ac.id_product = msp.id
    //                 WHERE a.jenis_dok IN ('BC 3.0', 'BC 2.6.1', 'BC 2.6.2', 'BC 2.7', 'BC 3.3', 'BC 4.1', 'INHOUSE', 'BC 2.5')
    //                 AND (a.jenis_dok != 'BC 2.7' OR a.tujuan NOT IN ('DIKEMBALIKAN', 'DISUBKONTRAKKAN'))
    //                 AND IFNULL(d.supplier, '') != 'BARANG JADI STOCK'
    //                 AND a.bppbno_int LIKE 'FG%'
    //                 AND a.cancel = 'N'
    //                 AND so.cancel_h = 'N'
    //                 AND ac.aktif = 'Y'
    //                 AND a.bppbdate BETWEEN '$fromDate' AND '$toDate'
    //                 GROUP BY a.bcno, a.bppbno, a.id_item, a.price, a.jenis_dok, a.remark, a.tujuan
    //             ) as a
    //             GROUP BY a.ws, a.trans_no, a.unit
    //         ";

    //         // B. FG Stok BPPB
    //         $queries[] = "
    //             SELECT
    //                 '' as kode_kantor,
    //                 a.jenis_dokumen as jenis_dokumen,
    //                 a.ws as ws,
    //                 'BARANG JADI' as kategori_barang,
    //                 a.bcno as nomor_daftar,
    //                 MIN(a.bcdate) as tanggal_daftar,
    //                 a.supplier as nama_pengirim,
    //                 a.trans_no as nomor_bpb,
    //                 MIN(a.bppbdate) as tanggal_bpb,
    //                 a.ws as id_item,
    //                 a.itemdesc as uraian_barang,
    //                 a.unit as jenis_satuan,
    //                 SUM(a.qty) as jumlah_satuan,
    //                 GROUP_CONCAT(DISTINCT a.curr) as kode_valuta,
    //                 SUM(a.nilai_barang) as nilai_barang
    //             FROM (
    //                 SELECT
    //                     'INHOUSE' as jenis_dokumen,
    //                     '-' as bcno,
    //                     a.tgl_pengeluaran as bcdate,
    //                     a.no_trans_out as trans_no,
    //                     a.tgl_pengeluaran as bppbdate,
    //                     'PRODUCTION-SEWING' as supplier,
    //                     ac.kpno as kode_brg,
    //                     CONCAT_WS(' - ', msp.product_item, ac.styleno) AS itemdesc,
    //                     'PCS' as unit,
    //                     SUM(a.qty_out) as qty,
    //                     '-' as curr,
    //                     0 as nilai_barang,
    //                     '-' as nomor_aju,
    //                     a.tujuan,
    //                     a.id_so_det as id_contents,
    //                     'BARANG JADI' as matclass,
    //                     ac.kpno as ws
    //                 FROM laravel_nds.fg_stok_bppb as a
    //                 JOIN so_det as sd ON a.id_so_det = sd.id
    //                 JOIN so as so ON sd.id_so = so.id
    //                 JOIN act_costing as ac ON so.id_cost = ac.id
    //                 LEFT JOIN masterproduct as msp ON ac.id_product = msp.id
    //                 WHERE a.tgl_pengeluaran BETWEEN '$fromDate' AND '$toDate'
    //                 AND a.cancel = 'N'
    //                 AND so.cancel_h = 'N'
    //                 AND ac.aktif = 'Y'
    //                 AND a.tujuan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')
    //                 GROUP BY ws, a.no_trans_out
    //             ) as a
    //             GROUP BY a.ws, a.trans_no
    //         ";
    //     }

    //     // 2. FABRIC
    //     if (in_array($kategori, ['all', 'fabric'])) {
    //         $queries[] = "
    //             SELECT
    //                 '' as kode_kantor,
    //                 a.jenis_dokumen as jenis_dokumen,
    //                 a.ws as ws,
    //                 'BAHAN BAKU' as kategori_barang,
    //                 a.bcno as nomor_daftar,
    //                 MIN(a.bcdate) as tanggal_daftar,
    //                 a.supplier as nama_pengirim,
    //                 a.trans_no as nomor_bpb,
    //                 MIN(a.bppbdate) as tanggal_bpb,
    //                 a.id_contents as id_item,
    //                 a.itemdesc as uraian_barang,
    //                 a.unit as jenis_satuan,
    //                 SUM(a.qty) as jumlah_satuan,
    //                 GROUP_CONCAT(DISTINCT a.curr) as kode_valuta,
    //                 SUM(a.nilai_barang) as nilai_barang
    //             FROM (
    //                 SELECT
    //                     a.dok_bc AS jenis_dokumen,
    //                     LPAD(a.no_daftar, 6, '0') AS bcno,
    //                     a.tgl_daftar AS bcdate,
    //                     a.no_bppb AS trans_no,
    //                     a.tgl_bppb AS bppbdate,
    //                     a.tujuan AS supplier,
    //                     b.id_item AS id_item,
    //                     mcnt.id AS id_contents,
    //                     s.itemdesc AS itemdesc,
    //                     b.satuan AS unit,
    //                     SUM(ROUND(IFNULL(b.qty_out, 0))) as qty,
    //                     SUM(ROUND(IFNULL(b.price, 0) * IFNULL(b.qty_out, 0), 2)) as nilai_barang,
    //                     b.curr AS curr,
    //                     ac.kpno AS ws,
    //                     s.matclass AS matclass
    //                 FROM whs_bppb_h a
    //                 INNER JOIN whs_bppb_det b ON b.no_bppb = a.no_bppb
    //                 INNER JOIN masteritem s ON b.id_item = s.id_item
    //                 LEFT JOIN masterdesc sd ON s.id_gen = sd.id
    //                 LEFT JOIN mastercolor sc ON sd.id_color = sc.id
    //                 LEFT JOIN masterweight sw ON sc.id_weight = sw.id
    //                 LEFT JOIN masterlength sl ON sw.id_length = sl.id
    //                 LEFT JOIN masterwidth swd ON sl.id_width = swd.id
    //                 LEFT JOIN mastercontents mcnt ON swd.id_contents = mcnt.id
    //                 LEFT JOIN (SELECT id_jo, id_so FROM jo_det GROUP BY id_jo) tmpjod ON tmpjod.id_jo = b.id_jo
    //                 LEFT JOIN so ON tmpjod.id_so = so.id
    //                 LEFT JOIN act_costing ac ON so.id_cost = ac.id
    //                 WHERE LEFT(a.no_bppb, 2) = 'GK'
    //                 AND b.status != 'N'
    //                 AND a.status != 'cancel'
    //                 AND a.tgl_bppb BETWEEN '$fromDate' AND '$toDate'
    //                 GROUP BY b.id_jo, b.id_item, b.satuan, b.no_bppb
    //             ) as a
    //             GROUP BY a.trans_no, a.unit, a.id_contents
    //         ";
    //     }

    //     // ACCESORIES / OTHER
    //     if (in_array($kategori, ['all', 'accesories'])) {
    //         $whereMatclass = "";
    //         if ($kategori !== 'all') {
    //             $whereMatclass = "AND LOWER(s.matclass) LIKE '%" . $kategori . "%'";
    //         }

    //         $queries[] = "
    //             SELECT
    //                 '' as kode_kantor,
    //                 MAX(a.jenis_dokumen) as jenis_dokumen,
    //                 MAX(a.ws) as ws,
    //                 'BAHAN PENOLONG' as kategori_barang,
    //                 a.bcno as nomor_daftar,
    //                 MIN(a.bcdate) as tanggal_daftar,
    //                 a.supplier as nama_pengirim,
    //                 a.trans_no as nomor_bpb,
    //                 MIN(a.bppbdate) as tanggal_bpb,
    //                 a.id_contents as id_item,
    //                 a.itemdesc as uraian_barang,
    //                 a.unit as jenis_satuan,
    //                 SUM(a.qty) as jumlah_satuan,
    //                 GROUP_CONCAT(DISTINCT a.curr) as kode_valuta,
    //                 SUM(a.nilai_barang) as nilai_barang
    //             FROM (
    //                 SELECT
    //                     a.jenis_dok as jenis_dokumen,
    //                     LPAD(a.bcno, 6, '0') as bcno,
    //                     a.bcdate,
    //                     IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no,
    //                     a.bppbdate,
    //                     d.supplier,
    //                     mcnt.id as kode_brg,
    //                     s.itemdesc as itemdesc,
    //                     a.unit,
    //                     SUM(ROUND(IFNULL(a.qty, 0))) as qty,
    //                     SUM(ROUND(IFNULL(a.price, 0) * IFNULL(a.qty, 0), 2)) as nilai_barang,
    //                     IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr,
    //                     mcnt.id as id_contents,
    //                     s.matclass,
    //                     (SELECT sub_ac.kpno
    //                     FROM so_det sub_sd
    //                     LEFT JOIN so sub_so ON sub_sd.id_so = sub_so.id
    //                     LEFT JOIN act_costing sub_ac ON sub_so.id_cost = sub_ac.id
    //                     WHERE sub_sd.id = a.id_so_det LIMIT 1) as ws
    //                 FROM bppb as a
    //                 JOIN masteritem as s ON a.id_item = s.id_item
    //                 LEFT JOIN masterdesc as sd ON s.id_gen = sd.id
    //                 LEFT JOIN mastercolor as sc ON sd.id_color = sc.id
    //                 LEFT JOIN masterweight as sw ON sc.id_weight = sw.id
    //                 LEFT JOIN masterlength as sl ON sw.id_length = sl.id
    //                 LEFT JOIN masterwidth as swd ON sl.id_width = swd.id
    //                 LEFT JOIN mastercontents as mcnt ON swd.id_contents = mcnt.id
    //                 JOIN mastersupplier as d ON a.id_supplier = d.id_supplier
    //                 WHERE a.jenis_dok IN ('BC 3.0', 'BC 2.6.1', 'BC 2.6.2', 'BC 2.7', 'BC 4.1', 'INHOUSE', 'BC 2.5')
    //                 AND (a.jenis_dok != 'BC 2.7' OR a.tujuan NOT IN ('DIKEMBALIKAN', 'DISUBKONTRAKKAN'))
    //                 AND a.bppbno_int NOT LIKE 'FG%'
    //                 AND a.bppbno_int NOT LIKE 'OFC%'
    //                 AND a.bppbno_int NOT LIKE 'GK%'
    //                 AND a.bppbno_int NOT LIKE 'WIP%'
    //                 AND a.cancel = 'N'
    //                 AND a.bppbdate BETWEEN '$fromDate' AND '$toDate'
    //                 {$whereMatclass}
    //                 GROUP BY a.bcno, a.bppbno, IFNULL(mcnt.id, s.id_item), a.price, a.jenis_dok, a.remark, a.tujuan
    //             ) as a
    //             GROUP BY a.trans_no, a.unit, a.id_contents
    //         ";
    //     }

    //     if (empty($queries)) {
    //         return collect([]);
    //     }

    //     // Gabungkan seluruh array query
    //     $unionSql = implode("\n UNION ALL \n", $queries);

    //     // Final Wrapper menggunakan CTE sama seperti Pemasukan
    //     $finalSql = "
    //         WITH mr AS (
    //             SELECT tanggal, curr, rate
    //             FROM masterrate
    //             WHERE TRIM(UPPER(v_codecurr)) = 'PAJAK'
    //             GROUP BY tanggal, curr
    //         )
    //         SELECT
    //             a.kode_kantor,
    //             a.jenis_dokumen,
    //             a.ws,
    //             a.kategori_barang,
    //             a.nomor_daftar,
    //             a.tanggal_daftar,
    //             a.nama_pengirim,
    //             a.nomor_bpb,
    //             a.tanggal_bpb,
    //             a.id_item,
    //             a.uraian_barang,
    //             a.jenis_satuan,
    //             a.jumlah_satuan,
    //             a.kode_valuta,
    //             a.nilai_barang,
    //             COALESCE(mr.rate, 1) as kurs,
    //             (a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr
    //         FROM (
    //             $unionSql
    //         ) a
    //         LEFT JOIN mr ON mr.tanggal = a.tanggal_daftar AND mr.curr = a.kode_valuta
    //         ORDER BY a.tanggal_daftar ASC, a.nomor_daftar ASC, a.nomor_bpb ASC
    //     ";

    //     $result = DB::connection('mysql_sb')->select($finalSql);

    //     return collect($result);
    // }

    // Kategori tambahan "Sparepart & Mesin", "Peralatan Kantor" dan "Scrap" - padanan kategori yang sama di
    // Laporan Pemasukan (daftar kategori mapping-nya diambil dari PemasukanService). Sumber data sama dengan
    // Detail Pengeluaran signalbit (mod 711 Detail_Out): Item General = bppb SJ-N (GEN) dipilah per kategori
    // mapping, Scrap = bppb SCR. Barang-barang ini tidak punya id content, jadi kode barangnya = id_item masteritem.
    private const SYARAT_GEN = "MID(a.bppbno, 4, 1) = 'N'";
    private const SYARAT_SCRAP = "IFNULL(a.bppbno_int, '') LIKE 'SCR%'";

    // [ekspresi kolom kategori, syarat] untuk kategori tambahan yang dipilih ('all' = semuanya)
    private function daftarKategoriTambahan($kategori)
    {
        $daftar = [];
        if (in_array($kategori, ['all', 'sparepart_mesin'])) {
            $mesin = "'" . implode("', '", PemasukanService::KATEGORI_MESIN) . "'";
            $daftar[] = [
                "IF(m.description = '" . PemasukanService::KATEGORI_SPAREPART . "', 'SPAREPART', 'MESIN')",
                self::SYARAT_GEN . " AND m.description IN ('" . PemasukanService::KATEGORI_SPAREPART . "', $mesin)",
            ];
        }
        if (in_array($kategori, ['all', 'peralatan_kantor'])) {
            $daftar[] = [
                "'PERALATAN KANTOR'",
                self::SYARAT_GEN . " AND m.description = '" . PemasukanService::KATEGORI_PERALATAN_KANTOR . "'",
            ];
        }
        if (in_array($kategori, ['all', 'scrap'])) {
            $daftar[] = ["'SCRAP'", self::SYARAT_SCRAP];
        }

        return $daftar;
    }

    // Barang kategori tambahan dulu ikut terbawa query Bahan Penolong yang memakai LEFT JOIN id content
    // (Rekap, BC 2.5, BC 4.1). Syarat ini mengeluarkannya dari sana supaya tidak terhitung dua kali.
    // Dipakai pada query dengan alias bppb = a dan masteritem = s.
    private function syaratBukanKategoriTambahan()
    {
        $deskripsi = array_merge(
            [PemasukanService::KATEGORI_SPAREPART],
            PemasukanService::KATEGORI_MESIN,
            [PemasukanService::KATEGORI_PERALATAN_KANTOR]
        );
        $deskripsi = "'" . implode("', '", $deskripsi) . "'";

        return "NOT (" . self::SYARAT_SCRAP . "
                    OR (" . self::SYARAT_GEN . "
                        AND IFNULL((SELECT mc.description FROM mapping_category mc WHERE mc.n_id = s.n_code_category), '') IN ($deskripsi)))";
    }

    /**
     * Query kategori tambahan. Kolom & urutannya sama dengan query lain di UNION Rekap.
     * $syaratDok    : filter jenis dokumen, mis. "AND a.jenis_dok = 'BC 3.0'"
     * $jenisDokExpr : ekspresi kolom jenis dokumen (BC 4.1 dipecah SEWA / SUBKON / LOKAL)
     */
    private function queryKategoriTambahan($kategori, $fromDate, $toDate, $syaratDok, $jenisDokExpr = 'a.jenis_dok')
    {
        $queries = [];
        foreach ($this->daftarKategoriTambahan($kategori) as [$label, $syarat]) {
            $queries[] = "
                SELECT
                    '' as kode_kantor,
                    MAX($jenisDokExpr) as jenis_dokumen,
                    NULL as ws,
                    MAX($label) as kategori_barang,
                    MAX(LPAD(a.bcno, 6, '0')) as nomor_daftar,
                    MIN(a.bcdate) as tanggal_daftar,
                    MAX(d.supplier) as nama_pengirim,
                    IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as nomor_bpb,
                    MIN(a.bppbdate) as tanggal_bpb,
                    s.id_item as id_item,
                    MAX(s.itemdesc) as uraian_barang,
                    a.unit as jenis_satuan,
                    SUM(IFNULL(a.qty, 0)) as jumlah_satuan,
                    GROUP_CONCAT(DISTINCT IFNULL(NULLIF(TRIM(a.curr), ''), a.curr)) as kode_valuta,
                    SUM(ROUND(IFNULL(a.price, 0) * IFNULL(a.qty, 0), 2)) as nilai_barang
                FROM bppb a
                INNER JOIN masteritem s ON a.id_item = s.id_item
                INNER JOIN mastersupplier d ON a.id_supplier = d.id_supplier
                LEFT JOIN mapping_category m ON s.n_code_category = m.n_id
                WHERE a.cancel = 'N'
                AND $syarat
                AND a.bppbdate BETWEEN '$fromDate' AND '$toDate'
                $syaratDok
                GROUP BY IF(a.bppbno_int != '', a.bppbno_int, a.bppbno), a.unit, s.id_item
            ";
        }

        return $queries;
    }

    // Kategori tambahan untuk laporan per jenis BC: kolomnya mengikuti hasil method getDataBc* lainnya.
    private function dataKategoriTambahan($kategori, $fromDate, $toDate, $syaratDok, $jenisDokExpr = 'a.jenis_dok')
    {
        $queries = $this->queryKategoriTambahan($kategori, $fromDate, $toDate, $syaratDok, $jenisDokExpr);
        if (empty($queries)) {
            return collect();
        }

        $unionSql = implode("\n UNION ALL \n", $queries);

        return collect(DB::connection('mysql_sb')->select("
            WITH mr AS (
                SELECT tanggal, curr, rate
                FROM masterrate
                WHERE TRIM(UPPER(v_codecurr)) = 'PAJAK'
                GROUP BY tanggal, curr
            )
            SELECT
                a.kode_kantor,
                a.jenis_dokumen,
                a.kategori_barang as matclass,
                a.kategori_barang,
                a.ws,
                NULL as no_ws,
                a.nomor_daftar as bcno,
                a.nomor_daftar,
                a.tanggal_daftar as bcdate,
                a.tanggal_daftar,
                a.nama_pengirim as supplier,
                a.nama_pengirim,
                a.nomor_bpb as trans_no,
                a.nomor_bpb,
                a.tanggal_bpb,
                a.id_item,
                a.id_item as kode_brg,
                a.uraian_barang as itemdesc,
                a.uraian_barang,
                a.jenis_satuan as unit,
                a.jenis_satuan,
                a.jumlah_satuan as qty,
                a.jumlah_satuan,
                a.kode_valuta as curr,
                a.kode_valuta,
                a.nilai_barang,
                COALESCE(mr.rate, 1) as rate,
                COALESCE(mr.rate, 1) as kurs,
                (a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr
            FROM (
                $unionSql
            ) a
            LEFT JOIN mr ON mr.tanggal = a.tanggal_daftar AND mr.curr = a.kode_valuta
            ORDER BY a.tanggal_daftar ASC, a.nomor_daftar ASC, a.nomor_bpb ASC
        "));
    }

    public function getDataRekap($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang)
    {
        $kategori = strtolower(trim($kategoriBarang));
        $queries = [];

        // 1. BARANG JADI
        if (in_array($kategori, ['all', 'barang_jadi', 'barang jadi'])) {

            $queries[] = "
                SELECT
                    '' as kode_kantor,
                    a.jenis_dokumen as jenis_dokumen,
                    a.ws as ws,
                    'BARANG JADI' as kategori_barang,
                    a.bcno as nomor_daftar,
                    MIN(a.bcdate) as tanggal_daftar,
                    a.supplier as nama_pengirim,
                    a.trans_no as nomor_bpb,
                    MIN(a.bppbdate) as tanggal_bpb,
                    a.ws as id_item,
                    a.itemdesc as uraian_barang,
                    a.unit as jenis_satuan,
                    SUM(a.qty) as jumlah_satuan,
                    GROUP_CONCAT(DISTINCT a.curr) as kode_valuta,
                    SUM(a.nilai_barang) as nilai_barang
                FROM (
                    SELECT
                        a.jenis_dok as jenis_dokumen,
                        LPAD(a.bcno, 6, '0') as bcno,
                        a.bcdate,
                        IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no,
                        a.bppbdate,
                        d.supplier,
                        ac.kpno as kode_brg,
                        CONCAT_WS(' - ', msp.product_item, ac.styleno) AS itemdesc,
                        a.unit,
                        SUM(ROUND(IFNULL(a.qty, 0))) as qty,
                        SUM(ROUND(IFNULL(a.price, 0) * IFNULL(a.qty, 0), 2)) as nilai_barang,
                        IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr,
                        a.id_item as id_contents,
                        'BARANG JADI' as matclass,
                        ac.kpno as ws
                    FROM bppb as a
                    LEFT JOIN mastersupplier as d ON a.id_supplier = d.id_supplier
                    JOIN so_det as sd ON a.id_so_det = sd.id
                    JOIN so as so ON sd.id_so = so.id
                    JOIN act_costing as ac ON so.id_cost = ac.id
                    LEFT JOIN masterproduct as msp ON ac.id_product = msp.id
                    WHERE a.jenis_dok IN ('BC 3.0', 'BC 2.6.1', 'BC 2.6.2', 'BC 2.7', 'BC 3.3', 'BC 4.1', 'INHOUSE', 'BC 2.5')
                    AND (a.jenis_dok != 'BC 2.7' OR a.tujuan NOT IN ('DIKEMBALIKAN', 'DISUBKONTRAKKAN'))
                    AND IFNULL(d.supplier, '') != 'BARANG JADI STOCK'
                    AND a.bppbno_int LIKE 'FG%'
                    AND a.cancel = 'N'
                    AND so.cancel_h = 'N'
                    AND ac.aktif = 'Y'
                    AND a.bppbdate BETWEEN '$fromDate' AND '$toDate'
                    GROUP BY a.bcno, a.bppbno, a.id_item, a.price, a.jenis_dok, a.remark, a.tujuan
                ) as a
                GROUP BY a.ws, a.trans_no, a.unit
            ";

            // B. FG Stok BPPB
            $queries[] = "
                SELECT
                    '' as kode_kantor,
                    a.jenis_dokumen as jenis_dokumen,
                    a.ws as ws,
                    'BARANG JADI' as kategori_barang,
                    a.bcno as nomor_daftar,
                    MIN(a.bcdate) as tanggal_daftar,
                    a.supplier as nama_pengirim,
                    a.trans_no as nomor_bpb,
                    MIN(a.bppbdate) as tanggal_bpb,
                    a.ws as id_item,
                    a.itemdesc as uraian_barang,
                    a.unit as jenis_satuan,
                    SUM(a.qty) as jumlah_satuan,
                    GROUP_CONCAT(DISTINCT a.curr) as kode_valuta,
                    SUM(a.nilai_barang) as nilai_barang
                FROM (
                    SELECT
                        'INHOUSE' as jenis_dokumen,
                        '-' as bcno,
                        a.tgl_pengeluaran as bcdate,
                        a.no_trans_out as trans_no,
                        a.tgl_pengeluaran as bppbdate,
                        'PRODUCTION-SEWING' as supplier,
                        ac.kpno as kode_brg,
                        CONCAT_WS(' - ', msp.product_item, ac.styleno) AS itemdesc,
                        'PCS' as unit,
                        SUM(a.qty_out) as qty,
                        '-' as curr,
                        0 as nilai_barang,
                        '-' as nomor_aju,
                        a.tujuan,
                        a.id_so_det as id_contents,
                        'BARANG JADI' as matclass,
                        ac.kpno as ws
                    FROM laravel_nds.fg_stok_bppb as a
                    JOIN so_det as sd ON a.id_so_det = sd.id
                    JOIN so as so ON sd.id_so = so.id
                    JOIN act_costing as ac ON so.id_cost = ac.id
                    LEFT JOIN masterproduct as msp ON ac.id_product = msp.id
                    WHERE a.tgl_pengeluaran BETWEEN '$fromDate' AND '$toDate'
                    AND a.cancel = 'N'
                    AND so.cancel_h = 'N'
                    AND ac.aktif = 'Y'
                    AND a.tujuan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')
                    GROUP BY ws, a.no_trans_out
                ) as a
                GROUP BY a.ws, a.trans_no
            ";
        }

        // FABRIC
        if (in_array($kategori, ['all', 'fabric'])) {
            $queries[] = "
                SELECT
                    '' as kode_kantor,
                    a.jenis_dokumen as jenis_dokumen,
                    a.ws as ws,
                    'BAHAN BAKU' as kategori_barang,
                    a.bcno as nomor_daftar,
                    MIN(a.bcdate) as tanggal_daftar,
                    a.supplier as nama_pengirim,
                    a.trans_no as nomor_bpb,
                    MIN(a.bppbdate) as tanggal_bpb,
                    a.id_contents as id_item,
                    a.itemdesc as uraian_barang,
                    a.unit as jenis_satuan,
                    SUM(a.qty) as jumlah_satuan,
                    GROUP_CONCAT(DISTINCT a.curr) as kode_valuta,
                    SUM(a.nilai_barang) as nilai_barang
                FROM (
                    SELECT
                        a.dok_bc AS jenis_dokumen,
                        LPAD(a.no_daftar, 6, '0') AS bcno,
                        a.tgl_daftar AS bcdate,
                        a.no_bppb AS trans_no,
                        a.tgl_bppb AS bppbdate,
                        a.tujuan AS supplier,
                        b.id_item AS id_item,
                        mcnt.id AS id_contents,
                        s.itemdesc AS itemdesc,
                        b.satuan AS unit,
                        SUM(ROUND(IFNULL(b.qty_out, 0))) as qty,
                        SUM(ROUND(IFNULL(b.price, 0) * IFNULL(b.qty_out, 0), 2)) as nilai_barang,
                        b.curr AS curr,
                        ac.kpno AS ws,
                        s.matclass AS matclass
                    FROM whs_bppb_h a
                    INNER JOIN whs_bppb_det b ON b.no_bppb = a.no_bppb
                    INNER JOIN masteritem s ON b.id_item = s.id_item
                    LEFT JOIN masterdesc sd ON s.id_gen = sd.id
                    LEFT JOIN mastercolor sc ON sd.id_color = sc.id
                    LEFT JOIN masterweight sw ON sc.id_weight = sw.id
                    LEFT JOIN masterlength sl ON sw.id_length = sl.id
                    LEFT JOIN masterwidth swd ON sl.id_width = swd.id
                    LEFT JOIN mastercontents mcnt ON swd.id_contents = mcnt.id
                    LEFT JOIN (SELECT id_jo, id_so FROM jo_det GROUP BY id_jo) tmpjod ON tmpjod.id_jo = b.id_jo
                    LEFT JOIN so ON tmpjod.id_so = so.id
                    LEFT JOIN act_costing ac ON so.id_cost = ac.id
                    WHERE LEFT(a.no_bppb, 2) = 'GK'
                    -- Retur fabric (GK/RO) tanpa dokumen pabean (INHOUSE) tidak masuk laporan pengeluaran;
                    -- GK/RO yang memakai BC (4.1, 2.7, dll) tetap tampil.
                    AND NOT (a.no_bppb LIKE 'GK/RO/%' AND IFNULL(a.dok_bc, '') = 'INHOUSE')
                    AND b.status != 'N'
                    AND a.status != 'cancel'
                    AND a.tgl_bppb BETWEEN '$fromDate' AND '$toDate'
                    GROUP BY b.id_jo, b.id_item, b.satuan, b.no_bppb
                ) as a
                GROUP BY a.trans_no, a.unit, a.id_contents
            ";
        }

        // ACCESORIES
        if (in_array($kategori, ['all', 'accesories'])) {
            $whereMatclass = "";
            if ($kategori !== 'all') {
                $whereMatclass = "AND LOWER(s.matclass) LIKE '%" . $kategori . "%'";
            }

            $queries[] = "
                SELECT
                    '' as kode_kantor,
                    MAX(a.jenis_dokumen) as jenis_dokumen,
                    MAX(a.ws) as ws,
                    'BAHAN PENOLONG' as kategori_barang,
                    a.bcno as nomor_daftar,
                    MIN(a.bcdate) as tanggal_daftar,
                    a.supplier as nama_pengirim,
                    a.trans_no as nomor_bpb,
                    MIN(a.bppbdate) as tanggal_bpb,
                    MAX(a.kode_brg) as id_item,
                    a.itemdesc as uraian_barang,
                    a.unit as jenis_satuan,
                    SUM(a.qty) as jumlah_satuan,
                    GROUP_CONCAT(DISTINCT a.curr) as kode_valuta,
                    SUM(a.nilai_barang) as nilai_barang
                FROM (
                    -- Barang tanpa id content (barang umum GEN, knitting GB/GG, dll: masteritem.id_gen kosong)
                    -- memakai id_item masteritem sebagai kode barang. Kunci pengelompokan diberi awalan
                    -- 'item_' supaya tiap barang tetap satu baris (dulu kodenya NULL semua sehingga barang
                    -- berbeda dalam satu dokumen & satuan yang sama tergabung jadi satu baris) dan tidak
                    -- bentrok dengan id content yang angkanya kebetulan sama.
                    SELECT
                        a.jenis_dok as jenis_dokumen,
                        LPAD(a.bcno, 6, '0') as bcno,
                        a.bcdate,
                        IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no,
                        a.bppbdate,
                        d.supplier,
                        IFNULL(mcnt.id, s.id_item) as kode_brg,
                        s.itemdesc as itemdesc,
                        a.unit,
                        SUM(ROUND(IFNULL(a.qty, 0))) as qty,
                        SUM(ROUND(IFNULL(a.price, 0) * IFNULL(a.qty, 0), 2)) as nilai_barang,
                        IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr,
                        IFNULL(mcnt.id, CONCAT('item_', s.id_item)) as id_contents,
                        s.matclass,
                        (SELECT sub_ac.kpno
                        FROM so_det sub_sd
                        LEFT JOIN so sub_so ON sub_sd.id_so = sub_so.id
                        LEFT JOIN act_costing sub_ac ON sub_so.id_cost = sub_ac.id
                        WHERE sub_sd.id = a.id_so_det LIMIT 1) as ws
                    FROM bppb as a
                    JOIN masteritem as s ON a.id_item = s.id_item
                    LEFT JOIN masterdesc as sd ON s.id_gen = sd.id
                    LEFT JOIN mastercolor as sc ON sd.id_color = sc.id
                    LEFT JOIN masterweight as sw ON sc.id_weight = sw.id
                    LEFT JOIN masterlength as sl ON sw.id_length = sl.id
                    LEFT JOIN masterwidth as swd ON sl.id_width = swd.id
                    LEFT JOIN mastercontents as mcnt ON swd.id_contents = mcnt.id
                    JOIN mastersupplier as d ON a.id_supplier = d.id_supplier
                    WHERE a.jenis_dok IN ('BC 3.0', 'BC 2.6.1', 'BC 2.6.2', 'BC 2.7', 'BC 4.1', 'INHOUSE', 'BC 2.5')
                    AND (a.jenis_dok != 'BC 2.7' OR a.tujuan NOT IN ('DIKEMBALIKAN', 'DISUBKONTRAKKAN'))
                    AND a.bppbno_int NOT LIKE 'FG%'
                    AND a.bppbno_int NOT LIKE 'OFC%'
                    AND a.bppbno_int NOT LIKE 'GK%'
                    AND a.bppbno_int NOT LIKE 'WIP%'
                    AND " . $this->syaratBukanKategoriTambahan() . "
                    AND a.cancel = 'N'
                    AND a.bppbdate BETWEEN '$fromDate' AND '$toDate'
                    {$whereMatclass}
                    GROUP BY a.bcno, a.bppbno, IFNULL(mcnt.id, CONCAT('item_', s.id_item)), a.price, a.jenis_dok, a.remark, a.tujuan
                ) as a
                GROUP BY a.trans_no, a.unit, a.id_contents
            ";
        }

        // Sparepart & Mesin, Peralatan Kantor, Scrap (jenis dokumen sama dengan Barang Jadi di atas)
        $queries = array_merge($queries, $this->queryKategoriTambahan($kategori, $fromDate, $toDate, "
                AND a.jenis_dok IN ('BC 3.0', 'BC 2.6.1', 'BC 2.6.2', 'BC 2.7', 'BC 3.3', 'BC 4.1', 'INHOUSE', 'BC 2.5')
                AND (a.jenis_dok != 'BC 2.7' OR a.tujuan NOT IN ('DIKEMBALIKAN', 'DISUBKONTRAKKAN'))"));

        if (empty($queries)) {
            return collect([]);
        }

        $unionSql = implode("\n UNION ALL \n", $queries);

        $finalSql = "
            WITH mr AS (
                SELECT tanggal, curr, rate
                FROM masterrate
                WHERE TRIM(UPPER(v_codecurr)) = 'PAJAK'
                GROUP BY tanggal, curr
            )
            SELECT
                a.kode_kantor,
                a.jenis_dokumen,
                a.ws,
                a.kategori_barang,
                a.nomor_daftar,
                a.tanggal_daftar,
                a.nama_pengirim,
                a.nomor_bpb,
                a.tanggal_bpb,
                a.id_item,
                a.uraian_barang,
                a.jenis_satuan,
                a.jumlah_satuan,
                a.kode_valuta,
                a.nilai_barang,
                COALESCE(mr.rate, 1) as kurs,
                (a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr
            FROM (
                $unionSql
            ) a
            LEFT JOIN mr ON mr.tanggal = a.tanggal_daftar AND mr.curr = a.kode_valuta
            ORDER BY a.tanggal_daftar ASC, a.nomor_daftar ASC, a.nomor_bpb ASC
        ";

        $result = DB::connection('mysql_sb')->select($finalSql);

        return collect($result);
    }


    public function getDataBc33($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang)
    {
        $dateField = 'a.bppbdate';
        $mysql_sb = DB::connection('mysql_sb');

        $baseFilter = function ($query) {
            $query->where('a.cancel', 'N')
                ->where('a.jenis_dok', 'BC 3.3');
        };

        $wsExpr = "(SELECT act_costing.kpno
                    FROM so_det
                    LEFT JOIN so ON so_det.id_so = so.id
                    LEFT JOIN act_costing ON so.id_cost = act_costing.id
                    WHERE so_det.id = a.id_so_det)";

        $selectCommon = fn ($kodeBrgExpr, $itemdescExpr, $matclassExpr, $idContentsExpr) => [
            DB::raw("'BC 3.3' as jenis_dokumen"),
            DB::raw("LPAD(a.bcno, 6, '0') as bcno"),
            'a.bcdate',
            DB::raw("IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no"),
            'a.bppbdate',
            'd.supplier',
            DB::raw("$kodeBrgExpr as kode_brg"),
            DB::raw("$itemdescExpr as itemdesc"),
            'a.unit',
            DB::raw("ROUND(IFNULL(a.qty, 0)) as qty"),
            'a.curr',
            DB::raw("ROUND(a.qty * a.price, 2) as nilai_barang"),
            DB::raw("ROUND(a.qty * a.price, 2) as nilai_cmt"),
            DB::raw("$idContentsExpr as id_contents"),
            DB::raw("$matclassExpr as matclass")
        ];

        $rateSubQuery = $mysql_sb->table('masterrate')
            ->select('tanggal', 'curr', 'rate')
            ->whereRaw("TRIM(UPPER(v_codecurr)) = 'PAJAK'")
            ->groupBy('tanggal', 'curr');

        $kategori = strtolower($kategoriBarang);
        $result = collect();

        if (in_array($kategori, ['all', 'barang_jadi', 'barang jadi'])) {
            $queryBarangJadi = $mysql_sb->table('bppb as a')
                ->join('so_det as sd', 'a.id_so_det', '=', 'sd.id')
                ->join('so', 'sd.id_so', '=', 'so.id')
                ->join('act_costing as ac', 'so.id_cost', '=', 'ac.id')
                ->leftJoin('masterproduct as msp', 'ac.id_product', '=', 'msp.id')
                ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->where('so.cancel_h', 'N')
                ->where('ac.aktif', 'Y')
                ->where('sd.cancel', 'N')
                ->whereRaw("a.bppbno_int LIKE 'FG%'")
                ->whereRaw("IFNULL(d.supplier, '') != 'BARANG JADI STOCK'")
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->select(array_merge(
                    $selectCommon(
                        "ac.kpno",
                        "CONCAT_WS(' - ', msp.product_item, ac.styleno)",
                        "'BARANG JADI'",
                        "a.id_item"
                    ),
                    [DB::raw("$wsExpr as ws")]
                ));

            $barangJadiDetail = $mysql_sb->table(DB::raw("({$queryBarangJadi->toSql()}) as a"))
                ->mergeBindings($queryBarangJadi)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    DB::raw("'' as kode_kantor"),
                    'a.jenis_dokumen',
                    'a.ws',
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.trans_no ORDER BY a.trans_no SEPARATOR ', ') as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.kode_brg ORDER BY a.kode_brg SEPARATOR ', ') as kode_brg"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as itemdesc"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(a.qty) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw("SUM(a.nilai_cmt) as nilai_cmt"),
                    DB::raw('COALESCE(mr.rate, 1) as rate'),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr'),
                    DB::raw('SUM(a.nilai_cmt * COALESCE(mr.rate, 1)) as nilai_cmt_idr')
                )
                ->groupBy('a.ws', 'a.trans_no')
                ->orderBy('a.ws', 'ASC')
                ->get();

            $result = $result->concat($barangJadiDetail);
        }

        $queryFabric = null;
        $queryGeneral = null;

        if (in_array($kategori, ['all', 'fabric'])) {
            $queryFabric = $mysql_sb->table('bppb as a')
                ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
                ->join('masterdesc as sd', 's.id_gen', '=', 'sd.id')
                ->join('mastercolor as sc', 'sd.id_color', '=', 'sc.id')
                ->join('masterweight as sw', 'sc.id_weight', '=', 'sw.id')
                ->join('masterlength as sl', 'sw.id_length', '=', 'sl.id')
                ->join('masterwidth as swd', 'sl.id_width', '=', 'swd.id')
                ->join('mastercontents as mcnt', 'swd.id_contents', '=', 'mcnt.id')
                ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->where('a.bppbno_int', 'like', 'GK%')
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->select($selectCommon(
                    "IFNULL(mcnt.kode_contents, mcnt.id)",
                    "mcnt.nama_contents",
                    "'FABRIC'",
                    "mcnt.id"
                ));
        }

        if (in_array($kategori, ['all', 'accesories'])) {
            $queryGeneral = $mysql_sb->table('bppb as a')
                ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
                ->join('masterdesc as sd', 's.id_gen', '=', 'sd.id')
                ->join('mastercolor as sc', 'sd.id_color', '=', 'sc.id')
                ->join('masterweight as sw', 'sc.id_weight', '=', 'sw.id')
                ->join('masterlength as sl', 'sw.id_length', '=', 'sl.id')
                ->join('masterwidth as swd', 'sl.id_width', '=', 'swd.id')
                ->join('mastercontents as mcnt', 'swd.id_contents', '=', 'mcnt.id')
                ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->where('a.bppbno_int', 'like', 'GEN%')
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->select($selectCommon(
                    "IFNULL(mcnt.kode_contents, mcnt.id)",
                    "mcnt.nama_contents",
                    "s.matclass",
                    "mcnt.id"
                ));
        }

        $detailQueries = array_filter([$queryFabric, $queryGeneral]);
        if (!empty($detailQueries)) {
            $unionDetail = array_shift($detailQueries);
            foreach ($detailQueries as $q) {
                $unionDetail = $unionDetail->unionAll($q);
            }

            $detailRows = $mysql_sb->table(DB::raw("({$unionDetail->toSql()}) as a"))
                ->mergeBindings($unionDetail)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    DB::raw("'' as kode_kantor"),
                    DB::raw("MAX(a.jenis_dokumen) as jenis_dokumen"),
                    DB::raw("NULL as ws"),
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("a.trans_no as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("a.id_contents as id_item"),
                    DB::raw("MAX(a.kode_brg) as kode_brg"),
                    DB::raw("MAX(a.itemdesc) as itemdesc"),
                    DB::raw("MAX(a.itemdesc) as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(a.qty) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw("SUM(a.nilai_cmt) as nilai_cmt"),
                    DB::raw('COALESCE(mr.rate, 1) as rate'),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr'),
                    DB::raw('SUM(a.nilai_cmt * COALESCE(mr.rate, 1)) as nilai_cmt_idr')
                )
                ->groupBy('a.id_contents', 'a.trans_no')
                ->orderBy('a.bcdate', 'ASC')
                ->orderBy('a.bcno', 'ASC')
                ->get();

            $result = $result->concat($detailRows);
        }

        // Sparepart & Mesin, Peralatan Kantor, Scrap
        $result = $result->concat($this->dataKategoriTambahan($kategori, $fromDate, $toDate, "AND a.jenis_dok = 'BC 3.3'"));

        return $result;
    }

    public function getDataBc30($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang)
    {
        $dateField = 'a.bppbdate';
        $mysql_sb = DB::connection('mysql_sb');

        $baseFilter = function ($query) {
            $query->where('a.cancel', 'N')
                ->where('a.jenis_dok', 'BC 3.0');
        };

        $selectCommon = fn ($kodeBrgExpr, $itemdescExpr, $matclassExpr, $idContentsExpr) => [
            DB::raw("'BC 3.0' as jenis_dokumen"),
            DB::raw("LPAD(a.bcno, 6, '0') as bcno"),
            'a.bcdate',
            DB::raw("IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no"),
            'a.bppbno_int',
            'a.bppbdate',
            'd.supplier',
            DB::raw("$kodeBrgExpr as kode_brg"),
            DB::raw("$itemdescExpr as itemdesc"),
            'a.unit',
            DB::raw("ROUND(IFNULL(a.qty, 0)) as qty"),
            'a.curr',
            DB::raw("ROUND(a.qty * a.price, 2) as nilai_barang"),
            DB::raw("ROUND(a.qty * a.price, 2) as nilai_cmt"),
            DB::raw("$idContentsExpr as id_contents"),
            DB::raw("$matclassExpr as matclass"),
            DB::raw("(SELECT act_costing.kpno
                        FROM so_det
                        LEFT JOIN so ON so_det.id_so = so.id
                        LEFT JOIN act_costing ON so.id_cost = act_costing.id
                        WHERE so_det.id = a.id_so_det) as ws")
        ];

        $rateSubQuery = $mysql_sb->table('masterrate')
            ->select('tanggal', 'curr', 'rate')
            ->whereRaw("TRIM(UPPER(v_codecurr)) = 'PAJAK'")
            ->groupBy('tanggal', 'curr');

        $kategori = strtolower($kategoriBarang);
        $result = collect();

        if (in_array($kategori, ['all', 'barang_jadi', 'barang jadi'])) {
            $queryBarangJadi = $mysql_sb->table('bppb as a')
                ->join('so_det as sd', 'a.id_so_det', '=', 'sd.id')
                ->join('so', 'sd.id_so', '=', 'so.id')
                ->join('act_costing as ac', 'so.id_cost', '=', 'ac.id')
                ->leftJoin('masterproduct as msp', 'ac.id_product', '=', 'msp.id')
                ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->where('so.cancel_h', 'N')
                ->where('ac.aktif', 'Y')
                ->where('sd.cancel', 'N')
                ->whereRaw("a.bppbno_int LIKE 'FG%'")
                ->whereRaw("IFNULL(d.supplier, '') != 'BARANG JADI STOCK'")
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->select($selectCommon(
                    "ac.kpno",
                    "CONCAT_WS(' - ', msp.product_item, ac.styleno)",
                    "'BARANG JADI'",
                    "a.id_item"
                ));

            $barangJadi = $mysql_sb->table(DB::raw("({$queryBarangJadi->toSql()}) as a"))
                ->mergeBindings($queryBarangJadi)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    'a.jenis_dokumen',
                    'a.ws',
                    'a.ws as no_ws',
                    'a.bppbno_int',
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("MAX(a.trans_no) as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.kode_brg ORDER BY a.kode_brg SEPARATOR ', ') as kode_brg"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as itemdesc"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(a.qty) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw("SUM(a.nilai_cmt) as nilai_cmt"),
                    DB::raw('COALESCE(mr.rate, 1) as rate'),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr'),
                    DB::raw('SUM(a.nilai_cmt * COALESCE(mr.rate, 1)) as nilai_cmt_idr')
                )
                ->groupBy('a.ws', 'a.trans_no')
                ->orderBy('a.ws', 'ASC')
                ->get();

            $result = $result->concat($barangJadi);
        }

        $queryFabric = null;
        $queryGeneral = null;

        if (in_array($kategori, ['all', 'fabric'])) {
            $queryFabric = $mysql_sb->table('bppb as a')
                ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
                ->join('masterdesc as sd', 's.id_gen', '=', 'sd.id')
                ->join('mastercolor as sc', 'sd.id_color', '=', 'sc.id')
                ->join('masterweight as sw', 'sc.id_weight', '=', 'sw.id')
                ->join('masterlength as sl', 'sw.id_length', '=', 'sl.id')
                ->join('masterwidth as swd', 'sl.id_width', '=', 'swd.id')
                ->join('mastercontents as mcnt', 'swd.id_contents', '=', 'mcnt.id')
                ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->where(function ($query) {
                    $query->where('a.bppbno_int', 'like', 'GK%')
                        ->orWhere('a.bppbno_int', 'like', 'OFC%')
                        ->orWhere('a.bppbno_int', 'like', 'GACC%');
                })
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->select($selectCommon(
                    "IFNULL(mcnt.kode_contents, mcnt.id)",
                    "mcnt.nama_contents",
                    "'FABRIC'",
                    "mcnt.id"
                ));
        }

        if (in_array($kategori, ['all', 'accesories'])) {
            $queryGeneral = $mysql_sb->table('bppb as a')
                ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
                ->join('masterdesc as sd', 's.id_gen', '=', 'sd.id')
                ->join('mastercolor as sc', 'sd.id_color', '=', 'sc.id')
                ->join('masterweight as sw', 'sc.id_weight', '=', 'sw.id')
                ->join('masterlength as sl', 'sw.id_length', '=', 'sl.id')
                ->join('masterwidth as swd', 'sl.id_width', '=', 'swd.id')
                ->join('mastercontents as mcnt', 'swd.id_contents', '=', 'mcnt.id')
                ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->where('a.bppbno_int', 'like', 'GEN%')
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->select($selectCommon(
                    "IFNULL(mcnt.kode_contents, mcnt.id)",
                    "mcnt.nama_contents",
                    "s.matclass",
                    "mcnt.id"
                ));
        }

        $detailQueries = array_filter([$queryFabric, $queryGeneral]);
        if (!empty($detailQueries)) {
            $unionDetail = array_shift($detailQueries);
            foreach ($detailQueries as $q) {
                $unionDetail = $unionDetail->unionAll($q);
            }

            $detailRows = $mysql_sb->table(DB::raw("({$unionDetail->toSql()}) as a"))
                ->mergeBindings($unionDetail)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    DB::raw("'' as kode_kantor"),
                    DB::raw("MAX(a.jenis_dokumen) as jenis_dokumen"),
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("NULL as ws"),
                    DB::raw("NULL as no_ws"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("a.trans_no as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("a.id_contents as id_item"),
                    DB::raw("MAX(a.kode_brg) as kode_brg"),
                    DB::raw("MAX(a.itemdesc) as itemdesc"),
                    DB::raw("MAX(a.itemdesc) as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(a.qty) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw("SUM(a.nilai_cmt) as nilai_cmt"),
                    DB::raw('COALESCE(mr.rate, 1) as rate'),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr'),
                    DB::raw('SUM(a.nilai_cmt * COALESCE(mr.rate, 1)) as nilai_cmt_idr')
                )
                ->groupBy('a.id_contents' , 'a.trans_no')
                ->orderBy('a.bcdate', 'ASC')
                ->orderBy('a.bcno', 'ASC')
                ->get();

            $result = $result->concat($detailRows);
        }

        // Sparepart & Mesin, Peralatan Kantor, Scrap
        $result = $result->concat($this->dataKategoriTambahan($kategori, $fromDate, $toDate, "AND a.jenis_dok = 'BC 3.0'"));

        return $result;
    }

    public function getDataBc261($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang)
    {
        $dateField = 'a.bppbdate';
        $mysql_sb = DB::connection('mysql_sb');

        $baseFilter = function ($query) {
            $query->where('a.cancel', 'N')
                ->where('a.jenis_dok', 'BC 2.6.1');
        };

        $wsExpr = "(SELECT act_costing.kpno
                    FROM so_det
                    LEFT JOIN so ON so_det.id_so = so.id
                    LEFT JOIN act_costing ON so.id_cost = act_costing.id
                    WHERE so_det.id = a.id_so_det)";

        $selectCommon = fn ($kodeBrgExpr, $itemdescExpr, $idContentsExpr, $matclassExpr) => [
            DB::raw("'BC 2.6.1' as jenis_dokumen"),
            DB::raw("LPAD(a.bcno, 6, '0') as bcno"),
            'a.bcdate',
            DB::raw("a.bppbno_int as trans_no"),
            'a.bppbdate',
            'd.supplier',
            DB::raw("$kodeBrgExpr as kode_brg"),
            DB::raw("$itemdescExpr as itemdesc"),
            'a.unit',
            DB::raw("ROUND(IFNULL(NULLIF(TRIM(a.qty), ''), 0)) as qty"),
            DB::raw("IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr"),
            DB::raw("ROUND(ROUND(a.price) * IFNULL(NULLIF(TRIM(a.qty), ''), 0), 2) as nilai_barang"),
            DB::raw("$idContentsExpr as id_contents"),
            DB::raw("$matclassExpr as matclass")
        ];

        $rateSubQuery = $mysql_sb->table('masterrate')
            ->select('tanggal', 'curr', 'rate')
            ->whereRaw("TRIM(UPPER(v_codecurr)) = 'PAJAK'")
            ->groupBy('tanggal', 'curr');

        $kategori = strtolower($kategoriBarang);
        $result = collect();

        if (in_array($kategori, ['all', 'barang_jadi', 'barang jadi'])) {
            $queryBarangJadi = $mysql_sb->table('bppb as a')
                ->join('so_det as sd', 'a.id_so_det', '=', 'sd.id')
                ->join('so', 'sd.id_so', '=', 'so.id')
                ->join('act_costing as ac', 'so.id_cost', '=', 'ac.id')
                ->leftJoin('masterproduct as msp', 'ac.id_product', '=', 'msp.id')
                ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->where('so.cancel_h', 'N')
                ->where('ac.aktif', 'Y')
                ->where('sd.cancel', 'N')
                ->whereRaw("a.bppbno_int LIKE 'FG%'")
                ->whereRaw("IFNULL(d.supplier, '') != 'BARANG JADI STOCK'")
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->select(array_merge(
                    $selectCommon(
                        "ac.kpno",
                        "CONCAT_WS(' - ', msp.product_item, ac.styleno)",
                        "a.id_item",
                        "'BARANG JADI'"
                    ),
                    [DB::raw("$wsExpr as ws")]
                ));

            $barangJadiDetail = $mysql_sb->table(DB::raw("({$queryBarangJadi->toSql()}) as a"))
                ->mergeBindings($queryBarangJadi)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    DB::raw("'' as kode_kantor"),
                    'a.jenis_dokumen',
                    'a.ws',
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("a.trans_no as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.kode_brg ORDER BY a.kode_brg SEPARATOR ', ') as kode_brg"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as itemdesc"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(ROUND(IFNULL(a.qty, 0))) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
                )
                ->groupBy('a.ws', 'a.trans_no')
                ->orderBy('a.ws', 'ASC')
                ->get();

            $result = $result->concat($barangJadiDetail);
        }

        if (in_array($kategori, ['all', 'fabric', 'accesories'])) {
            $queryBahanBaku = $mysql_sb->table('bppb as a')
                ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
                ->join('masterdesc as sd', 's.id_gen', '=', 'sd.id')
                ->join('mastercolor as sc', 'sd.id_color', '=', 'sc.id')
                ->join('masterweight as sw', 'sc.id_weight', '=', 'sw.id')
                ->join('masterlength as sl', 'sw.id_length', '=', 'sl.id')
                ->join('masterwidth as swd', 'sl.id_width', '=', 'swd.id')
                ->join('mastercontents as mcnt', 'swd.id_contents', '=', 'mcnt.id')
                ->join('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->whereRaw("a.bppbno_int NOT LIKE 'FG%'")
                ->whereBetween($dateField, [$fromDate, $toDate]);

            if ($kategori !== 'all') {
                $searchTerm = '%' . $kategori . '%';
                $queryBahanBaku->whereRaw("LOWER(s.matclass) LIKE ?", [$searchTerm]);
            }

            $queryBahanBaku->select(array_merge($selectCommon(
                "IFNULL(mcnt.kode_contents, mcnt.id)",
                "mcnt.nama_contents",
                "mcnt.id",
                "s.matclass"
                ),
                [DB::raw("$wsExpr as ws")]
            ));

            $bahanBaku = $mysql_sb->table(DB::raw("({$queryBahanBaku->toSql()}) as a"))
                ->mergeBindings($queryBahanBaku)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    DB::raw("'' as kode_kantor"),
                    DB::raw("MAX(a.jenis_dokumen) as jenis_dokumen"),
                    DB::raw("a.ws as ws"),
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("a.trans_no as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("a.id_contents as id_item"),
                    DB::raw("MAX(a.kode_brg) as kode_brg"),
                    DB::raw("MAX(a.itemdesc) as itemdesc"),
                    DB::raw("MAX(a.itemdesc) as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(ROUND(IFNULL(a.qty, 0))) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
                )
                ->groupBy('a.id_contents', 'a.trans_no')
                ->orderBy('a.bcdate', 'ASC')
                ->orderBy('a.bcno', 'ASC')
                ->get();

            $result = $result->concat($bahanBaku);
        }

        // Sparepart & Mesin, Peralatan Kantor, Scrap
        $result = $result->concat($this->dataKategoriTambahan($kategori, $fromDate, $toDate, "AND a.jenis_dok = 'BC 2.6.1'"));

        return $result;
    }

    public function getDataBc262($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang)
    {
        $dateField = 'a.bppbdate';
        $mysql_sb = DB::connection('mysql_sb');

        $baseFilter = function ($query) {
            $query->where('a.cancel', 'N')
                ->where('a.jenis_dok', 'BC 2.6.2');
        };

        $wsExpr = "(SELECT act_costing.kpno
                    FROM so_det
                    LEFT JOIN so ON so_det.id_so = so.id
                    LEFT JOIN act_costing ON so.id_cost = act_costing.id
                    WHERE so_det.id = a.id_so_det)";

        $selectCommon = fn ($kodeBrgExpr, $itemdescExpr, $idContentsExpr, $matclassExpr) => [
            DB::raw("'BC 2.6.2' as jenis_dokumen"),
            DB::raw("LPAD(a.bcno, 6, '0') as bcno"),
            'a.bcdate',
            DB::raw("a.bppbno_int as trans_no"),
            'a.bppbdate',
            'd.supplier',
            DB::raw("$kodeBrgExpr as kode_brg"),
            DB::raw("$itemdescExpr as itemdesc"),
            'a.unit',
            DB::raw("ROUND(IFNULL(NULLIF(TRIM(a.qty), ''), 0)) as qty"),
            DB::raw("IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr"),
            DB::raw("ROUND(ROUND(a.price) * IFNULL(NULLIF(TRIM(a.qty), ''), 0), 2) as nilai_barang"),
            DB::raw("$idContentsExpr as id_contents"),
            DB::raw("$matclassExpr as matclass")
        ];

        $rateSubQuery = $mysql_sb->table('masterrate')
            ->select('tanggal', 'curr', 'rate')
            ->whereRaw("TRIM(UPPER(v_codecurr)) = 'PAJAK'")
            ->groupBy('tanggal', 'curr');

        $kategori = strtolower($kategoriBarang);
        $result = collect();

        if (in_array($kategori, ['all', 'barang_jadi', 'barang jadi'])) {
            $queryBarangJadi = $mysql_sb->table('bppb as a')
                ->join('so_det as sd', 'a.id_so_det', '=', 'sd.id')
                ->join('so', 'sd.id_so', '=', 'so.id')
                ->join('act_costing as ac', 'so.id_cost', '=', 'ac.id')
                ->leftJoin('masterproduct as msp', 'ac.id_product', '=', 'msp.id')
                ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->where('so.cancel_h', 'N')
                ->where('ac.aktif', 'Y')
                ->where('sd.cancel', 'N')
                ->whereRaw("a.bppbno_int LIKE 'FG%'")
                ->whereRaw("IFNULL(d.supplier, '') != 'BARANG JADI STOCK'")
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->select(array_merge(
                    $selectCommon(
                        "ac.kpno",
                        "CONCAT_WS(' - ', msp.product_item, ac.styleno)",
                        "a.id_item",
                        "'BARANG JADI'"
                    ),
                    [DB::raw("$wsExpr as ws")]
                ));

            $barangJadiDetail = $mysql_sb->table(DB::raw("({$queryBarangJadi->toSql()}) as a"))
                ->mergeBindings($queryBarangJadi)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    DB::raw("'' as kode_kantor"),
                    'a.jenis_dokumen',
                    'a.ws',
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("a.trans_no as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.kode_brg ORDER BY a.kode_brg SEPARATOR ', ') as kode_brg"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as itemdesc"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(ROUND(IFNULL(a.qty, 0))) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
                )
                ->groupBy('a.ws', 'a.trans_no')
                ->orderBy('a.ws', 'ASC')
                ->get();

            $result = $result->concat($barangJadiDetail);
        }

        if (in_array($kategori, ['all', 'fabric', 'accesories'])) {
            $queryBahanBaku = $mysql_sb->table('bppb as a')
                ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
                ->join('masterdesc as sd', 's.id_gen', '=', 'sd.id')
                ->join('mastercolor as sc', 'sd.id_color', '=', 'sc.id')
                ->join('masterweight as sw', 'sc.id_weight', '=', 'sw.id')
                ->join('masterlength as sl', 'sw.id_length', '=', 'sl.id')
                ->join('masterwidth as swd', 'sl.id_width', '=', 'swd.id')
                ->join('mastercontents as mcnt', 'swd.id_contents', '=', 'mcnt.id')
                ->join('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->whereRaw("a.bppbno_int NOT LIKE 'FG%'")
                ->whereBetween($dateField, [$fromDate, $toDate]);

            if ($kategori !== 'all') {
                $searchTerm = '%' . $kategori . '%';
                $queryBahanBaku->whereRaw("LOWER(s.matclass) LIKE ?", [$searchTerm]);
            }

            $queryBahanBaku->select(array_merge($selectCommon(
                "IFNULL(mcnt.kode_contents, mcnt.id)",
                "mcnt.nama_contents",
                "mcnt.id",
                "s.matclass"
                ),
                [DB::raw("$wsExpr as ws")]
            ));

            $bahanBaku = $mysql_sb->table(DB::raw("({$queryBahanBaku->toSql()}) as a"))
                ->mergeBindings($queryBahanBaku)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    DB::raw("'' as kode_kantor"),
                    DB::raw("MAX(a.jenis_dokumen) as jenis_dokumen"),
                    DB::raw("a.ws as ws"),
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("a.trans_no as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("a.id_contents as id_item"),
                    DB::raw("MAX(a.kode_brg) as kode_brg"),
                    DB::raw("MAX(a.itemdesc) as itemdesc"),
                    DB::raw("MAX(a.itemdesc) as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(ROUND(IFNULL(a.qty, 0))) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
                )
                ->groupBy('a.id_contents', 'a.trans_no')
                ->orderBy('a.bcdate', 'ASC')
                ->orderBy('a.bcno', 'ASC')
                ->get();

            $result = $result->concat($bahanBaku);
        }

        // Sparepart & Mesin, Peralatan Kantor, Scrap
        $result = $result->concat($this->dataKategoriTambahan($kategori, $fromDate, $toDate, "AND a.jenis_dok = 'BC 2.6.2'"));

        return $result;
    }

    public function getDataBc27($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang)
    {
        $dateField = 'a.bppbdate';
        $mysql_sb = DB::connection('mysql_sb');

        $wsExpr = "(SELECT act_costing.kpno
                    FROM so_det
                    LEFT JOIN so ON so_det.id_so = so.id
                    LEFT JOIN act_costing ON so.id_cost = act_costing.id
                    WHERE so_det.id = a.id_so_det)";

        $selectCommon = fn ($kodeBrgExpr, $itemdescExpr, $idContentsExpr, $matclassExpr) => [
            DB::raw("'BC 2.7' as jenis_dokumen"),
            DB::raw("LPAD(a.bcno, 6, '0') as bcno"),
            'a.bcdate',
            DB::raw("IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no"),
            'a.bppbdate',
            'd.supplier',
            DB::raw("$kodeBrgExpr as kode_brg"),
            DB::raw("$itemdescExpr as itemdesc"),
            'a.unit',
            DB::raw("SUM(ROUND(IFNULL(a.qty, 0))) as qty"),
            DB::raw("IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr"),
            DB::raw("ROUND(SUM(a.qty * a.price), 2) as nilai_barang"),
            DB::raw("$idContentsExpr as id_contents"),
            DB::raw("$matclassExpr as matclass"),
            DB::raw("$wsExpr as ws")
        ];

        $rateSubQuery = $mysql_sb->table('masterrate')
            ->select('tanggal', 'curr', 'rate')
            ->whereRaw("TRIM(UPPER(v_codecurr)) = 'PAJAK'")
            ->groupBy('tanggal', 'curr');

        $kategori = strtolower($kategoriBarang);
        $result = collect();

        if (in_array($kategori, ['all', 'barang_jadi', 'barang jadi'])) {
            $queryBarangJadi = $mysql_sb->table('bppb as a')
                ->join('so_det as sd', 'a.id_so_det', '=', 'sd.id')
                ->join('so', 'sd.id_so', '=', 'so.id')
                ->join('act_costing as ac', 'so.id_cost', '=', 'ac.id')
                ->leftJoin('masterproduct as msp', 'ac.id_product', '=', 'msp.id')
                ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where('a.jenis_dok', 'BC 2.7')
                ->where('a.cancel', 'N')
                ->where('so.cancel_h', 'N')
                ->where('ac.aktif', 'Y')
                ->where('sd.cancel', 'N')
                ->where('a.bppbno_int', 'like', 'FG%')
                ->whereRaw("IFNULL(d.supplier, '') != 'BARANG JADI STOCK'")
                ->whereNotIn('a.tujuan', ['DIKEMBALIKAN', 'DISUBKONTRAKKAN'])
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->select($selectCommon(
                    "ac.kpno",
                    "CONCAT_WS(' - ', msp.product_item, ac.styleno)",
                    "a.id_item",
                    "'BARANG JADI'"
                ))
                ->groupBy('a.bcno', 'a.bppbno', 'ac.kpno', 'msp.product_item', 'ac.styleno', 'a.price', 'a.remark', 'a.tujuan');

            $barangJadiDetail = $mysql_sb->table(DB::raw("({$queryBarangJadi->toSql()}) as a"))
                ->mergeBindings($queryBarangJadi)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    DB::raw("'' as kode_kantor"),
                    'a.jenis_dokumen',
                    'a.ws',
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.trans_no ORDER BY a.trans_no SEPARATOR ', ') as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.kode_brg ORDER BY a.kode_brg SEPARATOR ', ') as kode_brg"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as itemdesc"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(ROUND(IFNULL(a.qty, 0))) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw('COALESCE(mr.rate, 1) as rate'),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
                )
                ->groupBy('a.ws', 'a.trans_no')
                ->orderBy('a.ws', 'ASC')
                ->get();

            $result = $result->concat($barangJadiDetail);
        }

        if (in_array($kategori, ['all', 'fabric', 'accesories'])) {
            $queryBahanBaku = $mysql_sb->table('bppb as a')
                ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
                ->join('masterdesc as sd', 's.id_gen', '=', 'sd.id')
                ->join('mastercolor as sc', 'sd.id_color', '=', 'sc.id')
                ->join('masterweight as sw', 'sc.id_weight', '=', 'sw.id')
                ->join('masterlength as sl', 'sw.id_length', '=', 'sl.id')
                ->join('masterwidth as swd', 'sl.id_width', '=', 'swd.id')
                ->join('mastercontents as mcnt', 'swd.id_contents', '=', 'mcnt.id')
                ->join('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where('a.jenis_dok', 'BC 2.7')
                ->where('a.cancel', 'N')
                ->whereNotIn('a.tujuan', ['DIKEMBALIKAN', 'DISUBKONTRAKKAN'])
                ->where('a.bppbno_int', 'not like', 'FG%')
                ->whereBetween($dateField, [$fromDate, $toDate]);

            if ($kategori !== 'all') {
                $searchTerm = '%' . $kategori . '%';
                $queryBahanBaku->whereRaw("LOWER(s.matclass) LIKE ?", [$searchTerm]);
            }

            $queryBahanBaku->select($selectCommon(
                "IFNULL(mcnt.kode_contents, mcnt.id)",
                "mcnt.nama_contents",
                "mcnt.id",
                "s.matclass"
            ))
            ->groupBy('a.bcno', 'a.bppbno', 'mcnt.id', 'a.price');

            $bahanBaku = $mysql_sb->table(DB::raw("({$queryBahanBaku->toSql()}) as a"))
                ->mergeBindings($queryBahanBaku)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    DB::raw("'' as kode_kantor"),
                    DB::raw("MAX(a.jenis_dokumen) as jenis_dokumen"),
                    'a.ws',
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.trans_no ORDER BY a.trans_no SEPARATOR ', ') as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("a.id_contents as id_item"),
                    DB::raw("MAX(a.kode_brg) as kode_brg"),
                    DB::raw("MAX(a.itemdesc) as itemdesc"),
                    DB::raw("MAX(a.itemdesc) as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(ROUND(IFNULL(a.qty, 0))) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw('COALESCE(mr.rate, 1) as rate'),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
                )
                ->groupBy('a.id_contents', 'a.trans_no')
                ->orderBy('a.bcdate', 'ASC')
                ->orderBy('a.bcno', 'ASC')
                ->get();

            $result = $result->concat($bahanBaku);
        }

        // Sparepart & Mesin, Peralatan Kantor, Scrap
        $result = $result->concat($this->dataKategoriTambahan($kategori, $fromDate, $toDate, "AND a.jenis_dok = 'BC 2.7' AND a.tujuan NOT IN ('DIKEMBALIKAN', 'DISUBKONTRAKKAN')"));

        return $result;
    }

    public function getDataBc25($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang)
    {
        $dateField = 'a.bppbdate';
        $mysql_sb = DB::connection('mysql_sb');

        $baseFilter = function ($query) {
            $query->where('a.jenis_dok', 'BC 2.5')
                    ->where('a.cancel', 'N');
        };

        $wsExpr = "(SELECT act_costing.kpno
                    FROM so_det
                    LEFT JOIN so ON so_det.id_so = so.id
                    LEFT JOIN act_costing ON so.id_cost = act_costing.id
                    WHERE so_det.id = a.id_so_det)";

        $selectCommon = fn ($kodeBrgExpr, $itemdescExpr, $idContentsExpr, $matclassExpr) => [
            DB::raw("'BC 2.5' as jenis_dokumen"),
            DB::raw("LPAD(a.bcno, 6, '0') as bcno"),
            'a.bcdate',
            DB::raw("IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no"),
            'a.bppbdate',
            'd.supplier',
            DB::raw("$kodeBrgExpr as kode_brg"),
            DB::raw("$itemdescExpr as itemdesc"),
            'a.unit',
            DB::raw("SUM(ROUND(IFNULL(a.qty, 0))) as qty"),
            DB::raw("IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr"),
            DB::raw("ROUND(SUM(a.qty * a.price), 2) as nilai_barang"),
            DB::raw("$idContentsExpr as id_contents"),
            DB::raw("$matclassExpr as matclass"),
            DB::raw("$wsExpr as ws")
        ];

        $kategori = strtolower($kategoriBarang);

        // Sparepart & Mesin, Peralatan Kantor, Scrap
        $tambahan = $this->dataKategoriTambahan($kategori, $fromDate, $toDate, "AND a.jenis_dok = 'BC 2.5'");

        if (!in_array($kategori, ['all', 'fabric', 'accesories'])) {
            return $tambahan;
        }

        $queryScrap = $mysql_sb->table('bppb as a')
            ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
            ->leftJoin('masterdesc as sd', 's.id_gen', '=', 'sd.id')
            ->leftJoin('mastercolor as sc', 'sd.id_color', '=', 'sc.id')
            ->leftJoin('masterweight as sw', 'sc.id_weight', '=', 'sw.id')
            ->leftJoin('masterlength as sl', 'sw.id_length', '=', 'sl.id')
            ->leftJoin('masterwidth as swd', 'sl.id_width', '=', 'swd.id')
            ->leftJoin('mastercontents as mcnt', 'swd.id_contents', '=', 'mcnt.id')
            ->join('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
            ->where($baseFilter)
            ->whereRaw("a.bppbno_int NOT LIKE 'FG%'")
            ->whereRaw($this->syaratBukanKategoriTambahan())
            ->whereBetween($dateField, [$fromDate, $toDate]);

        if ($kategori !== 'all') {
            $searchTerm = '%' . $kategori . '%';
            $queryScrap->whereRaw("LOWER(s.matclass) LIKE ?", [$searchTerm]);
        }

        $queryScrap->select($selectCommon(
            "IFNULL(mcnt.kode_contents, IF(s.goods_code != '' AND s.goods_code != '-' AND s.goods_code != '0', s.goods_code, CONCAT(s.mattype, s.id_item)))",
            "IFNULL(mcnt.nama_contents, s.itemdesc)",
            "IFNULL(mcnt.id, CONCAT('item_', s.id_item))",
            "s.matclass"
        ))
        ->groupBy('a.bcno', 'a.bppbno', DB::raw('IFNULL(mcnt.id, s.id_item)'));

        $unionQuery = $queryScrap;

        $rateSubQuery = $mysql_sb->table('masterrate')
            ->select('tanggal', 'curr', 'rate')
            ->whereRaw("TRIM(UPPER(v_codecurr)) = 'PAJAK'")
            ->groupBy('tanggal', 'curr');

        return $mysql_sb->table(DB::raw("({$unionQuery->toSql()}) as a"))
            ->mergeBindings($unionQuery)
            ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                $join->on('mr.tanggal', '=', 'a.bcdate')
                    ->on('mr.curr', '=', 'a.curr');
            })
            ->select(
                DB::raw("'' as kode_kantor"),
                DB::raw("MAX(a.jenis_dokumen) as jenis_dokumen"),
                DB::raw("MAX(a.matclass) as matclass"),
                DB::raw("MAX(a.matclass) as kategori_barang"),
                'a.ws',
                DB::raw("MAX(a.bcno) as bcno"),
                DB::raw("MAX(a.bcno) as nomor_daftar"),
                DB::raw("MIN(a.bcdate) as bcdate"),
                DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                DB::raw("MAX(a.trans_no) as trans_no"),
                DB::raw("GROUP_CONCAT(DISTINCT a.trans_no ORDER BY a.trans_no SEPARATOR ', ') as nomor_bpb"),
                DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                DB::raw("a.id_contents as id_item"),
                DB::raw("MAX(a.kode_brg) as kode_brg"),
                DB::raw("MAX(a.itemdesc) as itemdesc"),
                DB::raw("MAX(a.itemdesc) as uraian_barang"),
                DB::raw("MAX(a.unit) as unit"),
                DB::raw("MAX(a.unit) as jenis_satuan"),
                DB::raw("SUM(a.qty) as qty"),
                DB::raw("SUM(a.qty) as jumlah_satuan"),
                DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                DB::raw('COALESCE(mr.rate, 1) as rate'),
                DB::raw('COALESCE(mr.rate, 1) as kurs'),
                DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
            )
            ->groupBy('a.id_contents', 'a.trans_no')
            ->orderBy('a.bcdate', 'ASC')
            ->orderBy('a.bcno', 'ASC')
            ->get()
            ->concat($tambahan);
    }

    public function getDataBc41($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang)
    {
        $dateField = 'a.bppbdate';
        $mysql_sb = DB::connection('mysql_sb');

        $baseFilter = function ($query) {
            $query->where('a.jenis_dok', 'BC 4.1')
                    ->where('a.cancel', 'N');
        };

        $jenisDokExpr = "
            CASE
                WHEN UPPER(a.remark) LIKE '%SEWA%' THEN 'BC 4.1 SEWA'
                WHEN UPPER(a.tujuan) LIKE '%SUBKON%' THEN 'BC 4.1 SUBKON'
                ELSE 'BC 4.1 LOKAL'
            END
        ";

        $wsExpr = "(SELECT act_costing.kpno
                    FROM so_det
                    LEFT JOIN so ON so_det.id_so = so.id
                    LEFT JOIN act_costing ON so.id_cost = act_costing.id
                    WHERE so_det.id = a.id_so_det)";

        $selectCommon = fn ($kodeBrgExpr, $itemdescExpr, $idContentsExpr, $matclassExpr) => [
            DB::raw("$jenisDokExpr as jenis_dokumen"),
            DB::raw("LPAD(a.bcno, 6, '0') as bcno"),
            'a.bcdate',
            DB::raw("IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no"),
            'a.bppbdate',
            'd.supplier',
            DB::raw("$kodeBrgExpr as kode_brg"),
            DB::raw("$itemdescExpr as itemdesc"),
            'a.unit',
            DB::raw("SUM(ROUND(IFNULL(a.qty, 0))) as qty"),
            DB::raw("IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr"),
            DB::raw("ROUND(SUM(a.qty * a.price), 2) as nilai_barang"),
            DB::raw("$idContentsExpr as id_contents"),
            DB::raw("$matclassExpr as matclass"),
            DB::raw("$wsExpr as ws")
        ];

        $rateSubQuery = $mysql_sb->table('masterrate')
            ->select('tanggal', 'curr', 'rate')
            ->whereRaw("TRIM(UPPER(v_codecurr)) = 'PAJAK'")
            ->groupBy('tanggal', 'curr');

        $kategori = strtolower($kategoriBarang);
        $result = collect();

        if (in_array($kategori, ['all', 'fabric', 'accesories'])) {
            $queryBahanBaku = $mysql_sb->table('bppb as a')
                ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
                ->leftJoin('masterdesc as sd', 's.id_gen', '=', 'sd.id')
                ->leftJoin('mastercolor as sc', 'sd.id_color', '=', 'sc.id')
                ->leftJoin('masterweight as sw', 'sc.id_weight', '=', 'sw.id')
                ->leftJoin('masterlength as sl', 'sw.id_length', '=', 'sl.id')
                ->leftJoin('masterwidth as swd', 'sl.id_width', '=', 'swd.id')
                ->leftJoin('mastercontents as mcnt', 'swd.id_contents', '=', 'mcnt.id')
                ->join('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->whereRaw("a.bppbno_int NOT LIKE 'FG%'")
                ->whereRaw($this->syaratBukanKategoriTambahan());

            if ($kategori !== 'all') {
                $searchTerm = '%' . $kategori . '%';
                $queryBahanBaku->whereRaw("LOWER(s.matclass) LIKE ?", [$searchTerm]);
            }

            $queryBahanBaku->select($selectCommon(
                "IFNULL(mcnt.kode_contents, IF(s.goods_code != '' AND s.goods_code != '-' AND s.goods_code != '0', s.goods_code, CONCAT(s.mattype, s.id_item)))",
                "IFNULL(mcnt.nama_contents, s.itemdesc)",
                "IFNULL(mcnt.id, CONCAT('item_', s.id_item))",
                "s.matclass"
            ))
            ->groupBy('a.bcno', 'a.bppbno', DB::raw('IFNULL(mcnt.id, s.id_item)'), 'a.price', 'a.remark', 'a.tujuan');

            $bahanBaku = $mysql_sb->table(DB::raw("({$queryBahanBaku->toSql()}) as a"))
                ->mergeBindings($queryBahanBaku)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    DB::raw("'' as kode_kantor"),
                    DB::raw("MAX(a.jenis_dokumen) as jenis_dokumen"),
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    'a.ws',
                    DB::raw("NULL as no_ws"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.trans_no ORDER BY a.trans_no SEPARATOR ', ') as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("a.id_contents as id_item"),
                    DB::raw("MAX(a.kode_brg) as kode_brg"),
                    DB::raw("MAX(a.itemdesc) as itemdesc"),
                    DB::raw("MAX(a.itemdesc) as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(a.qty) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw('COALESCE(mr.rate, 1) as rate'),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
                )
                ->groupBy('a.id_contents', 'a.trans_no')
                ->orderBy('a.bcdate', 'ASC')
                ->orderBy('a.bcno', 'ASC')
                ->get();

            $result = $result->concat($bahanBaku);
        }

        if (in_array($kategori, ['all', 'barang_jadi', 'barang jadi'])) {
            $queryBarangJadi = $mysql_sb->table('bppb as a')
                ->join('so_det as sd', 'a.id_so_det', '=', 'sd.id')
                ->join('so', 'sd.id_so', '=', 'so.id')
                ->join('act_costing as ac', 'so.id_cost', '=', 'ac.id')
                ->leftJoin('masterproduct as msp', 'ac.id_product', '=', 'msp.id')
                ->leftJoin('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
                ->where($baseFilter)
                ->where('so.cancel_h', 'N')
                ->where('ac.aktif', 'Y')
                ->where('sd.cancel', 'N')
                ->whereBetween($dateField, [$fromDate, $toDate])
                ->whereRaw("a.bppbno_int LIKE 'FG%'")
                ->whereRaw("IFNULL(d.supplier, '') != 'BARANG JADI STOCK'")
                ->select($selectCommon(
                    "ac.kpno",
                    "CONCAT_WS(' - ', msp.product_item, ac.styleno)",
                    "a.id_item",
                    "'BARANG JADI'"
                ))
                ->groupBy('a.bcno', 'a.bppbno', 'ac.kpno', 'msp.product_item', 'ac.styleno', 'a.price', 'a.remark', 'a.tujuan');

            $barangJadiDetail = $mysql_sb->table(DB::raw("({$queryBarangJadi->toSql()}) as a"))
                ->mergeBindings($queryBarangJadi)
                ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                    $join->on('mr.tanggal', '=', 'a.bcdate')
                        ->on('mr.curr', '=', 'a.curr');
                })
                ->select(
                    'a.jenis_dokumen',
                    'a.ws',
                    DB::raw("MAX(a.matclass) as matclass"),
                    DB::raw("MAX(a.matclass) as kategori_barang"),
                    DB::raw("MAX(a.bcno) as bcno"),
                    DB::raw("MAX(a.bcno) as nomor_daftar"),
                    DB::raw("MIN(a.bcdate) as bcdate"),
                    DB::raw("MIN(a.bcdate) as tanggal_daftar"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as supplier"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.supplier ORDER BY a.supplier SEPARATOR ', ') as nama_pengirim"),
                    DB::raw("MAX(a.trans_no) as trans_no"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.trans_no ORDER BY a.trans_no SEPARATOR ', ') as nomor_bpb"),
                    DB::raw("MIN(a.bppbdate) as tanggal_bpb"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.kode_brg ORDER BY a.kode_brg SEPARATOR ', ') as kode_brg"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as itemdesc"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.itemdesc ORDER BY a.itemdesc SEPARATOR ', ') as uraian_barang"),
                    DB::raw("MAX(a.unit) as unit"),
                    DB::raw("MAX(a.unit) as jenis_satuan"),
                    DB::raw("SUM(a.qty) as qty"),
                    DB::raw("SUM(a.qty) as jumlah_satuan"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as curr"),
                    DB::raw("GROUP_CONCAT(DISTINCT a.curr) as kode_valuta"),
                    DB::raw("SUM(a.nilai_barang) as nilai_barang"),
                    DB::raw('COALESCE(mr.rate, 1) as rate'),
                    DB::raw('COALESCE(mr.rate, 1) as kurs'),
                    DB::raw('SUM(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
                )
                ->groupBy('a.ws', 'a.trans_no')
                ->orderBy('a.ws', 'ASC')
                ->get();

            $result = $result->concat($barangJadiDetail);
        }

        // Sparepart & Mesin, Peralatan Kantor, Scrap
        $result = $result->concat($this->dataKategoriTambahan($kategori, $fromDate, $toDate, "AND a.jenis_dok = 'BC 4.1'", $jenisDokExpr));

        return $result;
    }

    // public function exportExcel($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang, $kategori)
    // {
    //     ini_set('memory_limit', '1024M');
    //     ini_set('max_execution_time', '3600');

    //     $cleanKategori = preg_replace('/[^a-zA-Z0-9]/', '', $kategori);
    //     $methodName = 'getData' . ucfirst($cleanKategori);

    //     $data = $this->$methodName($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang);
    //     $fileName = 'laporan-pengeluaran';

    //     $excel = FastExcel::create($fileName);
    //     $sheet = $excel->sheet();

    //     $sheet->writeRow(
    //         ['PT NIRWANA ALABARE GARMENT'],
    //         [
    //             'font-style' => 'bold',
    //             'font-size'  => 14,
    //             'halign'     => 'center',
    //             'valign'     => 'center',
    //         ]
    //     );

    //     $sheet->writeRow(
    //         ['LAPORAN PENGELUARAN '.strtoupper($cleanKategori).''],
    //         [
    //             'font-style' => 'bold',
    //             'font-size'  => 14,
    //             'halign'     => 'center',
    //             'valign'     => 'center',
    //         ]
    //     );

    //     $sheet->writeRow(
    //         ['Periode ' . $fromDate . ' s/d ' . $toDate],
    //         [
    //             'halign' => 'center',
    //         ]
    //     );

    //     $sheet->writeRow(['']);

    //     $sheet->writeRow([
    //         'No',
    //         'Jenis Dokumen',
    //         'Kategori Barang',
    //         'Nomor Daftar',
    //         'Tanggal Daftar',
    //         'Nama Penerima',
    //         'No BPB',
    //         'Tanggal BPB',
    //         'WS',
    //         'ID Content',
    //         'Uraian Barang',
    //         'Jenis Satuan',
    //         'Jumlah Satuan',
    //         'Kode Valuta',
    //         'Nilai Barang',
    //         'Kurs',
    //         'Nilai Barang IDR',
    //     ], [
    //         'font-style' => 'bold',
    //         'border'     => 'thin',
    //         'halign'     => 'center',
    //         'valign'     => 'center',
    //     ]);

    //     $no = 1;
    //     foreach ($data as $row) {
    //         $rows = [
    //             $no++,
    //             $row->jenis_dokumen ?? '-',
    //             $row->kategori_barang ?? '-',
    //             $row->nomor_daftar ?? '-',
    //             ($row->tanggal_daftar && $row->tanggal_daftar != '0000-00-00' && $row->tanggal_daftar != '0000-00-00 00:00:00') ? date('d-m-Y', strtotime($row->tanggal_daftar)) : '00-00-0000',
    //             $row->nama_pengirim ?? '-',
    //             $row->nomor_bpb ?? '-',
    //             ($row->tanggal_bpb && $row->tanggal_bpb != '0000-00-00' && $row->tanggal_bpb != '0000-00-00 00:00:00') ? date('d-m-Y', strtotime($row->tanggal_bpb)) : '00-00-0000',
    //             $row->ws ?? '-',
    //             $row->id_item ?? '-',
    //             $row->uraian_barang ?? '-',
    //             $row->jenis_satuan ?? '-',
    //             (float) ($row->jumlah_satuan ?? 0),
    //             $row->kode_valuta ?? '-',
    //             (float) ($row->nilai_barang ?? 0),
    //             (float) ($row->kurs ?? 0),
    //             (float) ($row->nilai_barang_idr ?? 0),
    //         ];

    //         $sheet->writeRow($rows, [ 'border' => 'thin', ] );
    //     }

    //     foreach (range('A', 'J') as $col) {
    //         $sheet->setColWidth($col, 20);
    //     }

    //     return $excel->download();
    // }

    public function exportExcel($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang, $kategori)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        $cleanKategori = preg_replace('/[^a-zA-Z0-9]/', '', $kategori);
        $methodName = 'getData' . ucfirst($cleanKategori);

        $data = $this->$methodName($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang);
        $fileName = 'laporan-pengeluaran-pabean-' . date('YmdHis');

        $excel = FastExcel::create($fileName);
        $sheet = $excel->sheet();

        $sheet->writeRow(
            ['PT NIRWANA ALABARE GARMENT'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->writeRow(
            ['LAPORAN PENGELUARAN REKAP'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->writeRow(['Periode ' . $fromDate . ' s/d ' . $toDate]);
        $sheet->writeRow(['']);


        $sheet->writeRow([
            'No',
            'Dokumen Pabean',
            '',
            '',
            'Bukti Penerimaan Barang',
            '',
            'Penerima Barang',
            'Kode Barang',
            'Nama Barang',
            'Jumlah',
            'Sat',
            'Val',
            'Nilai (IDR)',
            'Kategori',
            'Keterangan'
        ],
        [
          'font-style' => 'bold',
          'border' => 'thin',
          'halign' => 'center'
        ]);

        $sheet->writeRow([
            '',
            'Jenis',
            'Nomor',
            'Tanggal',
            'Nomor',
            'Tanggal',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            ''
        ],
        ['font-style' => 'bold',
          'border' => 'thin',
          'halign' => 'center'
        ]);

        $sheet->mergeCells('B5:D5');
        $sheet->mergeCells('E5:F5');

        $sheet->mergeCells('A5:A6');
        $sheet->mergeCells('G5:G6');
        $sheet->mergeCells('H5:H6');
        $sheet->mergeCells('I5:I6');
        $sheet->mergeCells('J5:J6');
        $sheet->mergeCells('K5:K6');
        $sheet->mergeCells('L5:L6');
        $sheet->mergeCells('M5:M6');
        $sheet->mergeCells('N5:N6');
        $sheet->mergeCells('O5:O6');

        $no = 1;
        foreach ($data as $row) {
            $rows = [
                $no++,
                $row->jenis_dokumen ?? '-',
                ReportBcDokumen::nomor($row),
                ReportBcDokumen::tanggal($row),
                $row->nomor_bpb ?? '-',
                ($row->tanggal_bpb && $row->tanggal_bpb != '0000-00-00' && $row->tanggal_bpb != '0000-00-00 00:00:00') ? date('d-m-Y', strtotime($row->tanggal_bpb)) : '-',
                $row->nama_pengirim ?? '-',
                $row->id_item ?? '-',
                $row->uraian_barang ?? '-',
                ReportBcNumber::format($row->jumlah_satuan ?? 0),
                $row->jenis_satuan ?? '-',
                $row->kode_valuta ?? '-',
                ReportBcNumber::format($row->nilai_barang_idr ?? 0),
                $row->kategori_barang ?? '-',
                $row->keterangan ?? '-'
            ];

            $sheet->writeRow($rows, [ 'border' => 'thin' ]);
        }

        foreach (range('A', 'O') as $col) {
            $sheet->setColWidth($col, 15);
        }
        $sheet->setColWidth('G', 30);
        $sheet->setColWidth('I', 35);

        return $excel->download();
    }

    public function getData(string $fromDate, string $toDate): array
    {
        $dateField = 'a.bcdate';
        $mysql_sb  = DB::connection('mysql_sb');

        $caseJenisDokumen = "
            CASE
                WHEN a.jenis_dok = 'BC 3.0' THEN 'BC 3.0'
                WHEN a.jenis_dok = 'BC 2.6.1' AND a.bcno != '-' THEN 'BC 2.6.1 KELUAR'
                WHEN a.jenis_dok = 'BC 2.7' AND a.tujuan NOT IN ('DIKEMBALIKAN', 'DISUBKONTRAKKAN') THEN 'BC 2.7 OUT'
                WHEN a.jenis_dok = 'BC 2.5' AND SUBSTRING(a.bppbno, 4, 2) = 'FG' THEN 'BC 2.5 FG'
                WHEN a.jenis_dok = 'BC 2.5' THEN 'BC 2.5 SCRAP'
                WHEN a.jenis_dok = 'BC 3.3' THEN 'BC 3.3'
                WHEN a.jenis_dok = 'BC 4.1' AND UPPER(a.remark) LIKE '%SEWA%' THEN 'BC 4.1 SEWA'
                WHEN a.jenis_dok = 'BC 4.1' AND UPPER(a.tujuan) LIKE '%SUBKON%' THEN 'BC 4.1 SUBKON'
                WHEN a.jenis_dok = 'BC 4.1' THEN 'BC 4.1 LOKAL'
                ELSE a.jenis_dok
            END
        ";

        $selectData = fn ($kodeBrgExpr, $itemdescExpr, $idItemExpr, $matclassExpr) => [
            DB::raw("$caseJenisDokumen as jenis_dokumen"),
            DB::raw("LPAD(a.bcno, 6, '0') as bcno"),
            'a.bcdate',
            DB::raw("IF(a.bppbno_int != '', a.bppbno_int, a.bppbno) as trans_no"),
            'a.bppbdate',
            'd.supplier',
            DB::raw("$kodeBrgExpr as kode_brg"),
            DB::raw("$itemdescExpr as itemdesc"),
            'a.unit',
            DB::raw("SUM(a.qty) as qty"),
            DB::raw("IFNULL(NULLIF(TRIM(a.curr), ''), a.curr) as curr"),
            DB::raw("ROUND(SUM(a.qty * a.price), 2) as nilai_barang"),
            DB::raw("$idItemExpr as id_item"),
            DB::raw("$matclassExpr as matclass"),
        ];

        $queryBahanBaku = $mysql_sb->table('bppb as a')
            ->join('masteritem as s', 'a.id_item', '=', 's.id_item')
            ->join('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
            ->where('a.jenis_dok', '!=', 'INHOUSE')
            ->where(function ($query) {
                $query->where('a.jenis_dok', '!=', 'BC 2.7')
                    ->orWhereNotIn('a.tujuan', ['DIKEMBALIKAN', 'DISUBKONTRAKKAN']);
            })
            ->whereRaw("SUBSTRING(a.bppbno, 4, 2) != 'FG'")
            ->whereRaw("a.cancel != 'Y'")
            ->whereBetween($dateField, [$fromDate, $toDate])
            ->select($selectData(
                "IF(s.goods_code != '' AND s.goods_code != '-' AND s.goods_code != '0', s.goods_code, CONCAT(s.mattype, s.id_item))",
                's.itemdesc',
                'a.id_item',
                's.matclass'
            ))
            ->groupBy('a.bcno', 'a.bppbno', 'a.id_item', 'a.price', 'a.jenis_dok', 'a.remark', 'a.tujuan');

        $queryBarangJadi = $mysql_sb->table('bppb as a')
            ->join('masterstyle as s', 'a.id_item', '=', 's.id_item')
            ->join('mastersupplier as d', 'a.id_supplier', '=', 'd.id_supplier')
            ->where('a.jenis_dok', '!=', 'INHOUSE')
            ->where(function ($query) {
                $query->where('a.jenis_dok', '!=', 'BC 2.7')
                    ->orWhereNotIn('a.tujuan', ['DIKEMBALIKAN', 'DISUBKONTRAKKAN']);
            })
            ->whereRaw("SUBSTRING(a.bppbno, 4, 2) = 'FG'")
            ->whereRaw("a.cancel != 'Y'")
            ->whereBetween($dateField, [$fromDate, $toDate])
            ->select($selectData(
                "IF(s.goods_code != '' AND s.goods_code != '-' AND s.goods_code != '0', s.goods_code, CONCAT('FG ', s.id_item))",
                's.itemname',
                's.id_so_det',
                "'BARANG JADI'"
            ))
            ->groupBy('a.bcno', 'a.bppbno', 'a.id_item', 'a.price', 'a.jenis_dok', 'a.remark', 'a.tujuan');

        $unionQuery = $queryBahanBaku->unionAll($queryBarangJadi);

        $rateSubQuery = $mysql_sb->table('masterrate')
            ->select('tanggal', 'curr', 'rate')
            ->whereRaw("TRIM(UPPER(v_codecurr)) = 'PAJAK'")
            ->groupBy('tanggal', 'curr');

        return $mysql_sb->table(DB::raw("({$unionQuery->toSql()}) as a"))
            ->mergeBindings($unionQuery)
            ->leftJoinSub($rateSubQuery, 'mr', function ($join) {
                $join->on('mr.tanggal', '=', 'a.bcdate')
                    ->on('mr.curr', '=', 'a.curr');
            })
            ->select(
                'a.jenis_dokumen',
                'a.matclass as kategori_barang',
                'a.bcno as nomor_daftar',
                'a.bcdate as tanggal_daftar',
                'a.trans_no as nomor_bpb',
                'a.curr as kode_valuta',
                'a.nilai_barang',
                DB::raw('COALESCE(mr.rate, 1) as kurs'),
                DB::raw('(a.nilai_barang * COALESCE(mr.rate, 1)) as nilai_barang_idr')
            )
            ->get()
            ->toArray();
    }

}
