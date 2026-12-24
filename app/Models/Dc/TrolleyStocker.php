<?php

namespace App\Models\Dc;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Stocker\Stocker;
use Spatie\Activitylog\Traits\LogsActivity;

class TrolleyStocker extends Model
{
    use HasFactory, LogsActivity;

    protected static $recordEvents = ['created', 'updated', 'deleted'];

    protected static $logAttributes = ['*'];

    protected $table = 'trolley_stocker';

    protected $guarded = [];

    /**
     * Get the stocker that own the detail.
     */
    public function trolley()
    {
        return $this->belongsTo(Trolley::class, 'trolley_id', 'id');
    }

    public function stocker()
    {
        return $this->belongsTo(Stocker::class, 'stocker_id', 'id');
    }
}
