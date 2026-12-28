<?php

namespace App\Models\SignalBit;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OutputAqlMaster extends Model
{
    use HasFactory;

    protected $connection = 'mysql_sb';

    protected $table = 'output_aql_master';

    protected $guarded = [];

    public function details()
    {
        return $this->hasMany(OutputAqlMasterDetail::class, 'aql_master_id', 'id')->orderBy('rate_to', 'asc');
    }

    // is_active kosong dianggap aktif
    public function isActive()
    {
        return (int) ($this->is_active ?? 1) === 1;
    }

    public function isActiveAt($tanggal)
    {
        return $this->isActive() && $this->tanggal_awal <= $tanggal && (!$this->tanggal_akhir || $this->tanggal_akhir >= $tanggal);
    }

    /**
     * Tarif untuk % defect. Batas atas tidak ikut tingkatnya (kurang dari), kecuali batas tingkat terakhir.
     */
    public function tierFor($defectRate)
    {
        $last = $this->details->last();

        return $this->details->first(fn ($detail) => $defectRate < $detail->rate_to)
            ?? ($last && $defectRate == $last->rate_to ? $last : null);
    }
}
