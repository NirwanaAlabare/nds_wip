<?php

namespace App\Models\Stocker;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Log print stocker yang bypass stock part complement
class BypassStockerLog extends Model
{
    use HasFactory;

    protected $table = 'stocker_input_bypass_log';

    protected $guarded = [];
}
