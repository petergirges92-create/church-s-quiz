<?php

namespace App\Livewire\Public;

use App\Models\Quiz;
use App\Services\DeviceFingerprintService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Home extends Component
{
    public string $playerName = '';
    public Collection $todaysQuizzes;
    public array $playedAttempts = [];

    public function mount(): void
    {
        $this->loadQuizzes();
    }

    // ADD: called by wire:poll every 3 seconds so a newly activated quiz,
    // or newly added questions, appear without the user refreshing.
    public function poll(): void
    {
        $this->loadQuizzes();
    }

    private function loadQuizzes(): void
    {
        $this->todaysQuizzes = Quiz::query()
            ->whereDate('quiz_date', today())
            ->where('is_active', true)
            ->withCount('questions')
            ->with(['prizes' => fn ($q) => $q->orderBy('rank_from')])
            ->orderBy('id')
            ->get();

        $this->playedAttempts = [];

        if ($this->todaysQuizzes->isEmpty()) {
            return;
        }

        $deviceTokenCookie = request()->cookie(config('quiz.device_token.cookie_name'));

        if ($deviceTokenCookie) {
            $hash = hash_hmac(
                'sha256',
                $deviceTokenCookie,
                (string) config('quiz.device_token.secret')
            );

            foreach ($this->todaysQuizzes as $quiz) {
                $attempt = $quiz->attempts()->where('device_token_hash', $hash)->first();

                if ($attempt) {
                    $this->playedAttempts[$quiz->id] = $attempt;
                }
            }
        }
    }

    public function startQuiz(int $quizId): void
    {
        $this->validate([
            'playerName' => ['required', 'string', 'min:2', 'max:60'],
        ]);

        $quiz = $this->todaysQuizzes->firstWhere('id', $quizId);

        if (! $quiz || $quiz->questions_count === 0) {
            return;
        }

        if (isset($this->playedAttempts[$quiz->id])) {
            return;
        }

        session(['pending_player_name' => $this->playerName]);

        $this->redirectRoute('quiz.play', ['quiz' => $quiz->id], navigate: true);
    }

    public function render()
    {
        return view('livewire.public.home');
    }
}
