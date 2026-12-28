<?php

namespace App\Contracts;

use App\Models\Question;

interface QuestionEvaluator
{
    public function evaluate(Question $question, array $payload, bool $isTimedOut): array;
}
