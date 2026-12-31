<?php

namespace App\Rules;

use App\Services\TurnstileService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TurnstileRule implements ValidationRule
{
    public bool $implicit = true;

    public function __construct(
        protected ?string $expectedAction = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $service = app(TurnstileService::class);

        if (! $service->isEnabled()) {
            return;
        }

        $token = is_string($value) ? $value : null;

        if (! $service->verify($token, request()->ip(), $this->expectedAction)) {
            $fail('Verifikasi keamanan Cloudflare Turnstile gagal. Silakan coba lagi.');
        }
    }
}
