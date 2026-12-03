<?php

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingSessionController;
use App\Http\Controllers\ExploreSkillController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SessionListController;
use App\Http\Controllers\SessionMaterialController;
use App\Http\Controllers\SkillOfferingController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/admin.php';

Route::permanentRedirect('/', '/landing/index.html')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:30,1,auth-login:')->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1,auth-register:')->name('register.store');
});

Route::middleware(['auth', 'auth.session'])->group(function (): void {
    Route::get('/app', [WorkspaceController::class, 'index'])->name('workspace');
    Route::prefix('app')->name('workspace.')->group(function (): void {
        Route::get('/explore', [ExploreSkillController::class, 'index'])->name('explore');
        Route::get('/explore/{skill}', [ExploreSkillController::class, 'show'])->name('explore.show');
        Route::get('/explore/{skill}/book/{slot}', [BookingController::class, 'review'])->name('explore.book');
        Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}', [BookingController::class, 'show'])->can('view', 'booking')->name('bookings.show');
        Route::prefix('/bookings/{booking}/materials')->name('materials.')->group(function (): void {
            Route::get('/{material}/download', [SessionMaterialController::class, 'download'])
                ->whereNumber('material')->can('viewMaterials', 'booking')->name('download');
            Route::middleware('throttle:20,1,session-material:')->group(function (): void {
                Route::post('/', [SessionMaterialController::class, 'store'])
                    ->can('manageMaterials', 'booking')->name('store');
                Route::patch('/{material}', [SessionMaterialController::class, 'update'])
                    ->whereNumber('material')->can('manageMaterials', 'booking')->name('update');
                Route::delete('/{material}', [SessionMaterialController::class, 'destroy'])
                    ->whereNumber('material')->can('deleteMaterials', 'booking')->name('destroy');
            });
        });
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->can('cancel', 'booking')->name('bookings.cancel');
        Route::patch('/bookings/{booking}/meeting', [BookingSessionController::class, 'meeting'])->can('teach', 'booking')->name('bookings.meeting');
        Route::post('/bookings/{booking}/start', [BookingSessionController::class, 'start'])->can('teach', 'booking')->name('bookings.start');
        Route::post('/bookings/{booking}/end', [BookingSessionController::class, 'end'])->can('teach', 'booking')->name('bookings.end');
        Route::post('/bookings/{booking}/confirm', [BookingSessionController::class, 'confirm'])->can('confirm', 'booking')->name('bookings.confirm');
        Route::get('/learning', [SessionListController::class, 'learning'])->name('learning');
        Route::get('/teaching', [SessionListController::class, 'teaching'])->name('teaching');
        Route::get('/skills', [SkillOfferingController::class, 'index'])->name('skills');
        Route::get('/skills/create', [SkillOfferingController::class, 'create'])->name('skills.create');
        Route::post('/skills', [SkillOfferingController::class, 'store'])->name('skills.store');
        Route::get('/skills/{skill}', [SkillOfferingController::class, 'show'])->can('manage', 'skill')->name('skills.show');
        Route::get('/skills/{skill}/edit', [SkillOfferingController::class, 'edit'])->can('manage', 'skill')->name('skills.edit');
        Route::patch('/skills/{skill}', [SkillOfferingController::class, 'update'])->can('manage', 'skill')->name('skills.update');
        Route::patch('/skills/{skill}/status', [SkillOfferingController::class, 'status'])->can('manage', 'skill')->name('skills.status');
        Route::delete('/skills/{skill}', [SkillOfferingController::class, 'destroy'])->can('manage', 'skill')->name('skills.destroy');
        Route::get('/media/skills/{skill}', [SkillOfferingController::class, 'cover'])->name('media.skill');
        Route::get('/availability', [AvailabilityController::class, 'index'])->name('availability');
        Route::get('/availability/create', [AvailabilityController::class, 'create'])->name('availability.create');
        Route::post('/availability', [AvailabilityController::class, 'store'])->name('availability.store');
        Route::get('/availability/{slot}/edit', [AvailabilityController::class, 'edit'])->can('manage', 'slot')->name('availability.edit');
        Route::patch('/availability/{slot}', [AvailabilityController::class, 'update'])->can('manage', 'slot')->name('availability.update');
        Route::delete('/availability/{slot}', [AvailabilityController::class, 'destroy'])->can('manage', 'slot')->name('availability.destroy');
        Route::get('/schedule', [SessionListController::class, 'schedule'])->name('schedule');
        Route::get('/wallet', [WalletController::class, 'index'])->name('wallet');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/media/avatars/{member}', [ProfileController::class, 'avatar'])->name('media.avatar');
        Route::get('/settings', [AccountSettingsController::class, 'edit'])->name('settings');
        Route::patch('/settings', [AccountSettingsController::class, 'update'])
            ->middleware('throttle:10,1,account-update:')->name('settings.update');
        Route::put('/settings/password', [AccountSettingsController::class, 'password'])
            ->middleware('throttle:5,1,password-update:')->name('settings.password');
    });
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
