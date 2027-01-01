<?php

use App\Http\Controllers\Auth\EmailVerificationOtpController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Main\AiSupportController;
use App\Http\Controllers\Main\BrandController;
use App\Http\Controllers\Main\CheckGameAccountController;
use App\Http\Controllers\Main\ContentController;
use App\Http\Controllers\Main\HomeController;
use App\Http\Controllers\Main\LegacyStorefrontRedirectController;
use App\Http\Controllers\Main\PasswordController;
use App\Http\Controllers\Main\ProfileController;
use App\Http\Controllers\Main\TransactionController;
use Illuminate\Support\Facades\Route;

// Public storefront routes under /id-id prefix
Route::prefix('id-id')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/privacy-policy', [ContentController::class, 'privacyPolicy'])->name('privacy-policy');
    Route::get('/terms', [ContentController::class, 'terms'])->name('terms');
    Route::get('/brand/{brand}', [BrandController::class, 'show'])->name('product.show');

    Route::get('/transaction/{order}', [TransactionController::class, 'show'])->name('transaction.show')->middleware(['signed', 'throttle:60,1']);
    Route::get('/transaction/{order}/proof', [TransactionController::class, 'proof'])->name('transaction.proof')->middleware('throttle:60,1');
    Route::get('/transaction', [TransactionController::class, 'check'])->name('transaction.check')->middleware('throttle:30,1');
    Route::put('/transaction/{order}', [TransactionController::class, 'update'])->name('transaction.update')->middleware(['signed', 'throttle:30,1']);

    Route::get('/profile', [ProfileController::class, 'index'])->name('main.profile.index')->middleware('auth');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('main.profile.update')->middleware(['auth', 'throttle:15,1']);
    Route::patch('/password', [PasswordController::class, 'update'])->name('main.password.update')->middleware(['auth', 'throttle:6,1']);
});

// Legacy non-prefixed storefront redirects & signed transaction compatibility
Route::get('/', [LegacyStorefrontRedirectController::class, 'home']);
Route::get('/privacy-policy', [LegacyStorefrontRedirectController::class, 'privacyPolicy']);
Route::get('/terms', [LegacyStorefrontRedirectController::class, 'terms']);
Route::get('/brand/{brand}', [LegacyStorefrontRedirectController::class, 'brand']);
Route::get('/transaction', [LegacyStorefrontRedirectController::class, 'transactionCheck']);
Route::get('/transaction/{order}', [LegacyStorefrontRedirectController::class, 'transactionShow'])->name('legacy.transaction.show')->middleware(['signed', 'throttle:60,1']);
Route::get('/transaction/{order}/proof', [LegacyStorefrontRedirectController::class, 'transactionProof'])->name('legacy.transaction.proof')->middleware('throttle:60,1');
Route::put('/transaction/{order}', [LegacyStorefrontRedirectController::class, 'transactionUpdate'])->name('legacy.transaction.update')->middleware(['signed', 'throttle:30,1']);
Route::get('/profile', [LegacyStorefrontRedirectController::class, 'profile']);

// Storefront XHR & action endpoints
Route::get('/brands/search', [BrandController::class, 'search'])->name('brands.search')->middleware('throttle:60,1');
Route::post('/checkout', [TransactionController::class, 'store'])->name('checkout.store')->middleware('throttle:20,1');
Route::post('/check-game-account', [CheckGameAccountController::class, 'check'])->name('check-game-account')->middleware('throttle:30,1');
Route::post('/check-voucher', [TransactionController::class, 'checkVoucher'])->name('check-voucher')->middleware('throttle:30,1');
Route::get('/ai-support/session', [AiSupportController::class, 'session'])->name('ai-support.session')->middleware('throttle:60,1');
Route::post('/ai-support/chat', [AiSupportController::class, 'chat'])->name('ai-support.chat')->middleware('throttle:30,1');
Route::post('/ai-support/escalate', [AiSupportController::class, 'escalate'])->name('ai-support.escalate')->middleware('throttle:15,1');
Route::post('/ai-support/reset', [AiSupportController::class, 'reset'])->name('ai-support.reset')->middleware('throttle:20,1');

// Google OAuth
Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect')->middleware(['guest', 'throttle:20,1']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback')->middleware(['guest', 'throttle:20,1']);

// Email Verification OTP
Route::post('/email/verify-otp', [EmailVerificationOtpController::class, 'verify'])->name('verification.otp.verify')->middleware(['auth', 'throttle:6,1']);

// After login
Route::get('/after-login', function () {
    $user = auth()->user();

    if (! $user->hasVerifiedEmail()) {
        return to_route('verification.notice');
    }

    if ($user->hasRole(['superadmin', 'admin'])) {
        return to_route('cms.dashboard');
    }

    return to_route('home');
})->name('after-login')->middleware('auth');
