<?php

namespace App\Models\SignalBit;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeLine extends Model
{
    use HasFactory;

    protected $connection = 'mysql_sb';

    protected $table = 'output_employee_line';

    protected $guarded = [];

    public $timestamps = true;

    public function line()
    {
        return $this->belongsTo(UserLine::class, 'line_id', 'line_id');
    }

    /**
     * Seragamkan nama karyawan yang tidak terdaftar (huruf besar, spasi dirapikan).
     */
    public static function normalizeEmployeeName($name)
    {
        $name = mb_strtoupper(trim(preg_replace('/\s+/u', ' ', str_replace(['"', '<', '>', '\\'], '', (string) $name))));

        return $name !== '' && $name !== 'NULL' ? $name : null;
    }
}
