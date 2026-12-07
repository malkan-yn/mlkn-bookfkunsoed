<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $now = now('Asia/Jakarta');
        $today = $now->format('Y-m-d');
        $currentTime = $now->format('H:i:s');

        $activeRoomsCount = Room::query()->active()->count();
        $todayBookingsCount = Booking::query()
            ->whereDate('booking_date', $today)
            ->where('status', 'confirmed')
            ->count();

        $monthBookingsCount = Booking::query()
            ->whereYear('booking_date', $now->year)
            ->whereMonth('booking_date', $now->month)
            ->where('status', 'confirmed')
            ->count();

        $inUseNowCount = Booking::query()
            ->whereDate('booking_date', $today)
            ->where('status', 'confirmed')
            ->where('start_time', '<=', $currentTime)
            ->where('end_time', '>', $currentTime)
            ->distinct('room_id')
            ->count('room_id');

        $upcoming = Booking::query()
            ->with(['room.category'])
            ->where('status', 'confirmed')
            ->whereDate('booking_date', '>=', $today)
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(10)
            ->get();

        return response()->json([
            'data' => [
                'active_rooms' => $activeRoomsCount,
                'today_bookings' => $todayBookingsCount,
                'month_bookings' => $monthBookingsCount,
                'rooms_in_use_now' => $inUseNowCount,
                'rooms_available_now' => max(0, $activeRoomsCount - $inUseNowCount),
                'upcoming_bookings' => $upcoming,
            ],
        ]);
    }
}
