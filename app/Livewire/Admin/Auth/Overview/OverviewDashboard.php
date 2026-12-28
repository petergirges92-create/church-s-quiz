<?php

namespace App\Livewire\Admin\Overview;

use App\Enums\AttemptStatus;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class OverviewDashboard extends Component
{
    public ?Quiz $todaysQuiz = null;
    public int $playersToday = 0;
    public float $averageScore = 0;
    public float $completionRate = 0;
    public ?QuizAttempt $topScorer = null;

    public function mount(): void
    {
        $this->todaysQuiz = Quiz::query()->whereDate('quiz_date', today())->first();

        if (! $this->todaysQuiz) {
            return;
        }

        $totalStarted = QuizAttempt::query()->where('quiz_id', $this->todaysQuiz->id)->count();

        $completed = QuizAttempt::query()
            ->where('quiz_id', $this->todaysQuiz->id)
            ->where('status', AttemptStatus::COMPLETED->value);

        $this->playersToday = $totalStarted;
        $this->averageScore = round((float) $completed->clone()->avg('score'), 1);
        $this->completionRate = $totalStarted > 0
            ? round(($completed->clone()->count() / $totalStarted) * 100, 1)
            : 0;

        $this->topScorer = $completed->clone()
            ->orderByDesc('score')
            ->orderBy('total_time_ms')
            ->first();
    }

    public function render()
    {
        return view('livewire.admin.overview.overview-dashboard');
    }
}
