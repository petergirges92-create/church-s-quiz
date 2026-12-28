<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['key' => 'quiz_title', 'value' => config('app.name', 'Church Quiz'), 'type' => 'string'],
            ['key' => 'default_question_seconds', 'value' => (string) config('quiz.defaults.question_seconds'), 'type' => 'int'],
            ['key' => 'grace_period_seconds', 'value' => (string) config('quiz.defaults.grace_period_seconds'), 'type' => 'int'],
            ['key' => 'speed_bonus_enabled', 'value' => config('quiz.defaults.speed_bonus_enabled') ? '1' : '0', 'type' => 'bool'],
            ['key' => 'maintenance_mode', 'value' => '0', 'type' => 'bool'],
        ];

        foreach ($defaults as $setting) {
            Setting::query()->updateOrCreate(['key' => $setting['key']], $setting);
        }

        $this->command->info('Default settings seeded.');
    }
}
