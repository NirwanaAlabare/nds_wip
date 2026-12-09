<?php

namespace App\Models\Cutting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\SignalBit\SoDet;
use Spatie\Activitylog\Traits\LogsActivity;

class FormCutRejectDetail extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'form_cut_reject_detail';

    protected $guarded = [];

    //only the `deleted` event will get logged automatically
    protected static $recordEvents = ['created', 'updated', 'deleted'];
    protected static $logAttributes = ['*'];
    protected static $logOnlyDirty = true;

    public function formCutReject()
    {
        return $this->belongsTo(FormCutReject::class, 'form_id', 'id');
    }

    public function soDet()
    {
        return $this->belongsTo(SoDet::class, 'so_det_id', 'id');
    }
}
