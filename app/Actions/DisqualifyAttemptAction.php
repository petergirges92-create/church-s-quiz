<?php

namespace App\Actions;

use App\Enums\AttemptStatus;
use App\Models\QuizAttempt;
use App\Services\LeaderboardService;

class DisqualifyAttemptAction
{
    public function __construct(
        private LeaderboardService $leaderboardService,
    ) {
    }

    public function execute(QuizAttempt $attempt, string $reason): QuizAttempt
    {
        $attempt->update([
            'status' => AttemptStatus::DISQUALIFIED->value,
        ]);

        $this->leaderboardService->flushForQuiz($attempt->quiz);

        return $attempt->refresh();
    }
}
