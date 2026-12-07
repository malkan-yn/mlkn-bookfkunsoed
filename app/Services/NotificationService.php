<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function __construct(private SettingsService $settings) {}

    public function notifyEvent(Booking $booking, string $event, ?string $reason = null): void
    {
        $booking->loadMissing('room.building');

        // Catat log notifikasi sistem internal.
        NotificationLog::create([
            'booking_id' => $booking->id,
            'channel' => 'system',
            'recipient_masked' => $booking->maskedPhone(),
            'event' => $event,
            'status' => 'sent',
            'sent_at' => now(),
            'created_at' => now(),
        ]);

        if ($booking->email && $this->settings->get('mail_notifications_enabled', true)) {
            $log = NotificationLog::create([
                'booking_id' => $booking->id,
                'channel' => 'email',
                'recipient_masked' => $this->maskEmail($booking->email),
                'event' => $event,
                'status' => 'queued',
                'created_at' => now(),
            ]);

            $this->dispatchEmail($log, $booking, $event, $reason);
        }
    }

    public function retry(NotificationLog $log): NotificationLog
    {
        $booking = $log->booking()->with('room.building')->firstOrFail();

        if ($log->channel === 'email' && $booking->email) {
            $this->dispatchEmail($log, $booking, $log->event, $booking->cancellation_reason);
        }

        return $log->fresh();
    }

    private function dispatchEmail(NotificationLog $log, Booking $booking, string $event, ?string $reason = null): void
    {
        try {
            $subject = match ($event) {
                'booking_created' => "[FK Unsoed] Konfirmasi Peminjaman {$booking->booking_code}",
                'booking_rescheduled' => "[FK Unsoed] Perubahan Jadwal Peminjaman {$booking->booking_code}",
                'booking_cancelled' => "[FK Unsoed] Pembatalan Peminjaman {$booking->booking_code}",
                default => "[FK Unsoed] Pembaruan Peminjaman {$booking->booking_code}",
            };

            $roomName = $booking->room?->room_name ?? '-';
            $date = $booking->booking_date?->format('Y-m-d') ?? (string) $booking->booking_date;
            $lines = [
                "Yth. {$booking->borrower_name},",
                '',
                "Informasi peminjaman ruangan FK Unsoed ({$event}):",
                "Kode Booking : {$booking->booking_code}",
                "Ruangan      : {$roomName}",
                "Tanggal      : {$date}",
                "Waktu        : {$booking->startTimeShort()} - {$booking->endTimeShort()} WIB",
                "Kegiatan     : {$booking->activity_name}",
                "Status       : {$booking->statusLabel()}",
            ];

            if ($reason) {
                $lines[] = "Keterangan   : {$reason}";
            }

            Mail::raw(implode("\n", $lines), function ($message) use ($booking, $subject) {
                $message->to($booking->email, $booking->borrower_name)->subject($subject);
            });

            $log->forceFill([
                'status' => 'sent',
                'error_message' => null,
                'sent_at' => now(),
            ])->save();
        } catch (\Throwable $e) {
            // Kegagalan notifikasi tidak membatalkan transaksi booking (SRS 4.3).
            $log->forceFill([
                'status' => 'failed',
                'error_message' => substr($e->getMessage(), 0, 1000),
            ])->save();
        }
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return '***';
        }
        $local = $parts[0];
        $visible = substr($local, 0, min(2, strlen($local)));

        return $visible.'***@'.$parts[1];
    }
}
