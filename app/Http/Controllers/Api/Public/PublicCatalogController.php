<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PublicCatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = RoomCategory::query()
            ->active()
            ->withCount(['rooms' => fn ($q) => $q->active()])
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'description']);

        return response()->json(['data' => $categories]);
    }

    public function buildings(): JsonResponse
    {
        $buildings = Building::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'address']);

        return response()->json(['data' => $buildings]);
    }

    public function rooms(Request $request, AvailabilityService $availability): JsonResponse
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
            Validator::make($filters, [
                'date' => ['required', 'date_format:Y-m-d'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            ], [
                'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            ])->validate();
        }

        $search = $availability->searchRooms($filters);

        $data = $search['items']->map(function ($item) {
            /** @var Room $room */
            $room = $item['room'];

            return [
                'id' => $room->id,
                'room_code' => $room->room_code,
                'room_name' => $room->room_name,
                'floor' => $room->floor,
                'capacity' => $room->capacity,
                'operational_start' => $room->operationalStartShort(),
                'operational_end' => $room->operationalEndShort(),
                'buffer_before_minutes' => $room->buffer_before_minutes,
                'buffer_after_minutes' => $room->buffer_after_minutes,
                'status' => $room->status,
                'category' => $room->category ? [
                    'id' => $room->category->id,
                    'name' => $room->category->name,
                    'slug' => $room->category->slug,
                ] : null,
                'building' => $room->building ? [
                    'id' => $room->building->id,
                    'name' => $room->building->name,
                ] : null,
                'facilities' => $room->facilities->map(fn ($f) => [
                    'id' => $f->id,
                    'name' => $f->name,
                    'notes' => $f->pivot->notes ?? null,
                ])->values(),
                'available' => $item['available'],
                'unavailable_reason' => $item['unavailable_reason'],
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'total' => $data->count(),
                'alternatives' => $search['alternatives'],
            ],
        ]);
    }

    public function roomAvailability(Request $request, Room $room, AvailabilityService $availability): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'participant_count' => ['nullable', 'integer', 'min:1'],
        ], [
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ])->validate();

        $check = $availability->checkRoom(
            $room,
            $validated['date'],
            $validated['start_time'],
            $validated['end_time'],
            null,
            isset($validated['participant_count']) ? (int) $validated['participant_count'] : null,
            false,
            false,
            true
        );

        return response()->json([
            'data' => [
                'room_id' => $room->id,
                'room_name' => $room->room_name,
                'available' => $check['available'],
                'reason' => $check['reason'],
                'code' => $check['code'],
                'date' => $validated['date'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
            ],
        ]);
    }

    public function roomSlots(Request $request, Room $room, AvailabilityService $availability): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'date' => ['required', 'date_format:Y-m-d'],
        ])->validate();

        return response()->json([
            'data' => [
                'room_id' => $room->id,
                'room_name' => $room->room_name,
                'date' => $validated['date'],
                'slots' => $availability->getRoomDailySlots($room, $validated['date']),
            ],
        ]);
    }

    public function availability(Request $request, AvailabilityService $availability): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'category_id' => ['nullable', 'integer', 'exists:room_categories,id'],
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'capacity_min' => ['nullable', 'integer', 'min:1'],
        ], [
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ])->validate();

        $search = $availability->searchRooms($validated + ['available_only' => true]);

        $data = $search['items']->map(fn ($item) => [
            'room_id' => $item['room']->id,
            'room_code' => $item['room']->room_code,
            'room_name' => $item['room']->room_name,
            'category' => $item['room']->category?->name,
            'building' => $item['room']->building?->name,
            'capacity' => $item['room']->capacity,
            'available' => true,
        ]);

        return response()->json([
            'data' => $data,
            'meta' => [
                'date' => $validated['date'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'alternatives' => $search['alternatives'],
            ],
        ]);
    }

    public function calendar(Request $request, AvailabilityService $availability): JsonResponse
    {
        $validated = Validator::make($request->query(), [
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
            'room_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'building_id' => ['nullable', 'integer'],
        ])->validate();

        $start = isset($validated['start'])
            ? substr((string) $validated['start'], 0, 10)
            : now('Asia/Jakarta')->startOfMonth()->format('Y-m-d');
        $end = isset($validated['end'])
            ? substr((string) $validated['end'], 0, 10)
            : now('Asia/Jakarta')->endOfMonth()->format('Y-m-d');

        $events = $availability->getPublicCalendarEvents($start, $end, $validated);

        return response()->json($events);
    }
}
