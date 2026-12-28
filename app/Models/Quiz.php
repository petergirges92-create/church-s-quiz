<?php

namespace App\Models;

use App\Enums\QuizStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'quiz_date',
        'status',
        'is_active',
        'default_question_seconds',
        'speed_bonus_enabled',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'quiz_date' => 'date:Y-m-d', // FIX: force consistent date-only storage/comparison everywhere
            'status' => QuizStatus::class,
            'is_active' => 'boolean',
            'speed_bonus_enabled' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('sort_order');
    }

    public function prizes(): HasMany
    {
        return $this->hasMany(Prize::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }
}
