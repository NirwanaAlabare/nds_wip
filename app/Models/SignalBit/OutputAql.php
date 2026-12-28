<?php

namespace App\Models\SignalBit;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OutputAql extends Model
{
    use HasFactory;

    protected $connection = 'mysql_sb';

    protected $table = 'output_aql';

    protected $guarded = [];

    public function line()
    {
        return $this->belongsTo(UserLine::class, 'line_id', 'line_id');
    }
}
