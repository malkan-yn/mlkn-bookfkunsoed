<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Holiday;
use App\Models\RoomCategory;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MasterDataController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json([
            'data' => RoomCategory::query()->withCount('rooms')->orderBy('id')->get(),
        ]);
    }

    public function storeCategory(Request $request, ActivityLogService $activityLogs): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:room_categories,name'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category = RoomCategory::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $activityLogs->log('category.created', auth('admin')->id(), RoomCategory::class, $category->id, [
            'name' => $category->name,
        ], $request);

        return response()->json(['data' => $category, 'message' => 'Kategori berhasil ditambahkan.'], 201);
    }

    public function buildings(): JsonResponse
    {
        return response()->json([
            'data' => Building::query()->withCount('rooms')->orderBy('name')->get(),
        ]);
    }

    public function storeBuilding(Request $request, ActivityLogService $activityLogs): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:buildings,name'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $building = Building::create([
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $activityLogs->log('building.created', auth('admin')->id(), Building::class, $building->id, [
            'name' => $building->name,
        ], $request);

        return response()->json(['data' => $building, 'message' => 'Gedung berhasil ditambahkan.'], 201);
    }

    public function holidays(): JsonResponse
    {
        return response()->json([
            'data' => Holiday::query()->orderByDesc('holiday_date')->get(),
        ]);
    }

    public function storeHoliday(Request $request, ActivityLogService $activityLogs): JsonResponse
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
            'closes_all_rooms' => (bool) ($validated['closes_all_rooms'] ?? true),
        ]);

        $activityLogs->log('holiday.created', auth('admin')->id(), Holiday::class, $holiday->id, [
            'holiday_date' => $validated['holiday_date'],
            'name' => $validated['name'],
        ], $request);

        return response()->json(['data' => $holiday, 'message' => 'Hari libur berhasil ditambahkan.'], 201);
    }
}
