<?php

namespace App\Services;

use App\Enums\AttemptStatus;
use App\Models\AttemptAnswer;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\Evaluators\QuestionEvaluatorFactory;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class QuizEngineService
{
    // Extra time for a slow network to deliver the final request.
    private const NETWORK_ALLOWANCE_MS = 15000;

    // Share of the points a correct answer keeps at the last moment.
    private const MIN_SPEED_SHARE = 0.5;

    public function __construct(
        private DeviceFingerprintService $deviceFingerprintService,
        private SettingsService $settingsService,
    ) {
    }

    public function startAttempt(Quiz $quiz, string $playerName, Request $request, string $clientFingerprint): QuizAttempt
    {
        [$deviceToken, $isNewToken] = $this->deviceFingerprintService->resolveDeviceToken($request);
        $hashes = $this->deviceFingerprintService->buildHashes($request, $deviceToken, $clientFingerprint);

        $lockKey = "quiz:{$quiz->id}:start:{$hashes['fingerprint_hash']}";

        try {
            $attempt = Cache::lock($lockKey, 10)->block(5, function () use ($quiz, $playerName, $hashes) {
                $existing = QuizAttempt::query()
                    ->where('quiz_id', $quiz->id)
                    ->where('fingerprint_hash', $hashes['fingerprint_hash'])
                    ->first();

                if ($existing) {
                    return $existing;
                }

                try {
                    return QuizAttempt::create([
                        'quiz_id' => $quiz->id,
                        'player_name' => $playerName,
                        'device_token_hash' => $hashes['device_token_hash'],
                        'fingerprint_hash' => $hashes['fingerprint_hash'],
                        'ip_hash' => $hashes['ip_hash'],
                        'user_agent_hash' => $hashes['user_agent_hash'],
                        'status' => AttemptStatus::IN_PROGRESS->value,
                        'started_at' => now(),
                    ]);
                } catch (\Illuminate\Database\QueryException $e) {
                    return QuizAttempt::query()
                        ->where('quiz_id', $quiz->id)
                        ->where('fingerprint_hash', $hashes['fingerprint_hash'])
                        ->firstOrFail();
                }
            });
        } catch (LockTimeoutException $e) {
            throw ValidationException::withMessages([
                'player_name' => 'النظام مشغول حاليًا، يرجى المحاولة مرة أخرى خلال لحظات.',
            ]);
        }

        $this->deviceFingerprintService->attachCookie($deviceToken);

        return $attempt;
    }

    public function getNextQuestionPayload(QuizAttempt $attempt): ?array
    {
        if ($attempt->status !== AttemptStatus::IN_PROGRESS) {
            return null;
        }

        $answeredQuestionIds = $attempt->answers()->whereNotNull('answered_at')->pluck('question_id');

        $question = $attempt->quiz->questions()
            ->whereNotIn('id', $answeredQuestionIds)
            ->orderBy('sort_order')
            ->with('options')
            ->first();

        if (! $question) {
            return null;
        }

        $answerRow = $this->ensureQuestionStarted($attempt, $question);

        $shuffledOptions = $question->options
            ->shuffle()
            ->map(fn ($opt) => [
                'id' => $opt->id,
                'option_text' => $opt->option_text,
            ])
            ->values();

        return [
            'question_id' => $question->id,
            'body' => $question->body,
            'type' => $question->type->value,
            'time_limit_seconds' => $question->effectiveTimeLimit(),
            'question_started_at' => $answerRow->question_started_at->toIso8601String(),
            'options' => $shuffledOptions,
            'selected_option_id' => $answerRow->selected_option_id,
            'remaining_seconds' => (int) max(0, ceil($question->effectiveTimeLimit() - $answerRow->question_started_at->diffInMilliseconds(now()) / 1000)),
            // FIX/ADD: structural progress info (this really is a sequence, so a counter is justified here)
            'question_number' => $answeredQuestionIds->count() + 1,
            'total_questions' => $attempt->quiz->questions()->count(),
        ];
    }

    private function ensureQuestionStarted(QuizAttempt $attempt, Question $question): AttemptAnswer
    {
        $lockKey = "attempt:{$attempt->id}:question:{$question->id}:start";

        try {
            return Cache::lock($lockKey, 5)->block(5, function () use ($attempt, $question) {
                return AttemptAnswer::query()->firstOrCreate(
                    [
                        'attempt_id' => $attempt->id,
                        'question_id' => $question->id,
                    ],
                    [
                        'question_started_at' => now(),
                        'started_ms' => now()->getTimestampMs(),
                    ]
                );
            });
        } catch (LockTimeoutException $e) {
            throw ValidationException::withMessages([
                'question_id' => 'النظام مشغول، يرجى تحديث الصفحة والمحاولة مرة أخرى.',
            ]);
        }
    }

    public function submitAnswer(QuizAttempt $attempt, int $questionId, array $payload): AttemptAnswer
    {
        $lockKey = "attempt:{$attempt->id}:question:{$questionId}:submit";

        try {
            return Cache::lock($lockKey, 5)->block(5, function () use ($attempt, $questionId, $payload) {
                $answerRow = AttemptAnswer::query()
                    ->where('attempt_id', $attempt->id)
                    ->where('question_id', $questionId)
                    ->first();

                if (! $answerRow || $answerRow->question_started_at === null) {
                    throw ValidationException::withMessages([
                        'question_id' => 'This question was never served to this attempt.',
                    ]);
                }

                if ($answerRow->answered_at !== null) {
                    return $answerRow;
                }

                $question = Question::with('options')->findOrFail($questionId);

                // FIX: ensure the question actually belongs to this attempt's quiz.
                if ($question->quiz_id !== $attempt->quiz_id) {
                    throw ValidationException::withMessages([
                        'question_id' => 'This question does not belong to this attempt\'s quiz.',
                    ]);
                }

                // Carbon 3: start->diffInMilliseconds(now) is positive; cast to int for the unsigned column.
                $elapsedMs = (int) max(0, $answerRow->question_started_at->diffInMilliseconds(now()));
                $gracePeriod = (int) $this->settingsService->get(
                    'grace_period_seconds',
                    config('quiz.defaults.grace_period_seconds')
                );
                $timeLimit = $question->effectiveTimeLimit();

                $deadlineMs = ($timeLimit + $gracePeriod) * 1000;
                $draft = $answerRow->selected_option_id;
                $arrivedLate = $elapsedMs > $deadlineMs + self::NETWORK_ALLOWANCE_MS;

                // A choice saved in time wins over a late or empty final request.
                if ($draft !== null && ($arrivedLate || ($payload['option_id'] ?? null) === null)) {
                    $payload['option_id'] = $draft;
                    $arrivedLate = false;
                }

                if (($payload['option_id'] ?? null) !== null
                    && ! $question->options->contains('id', $payload['option_id'])) {
                    $payload['option_id'] = null;
                }

                $isTimedOut = $arrivedLate;

                $evaluator = QuestionEvaluatorFactory::make($question->type);
                $evaluation = $evaluator->evaluate($question, $payload, $isTimedOut);

                // Speed counts up to the moment the final choice reached the server.
                $startedMs = $answerRow->started_ms ?? $answerRow->question_started_at->getTimestampMs();
                $sameAsDraft = $draft !== null && $evaluation['selected_option_id'] === (int) $draft;
                $chosenMs = $sameAsDraft && $answerRow->selected_ms ? $answerRow->selected_ms : now()->getTimestampMs();
                $answerMs = (int) min($timeLimit * 1000, max(0, $chosenMs - $startedMs));

                // Instant correct answer: points x 100. At the deadline: half of that.
                if ($evaluation['is_correct']) {
                    $speed = 1 - (1 - self::MIN_SPEED_SHARE) * $answerMs / max(1, $timeLimit * 1000);
                    $evaluation['points_earned'] = (int) round($question->points * 100 * $speed);
                }

                $answerRow->update([
                    'selected_option_id' => $evaluation['selected_option_id'],
                    'is_correct' => $evaluation['is_correct'],
                    'points_earned' => $evaluation['points_earned'],
                    'time_taken_ms' => $answerMs,
                    'answered_at' => now(),
                ]);

                $this->recalculateAttemptAggregates($attempt);

                return $answerRow->refresh();
            });
        } catch (LockTimeoutException $e) {
            throw ValidationException::withMessages([
                'question_id' => 'النظام مشغول، يرجى المحاولة مرة أخرى خلال لحظات.',
            ]);
        }
    }

    /** Stores the tapped option before it is confirmed. */
    public function saveSelection(QuizAttempt $attempt, int $questionId, int $optionId): bool
    {
        $row = $attempt->answers()->where('question_id', $questionId)->whereNull('answered_at')->first();
        $question = Question::with('options')->find($questionId);

        if (! $row || ! $question || ! $question->options->contains('id', $optionId)) {
            return false;
        }

        $grace = (int) $this->settingsService->get('grace_period_seconds', config('quiz.defaults.grace_period_seconds'));

        if ($row->question_started_at->diffInMilliseconds(now()) > ($question->effectiveTimeLimit() + $grace) * 1000) {
            return false;
        }

        // Re-sending the same choice (e.g. after reconnecting) keeps its first time.
        if ((int) $row->selected_option_id === $optionId) {
            return true;
        }

        return AttemptAnswer::query()->whereKey($row->id)->whereNull('answered_at')
            ->update(['selected_option_id' => $optionId, 'selected_ms' => now()->getTimestampMs()]) > 0;
    }

    public function completeAttempt(QuizAttempt $attempt): QuizAttempt
    {
        $lockKey = "attempt:{$attempt->id}:complete";

        try {
            return Cache::lock($lockKey, 5)->block(5, function () use ($attempt) {
                if ($attempt->status === AttemptStatus::COMPLETED) {
                    return $attempt;
                }

                $this->recalculateAttemptAggregates($attempt);

                $attempt->update([
                    'status' => AttemptStatus::COMPLETED->value,
                    'completed_at' => now(),
                ]);

                app(LeaderboardService::class)->flushForQuiz($attempt->quiz);


                return $attempt->refresh();
            });
        } catch (LockTimeoutException $e) {
            throw ValidationException::withMessages([
                'attempt' => 'النظام مشغول، يرجى المحاولة مرة أخرى خلال لحظات.',
            ]);
        }
    }

    private function recalculateAttemptAggregates(QuizAttempt $attempt): void
    {
        $answers = $attempt->answers()->get();

        $correctCount = $answers->where('is_correct', true)->count();
        $totalPoints = (int) $answers->sum('points_earned');
        $totalTimeMs = (int) $answers->sum('time_taken_ms');

        $attempt->update([
            'correct_count' => $correctCount,
            'score' => $totalPoints,
            'total_time_ms' => $totalTimeMs,
        ]);
    }
}
