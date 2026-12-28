<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Quiz;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    Quiz::query()
        ->where('is_active', true)
        ->whereDate('quiz_date', '<', today())
        ->update(['is_active' => false, 'status' => \App\Enums\QuizStatus::CLOSED->value]);
})->dailyAt('00:01')->name('close-expired-quizzes');
