<?php

namespace App\Services;

use App\Enums\AttemptStatus;
use App\Models\Quiz;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class LeaderboardService
{
    public function topPlayers(Quiz $quiz, int $limit = 50): Collection
    {
        $ttl = (int) config('quiz.leaderboard.cache_ttl_seconds', 15);
        $version = $this->versionFor($quiz);
        $cacheKey = "leaderboard:quiz:{$quiz->id}:v{$version}:top:{$limit}";

        return Cache::remember($cacheKey, $ttl, function () use ($quiz, $limit) {
            return $quiz->attempts()
                ->where('status', AttemptStatus::COMPLETED->value)
                ->orderByDesc('score')
                ->orderBy('total_time_ms')
                ->limit($limit)
                ->get(['id', 'player_name', 'score', 'correct_count', 'total_time_ms', 'completed_at']);
        });
    }

    /**
     * FIX: a date can now hold MORE than one quiz, so this returns a
     * collection of boards (one per quiz on that date) instead of a single array.
     */
    public function forDate(Carbon $date, int $limit = 50): Collection
    {
        // Shared by all viewers: fresh for 5s, then refreshed once in the background.
        $boards = Cache::flexible("leaderboard:date:{$date->toDateString()}:{$limit}", [5, 30], function () use ($date, $limit) {
            return Quiz::query()
                ->whereDate('quiz_date', $date->toDateString())
                ->with(['prizes' => fn ($q) => $q->orderBy('rank_from')])
                ->orderBy('id')
                ->get()
                ->map(fn (Quiz $quiz) => [
                    'quiz' => $quiz,
                    'players' => $this->topPlayers($quiz, $limit),
                    'prizes' => $quiz->prizes,
                ])
                ->all();
        });

        return collect($boards);
    }

    public function flushForQuiz(Quiz $quiz): void
    {
        Cache::increment($this->versionKey($quiz));
    }

    private function versionFor(Quiz $quiz): int
    {
        return (int) Cache::get($this->versionKey($quiz), 1);
    }

    private function versionKey(Quiz $quiz): string
    {
        return "leaderboard:version:quiz:{$quiz->id}";
    }
}
