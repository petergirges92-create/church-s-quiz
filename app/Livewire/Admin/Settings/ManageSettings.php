<?php

namespace App\Livewire\Admin\Settings;

use App\Services\SettingsService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class ManageSettings extends Component
{
    public int $default_question_seconds;
    public int $grace_period_seconds;
    public bool $speed_bonus_enabled;
    public string $quiz_title = '';
    public bool $maintenance_mode = false;

    public function mount(SettingsService $settings): void
    {
        $this->default_question_seconds = (int) $settings->get('default_question_seconds', config('quiz.defaults.question_seconds'));
        $this->grace_period_seconds = (int) $settings->get('grace_period_seconds', config('quiz.defaults.grace_period_seconds'));
        $this->speed_bonus_enabled = (bool) $settings->get('speed_bonus_enabled', config('quiz.defaults.speed_bonus_enabled'));
        $this->quiz_title = (string) $settings->get('quiz_title', config('app.name'));
        $this->maintenance_mode = (bool) $settings->get('maintenance_mode', false);
    }

    public function save(SettingsService $settings): void
    {
        $this->validate([
            'default_question_seconds' => ['required', 'integer', 'min:5', 'max:300'],
            'grace_period_seconds' => ['required', 'integer', 'min:0', 'max:30'],
            'quiz_title' => ['required', 'string', 'max:150'],
        ]);

        $settings->putMany([
            'default_question_seconds' => ['value' => $this->default_question_seconds, 'type' => 'int'],
            'grace_period_seconds' => ['value' => $this->grace_period_seconds, 'type' => 'int'],
            'speed_bonus_enabled' => ['value' => $this->speed_bonus_enabled ? '1' : '0', 'type' => 'bool'],
            'quiz_title' => ['value' => $this->quiz_title, 'type' => 'string'],
            'maintenance_mode' => ['value' => $this->maintenance_mode ? '1' : '0', 'type' => 'bool'],
        ]);

        session()->flash('success', 'تم حفظ الإعدادات.');
    }

    public function render()
    {
        return view('livewire.admin.settings.manage-settings');
    }
}
