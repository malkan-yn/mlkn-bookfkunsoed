<?php

namespace App\Services;

use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomBlock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoomBlockService
{
    public function __construct(private ActivityLogService $activityLogs) {}

    public function create(array $data, int $adminId): RoomBlock
    {
        return DB::transaction(function () use ($data, $adminId) {
            $room = Room::query()->whereKey($data['room_id'])->lockForUpdate()->firstOrFail();

            $startTime = AvailabilityService::normalizeTime($data['start_time']);
            $endTime = AvailabilityService::normalizeTime($data['end_time']);

            if ($endTime <= $startTime) {
                throw ValidationException::withMessages([
                    'end_time' => 'Jam selesai harus setelah jam mulai.',
                ]);
            }

            // FR-ADM-007: Blokir tidak boleh bertabrakan dengan booking aktif.
            $conflictingBookings = Booking::query()
                ->where('room_id', $room->id)
                ->whereDate('booking_date', $data['block_date'])
                ->where('status', 'confirmed')
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $startTime)
                ->get(['id', 'booking_code', 'start_time', 'end_time', 'activity_name']);

            if ($conflictingBookings->isNotEmpty()) {
                $codes = $conflictingBookings->pluck('booking_code')->implode(', ');
                throw new BookingConflictException(
                    "Blokir bertabrakan dengan peminjaman aktif ({$codes}). Selesaikan atau reschedule peminjaman terdampak terlebih dahulu.",
                    'BLOCK_BOOKING_CONFLICT',
                    $conflictingBookings->toArray()
                );
            }

            $block = RoomBlock::create([
                'room_id' => $room->id,
                'admin_id' => $adminId,
                'block_date' => $data['block_date'],
                'start_time' => $startTime,
                'end_time' => $endTime,
                'reason' => $data['reason'],
                'is_active' => true,
            ]);

            $this->activityLogs->log('room_block.created', $adminId, RoomBlock::class, $block->id, [
                'room_id' => $room->id,
                'room_code' => $room->room_code,
                'block_date' => $data['block_date'],
                'start_time' => substr($startTime, 0, 5),
                'end_time' => substr($endTime, 0, 5),
                'reason' => $data['reason'],
            ]);

            return $block->load(['room.building', 'admin']);
        }, 3);
    }

    public function deactivate(RoomBlock $block, int $adminId): RoomBlock
    {
        $block->forceFill(['is_active' => false])->save();

        $this->activityLogs->log('room_block.deactivated', $adminId, RoomBlock::class, $block->id, [
            'room_id' => $block->room_id,
            'block_date' => $block->block_date?->format('Y-m-d'),
        ]);

        return $block->fresh();
    }
}
