<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomBlockRequest;
use App\Models\RoomBlock;
use App\Services\RoomBlockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomBlockController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = RoomBlock::query()->with(['room.building', 'admin']);

        if ($request->filled('room_id')) {
            $query->where('room_id', (int) $request->input('room_id'));
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        return response()->json([
            'data' => $query->orderByDesc('block_date')->orderBy('start_time')->paginate(20),
        ]);
    }

    public function store(StoreRoomBlockRequest $request, RoomBlockService $service): JsonResponse
    {
        $block = $service->create($request->validated(), (int) auth('admin')->id());

        return response()->json([
            'data' => $block,
            'message' => 'Blokir jadwal ruangan berhasil ditambahkan.',
        ], 201);
    }

    public function destroy(RoomBlock $roomBlock, RoomBlockService $service): JsonResponse
    {
        $service->deactivate($roomBlock, (int) auth('admin')->id());

        return response()->json(null, 204);
    }
}
