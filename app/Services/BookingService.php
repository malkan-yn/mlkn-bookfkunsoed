<?php

namespace App\Services;

use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private AvailabilityService $availability,
        private NotificationService $notifications,
        private ActivityLogService $activityLogs
    ) {}

    /**
     * Membuat booking baru (publik atau admin).
     * Mengunci baris rooms dalam transaksi untuk mencegah double booking (BR-005, NFR-003).
     */
    public function create(array $data, ?int $adminId = null, bool $overrideCapacity = false): array
    {
        $result = DB::transaction(function () use ($data, $adminId, $overrideCapacity) {
            $room = Room::query()->whereKey($data['room_id'])->lockForUpdate()->firstOrFail();

            $startTime = AvailabilityService::normalizeTime($data['start_time']);
            $endTime = AvailabilityService::normalizeTime($data['end_time']);

            $check = $this->availability->checkRoom(
                $room,
                $data['booking_date'],
                $startTime,
                $endTime,
                null,
                (int) $data['participant_count'],
                $adminId !== null && $overrideCapacity,
                $adminId === null, // admin dapat membuat booking mendesak tanpa lead time
                true
            );

            if (! $check['available']) {
                if ($check['http_status'] === 409) {
                    throw new BookingConflictException($check['reason'], $check['code'] ?? 'ROOM_TIME_CONFLICT');
                }

                throw ValidationException::withMessages([
                    $check['field'] ?? 'room_id' => $check['reason'],
                ]);
            }

            $plainToken = Str::random(48);
            $bookingCode = $this->generateBookingCode();

            $booking = Booking::create([
                'public_id' => (string) Str::uuid(),
                'booking_code' => $bookingCode,
                'lookup_token_hash' => hash('sha256', $plainToken),
                'room_id' => $room->id,
                'created_by_admin_id' => $adminId,
                'borrower_name' => $data['borrower_name'],
                'borrower_type' => $data['borrower_type'],
                'identity_number' => $data['identity_number'],
                'unit_name' => $data['unit_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'activity_name' => $data['activity_name'],
                'activity_description' => $data['activity_description'] ?? null,
                'participant_count' => (int) $data['participant_count'],
                'responsible_person' => $data['responsible_person'],
                'booking_date' => $data['booking_date'],
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => 'confirmed',
                'source' => $adminId ? 'admin' : 'public',
                'admin_notes' => $adminId ? ($data['admin_notes'] ?? null) : null,
            ]);

            $booking->histories()->create([
                'admin_id' => $adminId,
                'action' => 'created',
                'new_values' => [
                    'room_id' => $booking->room_id,
                    'booking_date' => $booking->booking_date->format('Y-m-d'),
                    'start_time' => $booking->startTimeShort(),
                    'end_time' => $booking->endTimeShort(),
                    'status' => $booking->status,
                ],
                'reason' => $adminId ? 'Peminjaman dibuat oleh administrator' : 'Peminjaman mandiri publik',
                'created_at' => now(),
            ]);

            if ($adminId) {
                $this->activityLogs->log('booking.created', $adminId, Booking::class, $booking->id, [
                    'booking_code' => $booking->booking_code,
                    'room_id' => $booking->room_id,
                    'booking_date' => $booking->booking_date->format('Y-m-d'),
                ]);
            }

            DB::afterCommit(function () use ($booking) {
                $this->notifications->notifyEvent($booking->fresh(['room.building']), 'booking_created');
            });

            return [
                'booking' => $booking->load('room.building', 'room.category'),
                'verification_token' => $plainToken,
            ];
        }, 3);

        return $result;
    }

    public function cancel(Booking $booking, string $reason, int $adminId): Booking
    {
        return DB::transaction(function () use ($booking, $reason, $adminId) {
            Room::query()->whereKey($booking->room_id)->lockForUpdate()->first();
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'booking' => 'Hanya booking berstatus terkonfirmasi yang dapat dibatalkan.',
                ]);
            }

            $old = [
                'status' => $locked->status,
            ];

            $locked->forceFill([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
                'cancelled_by_admin_id' => $adminId,
            ])->save();

            $locked->histories()->create([
                'admin_id' => $adminId,
                'action' => 'cancelled',
                'old_values' => $old,
                'new_values' => [
                    'status' => 'cancelled',
                ],
                'reason' => $reason,
                'created_at' => now(),
            ]);

            $this->activityLogs->log('booking.cancelled', $adminId, Booking::class, $locked->id, [
                'booking_code' => $locked->booking_code,
                'reason' => $reason,
            ]);

            DB::afterCommit(function () use ($locked, $reason) {
                $this->notifications->notifyEvent($locked->fresh(['room.building']), 'booking_cancelled', $reason);
            });

            return $locked->fresh(['room.building', 'room.category', 'histories.admin']);
        }, 3);
    }

    public function verifyLookup(string $bookingCode, string $verificationToken): ?Booking
    {
        $code = strtoupper(trim($bookingCode));
        $token = trim($verificationToken);

        if ($code === '' || $token === '') {
            return null;
        }

        $booking = Booking::query()
            ->with(['room.building', 'room.category', 'histories'])
            ->where('booking_code', $code)
            ->first();

        if (! $booking) {
            return null;
        }

        $tokenHash = hash('sha256', $token);
        if (! hash_equals((string) $booking->lookup_token_hash, $tokenHash)) {
            return null;
        }

        return $booking;
    }

    public function verifyByCodeAndIdentity(string $bookingCode, string $identityNumber): ?Booking
    {
        $code = strtoupper(trim($bookingCode));
        $identity = trim($identityNumber);

        if ($code === '' || $identity === '') {
            return null;
        }

        $booking = Booking::query()
            ->with(['room.building', 'room.category', 'histories'])
            ->where('booking_code', $code)
            ->first();

        if (! $booking || strcasecmp((string) $booking->identity_number, $identity) !== 0) {
            return null;
        }

        return $booking;
    }

    public function cancelByBorrower(Booking $booking, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $reason) {
            Room::query()->whereKey($booking->room_id)->lockForUpdate()->first();
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'booking' => 'Hanya peminjaman berstatus terkonfirmasi yang dapat dibatalkan.',
                ]);
            }

            $old = ['status' => $locked->status];

            $locked->forceFill([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();

            $locked->histories()->create([
                'admin_id' => null,
                'action' => 'cancelled',
                'old_values' => $old,
                'new_values' => ['status' => 'cancelled', 'cancellation_reason' => $reason],
                'reason' => 'Dibatalkan mandiri oleh peminjam: '.$reason,
                'created_at' => now(),
            ]);

            DB::afterCommit(function () use ($locked, $reason) {
                $this->notifications->notifyEvent($locked->fresh(['room.building']), 'booking_cancelled', $reason);
            });

            return $locked->fresh(['room.building', 'room.category', 'histories']);
        }, 3);
    }

    public function verifyByPublicIdAndToken(string $publicId, string $verificationToken): ?Booking
    {
        $token = trim($verificationToken);
        if ($publicId === '' || $token === '') {
            return null;
        }

        $booking = Booking::query()
            ->with(['room.building', 'room.category', 'histories'])
            ->where('public_id', $publicId)
            ->first();

        if (! $booking) {
            return null;
        }

        if (! hash_equals((string) $booking->lookup_token_hash, hash('sha256', $token))) {
            return null;
        }

        return $booking;
    }

    /**
     * Format kode booking unik dengan minimal 12 karakter acak setelah prefix (FR-PUB-006).
     */
    private function generateBookingCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $prefix = 'FKU-'.now('Asia/Jakarta')->format('y').'-';

        do {
            $random = '';
            for ($i = 0; $i < 12; $i++) {
                $random .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = $prefix.$random;
        } while (Booking::withTrashed()->where('booking_code', $code)->exists());

        return $code;
    }
}
