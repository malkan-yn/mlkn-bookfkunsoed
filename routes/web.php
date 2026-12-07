<?php

use App\Http\Controllers\Web\Admin\AdminAuthController;
use App\Http\Controllers\Web\Admin\AdminBookingController;
use App\Http\Controllers\Web\Admin\AdminDashboardController;
use App\Http\Controllers\Web\Admin\AdminReportController;
use App\Http\Controllers\Web\Admin\AdminRoomController;
use App\Http\Controllers\Web\Admin\AdminScheduleController;
use App\Http\Controllers\Web\Public\BookingWebController;
use App\Http\Controllers\Web\Public\HomeController;
use Illuminate\Support\Facades\Route;

// Modul Publik (tanpa login)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/rooms', [HomeController::class, 'rooms'])->name('rooms.index');
Route::get('/rooms/{room}', [HomeController::class, 'roomShow'])->name('rooms.show');
Route::get('/calendar', [HomeController::class, 'calendar'])->name('calendar');
Route::get('/panduan', [HomeController::class, 'guide'])->name('guide');

Route::get('/bookings/create', [BookingWebController::class, 'create'])->name('bookings.create');
Route::post('/bookings', [BookingWebController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('bookings.store');
Route::get('/bookings/confirmed/{publicId}', [BookingWebController::class, 'confirmed'])
    ->name('bookings.confirmed');
Route::match(['get', 'post'], '/bookings/check', [BookingWebController::class, 'checkForm'])
    ->name('bookings.check');
Route::post('/bookings/{publicId}/cancel', [BookingWebController::class, 'cancelSelf'])
    ->name('bookings.cancel_self');
Route::get('/bookings/{publicId}/receipt', [BookingWebController::class, 'receipt'])
    ->name('bookings.receipt');

// Modul Admin
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth:admin', 'admin.active'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Bookings, Reschedule, Cancel
        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [AdminBookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [AdminBookingController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/reschedule', [AdminBookingController::class, 'reschedule'])->name('bookings.reschedule');
        Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/notifications/{notificationLog}/retry', [AdminBookingController::class, 'retryNotification'])->name('notifications.retry');

        // Master Ruangan, Gedung, Kategori, Fasilitas
        Route::get('/rooms', [AdminRoomController::class, 'index'])->name('rooms.index');
        Route::get('/rooms/create', [AdminRoomController::class, 'create'])->name('rooms.create');
        Route::post('/rooms', [AdminRoomController::class, 'store'])->name('rooms.store');
        Route::get('/rooms/{room}/edit', [AdminRoomController::class, 'edit'])->name('rooms.edit');
        Route::put('/rooms/{room}', [AdminRoomController::class, 'update'])->name('rooms.update');
        Route::delete('/rooms/{room}', [AdminRoomController::class, 'destroy'])->name('rooms.destroy');

        Route::post('/buildings', [AdminRoomController::class, 'storeBuilding'])->name('buildings.store');
        Route::post('/buildings/{building}/toggle', [AdminRoomController::class, 'toggleBuilding'])->name('buildings.toggle');
        Route::post('/categories', [AdminRoomController::class, 'storeCategory'])->name('categories.store');
        Route::post('/facilities', [AdminRoomController::class, 'storeFacility'])->name('facilities.store');

        // Blokir, Kalender & Hari Libur
        Route::get('/calendar', [AdminScheduleController::class, 'calendar'])->name('calendar');
        Route::get('/calendar/events', [AdminScheduleController::class, 'calendarFeed'])->name('calendar.events');
        Route::get('/room-blocks', [AdminScheduleController::class, 'blocks'])->name('blocks.index');
        Route::post('/room-blocks', [AdminScheduleController::class, 'storeBlock'])->name('blocks.store');
        Route::post('/room-blocks/{roomBlock}/deactivate', [AdminScheduleController::class, 'deactivateBlock'])->name('blocks.deactivate');

        Route::get('/holidays', [AdminScheduleController::class, 'holidays'])->name('holidays.index');
        Route::post('/holidays', [AdminScheduleController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/holidays/{holiday}', [AdminScheduleController::class, 'deleteHoliday'])->name('holidays.destroy');

        // Laporan, Audit Log, Pengaturan
        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export/xlsx', [AdminReportController::class, 'exportXlsx'])->name('reports.xlsx');
        Route::get('/reports/export/pdf', [AdminReportController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('/activity-logs', [AdminReportController::class, 'activityLogs'])->name('activity_logs.index');
        Route::get('/settings', [AdminReportController::class, 'settings'])->name('settings.index');
        Route::post('/settings', [AdminReportController::class, 'updateSettings'])->name('settings.update');
    });
});
