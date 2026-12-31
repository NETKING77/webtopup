<?php

namespace App\Actions\Cms\Management\User;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;

class UpdateUserAction
{
    /**
     * Handle the action.
     */
    public function handle(User $user, array $data): bool
    {
        $updated = $user->update($data);

        if (isset($data['role'])) {
            $user->syncRoles([$data['role']]);
        }

        HandleInertiaRequests::forgetUserAuthCache($user->id);

        return $updated;
    }
}
