<?php

namespace App\Models\Cutting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Penanda roll non system pada form_cut_input_detail:
 * id_roll diisi manual (custom), tidak berasal dari scanned_item.
 */
class FormCutInputDetailNonSystem extends Model
{
    use HasFactory;

    protected $table = 'form_cut_input_detail_non_system';

    protected $guarded = [];

    // tabel hanya punya created_at
    const UPDATED_AT = null;

    public function formCutInputDetail()
    {
        return $this->belongsTo(FormCutInputDetail::class, 'form_cut_detail_id', 'id');
    }

    /**
     * Tandai / lepas tanda non system sebuah detail.
     */
    public static function syncDetail($formCutDetailId, $isNonSystem, $idRoll = null, $user = null)
    {
        if (!$formCutDetailId) {
            return;
        }

        if (!$isNonSystem) {
            static::where('form_cut_detail_id', $formCutDetailId)->delete();

            return;
        }

        $existing = static::where('form_cut_detail_id', $formCutDetailId)->first();
        if ($existing) {
            $existing->id_roll = $idRoll;
            $existing->save();

            return;
        }

        static::create([
            'form_cut_detail_id' => $formCutDetailId,
            'id_roll' => $idRoll,
            'created_by' => $user ? $user->id : null,
            'created_by_username' => $user ? $user->username : null,
        ]);
    }

    public static function isNonSystem($formCutDetailId)
    {
        return $formCutDetailId ? static::where('form_cut_detail_id', $formCutDetailId)->exists() : false;
    }
}
