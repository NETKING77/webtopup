<?php

namespace App\Actions\Cms\Setting\Setting;

use App\Models\Setting\Setting;
use App\Traits\WithSaveFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

class SaveSettingAction
{
    use WithSaveFile;

    /**
     * Setting keys that represent uploaded image paths and their filename prefixes.
     *
     * @var array<string, string>
     */
    private const IMAGE_FIELDS = [
        'manual_transfer_bank_logo' => 'transfer_bank_logo_',
        'logo' => 'logo_',
        'icon' => 'icon_',
        'favicon' => 'favicon_',
        'footer_logo' => 'footer_logo_',
        'maintenance_image' => 'maintenance_image_',
    ];

    /**
     * Handle the action.
     */
    public function handle(array $data): bool
    {
        $incoming = $data['value'] ?? [];

        foreach (self::IMAGE_FIELDS as $field => $prefix) {
            if (! array_key_exists($field, $incoming)) {
                continue;
            }

            $value = $incoming[$field];

            if ($value instanceof UploadedFile) {
                $file = $this->saveFile(
                    file: $value,
                    base_file_name: $prefix.time(),
                );
                $incoming[$field] = '/storage/'.$file;
            } elseif ($value === null || $value === '') {
                unset($incoming[$field]);
            }
        }

        $setting = Setting::first();

        if (! $setting) {
            Setting::create(['value' => $incoming]);
            Cache::forget('global:settings');

            return true;
        }

        $updated = $setting->update([
            'value' => [
                ...($setting->value ?? []),
                ...$incoming,
            ],
        ]);

        Cache::forget('global:settings');

        return $updated;
    }
}
