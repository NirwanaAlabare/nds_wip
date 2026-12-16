<?php

namespace App\Services\ReportBc;

use Illuminate\Support\Facades\DB;
use \avadim\FastExcelLaravel\Excel as FastExcel;
use Carbon\Carbon;


class MutasiService
{
    const TGL_CUTOFF_BJ_MERGE = '2025-11-01';


    public function getDataMutasiBahanBaku($fromDate, $toDate, $kategoriBarang)
    {
        $mysql_sb = DB::connection('mysql_sb');
        $kategori = strtolower($kategoriBarang);
        $result = collect();

        $contentJoinFromMi = "
            INNER JOIN masterdesc bd ON bd.id = mi.id_gen
            INNER JOIN mastercolor mc2 ON mc2.id = bd.id_color
            INNER JOIN masterweight mw ON mw.id = mc2.id_weight
            INNER JOIN masterlength ml ON ml.id = mw.id_length
            INNER JOIN masterwidth mwd ON mwd.id = ml.id_width
            INNER JOIN mastercontents mcnt ON mcnt.id = mwd.id_contents
        ";

        // ===== FABRIC: group by mastercontents.id + unit =====
        if (in_array($kategori, ['all', 'semua', 'fabric'])) {
            $contentJoin = "
                INNER JOIN masteritem mi ON mi.id_item = b.id_item
                $contentJoinFromMi
            ";

            $sqlFabric = "
                SELECT isi.id_contents AS id_item, mc.kode_contents AS goods_code, mc.nama_contents AS itemdesc, isi.unit,
                    ROUND(SUM(isi.sain) - SUM(isi.saout), 2) AS saldoawal,
                    ROUND(SUM(isi.qtyin), 2) AS qtyterima,
                    ROUND(SUM(isi.qtyout), 2) AS qtykeluar,
                    ROUND((SUM(isi.sain) - SUM(isi.saout)) + SUM(isi.qtyin) - SUM(isi.qtyout), 2) AS saldoakhir,
                    NULL AS kpno
                FROM (
                    -- 1. Saldo Awal Master (Stok Awal Statis)
                    SELECT mcnt.id AS id_contents, SUM(b.qty) AS sain, 0 AS saout, 0 AS qtyin, 0 AS qtyout, b.unit
                    FROM whs_sa_fabric b
                    $contentJoin
                    GROUP BY mcnt.id, b.unit

                    UNION ALL

                    -- 2. Saldo Awal Masuk (< fromDate)
                    SELECT mcnt.id AS id_contents, SUM(b.qty_good + COALESCE(b.qty_reject, 0)) AS sain, 0 AS saout, 0 AS qtyin, 0 AS qtyout, b.unit
                    FROM whs_inmaterial_fabric_det b
                    INNER JOIN whs_inmaterial_fabric h ON h.no_dok = b.no_dok
                    $contentJoin
                    WHERE h.tgl_dok < ?
                    AND b.status != 'N' AND h.status != 'cancel'
                    GROUP BY mcnt.id, b.unit

                    UNION ALL

                    -- 3. Saldo Awal Keluar (< fromDate)
                    SELECT mcnt.id AS id_contents, 0 AS sain, SUM(b.qty_out) AS saout, 0 AS qtyin, 0 AS qtyout, b.satuan AS unit
                    FROM whs_bppb_det b
                    INNER JOIN whs_bppb_h h ON h.no_bppb = b.no_bppb
                    $contentJoin
                    WHERE h.tgl_bppb < ?
                    AND LEFT(h.no_bppb, 2) = 'GK' AND b.status != 'N' AND h.status != 'cancel'
                    GROUP BY mcnt.id, b.satuan

                    UNION ALL

                    -- 4. Penerimaan Range Tanggal
                    SELECT mcnt.id AS id_contents, 0 AS sain, 0 AS saout, SUM(b.qty_good + COALESCE(b.qty_reject, 0)) AS qtyin, 0 AS qtyout, b.unit
                    FROM whs_inmaterial_fabric_det b
                    INNER JOIN whs_inmaterial_fabric h ON h.no_dok = b.no_dok
                    $contentJoin
                    WHERE h.tgl_dok BETWEEN ? AND ?
                    AND b.status != 'N' AND h.status != 'cancel'
                    GROUP BY mcnt.id, b.unit

                    UNION ALL

                    -- 5. Pengeluaran Range Tanggal
                    SELECT mcnt.id AS id_contents, 0 AS sain, 0 AS saout, 0 AS qtyin, SUM(b.qty_out) AS qtyout, b.satuan AS unit
                    FROM whs_bppb_det b
                    INNER JOIN whs_bppb_h h ON h.no_bppb = b.no_bppb
                    $contentJoin
                    WHERE h.tgl_bppb BETWEEN ? AND ?
                    AND LEFT(h.no_bppb, 2) = 'GK' AND b.status != 'N' AND h.status != 'cancel'
                    GROUP BY mcnt.id, b.satuan
                ) isi
                LEFT JOIN mastercontents mc ON mc.id = isi.id_contents
                GROUP BY isi.id_contents, isi.unit
                HAVING saldoawal != 0 OR qtyterima != 0 OR qtykeluar != 0 -- Opsional: Menyembunyikan item yang mutasinya 0 semua
            ";

            $bindingsFabric = [
                $fromDate,           // 2. Saldo awal masuk (< fromDate)
                $fromDate,           // 3. Saldo awal keluar (< fromDate)
                $fromDate, $toDate,  // 4. Penerimaan (Between)
                $fromDate, $toDate,  // 5. Pengeluaran (Between)
            ];

            $fabricRows = $mysql_sb->select($sqlFabric, $bindingsFabric);
            $result = $result->concat($fabricRows);
        }

        // ===== ACCESSORIES: group by mastercontents.id + unit =====
        if (in_array($kategori, ['all', 'semua', 'accesories', 'accessories'])) {
            $contentJoin = "
                INNER JOIN masteritem mi ON mi.id_item = b.id_item
                $contentJoinFromMi
            ";

            $sqlAcc = "
                SELECT isi.id_contents AS id_item, mc.kode_contents AS goods_code, mc.nama_contents AS itemdesc, isi.unit,
                    SUM(isi.sain) - SUM(isi.saout) AS saldoawal,
                    SUM(isi.qtyin) AS qtyterima,
                    SUM(isi.qtyout) AS qtykeluar,
                    (SUM(isi.sain) - SUM(isi.saout)) + SUM(isi.qtyin) - SUM(isi.qtyout) AS saldoakhir,
                    NULL AS kpno
                FROM (
                    -- 1. Saldo Awal Masuk (< fromDate)
                    SELECT mcnt.id AS id_contents, SUM(b.qty) AS sain, 0 AS saout, 0 AS qtyin, 0 AS qtyout, b.unit
                    FROM bpb b
                    $contentJoin
                    WHERE b.bpbdate < ?
                    AND b.cancel = 'N'
                    AND mi.matclass IN ('ACCESORIES PACKING', 'ACCESORIES SEWING')
                    GROUP BY mcnt.id, b.unit

                    UNION ALL

                    -- 2. Saldo Awal Keluar (< fromDate)
                    SELECT mcnt.id AS id_contents, 0 AS sain, SUM(b.qty) AS saout, 0 AS qtyin, 0 AS qtyout, b.unit
                    FROM bppb b
                    $contentJoin
                    WHERE b.bppbdate < ?
                    AND b.cancel = 'N'
                    AND mi.matclass IN ('ACCESORIES PACKING', 'ACCESORIES SEWING')
                    GROUP BY mcnt.id, b.unit

                    UNION ALL

                    -- 3. Penerimaan (Range Tanggal)
                    SELECT mcnt.id AS id_contents, 0 AS sain, 0 AS saout, SUM(b.qty) AS qtyin, 0 AS qtyout, b.unit
                    FROM bpb b
                    $contentJoin
                    WHERE b.bpbdate >= ? AND b.bpbdate <= ?
                    AND b.cancel = 'N'
                    AND mi.matclass IN ('ACCESORIES PACKING', 'ACCESORIES SEWING')
                    GROUP BY mcnt.id, b.unit

                    UNION ALL

                    -- 4. Pengeluaran (Range Tanggal)
                    SELECT mcnt.id AS id_contents, 0 AS sain, 0 AS saout, 0 AS qtyin, SUM(b.qty) AS qtyout, b.unit
                    FROM bppb b
                    $contentJoin
                    WHERE b.bppbdate >= ? AND b.bppbdate <= ?
                    AND b.cancel = 'N'
                    AND mi.matclass IN ('ACCESORIES PACKING', 'ACCESORIES SEWING')
                    GROUP BY mcnt.id, b.unit
                ) isi
                LEFT JOIN mastercontents mc ON mc.id = isi.id_contents
                GROUP BY isi.id_contents, isi.unit
            ";

            $accRows = $mysql_sb->select($sqlAcc, [
                $fromDate,
                $fromDate,
                $fromDate, $toDate,
                $fromDate, $toDate,
            ]);

            $result = $result->concat($accRows);
        }

        return $result;
    }

    public function getDataMutasiBarangJadi($fromDate, $toDate, $kategoriBarang, $filterInhouse = false)
    {
        $mysql_sb = DB::connection('mysql_sb');

        $whereCategory = "1=1";
        if (strtolower($kategoriBarang) === 'garment') {
            $whereCategory = "ms.kategori = 'GARMENT'";
        } elseif (strtolower($kategoriBarang) === 'sample') {
            $whereCategory = "ms.kategori = 'SAMPLE'";
        } elseif (strtolower($kategoriBarang) === 'kain') {
            $whereCategory = "ms.kategori = 'KAIN'";
        }


        $sql = "
            SELECT
                ms.goods_code, ms.itemname, ms.styleno, ms.kpno,
                GROUP_CONCAT(DISTINCT ms.color ORDER BY ms.color SEPARATOR ', ') AS color,
                GROUP_CONCAT(DISTINCT ms.size ORDER BY ms.size SEPARATOR ', ') AS size,
                MAX(ms.country) AS country,
                GROUP_CONCAT(DISTINCT mutasi.id_so_det ORDER BY mutasi.id_so_det SEPARATOR ', ') AS id_so_det,
                sbws.product_item,
                sbws.product_group,
                SUM(saldo_awal) AS saldoawal,
                SUM(penerimaan) AS qtyterima,
                SUM(pengeluaran) AS qtykeluar,
                SUM(saldo_awal) + SUM(penerimaan) - SUM(pengeluaran) AS saldoakhir
            FROM (
                SELECT * FROM (
                    SELECT saldoawal.id_item, saldoawal.id_so_det,
                        SUM(saldo_awal) + SUM(penerimaan) - SUM(pengeluaran) AS saldo_awal,
                        0 AS penerimaan,
                        0 AS pengeluaran,
                        GROUP_CONCAT(DISTINCT ws) AS ws
                    FROM (
                        SELECT id_item, id_so_det, saldo AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran, NULL AS ws
                        FROM saldoawal_fg
                        WHERE periode = '2022-10-01'

                        UNION ALL

                        SELECT id_item, id_so_det, 0 AS saldo_awal, SUM(qty) AS penerimaan, 0 AS pengeluaran, NULL AS ws
                        FROM bpb
                        WHERE bpbdate >= '2022-10-01' AND bpbdate < ?
                        AND bpbno LIKE 'FG%'
                        GROUP BY id_item, id_so_det

                        UNION ALL

                        -- TIDAK ada filter INHOUSE di sini (baseline historic)
                        SELECT bppb.id_item, bppb.id_so_det, 0 AS saldo_awal, 0 AS penerimaan, SUM(bppb.qty) AS pengeluaran,
                            MAX(act_costing.kpno) AS ws
                        FROM bppb
                        LEFT JOIN so_det ON bppb.id_so_det = so_det.id
                        LEFT JOIN so ON so_det.id_so = so.id
                        LEFT JOIN act_costing ON so.id_cost = act_costing.id
                        WHERE bppb.bppbdate >= '2022-10-01' AND bppb.bppbdate < ?
                        AND bppb.bppbno LIKE 'SJ-FG%'
                        GROUP BY bppb.id_item, bppb.id_so_det
                    ) saldoawal
                    INNER JOIN masterstyle ms ON saldoawal.id_item = ms.id_item AND saldoawal.id_so_det = ms.id_so_det
                    GROUP BY saldoawal.id_item, saldoawal.id_so_det
                ) sa

                UNION ALL

                SELECT id_item, id_so_det, 0 AS saldo_awal, SUM(qty) AS penerimaan, 0 AS pengeluaran, NULL AS ws
                FROM bpb
                WHERE bpbdate >= ? AND bpbdate <= ?
                AND bpbno LIKE 'FG%'
                GROUP BY id_item, id_so_det

                UNION ALL

                SELECT bppb.id_item, bppb.id_so_det, 0 AS saldo_awal, 0 AS penerimaan, SUM(bppb.qty) AS pengeluaran,
                    MAX(act_costing.kpno) AS ws
                FROM bppb
                LEFT JOIN so_det ON bppb.id_so_det = so_det.id
                LEFT JOIN so ON so_det.id_so = so.id
                LEFT JOIN act_costing ON so.id_cost = act_costing.id
                WHERE bppb.bppbdate >= ? AND bppb.bppbdate <= ?
                AND bppb.bppbno LIKE 'SJ-FG%'
                GROUP BY bppb.id_item, bppb.id_so_det
            ) mutasi
            INNER JOIN masterstyle ms ON mutasi.id_item = ms.id_item AND mutasi.id_so_det = ms.id_so_det
            LEFT JOIN laravel_nds.master_sb_ws sbws ON ms.kpno = sbws.ws AND ms.styleno = sbws.styleno AND ms.color = sbws.color AND ms.size = sbws.size
            WHERE $whereCategory
            GROUP BY ms.kpno, ms.goods_code, ms.itemname, ms.styleno
            HAVING SUM(saldo_awal) != 0
                OR SUM(penerimaan) != 0
                OR SUM(pengeluaran) != 0
                OR SUM(saldo_awal) + SUM(penerimaan) - SUM(pengeluaran) != 0
        ";

        return $mysql_sb->select($sql, [
            $fromDate,
            $fromDate,
            $fromDate, $toDate,
            $fromDate, $toDate
        ]);
    }

    public function getDataMutasiWip($fromDate, $toDate)
    {
        $mysql_sb = DB::connection('mysql_sb');

        $sql = "
            SELECT kode_barang, nama_barang, satuan,
                   saldo_buku, hasil_pencacahan, keterangan
            FROM tbl_mutasi_wip
        ";

        return $mysql_sb->select($sql);
    }

    public function getDataMutasiMesinSparepart($fromDate, $toDate, $kategoriBarang)
    {
        $mysql_sb = DB::connection('mysql_sb');

        if (strtolower($kategoriBarang) === 'sparepart') {
            $sql = "
                SELECT
                    id_item,
                    goods_code kode_brg,
                    itemdesc nama_brg,
                    sum(qty_sa) saldo_awal,
                    sum(qty_in) qtyrcv,
                    sum(qty_out) qtyout,
                    sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_akhir,
                    unit
                FROM (
                    select
                        id_item,
                        goods_code,
                        itemdesc,
                        sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_sa,
                        '0' qty_in,
                        '0' qty_out,
                        unit
                    from (
                        select id_item, kd_barang goods_code, mi.itemdesc, qty qty_sa, '0' qty_in, '0' qty_out, unit   from saldoawal_gd a
                        inner join masteritem mi on a.kd_barang = mi.goods_code
                        inner join mapping_category mc on mi.n_code_category = mc.n_id
                        where periode = '2022-01-01' and mc.description = 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES' and non_aktif = 'N'
                        union
                        select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa, sum(bpb.qty) qty_in, '0' qty_out, bpb.unit from bpb
                        inner join masteritem mi on bpb.id_item = mi.id_item
                        inner join mapping_category mc on mi.n_code_category = mc.n_id
                        where bpbdate >= '2022-01-01' and bpbdate < ? and mi.mattype = 'N' and mc.description = 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES' and non_aktif = 'N' and bpb.bpbno like 'N%'
                        group by mi.id_item, bpb.unit
                        union
                        select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa, '0' qty_in, sum(bppb.qty) qty_out, bppb.unit from bppb
                        inner join masteritem mi on bppb.id_item = mi.id_item
                        inner join mapping_category mc on mi.n_code_category = mc.n_id
                        where bppbdate >= '2022-01-01' and bppbdate < ? and mi.mattype = 'N' and mc.description = 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES' and non_aktif = 'N' and bppb.bppbno like 'SJ-N%'
                        group by mi.id_item, bppb.unit
                    ) trx
                    group by id_item, unit
                    UNION
                    select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa, sum(bpb.qty) qty_in, '0' qty_out, bpb.unit from bpb
                    inner join masteritem mi on bpb.id_item = mi.id_item
                    inner join mapping_category mc on mi.n_code_category = mc.n_id
                    where bpbdate >= ? and bpbdate <= ? and mi.mattype = 'N' and mc.description = 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES' and non_aktif = 'N' and bpb.bpbno like 'N%'
                    group by mi.id_item, bpb.unit
                    UNION
                    select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa, '0' qty_in, sum(bppb.qty) qty_out, bppb.unit from bppb
                    inner join masteritem mi on bppb.id_item = mi.id_item
                    inner join mapping_category mc on mi.n_code_category = mc.n_id
                    where bppbdate >= ? and bppbdate <= ? and mi.mattype = 'N' and mc.description = 'PERSEDIAAN SPAREPARTS - FACTORY SUPPLIES' and non_aktif = 'N' and bppb.bppbno like 'SJ-N%'
                    group by mi.id_item, bppb.unit
                ) mutasi
                group by id_item, unit
                having sum(qty_sa) != '0' or sum(qty_in) != '0' or sum(qty_out) != '0' or sum(qty_sa) + sum(qty_in) - sum(qty_out) != '0'
                order by kode_brg asc
            ";

            return $mysql_sb->select($sql, [$fromDate, $fromDate, $fromDate, $toDate, $fromDate, $toDate]);

        } else {
            $sql = "
                WITH cek_dok as (
                    select id_item, jenis_dok from bpb where bpbdate >= '2023-12-31' and bpbno not like '%FG%'
                    AND jenis_dok IS NOT NULL AND jenis_dok NOT IN ('INHOUSE', '')
                    group by id_item, jenis_dok
                    union all
                    select id_item, 'saldo_awal' AS jenis_dok from whs_sa_asset where tgl_periode = '2023-12-31'
                ),
                saldo_awal as (
                    select id_item, goods_code, itemdesc, sum(qty_sa) + sum(qty_in) - sum(qty_out) qty_sa, '0' qty_in, '0' qty_out, unit
                    from (
                        select a.id_item, mi.goods_code, mi.itemdesc, qty as qty_sa, '0' qty_in, '0' qty_out, unit from whs_sa_asset a
                        inner join masteritem mi on a.id_item = mi.id_item
                        left join mapping_category mc on mi.n_code_category = mc.n_id
                        where tgl_periode = '2023-12-31' and tipe_item = 'ASSET'
                        union all
                        select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa, sum(bpb.qty) qty_in, '0' qty_out, bpb.unit from bpb
                        inner join masteritem mi on bpb.id_item = mi.id_item
                        inner join mapping_category mc on mi.n_code_category = mc.n_id
                        where bpbdate > '2023-12-31' and bpbdate < ? and tipe_item = 'ASSET' and non_aktif = 'N' and bpb.bpbno not like '%FG%' and jenis_dok <> 'INHOUSE'
                        group by mi.id_item, unit
                        union all
                        select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa, '0' qty_in, sum(bppb.qty) qty_out, bppb.unit from bppb
                        inner join masteritem mi on bppb.id_item = mi.id_item
                        inner join mapping_category mc on mi.n_code_category = mc.n_id
                        where bppbdate > '2023-12-31' and bppbdate < ? and tipe_item = 'ASSET' and non_aktif = 'N' and bppb.bppbno not like '%FG%' and jenis_dok <> 'INHOUSE'
                        group by mi.id_item, unit
                    ) sa
                    group by id_item, unit
                ),
                trx as (
                    select id_item, goods_code, itemdesc, '0' qty_sa, sum(qty_in) qty_in, sum(qty_out) qty_out, unit
                    from (
                        select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa, sum(bpb.qty) qty_in, '0' qty_out, bpb.unit from bpb
                        inner join masteritem mi on bpb.id_item = mi.id_item
                        inner join mapping_category mc on mi.n_code_category = mc.n_id
                        where bpbdate >= ? and bpbdate <= ? and tipe_item = 'ASSET' and non_aktif = 'N' and bpb.bpbno not like '%FG%' and jenis_dok <> 'INHOUSE'
                        group by mi.id_item, unit
                        union all
                        select mi.id_item, mi.goods_code, mi.itemdesc, '0' qty_sa, '0' qty_in, sum(bppb.qty) qty_out, bppb.unit from bppb
                        inner join masteritem mi on bppb.id_item = mi.id_item
                        inner join mapping_category mc on mi.n_code_category = mc.n_id
                        where bppbdate >= ? and bppbdate <= ? and tipe_item = 'ASSET' and non_aktif = 'N' and bppb.bppbno not like '%FG%' and jenis_dok <> 'INHOUSE'
                        group by mi.id_item, unit
                    ) a
                    group by id_item, unit
                ),
                mutasi as (
                    select id_item, goods_code as kode_brg, itemdesc as nama_brg, sum(qty_sa) saldo_awal, sum(qty_in) qtyrcv, sum(qty_out) qtyout, sum(qty_sa) + sum(qty_in) - sum(qty_out) as qty_akhir, unit
                    from (
                        select * from saldo_awal union all select * from trx
                    ) a
                    group by id_item, unit
                )
                select m.*, jenis_dok_list from mutasi m
                left join (select id_item, GROUP_CONCAT(DISTINCT jenis_dok ORDER BY jenis_dok SEPARATOR ', ') as jenis_dok_list from cek_dok group by id_item) c on m.id_item = c.id_item
                having jenis_dok_list is not null
                order by kode_brg asc
            ";

            return $mysql_sb->select($sql, [$fromDate, $fromDate, $fromDate, $toDate, $fromDate, $toDate]);
        }
    }

    public function getDataMutasiBarangSisa($fromDate, $toDate, $kategoriScrap)
    {
        $mysql_sb = DB::connection('mysql_sb');

        $filterKategori = "";
        if (strtolower($kategoriScrap) === 'import') {
            $filterKategori = " AND (mi.matclass = 'IMPORT' OR mi.matclass LIKE '%Import%' OR mi.itemdesc LIKE '%Import%') ";
        } elseif (strtolower($kategoriScrap) === 'lokal') {
            $filterKategori = " AND (mi.matclass = 'LOKAL' OR mi.matclass LIKE '%Lokal%' OR mi.itemdesc LIKE '%Lokal%') ";
        }

        $sql = "
            SELECT
                id_item,
                kode_brg,
                nama_brg,
                SUM(qty_sa) AS saldo_awal,
                SUM(qty_in) AS qtyrcv,
                SUM(qty_out) AS qtyout,
                SUM(qty_sa) + SUM(qty_in) - SUM(qty_out) AS qty_akhir,
                unit
            FROM (
                -- 1. SALDO AWAL
                SELECT mi.id_item, mi.goods_code AS kode_brg, mi.itemdesc AS nama_brg,
                       SUM(bpb.qty) AS qty_sa, '0' AS qty_in, '0' AS qty_out, bpb.unit
                FROM bpb
                INNER JOIN masteritem mi ON bpb.id_item = mi.id_item
                WHERE bpbdate < ? AND mi.mattype IN ('S','L') AND mi.non_aktif = 'N' $filterKategori
                GROUP BY mi.id_item, bpb.unit

                UNION ALL

                SELECT mi.id_item, mi.goods_code AS kode_brg, mi.itemdesc AS nama_brg,
                       -SUM(bppb.qty) AS qty_sa, '0' AS qty_in, '0' AS qty_out, bppb.unit
                FROM bppb
                INNER JOIN masteritem mi ON bppb.id_item = mi.id_item
                WHERE bppbdate < ? AND mi.mattype IN ('S','L') AND mi.non_aktif = 'N' $filterKategori
                GROUP BY mi.id_item, bppb.unit

                UNION ALL

                -- 2. PENERIMAAN (CURR IN)
                SELECT mi.id_item, mi.goods_code AS kode_brg, mi.itemdesc AS nama_brg,
                       '0' AS qty_sa, SUM(bpb.qty) AS qty_in, '0' AS qty_out, bpb.unit
                FROM bpb
                INNER JOIN masteritem mi ON bpb.id_item = mi.id_item
                WHERE bpbdate >= ? AND bpbdate <= ? AND mi.mattype IN ('S','L') AND mi.non_aktif = 'N' $filterKategori
                GROUP BY mi.id_item, bpb.unit

                UNION ALL

                -- 3. PENGELUARAN (CURR OUT)
                SELECT mi.id_item, mi.goods_code AS kode_brg, mi.itemdesc AS nama_brg,
                       '0' AS qty_sa, '0' AS qty_in, SUM(bppb.qty) AS qty_out, bppb.unit
                FROM bppb
                INNER JOIN masteritem mi ON bppb.id_item = mi.id_item
                WHERE bppbdate >= ? AND bppbdate <= ? AND mi.mattype IN ('S','L') AND mi.non_aktif = 'N' $filterKategori
                GROUP BY mi.id_item, bppb.unit
            ) mutasi
            GROUP BY id_item, kode_brg, nama_brg, unit
            HAVING SUM(qty_sa) != 0 OR SUM(qty_in) != 0 OR SUM(qty_out) != 0 OR (SUM(qty_sa) + SUM(qty_in) - SUM(qty_out)) != 0
            ORDER BY kode_brg ASC
        ";

        return $mysql_sb->select($sql, [
            $fromDate,
            $fromDate,
            $fromDate, $toDate,
            $fromDate, $toDate
        ]);
    }




    public function getDataMutasiBarangJadiGudang($fromDate, $toDate, $kategoriBarang)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', 120);

        $tgl_awal = $fromDate;
        $tgl_akhir = $toDate;
        $saldo_awal = '2026-05-01';

        $data_preview = DB::select("WITH

            saldo_awal AS (
                SELECT
                    buyer, ws, styleno, color, m.size,
                    SUM(qty_awal) AS qty_awal,
                    SUM(qty_in) AS qty_in,
                    SUM(qty_out) AS qty_out,
                    SUM(qty_awal) + SUM(qty_in) - SUM(qty_out) AS saldo_akhir
                FROM (
                    SELECT
                        id_so_det,
                        SUM(qty_in) - SUM(qty_out) AS qty_awal,
                        0 AS qty_in, 0 AS qty_out,
                        grade, lokasi, no_carton
                    FROM (
                        SELECT id_so_det, SUM(qty) AS qty_in, 0 AS qty_out, grade, lokasi, no_carton
                        FROM fg_stok_bpb
                        WHERE tgl_terima < '$saldo_awal'
                        GROUP BY id_so_det, grade, lokasi, no_carton

                        UNION ALL

                        SELECT id_so_det, SUM(qty) AS qty_in, 0 AS qty_out, grade, lokasi, no_carton
                        FROM fg_stok_bpb_scan
                        WHERE tgl_terima < '$saldo_awal'
                        GROUP BY id_so_det, grade, lokasi, no_carton

                        UNION ALL

                        SELECT id_so_det, 0 AS qty_in, SUM(qty_out) AS qty_out, grade, lokasi, no_carton
                        FROM fg_stok_bppb
                        WHERE tgl_pengeluaran < '$saldo_awal'
                        GROUP BY id_so_det, grade, lokasi, no_carton
                    ) sa
                    GROUP BY id_so_det, grade, lokasi, no_carton
                ) mt
                LEFT JOIN master_sb_ws m ON mt.id_so_det = m.id_so_det
                LEFT JOIN master_size_new ms ON m.size = ms.size
                GROUP BY mt.id_so_det, grade, lokasi, no_carton
            ),

            all_data AS (
                SELECT
                    x.buyer, x.ws, x.color, x.styleno, x.size,
                    SUM(x.qty_saldo_awal_adjustment_before) AS qty_saldo_awal_adjustment_before,
                    SUM(x.qty_in_qc_reject_before) AS qty_in_qc_reject_before,
                    SUM(x.qty_in_qc_reject) AS qty_in_qc_reject,
                    SUM(x.qty_in_ekspedisi_before) AS qty_in_ekspedisi_before,
                    SUM(x.qty_in_ekspedisi) AS qty_in_ekspedisi,
                    SUM(x.qty_out_qc_reject_before) AS qty_out_qc_reject_before,
                    SUM(x.qty_out_qc_reject) AS qty_out_qc_reject,
                    SUM(x.qty_out_ekspedisi_before) AS qty_out_ekspedisi_before,
                    SUM(x.qty_out_ekspedisi) AS qty_out_ekspedisi,
                    SUM(x.qty_adjustment_before) AS qty_adjustment_before,
                    SUM(x.qty_adjustment) AS qty_adjustment,
                    SUM(x.qty_terima_qc_reject_before) AS qty_terima_qc_reject_before,
                    SUM(x.qty_terima_qc_reject) AS qty_terima_qc_reject,
                    SUM(x.qty_terima_ekspedisi_before) AS qty_terima_ekspedisi_before,
                    SUM(x.qty_terima_ekspedisi) AS qty_terima_ekspedisi,
                    SUM(x.qty_keluar_sewing_before) AS qty_keluar_sewing_before,
                    SUM(x.qty_keluar_sewing) AS qty_keluar_sewing,
                    SUM(x.qty_keluar_qa_before) AS qty_keluar_qa_before,
                    SUM(x.qty_keluar_qa) AS qty_keluar_qa,
                    SUM(x.qty_keluar_ekspedisi_before) AS qty_keluar_ekspedisi_before,
                    SUM(x.qty_keluar_ekspedisi) AS qty_keluar_ekspedisi
                FROM (

                    SELECT
                        buyer, ws, color, styleno, size,
                        saldo_awal.qty_awal AS qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM saldo_awal

                    UNION ALL

                    SELECT
                        mb.buyer, mb.ws, mb.color, mb.styleno, mb.size,
                        0 qty_saldo_awal_adjustment_before,
                        COUNT(CASE WHEN b.status = 'rejected' AND DATE(a.created_at) >= '$saldo_awal' AND DATE(a.created_at) < '$tgl_awal' THEN 1 END) AS qty_in_qc_reject_before,
                        COUNT(CASE WHEN b.status = 'rejected' AND DATE(a.created_at) >= '$tgl_awal' THEN 1 END) AS qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM signalbit_erp.output_reject_out_detail a
                    INNER JOIN signalbit_erp.output_reject_in b ON a.reject_in_id = b.id
                    INNER JOIN signalbit_erp.master_plan mp ON b.master_plan_id = mp.id
                    LEFT JOIN (
                        SELECT sd.id AS id_so_det, ac.kpno AS ws, supplier AS buyer, styleno, color, size, dest
                        FROM signalbit_erp.so_det sd
                        INNER JOIN signalbit_erp.so ON sd.id_so = so.id
                        INNER JOIN signalbit_erp.jo_det jd ON so.id = jd.id_so
                        INNER JOIN signalbit_erp.act_costing ac ON so.id_cost = ac.id
                        INNER JOIN signalbit_erp.mastersupplier ms ON ac.id_buyer = ms.id_supplier
                        WHERE jd.cancel = 'N'
                    ) mb ON b.so_det_id = mb.id_so_det
                    WHERE DATE(a.created_at) <= '$tgl_akhir'
                    AND mp.cancel = 'N'
                    GROUP BY mb.buyer, mb.ws, mb.styleno

                    UNION ALL

                    SELECT
                        buyer.supplier AS buyer, act_costing.kpno ws, masterstyle.color, act_costing.styleno, masterstyle.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        IF(bppbdate >= '$saldo_awal' AND bppbdate < '$tgl_awal', bppb.qty, 0) qty_in_ekspedisi_before,
                        IF(bppbdate >= '$tgl_awal', bppb.qty, 0) qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM signalbit_erp.bppb
                    INNER JOIN signalbit_erp.masterstyle ON masterstyle.id_item = bppb.id_item
                    INNER JOIN signalbit_erp.mastersupplier ON mastersupplier.Id_Supplier = bppb.id_supplier
                    LEFT JOIN (SELECT sod.id_so, sod.id id_so_det FROM signalbit_erp.so_det sod GROUP BY sod.id) tmpjod ON tmpjod.id_so_det = bppb.id_so_det
                    LEFT JOIN signalbit_erp.so ON so.id = tmpjod.id_so
                    LEFT JOIN signalbit_erp.act_costing ON act_costing.id = so.id_cost
                    LEFT JOIN signalbit_erp.mastersupplier buyer ON buyer.Id_Supplier = act_costing.id_buyer
                    WHERE MID(bppbno,4,2) IN ('FG') AND bppbdate <= '$tgl_akhir' AND mastersupplier.supplier = 'BARANG JADI STOCK'

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        IF(a.tgl_terima >= '$saldo_awal' AND a.tgl_terima < '$tgl_awal', a.qty, 0) AS qty_out_qc_reject_before,
                        IF(a.tgl_terima >= '$tgl_awal', a.qty, 0) AS qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM fg_stok_bpb a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_terima <= '$tgl_akhir'
                    AND a.sumber_pemasukan IN ('SEWING', 'REJECT')

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        IF(a.tgl_terima >= '$saldo_awal' AND a.tgl_terima < '$tgl_awal', a.qty, 0) AS qty_out_qc_reject_before,
                        IF(a.tgl_terima >= '$tgl_awal', a.qty, 0) AS qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM fg_stok_bpb_scan a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_terima <= '$tgl_akhir'
                    AND a.sumber_pemasukan IN ('SEWING', 'REJECT')

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        IF(a.tgl_terima >= '$saldo_awal' AND a.tgl_terima < '$tgl_awal', a.qty, 0) AS qty_out_ekspedisi_before,
                        IF(a.tgl_terima >= '$tgl_awal', a.qty, 0) AS qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM fg_stok_bpb a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_terima <= '$tgl_akhir'
                    AND a.sumber_pemasukan = 'EKSPEDISI'

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        IF(a.tgl_terima >= '$saldo_awal' AND a.tgl_terima < '$tgl_awal', a.qty, 0) AS qty_out_ekspedisi_before,
                        IF(a.tgl_terima >= '$tgl_awal', a.qty, 0) AS qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM fg_stok_bpb_scan a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_terima <= '$tgl_akhir'
                    AND a.sumber_pemasukan = 'EKSPEDISI'

                    UNION ALL

                    SELECT
                        buyer, no_ws ws, color, style styleno, size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        SUM(IF(tgl_saldo >= '$saldo_awal' AND tgl_saldo < '$tgl_awal', qty, 0)) qty_adjustment_before,
                        SUM(IF(tgl_saldo >= '$tgl_awal', qty, 0)) qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM wip_adjustment
                    WHERE tgl_saldo <= '$tgl_akhir' AND type_report = 'TRANSIT_GUDANG_STOK' AND status = 'Y'
                    GROUP BY ws, color, size, panel, part

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        IF(a.tgl_terima >= '$saldo_awal' AND a.tgl_terima < '$tgl_awal', a.qty, 0) AS qty_terima_qc_reject_before,
                        IF(a.tgl_terima >= '$tgl_awal', a.qty, 0) AS qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM fg_stok_bpb a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_terima <= '$tgl_akhir'
                    AND a.sumber_pemasukan IN ('SEWING', 'REJECT')

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        IF(a.tgl_terima >= '$saldo_awal' AND a.tgl_terima < '$tgl_awal', a.qty, 0) AS qty_terima_qc_reject_before,
                        IF(a.tgl_terima >= '$tgl_awal', a.qty, 0) AS qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM fg_stok_bpb_scan a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_terima <= '$tgl_akhir'
                    AND a.sumber_pemasukan IN ('SEWING', 'REJECT')

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        IF(a.tgl_terima >= '$saldo_awal' AND a.tgl_terima < '$tgl_awal', a.qty, 0) AS qty_terima_ekspedisi_before,
                        IF(a.tgl_terima >= '$tgl_awal', a.qty, 0) AS qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM fg_stok_bpb a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_terima <= '$tgl_akhir'
                    AND a.sumber_pemasukan = 'EKSPEDISI'

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        IF(a.tgl_terima >= '$saldo_awal' AND a.tgl_terima < '$tgl_awal', a.qty, 0) AS qty_terima_ekspedisi_before,
                        IF(a.tgl_terima >= '$tgl_awal', a.qty, 0) AS qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM fg_stok_bpb_scan a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_terima <= '$tgl_akhir'
                    AND a.sumber_pemasukan = 'EKSPEDISI'

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        IF(tgl_pengeluaran >= '$saldo_awal' AND tgl_pengeluaran < '$tgl_awal', a.qty_out, 0) AS qty_keluar_sewing_before,
                        IF(tgl_pengeluaran >= '$tgl_awal', a.qty_out, 0) AS qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM fg_stok_bppb a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_pengeluaran <= '$tgl_akhir'
                    AND a.tujuan = 'PRODUCTION-SEWING'

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        IF(tgl_pengeluaran >= '$saldo_awal' AND tgl_pengeluaran < '$tgl_awal', a.qty_out, 0) AS qty_keluar_qa_before,
                        IF(tgl_pengeluaran >= '$tgl_awal', a.qty_out, 0) AS qty_keluar_qa,
                        0 qty_keluar_ekspedisi_before, 0 qty_keluar_ekspedisi
                    FROM fg_stok_bppb a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_pengeluaran <= '$tgl_akhir'
                    AND a.tujuan = 'QA'

                    UNION ALL

                    SELECT
                        m.buyer, m.ws, m.color, m.styleno, m.size,
                        0 qty_saldo_awal_adjustment_before,
                        0 qty_in_qc_reject_before, 0 qty_in_qc_reject,
                        0 qty_in_ekspedisi_before, 0 qty_in_ekspedisi,
                        0 qty_out_qc_reject_before, 0 qty_out_qc_reject,
                        0 qty_out_ekspedisi_before, 0 qty_out_ekspedisi,
                        0 qty_adjustment_before, 0 qty_adjustment,
                        0 qty_terima_qc_reject_before, 0 qty_terima_qc_reject,
                        0 qty_terima_ekspedisi_before, 0 qty_terima_ekspedisi,
                        0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
                        0 qty_keluar_qa_before, 0 qty_keluar_qa,
                        IF(tgl_pengeluaran >= '$saldo_awal' AND tgl_pengeluaran < '$tgl_awal', a.qty_out, 0) AS qty_keluar_ekspedisi_before,
                        IF(tgl_pengeluaran >= '$tgl_awal', a.qty_out, 0) AS qty_keluar_ekspedisi
                    FROM fg_stok_bppb a
                    LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
                    WHERE a.tgl_pengeluaran <= '$tgl_akhir'
                    AND a.tujuan = 'EKSPEDISI'
                ) x
                GROUP BY x.buyer, x.ws, x.styleno
            )


            SELECT
                ad.buyer,
                ad.ws,
                ad.styleno,
                ad.color,
                ad.size,
                MIN(m.product_group) AS product_group,
                MIN(m.product_item) AS product_item,
                (
                    CASE
                        WHEN '$tgl_awal' = '$saldo_awal'
                        THEN COALESCE(ad.qty_saldo_awal_adjustment_before,0)
                        ELSE
                            COALESCE(ad.qty_saldo_awal_adjustment_before,0)
                            + COALESCE(ad.qty_terima_qc_reject_before,0)
                            + COALESCE(ad.qty_terima_ekspedisi_before,0)
                            - COALESCE(ad.qty_keluar_sewing_before,0)
                            - COALESCE(ad.qty_keluar_qa_before,0)
                            - COALESCE(ad.qty_keluar_ekspedisi_before,0)
                    END
                ) AS saldo_awal,
                COALESCE(ad.qty_terima_qc_reject,0)   AS terima_qc_reject,
                COALESCE(ad.qty_terima_ekspedisi,0)   AS terima_ekspedisi,
                COALESCE(ad.qty_keluar_sewing,0)      AS keluar_sewing,
                COALESCE(ad.qty_keluar_qa,0)          AS keluar_qa,
                COALESCE(ad.qty_keluar_ekspedisi,0)   AS keluar_ekspedisi,
                (
                    CASE
                        WHEN '$tgl_awal' = '$saldo_awal'
                        THEN COALESCE(ad.qty_saldo_awal_adjustment_before,0)
                        ELSE
                            COALESCE(ad.qty_saldo_awal_adjustment_before,0)
                            + COALESCE(ad.qty_terima_qc_reject_before,0)
                            + COALESCE(ad.qty_terima_ekspedisi_before,0)
                            - COALESCE(ad.qty_keluar_sewing_before,0)
                            - COALESCE(ad.qty_keluar_qa_before,0)
                            - COALESCE(ad.qty_keluar_ekspedisi_before,0)
                    END
                    + COALESCE(ad.qty_terima_qc_reject,0)
                    + COALESCE(ad.qty_terima_ekspedisi,0)
                    - COALESCE(ad.qty_keluar_sewing,0)
                    - COALESCE(ad.qty_keluar_qa,0)
                    - COALESCE(ad.qty_keluar_ekspedisi,0)
                ) AS saldo_akhir
            FROM all_data ad
            LEFT JOIN master_sb_ws m
                ON ad.buyer = m.buyer AND ad.ws = m.ws AND ad.styleno = m.styleno
                AND ad.color = m.color AND ad.size = m.size
            GROUP BY ad.buyer, ad.ws, ad.styleno
            ORDER BY ad.buyer ASC, ad.color ASC
        ");

        $rows = collect($data_preview)->map(fn ($row) => (array) $row)->toArray();

        // if (strtolower($kategoriBarang) !== 'all') {
        //     $rows = array_filter($rows, function ($row) use ($kategoriBarang) {
        //         return isset($row['product_group'])
        //             && strtolower($row['product_group']) === strtolower($kategoriBarang);
        //     });
        // }

        // 'ws'            => $row['ws'] ?? '-',
        //         'styleno'       => $row['styleno'] ?? '-',
        //         'product_group' => $row['product_group'] ?? '-',
        //         'product_item'  => $row['product_item'] ?? '-',
        //         'color'         => $row['color'] ?? '-',
        //         'size'          => $row['size'] ?? '-',
        //         'saldoawal'     => $row['qty_awal'] ?? 0,
        //         'qtyterima'     => $row['qty_in'] ?? 0,
        //         'qtykeluar'     => $row['qty_out'] ?? 0,
        //         'saldoakhir'    => $row['saldo_akhir'] ?? 0,

        return collect($rows)->map(function ($row) {
            return (object) [
                'ws'               => $row['ws'] ?? '-',
                'styleno'          => $row['styleno'] ?? '-',
                'product_group'    => $row['product_group'] ?? '-',
                'product_item'     => $row['product_item'] ?? '-',
                'color'            => $row['color'] ?? '-',
                'size'             => $row['size'] ?? '-',
                'saldoawal'        => $row['saldo_awal'] ?? 0,
                'qtyterima'        => ($row['terima_qc_reject'] ?? 0) + ($row['terima_ekspedisi'] ?? 0),
                'qtykeluar'        => ($row['keluar_sewing'] ?? 0) + ($row['keluar_qa'] ?? 0) + ($row['keluar_ekspedisi'] ?? 0),
                'saldoakhir'       => $row['saldo_akhir'] ?? 0,
            ];
        });
    }


    public function exportExcelBarangJadi($fromDate, $toDate)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        $data = $this->getDataMutasiBarangJadi($fromDate, $toDate, 'all');

        $fileName = 'laporan-mutasi-barang-jadi';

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
            ['LAPORAN MUTASI BARANG JADI'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->writeRow(
            ['Periode ' . date('Y-m-d', strtotime($fromDate)) . ' s/d ' . date('Y-m-d', strtotime($toDate))],
            [
                'halign' => 'center',
            ]
        );

        $sheet->writeRow(['']);


        $sheet->writeRow([
            'No',
            'WS',
            'Style',
            'Product Group',
            'Product Item',
            // 'Dest / Country',
            'Unit',
            'Saldo Awal',
            'Penerimaan',
            'Pengeluaran',
            'Saldo Akhir',
        ], [
            'font-style' => 'bold',
            'border'     => 'thin',
            'halign'     => 'center',
            'valign'     => 'center',
        ]);

        $no = 1;
        foreach ($data as $row) {

            $rows = [
                $no++,
                $row->kpno ?? '-',
                // $row->country ?? '-',
                $row->styleno ?? '-',
                $row->product_group ?? '-',
                $row->product_item ?? '-',
                'PCS',
                ReportBcNumber::format($row->saldoawal ?? 0),
                ReportBcNumber::format($row->qtyterima ?? 0),
                ReportBcNumber::format($row->qtykeluar ?? 0),
                ReportBcNumber::format($row->saldoakhir ?? 0),
            ];

            $sheet->writeRow($rows, [ 'border' => 'thin', ] );
        }

        foreach (range('A', 'H') as $col) {
            $sheet->setColWidth($col, 20);
        }

        return $excel->download();
    }


    public function exportExcelBarangJadiGudang($fromDate, $toDate)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        $data = $this->getDataMutasiBarangJadiGudang($fromDate, $toDate, 'all');

        $fileName = 'laporan-mutasi-barang-jadi-gudang';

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
            ['LAPORAN MUTASI BARANG JADI GUDANG'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->writeRow(
            ['Periode ' . date('Y-m-d', strtotime($fromDate)) . ' s/d ' . date('Y-m-d', strtotime($toDate))],
            [
                'halign' => 'center',
            ]
        );

        $sheet->writeRow(['']);


        $sheet->writeRow([
            'No',
            'No WS',
            'Style',
            'Product Group',
            'Product Item',
            // 'Color',
            // 'Size',
            'Saldo Awal',
            'Penerimaan',
            'Pengeluaran',
            'Saldo Akhir',
        ], [
            'font-style' => 'bold',
            'border'     => 'thin',
            'halign'     => 'center',
            'valign'     => 'center',
        ]);

        $no = 1;
        foreach ($data as $row) {

            $rows = [
                $no++,
                $row->ws ?? '-',
                $row->styleno ?? '-',
                $row->product_group ?? '-',
                $row->product_item ?? '-',
                // $row->color ?? '-',
                // $row->size ?? '-',
                ReportBcNumber::format($row->saldoawal ?? 0),
                ReportBcNumber::format($row->qtyterima ?? 0),
                ReportBcNumber::format($row->qtykeluar ?? 0),
                ReportBcNumber::format($row->saldoakhir ?? 0),
            ];

            $sheet->writeRow($rows, [ 'border' => 'thin', ] );
        }

        foreach (range('A', 'K') as $col) {
            $sheet->setColWidth($col, 20);
        }

        return $excel->download();
    }


    public function exportExcelBahanBaku($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang, $kategori)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        $data = $this->getDataMutasiBahanBaku($fromDate, $toDate, $kategoriBarang);

        $fileName = 'laporan-mutasi-bahan-baku';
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
            ['LAPORAN MUTASI BAHAN BAKU'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->writeRow(
            ['Periode ' . date('Y-m-d', strtotime($fromDate)) . ' s/d ' . date('Y-m-d', strtotime($toDate))],
            [
                'halign' => 'center',
            ]
        );

        $sheet->writeRow(['']);

        $sheet->writeRow([
            'No',
            'Kode Barang',
            'Nama Barang',
            'Sat',
            'Saldo Awal',
            'Pemasukan',
            'Pengeluaran',
            'Penyesuaian',
            'Saldo Buku',
            'Stock Opname',
            'Selisih',
            'Ket'
        ], [
            'font-style' => 'bold',
            'border'     => 'thin',
            'halign'     => 'center',
            'valign'     => 'center',
        ]);

        $no = 1;
        foreach ($data as $row) {

            $rows = [
                $no++,
                $row->id_item ?? '-',
                $row->itemdesc ?? '-',
                $row->unit ?? '-',
                ReportBcNumber::format($row->saldoawal ?? 0),
                ReportBcNumber::format($row->qtyterima ?? 0),
                ReportBcNumber::format($row->qtykeluar ?? 0),
                ReportBcNumber::format($row->penyesuaian ?? 0),
                ReportBcNumber::format($row->saldoakhir ?? 0),
                ReportBcNumber::format($row->stockopname ?? 0),
                ReportBcNumber::format($row->selisih ?? 0),
                $row->keterangan ?? '-'
            ];

            $sheet->writeRow($rows, [ 'border' => 'thin' ] );
        }

        foreach (range('A', 'L') as $col) {
            $sheet->setColWidth($col, 20);
        }

        return $excel->download();
    }


   public function exportExcelMesinSparepart($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang, $kategori)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        $data = $this->getDataMutasiMesinSparepart($fromDate, $toDate, $kategoriBarang);

        $fileName = 'laporan-mutasi-mesin-sparepart';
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
            ['LAPORAN MUTASI MESIN DAN SPAREPART'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->writeRow(
            ['Periode ' . date('Y-m-d', strtotime($fromDate)) . ' s/d ' . date('Y-m-d', strtotime($toDate))],
            [
                'halign' => 'center',
            ]
        );

        $sheet->writeRow(['']);

        // Header disamakan dengan Mutasi Bahan Baku (12 Kolom)
        $sheet->writeRow([
            'No',
            'Kode Barang',
            'Nama Barang',
            'Sat',
            'Saldo Awal',
            'Pemasukan',
            'Pengeluaran',
            'Penyesuaian',
            'Saldo Buku',
            'Stock Opname',
            'Selisih',
            'Ket'
        ], [
            'font-style' => 'bold',
            'border'     => 'thin',
            'halign'     => 'center',
            'valign'     => 'center',
        ]);

        $no = 1;
        foreach ($data as $row) {

            // Isian disesuaikan dengan nama variabel Mesin & Sparepart
            $rows = [
                $no++,
                $row->kode_brg ?? '-',
                $row->nama_brg ?? '-',
                $row->unit ?? '-',
                ReportBcNumber::format($row->saldo_awal ?? 0),
                ReportBcNumber::format($row->qtyrcv ?? 0),
                ReportBcNumber::format($row->qtyout ?? 0),
                ReportBcNumber::format($row->penyesuaian ?? 0),
                ReportBcNumber::format($row->qty_akhir ?? 0), // Saldo Akhir jadi Saldo Buku
                ReportBcNumber::format($row->stockopname ?? 0),
                ReportBcNumber::format($row->selisih ?? 0),
                $row->keterangan ?? '-'
            ];

            $sheet->writeRow($rows, [ 'border' => 'thin' ] );
        }

        // Range kolom di-set dari A sampai L (karena ada 12 Kolom)
        foreach (range('A', 'L') as $col) {
            $sheet->setColWidth($col, 20);
        }

        return $excel->download();
    }

    public function exportExcelBarangSisa($fromDate, $toDate, $filterBy, $jenis, $kategoriBarang, $kategori)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        $data = $this->getDataMutasiBarangSisa($fromDate, $toDate, $kategoriBarang);

        $fileName = 'laporan-mutasi-barang-sisa';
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
            ['LAPORAN MUTASI BARANG SISA'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->writeRow(
            ['Periode ' . date('Y-m-d', strtotime($fromDate)) . ' s/d ' . date('Y-m-d', strtotime($toDate))],
            [
                'halign' => 'center',
            ]
        );

        $sheet->writeRow(['']);

        // Header disamakan dengan format 12 Kolom
        $sheet->writeRow([
            'No',
            'Kode Barang',
            'Nama Barang',
            'Sat',
            'Saldo Awal',
            'Pemasukan',
            'Pengeluaran',
            'Penyesuaian',
            'Saldo Buku',
            'Stock Opname',
            'Selisih',
            'Ket'
        ], [
            'font-style' => 'bold',
            'border'     => 'thin',
            'halign'     => 'center',
            'valign'     => 'center',
        ]);

        $no = 1;
        foreach ($data as $row) {

            // Isian disesuaikan dengan nama variabel Barang Sisa
            $rows = [
                $no++,
                $row->kode_brg ?? '-',
                $row->nama_brg ?? '-',
                $row->unit ?? '-',
                ReportBcNumber::format($row->saldo_awal ?? 0),
                ReportBcNumber::format($row->qtyrcv ?? 0),
                ReportBcNumber::format($row->qtyout ?? 0),
                ReportBcNumber::format($row->penyesuaian ?? 0),
                ReportBcNumber::format($row->qty_akhir ?? 0), // Saldo Akhir jadi Saldo Buku
                ReportBcNumber::format($row->stockopname ?? 0),
                ReportBcNumber::format($row->selisih ?? 0),
                $row->keterangan ?? '-'
            ];

            $sheet->writeRow($rows, [ 'border' => 'thin' ] );
        }

        // Range kolom di-set dari A sampai L (12 Kolom)
        foreach (range('A', 'L') as $col) {
            $sheet->setColWidth($col, 20);
        }

        return $excel->download();
    }


    // public function getDataMutasiBarangJadiMerge($fromDate, $toDate, $kategoriBarang)
    // {

    //     $produksi = collect($this->getDataMutasiBarangJadiNew($fromDate, $toDate, $kategoriBarang, false))
    //         ->map(function ($row) {
    //             return (object) [
    //                 'sumber'        => 'FG',
    //                 'ws'            => $row->kpno,
    //                 'styleno'       => $row->styleno,
    //                 'color'         => $row->color,
    //                 'size'          => $row->size,
    //                 'product_group' => $row->product_group ?? '-',
    //                 'product_item'  => $row->product_item ?? '-',
    //                 'saldoawal'     => $row->saldoawal,
    //                 'qtyterima'     => $row->qtyterima,
    //                 'qtykeluar'     => $row->qtykeluar,
    //                 'saldoakhir'    => $row->saldoakhir,
    //             ];
    //         });

    //     $gudang = collect($this->getDataMutasiBarangJadiGudangNew($fromDate, $toDate, $kategoriBarang, false))
    //         ->map(function ($row) {
    //             return (object) [
    //                 'sumber'        => 'FG WAREHOUSE',
    //                 'ws'            => $row->ws,
    //                 'styleno'       => $row->styleno,
    //                 'color'         => $row->color,
    //                 'size'          => $row->size,
    //                 'product_group' => $row->product_group,
    //                 'product_item'  => $row->product_item,
    //                 'saldoawal'     => $row->saldoawal,
    //                 'qtyterima'     => $row->qtyterima,
    //                 'qtykeluar'     => $row->qtykeluar,
    //                 'saldoakhir'    => $row->saldoakhir,
    //             ];
    //         });

    //     return $produksi->concat($gudang)
    //         ->groupBy(fn ($row) => $row->ws . '|' . $row->styleno)
    //         ->map(function ($rows) {
    //             $first = $rows->first();

    //             return (object) [
    //                 'ws'            => $first->ws,
    //                 'styleno'       => $first->styleno,
    //                 'color'         => $rows->pluck('color')->filter()->unique()->implode(', '),
    //                 'size'          => $rows->pluck('size')->filter()->unique()->implode(', '),
    //                 'product_group' => $rows->pluck('product_group')->first(fn ($v) => $v && $v !== '-') ?? '-',
    //                 'product_item'  => $rows->pluck('product_item')->first(fn ($v) => $v && $v !== '-') ?? '-',
    //                 'saldoawal'     => $rows->sum('saldoawal'),   // dijumlah dari kedua sumber
    //                 'qtyterima'     => $rows->sum('qtyterima'),
    //                 'qtykeluar'     => $rows->sum('qtykeluar'),
    //                 'saldoakhir'    => $rows->sum('saldoakhir'),
    //             ];
    //         })
    //         ->values();
    // }


    // public function getDataMutasiBarangJadiGudangNew($fromDate, $toDate, $kategoriBarang)
    // {
    //     ini_set('memory_limit', '1024M');
    //     ini_set('max_execution_time', 120);

    //     $tgl_awal = $fromDate;
    //     $tgl_akhir = $toDate;
    //     $saldo_awal = '2026-05-01';

    //     $data_preview = DB::select("WITH
    //         saldo_awal AS (
    //             SELECT
    //                 buyer, ws, styleno, color, m.size,
    //                 SUM(qty_awal) AS qty_awal,
    //                 SUM(qty_in) AS qty_in,
    //                 SUM(qty_out) AS qty_out,
    //                 SUM(qty_awal) + SUM(qty_in) - SUM(qty_out) AS saldo_akhir
    //             FROM (
    //                 SELECT
    //                     id_so_det,
    //                     SUM(qty_in) - SUM(qty_out) AS qty_awal,
    //                     0 AS qty_in, 0 AS qty_out,
    //                     grade, lokasi, no_carton
    //                 FROM (
    //                     SELECT id_so_det, SUM(qty) AS qty_in, 0 AS qty_out, grade, lokasi, no_carton
    //                     FROM fg_stok_bpb
    //                     WHERE tgl_terima < '$saldo_awal'
    //                     AND sumber_pemasukan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')
    //                     GROUP BY id_so_det, grade, lokasi, no_carton
    //                     UNION ALL
    //                     SELECT id_so_det, SUM(qty) AS qty_in, 0 AS qty_out, grade, lokasi, no_carton
    //                     FROM fg_stok_bpb_scan
    //                     WHERE tgl_terima < '$saldo_awal'
    //                     AND sumber_pemasukan NOT IN ('MUTASI INTERNAL')
    //                     GROUP BY id_so_det, grade, lokasi, no_carton
    //                     UNION ALL
    //                     SELECT id_so_det, 0 AS qty_in, SUM(qty_out) AS qty_out, grade, lokasi, no_carton
    //                     FROM fg_stok_bppb
    //                     WHERE tgl_pengeluaran < '$saldo_awal'
    //                     AND tujuan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')
    //                     GROUP BY id_so_det, grade, lokasi, no_carton
    //                 ) sa
    //                 GROUP BY id_so_det, grade, lokasi, no_carton
    //             ) mt
    //             LEFT JOIN master_sb_ws m ON mt.id_so_det = m.id_so_det
    //             LEFT JOIN master_size_new ms ON m.size = ms.size
    //             GROUP BY mt.id_so_det, grade, lokasi, no_carton
    //         ),
    //         all_data AS (
    //             SELECT
    //                 x.buyer,
    //                 x.ws,
    //                 x.color,
    //                 x.styleno,
    //                 x.size,
    //                 SUM(x.qty_saldo_awal_adjustment_before) AS qty_saldo_awal_adjustment_before,
    //                 SUM(x.qty_adjustment_before) AS qty_adjustment_before,
    //                 SUM(x.qty_adjustment) AS qty_adjustment,
    //                 SUM(x.qty_terima_qc_reject_before) AS qty_terima_qc_reject_before,
    //                 SUM(x.qty_terima_qc_reject) AS qty_terima_qc_reject,
    //                 SUM(x.qty_keluar_sewing_before) AS qty_keluar_sewing_before,
    //                 SUM(x.qty_keluar_sewing) AS qty_keluar_sewing,
    //                 SUM(x.qty_keluar_qa_before) AS qty_keluar_qa_before,
    //                 SUM(x.qty_keluar_qa) AS qty_keluar_qa
    //             FROM (
    //                 SELECT
    //                     buyer,
    //                     ws,
    //                     color,
    //                     styleno,
    //                     size,
    //                     saldo_awal.qty_awal AS qty_saldo_awal_adjustment_before,
    //                     0 qty_adjustment_before,
    //                     0 qty_adjustment,
    //                     0 qty_terima_qc_reject_before,
    //                     0 qty_terima_qc_reject,
    //                     0 qty_keluar_sewing_before,
    //                     0 qty_keluar_sewing,
    //                     0 qty_keluar_qa_before,
    //                     0 qty_keluar_qa

    //                 FROM saldo_awal

    //                 UNION ALL

    //                 SELECT
    //                     buyer.supplier AS buyer,
    //                     act_costing.kpno ws,
    //                     masterstyle.color,
    //                     act_costing.styleno,
    //                     masterstyle.size,
    //                     0 qty_saldo_awal_adjustment_before,
    //                     0 qty_adjustment_before,
    //                     0 qty_adjustment,
    //                     IF(bppbdate >= '$saldo_awal' AND bppbdate < '$tgl_awal', bppb.qty, 0) AS qty_terima_qc_reject_before,
    //                     IF(bppbdate >= '$tgl_awal', bppb.qty, 0) AS qty_terima_qc_reject,
    //                     0 qty_keluar_sewing_before,
    //                     0 qty_keluar_sewing,
    //                     0 qty_keluar_qa_before,
    //                     0 qty_keluar_qa

    //                 FROM signalbit_erp.bppb
    //                 INNER JOIN signalbit_erp.masterstyle ON masterstyle.id_item = bppb.id_item
    //                 INNER JOIN signalbit_erp.mastersupplier ON mastersupplier.Id_Supplier = bppb.id_supplier
    //                 LEFT JOIN (SELECT sod.id_so, sod.id id_so_det FROM signalbit_erp.so_det sod GROUP BY sod.id) tmpjod ON tmpjod.id_so_det = bppb.id_so_det
    //                 LEFT JOIN signalbit_erp.so ON so.id = tmpjod.id_so
    //                 LEFT JOIN signalbit_erp.act_costing ON act_costing.id = so.id_cost
    //                 LEFT JOIN signalbit_erp.mastersupplier buyer ON buyer.Id_Supplier = act_costing.id_buyer
    //                 WHERE MID(bppbno,4,2) IN ('FG') AND bppbdate <= '$tgl_akhir' AND mastersupplier.supplier = 'BARANG JADI STOCK' AND COALESCE(bppb.jenis_trans, '-') NOT IN ('Pengiriman ke Gudang Barang Jadi', '')
    //                 UNION ALL

    //                 SELECT
    //                     m.buyer,
    //                     m.ws,
    //                     m.color,
    //                     m.styleno,
    //                     m.size,
    //                     0 qty_saldo_awal_adjustment_before,
    //                     0 qty_adjustment_before,
    //                     0 qty_adjustment,
    //                     IF(a.tgl_terima >= '$saldo_awal' AND a.tgl_terima < '$tgl_awal', a.qty, 0) AS qty_terima_qc_reject_before,
    //                     IF(a.tgl_terima >= '$tgl_awal', a.qty, 0) AS qty_terima_qc_reject,
    //                     0 qty_keluar_sewing_before, 0 qty_keluar_sewing,
    //                     0 qty_keluar_qa_before, 0 qty_keluar_qa
    //                 FROM fg_stok_bpb a
    //                 LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
    //                 WHERE a.tgl_terima <= '$tgl_akhir'
    //                 AND a.sumber_pemasukan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')

    //                 UNION ALL

    //                 SELECT
    //                     m.buyer, m.ws, m.color, m.styleno, m.size,
    //                     0 qty_saldo_awal_adjustment_before,
    //                     0 qty_adjustment_before,
    //                     0 qty_adjustment,
    //                     IF(a.tgl_terima >= '$saldo_awal' AND a.tgl_terima < '$tgl_awal', a.qty, 0) AS qty_terima_qc_reject_before,
    //                     IF(a.tgl_terima >= '$tgl_awal', a.qty, 0) AS qty_terima_qc_reject,
    //                     0 qty_keluar_sewing_before,
    //                     0 qty_keluar_sewing,
    //                     0 qty_keluar_qa_before,
    //                     0 qty_keluar_qa
    //                 FROM fg_stok_bpb_scan a
    //                 LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
    //                 WHERE a.tgl_terima <= '$tgl_akhir'
    //                 AND a.sumber_pemasukan NOT IN ('MUTASI INTERNAL')

    //                 UNION ALL

    //                 SELECT
    //                     m.buyer, m.ws, m.color, m.styleno, m.size,
    //                     0 qty_saldo_awal_adjustment_before,
    //                     0 qty_adjustment_before,
    //                     0 qty_adjustment,
    //                     0 qty_terima_qc_reject_before,
    //                     0 qty_terima_qc_reject,
    //                     IF(tgl_pengeluaran >= '$saldo_awal' AND tgl_pengeluaran < '$tgl_awal', a.qty_out, 0) AS qty_keluar_sewing_before,
    //                     IF(tgl_pengeluaran >= '$tgl_awal', a.qty_out, 0) AS qty_keluar_sewing,
    //                     0 qty_keluar_qa_before,
    //                     0 qty_keluar_qa
    //                 FROM fg_stok_bppb a
    //                 LEFT JOIN master_sb_ws m ON a.id_so_det = m.id_so_det
    //                 WHERE a.tgl_pengeluaran <= '$tgl_akhir'
    //                 AND a.tujuan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')
    //             ) x
    //             GROUP BY x.buyer, x.ws, x.styleno
    //         )
    //         SELECT
    //             ad.buyer,
    //             ad.ws,
    //             ad.styleno,
    //             ad.color,
    //             ad.size,
    //             MIN(m.product_group) AS product_group,
    //             MIN(m.product_item) AS product_item,
    //             (
    //                 CASE WHEN '$tgl_awal' = '$saldo_awal'
    //                     THEN COALESCE(ad.qty_saldo_awal_adjustment_before,0)
    //                     ELSE COALESCE(ad.qty_saldo_awal_adjustment_before,0)
    //                         + COALESCE(ad.qty_terima_qc_reject_before,0)
    //                         - COALESCE(ad.qty_keluar_sewing_before,0)
    //                         - COALESCE(ad.qty_keluar_qa_before,0)
    //                 END
    //             ) AS saldo_awal,
    //             COALESCE(ad.qty_terima_qc_reject,0) AS terima_qc_reject,
    //             COALESCE(ad.qty_keluar_sewing,0)    AS keluar_sewing,
    //             COALESCE(ad.qty_keluar_qa,0)        AS keluar_qa,
    //             (
    //                 CASE WHEN '$tgl_awal' = '$saldo_awal'
    //                     THEN COALESCE(ad.qty_saldo_awal_adjustment_before,0)
    //                     ELSE COALESCE(ad.qty_saldo_awal_adjustment_before,0)
    //                         + COALESCE(ad.qty_terima_qc_reject_before,0)
    //                         - COALESCE(ad.qty_keluar_sewing_before,0)
    //                         - COALESCE(ad.qty_keluar_qa_before,0)
    //                 END
    //                 + COALESCE(ad.qty_terima_qc_reject,0)
    //                 - COALESCE(ad.qty_keluar_sewing,0)
    //                 - COALESCE(ad.qty_keluar_qa,0)
    //             ) AS saldo_akhir
    //         FROM all_data ad
    //         LEFT JOIN master_sb_ws m
    //             ON ad.buyer = m.buyer AND ad.ws = m.ws AND ad.styleno = m.styleno
    //             AND ad.color = m.color AND ad.size = m.size
    //         GROUP BY ad.buyer, ad.ws, ad.styleno
    //         ORDER BY ad.buyer ASC, ad.color ASC
    //     ");

    //     $rows = collect($data_preview)->map(fn ($row) => (array) $row)->toArray();

    //     return collect($rows)->map(function ($row) {
    //         return (object) [
    //             'ws'            => $row['ws'] ?? '-',
    //             'styleno'       => $row['styleno'] ?? '-',
    //             'product_group' => $row['product_group'] ?? '-',
    //             'product_item'  => $row['product_item'] ?? '-',
    //             'color'         => $row['color'] ?? '-',
    //             'size'          => $row['size'] ?? '-',
    //             'saldoawal'     => $row['saldo_awal'] ?? 0,
    //             'qtyterima'     => $row['terima_qc_reject'] ?? 0,
    //             'qtykeluar'     => ($row['keluar_sewing'] ?? 0) + ($row['keluar_qa'] ?? 0),
    //             'saldoakhir'    => $row['saldo_akhir'] ?? 0,
    //         ];
    //     });
    // }
    // public function getDataMutasiBarangJadiNew($fromDate, $toDate, $kategoriBarang, $filterInhouse = false)
    // {
    //     $mysql_sb = DB::connection('mysql_sb');

    //     $whereCategory = "1=1";
    //     if (strtolower($kategoriBarang) === 'garment') {
    //         $whereCategory = "ms.kategori = 'GARMENT'";
    //     } elseif (strtolower($kategoriBarang) === 'sample') {
    //         $whereCategory = "ms.kategori = 'SAMPLE'";
    //     } elseif (strtolower($kategoriBarang) === 'kain') {
    //         $whereCategory = "ms.kategori = 'KAIN'";
    //     }

    //     $sql = "
    //         SELECT
    //             ms.goods_code, ms.itemname, ms.styleno, ms.kpno,
    //             GROUP_CONCAT(DISTINCT ms.color ORDER BY ms.color SEPARATOR ', ') AS color,
    //             GROUP_CONCAT(DISTINCT ms.size ORDER BY ms.size SEPARATOR ', ') AS size,
    //             MAX(ms.country) AS country,
    //             GROUP_CONCAT(DISTINCT mutasi.id_so_det ORDER BY mutasi.id_so_det SEPARATOR ', ') AS id_so_det,
    //             sbws.product_item,
    //             sbws.product_group,
    //             SUM(saldo_awal) AS saldoawal,
    //             SUM(penerimaan) AS qtyterima,
    //             SUM(pengeluaran) AS qtykeluar,
    //             SUM(saldo_awal) + SUM(penerimaan) - SUM(pengeluaran) AS saldoakhir
    //         FROM (
    //             SELECT * FROM (
    //                 SELECT saldoawal.id_item, saldoawal.id_so_det,
    //                     SUM(saldo_awal) + SUM(penerimaan) - SUM(pengeluaran) AS saldo_awal,
    //                     0 AS penerimaan,
    //                     0 AS pengeluaran,
    //                     GROUP_CONCAT(DISTINCT ws) AS ws
    //                 FROM (
    //                     SELECT id_item, id_so_det, saldo AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran, NULL AS ws
    //                     FROM saldoawal_fg
    //                     WHERE periode = '2022-10-01'

    //                     UNION ALL

    //                     SELECT id_item, id_so_det, 0 AS saldo_awal, SUM(qty) AS penerimaan, 0 AS pengeluaran, NULL AS ws
    //                     FROM bpb
    //                     WHERE bpbdate >= '2022-10-01' AND bpbdate < ?
    //                     AND bpbno LIKE 'FG%'
    //                     GROUP BY id_item, id_so_det

    //                     UNION ALL

    //                     SELECT bppb.id_item, bppb.id_so_det, 0 AS saldo_awal, 0 AS penerimaan, SUM(bppb.qty) AS pengeluaran,
    //                         MAX(act_costing.kpno) AS ws
    //                     FROM bppb
    //                     LEFT JOIN so_det ON bppb.id_so_det = so_det.id
    //                     LEFT JOIN so ON so_det.id_so = so.id
    //                     LEFT JOIN act_costing ON so.id_cost = act_costing.id
    //                     WHERE bppb.bppbdate >= '2022-10-01' AND bppb.bppbdate < ?
    //                     AND bppb.bppbno LIKE 'SJ-FG%' AND COALESCE(bppb.jenis_trans, '-') NOT IN ('Pengiriman ke Gudang Barang Jadi', '')
    //                     GROUP BY bppb.id_item, bppb.id_so_det
    //                 ) saldoawal
    //                 INNER JOIN masterstyle ms ON saldoawal.id_item = ms.id_item AND saldoawal.id_so_det = ms.id_so_det
    //                 GROUP BY saldoawal.id_item, saldoawal.id_so_det
    //             ) sa

    //             UNION ALL

    //             SELECT id_item, bpb.id_so_det, 0 AS saldo_awal, SUM(bpb.qty) AS penerimaan, 0 AS pengeluaran, msw.ws AS ws
    //             FROM bpb
    //             LEFT JOIN laravel_nds.master_sb_ws msw ON bpb.id_so_det = msw.id_so_det
    //             WHERE bpbdate >= ? AND bpbdate <= ?
    //             AND bpbno LIKE 'FG%'
    //             GROUP BY id_item, id_so_det

    //             UNION ALL

    //             SELECT bppb.id_item, bppb.id_so_det, 0 AS saldo_awal, 0 AS penerimaan, SUM(bppb.qty) AS pengeluaran,
    //                 MAX(act_costing.kpno) AS ws
    //             FROM bppb
    //             LEFT JOIN so_det ON bppb.id_so_det = so_det.id
    //             LEFT JOIN so ON so_det.id_so = so.id
    //             LEFT JOIN act_costing ON so.id_cost = act_costing.id
    //             WHERE bppb.bppbdate >= ? AND bppb.bppbdate <= ?
    //             AND bppb.bppbno LIKE 'SJ-FG%' AND COALESCE(bppb.jenis_trans, '-') NOT IN ('Pengiriman ke Gudang Barang Jadi', '')
    //             GROUP BY bppb.id_item, bppb.id_so_det
    //         ) mutasi
    //         INNER JOIN masterstyle ms ON mutasi.id_item = ms.id_item AND mutasi.id_so_det = ms.id_so_det
    //         LEFT JOIN laravel_nds.master_sb_ws sbws ON ms.kpno = sbws.ws AND ms.styleno = sbws.styleno AND ms.color = sbws.color AND ms.size = sbws.size
    //         GROUP BY ms.kpno, ms.goods_code, ms.itemname, ms.styleno
    //         HAVING SUM(saldo_awal) != 0
    //             OR SUM(penerimaan) != 0
    //             OR SUM(pengeluaran) != 0
    //             OR SUM(saldo_awal) + SUM(penerimaan) - SUM(pengeluaran) != 0
    //     ";

    //     return $mysql_sb->select($sql, [
    //         $fromDate,
    //         $fromDate,
    //         $fromDate, $toDate,
    //         $fromDate, $toDate
    //     ]);
    // }


    // public function getDataMutasiBarangJadiMerge($fromDate, $toDate, $kategoriBarang)
    // {
    //     $mysql_sb = DB::connection('mysql_sb');
    //     $sql = "
    //         SELECT
    //             ms.goods_code,
    //             ms.itemname,
    //             ms.styleno,
    //             ms.kpno as ws,
    //             GROUP_CONCAT(DISTINCT ms.color ORDER BY ms.color SEPARATOR ', ') AS color,
    //             GROUP_CONCAT(DISTINCT ms.size ORDER BY ms.size SEPARATOR ', ') AS size,
    //             MAX(ms.country) AS country,
    //             GROUP_CONCAT(DISTINCT mutasi.id_so_det ORDER BY mutasi.id_so_det SEPARATOR ', ') AS id_so_det,
    //             sbws.product_item,
    //             sbws.product_group,
    //             SUM(saldo_awal) AS saldoawal,
    //             SUM(penerimaan) AS qtyterima,
    //             SUM(pengeluaran) AS qtykeluar,
    //             SUM(saldo_awal) + SUM(penerimaan) - SUM(pengeluaran) AS saldoakhir
    //         FROM (
    //             /* ==================== 1. SALDO AWAL ==================== */
    //             SELECT saldoawal.id_item, saldoawal.id_so_det,
    //                 SUM(saldo_awal) + SUM(penerimaan) - SUM(pengeluaran) AS saldo_awal,
    //                 0 AS penerimaan,
    //                 0 AS pengeluaran,
    //                 GROUP_CONCAT(DISTINCT ws) AS ws
    //             FROM (
    //                 -- Saldo Awal Base (2022-10-01)
    //                 SELECT id_item, id_so_det, saldo AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran, NULL AS ws
    //                 FROM saldoawal_fg
    //                 WHERE periode = '2022-10-01'

    //                 UNION ALL

    //                 -- Penerimaan BPB (ERP) Sebelum fromDate
    //                 SELECT id_item, id_so_det, 0 AS saldo_awal, SUM(qty) AS penerimaan, 0 AS pengeluaran, NULL AS ws
    //                 FROM bpb
    //                 WHERE bpbdate >= '2022-10-01' AND bpbdate < ?
    //                 AND bpbno LIKE 'FG%'
    //                 GROUP BY id_item, id_so_det

    //                 UNION ALL

    //                 -- Penerimaan Stok (Gudang WMS) Sebelum fromDate
    //                 SELECT ms.id_item, a.id_so_det, 0 AS saldo_awal, SUM(a.qty) AS penerimaan, 0 AS pengeluaran, NULL AS ws
    //                 FROM laravel_nds.fg_stok_bpb a
    //                 INNER JOIN masterstyle ms ON a.id_so_det = ms.id_so_det
    //                 WHERE a.cancel = 'N'
    //                 AND a.tgl_terima >= '2022-10-01' AND a.tgl_terima < ?
    //                 GROUP BY ms.id_item, a.id_so_det

    //                 UNION ALL

    //                 -- Pengeluaran BPPB (ERP) Sebelum fromDate (Excl. Ekspedisi & Mutasi Internal)
    //                 SELECT bppb.id_item, bppb.id_so_det, 0 AS saldo_awal, 0 AS penerimaan, SUM(bppb.qty) AS pengeluaran,
    //                     MAX(act_costing.kpno) AS ws
    //                 FROM bppb
    //                 LEFT JOIN so_det ON bppb.id_so_det = so_det.id
    //                 LEFT JOIN so ON so_det.id_so = so.id
    //                 LEFT JOIN act_costing ON so.id_cost = act_costing.id
    //                 WHERE bppb.bppbdate >= '2022-10-01' AND bppb.bppbdate < ?
    //                 AND bppb.bppbno LIKE 'SJ-FG%'
    //                 AND COALESCE(bppb.jenis_trans, '-') NOT IN ('Pengiriman ke Gudang Barang Jadi', 'Ekspedisi', 'Mutasi Internal', '')
    //                 GROUP BY bppb.id_item, bppb.id_so_det

    //                 UNION ALL

    //                 -- Pengeluaran Stok (Gudang WMS) Sebelum fromDate
    //                 SELECT ms.id_item, a.id_so_det, 0 AS saldo_awal, 0 AS penerimaan, SUM(a.qty_out) AS pengeluaran, NULL AS ws
    //                 FROM laravel_nds.fg_stok_bppb a
    //                 INNER JOIN masterstyle ms ON a.id_so_det = ms.id_so_det
    //                 WHERE a.cancel = 'N'
    //                 AND a.tgl_pengeluaran >= '2022-10-01' AND a.tgl_pengeluaran < ?
    //                 GROUP BY ms.id_item, a.id_so_det
    //             ) saldoawal
    //             INNER JOIN masterstyle ms ON saldoawal.id_item = ms.id_item AND saldoawal.id_so_det = ms.id_so_det
    //             GROUP BY saldoawal.id_item, saldoawal.id_so_det

    //             UNION ALL

    //             /* ==================== BPB ==================== */
    //             -- BPB (ERP)
    //             SELECT id_item, bpb.id_so_det, 0 AS saldo_awal, SUM(bpb.qty) AS penerimaan, 0 AS pengeluaran, msw.ws AS ws
    //             FROM bpb
    //             LEFT JOIN laravel_nds.master_sb_ws msw ON bpb.id_so_det = msw.id_so_det
    //             WHERE bpbdate >= ? AND bpbdate <= ?
    //             AND bpbno LIKE 'FG%'
    //             GROUP BY id_item, id_so_det

    //             UNION ALL

    //             -- Stok BPB (Gudang WMS)
    //             SELECT ms.id_item, a.id_so_det, 0 AS saldo_awal, SUM(a.qty) AS penerimaan, 0 AS pengeluaran, ac.kpno AS ws
    //             FROM laravel_nds.fg_stok_bpb a
    //             INNER JOIN so_det sd ON a.id_so_det = sd.id
    //             INNER JOIN so ON sd.id_so = so.id
    //             INNER JOIN act_costing ac ON so.id_cost = ac.id
    //             LEFT JOIN masterstyle ms ON a.id_so_det = ms.id_so_det
    //             WHERE sd.cancel = 'N' AND so.cancel_h = 'N' AND ac.aktif = 'Y' AND a.cancel = 'N'
    //             AND a.tgl_terima >= ? AND a.tgl_terima <= ?
    //             AND a.sumber_pemasukan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')
    //             GROUP BY ms.id_item, a.id_so_det

    //             UNION ALL

    //             /* ==================== BPPB ==================== */
    //             -- BPPB (ERP) Excl. Ekspedisi & Mutasi Internal
    //             SELECT bppb.id_item, bppb.id_so_det, 0 AS saldo_awal, 0 AS penerimaan, SUM(bppb.qty) AS pengeluaran,
    //                 MAX(act_costing.kpno) AS ws
    //             FROM bppb
    //             LEFT JOIN so_det ON bppb.id_so_det = so_det.id
    //             LEFT JOIN so ON so_det.id_so = so.id
    //             LEFT JOIN act_costing ON so.id_cost = act_costing.id
    //             WHERE bppb.bppbdate >= ? AND bppb.bppbdate <= ?
    //             AND bppb.bppbno LIKE 'SJ-FG%'
    //             GROUP BY bppb.id_item, bppb.id_so_det

    //             UNION ALL

    //             -- Stok BPPB (Gudang WMS)
    //             SELECT ms.id_item, a.id_so_det, 0 AS saldo_awal, 0 AS penerimaan, SUM(a.qty_out) AS pengeluaran, ac.kpno AS ws
    //             FROM laravel_nds.fg_stok_bppb a
    //             INNER JOIN so_det sd ON a.id_so_det = sd.id
    //             INNER JOIN so ON sd.id_so = so.id
    //             INNER JOIN act_costing ac ON so.id_cost = ac.id
    //             LEFT JOIN masterstyle ms ON a.id_so_det = ms.id_so_det
    //             WHERE sd.cancel = 'N' AND so.cancel_h = 'N' AND ac.aktif = 'Y' AND a.cancel = 'N'
    //             AND a.tgl_pengeluaran >= ? AND a.tgl_pengeluaran <= ?
    //             AND a.tujuan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')
    //             GROUP BY ms.id_item, a.id_so_det

    //         ) mutasi
    //         INNER JOIN masterstyle ms ON mutasi.id_item = ms.id_item AND mutasi.id_so_det = ms.id_so_det
    //         LEFT JOIN laravel_nds.master_sb_ws sbws ON ms.kpno = sbws.ws AND ms.styleno = sbws.styleno AND ms.color = sbws.color AND ms.size = sbws.size
    //         GROUP BY ms.kpno, ms.goods_code, ms.itemname, ms.styleno
    //         HAVING SUM(saldo_awal) != 0
    //             OR SUM(penerimaan) != 0
    //             OR SUM(pengeluaran) != 0
    //             OR SUM(saldo_awal) + SUM(penerimaan) - SUM(pengeluaran) != 0
    //     ";

    //     return $mysql_sb->select($sql, [
    //         $fromDate,
    //         $fromDate,
    //         $fromDate,
    //         $fromDate,
    //         $fromDate, $toDate,
    //         $fromDate, $toDate,
    //         $fromDate, $toDate,
    //         $fromDate, $toDate
    //     ]);
    // }


    // $sql = "
        //     SELECT
        //         ac.kpno AS ws,
        //         ac.styleno AS styleno,
        //         sod2.color AS color,
        //         IFNULL(msw.product_group, '-') AS product_group,
        //         IFNULL(msw.product_item, '-') AS product_item,
        //         mutasi.jenis_transaksi,
        //         mutasi.tgl_transaksi,
        //         mutasi.no_transaksi,
        //         SUM(mutasi.saldo_awal) AS saldoawal,
        //         SUM(mutasi.penerimaan) AS qtyterima,
        //         SUM(mutasi.pengeluaran) AS qtykeluar,
        //         (SUM(mutasi.saldo_awal) + SUM(mutasi.penerimaan) - SUM(mutasi.pengeluaran)) AS saldoakhir
        //     FROM (

        //         -- ==========================================
        //         -- SALDO AWAL
        //         -- ==========================================

        //         SELECT s.id_so_det, 'SALDO_AWAL' AS no_transaksi, s.periode AS tgl_transaksi, 'SA - MASTER' AS jenis_transaksi, s.saldo AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran
        //         FROM saldoawal_fg s
        //         INNER JOIN masterstyle ms ON s.id_item = ms.id_item AND s.id_so_det = ms.id_so_det
        //         WHERE s.periode = ?

        //         UNION ALL

        //         SELECT a.id_so_det, a.bpbno_int AS no_transaksi, a.bpbdate AS tgl_transaksi, 'SA - BPB' AS jenis_transaksi, a.qty AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran
        //         FROM bpb a
        //         INNER JOIN masterstyle ms ON a.id_item = ms.id_item AND a.id_so_det = ms.id_so_det
        //         WHERE a.bpbdate >= ? AND a.bpbdate < ?
        //         AND a.bpbno LIKE 'FG%'

        //         UNION ALL

        //         SELECT a.id_so_det, a.bppbno_int AS no_transaksi, a.bppbdate AS tgl_transaksi, 'SA - BPPB' AS jenis_transaksi, -a.qty AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran
        //         FROM bppb a
        //         INNER JOIN masterstyle ms ON a.id_item = ms.id_item AND a.id_so_det = ms.id_so_det
        //         WHERE a.bppbdate >= ? AND a.bppbdate < ?
        //         AND a.bppbno LIKE 'SJ-FG%'

        //         UNION ALL

        //         SELECT a.id_so_det, a.no_trans AS no_transaksi, a.tgl_terima AS tgl_transaksi, 'SA - NDS BPB' AS jenis_transaksi, a.qty AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran
        //         FROM laravel_nds.fg_stok_bpb a
        //         WHERE a.tgl_terima < ?

        //         UNION ALL

        //         SELECT a.id_so_det, a.no_trans AS no_transaksi, a.tgl_terima AS tgl_transaksi, 'SA - NDS BPB SCAN' AS jenis_transaksi, a.qty AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran
        //         FROM laravel_nds.fg_stok_bpb_scan a
        //         WHERE a.tgl_terima < ?

        //         UNION ALL

        //         SELECT a.id_so_det, a.no_trans_out AS no_transaksi, a.tgl_pengeluaran AS tgl_transaksi, 'SA - NDS BPPB' AS jenis_transaksi, -a.qty_out AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran
        //         FROM laravel_nds.fg_stok_bppb a
        //         WHERE a.tgl_pengeluaran < ?

        //         UNION ALL

        //         SELECT fg.so_det_id AS id_so_det, fg.no_trans AS no_transaksi, fg.created_at AS tgl_transaksi, 'SA - NDS PACKING' AS jenis_transaksi, fg.qty AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran
        //         FROM laravel_nds.fg_stok_penerimaan_packing fg
        //         LEFT JOIN laravel_nds.packing_out_gudang_stok packing_out ON packing_out.id = fg.packing_out_gudang_stok_id
        //         WHERE fg.created_at < ?

        //         -- ==========================================
        //         -- ON GOING (MUTASI)
        //         -- ==========================================

        //         UNION ALL

        //         SELECT a.id_so_det, a.bpbno_int AS no_transaksi, a.bpbdate AS tgl_transaksi, 'IN - BPB' AS jenis_transaksi, 0 AS saldo_awal, a.qty AS penerimaan, 0 AS pengeluaran
        //         FROM bpb a
        //         LEFT JOIN mastersupplier d ON a.id_supplier = d.id_supplier
        //         INNER JOIN so_det sod ON a.id_so_det = sod.id
        //         INNER JOIN so ON sod.id_so = so.id
        //         INNER JOIN act_costing ac ON so.id_cost = ac.id
        //         WHERE a.bpbdate >= ? AND a.bpbdate <= ?
        //         AND a.bpbno_int LIKE 'FG%'
        //         AND a.cancel = 'N'
        //         AND IFNULL(d.supplier, '') != 'BARANG JADI STOCK'

        //         UNION ALL

        //         SELECT a.id_so_det, a.no_trans AS no_transaksi, a.tgl_terima AS tgl_transaksi, 'IN - NDS BPB' AS jenis_transaksi, 0 AS saldo_awal, a.qty AS penerimaan, 0 AS pengeluaran
        //         FROM laravel_nds.fg_stok_bpb a
        //         INNER JOIN so_det sd ON a.id_so_det = sd.id
        //         INNER JOIN so ON sd.id_so = so.id
        //         INNER JOIN act_costing ac ON so.id_cost = ac.id
        //         WHERE a.tgl_terima >= ? AND a.tgl_terima <= ?
        //         AND a.cancel = 'N'
        //         AND so.cancel_h = 'N'
        //         AND ac.aktif = 'Y'
        //         AND a.sumber_pemasukan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')

        //         UNION ALL

        //         SELECT a.id_so_det, a.no_trans AS no_transaksi, a.tgl_terima AS tgl_transaksi, 'IN - NDS BPB SCAN' AS jenis_transaksi, 0 AS saldo_awal, a.qty AS penerimaan, 0 AS pengeluaran
        //         FROM laravel_nds.fg_stok_bpb_scan a
        //         INNER JOIN so_det sd ON a.id_so_det = sd.id
        //         INNER JOIN so ON sd.id_so = so.id
        //         INNER JOIN act_costing ac ON so.id_cost = ac.id
        //         WHERE a.tgl_terima >= ? AND a.tgl_terima <= ?
        //         AND a.cancel = 'N'
        //         AND so.cancel_h = 'N'
        //         AND ac.aktif = 'Y'
        //         AND a.sumber_pemasukan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')

        //         UNION ALL

        //         SELECT a.id_so_det, a.bppbno_int AS no_transaksi, a.bppbdate AS tgl_transaksi, 'OUT - BPPB' AS jenis_transaksi, 0 AS saldo_awal, 0 AS penerimaan, a.qty AS pengeluaran
        //         FROM bppb a
        //         LEFT JOIN mastersupplier d ON a.id_supplier = d.id_supplier
        //         INNER JOIN so_det sd ON a.id_so_det = sd.id
        //         INNER JOIN so ON sd.id_so = so.id
        //         INNER JOIN act_costing ac ON so.id_cost = ac.id
        //         LEFT JOIN laravel_nds.master_sb_ws msw ON a.id_so_det = msw.id_so_det
        //         WHERE a.bppbdate >= ? AND a.bppbdate <= ?
        //         AND a.bppbno_int LIKE 'FG%'
        //         AND COALESCE(a.jenis_trans, '-') NOT IN ('Pengiriman ke Gudang Barang Jadi', '')
        //         AND COALESCE(a.tujuan, '') NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')
        //         AND IFNULL(d.supplier, '') != 'BARANG JADI STOCK'
        //         AND a.cancel = 'N'
        //         AND so.cancel_h = 'N'
        //         AND ac.aktif = 'Y'

        //         UNION ALL

        //         SELECT a.id_so_det, a.no_trans_out AS no_transaksi, a.tgl_pengeluaran AS tgl_transaksi, 'OUT - NDS BPPB' AS jenis_transaksi, 0 AS saldo_awal, 0 AS penerimaan, a.qty_out AS pengeluaran
        //         FROM laravel_nds.fg_stok_bppb a
        //         INNER JOIN so_det sd ON a.id_so_det = sd.id
        //         INNER JOIN so ON sd.id_so = so.id
        //         INNER JOIN act_costing ac ON so.id_cost = ac.id
        //         LEFT JOIN laravel_nds.master_sb_ws msw ON a.id_so_det = msw.id_so_det
        //         WHERE a.tgl_pengeluaran >= ? AND a.tgl_pengeluaran <= ?
        //         AND a.cancel = 'N'
        //         AND so.cancel_h = 'N'
        //         AND ac.aktif = 'Y'
        //         AND a.tujuan NOT IN ('EXPEDISI', 'EKSPEDISI', 'MUTASI INTERNAL')

        //     ) AS mutasi
        //     INNER JOIN so_det sod2 ON mutasi.id_so_det = sod2.id
        //     INNER JOIN so so2 ON sod2.id_so = so2.id
        //     INNER JOIN act_costing ac ON so2.id_cost = ac.id
        //     LEFT JOIN laravel_nds.master_sb_ws msw ON mutasi.id_so_det = msw.id_so_det

        //     GROUP BY
        //         ac.kpno
        //     HAVING SUM(mutasi.saldo_awal) != 0
        //         OR SUM(mutasi.penerimaan) != 0
        //         OR SUM(mutasi.pengeluaran) != 0

        //     ORDER BY ws ASC, color ASC, tgl_transaksi ASC
        // ";

    // public function getDataMutasiBarangJadiMerge($fromDate, $toDate, $kategoriBarang)
    // {
    //     ini_set('memory_limit', '1024M');
    //     ini_set('max_execution_time', 120);

    //     $mysql_sb = DB::connection('mysql_sb');
    //     $baselineDate = '2022-10-01';

    //     $whereCondition = '';
    //     if($fromDate >= '2024-01-01'){
    //         $whereCondition = "AND id_supplier NOT IN ('1038','1039')";
    //     }

    //     $sql = "WITH erp AS (
    //                 SELECT id_so_det, saldo AS saldo_awal, 0 AS penerimaan, 0 AS pengeluaran
    //                 FROM saldoawal_fg
    //                 WHERE periode = ?

    //                 UNION ALL

    //                 SELECT id_so_det, 0, SUM(qty), 0
    //                 FROM bpb
    //                 WHERE bpbdate >= ? AND bpbdate < ?
    //                 AND bpbno LIKE 'FG%'
    //                         AND bpb.cancel = 'N'
    //                         $whereCondition
    //                 GROUP BY id_so_det

    //                 UNION ALL

    //                 SELECT id_so_det, 0, 0, SUM(qty)
    //                 FROM bppb
    //                 WHERE bppbdate >= ? AND bppbdate < ?
    //                 AND bppbno LIKE 'SJ-FG%'
    //                         AND bppb.cancel = 'N'
    //                         $whereCondition
    //                 GROUP BY id_so_det
    //             ),
    //             gabung AS (
    //                 -- ERP (hanya yang ada di masterstyle)
    //                 SELECT  id_so_det, saldo_awal, penerimaan, pengeluaran
    //                 FROM erp

    //                 UNION ALL

    //                 -- NDS penerimaan
    //                 SELECT id_so_det, 0, SUM(qty), 0
    //                 FROM laravel_nds.fg_stok_bpb
    //                 WHERE tgl_terima >= ? AND tgl_terima < ?
    //                 AND sumber_pemasukan NOT IN ('EKSPEDISI', 'EXPEDISI', 'MUTASI INTERNAL')
    //                         AND fg_stok_bpb.cancel = 'N'
    //                 GROUP BY id_so_det


    //                 UNION ALL

    //                 SELECT id_so_det, 0, COUNT(*), 0
    //                 FROM laravel_nds.fg_stok_bpb_scan
    //                 WHERE tgl_terima >= ? AND tgl_terima < ?
    //                 AND sumber_pemasukan NOT IN ('EKSPEDISI', 'EXPEDISI', 'MUTASI INTERNAL')
    //                         AND fg_stok_bpb_scan.cancel = 'N'
    //                 GROUP BY id_so_det

    //                 UNION ALL

    //                 -- NDS pengeluaran
    //                 SELECT id_so_det, 0, 0, SUM(qty_out)
    //                 FROM laravel_nds.fg_stok_bppb
    //                 WHERE tgl_pengeluaran >= ? AND tgl_pengeluaran < ?
    //                 AND tujuan NOT IN ('EKSPEDISI', 'EXPEDISI', 'MUTASI INTERNAL')
    //                         AND fg_stok_bppb.cancel = 'N'
    //                 GROUP BY id_so_det
    //             ),
    //             saldo_awal AS (
    //                 SELECT
    //                     id_so_det,
    //                     SUM(saldo_awal) + SUM(penerimaan) - SUM(pengeluaran) AS saldo_awal
    //                 FROM gabung
    //                 GROUP BY id_so_det
    //             ),
    //             mut_ongoing AS (
    //                 WITH erp AS (
    //                     SELECT id_item, id_so_det, SUM(qty) penerimaan, 0 pengeluaran
    //                     FROM bpb
    //                     WHERE bpbdate >= ? AND bpbdate <= ?
    //                     AND bpbno LIKE 'FG%'
    //                                 AND bpb.cancel = 'N'
    //                                 $whereCondition
    //                     GROUP BY id_so_det


    //                     UNION ALL

    //                     SELECT id_item, id_so_det, 0, SUM(qty)
    //                     FROM bppb
    //                     WHERE bppbdate >= ? AND bppbdate <= ?
    //                     AND bppbno LIKE 'SJ-FG%'
    //                                 AND bppb.cancel = 'N'
    //                                 $whereCondition
    //                     GROUP BY id_so_det
    //                 ),
    //                 gabung AS (
    //                     -- ERP (hanya yang ada di masterstyle)
    //                     SELECT id_so_det, penerimaan, pengeluaran
    //                     FROM erp

    //                     UNION ALL

    //                     -- NDS penerimaan
    //                     SELECT id_so_det, SUM(qty), 0
    //                     FROM laravel_nds.fg_stok_bpb
    //                     WHERE tgl_terima >= ? AND tgl_terima <= ?
    //                     AND sumber_pemasukan NOT IN ('EKSPEDISI', 'EXPEDISI', 'MUTASI INTERNAL')
    //                                 AND fg_stok_bpb.cancel = 'N'
    //                     GROUP BY id_so_det

    //                     UNION ALL

    //                     SELECT id_so_det, COUNT(*), 0
    //                     FROM laravel_nds.fg_stok_bpb_scan
    //                     WHERE tgl_terima >= ? AND tgl_terima <= ?
    //                     AND sumber_pemasukan NOT IN ('EKSPEDISI', 'EXPEDISI', 'MUTASI INTERNAL')
    //                                 AND fg_stok_bpb_scan.cancel = 'N'
    //                     GROUP BY id_so_det

    //                     UNION ALL

    //                     -- NDS pengeluaran
    //                     SELECT id_so_det, 0, SUM(qty_out)
    //                     FROM laravel_nds.fg_stok_bppb
    //                     WHERE tgl_pengeluaran >= ? AND tgl_pengeluaran <= ?
    //                     AND tujuan NOT IN ('EKSPEDISI', 'EXPEDISI', 'MUTASI INTERNAL')
    //                                 AND fg_stok_bppb.cancel = 'N'
    //                     GROUP BY id_so_det
    //                 )
    //                 SELECT
    //                     id_so_det,
    //                     SUM(penerimaan) penerimaan,
    //                     SUM(pengeluaran) pengeluaran
    //                 FROM gabung
    //                 GROUP BY id_so_det
    //             )

    //             SELECT
    //                 a.id_so_det,
    //                 msw.id_item,
    //                 ac.kpno,
    //                 ac.styleno,
    //                 IFNULL(msw.product_group, '-') AS product_group,
    //                 IFNULL(msw.product_item, '-') AS product_item,
    //                 sd.cancel,
    //                 so.cancel_h,
    //                 ac.aktif,
    //                 COALESCE(SUM(sa), 0) AS saldo_awal,
    //                 COALESCE(SUM(penerimaan), 0) AS penerimaan,
    //                 COALESCE(SUM(pengeluaran), 0) AS pengeluaran,
    //                 COALESCE(SUM(sa), 0) + COALESCE(SUM(penerimaan), 0) - COALESCE(SUM(pengeluaran), 0) AS saldo_akhir
    //             FROM (
    //                 SELECT id_so_det, saldo_awal AS sa, 0 AS penerimaan, 0 AS pengeluaran
    //                 FROM saldo_awal
    //                 UNION ALL
    //                 SELECT id_so_det, 0, penerimaan, pengeluaran
    //                 FROM mut_ongoing
    //             ) a
    //             INNER JOIN so_det sd      ON a.id_so_det = sd.id
    //             INNER JOIN so             ON sd.id_so = so.id
    //             INNER JOIN act_costing ac ON so.id_cost = ac.id
    //             LEFT JOIN masterstyle ms  ON a.id_so_det = ms.id_so_det
    //             LEFT JOIN (
    //                 SELECT id_so_det, MAX(ws) AS id_item, MAX(product_group) AS product_group, MAX(product_item) AS product_item
    //                 FROM laravel_nds.master_sb_ws
    //                 GROUP BY id_so_det
    //             ) msw ON a.id_so_det = msw.id_so_det
    //             WHERE sd.cancel = 'N'
    //             AND so.cancel_h = 'N'
    //             AND ac.aktif = 'Y'
    //             GROUP BY ac.kpno, ac.styleno, msw.product_group, msw.product_item, sd.cancel, so.cancel_h, ac.aktif
    //             HAVING saldo_awal <> 0
    //                 OR penerimaan <> 0
    //                 OR pengeluaran <> 0
    //             ORDER BY kpno ASC
    //     ";
    //     $bindings = [
    //         $baselineDate,              // 1. saldoawal_fg (periode = ?)

    //         $baselineDate,$fromDate,   // 2. bpb saldo awal (bpbdate >= ? AND bpbdate < ?)
    //         $baselineDate,$fromDate,   // 3. bppb saldo awal (bppbdate >= ? AND bppbdate < ?)

    //         $baselineDate,$fromDate,   // 4. fg_stok_bpb saldo awal (tgl_terima >= ? AND tgl_terima < ?)
    //         $baselineDate,$fromDate,   // 5. fg_stok_bpb_scan saldo awal (tgl_terima >= ? AND tgl_terima < ?)
    //         $baselineDate,$fromDate,   // 6. fg_stok_bppb saldo awal (tgl_pengeluaran >= ? AND tgl_pengeluaran < ?)

    //         $fromDate,$toDate,         // 7. bpb on-going penerimaan (bpbdate >= ? AND bpbdate <= ?)
    //         $fromDate,$toDate,         // 8. bppb on-going pengeluaran (bppbdate >= ? AND bppbdate <= ?)

    //         $fromDate,$toDate,         // 9. fg_stok_bpb on-going (tgl_terima >= ? AND tgl_terima <= ?)
    //         $fromDate,$toDate,         // 10. fg_stok_bpb_scan on-going (tgl_terima >= ? AND tgl_terima <= ?)
    //         $fromDate,$toDate,         // 11. fg_stok_bppb on-going (tgl_pengeluaran >= ? AND tgl_pengeluaran <= ?)
    //     ];

    //     $rows = $mysql_sb->select($sql, $bindings);

    //     return collect($rows)->map(function ($row) {
    //         return (object) [
    //             'ws'            => $row->kpno,
    //             'styleno'       => $row->styleno,
    //             'product_group' => $row->product_group,
    //             'product_item'  => $row->product_item,
    //             'saldoawal'     => (float) $row->saldo_awal,
    //             'qtyterima'     => (float) $row->penerimaan,
    //             'qtykeluar'     => (float) $row->pengeluaran,
    //             'saldoakhir'    => (float) $row->saldo_akhir,
    //         ];
    //     })->values();
    // }

    // public function getDataMutasiBarangJadiMerge($fromDate, $toDate, $kategoriBarang = null)
    // {
    //     ini_set('memory_limit', '1024M');
    //     ini_set('max_execution_time', 120);

    //     $mysql_sb = DB::connection('mysql_sb');

    //     $tglPeriode   = '2022-10-01';
    //     $tglFilterSup = '2024-01-01';

    //     $sql = "
    //         WITH trx AS (
    //             -- 1. Saldo awal periode
    //             SELECT id_so_det, CAST('$tglPeriode' AS DATE) AS tgl, saldo, 0 AS masuk, 0 AS keluar
    //             FROM saldoawal_fg
    //             WHERE periode = '$tglPeriode'

    //             UNION ALL

    //             -- 2. ERP penerimaan
    //             SELECT id_so_det, bpbdate, 0 AS saldo, qty AS masuk, 0 AS keluar
    //             FROM bpb
    //             WHERE bpbdate >= '$tglPeriode' AND bpbdate <= '$toDate'
    //             AND bpbno LIKE 'FG%'
    //             AND cancel = 'N'
    //             AND (bpbdate < '$tglFilterSup' OR id_supplier NOT IN ('1038','1039'))

    //             UNION ALL

    //             -- 3. ERP pengeluaran
    //             SELECT id_so_det, bppbdate, 0, 0, qty
    //             FROM bppb
    //             WHERE bppbdate >= '$tglPeriode' AND bppbdate <= '$toDate'
    //             AND bppbno LIKE 'SJ-FG%'
    //             AND cancel = 'N'
    //             AND (bppbdate < '$tglFilterSup' OR id_supplier NOT IN ('1038','1039'))

    //             UNION ALL

    //             -- 4. NDS penerimaan
    //             SELECT id_so_det, tgl_terima, 0, qty, 0
    //             FROM laravel_nds.fg_stok_bpb
    //             WHERE tgl_terima >= '$tglPeriode' AND tgl_terima <= '$toDate'
    //             AND cancel = 'N'
    //             AND (tgl_terima < '$tglFilterSup' OR sumber_pemasukan NOT IN ('EKSPEDISI','EXPEDISI','MUTASI INTERNAL'))

    //             UNION ALL

    //             -- 5. NDS penerimaan (scan, 1 baris = 1 pcs)
    //             SELECT id_so_det, tgl_terima, 0, 1, 0
    //             FROM laravel_nds.fg_stok_bpb_scan
    //             WHERE tgl_terima >= '$tglPeriode' AND tgl_terima <= '$toDate'
    //             AND cancel = 'N'
    //             AND (tgl_terima < '$tglFilterSup' OR sumber_pemasukan NOT IN ('EKSPEDISI','EXPEDISI','MUTASI INTERNAL'))

    //             UNION ALL

    //             -- 6. NDS pengeluaran
    //             SELECT id_so_det, tgl_pengeluaran, 0, 0, qty_out
    //             FROM laravel_nds.fg_stok_bppb
    //             WHERE tgl_pengeluaran >= '$tglPeriode' AND tgl_pengeluaran <= '$toDate'
    //             AND cancel = 'N'
    //             AND (tgl_pengeluaran < '$tglFilterSup' OR tujuan NOT IN ('EKSPEDISI','EXPEDISI','MUTASI INTERNAL'))
    //         ),
    //         rekap AS (
    //             SELECT
    //                 id_so_det,
    //                 SUM(saldo) + SUM(CASE WHEN tgl < '$fromDate' THEN masuk - keluar ELSE 0 END) AS saldo_awal,
    //                 SUM(CASE WHEN tgl >= '$fromDate' THEN masuk  ELSE 0 END) AS penerimaan,
    //                 SUM(CASE WHEN tgl >= '$fromDate' THEN keluar ELSE 0 END) AS pengeluaran
    //             FROM trx
    //             GROUP BY id_so_det
    //         )

    //         SELECT
    //             ac.kpno,
    //             MAX(ms.id_item) AS id_item,
    //             MAX(ac.styleno) AS styleno,
    //             MAX(sd.color) AS color,
    //             MAX(mp.product_group) AS product_group,
    //             MAX(mp.product_item) AS product_item,
    //             MAX(sd.size) AS size,
    //             SUM(r.saldo_awal) AS saldo_awal,
    //             SUM(r.penerimaan) AS penerimaan,
    //             SUM(r.pengeluaran) AS pengeluaran,
    //             SUM(r.saldo_awal) + SUM(r.penerimaan) - SUM(r.pengeluaran) AS saldo_akhir
    //         FROM rekap r
    //         INNER JOIN so_det sd       ON r.id_so_det = sd.id
    //         INNER JOIN so              ON sd.id_so = so.id
    //         INNER JOIN act_costing ac  ON so.id_cost = ac.id
    //         LEFT JOIN masterstyle ms   ON r.id_so_det = ms.id_so_det
    //         LEFT JOIN masterproduct mp ON ac.id_product = mp.id
    //         WHERE sd.cancel = 'N'
    //         AND so.cancel_h = 'N'
    //         AND ac.aktif = 'Y'
    //         GROUP BY ac.kpno
    //         HAVING SUM(r.saldo_awal) <> 0 OR SUM(r.penerimaan) <> 0 OR SUM(r.pengeluaran) <> 0
    //         ORDER BY ac.kpno ASC
    //     ";

    //     $rows = $mysql_sb->select($sql);

    //     return collect($rows)->map(function ($row) {
    //         return (object) [
    //             'id_item'    => $row->id_item ?? '-',
    //             'ws'         => $row->kpno ?? '-',
    //             'product_group' => $row->product_group ?? '-',
    //             'product_item'  => $row->product_item ?? '-',
    //             'styleno'    => $row->styleno ?? '-',
    //             'color'      => $row->color ?? '-',
    //             'size'       => $row->size ?? '-',
    //             'saldoawal'  => (float) $row->saldo_awal,
    //             'qtyterima'  => (float) $row->penerimaan,
    //             'qtykeluar'  => (float) $row->pengeluaran,
    //             'saldoakhir' => (float) $row->saldo_akhir,
    //         ];
    //     })->values();
    // }

    public function getDataMutasiBarangJadiMerge($fromDate, $toDate, $kategoriBarang = null)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', 120);

        $mysql_sb = DB::connection('mysql_sb');

        $tglCutOff = self::TGL_CUTOFF_BJ_MERGE;
        $fromDate  = max(date('Y-m-d', strtotime($fromDate)), $tglCutOff);
        $toDate    = date('Y-m-d', strtotime($toDate));

        if ($toDate < $tglCutOff) {
            return collect();
        }

        $sql = "
            WITH trx AS (
                SELECT id_so_det, bpbdate AS tgl, qty AS masuk, 0 AS keluar
                FROM bpb
                WHERE bpbdate >= '$tglCutOff' AND bpbdate <= '$toDate'
                AND bpbno LIKE 'FG%'
                AND cancel = 'N'
                AND id_supplier NOT IN ('1038','1039')

                UNION ALL

                SELECT id_so_det, bppbdate, 0, qty
                FROM bppb
                WHERE bppbdate >= '$tglCutOff' AND bppbdate <= '$toDate'
                AND bppbno LIKE 'SJ-FG%'
                AND cancel = 'N'
                AND id_supplier NOT IN ('1038','1039')

                UNION ALL

                SELECT id_so_det, tgl_terima, qty, 0
                FROM laravel_nds.fg_stok_bpb
                WHERE tgl_terima >= '$tglCutOff' AND tgl_terima <= '$toDate'
                AND cancel = 'N'
                AND sumber_pemasukan NOT IN ('EKSPEDISI','EXPEDISI','MUTASI INTERNAL')

                UNION ALL

                SELECT id_so_det, tgl_terima, 1, 0
                FROM laravel_nds.fg_stok_bpb_scan
                WHERE tgl_terima >= '$tglCutOff' AND tgl_terima <= '$toDate'
                AND cancel = 'N'
                AND sumber_pemasukan NOT IN ('EKSPEDISI','EXPEDISI','MUTASI INTERNAL')

                UNION ALL

                SELECT id_so_det, tgl_pengeluaran, 0, qty_out
                FROM laravel_nds.fg_stok_bppb
                WHERE tgl_pengeluaran >= '$tglCutOff' AND tgl_pengeluaran <= '$toDate'
                AND cancel = 'N'
                AND tujuan NOT IN ('EKSPEDISI','EXPEDISI','MUTASI INTERNAL')
            ),
            rekap AS (
                SELECT
                    id_so_det,
                    SUM(CASE WHEN tgl < '$fromDate' THEN masuk - keluar ELSE 0 END) AS saldo_awal,
                    SUM(CASE WHEN tgl >= '$fromDate' THEN masuk  ELSE 0 END) AS penerimaan,
                    SUM(CASE WHEN tgl >= '$fromDate' THEN keluar ELSE 0 END) AS pengeluaran
                FROM trx
                GROUP BY id_so_det
            ),
            gabung AS (
                SELECT ac.kpno, ms.id_item, ac.styleno, sd.color, ac.id_product, sd.size, r.saldo_awal, r.penerimaan, r.pengeluaran
                FROM rekap r
                INNER JOIN so_det sd       ON r.id_so_det = sd.id
                INNER JOIN so              ON sd.id_so = so.id
                INNER JOIN act_costing ac  ON so.id_cost = ac.id
                LEFT JOIN masterstyle ms   ON r.id_so_det = ms.id_so_det
                WHERE sd.cancel = 'N'
                AND so.cancel_h = 'N'
                AND ac.aktif = 'Y'

                UNION ALL

                SELECT sa.ws, NULL, ac.styleno, NULL, ac.id_product, NULL, sa.saldo, 0, 0
                FROM saldoawal_fg_merge sa
                INNER JOIN (
                    SELECT kpno, MAX(styleno) AS styleno, MAX(id_product) AS id_product
                    FROM act_costing
                    WHERE aktif = 'Y'
                    GROUP BY kpno
                ) ac ON sa.ws = ac.kpno
                WHERE sa.periode = '$tglCutOff'
            )

            SELECT
                g.kpno,
                MAX(g.id_item) AS id_item,
                MAX(g.styleno) AS styleno,
                MAX(g.color) AS color,
                MAX(mp.product_group) AS product_group,
                MAX(mp.product_item) AS product_item,
                MAX(g.size) AS size,
                SUM(g.saldo_awal) AS saldo_awal,
                SUM(g.penerimaan) AS penerimaan,
                SUM(g.pengeluaran) AS pengeluaran,
                SUM(g.saldo_awal) + SUM(g.penerimaan) - SUM(g.pengeluaran) AS saldo_akhir
            FROM gabung g
            LEFT JOIN masterproduct mp ON g.id_product = mp.id
            GROUP BY g.kpno
            HAVING SUM(g.saldo_awal) <> 0 OR SUM(g.penerimaan) <> 0 OR SUM(g.pengeluaran) <> 0
            ORDER BY g.kpno ASC
        ";

        $rows = $mysql_sb->select($sql);

        return collect($rows)->map(function ($row) {
            return (object) [
                'id_item'    => $row->id_item ?? '-',
                'ws'         => $row->kpno ?? '-',
                'product_group' => $row->product_group ?? '-',
                'product_item'  => $row->product_item ?? '-',
                'styleno'    => $row->styleno ?? '-',
                'color'      => $row->color ?? '-',
                'size'       => $row->size ?? '-',
                'saldoawal'  => (float) $row->saldo_awal,
                'qtyterima'  => (float) $row->penerimaan,
                'qtykeluar'  => (float) $row->pengeluaran,
                'saldoakhir' => (float) $row->saldo_akhir,
            ];
        })->values();
    }

    public function exportExcelBarangJadiMerge($fromDate, $toDate)
    {
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '3600');

        $fromDate = max(date('Y-m-d', strtotime($fromDate)), self::TGL_CUTOFF_BJ_MERGE);

        $data = $this->getDataMutasiBarangJadiMerge($fromDate, $toDate, 'all');

        $fileName = 'laporan-mutasi-barang-jadi-merge';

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
            ['LAPORAN MUTASI BARANG JADI MERGE'],
            [
                'font-style' => 'bold',
                'font-size'  => 14,
                'halign'     => 'center',
                'valign'     => 'center',
            ]
        );

        $sheet->writeRow(
            ['Periode ' . date('Y-m-d', strtotime($fromDate)) . ' s/d ' . date('Y-m-d', strtotime($toDate))],
            [
                'halign' => 'center',
            ]
        );

        $sheet->writeRow(['']);

        $sheet->writeRow([
            'No',
            'Kode Barang',
            'Nama Barang',
            'Sat',
            'Saldo Awal',
            'Pemasukan',
            'Pengeluaran',
            'Penyesuaian',
            'Saldo Buku',
            'Stock Opname',
            'Selisih',
            'Ket'
        ], [
            'font-style' => 'bold',
            'border'     => 'thin',
            'halign'     => 'center',
            'valign'     => 'center',
        ]);

        $gayaAngka = array_fill_keys(['E', 'F', 'G', 'H', 'I', 'J', 'K'], ['format' => '#,##0.00']);

        $no = 1;
        foreach ($data as $row) {

            // Sesuaikan urutan data baris Excel[cite: 4]
            $rows = [
                $no++,
                $row->ws ?? '-',             // Kode Brg diisi ws
                $row->product_item ?? '-',   // Nama Brg diisi product item
                'PCS',                       // Satuan (hardcode PCS sesuai format web)
                (float) ($row->saldoawal ?? 0),
                (float) ($row->qtyterima ?? 0),
                (float) ($row->qtykeluar ?? 0),
                (float) ($row->penyesuaian ?? 0),
                (float) ($row->saldoakhir ?? 0), // Saldo Buku
                (float) ($row->stockopname ?? 0),
                (float) ($row->selisih ?? 0),
                $row->keterangan ?? '-'
            ];

            $sheet->writeRow($rows, [ 'border' => 'thin' ], $gayaAngka);
        }

        // Sesuaikan range kolom menjadi A sampai L (12 kolom)[cite: 4]
        foreach (range('A', 'L') as $col) {
            $sheet->setColWidth($col, 20);
        }

        return $excel->download();
    }




}
