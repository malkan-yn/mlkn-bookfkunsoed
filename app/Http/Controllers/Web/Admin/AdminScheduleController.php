<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomBlockRequest;
use App\Models\Holiday;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomCategory;
use App\Services\ActivityLogService;
use App\Services\AvailabilityService;
use App\Services\RoomBlockService;
use Illuminate\Http\Request;

class AdminScheduleController extends Controller
{
    public function calendar()
    {
        return view('admin.calendar', [
            'categories' => RoomCategory::query()->active()->orderBy('id')->get(),
            'rooms' => Room::query()->orderBy('room_name')->get(),
        ]);
    }

    public function calendarFeed(Request $request, AvailabilityService $availability)
    {
        $start = substr((string) $request->query('start', now('Asia/Jakarta')->startOfMonth()->format('Y-m-d')), 0, 10);
        $end = substr((string) $request->query('end', now('Asia/Jakarta')->endOfMonth()->format('Y-m-d')), 0, 10);

        return response()->json($availability->getAdminCalendarEvents($start, $end, $request->only(['room_id', 'category_id'])));
    }

    public function blocks(Request $request)
    {
        $blocks = RoomBlock::query()
            ->with(['room.building', 'admin'])
            ->orderByDesc('is_active')
            ->orderByDesc('block_date')
            ->orderBy('start_time')
            ->paginate(15);

        return view('admin.blocks.index', [
            'blocks' => $blocks,
            'rooms' => Room::query()->active()->orderBy('room_name')->get(),
        ]);
    }

    public function storeBlock(StoreRoomBlockRequest $request, RoomBlockService $service)
    {
        $service->create($request->validated(), (int) auth('admin')->id());

        return back()->with('status', 'Blokir jadwal ruangan berhasil dibuat.');
    }

    public function deactivateBlock(RoomBlock $roomBlock, RoomBlockService $service)
    {
        $service->deactivate($roomBlock, (int) auth('admin')->id());

        return back()->with('status', 'Blokir jadwal berhasil dinonaktifkan.');
    }

    public function holidays()
    {
        return view('admin.holidays.index', [
            'holidays' => Holiday::query()->with('admin')->orderByDesc('holiday_date')->paginate(20),
        ]);
    }

    public function storeHoliday(Request $request, ActivityLogService $activityLogs)
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date_format:Y-m-d', 'unique:holidays,holiday_date'],
            'name' => ['required', 'string', 'max:150'],
            'closes_all_rooms' => ['nullable', 'boolean'],
        ]);

        $holiday = Holiday::create([
            'admin_id' => auth('admin')->id(),
            'holiday_date' => $validated['holiday_date'],
            'name' => $validated['name'],
            'closes_all_rooms' => $request->boolean('closes_all_rooms', true),
        ]);

        $activityLogs->log('holiday.created', auth('admin')->id(), Holiday::class, $holiday->id, [
            'holiday_date' => $validated['holiday_date'],
            'name' => $validated['name'],
        ], $request);

        return back()->with('status', 'Hari libur berhasil ditambahkan.');
    }

    public function deleteHoliday(Holiday $holiday, ActivityLogService $activityLogs)
    {
        $date = $holiday->holiday_date?->format('Y-m-d');
        $id = $holiday->id;
        $holiday->delete();

        $activityLogs->log('holiday.deleted', auth('admin')->id(), Holiday::class, $id, [
            'holiday_date' => $date,
        ]);

        return back()->with('status', 'Hari libur berhasil dihapus.');
    }
}
