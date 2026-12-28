<?php

namespace App\Services\Evaluators;

use App\Contracts\QuestionEvaluator;
use App\Models\Question;

class McqEvaluator implements QuestionEvaluator
{
    public function evaluate(Question $question, array $payload, bool $isTimedOut): array
    {
        $selectedOptionId = isset($payload['option_id']) ? (int) $payload['option_id'] : null;

        if ($isTimedOut) {
            return [
                'is_correct' => false,
                'points_earned' => 0,
                'selected_option_id' => $selectedOptionId,
            ];
        }

        $correctOption = $question->options->firstWhere('is_correct', true);

        $isCorrect = $correctOption !== null
            && $selectedOptionId !== null
            && $correctOption->id === $selectedOptionId;

        return [
            'is_correct' => $isCorrect,
            'points_earned' => $isCorrect ? $question->points : 0,
            'selected_option_id' => $selectedOptionId,
        ];
    }
}
