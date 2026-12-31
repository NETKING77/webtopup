<?php

namespace App\Actions\Cms\Management\User;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdateUserPasswordAction
{
    /**
     * Handle the action.
     */
    public function handle(User $user, array $data): bool
    {
        $updated = $user->update([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ]);

        if ($updated) {
            $user->tokens()->delete();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }
        }

        return $updated;
    }
}
