<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\BasecampCarouselController;
use App\Http\Controllers\Admin\BasecampGalleryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\OptionController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\ReservationOptionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\StaffAssignmentController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Admin\TrailController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\LocaleController;
use App\Http\Middleware\EnsureActiveAdministrator;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
Route::post('/locale', LocaleController::class)
    ->middleware('throttle:30,1')->name('locale.update');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
});
Route::get('/forgot-password', [PasswordController::class, 'request'])->name('password.request');
Route::post('/forgot-password', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [PasswordController::class, 'edit'])->name('password.reset');
Route::post('/reset-password', [PasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware(['auth', 'auth.session', EnsureActiveAdministrator::class])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');
    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('carousels', [BasecampCarouselController::class, 'basecamps'])->name('carousels.index');
        Route::get('basecamps/{basecamp}/carousel', [BasecampCarouselController::class, 'index'])->whereNumber('basecamp')->name('basecamps.carousel');
        Route::post('basecamps/{basecamp}/carousel-images', [BasecampCarouselController::class, 'store'])->whereNumber('basecamp')->middleware('throttle:20,1')->name('basecamps.carousel-images.store');
        Route::get('basecamps/{basecamp}/carousel-images/{photo}', [BasecampCarouselController::class, 'image'])->whereNumber(['basecamp', 'photo'])->name('basecamps.carousel-images.image');
        Route::put('basecamps/{basecamp}/carousel-images/{photo}', [BasecampCarouselController::class, 'update'])->whereNumber(['basecamp', 'photo'])->name('basecamps.carousel-images.update');
        Route::delete('basecamps/{basecamp}/carousel-images/{photo}', [BasecampCarouselController::class, 'destroy'])->whereNumber(['basecamp', 'photo'])->name('basecamps.carousel-images.destroy');
        Route::get('basecamps/{basecamp}/gallery', [BasecampGalleryController::class, 'index'])->whereNumber('basecamp')->name('basecamps.gallery');
        Route::post('basecamps/{basecamp}/photos', [BasecampGalleryController::class, 'store'])->whereNumber('basecamp')->middleware('throttle:20,1')->name('basecamps.photos.store');
        Route::get('basecamps/{basecamp}/photos/{photo}', [BasecampGalleryController::class, 'image'])->whereNumber(['basecamp', 'photo'])->name('basecamps.photos.image');
        Route::put('basecamps/{basecamp}/photos/{photo}', [BasecampGalleryController::class, 'update'])->whereNumber(['basecamp', 'photo'])->name('basecamps.photos.update');
        Route::delete('basecamps/{basecamp}/photos/{photo}', [BasecampGalleryController::class, 'destroy'])->whereNumber(['basecamp', 'photo'])->name('basecamps.photos.destroy');
        Route::get('data/{resource}', TableController::class)->middleware('throttle:120,1')->name('data');
        Route::get('options/{resource}', OptionController::class)->middleware('throttle:120,1')->name('options');
        Route::get('reservation-options/{resource}', ReservationOptionController::class)->middleware('throttle:120,1')->name('reservation-options');
        $reservationController = ReservationController::class;
        Route::get('reservations', [$reservationController, 'index'])->name('reservations.index');
        Route::get('reservations/create', [$reservationController, 'create'])->name('reservations.create');
        Route::post('reservations', [$reservationController, 'store'])->name('reservations.store');
        Route::get('reservations/{record}/edit', [$reservationController, 'edit'])->whereNumber('record')->name('reservations.edit');
        Route::get('reservations/{record}', [$reservationController, 'show'])->whereNumber('record')->name('reservations.show');
        Route::put('reservations/{record}', [$reservationController, 'update'])->whereNumber('record')->name('reservations.update');
        Route::get('reservations/{record}/transition/{action}', [$reservationController, 'transitionForm'])->whereNumber('record')->whereIn('action', ['confirm', 'cancel'])->name('reservations.transition-form');
        Route::post('reservations/{record}/{action}', [$reservationController, 'transition'])->whereNumber('record')->whereIn('action', ['confirm', 'cancel'])->name('reservations.transition');
        Route::get('check-ins/create', [AttendanceController::class, 'create'])->name('check-ins.create');
        Route::post('check-ins', [AttendanceController::class, 'store'])->middleware('throttle:60,1')->name('check-ins.store');
        Route::get('reservations/{record}/checkout', [AttendanceController::class, 'checkoutForm'])->whereNumber('record')->name('reservations.checkout-form');
        Route::post('reservations/{record}/checkout', [AttendanceController::class, 'checkout'])->whereNumber('record')->name('reservations.checkout');
        Route::get('trails/{record}/gpx', [TrailController::class, 'gpx'])->whereNumber('record')->name('trails.gpx');
        foreach (['trails', 'trail_quotas', 'trail_closures'] as $resource) {
            $controller = TrailController::class;
            Route::get($resource, [$controller, 'index'])->defaults('resource', $resource)->name($resource.'.index');
            Route::get($resource.'/create', [$controller, 'create'])->defaults('resource', $resource)->name($resource.'.create');
            Route::post($resource, [$controller, 'store'])->defaults('resource', $resource)->name($resource.'.store');
            Route::get($resource.'/{record}/edit', [$controller, 'edit'])->whereNumber('record')->defaults('resource', $resource)->name($resource.'.edit');
            Route::get($resource.'/{record}', [$controller, 'show'])->whereNumber('record')->defaults('resource', $resource)->name($resource.'.show');
            Route::put($resource.'/{record}', [$controller, 'update'])->whereNumber('record')->defaults('resource', $resource)->name($resource.'.update');
            if ($resource === 'trails') {
                Route::patch($resource.'/{record}/status', [$controller, 'status'])->whereNumber('record')->defaults('resource', $resource)->name($resource.'.status');
            }
        }
        foreach (['mountains', 'basecamps'] as $resource) {
            $controller = MasterDataController::class;
            Route::get($resource, [$controller, 'index'])->defaults('resource', $resource)->name($resource.'.index');
            Route::get($resource.'/create', [$controller, 'create'])->defaults('resource', $resource)->name($resource.'.create');
            Route::post($resource, [$controller, 'store'])->defaults('resource', $resource)->name($resource.'.store');
            Route::get($resource.'/{record}/edit', [$controller, 'edit'])->whereNumber('record')->defaults('resource', $resource)->name($resource.'.edit');
            Route::get($resource.'/{record}', [$controller, 'show'])->whereNumber('record')->defaults('resource', $resource)->name($resource.'.show');
            Route::put($resource.'/{record}', [$controller, 'update'])->whereNumber('record')->defaults('resource', $resource)->name($resource.'.update');
            Route::patch($resource.'/{record}/status', [$controller, 'status'])->whereNumber('record')->defaults('resource', $resource)->name($resource.'.status');
        }
        Route::get('users', [UserController::class, 'index'])->middleware('can:users.view')->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->middleware('can:users.create')->name('users.create');
        Route::post('users', [UserController::class, 'store'])->middleware('can:users.create')->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('can:update,user')->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->middleware('can:update,user')->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('can:delete,user')->name('users.destroy');
        Route::get('roles', [RoleController::class, 'index'])->middleware('can:roles.view')->name('roles.index');
        Route::get('roles/create', [RoleController::class, 'create'])->middleware('can:create,App\\Models\\Role')->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])->middleware('can:create,App\\Models\\Role')->name('roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->middleware('can:update,role')->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('can:update,role')->name('roles.update');
        Route::get('permissions', [PermissionController::class, 'index'])->middleware('can:permissions.view')->name('permissions.index');
        Route::get('staff-assignments', [StaffAssignmentController::class, 'index'])->middleware('can:basecamp_staff.view')->name('staff-assignments.index');
        Route::post('staff-assignments', [StaffAssignmentController::class, 'store'])->middleware('can:basecamp_staff.assign')->name('staff-assignments.store');
        Route::delete('staff-assignments/{type}/{assignment}', [StaffAssignmentController::class, 'destroy'])->middleware('can:basecamp_staff.revoke')->name('staff-assignments.destroy');
    });
});
