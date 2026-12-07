<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Holiday;
use App\Models\Room;
use App\Models\RoomBlock;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function __construct(private SettingsService $settings) {}

    public static function normalizeTime(string $time): string
    {
        $trimmed = trim($time);
        if (preg_match('/^\d{2}:\d{2}$/', $trimmed)) {
            return $trimmed.':00';
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $trimmed)) {
            return $trimmed;
        }

        return Carbon::parse($trimmed)->format('H:i:s');
    }

    /**
     * Memeriksa apakah ruangan dapat digunakan pada tanggal & jam tertentu.
     */
    public function checkRoom(
        Room $room,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreBookingId = null,
        ?int $participantCount = null,
        bool $overrideCapacity = false,
        bool $enforceLeadTime = true,
        bool $enforceDuration = true
    ): array {
        if ($room->status !== 'active') {
            return $this->fail('ROOM_INACTIVE', 'Ruangan tidak tersedia untuk peminjaman.', 422, 'room_id');
        }

        $start = self::normalizeTime($startTime);
        $end = self::normalizeTime($endTime);

        if ($end <= $start) {
            return $this->fail('INVALID_TIME_RANGE', 'Jam selesai harus setelah jam mulai.', 422, 'end_time');
        }

        $today = now('Asia/Jakarta')->format('Y-m-d');
        if ($date < $today) {
            return $this->fail('PAST_DATE', 'Tanggal peminjaman tidak boleh di masa lalu.', 422, 'booking_date');
        }

        $startAt = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} {$start}", 'Asia/Jakarta');
        $endAt = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} {$end}", 'Asia/Jakarta');

        if ($enforceLeadTime) {
            $leadMinutes = (int) $this->settings->get('minimum_lead_minutes', 0);
            $earliestAllowed = now('Asia/Jakarta')->addMinutes($leadMinutes);
            if ($startAt->lt($earliestAllowed)) {
                $msg = $leadMinutes > 0
                    ? "Peminjaman minimal dilakukan {$leadMinutes} menit sebelum waktu mulai."
                    : 'Waktu mulai peminjaman tidak boleh di masa lalu.';

                return $this->fail('LEAD_TIME_VIOLATION', $msg, 422, 'start_time');
            }
        }

        if ($enforceDuration) {
            $durationMinutes = (int) $startAt->diffInMinutes($endAt);
            $minMinutes = (int) $this->settings->get('minimum_booking_minutes', 30);
            $maxMinutes = (int) $this->settings->get('maximum_booking_minutes', 480);

            if ($minMinutes > 0 && $durationMinutes < $minMinutes) {
                return $this->fail(
                    'DURATION_TOO_SHORT',
                    "Durasi peminjaman minimal {$minMinutes} menit.",
                    422,
                    'end_time'
                );
            }

            if ($maxMinutes > 0 && $durationMinutes > $maxMinutes) {
                return $this->fail(
                    'DURATION_TOO_LONG',
                    "Durasi peminjaman maksimal {$maxMinutes} menit.",
                    422,
                    'end_time'
                );
            }
        }

        $opStart = self::normalizeTime((string) $room->operational_start);
        $opEnd = self::normalizeTime((string) $room->operational_end);

        if ($start < $opStart || $end > $opEnd) {
            return $this->fail(
                'OUTSIDE_OPERATIONAL_HOURS',
                'Waktu peminjaman berada di luar jam operasional ruangan ('.substr($opStart, 0, 5).'–'.substr($opEnd, 0, 5).').',
                422,
                'start_time'
            );
        }

        if (! $overrideCapacity && $participantCount !== null && $participantCount > (int) $room->capacity) {
            return $this->fail(
                'CAPACITY_EXCEEDED',
                'Jumlah peserta melebihi kapasitas ruangan (maksimal '.$room->capacity.' orang).',
                422,
                'participant_count'
            );
        }

        $holiday = Holiday::query()
            ->whereDate('holiday_date', $date)
            ->where('closes_all_rooms', true)
            ->first();

        if ($holiday) {
            return $this->fail(
                'HOLIDAY_CLOSED',
                "Ruangan ditutup pada tanggal tersebut ({$holiday->name}).",
                422,
                'booking_date'
            );
        }

        if ($this->hasTimeConflict($room, $date, $start, $end, $ignoreBookingId)) {
            return $this->fail(
                'ROOM_TIME_CONFLICT',
                'Ruangan sudah digunakan pada waktu tersebut. Silakan pilih waktu/ruangan lain.',
                409,
                'start_time'
            );
        }

        return [
            'available' => true,
            'code' => null,
            'reason' => null,
            'http_status' => 200,
            'field' => null,
        ];
    }

    /**
     * Formula irisan interval [mulai, selesai) dengan memperhitungkan buffer ruangan.
     * Existing [existing_start - buffer_before, existing_end + buffer_after) beririsan dengan [start, end)
     * jika dan hanya jika existing_start < end + buffer_before AND existing_end > start - buffer_after.
     */
    public function hasTimeConflict(
        Room $room,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreBookingId = null
    ): bool {
        $start = self::normalizeTime($startTime);
        $end = self::normalizeTime($endTime);

        $dayStart = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} 00:00:00", 'Asia/Jakarta');
        $dayEnd = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} 23:59:59", 'Asia/Jakarta');

        $startCarbon = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} {$start}", 'Asia/Jakarta')
            ->subMinutes((int) $room->buffer_after_minutes);
        if ($startCarbon->lt($dayStart)) {
            $startCarbon = $dayStart;
        }

        $endCarbon = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} {$end}", 'Asia/Jakarta')
            ->addMinutes((int) $room->buffer_before_minutes);
        if ($endCarbon->gt($dayEnd)) {
            $endCarbon = $dayEnd;
        }

        $effectiveStart = $startCarbon->format('H:i:s');
        $effectiveEnd = $endCarbon->format('H:i:s');

        $bookingQuery = Booking::query()
            ->where('room_id', $room->id)
            ->whereDate('booking_date', $date)
            ->where('status', 'confirmed')
            ->where('start_time', '<', $effectiveEnd)
            ->where('end_time', '>', $effectiveStart);

        if ($ignoreBookingId) {
            $bookingQuery->whereKeyNot($ignoreBookingId);
        }

        if ($bookingQuery->exists()) {
            return true;
        }

        $blockConflict = RoomBlock::query()
            ->where('room_id', $room->id)
            ->whereDate('block_date', $date)
            ->where('is_active', true)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();

        return $blockConflict;
    }

    public function searchRooms(array $filters): array
    {
        $query = Room::query()
            ->with(['category', 'building', 'facilities'])
            ->active()
            ->whereHas('building', fn ($q) => $q->where('is_active', true))
            ->whereHas('category', fn ($q) => $q->where('is_active', true));

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }
        if (! empty($filters['building_id'])) {
            $query->where('building_id', (int) $filters['building_id']);
        }
        if (! empty($filters['capacity_min'])) {
            $query->where('capacity', '>=', (int) $filters['capacity_min']);
        }

        $rooms = $query->orderBy('category_id')->orderBy('room_name')->get();

        $hasWindow = ! empty($filters['date']) && ! empty($filters['start_time']) && ! empty($filters['end_time']);
        $availableOnly = filter_var($filters['available_only'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $results = $rooms->map(function (Room $room) use ($filters, $hasWindow) {
            $availability = null;
            if ($hasWindow) {
                $availability = $this->checkRoom(
                    $room,
                    $filters['date'],
                    $filters['start_time'],
                    $filters['end_time'],
                    null,
                    ! empty($filters['capacity_min']) ? (int) $filters['capacity_min'] : null,
                    false,
                    false,
                    false
                );
            }

            return [
                'room' => $room,
                'available' => $availability ? $availability['available'] : true,
                'unavailable_reason' => $availability ? $availability['reason'] : null,
            ];
        });

        if ($hasWindow && $availableOnly) {
            $results = $results->filter(fn ($item) => $item['available'])->values();
        }

        $alternatives = [];
        if ($hasWindow && $results->where('available', true)->isEmpty()) {
            $alternatives = $this->suggestAlternatives($rooms, $filters['date'], $filters['start_time'], $filters['end_time']);
        }

        return [
            'items' => $results->values(),
            'alternatives' => $alternatives,
        ];
    }

    private function suggestAlternatives(Collection $rooms, string $date, string $startTime, string $endTime): array
    {
        $suggestions = [];
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $date.' '.self::normalizeTime($startTime), 'Asia/Jakarta');
        $end = Carbon::createFromFormat('Y-m-d H:i:s', $date.' '.self::normalizeTime($endTime), 'Asia/Jakarta');
        $duration = max(30, $start->diffInMinutes($end));

        foreach ([60, 120, -60] as $offsetMinutes) {
            $candStart = $start->copy()->addMinutes($offsetMinutes);
            $candEnd = $candStart->copy()->addMinutes($duration);
            if ($candStart->format('Y-m-d') !== $date || $candEnd->format('Y-m-d') !== $date) {
                continue;
            }
            foreach ($rooms->take(5) as $room) {
                $check = $this->checkRoom(
                    $room,
                    $date,
                    $candStart->format('H:i'),
                    $candEnd->format('H:i'),
                    null,
                    null,
                    false,
                    false,
                    false
                );
                if ($check['available']) {
                    $suggestions[] = [
                        'room_id' => $room->id,
                        'room_name' => $room->room_name,
                        'date' => $date,
                        'start_time' => $candStart->format('H:i'),
                        'end_time' => $candEnd->format('H:i'),
                    ];
                    if (count($suggestions) >= 4) {
                        return $suggestions;
                    }
                }
            }
        }

        return $suggestions;
    }

    /**
     * Mengembalikan event FullCalendar publik tanpa data identitas pribadi (BR-014, SEC-010).
     */
    public function getPublicCalendarEvents(string $startDate, string $endDate, array $filters = []): array
    {
        $showActivity = (bool) $this->settings->get('public_calendar_show_activity', false);

        $bookingsQuery = Booking::query()
            ->with('room')
            ->where('status', 'confirmed')
            ->whereDate('booking_date', '>=', $startDate)
            ->whereDate('booking_date', '<=', $endDate);

        if (! empty($filters['room_id'])) {
            $bookingsQuery->where('room_id', (int) $filters['room_id']);
        }
        if (! empty($filters['category_id'])) {
            $bookingsQuery->whereHas('room', fn ($q) => $q->where('category_id', (int) $filters['category_id']));
        }
        if (! empty($filters['building_id'])) {
            $bookingsQuery->whereHas('room', fn ($q) => $q->where('building_id', (int) $filters['building_id']));
        }

        $events = [];

        foreach ($bookingsQuery->get() as $booking) {
            $date = $booking->booking_date->format('Y-m-d');
            $roomName = $booking->room?->room_name ?? 'Ruangan';
            $title = $showActivity
                ? "{$roomName}: {$booking->activity_name}"
                : "{$roomName}: Terpakai";

            $events[] = [
                'id' => 'booking-'.$booking->public_id,
                'title' => $title,
                'start' => "{$date}T{$booking->start_time}",
                'end' => "{$date}T{$booking->end_time}",
                'color' => '#b45309',
                'extendedProps' => [
                    'type' => 'booked',
                    'room_id' => $booking->room_id,
                    'room_name' => $roomName,
                    'status_label' => 'Terpakai',
                ],
            ];
        }

        $blocksQuery = RoomBlock::query()
            ->with('room')
            ->where('is_active', true)
            ->whereDate('block_date', '>=', $startDate)
            ->whereDate('block_date', '<=', $endDate);

        if (! empty($filters['room_id'])) {
            $blocksQuery->where('room_id', (int) $filters['room_id']);
        }
        if (! empty($filters['category_id'])) {
            $blocksQuery->whereHas('room', fn ($q) => $q->where('category_id', (int) $filters['category_id']));
        }
        if (! empty($filters['building_id'])) {
            $blocksQuery->whereHas('room', fn ($q) => $q->where('building_id', (int) $filters['building_id']));
        }

        foreach ($blocksQuery->get() as $block) {
            $date = $block->block_date->format('Y-m-d');
            $roomName = $block->room?->room_name ?? 'Ruangan';
            $events[] = [
                'id' => 'block-'.$block->id,
                'title' => "{$roomName}: Diblokir",
                'start' => "{$date}T{$block->start_time}",
                'end' => "{$date}T{$block->end_time}",
                'color' => '#b91c1c',
                'extendedProps' => [
                    'type' => 'blocked',
                    'room_id' => $block->room_id,
                    'room_name' => $roomName,
                    'status_label' => 'Diblokir',
                ],
            ];
        }

        $holidays = Holiday::query()
            ->whereDate('holiday_date', '>=', $startDate)
            ->whereDate('holiday_date', '<=', $endDate)
            ->get();

        foreach ($holidays as $holiday) {
            $events[] = [
                'id' => 'holiday-'.$holiday->id,
                'title' => 'Hari Libur: '.$holiday->name,
                'start' => $holiday->holiday_date->format('Y-m-d'),
                'allDay' => true,
                'color' => '#64748b',
                'extendedProps' => [
                    'type' => 'holiday',
                    'closes_all_rooms' => $holiday->closes_all_rooms,
                ],
            ];
        }

        return $events;
    }

    /**
     * Slot visual 2-jam sepanjang jam operasional ruangan pada tanggal tertentu (tanpa PII).
     * Status: available, approved, pending (jeda persiapan), unavailable (blokir/libur/lewat/nonaktif).
     */
    public function getRoomDailySlots(Room $room, string $date): array
    {
        $opStart = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} ".self::normalizeTime((string) $room->operational_start), 'Asia/Jakarta');
        $opEnd = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} ".self::normalizeTime((string) $room->operational_end), 'Asia/Jakarta');

        $holidayClosed = Holiday::query()
            ->whereDate('holiday_date', $date)
            ->where('closes_all_rooms', true)
            ->exists();

        $bookings = Booking::query()
            ->where('room_id', $room->id)
            ->whereDate('booking_date', $date)
            ->where('status', 'confirmed')
            ->get(['start_time', 'end_time']);

        $blocks = RoomBlock::query()
            ->where('room_id', $room->id)
            ->whereDate('block_date', $date)
            ->where('is_active', true)
            ->get(['start_time', 'end_time']);

        $now = now('Asia/Jakarta');
        $slots = [];
        $cursor = $opStart->copy();

        while ($cursor->lt($opEnd)) {
            $next = $cursor->copy()->addHours(2);
            if ($next->gt($opEnd)) {
                $next = $opEnd->copy();
            }

            $sTime = $cursor->format('H:i:s');
            $eTime = $next->format('H:i:s');

            $isPast = $cursor->lt($now);
            $isBlocked = $room->status !== 'active'
                || $holidayClosed
                || $blocks->contains(fn ($b) => $b->start_time < $eTime && $b->end_time > $sTime);

            $isDirectBooked = $bookings->contains(
                fn ($b) => self::normalizeTime((string) $b->start_time) < $eTime && self::normalizeTime((string) $b->end_time) > $sTime
            );

            $isBufferOverlap = ! $isDirectBooked && $bookings->contains(function ($b) use ($room, $date, $sTime, $eTime) {
                $bStart = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} ".self::normalizeTime((string) $b->start_time), 'Asia/Jakarta')
                    ->subMinutes((int) $room->buffer_before_minutes)->format('H:i:s');
                $bEnd = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} ".self::normalizeTime((string) $b->end_time), 'Asia/Jakarta')
                    ->addMinutes((int) $room->buffer_after_minutes)->format('H:i:s');

                return $bStart < $eTime && $bEnd > $sTime;
            });

            $status = 'available';
            if ($isBlocked || $isPast) {
                $status = 'unavailable';
            } elseif ($isDirectBooked) {
                $status = 'approved';
            } elseif ($isBufferOverlap) {
                $status = 'pending';
            }

            $slots[] = [
                'start' => $cursor->format('H:i'),
                'end' => $next->format('H:i'),
                'status' => $status,
            ];

            $cursor = $next;
        }

        return $slots;
    }

    /**
     * Event kalender lengkap khusus administrator (dengan info kegiatan & peminjam).
     */
    public function getAdminCalendarEvents(string $startDate, string $endDate, array $filters = []): array
    {
        $bookingsQuery = Booking::query()
            ->with('room')
            ->where('status', 'confirmed')
            ->whereDate('booking_date', '>=', $startDate)
            ->whereDate('booking_date', '<=', $endDate);

        if (! empty($filters['room_id'])) {
            $bookingsQuery->where('room_id', (int) $filters['room_id']);
        }
        if (! empty($filters['category_id'])) {
            $bookingsQuery->whereHas('room', fn ($q) => $q->where('category_id', (int) $filters['category_id']));
        }

        $events = [];

        foreach ($bookingsQuery->get() as $booking) {
            $date = $booking->booking_date->format('Y-m-d');
            $roomName = $booking->room?->room_name ?? 'Ruangan';
            $events[] = [
                'id' => 'booking-'.$booking->id,
                'title' => "{$roomName}: {$booking->activity_name} ({$booking->borrower_name})",
                'start' => "{$date}T{$booking->start_time}",
                'end' => "{$date}T{$booking->end_time}",
                'url' => route('admin.bookings.show', $booking),
                'color' => '#2d6a4f',
            ];
        }

        $blocksQuery = RoomBlock::query()
            ->with('room')
            ->where('is_active', true)
            ->whereDate('block_date', '>=', $startDate)
            ->whereDate('block_date', '<=', $endDate);

        if (! empty($filters['room_id'])) {
            $blocksQuery->where('room_id', (int) $filters['room_id']);
        }

        foreach ($blocksQuery->get() as $block) {
            $date = $block->block_date->format('Y-m-d');
            $roomName = $block->room?->room_name ?? 'Ruangan';
            $events[] = [
                'id' => 'block-'.$block->id,
                'title' => "Blokir {$roomName}: {$block->reason}",
                'start' => "{$date}T{$block->start_time}",
                'end' => "{$date}T{$block->end_time}",
                'color' => '#b91c1c',
            ];
        }

        return $events;
    }

    private function fail(string $code, string $reason, int $status, ?string $field = null): array
    {
        return [
            'available' => false,
            'code' => $code,
            'reason' => $reason,
            'http_status' => $status,
            'field' => $field,
        ];
    }
}
