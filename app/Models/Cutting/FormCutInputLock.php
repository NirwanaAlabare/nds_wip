<?php

namespace App\Models\Cutting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormCutInputLock extends Model
{
    use HasFactory;

    protected $table = 'form_cut_input_lock';

    protected $guarded = [];

    /**
     * Get the form cut data.
     */
    public function formCutInput()
    {
        return $this->hasOne(FormCutInput::class, 'id', 'form_cut_id');
    }
}
