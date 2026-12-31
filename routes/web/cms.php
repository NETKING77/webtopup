<?php

use App\Http\Controllers\Cms\DashboardController;
use App\Http\Controllers\Cms\HelpController;
use App\Http\Controllers\Cms\SafeLogViewerController;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => 'cms',
    'as' => 'cms.',
    'middleware' => ['auth', 'verified', 'role:superadmin|admin'],
], function () {
    // Auto redirect to dashboard
    Route::get('/', fn () => to_route('cms.dashboard'))->name('home');

    // Dashboard Route
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Support Live Chat Routes
    require 'cms/support.php';

    // Web Routes
    require 'cms/web.php';

    // PPOB Routes
    require 'cms/ppob.php';

    // Order Routes
    require 'cms/order.php';

    // Setting Routes
    require 'cms/setting.php';

    // Management Routes
    require 'cms/management.php';

    // Help & Internal SOP Routes
    Route::get('help', [HelpController::class, 'index'])->name('help.index');
    Route::put('help/internal-notes', [HelpController::class, 'updateInternalNotes'])
        ->name('help.internal-notes.update')
        ->middleware('role:superadmin');

    // Logs (read-only wrapper blocking GET-based CSRF deletion)
    Route::get('logs', SafeLogViewerController::class)->name('logs')->middleware('auth', 'role:superadmin');
});
