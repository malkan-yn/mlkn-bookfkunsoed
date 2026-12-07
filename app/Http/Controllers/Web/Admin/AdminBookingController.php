<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelBookingRequest;
use App\Http\Requests\Admin\RescheduleBookingRequest;
use App\Http\Requests\Admin\StoreAdminBookingRequest;
use App\Models\Booking;
use App\Models\NotificationLog;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Services\BookingService;
use App\Services\NotificationService;
use App\Services\RescheduleService;
use Illuminate\Http\Request;

class AdminBookingController extends Controller
{
    public function index(Request $request)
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
                    ->orWhere('activity_name', 'like', "%{$term}%")
                    ->orWhere('identity_number', 'like', "%{$term}%");
            });
        }

        return view('admin.bookings.index', [
            'bookings' => $query->orderByDesc('booking_date')->orderBy('start_time')->paginate(15)->withQueryString(),
            'rooms' => Room::query()->orderBy('room_name')->get(),
            'categories' => RoomCategory::query()->orderBy('id')->get(),
            'filters' => $request->all(),
        ]);
    }

    public function create()
    {
        return view('admin.bookings.create', [
            'rooms' => Room::query()->with(['category', 'building'])->active()->orderBy('room_name')->get(),
        ]);
    }

    public function store(StoreAdminBookingRequest $request, BookingService $service)
    {
        $data = $request->validated();
        $override = (bool) ($data['override_capacity'] ?? false);
        unset($data['override_capacity']);

        $result = $service->create($data, (int) auth('admin')->id(), $override);

        return redirect()
            ->route('admin.bookings.show', $result['booking'])
            ->with('status', "Peminjaman {$result['booking']->booking_code} berhasil dibuat (Token: {$result['verification_token']}).");
    }

    public function show(Booking $booking)
    {
        $booking->load(['room.building', 'room.category', 'creator', 'canceller', 'histories.admin', 'notificationLogs']);

        return view('admin.bookings.show', [
            'booking' => $booking,
            'rooms' => Room::query()->with(['category', 'building'])->active()->orderBy('room_name')->get(),
        ]);
    }

    public function reschedule(RescheduleBookingRequest $request, Booking $booking, RescheduleService $service)
    {
        $service->reschedule($booking, $request->validated(), (int) auth('admin')->id());

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('status', 'Jadwal peminjaman berhasil diperbarui dan dicatat pada histori.');
    }

    public function cancel(CancelBookingRequest $request, Booking $booking, BookingService $service)
    {
        $service->cancel($booking, $request->validated('reason'), (int) auth('admin')->id());

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('status', 'Peminjaman berhasil dibatalkan. Slot ruangan kini tersedia kembali.');
    }

    public function retryNotification(NotificationLog $notificationLog, NotificationService $notifications)
    {
        $updated = $notifications->retry($notificationLog);

        return back()->with(
            'status',
            $updated->status === 'sent'
                ? 'Notifikasi berhasil dikirim ulang.'
                : 'Pengiriman ulang gagal: '.$updated->error_message
        );
    }
}
