<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomCategory;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $now = now('Asia/Jakarta');
        $today = $now->format('Y-m-d');
        $currentTime = $now->format('H:i:s');
        $categoryId = $request->query('category_id');
        $period = $request->query('period', 'today');

        $roomQuery = Room::query()->active();
        if ($categoryId) {
            $roomQuery->where('category_id', (int) $categoryId);
        }
        $activeRoomsCount = $roomQuery->count();

        $bookingFilter = function ($q) use ($categoryId) {
            if ($categoryId) {
                $q->whereHas('room', fn ($rq) => $rq->where('category_id', (int) $categoryId));
            }
        };

        $todayBookingsCount = Booking::query()
            ->whereDate('booking_date', $today)
            ->where('status', 'confirmed')
            ->tap($bookingFilter)
            ->count();

        $monthBookingsCount = Booking::query()
            ->whereYear('booking_date', $now->year)
            ->whereMonth('booking_date', $now->month)
            ->where('status', 'confirmed')
            ->tap($bookingFilter)
            ->count();

        $inUseNowCount = Booking::query()
            ->whereDate('booking_date', $today)
            ->where('status', 'confirmed')
            ->where('start_time', '<=', $currentTime)
            ->where('end_time', '>', $currentTime)
            ->tap($bookingFilter)
            ->distinct('room_id')
            ->count('room_id');

        $upcomingQuery = Booking::query()
            ->with(['room.category', 'room.building'])
            ->where('status', 'confirmed')
            ->tap($bookingFilter);

        if ($period === 'week') {
            $upcomingQuery->whereBetween('booking_date', [$today, $now->copy()->addDays(7)->format('Y-m-d')]);
        } elseif ($period === 'month') {
            $upcomingQuery->whereYear('booking_date', $now->year)->whereMonth('booking_date', $now->month);
        } else {
            $upcomingQuery->whereDate('booking_date', '>=', $today);
        }

        $upcomingBookings = $upcomingQuery
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(12)
            ->get();

        $recentLogs = ActivityLog::query()
            ->with('admin')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'activeRoomsCount' => $activeRoomsCount,
            'todayBookingsCount' => $todayBookingsCount,
            'monthBookingsCount' => $monthBookingsCount,
            'inUseNowCount' => $inUseNowCount,
            'availableNowCount' => max(0, $activeRoomsCount - $inUseNowCount),
            'upcomingBookings' => $upcomingBookings,
            'recentLogs' => $recentLogs,
            'categories' => RoomCategory::query()->active()->orderBy('id')->get(),
            'selectedCategoryId' => $categoryId,
            'selectedPeriod' => $period,
        ]);
    }
}
