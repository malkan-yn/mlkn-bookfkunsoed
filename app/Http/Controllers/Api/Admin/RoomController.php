<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomRequest;
use App\Models\Room;
use App\Services\ActivityLogService;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index(Request $request): JsonResponse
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

        return response()->json([
            'data' => $query->orderBy('room_name')->paginate(20),
        ]);
    }

    public function store(StoreRoomRequest $request, ActivityLogService $activityLogs): JsonResponse
    {
        $data = $request->validated();
        $facilityIds = $data['facility_ids'] ?? [];
        unset($data['facility_ids']);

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

        return response()->json([
            'data' => $room->load(['building', 'category', 'facilities']),
            'message' => 'Ruangan berhasil ditambahkan.',
        ], 201);
    }

    public function show(Room $room): JsonResponse
    {
        return response()->json([
            'data' => $room->load(['building', 'category', 'facilities']),
        ]);
    }

    public function update(StoreRoomRequest $request, Room $room, ActivityLogService $activityLogs): JsonResponse
    {
        $data = $request->validated();
        $facilityIds = $data['facility_ids'] ?? null;
        unset($data['facility_ids']);

        $data['operational_start'] = AvailabilityService::normalizeTime($data['operational_start']);
        $data['operational_end'] = AvailabilityService::normalizeTime($data['operational_end']);
        $data['buffer_before_minutes'] = (int) ($data['buffer_before_minutes'] ?? 0);
        $data['buffer_after_minutes'] = (int) ($data['buffer_after_minutes'] ?? 0);

        $room->update($data);
        if (is_array($facilityIds)) {
            $room->facilities()->sync($facilityIds);
        }

        $activityLogs->log('room.updated', auth('admin')->id(), Room::class, $room->id, [
            'room_code' => $room->room_code,
            'status' => $room->status,
        ], $request);

        return response()->json([
            'data' => $room->fresh(['building', 'category', 'facilities']),
            'message' => 'Data ruangan berhasil diperbarui.',
        ]);
    }

    public function destroy(Request $request, Room $room, ActivityLogService $activityLogs): JsonResponse
    {
        $room->forceFill(['status' => 'inactive'])->save();
        $room->delete();

        $activityLogs->log('room.deleted', auth('admin')->id(), Room::class, $room->id, [
            'room_code' => $room->room_code,
        ], $request);

        return response()->json(null, 204);
    }
}
