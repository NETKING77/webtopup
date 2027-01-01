<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyEmailOtpRequest;
use App\Services\EmailVerificationOtpService;
use Illuminate\Http\RedirectResponse;

class EmailVerificationOtpController extends Controller
{
    public function __construct(
        public readonly EmailVerificationOtpService $otpService,
    ) {}

    public function verify(VerifyEmailOtpRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('after-login', absolute: false).'?verified=1');
        }

        $this->otpService->verify($user, (string) $request->validated('code'));

        return redirect()->intended(route('after-login', absolute: false).'?verified=1');
    }
}
