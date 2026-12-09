<?php

namespace App\Models\Cutting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class FormCutRejectBarcode extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'form_cut_reject_barcode';

    protected $guarded = [];

    //only the `deleted` event will get logged automatically
    protected static $recordEvents = ['created', 'updated', 'deleted'];
    protected static $logAttributes = ['*'];
    protected static $logOnlyDirty = true;

    public function formCutReject()
    {
        return $this->belongsTo(FormCutReject::class, 'form_id', 'id');
    }
}
