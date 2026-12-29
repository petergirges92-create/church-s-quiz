<?php

namespace App\Livewire\Public;

use App\Enums\AttemptStatus;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\QuizEngineService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

#[Layout('layouts.app')]
class QuizPlay extends Component
{
    public Quiz $quiz;
    #[Locked]
    public ?int $attemptId = null;

    #[Locked]
    public ?array $currentQuestion = null;

    public bool $needsFingerprint = true;
    public bool $quizFinished = false;

    public function mount(Quiz $quiz): void
    {
        $this->quiz = $quiz;

        if (! $quiz->is_active) {
            abort(404);
        }

        if (! $quiz->quiz_date->isToday()) {
            abort(404);
        }

        // FIX: a quiz with zero questions should never be openable directly either.
        if ($quiz->questions()->count() === 0) {
            abort(404, 'هذا الاختبار لم تتم إضافة أسئلة له بعد.');
        }

        if (session()->has('attempt_id_for_quiz_' . $quiz->id)) {
            $this->attemptId = session('attempt_id_for_quiz_' . $quiz->id);
            $this->needsFingerprint = false;
            $this->loadCurrentQuestion();
        }
    }

    public function initializeAttempt(string $clientFingerprint, QuizEngineService $engine): void
    {
        if (! $this->needsFingerprint) {
            return;
        }

        // The first response may have been lost on a slow network.
        if ($id = session('attempt_id_for_quiz_' . $this->quiz->id)) {
            $this->attemptId = $id;
            $this->needsFingerprint = false;
            $this->loadCurrentQuestion();
            return;
        }

        $playerName = session('pending_player_name');

        if (! $playerName) {
            $this->redirectRoute('home', navigate: true);
            return;
        }

        $attempt = $engine->startAttempt($this->quiz, $playerName, request(), $clientFingerprint);

        $this->attemptId = $attempt->id;
        $this->needsFingerprint = false;

        session(['attempt_id_for_quiz_' . $this->quiz->id => $attempt->id]);
        session()->forget('pending_player_name');

        $this->loadCurrentQuestion();
    }

    private function loadCurrentQuestion(): void
    {
        $engine = app(QuizEngineService::class);
        $attempt = $this->getAttempt();

        if (! $attempt || $attempt->status !== AttemptStatus::IN_PROGRESS) {
            $this->quizFinished = true;
            $this->currentQuestion = null;
            return;
        }

        $payload = $engine->getNextQuestionPayload($attempt);

        if ($payload === null) {
            $engine->completeAttempt($attempt);
            $this->quizFinished = true;
            $this->currentQuestion = null;
            return;
        }

        $this->currentQuestion = $payload;
    }

    #[Renderless]
    public function saveSelection(int $questionId, int $optionId, QuizEngineService $engine): bool
    {
        $attempt = $this->getAttempt();

        return $attempt !== null && $engine->saveSelection($attempt, $questionId, $optionId);
    }

    // Safe to repeat: a retry for an earlier question changes nothing.
    public function submitAnswer(int $questionId, ?int $selectedOptionId, QuizEngineService $engine): void
    {
        if (($this->currentQuestion['question_id'] ?? null) !== $questionId) {
            return;
        }

        $attempt = $this->getAttempt();

        if ($attempt) {
            $engine->submitAnswer($attempt, $questionId, ['option_id' => $selectedOptionId]);
        }

        $this->loadCurrentQuestion();
    }

    private function getAttempt(): ?QuizAttempt
    {
        if (! $this->attemptId) {
            return null;
        }

        return QuizAttempt::find($this->attemptId);
    }

    public function render()
    {
        return view('livewire.public.quiz-play');
    }
}
