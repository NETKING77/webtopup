<?php

namespace App\Actions\Cms\Help;

use App\Models\Setting\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class SaveHelpInternalNotesAction
{
    /**
     * Persist internal support contact and team SOP notes inside settings JSON.
     *
     * @param  array{
     *     pic_name?: ?string,
     *     pic_role?: ?string,
     *     pic_phone?: ?string,
     *     pic_email?: ?string,
     *     operational_hours?: ?string,
     *     team_notes?: ?string,
     * }  $data
     * @return array{
     *     pic_name: string,
     *     pic_role: string,
     *     pic_phone: string,
     *     pic_email: string,
     *     operational_hours: string,
     *     team_notes: string,
     *     updated_at: string,
     *     updated_by: ?string,
     * }
     */
    public function handle(array $data, ?User $user = null): array
    {
        $adminHelp = [
            'pic_name' => trim((string) ($data['pic_name'] ?? '')),
            'pic_role' => trim((string) ($data['pic_role'] ?? '')),
            'pic_phone' => trim((string) ($data['pic_phone'] ?? '')),
            'pic_email' => trim((string) ($data['pic_email'] ?? '')),
            'operational_hours' => trim((string) ($data['operational_hours'] ?? '')),
            'team_notes' => trim((string) ($data['team_notes'] ?? '')),
            'updated_at' => now()->toIso8601String(),
            'updated_by' => $user?->name,
        ];

        $setting = Setting::first();

        if (! $setting) {
            Setting::create([
                'value' => [
                    'admin_help' => $adminHelp,
                ],
            ]);
        } else {
            $setting->update([
                'value' => [
                    ...($setting->value ?? []),
                    'admin_help' => $adminHelp,
                ],
            ]);
        }

        Cache::forget('global:settings');

        if (app()->bound('request')) {
            request()->attributes->remove('_global_settings');
        }

        return $adminHelp;
    }
}
