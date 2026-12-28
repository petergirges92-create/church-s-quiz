<?php

namespace App\Services\Evaluators;

use App\Contracts\QuestionEvaluator;
use App\Enums\QuestionType;
use InvalidArgumentException;

class QuestionEvaluatorFactory
{
    public static function make(QuestionType $type): QuestionEvaluator
    {
        return match ($type) {
            QuestionType::MCQ => new McqEvaluator(),
            default => throw new InvalidArgumentException(
                "No evaluator implemented yet for question type [{$type->value}]."
            ),
        };
    }
}
