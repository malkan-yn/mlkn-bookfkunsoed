<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomRequest;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Services\ActivityLogService;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminRoomController extends Controller
{
    public function index(Request $request)
    {
        $query = Room::query()->with(['building', 'category', 'facilities']);

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }
        if ($request->filled('building_id')) {
            $query->where('building_id', (int) $request->input('building_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return view('admin.rooms.index', [
            'rooms' => $query->orderBy('category_id')->orderBy('room_name')->paginate(15)->withQueryString(),
            'buildings' => Building::query()->withCount('rooms')->orderBy('name')->get(),
            'categories' => RoomCategory::query()->withCount('rooms')->orderBy('id')->get(),
            'facilities' => Facility::query()->withCount('rooms')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.rooms.form', [
            'room' => new Room(['operational_start' => '07:00', 'operational_end' => '21:00', 'status' => 'active', 'buffer_before_minutes' => 0, 'buffer_after_minutes' => 0]),
            'buildings' => Building::query()->active()->orderBy('name')->get(),
            'categories' => RoomCategory::query()->active()->orderBy('id')->get(),
            'facilities' => Facility::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreRoomRequest $request, ActivityLogService $activityLogs)
    {
        $data = $request->validated();
        $facilityIds = $data['facility_ids'] ?? [];
        unset($data['facility_ids'], $data['photo']);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('rooms', 'public');
        }

        $data['operational_start'] = AvailabilityService::normalizeTime($data['operational_start']);
        $data['operational_end'] = AvailabilityService::normalizeTime($data['operational_end']);
        $data['buffer_before_minutes'] = (int) ($data['buffer_before_minutes'] ?? 0);
        $data['buffer_after_minutes'] = (int) ($data['buffer_after_minutes'] ?? 0);

        $room = Room::create($data);
        $room->facilities()->sync($facilityIds);

        $activityLogs->log('room.created', auth('admin')->id(), Room::class, $room->id, [
            'room_code' => $room->room_code,
            'room_name' => $room->room_name,
        ], $request);

        return redirect()->route('admin.rooms.index')->with('status', "Ruangan {$room->room_name} berhasil ditambahkan.");
    }

    public function edit(Room $room)
    {
        $room->load('facilities');

        return view('admin.rooms.form', [
            'room' => $room,
            'buildings' => Building::query()->orderBy('name')->get(),
            'categories' => RoomCategory::query()->orderBy('id')->get(),
            'facilities' => Facility::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function update(StoreRoomRequest $request, Room $room, ActivityLogService $activityLogs)
    {
        $data = $request->validated();
        $facilityIds = $data['facility_ids'] ?? [];
        unset($data['facility_ids'], $data['photo']);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('rooms', 'public');
        }

        $data['operational_start'] = AvailabilityService::normalizeTime($data['operational_start']);
        $data['operational_end'] = AvailabilityService::normalizeTime($data['operational_end']);
        $data['buffer_before_minutes'] = (int) ($data['buffer_before_minutes'] ?? 0);
        $data['buffer_after_minutes'] = (int) ($data['buffer_after_minutes'] ?? 0);

        $room->update($data);
        $room->facilities()->sync($facilityIds);

        $activityLogs->log('room.updated', auth('admin')->id(), Room::class, $room->id, [
            'room_code' => $room->room_code,
            'status' => $room->status,
        ], $request);

        return redirect()->route('admin.rooms.index')->with('status', "Ruangan {$room->room_name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Room $room, ActivityLogService $activityLogs)
    {
        $room->forceFill(['status' => 'inactive'])->save();
        $room->delete();

        $activityLogs->log('room.deleted', auth('admin')->id(), Room::class, $room->id, [
            'room_code' => $room->room_code,
        ], $request);

        return redirect()->route('admin.rooms.index')->with('status', "Ruangan {$room->room_name} dinonaktifkan (soft delete).");
    }

    public function storeBuilding(Request $request, ActivityLogService $activityLogs)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:buildings,name'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $building = Building::create($validated + ['is_active' => true]);
        $activityLogs->log('building.created', auth('admin')->id(), Building::class, $building->id, ['name' => $building->name], $request);

        return back()->with('status', "Gedung {$building->name} ditambahkan.");
    }

    public function toggleBuilding(Building $building, ActivityLogService $activityLogs)
    {
        $building->forceFill(['is_active' => ! $building->is_active])->save();
        $activityLogs->log('building.toggled', auth('admin')->id(), Building::class, $building->id, ['is_active' => $building->is_active]);

        return back()->with('status', "Status gedung {$building->name} diperbarui.");
    }

    public function storeCategory(Request $request, ActivityLogService $activityLogs)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:room_categories,name'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category = RoomCategory::create($validated + [
            'slug' => Str::slug($validated['name']),
            'is_active' => true,
        ]);
        $activityLogs->log('category.created', auth('admin')->id(), RoomCategory::class, $category->id, ['name' => $category->name], $request);

        return back()->with('status', "Kategori {$category->name} ditambahkan.");
    }

    public function storeFacility(Request $request, ActivityLogService $activityLogs)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:facilities,name'],
        ]);

        $facility = Facility::create($validated + ['is_active' => true]);
        $activityLogs->log('facility.created', auth('admin')->id(), Facility::class, $facility->id, ['name' => $facility->name], $request);

        return back()->with('status', "Fasilitas {$facility->name} ditambahkan.");
    }
}
