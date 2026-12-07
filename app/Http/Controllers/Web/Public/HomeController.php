<?php

namespace App\Http\Controllers\Web\Public;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Services\AvailabilityService;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(SettingsService $settings)
    {
        $categories = RoomCategory::query()
            ->active()
            ->withCount(['rooms' => fn ($q) => $q->active()])
            ->orderBy('id')
            ->get();

        $buildings = Building::query()->active()->orderBy('name')->get();

        $featuredRooms = Room::query()
            ->with(['category', 'building', 'facilities'])
            ->active()
            ->orderBy('category_id')
            ->orderBy('room_name')
            ->limit(8)
            ->get();

        return view('public.home', [
            'categories' => $categories,
            'buildings' => $buildings,
            'featuredRooms' => $featuredRooms,
            'appName' => $settings->get('app_name'),
        ]);
    }

    public function rooms(Request $request, AvailabilityService $availability)
    {
        $filters = $request->only([
            'category_id',
            'building_id',
            'capacity_min',
            'date',
            'start_time',
            'end_time',
            'available_only',
        ]);

        if (! empty($filters['date']) || ! empty($filters['start_time']) || ! empty($filters['end_time'])) {
            $request->validate([
                'date' => ['required', 'date_format:Y-m-d'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            ], [
                'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            ]);
        }

        $search = $availability->searchRooms($filters);

        return view('public.rooms.index', [
            'items' => $search['items'],
            'alternatives' => $search['alternatives'],
            'categories' => RoomCategory::query()->active()->orderBy('id')->get(),
            'buildings' => Building::query()->active()->orderBy('name')->get(),
            'filters' => $filters,
            'hasWindow' => ! empty($filters['date']) && ! empty($filters['start_time']) && ! empty($filters['end_time']),
        ]);
    }

    public function roomShow(Request $request, Room $room, AvailabilityService $availability)
    {
        abort_if($room->status === 'inactive', 404);
        $room->load(['category', 'building', 'facilities']);

        $slotDate = $request->query('date', now('Asia/Jakarta')->format('Y-m-d'));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $slotDate)) {
            $slotDate = now('Asia/Jakarta')->format('Y-m-d');
        }

        return view('public.rooms.show', [
            'room' => $room,
            'slotDate' => $slotDate,
            'dailySlots' => $availability->getRoomDailySlots($room, $slotDate),
        ]);
    }

    public function calendar()
    {
        return view('public.calendar', [
            'categories' => RoomCategory::query()->active()->orderBy('id')->get(),
            'buildings' => Building::query()->active()->orderBy('name')->get(),
            'rooms' => Room::query()->active()->orderBy('room_name')->get(),
        ]);
    }

    public function guide(SettingsService $settings)
    {
        return view('public.guide', [
            'settings' => $settings->all(),
        ]);
    }
}
