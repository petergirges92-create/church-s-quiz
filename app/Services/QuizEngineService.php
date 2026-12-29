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

        $answeredQuestionIds = $attempt->answers()->pluck('question_id');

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

                $isTimedOut = $elapsedMs > ($timeLimit + $gracePeriod) * 1000;

                $evaluator = QuestionEvaluatorFactory::make($question->type);
                $evaluation = $evaluator->evaluate($question, $payload, $isTimedOut);

                $answerRow->update([
                    'selected_option_id' => $evaluation['selected_option_id'],
                    'is_correct' => $evaluation['is_correct'],
                    'points_earned' => $evaluation['points_earned'],
                    'time_taken_ms' => $elapsedMs,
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

        $speedBonusEnabled = $attempt->quiz->speed_bonus_enabled
            ?? $this->settingsService->get('speed_bonus_enabled', config('quiz.defaults.speed_bonus_enabled'));

        $speedBonus = 0;
        if ($speedBonusEnabled && $correctCount > 0 && $totalTimeMs > 0) {
            $speedBonus = (int) max(0, 50 - floor($totalTimeMs / 1000));
        }

        $attempt->update([
            'correct_count' => $correctCount,
            'score' => $totalPoints + $speedBonus,
            'total_time_ms' => $totalTimeMs,
        ]);
    }
}
