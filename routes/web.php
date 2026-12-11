<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\LeadAdminController;
use App\Http\Controllers\Admin\RepController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'show'])->name('landing');
Route::get('/privacy', [LandingController::class, 'privacy'])->name('privacy');
Route::post('/leads', [LeadController::class, 'store'])->middleware('throttle:leads')->name('leads.store');
Route::get('/leads/token', [LeadController::class, 'token'])->middleware('throttle:30,1')->name('leads.token');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->middleware('throttle:login');
    });

    Route::middleware(['auth', 'can:manage-leads'])->group(function () {
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/', fn () => redirect()->route('admin.leads.index'));
        Route::get('leads', [LeadAdminController::class, 'index'])->name('leads.index');
        Route::get('leads/export', [LeadAdminController::class, 'export'])->middleware('throttle:6,1')->name('leads.export');
        Route::patch('leads/{lead}', [LeadAdminController::class, 'update'])->name('leads.update');
        Route::get('reps', [RepController::class, 'index'])->name('reps.index');
        Route::post('reps', [RepController::class, 'store'])->name('reps.store');
        Route::patch('reps/{rep}', [RepController::class, 'update'])->name('reps.update');
    });
});
