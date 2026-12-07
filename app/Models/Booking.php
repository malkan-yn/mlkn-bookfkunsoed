<?php

namespace App\Models;

use App\Enums\BorrowerType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $hidden = [
        'lookup_token_hash',
    ];

    protected $casts = [
        'booking_date' => 'date:Y-m-d',
        'cancelled_at' => 'datetime',
        'participant_count' => 'integer',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'cancelled_by_admin_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BookingHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function startTimeShort(): string
    {
        return substr((string) $this->start_time, 0, 5);
    }

    public function endTimeShort(): string
    {
        return substr((string) $this->end_time, 0, 5);
    }

    public function borrowerTypeLabel(): string
    {
        return BorrowerType::tryFrom((string) $this->borrower_type)?->label() ?? (string) $this->borrower_type;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'confirmed' => 'Terkonfirmasi',
            'cancelled' => 'Dibatalkan',
            'completed' => 'Selesai',
            default => (string) $this->status,
        };
    }

    public function maskedPhone(): string
    {
        $phone = (string) $this->phone;
        $len = strlen($phone);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($phone, 0, 3).str_repeat('*', max(2, $len - 6)).substr($phone, -3);
    }

    public function maskedIdentity(): string
    {
        $id = (string) $this->identity_number;
        $len = strlen($id);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($id, 0, 2).str_repeat('*', max(2, $len - 4)).substr($id, -2);
    }
}
