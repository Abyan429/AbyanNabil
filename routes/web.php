<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\CheckOutController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\FileDownloadController;
use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PurposeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\RoomTypeController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VisitorController;
use App\Http\Controllers\Admin\VisitorMonitoringController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\VisitorCheckoutController;
use App\Http\Controllers\Public\VisitorPassController;
use App\Http\Controllers\Public\VisitorRegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');

Route::prefix('visit')->group(function (): void {
    Route::get('/', [VisitorRegistrationController::class, 'create'])->name('visitors.register');
    Route::post('/', [VisitorRegistrationController::class, 'store'])
        ->middleware('throttle:visitor-registration')
        ->name('visitors.register.store');
    Route::get('/checkout', [VisitorCheckoutController::class, 'create'])->name('visitors.checkout');
    Route::post('/checkout', [VisitorCheckoutController::class, 'store'])
        ->middleware('throttle:visit-verification')
        ->name('visitors.checkout.store');
    Route::get('/{token}', [VisitorPassController::class, 'show'])->name('visitors.pass');
    Route::get('/{token}/print', [VisitorPassController::class, 'print'])->name('visitors.pass.print');
});

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
Route::post('/logout', LogoutController::class)->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

    Route::prefix('portal')->name('portal.')->group(function (): void {
        Route::get('/', [PortalController::class, 'index'])->name('index');
        Route::get('/reservations', [PortalController::class, 'reservations'])->name('reservations');
        Route::get('/reservations/{reservation}', [PortalController::class, 'showReservation'])->name('reservations.show');
        Route::post('/reservations/{reservation}/check-in', [PortalController::class, 'checkIn'])->name('reservations.check-in');
        Route::post('/reservations/{reservation}/check-out', [PortalController::class, 'checkOut'])->name('reservations.check-out');
    });

    Route::middleware('role:super_admin,admin,receptionist,security')->group(function (): void {
        Route::get('/monitoring', [VisitorMonitoringController::class, 'index'])->name('admin.monitoring');
        Route::get('/security', [SecurityController::class, 'index'])->name('admin.security.index');
        Route::post('/security/verify', [SecurityController::class, 'verify'])
            ->middleware('throttle:visit-verification')
            ->name('admin.security.verify');

        Route::resource('admin/visitors', VisitorController::class)->names('admin.visitors');
        Route::post('admin/visitors/{visitor}/check-in', [VisitorController::class, 'checkIn'])->name('admin.visitors.check-in');
        Route::post('admin/visitors/{visitor}/check-out', [VisitorController::class, 'checkOut'])->name('admin.visitors.check-out');

        Route::resource('admin/guests', GuestController::class)->names('admin.guests');
        Route::resource('admin/rooms', RoomController::class)->names('admin.rooms');
        Route::resource('admin/room-types', RoomTypeController::class)->names('admin.room-types')->except(['show']);
        Route::resource('admin/facilities', FacilityController::class)->names('admin.facilities')->except(['show']);
        Route::resource('admin/reservations', ReservationController::class)->names('admin.reservations');
        Route::post('admin/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('admin.reservations.cancel');

        Route::get('admin/check-ins', [CheckInController::class, 'index'])->name('admin.check-ins.index');
        Route::get('admin/check-ins/{reservation}/create', [CheckInController::class, 'create'])->name('admin.check-ins.create');
        Route::post('admin/check-ins', [CheckInController::class, 'store'])->name('admin.check-ins.store');
        Route::get('admin/check-ins/{checkIn}', [CheckInController::class, 'show'])->name('admin.check-ins.show');

        Route::get('admin/check-outs', [CheckOutController::class, 'index'])->name('admin.check-outs.index');
        Route::get('admin/check-outs/{reservation}/create', [CheckOutController::class, 'create'])->name('admin.check-outs.create');
        Route::post('admin/check-outs', [CheckOutController::class, 'store'])->name('admin.check-outs.store');
        Route::get('admin/check-outs/{checkOut}', [CheckOutController::class, 'show'])->name('admin.check-outs.show');

        Route::get('admin/reports/visitors', [ReportController::class, 'visitors'])->name('admin.reports.visitors');
        Route::get('admin/reports/guests', [ReportController::class, 'guests'])->name('admin.reports.guests');
        Route::get('admin/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');

        Route::get('admin/notifications', [NotificationController::class, 'index'])->name('admin.notifications.index');
        Route::get('admin/files/{path}', FileDownloadController::class)
            ->where('path', '.*')
            ->name('admin.files.download');
    });

    Route::middleware('role:super_admin,admin')->group(function (): void {
        Route::resource('admin/users', UserController::class)->names('admin.users');
        Route::resource('admin/purposes', PurposeController::class)->names('admin.purposes')->except(['show']);
        Route::get('admin/activity-logs', [ActivityLogController::class, 'index'])->name('admin.activity-logs.index');
    });

    Route::middleware('role:super_admin')->group(function (): void {
        Route::get('admin/settings', [SettingController::class, 'index'])->name('admin.settings.index');
        Route::post('admin/settings', [SettingController::class, 'store'])->name('admin.settings.store');
        Route::delete('admin/settings/{setting}', [SettingController::class, 'destroy'])->name('admin.settings.destroy');
    });
});
