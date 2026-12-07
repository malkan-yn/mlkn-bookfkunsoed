<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreBookingRequest;
use App\Services\BookingService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, BookingService $service): JsonResponse
    {
        $data = $request->validated();
        unset($data['terms_accepted'], $data['website']);

        $result = $service->create($data);
        $booking = $result['booking'];

        return response()->json([
            'data' => [
                'public_id' => $booking->public_id,
                'booking_code' => $booking->booking_code,
                'verification_token' => $result['verification_token'],
                'status' => $booking->status,
                'room_name' => $booking->room?->room_name,
                'booking_date' => $booking->booking_date->format('Y-m-d'),
                'start_time' => $booking->startTimeShort(),
                'end_time' => $booking->endTimeShort(),
            ],
            'message' => 'Peminjaman berhasil dikonfirmasi.',
        ], 201);
    }

    public function lookup(Request $request, BookingService $service): JsonResponse
    {
        $validated = Validator::make($request->all(), [
            'booking_code' => ['required', 'string', 'max:30'],
            'verification_token' => ['required', 'string', 'max:120'],
        ])->validate();

        $booking = $service->verifyLookup(
            $validated['booking_code'],
            $validated['verification_token']
        );

        if (! $booking) {
            return response()->json([
                'message' => 'Data booking tidak dapat diverifikasi.',
            ], 404);
        }

        return response()->json([
            'data' => [
                'public_id' => $booking->public_id,
                'booking_code' => $booking->booking_code,
                'status' => $booking->status,
                'status_label' => $booking->statusLabel(),
                'room_code' => $booking->room?->room_code,
                'room_name' => $booking->room?->room_name,
                'building_name' => $booking->room?->building?->name,
                'booking_date' => $booking->booking_date->format('Y-m-d'),
                'start_time' => $booking->startTimeShort(),
                'end_time' => $booking->endTimeShort(),
                'activity_name' => $booking->activity_name,
                'participant_count' => $booking->participant_count,
                'borrower_name' => $booking->borrower_name,
                'borrower_type_label' => $booking->borrowerTypeLabel(),
                'unit_name' => $booking->unit_name,
                'identity_masked' => $booking->maskedIdentity(),
                'phone_masked' => $booking->maskedPhone(),
                'cancellation_reason' => $booking->cancellation_reason,
                'histories' => $booking->histories->map(fn ($h) => [
                    'action' => $h->action,
                    'action_label' => $h->actionLabel(),
                    'reason' => $h->reason,
                    'created_at' => $h->created_at?->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'),
                ])->values(),
            ],
        ]);
    }

    public function receipt(Request $request, string $publicId, BookingService $service, ReportService $reports)
    {
        $token = (string) $request->query('token', '');
        $booking = $service->verifyByPublicIdAndToken($publicId, $token);

        if (! $booking) {
            return response()->json([
                'message' => 'Data booking tidak dapat diverifikasi.',
            ], 404);
        }

        if ($request->query('format') === 'pdf') {
            $pdf = $reports->exportBookingReceiptPdf($booking);

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="bukti-'.$booking->booking_code.'.pdf"',
            ]);
        }

        return response()->json([
            'data' => [
                'public_id' => $booking->public_id,
                'booking_code' => $booking->booking_code,
                'status' => $booking->status,
                'room_name' => $booking->room?->room_name,
                'building_name' => $booking->room?->building?->name,
                'booking_date' => $booking->booking_date->format('Y-m-d'),
                'start_time' => $booking->startTimeShort(),
                'end_time' => $booking->endTimeShort(),
                'activity_name' => $booking->activity_name,
                'borrower_name' => $booking->borrower_name,
                'unit_name' => $booking->unit_name,
                'responsible_person' => $booking->responsible_person,
            ],
        ]);
    }
}
