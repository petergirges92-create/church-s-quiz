<?php

namespace App\Livewire\Admin\Questions;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Services\JsonQuestionImporter;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class ManageQuestions extends Component
{
    use WithFileUploads;

    public Quiz $quiz;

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
            $nextSortOrder = (int) $this->quiz->questions()->max('sort_order') + 1;

            $question = Question::create([
                'quiz_id' => $this->quiz->id,
                'type' => QuestionType::MCQ->value,
                'body' => $this->body,
                'time_limit_seconds' => $this->time_limit_seconds,
                'points' => $this->points,
                'explanation' => $this->explanation,
                'sort_order' => $nextSortOrder,
            ]);

            foreach ($this->options as $index => $text) {
                QuestionOption::create([
                    'question_id' => $question->id,
                    'option_text' => $text,
                    'is_correct' => $index === (int) $this->correctOptionIndex,
                    'sort_order' => $index,
                ]);
            }
        });

        $this->reset(['body', 'time_limit_seconds', 'explanation', 'correctOptionIndex']);
        $this->options = ['', '', '', ''];
        $this->points = 10;

        session()->flash('success', 'تمت إضافة السؤال.');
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
        session()->flash('success', 'تم حذف السؤال.');
    }

    // FIX: returns the string directly, must be awaited on the JS side.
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
