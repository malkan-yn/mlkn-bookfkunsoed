<?php

namespace App\Services;

use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RescheduleService
{
    public function __construct(
        private AvailabilityService $availability,
        private NotificationService $notifications,
        private ActivityLogService $activityLogs
    ) {}

    public function reschedule(Booking $booking, array $data, int $adminId): Booking
    {
        return DB::transaction(function () use ($booking, $data, $adminId) {
            $targetRoomId = (int) $data['room_id'];
            $roomIds = collect([$booking->room_id, $targetRoomId])
                ->unique()
                ->sort()
                ->values();

            // Kunci baris room dengan urutan ID menaik untuk mencegah deadlock (ARCHITECTURE 3).
            $rooms = Room::query()
                ->whereIn('id', $roomIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedBooking->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'booking' => 'Hanya booking aktif yang dapat di-reschedule.',
                ]);
            }

            $newRoom = $rooms->get($targetRoomId);
            if (! $newRoom) {
                throw ValidationException::withMessages([
                    'room_id' => 'Ruangan tidak ditemukan.',
                ]);
            }

            $startTime = AvailabilityService::normalizeTime($data['start_time']);
            $endTime = AvailabilityService::normalizeTime($data['end_time']);

            $check = $this->availability->checkRoom(
                $newRoom,
                $data['booking_date'],
                $startTime,
                $endTime,
                $lockedBooking->id,
                (int) $lockedBooking->participant_count,
                false,
                false, // admin reschedule diizinkan meski mendekati waktu pelaksanaan
                true
            );

            if (! $check['available']) {
                if ($check['http_status'] === 409) {
                    throw new BookingConflictException(
                        'Jadwal baru berbenturan dengan penggunaan atau blokir lain.',
                        'RESCHEDULE_CONFLICT'
                    );
                }

                throw ValidationException::withMessages([
                    $check['field'] ?? 'room_id' => $check['reason'],
                ]);
            }

            $old = [
                'room_id' => $lockedBooking->room_id,
                'room_name' => $rooms->get($lockedBooking->room_id)?->room_name,
                'booking_date' => $lockedBooking->booking_date->format('Y-m-d'),
                'start_time' => $lockedBooking->startTimeShort(),
                'end_time' => $lockedBooking->endTimeShort(),
            ];

            $lockedBooking->fill([
                'room_id' => $newRoom->id,
                'booking_date' => $data['booking_date'],
                'start_time' => $startTime,
                'end_time' => $endTime,
            ])->save();

            $newSnapshot = [
                'room_id' => $newRoom->id,
                'room_name' => $newRoom->room_name,
                'booking_date' => $data['booking_date'],
                'start_time' => substr($startTime, 0, 5),
                'end_time' => substr($endTime, 0, 5),
            ];

            $lockedBooking->histories()->create([
                'admin_id' => $adminId,
                'action' => 'rescheduled',
                'old_values' => $old,
                'new_values' => $newSnapshot,
                'reason' => $data['reason'],
                'created_at' => now(),
            ]);

            $this->activityLogs->log('booking.rescheduled', $adminId, Booking::class, $lockedBooking->id, [
                'booking_code' => $lockedBooking->booking_code,
                'old' => $old,
                'new' => $newSnapshot,
                'reason' => $data['reason'],
            ]);

            DB::afterCommit(function () use ($lockedBooking, $data) {
                $this->notifications->notifyEvent(
                    $lockedBooking->fresh(['room.building']),
                    'booking_rescheduled',
                    $data['reason']
                );
            });

            return $lockedBooking->fresh(['room.building', 'room.category', 'histories.admin']);
        }, 3);
    }
}
