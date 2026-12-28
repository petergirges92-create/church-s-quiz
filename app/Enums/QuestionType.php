<?php

namespace App\Enums;

enum QuestionType: string
{
    case MCQ = 'mcq';
    case TRUE_FALSE = 'true_false';
    case MULTI_SELECT = 'multi_select';
    case SHORT_TEXT = 'short_text';

    public function label(): string
    {
        return match ($this) {
            self::MCQ => 'Multiple Choice',
            self::TRUE_FALSE => 'True / False',
            self::MULTI_SELECT => 'Multiple Select',
            self::SHORT_TEXT => 'Short Text',
        };
    }

    public static function implemented(): array
    {
        return [self::MCQ];
    }
}
