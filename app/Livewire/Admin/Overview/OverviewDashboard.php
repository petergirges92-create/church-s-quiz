<?php

namespace App\Livewire\Admin\Overview;

use App\Enums\AttemptStatus;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class OverviewDashboard extends Component
{
    public Collection $todaysQuizzes;
    public int $playersToday = 0;
    public float $averageScore = 0;
    public float $completionRate = 0;
    public ?QuizAttempt $topScorer = null;

    public function mount(): void
    {
        $this->computeStats();
    }

    // ADD: called by wire:poll every 3 seconds so the admin watches
    // live numbers update while players are taking the quiz.
    public function poll(): void
    {
        $this->computeStats();
    }

    private function computeStats(): void
    {
        $this->todaysQuizzes = Quiz::query()->whereDate('quiz_date', today())->get();

        if ($this->todaysQuizzes->isEmpty()) {
            $this->playersToday = 0;
            $this->averageScore = 0;
            $this->completionRate = 0;
            $this->topScorer = null;
            return;
        }

        $quizIds = $this->todaysQuizzes->pluck('id');

        $totalStarted = QuizAttempt::query()->whereIn('quiz_id', $quizIds)->count();

        $completed = QuizAttempt::query()
            ->whereIn('quiz_id', $quizIds)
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
