<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelBookingRequest;
use App\Http\Requests\Admin\StoreAdminBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Booking::query()->with(['room.category', 'room.building']);

        if ($request->filled('date_from')) {
            $query->whereDate('booking_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('booking_date', '<=', $request->input('date_to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('room_id')) {
            $query->where('room_id', (int) $request->input('room_id'));
        }
        if ($request->filled('category_id')) {
            $query->whereHas('room', fn ($q) => $q->where('category_id', (int) $request->input('category_id')));
        }
        if ($request->filled('borrower_type')) {
            $query->where('borrower_type', $request->input('borrower_type'));
        }
        if ($request->filled('unit_name')) {
            $query->where('unit_name', 'like', '%'.trim((string) $request->input('unit_name')).'%');
        }
        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('booking_code', 'like', "%{$term}%")
                    ->orWhere('borrower_name', 'like', "%{$term}%")
                    ->orWhere('activity_name', 'like', "%{$term}%");
            });
        }

        return response()->json([
            'data' => $query->orderByDesc('booking_date')->orderBy('start_time')->paginate(20),
        ]);
    }

    public function show(Booking $booking): JsonResponse
    {
        return response()->json([
            'data' => $booking->load(['room.building', 'room.category', 'histories.admin', 'notificationLogs']),
        ]);
    }

    public function store(StoreAdminBookingRequest $request, BookingService $service): JsonResponse
    {
        $data = $request->validated();
        $override = (bool) ($data['override_capacity'] ?? false);
        unset($data['override_capacity']);

        $result = $service->create($data, (int) auth('admin')->id(), $override);

        return response()->json([
            'data' => [
                'booking' => $result['booking'],
                'verification_token' => $result['verification_token'],
            ],
            'message' => 'Peminjaman oleh admin berhasil dibuat.',
        ], 201);
    }

    public function cancel(CancelBookingRequest $request, Booking $booking, BookingService $service): JsonResponse
    {
        $updated = $service->cancel($booking, $request->validated('reason'), (int) auth('admin')->id());

        return response()->json([
            'data' => $updated,
            'message' => 'Peminjaman berhasil dibatalkan.',
        ]);
    }
}
