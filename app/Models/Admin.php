<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use Notifiable;

    protected $table = 'admins';

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    public function createdBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'created_by_admin_id');
    }

    public function bookingHistories(): HasMany
    {
        return $this->hasMany(BookingHistory::class);
    }

    public function roomBlocks(): HasMany
    {
        return $this->hasMany(RoomBlock::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
