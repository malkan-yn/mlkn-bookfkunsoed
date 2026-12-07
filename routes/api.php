<?php

use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\MasterDataController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\Admin\RescheduleController;
use App\Http\Controllers\Api\Admin\RoomBlockController;
use App\Http\Controllers\Api\Admin\RoomController;
use App\Http\Controllers\Api\Public\BookingController as PublicBookingController;
use App\Http\Controllers\Api\Public\PublicCatalogController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/public')->name('api.public.')->group(function () {
    Route::get('/categories', [PublicCatalogController::class, 'categories']);
    Route::get('/buildings', [PublicCatalogController::class, 'buildings']);
    Route::get('/rooms', [PublicCatalogController::class, 'rooms']);
    Route::get('/rooms/{room}/availability', [PublicCatalogController::class, 'roomAvailability']);
    Route::get('/rooms/{room}/slots', [PublicCatalogController::class, 'roomSlots']);
    Route::get('/availability', [PublicCatalogController::class, 'availability']);
    Route::get('/calendar', [PublicCatalogController::class, 'calendar']);
    Route::get('/bookings/{public_id}/receipt', [PublicBookingController::class, 'receipt']);

    Route::post('/bookings', [PublicBookingController::class, 'store'])
        ->middleware('throttle:30,1');
    Route::post('/bookings/lookup', [PublicBookingController::class, 'lookup'])
        ->middleware('throttle:20,1');
});

Route::prefix('v1/admin')->name('api.admin.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('web');

    Route::middleware(['web', 'auth:admin', 'admin.active'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/dashboard', [DashboardController::class, 'index']);

        Route::apiResource('rooms', RoomController::class);

        Route::get('/bookings', [AdminBookingController::class, 'index']);
        Route::post('/bookings', [AdminBookingController::class, 'store']);
        Route::get('/bookings/{booking}', [AdminBookingController::class, 'show']);
        Route::post('/bookings/{booking}/reschedule', [RescheduleController::class, 'store']);
        Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel']);

        Route::get('/room-blocks', [RoomBlockController::class, 'index']);
        Route::post('/room-blocks', [RoomBlockController::class, 'store']);
        Route::delete('/room-blocks/{roomBlock}', [RoomBlockController::class, 'destroy']);

        Route::get('/categories', [MasterDataController::class, 'categories']);
        Route::post('/categories', [MasterDataController::class, 'storeCategory']);
        Route::get('/buildings', [MasterDataController::class, 'buildings']);
        Route::post('/buildings', [MasterDataController::class, 'storeBuilding']);
        Route::get('/holidays', [MasterDataController::class, 'holidays']);
        Route::post('/holidays', [MasterDataController::class, 'storeHoliday']);

        Route::get('/reports/bookings', [ReportController::class, 'bookings']);
        Route::get('/activity-logs', [ReportController::class, 'activityLogs']);
    });
});
