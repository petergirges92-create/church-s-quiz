<?php

namespace App\Livewire\Admin\Questions;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Services\JsonQuestionImporter;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class ManageQuestions extends Component
{
    use WithFileUploads;

    public Quiz $quiz;

    #[Locked]
    public ?int $editingId = null;

    public string $exportText = '';

    public string $body = '';
    public ?int $time_limit_seconds = null;
    public int $points = 10;
    public ?string $explanation = null;
    public array $options = ['', '', '', ''];
    public int $correctOptionIndex = 0;

    public string $jsonText = '';
    public $jsonFile = null;
    public ?array $importReport = null;

    public function mount(Quiz $quiz): void
    {
        $this->quiz = $quiz;
    }

    public function addManualQuestion(): void
    {
        $this->validate([
            'body' => ['required', 'string', 'min:3'],
            'time_limit_seconds' => ['nullable', 'integer', 'min:1', 'max:600'],
            'points' => ['required', 'integer', 'min:1', 'max:1000'],
            'explanation' => ['nullable', 'string'],
            'options' => ['required', 'array', 'min:2'],
            'options.*' => ['required', 'string'],
            'correctOptionIndex' => ['required', 'integer', 'min:0'],
        ]);

        if ($this->correctOptionIndex >= count($this->options)) {
            $this->addError('correctOptionIndex', 'مؤشر الإجابة الصحيحة خارج نطاق الخيارات.');
            return;
        }

        DB::transaction(function () {
            $data = [
                'body' => $this->body,
                'time_limit_seconds' => $this->time_limit_seconds,
                'points' => $this->points,
                'explanation' => $this->explanation,
            ];

            if ($this->editingId) {
                $question = $this->quiz->questions()->findOrFail($this->editingId);
                $question->update($data);
            } else {
                $question = Question::create($data + [
                    'quiz_id' => $this->quiz->id,
                    'type' => QuestionType::MCQ->value,
                    'sort_order' => (int) $this->quiz->questions()->max('sort_order') + 1,
                ]);
            }

            // Update options in place so past answers stay linked to them.
            $existing = $question->options()->get()->values();

            foreach (array_values($this->options) as $index => $text) {
                $option = $existing[$index] ?? new QuestionOption(['question_id' => $question->id]);
                $option->fill([
                    'option_text' => $text,
                    'is_correct' => $index === (int) $this->correctOptionIndex,
                    'sort_order' => $index,
                ])->save();
            }

            $existing->slice(count($this->options))->each->delete();
        });

        $message = $this->editingId ? 'تم حفظ التعديل.' : 'تمت إضافة السؤال.';
        $this->cancelEdit();
        session()->flash('success', $message);
    }

    public function editQuestion(int $id): void
    {
        $question = $this->quiz->questions()->with('options')->findOrFail($id);
        $options = $question->options->values();

        $this->resetValidation();
        $this->editingId = $question->id;
        $this->body = $question->body;
        $this->time_limit_seconds = $question->time_limit_seconds;
        $this->points = $question->points;
        $this->explanation = $question->explanation;
        $this->options = $options->pluck('option_text')->all();
        $this->correctOptionIndex = (int) $options->search(fn ($o) => (bool) $o->is_correct);
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'body', 'time_limit_seconds', 'points', 'explanation', 'options', 'correctOptionIndex']);
        $this->resetValidation();
    }

    // Same format the importer accepts.
    public function exportJson(): void
    {
        $items = $this->quiz->questions()->with('options')->get()->map(fn (Question $q) => [
            'body' => $q->body,
            'type' => $q->type->value,
            'time_limit_seconds' => $q->time_limit_seconds,
            'points' => $q->points,
            'explanation' => $q->explanation,
            'options' => $q->options->pluck('option_text')->values()->all(),
            'correct_option_index' => (int) $q->options->values()->search(fn ($o) => (bool) $o->is_correct),
        ]);

        $this->exportText = $items->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function addOptionField(): void
    {
        if (count($this->options) < 8) {
            $this->options[] = '';
        }
    }

    public function removeOptionField(int $index): void
    {
        if (count($this->options) > 2) {
            unset($this->options[$index]);
            $this->options = array_values($this->options);
            if ($this->correctOptionIndex >= count($this->options)) {
                $this->correctOptionIndex = 0;
            }
        }
    }

    public function deleteQuestion(Question $question): void
    {
        abort_unless($question->quiz_id === $this->quiz->id, 403);
        $question->delete();

        if ($this->editingId === $question->id) {
            $this->cancelEdit();
        }
        session()->flash('success', 'تم حذف السؤال.');
    }

    public function copySampleJson(): string
    {
        return json_encode(JsonQuestionImporter::sample(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function runBulkImport(JsonQuestionImporter $importer): void
    {
        $raw = $this->jsonText;

        if ($this->jsonFile) {
            $raw = file_get_contents($this->jsonFile->getRealPath());
        }

        if (! $raw || trim($raw) === '') {
            $this->addError('jsonText', 'يرجى لصق JSON أو رفع ملف.');
            return;
        }

        $decoded = json_decode($raw, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->addError('jsonText', 'صيغة JSON غير صالحة: ' . json_last_error_msg());
            return;
        }

        if (! is_array($decoded)) {
            $this->addError('jsonText', 'يجب أن يكون المحتوى مصفوفة من الأسئلة.');
            return;
        }

        $result = $importer->import($this->quiz, $decoded);

        $this->importReport = $result->toArray();
        $this->jsonText = '';
        $this->jsonFile = null;

        session()->flash('success', "تم الاستيراد: {$result->addedCount} سؤال أُضيف بنجاح.");
    }

    public function render()
    {
        return view('livewire.admin.questions.manage-questions', [
            'questions' => $this->quiz->questions()->with('options')->get(),
            'implementedTypes' => QuestionType::implemented(),
        ]);
    }
}
