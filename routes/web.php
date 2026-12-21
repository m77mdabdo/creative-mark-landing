<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\LeadAdminController;
use App\Http\Controllers\Admin\RepController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

// Public pages carry no session or cookies, so a server/CDN cache can serve them without PHP.
// The form asks for its CSRF token (/leads/token) only when someone starts filling it.
$stateless = [
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
];
Route::get('/', [LandingController::class, 'show'])->withoutMiddleware($stateless)->name('landing');
Route::get('/en', [LandingController::class, 'showEn'])->withoutMiddleware($stateless)->name('landing.en');
Route::get('/v2/{lang?}', [LandingController::class, 'legacyPreview'])->whereIn('lang', ['en'])->withoutMiddleware($stateless);
Route::get('/activity', [LandingController::class, 'activity'])->withoutMiddleware($stateless)->middleware('throttle:60,1')->name('landing.activity');
Route::get('/privacy', [LandingController::class, 'privacy'])->withoutMiddleware($stateless)->name('privacy');
Route::get('/en/privacy', [LandingController::class, 'privacyEn'])->withoutMiddleware($stateless)->name('privacy.en');
Route::get('/robots.txt', [LandingController::class, 'robots'])->withoutMiddleware($stateless);
Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->withoutMiddleware($stateless);
Route::post('/leads', [LeadController::class, 'store'])->middleware('throttle:leads')->name('leads.store');
Route::get('/leads/token', [LeadController::class, 'token'])->middleware('throttle:leads-token')->name('leads.token');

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
        Route::get('stats', [LeadAdminController::class, 'stats'])->name('stats');
        Route::patch('leads/{lead}', [LeadAdminController::class, 'update'])->name('leads.update');
        Route::get('reps', [RepController::class, 'index'])->name('reps.index');
        Route::post('reps', [RepController::class, 'store'])->name('reps.store');
        Route::patch('reps/{rep}', [RepController::class, 'update'])->name('reps.update');
        Route::get('pixels', [SettingsController::class, 'pixels'])->name('pixels');
        Route::put('pixels', [SettingsController::class, 'savePixels'])->name('pixels.save');
    });
});
