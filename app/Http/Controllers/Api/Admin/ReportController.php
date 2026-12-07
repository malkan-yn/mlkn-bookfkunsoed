<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function bookings(Request $request, ReportService $reports)
    {
        $filters = $request->only([
            'date_from',
            'date_to',
            'room_id',
            'category_id',
            'building_id',
            'borrower_type',
            'status',
            'unit_name',
        ]);

        $format = $request->query('format');
        if ($format === 'xlsx') {
            $binary = $reports->exportXlsx($filters);

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="laporan-peminjaman-'.now('Asia/Jakarta')->format('Ymd-His').'.xlsx"',
            ]);
        }

        if ($format === 'pdf') {
            $binary = $reports->exportPdf($filters);

            return response($binary, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="laporan-peminjaman-'.now('Asia/Jakarta')->format('Ymd-His').'.pdf"',
            ]);
        }

        $summary = $reports->summarize($filters);

        return response()->json([
            'data' => [
                'summary' => [
                    'total_bookings' => $summary['total_bookings'],
                    'confirmed_count' => $summary['confirmed_count'],
                    'cancelled_count' => $summary['cancelled_count'],
                    'total_hours' => $summary['total_hours'],
                ],
                'by_room' => $summary['by_room'],
                'bookings' => $summary['bookings'],
            ],
        ]);
    }

    public function activityLogs(Request $request): JsonResponse
    {
        $query = ActivityLog::query()->with('admin');

        if ($request->filled('action')) {
            $query->where('action', 'like', '%'.trim((string) $request->input('action')).'%');
        }
        if ($request->filled('admin_id')) {
            $query->where('admin_id', (int) $request->input('admin_id'));
        }

        return response()->json([
            'data' => $query->orderByDesc('created_at')->orderByDesc('id')->paginate(30),
        ]);
    }
}
