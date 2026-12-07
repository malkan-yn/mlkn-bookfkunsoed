<?php

namespace App\Services;

use App\Models\Booking;
use App\Support\SimplePdfWriter;
use App\Support\SimpleXlsxWriter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    public function filteredQuery(array $filters): Builder
    {
        $query = Booking::query()->with(['room.category', 'room.building']);

        if (! empty($filters['date_from'])) {
            $query->whereDate('booking_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('booking_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['room_id'])) {
            $query->where('room_id', (int) $filters['room_id']);
        }
        if (! empty($filters['category_id'])) {
            $query->whereHas('room', fn ($q) => $q->where('category_id', (int) $filters['category_id']));
        }
        if (! empty($filters['building_id'])) {
            $query->whereHas('room', fn ($q) => $q->where('building_id', (int) $filters['building_id']));
        }
        if (! empty($filters['borrower_type'])) {
            $query->where('borrower_type', $filters['borrower_type']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['unit_name'])) {
            $query->where('unit_name', 'like', '%'.trim($filters['unit_name']).'%');
        }

        return $query->orderByDesc('booking_date')->orderBy('start_time');
    }

    public function summarize(array $filters): array
    {
        $bookings = $this->filteredQuery($filters)->get();

        $totalMinutes = 0;
        $byRoom = [];

        foreach ($bookings as $booking) {
            $start = Carbon::parse($booking->start_time);
            $end = Carbon::parse($booking->end_time);
            $minutes = max(0, $start->diffInMinutes($end));

            if ($booking->status !== 'cancelled') {
                $totalMinutes += $minutes;
            }

            $roomName = $booking->room?->room_name ?? 'Ruangan';
            if (! isset($byRoom[$booking->room_id])) {
                $byRoom[$booking->room_id] = [
                    'room_code' => $booking->room?->room_code ?? '-',
                    'room_name' => $roomName,
                    'category' => $booking->room?->category?->name ?? '-',
                    'total_bookings' => 0,
                    'confirmed_bookings' => 0,
                    'cancelled_bookings' => 0,
                    'total_hours' => 0.0,
                ];
            }

            $byRoom[$booking->room_id]['total_bookings']++;
            if ($booking->status === 'cancelled') {
                $byRoom[$booking->room_id]['cancelled_bookings']++;
            } else {
                $byRoom[$booking->room_id]['confirmed_bookings']++;
                $byRoom[$booking->room_id]['total_hours'] += round($minutes / 60, 2);
            }
        }

        return [
            'bookings' => $bookings,
            'total_bookings' => $bookings->count(),
            'confirmed_count' => $bookings->where('status', 'confirmed')->count(),
            'cancelled_count' => $bookings->where('status', 'cancelled')->count(),
            'total_hours' => round($totalMinutes / 60, 2),
            'by_room' => array_values($byRoom),
        ];
    }

    public function exportXlsx(array $filters): string
    {
        $bookings = $this->filteredQuery($filters)->get();

        $headers = [
            'Kode Booking',
            'Tanggal',
            'Jam Mulai',
            'Jam Selesai',
            'Kode Ruangan',
            'Nama Ruangan',
            'Kategori',
            'Gedung',
            'Nama Kegiatan',
            'Peminjam',
            'Jenis Peminjam',
            'NIP/NIM',
            'Unit/Prodi',
            'Peserta',
            'Penanggung Jawab',
            'Status',
            'Sumber',
        ];

        $rows = $bookings->map(fn (Booking $b) => [
            $b->booking_code,
            $b->booking_date?->format('Y-m-d'),
            $b->startTimeShort(),
            $b->endTimeShort(),
            $b->room?->room_code ?? '-',
            $b->room?->room_name ?? '-',
            $b->room?->category?->name ?? '-',
            $b->room?->building?->name ?? '-',
            $b->activity_name,
            $b->borrower_name,
            $b->borrowerTypeLabel(),
            $b->identity_number,
            $b->unit_name,
            (int) $b->participant_count,
            $b->responsible_person,
            $b->statusLabel(),
            $b->source === 'admin' ? 'Admin' : 'Publik',
        ])->all();

        return SimpleXlsxWriter::build('Laporan Peminjaman', $headers, $rows);
    }

    public function exportPdf(array $filters): string
    {
        $summary = $this->summarize($filters);

        $pdf = new SimplePdfWriter(landscape: true);
        $period = trim(($filters['date_from'] ?? 'Semua').' s/d '.($filters['date_to'] ?? 'Semua'));
        $pdf->addHeading(
            'Laporan Peminjaman Ruangan - FK Unsoed',
            "Periode: {$period} | Total Booking: {$summary['total_bookings']} | Terkonfirmasi: {$summary['confirmed_count']} | Dibatalkan: {$summary['cancelled_count']} | Total Jam: {$summary['total_hours']} jam"
        );

        $headers = ['Kode Booking', 'Tanggal', 'Waktu', 'Ruangan', 'Kegiatan', 'Peminjam', 'Unit/Prodi', 'Status'];
        $widths = [115, 65, 70, 115, 130, 100, 95, 70];
        $rows = $summary['bookings']->map(fn (Booking $b) => [
            $b->booking_code,
            $b->booking_date?->format('Y-m-d'),
            $b->startTimeShort().'-'.$b->endTimeShort(),
            $b->room?->room_name ?? '-',
            $b->activity_name,
            $b->borrower_name,
            $b->unit_name,
            $b->statusLabel(),
        ])->all();

        $pdf->addTable($headers, $rows, $widths);

        return $pdf->output();
    }

    public function exportBookingReceiptPdf(Booking $booking): string
    {
        $booking->loadMissing(['room.building', 'room.category']);
        $pdf = new SimplePdfWriter(landscape: false);
        $pdf->addHeading(
            'Bukti Peminjaman Ruangan - FK Unsoed',
            'Universitas Jenderal Soedirman | Dicetak: '.now('Asia/Jakarta')->format('d/m/Y H:i').' WIB'
        );

        $pdf->addKeyValue('Kode Booking', $booking->booking_code);
        $pdf->addKeyValue('Status', strtoupper($booking->statusLabel()));
        $pdf->addKeyValue('Ruangan', ($booking->room?->room_code ?? '').' - '.($booking->room?->room_name ?? '-'));
        $pdf->addKeyValue('Kategori / Gedung', ($booking->room?->category?->name ?? '-').' / '.($booking->room?->building?->name ?? '-'));
        $pdf->addKeyValue('Tanggal Penggunaan', $booking->booking_date?->format('d F Y') ?? '-');
        $pdf->addKeyValue('Waktu Penggunaan', $booking->startTimeShort().' - '.$booking->endTimeShort().' WIB');
        $pdf->addKeyValue('Nama Kegiatan', $booking->activity_name);
        $pdf->addKeyValue('Jumlah Peserta', $booking->participant_count.' orang');
        $pdf->addKeyValue('Nama Peminjam', $booking->borrower_name.' ('.$booking->borrowerTypeLabel().')');
        $pdf->addKeyValue('NIP / NIM', $booking->maskedIdentity());
        $pdf->addKeyValue('Unit / Prodi', $booking->unit_name);
        $pdf->addKeyValue('Penanggung Jawab', $booking->responsible_person);

        if ($booking->cancellation_reason) {
            $pdf->addKeyValue('Alasan Pembatalan', $booking->cancellation_reason);
        }

        $pdf->addLine('');
        $pdf->addLine('Catatan: Simpan kode booking dan token verifikasi Anda untuk pengecekan status.', 9, false);

        return $pdf->output();
    }
}
