<?php

namespace App\Services;

use App\DTOs\ImportResult;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class JsonQuestionImporter
{
    public function import(Quiz $quiz, array $questionsPayload): ImportResult
    {
        $result = new ImportResult();

        DB::transaction(function () use ($quiz, $questionsPayload, $result) {
            $nextSortOrder = (int) $quiz->questions()->max('sort_order') + 1;

            foreach ($questionsPayload as $index => $item) {
                $validator = $this->validateItem($item);

                if ($validator->fails()) {
                    $result->addFailed($index, $validator->errors()->toArray());
                    continue;
                }

                $validated = $validator->validated();
                $type = QuestionType::tryFrom($validated['type']);

                if (! $type || ! in_array($type, QuestionType::implemented(), true)) {
                    $result->addSkipped($index, "Unsupported or not-yet-implemented question type [{$validated['type']}].");
                    continue;
                }

                $question = Question::create([
                    'quiz_id' => $quiz->id,
                    'type' => $type->value,
                    'body' => $validated['body'],
                    'time_limit_seconds' => $validated['time_limit_seconds'] ?? null,
                    'points' => $validated['points'] ?? 10,
                    'explanation' => $validated['explanation'] ?? null,
                    'sort_order' => $nextSortOrder++,
                ]);

                foreach ($validated['options'] as $optIndex => $optionText) {
                    QuestionOption::create([
                        'question_id' => $question->id,
                        'option_text' => $optionText,
                        'is_correct' => $optIndex === (int) $validated['correct_option_index'],
                        'sort_order' => $optIndex,
                    ]);
                }

                $result->addSuccess();
            }
        });

        return $result;
    }

    private function validateItem(array $item)
    {
        return Validator::make($item, [
            'body' => ['required', 'string', 'min:3'],
            'type' => ['required', 'string', 'in:mcq,true_false,multi_select,short_text'],
            'time_limit_seconds' => ['nullable', 'integer', 'min:1', 'max:600'],
            'points' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'explanation' => ['nullable', 'string'],
            'options' => ['required', 'array', 'min:2'],
            'options.*' => ['required', 'string'],
            'correct_option_index' => [
                'required',
                'integer',
                'min:0',
                function ($attribute, $value, $fail) use ($item) {
                    $optionsCount = count($item['options'] ?? []);
                    if ($value >= $optionsCount) {
                        $fail("correct_option_index [{$value}] is out of range for the provided options (count: {$optionsCount}).");
                    }
                },
            ],
        ]);
    }

    public static function sample(): array
    {
        return [
            [
                'body' => 'من هو الذي بنى الفلك؟',
                'type' => 'mcq',
                'time_limit_seconds' => 20,
                'points' => 10,
                'explanation' => 'نوح بنى الفلك بأمر الله.',
                'options' => ['موسى', 'نوح', 'إبراهيم', 'داود'],
                'correct_option_index' => 1,
            ],
            [
                'body' => 'كم عدد تلاميذ يسوع؟',
                'type' => 'mcq',
                'time_limit_seconds' => 30,
                'points' => 10,
                'explanation' => null,
                'options' => ['10', '12', '7', '9'],
                'correct_option_index' => 1,
            ],
        ];
    }
}
