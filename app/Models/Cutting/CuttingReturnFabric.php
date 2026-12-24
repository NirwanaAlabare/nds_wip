<?php

namespace App\Models\Cutting;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Retur fabric dari Cutting ke Warehouse.
 * Tabel ada di database signalbit (koneksi mysql_sb) supaya bisa langsung dibaca Warehouse.
 */
class CuttingReturnFabric extends Model
{
    use HasFactory;

    protected $connection = 'mysql_sb';

    protected $table = 'retur_inmaterial_barcode_cutting';

    protected $guarded = [];

    // Supaya created_at dikirim ke JSON sebagai "2026-12-10 08:30:00" (jam lokal), bukan format UTC
    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
