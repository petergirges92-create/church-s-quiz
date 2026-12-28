<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    private const CACHE_KEY = 'app_settings_all';
    private const CACHE_TTL_SECONDS = 3600;

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            return Setting::query()->get()->mapWithKeys(function (Setting $setting) {
                return [$setting->key => $setting->cast_value];
            })->toArray();
        });
    }

    public function put(string $key, mixed $value, string $type = 'string'): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value, 'type' => $type]
        );

        $this->flush();
    }

    public function putMany(array $items): void
    {
        foreach ($items as $key => $item) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => (string) $item['value'], 'type' => $item['type'] ?? 'string']
            );
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
