<?php

namespace App\Livewire\Forms;

use App\Models\Quiz;
use Livewire\Form;

class QuizForm extends Form
{
    public ?int $id = null;
    public string $title = '';
    public string $description = '';
    public string $quiz_date = '';
    public ?int $default_question_seconds = null;
    public bool $speed_bonus_enabled = true;
    public bool $is_active = false;

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            // FIX: quiz_date is no longer unique — multiple quizzes can share a date
            'quiz_date' => ['required', 'date'],
            'default_question_seconds' => ['nullable', 'integer', 'min:5', 'max:300'],
            'speed_bonus_enabled' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    public function setFromModel(Quiz $quiz): void
    {
        $this->id = $quiz->id;
        $this->title = $quiz->title;
        $this->description = (string) $quiz->description;
        $this->quiz_date = optional($quiz->quiz_date)->toDateString() ?? '';
        $this->default_question_seconds = $quiz->default_question_seconds;
        $this->speed_bonus_enabled = (bool) $quiz->speed_bonus_enabled;
        $this->is_active = (bool) $quiz->is_active;
    }
}
