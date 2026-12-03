<?php

use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\MonitorController;
use App\Http\Controllers\Admin\OverviewController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth', 'auth.session', 'can:access-admin'])->group(function (): void {
    Route::get('/', OverviewController::class)->name('overview');
    Route::get('/users', [MonitorController::class, 'users'])->name('users.index');
    Route::get('/users/{user}', [MonitorController::class, 'user'])->name('users.show');

    Route::get('/categories', [CatalogController::class, 'categories'])->name('categories.index');
    Route::get('/categories/create', [CatalogController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CatalogController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}', [CatalogController::class, 'category'])->name('categories.show');
    Route::get('/categories/{category}/edit', [CatalogController::class, 'edit'])->name('categories.edit');
    Route::patch('/categories/{category}', [CatalogController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CatalogController::class, 'destroy'])->name('categories.destroy');

    Route::get('/offerings', [CatalogController::class, 'offerings'])->name('offerings.index');
    Route::get('/offerings/{skill}', [CatalogController::class, 'offering'])->name('offerings.show');
    Route::patch('/offerings/{skill}/deactivate', [CatalogController::class, 'deactivate'])->name('offerings.deactivate');

    Route::get('/bookings', [MonitorController::class, 'bookings'])->name('bookings.index');
    Route::get('/bookings/{booking}', [MonitorController::class, 'booking'])->name('bookings.show');
    Route::get('/credits', [MonitorController::class, 'credits'])->name('credits.index');
    Route::get('/credits/integrity', [MonitorController::class, 'integrity'])->name('credits.integrity');
    Route::get('/storage', [MonitorController::class, 'storage'])->name('storage.index');
});
