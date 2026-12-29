<?php

namespace App\Models\SignalBit;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OutputAqlMasterDetail extends Model
{
    use HasFactory;

    protected $connection = 'mysql_sb';

    protected $table = 'output_aql_master_details';

    protected $guarded = [];

    public function master()
    {
        return $this->belongsTo(OutputAqlMaster::class, 'aql_master_id', 'id');
    }
}
