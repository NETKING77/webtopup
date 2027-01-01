<?php

namespace App\Services;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EmailVerificationOtpService
{
    public const EXPIRE_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    /**
     * Generate and persist a hashed 6-digit OTP for email verification.
     */
    public function issue(User $user): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailVerificationOtp::updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::EXPIRE_MINUTES),
            ],
        );

        return $code;
    }

    /**
     * Verify a submitted 6-digit OTP and mark the user's email as verified.
     *
     * @throws ValidationException
     */
    public function verify(User $user, string $code): void
    {
        $status = DB::transaction(function () use ($user, $code): string {
            $record = EmailVerificationOtp::where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if (! $record || $record->expires_at->isPast()) {
                $record?->delete();

                return 'expired';
            }

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                $record->delete();

                return 'locked';
            }

            if (! Hash::check($code, $record->code_hash)) {
                $nextAttempts = $record->attempts + 1;

                if ($nextAttempts >= self::MAX_ATTEMPTS) {
                    $record->delete();

                    return 'locked';
                }

                $record->update(['attempts' => $nextAttempts]);

                return 'invalid';
            }

            $record->delete();

            return 'valid';
        });

        if ($status === 'expired') {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP sudah kedaluwarsa atau belum tersedia. Silakan kirim ulang kode OTP.',
            ]);
        }

        if ($status === 'locked') {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan salah. Silakan kirim ulang kode OTP baru.',
            ]);
        }

        if ($status === 'invalid') {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP tidak valid. Silakan periksa kembali email Anda.',
            ]);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        HandleInertiaRequests::forgetUserAuthCache($user->getKey());
    }
}
