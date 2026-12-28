<?php

namespace App\Livewire\Admin\Quizzes;

use App\Enums\QuizStatus;
use App\Livewire\Forms\QuizForm;
use App\Models\Quiz;
use App\Services\LeaderboardService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class ManageQuizzes extends Component
{
    use WithPagination;

    public QuizForm $form;
    public bool $showModal = false;

    public function create(): void
    {
        $this->form->reset();
        $this->showModal = true;
    }

    public function edit(Quiz $quiz): void
    {
        $this->form->setFromModel($quiz);
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->form->validate();

        $data = [
            'title' => $this->form->title,
            'description' => $this->form->description,
            'quiz_date' => $this->form->quiz_date,
            'default_question_seconds' => $this->form->default_question_seconds,
            'speed_bonus_enabled' => $this->form->speed_bonus_enabled,
            'is_active' => $this->form->is_active,
            'status' => $this->form->is_active ? QuizStatus::ACTIVE->value : QuizStatus::DRAFT->value,
        ];

        if ($this->form->id) {
            Quiz::findOrFail($this->form->id)->update($data);
        } else {
            Quiz::create($data);
        }

        $this->showModal = false;
        $this->form->reset();
        session()->flash('success', 'تم حفظ الاختبار بنجاح.');
    }

    public function toggleActive(Quiz $quiz, LeaderboardService $leaderboardService): void
    {
        $quiz->update([
            'is_active' => ! $quiz->is_active,
            'status' => ! $quiz->is_active ? QuizStatus::ACTIVE->value : QuizStatus::CLOSED->value,
        ]);

        $leaderboardService->flushForQuiz($quiz);
    }

    public function delete(Quiz $quiz): void
    {
        $quiz->delete();
        session()->flash('success', 'تم حذف الاختبار.');
    }

    public function render()
    {
        return view('livewire.admin.quizzes.manage-quizzes', [
            'quizzes' => Quiz::query()->withCount('questions', 'attempts')->orderByDesc('quiz_date')->paginate(10),
        ]);
    }
}
