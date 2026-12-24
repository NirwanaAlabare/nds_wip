<?php

namespace App\Models\Cutting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Auth\User;
use App\Models\Marker\MarkerDetail;
use App\Models\Cutting\FormCutInput;
use Spatie\Activitylog\Traits\LogsActivity;
use DB;

class FormCutInputDetailOutput extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'form_cut_input_detail_output';

    protected $guarded = [];

    //only the `deleted` event will get logged automatically
    protected static $recordEvents = ['created', 'updated', 'deleted'];
    protected static $logAttributes = ['*'];
    protected static $logOnlyDirty = true;

    protected static function boot()
    {
        parent::boot();
    }

    public static function generateFormCutOutput($id)
    {
        return DB::select('call generate_form_cut_output(?)', [$id]);
    }

    public function markerDetail()
    {
        return $this->belongsTo(MarkerDetail::class, 'marker_input_detail_id', 'id');
    }

    public function formCutInput()
    {
        return $this->belongsTo(FormCutInput::class, 'form_cut_input_id', 'id');
    }

    public function partDetail()
    {
        return $this->belongsTo(\App\Models\Part\PartDetail::class, 'part_detail_id', 'id');
    }
}
