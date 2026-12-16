<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Jurnal otomatis BPB dan BPPB (retur).
 *
 * SQL di kelas ini SALINAN dari ap_dev/module/AP/proses_repost_bpb.php,
 * yaitu menu Repost Jurnal BPB yang dipakai Accounting untuk membetulkan
 * jurnal. Approval memakai SQL yang sama supaya jurnal hasil approval dan
 * jurnal hasil repost selalu sama persis. Kalau salah satu diperbaiki,
 * perbaiki dua-duanya. Salinan yang sama ada juga di aplikasi ERP, di
 * pages/forms/jurnal_bpb_fungsi.php.
 *
 * Dua penyesuaian dari berkas asalnya:
 * 1. Nama CTE "bpb" diganti "bpb_grup". Di MariaDB 10.4 nama CTE yang sama
 *    dengan nama tabel bikin query gagal "Unknown column 'qty'".
 * 2. Daftar dokumennya satu nomor saja lewat binding, bukan IN (banyak).
 *
 * Yang penting dibaca sebelum mengubah:
 * - Baris bernilai nol TIDAK dijurnal (lihat "where (debit-credit) != 0").
 *   Dokumen FOC berharga 0 memang tidak menghasilkan jurnal - itu bukan
 *   kegagalan, dan jumlahnya ribuan per bulan. Begitu juga dokumen FG/OUT.
 * - Leg piutang buyer: 1.34.71 (PIUTANG LAIN-LAIN PIHAK KETIGA - JASA) kalau
 *   jenis transaksi BPB-nya "Pengembalian dari Subkontraktor Jasa", selain itu
 *   1.34.05 (BAHAN BAKU / BAHAN PEMBANTU). Untuk retur (BPPB) yang dilihat
 *   jenis transaksi BPB asalnya (bpbno_ro), supaya returnya membalik COA yang
 *   sama dengan jurnal penerimaannya.
 * - Leg buyer (1.34.05 atau 1.34.71 / 8.07.01) hanya untuk dokumen yang po_header_draft
 *   tipe_com-nya BUYER. Penyaringnya ada DI DALAM tiap CTE *_buyer. Jangan
 *   dipindah jadi WHERE EXISTS di luar: EXISTS tidak terikat ke barisnya,
 *   jadi satu dokumen BUYER membuat semua dokumen kebagian leg buyer.
 * - COA diambil dari ap_mapping_coa_jurnal (bukan mastercoa_v2), kategori
 *   supplier dari ap_mapping_supplier, kurs dari ap_masterrate.
 * - total = dpp + ppn, dua-duanya dibulatkan 4 desimal, supaya jurnalnya
 *   tidak pernah selisih 0,01 seperti cara lama yang membulatkan 2 desimal.
 * - Jalankan SESUDAH bpb/bppb di-update confirm='Y': approve_by dan
 *   approve_date diambil dari kolom confirm_by dan confirm_date.
 */
class JurnalBpbService
{
    /** Tulis jurnal untuk satu nomor BPB. Balikannya jumlah baris jurnal. */
    public static function tulisBpb($noDok)
    {
        return self::jalan(self::sqlPenerimaan(), $noDok, 'bpb');
    }

    /** Tulis jurnal untuk satu nomor BPPB (retur). */
    public static function tulisBppb($noDok)
    {
        return self::jalan(self::sqlPengeluaran(), $noDok, 'bppb');
    }

    private static function jalan($sql, $noDok, $tabel)
    {
        $baris = DB::connection('mysql_sb')->affectingStatement($sql, [$noDok]);
        if ($baris < 1 && self::adaNilai($noDok, $tabel)) {
            throw new \Exception(
                'Jurnal tidak terbentuk untuk ' . $noDok . ' padahal nilai dokumennya bukan nol.'
                . ' Biasanya kombinasi mattype / matclass / kategori item / kategori supplier'
                . ' dokumen ini belum ada di tabel ap_mapping_coa_jurnal.'
            );
        }
        return $baris;
    }

    /**
     * Dokumen berharga nol (FOC) memang tidak menghasilkan jurnal, itu normal.
     * Yang harus dianggap gagal adalah dokumen bernilai tapi jurnalnya kosong.
     */
    private static function adaNilai($noDok, $tabel)
    {
        // JOIN-nya harus SAMA dengan yang dipakai SQL jurnal di bawah. Dokumen
        // barang jadi (FG/OUT) item-nya tidak ada di masteritem, jadi join ini
        // menyaringnya habis dan nilainya jadi nol - memang begitu, dokumen itu
        // tidak pernah dijurnal. Kalau join ini dilepas, 6.500 dokumen FG/OUT
        // akan dianggap gagal dan tidak bisa dikonfirmasi.
        if ($tabel === 'bpb') {
            $sql = "select round(sum((b.qty - coalesce(b.qty_reject,0)) * b.price),4) n
                    from bpb b
                    inner join masteritem mi on b.id_item = mi.id_item
                    inner join mastersupplier ms on b.id_supplier = ms.id_supplier
                    where b.bpbno_int = ?";
        } else {
            $sql = "select round(sum(p.qty * p.price),4) n
                    from bppb p
                    inner join masteritem mi on p.id_item = mi.id_item
                    inner join mastersupplier ms on p.id_supplier = ms.id_supplier
                    where p.bppbno_int = ?";
        }
        $r = DB::connection('mysql_sb')->select($sql, [$noDok]);
        return $r && abs((float) $r[0]->n) > 0.00005;
    }

    private static function sqlPenerimaan()
    {
        return <<<'SQL'
insert INTO tbl_list_journal (id, no_journal, tgl_journal, type_journal, no_coa, nama_coa, no_costcenter, nama_costcenter, reff_doc, reff_date, buyer, no_ws, curr, rate, debit, credit, debit_idr, credit_idr, status, keterangan, create_by, create_date, approve_by, approve_date, cancel_by, cancel_date, created_at, updated_at, profit_center)
WITH
-- Nilai IDR untuk leg bernilai total TIDAK dihitung dari total, tapi dari
-- ROUND(dpp*kurs,2) + ROUND(ppn*kurs,2). Kolom debit_idr/credit_idr cuma 2
-- desimal sedangkan debit/credit 4, jadi membulatkan total sendiri bisa
-- beda 1 sen dari jumlah dua leg penyusunnya dan jurnalnya selisih di IDR.
rate as (select curr, tanggal, rate from ap_masterrate where v_codecurr = 'PAJAK' GROUP BY curr, tanggal),

bpb_grup as (select *, CASE 
    WHEN mattype <> 'N' THEN
        CASE 
            WHEN matclass = 'FABRIC' THEN 'PEMBELIAN KAIN'
            WHEN matclass = 'ACCESORIES' THEN 'PEMBELIAN AKSESORIS'
            WHEN matclass = 'CMT' THEN 'BIAYA MAKLOON PAKAIAN JADI'
            WHEN matclass = 'PRINTING' THEN 'BIAYA MAKLOON PRINTING'
            WHEN matclass = 'EMBRODEIRY' THEN 'BIAYA MAKLOON EMBRODEIRY'
            WHEN matclass = 'WASHING' THEN 'BIAYA MAKLOON WASHING'
            WHEN matclass = 'PAINTING' THEN 'BIAYA MAKLOON PAINTING'
            WHEN matclass = 'HEATSEAL' THEN 'BIAYA MAKLOON HEATSEAL'
            ELSE 'BIAYA MAKLOON LAINNYA'
        END
    ELSE
        CASE 
            WHEN n_code_category = '1' THEN 'PEMBELIAN PERSEDIAAN ATK'
            WHEN n_code_category = '2' THEN 'PEMBELIAN PERSEDIAAN UMUM'
            WHEN n_code_category = '3' THEN 'BIAYA PERSEDIAAN SPAREPARTS'
            WHEN n_code_category = '4' THEN 'BIAYA MESIN'
            ELSE ''
        END
END AS kata1
 from (select phd.tipe_com, bpbno_int, bpb.bpbdate, ms.supplier, mi.mattype, IFNULL(mi.n_code_category,'-') n_code_category,  CASE WHEN mi.mattype = 'C' AND mi.matclass IN ('CMT','PRINTING','EMBRODEIRY','WASHING','PAINTING','HEATSEAL') THEN mi.matclass WHEN mi.mattype = 'C' THEN 'OTHER' ELSE if(mi.matclass like '%ACCESORIES%','ACCESORIES',mi.matclass) END AS matclass, IFNULL(mps.supplier_ctg,'Third') ctg_supp, bpb.curr,bpb.username, bpb.dateinput, bpb.confirm_by, bpb.confirm_date, round(SUM(((qty - COALESCE(qty_reject,0)) * price)),4) + round(SUM((((qty - COALESCE(qty_reject,0)) * price) * (COALESCE(ph.tax,0) /100))),4) as total,round(SUM(((qty - COALESCE(qty_reject,0)) * price)),4) as dpp,round(SUM((((qty - COALESCE(qty_reject,0)) * price) * (COALESCE(ph.tax,0) /100))),4) as ppn, IF(SUBSTR(bpbno_int,1,3) = 'GEN',bpb.profit_center,'NAG') profit_center, MAX(bpb.jenis_trans) jenis_trans
                        from bpb
                        inner join masteritem mi on bpb.id_item = mi.id_item
                        inner join mastersupplier ms on bpb.id_supplier = ms.id_supplier
                        left join ap_mapping_supplier mps on mps.id_supplier = ms.id_supplier
                        left join po_header ph on bpb.pono = ph.pono
                        left join po_header_draft phd on phd.id = ph.id_draft
                        where bpbno_int IN (?) group by bpbno,mi.mattype, mi.n_code_category order by bpbno_int) a),
                        
bpb_credit as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB' type_journal, c.no_coa, c.nama_coa, '-' no_costcenter, '-' nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, 0 debit, a.total credit, 0 debit_idr, (ROUND(a.dpp * IFNULL(rate,1),2) + ROUND(a.ppn * IFNULL(rate,1),2)) credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_credit' ),
                        
bpb_debit as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB' type_journal, c.no_coa, c.nama_coa, IF(SUBSTR(bpbno_int,1,3) = 'WIP','DEP04SUB004','-') no_costcenter, IF(SUBSTR(bpbno_int,1,3) = 'WIP','DISTRIBUTION CENTER','-') nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, a.dpp debit, 0 credit, ROUND(a.dpp * IFNULL(rate,1),2) debit_idr, 0 credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_debit'),
                        
ppn as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB' type_journal, '1.52.07' no_coa, 'PAJAK DIBAYAR DIMUKA PPN MASUKAN (UNBILLED)' nama_coa, '-' no_costcenter, '-' nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, a.ppn debit, 0 credit, ROUND(a.ppn * IFNULL(rate,1),2) debit_idr, 0 credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_debit'),

bpb_debit_buyer as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB' type_journal, IF(UPPER(TRIM(a.jenis_trans)) = 'PENGEMBALIAN DARI SUBKONTRAKTOR JASA', '1.34.71', '1.34.05') no_coa, IF(UPPER(TRIM(a.jenis_trans)) = 'PENGEMBALIAN DARI SUBKONTRAKTOR JASA', 'PIUTANG LAIN-LAIN PIHAK KETIGA - JASA', 'PIUTANG LAIN-LAIN PIHAK KETIGA - BAHAN BAKU / BAHAN PEMBANTU') nama_coa, '-' no_costcenter, '-' nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, a.total debit, 0 credit, (ROUND(a.dpp * IFNULL(rate,1),2) + ROUND(a.ppn * IFNULL(rate,1),2)) debit_idr, 0 credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_debit' and a.tipe_com = 'BUYER'),

bpb_credit_buyer as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB' type_journal, c.no_coa, c.nama_coa, IF(SUBSTR(bpbno_int,1,3) = 'WIP','DEP04SUB004','-') no_costcenter, IF(SUBSTR(bpbno_int,1,3) = 'WIP','DISTRIBUTION CENTER','-') nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, 0 debit, a.dpp credit, 0 debit_idr, ROUND(a.dpp * IFNULL(rate,1),2) credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_debit' and a.tipe_com = 'BUYER'),

ppn_buyer as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB' type_journal, '8.07.01' no_coa, 'PENDAPATAN LAIN-LAIN' nama_coa, '-' no_costcenter, '-' nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, 0 debit, a.ppn credit, 0 debit_idr, ROUND(a.ppn * IFNULL(rate,1),2) credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_debit' and a.tipe_com = 'BUYER'),
                        
jurnal as (select * from (select * from bpb_credit where (debit-credit) != 0
UNION ALL
select * from bpb_debit where (debit-credit) != 0
UNION ALL
select * from ppn where (debit-credit) != 0) a order by no_journal, no_coa asc),

jurnal_buyer as (select * from (select * from bpb_credit_buyer where (debit-credit) != 0
UNION ALL
select * from bpb_debit_buyer where (debit-credit) != 0
UNION ALL
select * from ppn_buyer where (debit-credit) != 0) a order by no_journal, no_coa asc)
                        
select * from jurnal
UNION ALL
-- Dulu di sini ada WHERE EXISTS (select 1 from bpb where tipe_com = 'BUYER').
-- EXISTS itu tidak terikat ke barisnya: kalau SATU dokumen saja di daftar
-- bertipe BUYER, SEMUA dokumen kebagian leg buyer. Penyaringnya sekarang
-- ada di dalam tiap CTE *_buyer: and a.tipe_com = 'BUYER'.
select * from jurnal_buyer
SQL;
    }

    private static function sqlPengeluaran()
    {
        return <<<'SQL'
insert into tbl_list_journal (id, no_journal, tgl_journal, type_journal, no_coa, nama_coa, no_costcenter, nama_costcenter, reff_doc, reff_date, buyer, no_ws, curr, rate, debit, credit, debit_idr, credit_idr, status, keterangan, create_by, create_date, approve_by, approve_date, cancel_by, cancel_date, created_at, updated_at, profit_center)
WITH
-- Nilai IDR untuk leg bernilai total TIDAK dihitung dari total, tapi dari
-- ROUND(dpp*kurs,2) + ROUND(ppn*kurs,2). Kolom debit_idr/credit_idr cuma 2
-- desimal sedangkan debit/credit 4, jadi membulatkan total sendiri bisa
-- beda 1 sen dari jumlah dua leg penyusunnya dan jurnalnya selisih di IDR.
rate as (select curr, tanggal, rate from ap_masterrate where v_codecurr = 'PAJAK' GROUP BY curr, tanggal),

bpb_grup as (select *, CASE 
    WHEN mattype <> 'N' THEN
        CASE 
            WHEN matclass = 'FABRIC' THEN 'RETURN PEMBELIAN KAIN'
            WHEN matclass = 'ACCESORIES' THEN 'RETURN PEMBELIAN AKSESORIS'
            WHEN matclass = 'CMT' THEN 'RETURN BIAYA MAKLOON PAKAIAN JADI'
            WHEN matclass = 'PRINTING' THEN 'RETURN BIAYA MAKLOON PRINTING'
            WHEN matclass = 'EMBRODEIRY' THEN 'RETURN BIAYA MAKLOON EMBRODEIRY'
            WHEN matclass = 'WASHING' THEN 'RETURN BIAYA MAKLOON WASHING'
            WHEN matclass = 'PAINTING' THEN 'RETURN BIAYA MAKLOON PAINTING'
            WHEN matclass = 'HEATSEAL' THEN 'RETURN BIAYA MAKLOON HEATSEAL'
            ELSE 'RETURN BIAYA MAKLOON LAINNYA'
        END
    ELSE
        CASE 
            WHEN n_code_category = '1' THEN 'RETURN PEMBELIAN PERSEDIAAN ATK'
            WHEN n_code_category = '2' THEN 'RETURN PEMBELIAN PERSEDIAAN UMUM'
            WHEN n_code_category = '3' THEN 'RETURN BIAYA PERSEDIAAN SPAREPARTS'
            WHEN n_code_category = '4' THEN 'RETURN BIAYA MESIN'
            ELSE ''
        END
END AS kata1
 from (select tipe_com, bppbno_int bpbno_int, bppbdate bpbdate, supplier, mattype,n_code_category,matclass,ctg_supp, curr, username, dateinput, confirm_by, confirm_date,(dpp + round((dpp * (COALESCE(tax,0)/100)),4)) total,dpp,round((dpp * (COALESCE(tax,0)/100)),4) ppn, IF(SUBSTR(bppbno_int,1,3) = 'GEN',profit_center,'NAG') profit_center, b.jenis_trans from (select bppbno, bppbno_int, bppb.bppbdate, bppb.id_supplier, ms.supplier, mi.mattype, IFNULL(mi.n_code_category,'-') n_code_category,  CASE WHEN mi.mattype = 'C' AND mi.matclass IN ('CMT','PRINTING','EMBRODEIRY','WASHING','PAINTING','HEATSEAL') THEN mi.matclass WHEN mi.mattype = 'C' THEN 'OTHER' ELSE if(mi.matclass like '%ACCESORIES%','ACCESORIES',mi.matclass) END AS matclass, IFNULL(mps.supplier_ctg,'Third') ctg_supp, bppb.curr,bppb.username, bppb.dateinput, bppb.confirm_by, bppb.confirm_date, round(SUM(((qty) * price)),4) as dpp,bpbno_ro, bppb.profit_center
                        from bppb 
                        inner join masteritem mi on bppb.id_item = mi.id_item
                        inner join mastersupplier ms on bppb.id_supplier = ms.id_supplier
                        left join ap_mapping_supplier mps on mps.id_supplier = ms.id_supplier
                        where bppbno_int IN (?) group by bppbno) a left join
                        
                        (select bpbno,pono,MAX(jenis_trans) jenis_trans from bpb GROUP BY bpbno) b on b.bpbno = a.bpbno_ro
                        left JOIN
                        (select ph.pono,ph.tax, tipe_com from po_header ph left join po_header_draft phd on phd.id = ph.id_draft GROUP BY pono) c on c.pono = b.pono) a),
                        
bpb_credit as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB RETURN' type_journal, c.no_coa, c.nama_coa, IF(SUBSTR(bpbno_int,1,3) = 'WIP','DEP04SUB004','-') no_costcenter, IF(SUBSTR(bpbno_int,1,3) = 'WIP','DISTRIBUTION CENTER','-') nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, 0 debit, a.dpp credit, 0 debit_idr, ROUND(a.dpp * IFNULL(rate,1),2) credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_debit' ),
                        
bpb_debit as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB RETURN' type_journal, c.no_coa, c.nama_coa, '-' no_costcenter, '-' nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, a.total debit, 0 credit, (ROUND(a.dpp * IFNULL(rate,1),2) + ROUND(a.ppn * IFNULL(rate,1),2)) debit_idr, 0 credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_credit'),
                        
ppn as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB RETURN' type_journal, '1.52.07' no_coa, 'PAJAK DIBAYAR DIMUKA PPN MASUKAN (UNBILLED)' nama_coa, '-' no_costcenter, '-' nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, 0 debit, a.ppn credit, 0 debit_idr, ROUND(a.ppn * IFNULL(rate,1),2) credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_credit'),

bpb_debit_buyer as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB RETURN' type_journal, IF(UPPER(TRIM(a.jenis_trans)) = 'PENGEMBALIAN DARI SUBKONTRAKTOR JASA', '1.34.71', '1.34.05') no_coa, IF(UPPER(TRIM(a.jenis_trans)) = 'PENGEMBALIAN DARI SUBKONTRAKTOR JASA', 'PIUTANG LAIN-LAIN PIHAK KETIGA - JASA', 'PIUTANG LAIN-LAIN PIHAK KETIGA - BAHAN BAKU / BAHAN PEMBANTU') nama_coa, '-' no_costcenter, '-' nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, 0 debit, a.total credit, 0 debit_idr, (ROUND(a.dpp * IFNULL(rate,1),2) + ROUND(a.ppn * IFNULL(rate,1),2)) credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_credit' and a.tipe_com = 'BUYER'),

bpb_credit_buyer as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB RETURN' type_journal,c.no_coa, c.nama_coa, '-' no_costcenter, '-' nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, a.dpp debit, 0 credit, ROUND(a.dpp * IFNULL(rate,1),2) debit_idr, 0 credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_debit' and a.tipe_com = 'BUYER'),

ppn_buyer as (select '' id, bpbno_int no_journal, bpbdate tgl_journal, 'AP - BPB RETURN' type_journal, '8.07.01' no_coa, 'PENDAPATAN LAIN-LAIN' nama_coa,'-' no_costcenter, '-' nama_costcenter, '-' reff_doc, '' reff_date, '-' buyer, '-' no_ws, a.curr, IFNULL(rate,1) rate, a.ppn debit, 0 credit, ROUND(a.ppn * IFNULL(rate,1),2) debit_idr, 0 credit_idr, 'APPROVED' status, CONCAT(kata1,' ',bpbno_int,' DARI ', UPPER(supplier)) keterangan, username create_by, dateinput create_date, confirm_by approve_by, confirm_date approve_date, '-' cancel_by, '' cancel_date, CURRENT_TIMESTAMP() created_at, CURRENT_TIMESTAMP() updated_at, profit_center from bpb_grup a LEFT JOIN rate b on b.curr = a.curr and b.tanggal = a.bpbdate INNER JOIN ap_mapping_coa_jurnal c on c.mattype = a.mattype and c.ctg_supp = a.ctg_supp and c.matclass = a.matclass and c.n_code_ctg = a.n_code_category where c.type_mapping = 'bpb_credit' and a.tipe_com = 'BUYER'),
                        
jurnal as (select * from (select * from bpb_credit where (debit-credit) != 0
UNION ALL
select * from bpb_debit where (debit-credit) != 0
UNION ALL
select * from ppn where (debit-credit) != 0) a order by no_journal, no_coa asc),

jurnal_buyer as (select * from (select * from bpb_credit_buyer where (debit-credit) != 0
UNION ALL
select * from bpb_debit_buyer where (debit-credit) != 0
UNION ALL
select * from ppn_buyer where (debit-credit) != 0) a order by no_journal, no_coa asc)
                        
select * from jurnal
UNION ALL
-- Dulu di sini ada WHERE EXISTS (select 1 from bpb where tipe_com = 'BUYER').
-- EXISTS itu tidak terikat ke barisnya: kalau SATU dokumen saja di daftar
-- bertipe BUYER, SEMUA dokumen kebagian leg buyer. Penyaringnya sekarang
-- ada di dalam tiap CTE *_buyer: and a.tipe_com = 'BUYER'.
select * from jurnal_buyer
SQL;
    }
}
