<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $fillable = [
        'quiz_id',
        'type',
        'body',
        'time_limit_seconds',
        'points',
        'explanation',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');

    }

    public function correctOption(): ?QuestionOption
    {
        return $this->options->firstWhere('is_correct', true);
    }

    public function effectiveTimeLimit(): int
    {
        return $this->time_limit_seconds
            ?? $this->quiz->default_question_seconds
            ?? app(SettingsService::class)->get(
                
                'default_question_seconds',
                config('quiz.defaults.question_seconds')
            );
    }
}
