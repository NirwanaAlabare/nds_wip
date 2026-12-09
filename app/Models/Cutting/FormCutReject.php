<?php

namespace App\Models\Cutting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class FormCutReject extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'form_cut_reject';

    protected $guarded = [];

    //only the `deleted` event will get logged automatically
    protected static $recordEvents = ['created', 'updated', 'deleted'];
    protected static $logAttributes = ['*'];
    protected static $logOnlyDirty = true;

    public function formCutRejectDetails()
    {
        return $this->hasMany(FormCutRejectDetail::class, 'form_id', 'id');
    }

    public function formCutRejectDetailsBarcode()
    {
        return $this->hasMany(FormCutRejectBarcode::class, 'form_id', 'id');
    }
}
