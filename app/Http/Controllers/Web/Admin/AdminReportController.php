<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Building;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Services\ActivityLogService;
use App\Services\ReportService;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    public function index(Request $request, ReportService $reports)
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

        $summary = $reports->summarize($filters);

        return view('admin.reports.index', [
            'summary' => $summary,
            'filters' => $filters,
            'rooms' => Room::query()->orderBy('room_name')->get(),
            'categories' => RoomCategory::query()->orderBy('id')->get(),
            'buildings' => Building::query()->orderBy('name')->get(),
        ]);
    }

    public function exportXlsx(Request $request, ReportService $reports)
    {
        $filters = $request->only([
            'date_from', 'date_to', 'room_id', 'category_id', 'building_id', 'borrower_type', 'status', 'unit_name',
        ]);

        $binary = $reports->exportXlsx($filters);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="laporan-peminjaman-'.now('Asia/Jakarta')->format('Ymd-His').'.xlsx"',
        ]);
    }

    public function exportPdf(Request $request, ReportService $reports)
    {
        $filters = $request->only([
            'date_from', 'date_to', 'room_id', 'category_id', 'building_id', 'borrower_type', 'status', 'unit_name',
        ]);

        $binary = $reports->exportPdf($filters);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan-peminjaman-'.now('Asia/Jakarta')->format('Ymd-His').'.pdf"',
        ]);
    }

    public function activityLogs(Request $request)
    {
        $query = ActivityLog::query()->with('admin');
        if ($request->filled('action')) {
            $query->where('action', 'like', '%'.trim((string) $request->input('action')).'%');
        }

        return view('admin.activity_logs.index', [
            'logs' => $query->orderByDesc('created_at')->orderByDesc('id')->paginate(25)->withQueryString(),
            'actionFilter' => $request->query('action'),
        ]);
    }

    public function settings(SettingsService $settings)
    {
        return view('admin.settings.index', [
            'settings' => $settings->all(),
        ]);
    }

    public function updateSettings(Request $request, SettingsService $settings, ActivityLogService $activityLogs)
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:150'],
            'minimum_lead_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
            'minimum_booking_minutes' => ['required', 'integer', 'min:15', 'max:720'],
            'maximum_booking_minutes' => ['required', 'integer', 'min:30', 'max:1440', 'gte:minimum_booking_minutes'],
            'default_buffer_before_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'default_buffer_after_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'booking_terms_version' => ['required', 'string', 'max:20'],
        ]);

        $validated['public_calendar_show_activity'] = $request->boolean('public_calendar_show_activity');
        $validated['mail_notifications_enabled'] = $request->boolean('mail_notifications_enabled');
        $validated['whatsapp_notifications_enabled'] = $request->boolean('whatsapp_notifications_enabled');

        $settings->updateMany($validated);

        $activityLogs->log('settings.updated', auth('admin')->id(), null, null, [
            'keys' => array_keys($validated),
        ], $request);

        return back()->with('status', 'Pengaturan sistem berhasil disimpan.');
    }
}
