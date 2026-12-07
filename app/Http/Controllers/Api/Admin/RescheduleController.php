<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RescheduleBookingRequest;
use App\Models\Booking;
use App\Services\RescheduleService;
use Illuminate\Http\JsonResponse;

class RescheduleController extends Controller
{
    public function store(RescheduleBookingRequest $request, Booking $booking, RescheduleService $service): JsonResponse
    {
        $updated = $service->reschedule(
            $booking,
            $request->validated(),
            (int) auth('admin')->id()
        );

        return response()->json([
            'data' => [
                'id' => $updated->id,
                'status' => $updated->status,
                'room_id' => $updated->room_id,
                'booking_date' => $updated->booking_date->format('Y-m-d'),
                'start_time' => $updated->startTimeShort(),
                'end_time' => $updated->endTimeShort(),
            ],
            'message' => 'Jadwal berhasil diperbarui.',
        ]);
    }
}
