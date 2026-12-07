<?php

namespace App\Http\Controllers\Web\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Services\BookingService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class BookingWebController extends Controller
{
    public function create(Request $request)
    {
        $rooms = Room::query()
            ->with(['category', 'building'])
            ->active()
            ->orderBy('category_id')
            ->orderBy('room_name')
            ->get();

        $categories = RoomCategory::query()->active()->orderBy('id')->get();

        return view('public.bookings.create', [
            'rooms' => $rooms,
            'categories' => $categories,
            'prefill' => [
                'room_id' => $request->query('room_id'),
                'booking_date' => $request->query('date', now('Asia/Jakarta')->format('Y-m-d')),
                'start_time' => $request->query('start_time', '09:00'),
                'end_time' => $request->query('end_time', '11:00'),
            ],
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $service)
    {
        $data = $request->validated();
        unset($data['terms_accepted'], $data['website']);

        $result = $service->create($data);
        $booking = $result['booking'];

        return redirect()
            ->route('bookings.confirmed', ['publicId' => $booking->public_id])
            ->with('booking_verification_token', $result['verification_token']);
    }

    public function confirmed(Request $request, string $publicId)
    {
        $token = session('booking_verification_token');
        if (! $token) {
            return redirect()->route('bookings.check')
                ->with('info', 'Silakan masukkan kode booking dan token verifikasi Anda untuk melihat bukti peminjaman.');
        }

        $booking = Booking::query()
            ->with(['room.building', 'room.category'])
            ->where('public_id', $publicId)
            ->firstOrFail();

        $checkUrl = route('bookings.check', [
            'code' => $booking->booking_code,
            'token' => $token,
        ]);

        return view('public.bookings.confirmed', [
            'booking' => $booking,
            'verificationToken' => $token,
            'checkUrl' => $checkUrl,
        ]);
    }

    public function checkForm(Request $request, BookingService $service)
    {
        $booking = null;
        $notFound = false;
        $code = trim((string) ($request->input('booking_code') ?? $request->query('code', '')));
        $token = trim((string) ($request->input('verification_token') ?? $request->query('token', '')));

        if ($request->isMethod('post') || ($code !== '' && $token !== '')) {
            $request->merge([
                'booking_code' => $code,
                'verification_token' => $token,
            ]);

            $validated = $request->validate([
                'booking_code' => ['required', 'string', 'max:30'],
                'verification_token' => ['required', 'string', 'max:120'],
            ]);

            $throttleKey = 'lookup|'.$request->ip();
            if (RateLimiter::tooManyAttempts($throttleKey, 20)) {
                return back()->withInput()->withErrors([
                    'booking_code' => 'Terlalu banyak percobaan pencarian. Silakan coba lagi sebentar.',
                ]);
            }
            RateLimiter::hit($throttleKey, 60);

            $booking = $service->verifyLookup($validated['booking_code'], $validated['verification_token'])
                ?? $service->verifyByCodeAndIdentity($validated['booking_code'], $validated['verification_token']);
            if (! $booking) {
                $notFound = true;
            } else {
                session(['verified_booking_public_id' => $booking->public_id]);
            }
        }

        return view('public.bookings.check', [
            'booking' => $booking,
            'notFound' => $notFound,
            'code' => $code,
            'token' => $token,
        ]);
    }

    public function cancelSelf(Request $request, string $publicId, BookingService $service)
    {
        if (session('verified_booking_public_id') !== $publicId) {
            return redirect()->route('bookings.check')
                ->withErrors(['booking_code' => 'Silakan verifikasi kode booking Anda terlebih dahulu sebelum membatalkan.']);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $booking = Booking::query()->where('public_id', $publicId)->firstOrFail();
        $service->cancelByBorrower($booking, $validated['reason']);

        return redirect()->route('bookings.check')
            ->with('status', "Peminjaman {$booking->booking_code} berhasil dibatalkan. Slot ruangan telah dibuka kembali.");
    }

    public function receipt(Request $request, string $publicId, BookingService $service, ReportService $reports)
    {
        $token = (string) $request->query('token', '');
        $booking = null;

        if ($token !== '') {
            $booking = $service->verifyByPublicIdAndToken($publicId, $token);
            if (! $booking && session('verified_booking_public_id') === $publicId) {
                $booking = Booking::query()
                    ->with(['room.building', 'room.category', 'histories'])
                    ->where('public_id', $publicId)
                    ->first();
            }
        } elseif (auth('admin')->check() || session('verified_booking_public_id') === $publicId) {
            $booking = Booking::query()
                ->with(['room.building', 'room.category', 'histories'])
                ->where('public_id', $publicId)
                ->first();
        }

        if (! $booking) {
            abort(404, 'Data booking tidak dapat diverifikasi.');
        }

        if ($request->query('format') === 'pdf') {
            $pdf = $reports->exportBookingReceiptPdf($booking);

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="bukti-'.$booking->booking_code.'.pdf"',
            ]);
        }

        return view('public.bookings.receipt', [
            'booking' => $booking,
            'token' => $token,
        ]);
    }
}
