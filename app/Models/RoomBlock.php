<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomBlock extends Model
{
    protected $guarded = [];

    protected $casts = [
        'block_date' => 'date:Y-m-d',
        'is_active' => 'boolean',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function startTimeShort(): string
    {
        return substr((string) $this->start_time, 0, 5);
    }

    public function endTimeShort(): string
    {
        return substr((string) $this->end_time, 0, 5);
    }
}
