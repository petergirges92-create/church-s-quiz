<?php

namespace Database\Seeders;

use App\Enums\QuestionType;
use App\Enums\QuizStatus;
use App\Models\Prize;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SampleQuizSeeder extends Seeder
{
    public function run(): void
    {
        if (Quiz::query()->whereDate('quiz_date', today())->exists()) {
            $this->command->warn('A quiz already exists for today. Skipping sample quiz seed.');
            return;
        }

        DB::transaction(function () {
            $quiz = Quiz::create([
                'title' => 'اختبار الكتاب المقدس اليومي',
                'description' => 'اختبر معرفتك الكتابية وتنافس على الجوائز اليوم!',
                'quiz_date' => today(),
                'status' => QuizStatus::ACTIVE->value,
                'is_active' => true,
                'default_question_seconds' => 30,
                'speed_bonus_enabled' => true,
                'starts_at' => now(),
                'ends_at' => now()->endOfDay(),
            ]);

            $questionsData = [
                [
                    'body' => 'من هو الذي بنى الفلك؟',
                    'time_limit_seconds' => 20,
                    'points' => 10,
                    'explanation' => 'نوح بنى الفلك بأمر الله لإنقاذ عائلته والحيوانات من الطوفان.',
                    'options' => ['موسى', 'نوح', 'إبراهيم', 'داود'],
                    'correct' => 1,
                ],
                [
                    'body' => 'كم عدد تلاميذ يسوع المسيح؟',
                    'time_limit_seconds' => 15,
                    'points' => 10,
                    'explanation' => null,
                    'options' => ['10', '12', '7', '9'],
                    'correct' => 1,
                ],
                [
                    'body' => 'في أي مدينة وُلد يسوع المسيح؟',
                    'time_limit_seconds' => null,
                    'points' => 15,
                    'explanation' => 'وُلد يسوع في بيت لحم كما تنبأ الأنبياء.',
                    'options' => ['الناصرة', 'أورشليم', 'بيت لحم', 'كفرناحوم'],
                    'correct' => 2,
                ],
                [
                    'body' => 'من كتب أكبر عدد من أسفار العهد الجديد؟',
                    'time_limit_seconds' => 25,
                    'points' => 20,
                    'explanation' => 'بولس الرسول كتب 13 رسالة على الأقل من رسائل العهد الجديد.',
                    'options' => ['بطرس', 'يوحنا', 'بولس', 'متى'],
                    'correct' => 2,
                ],
            ];

            foreach ($questionsData as $index => $data) {
                $question = Question::create([
                    'quiz_id' => $quiz->id,
                    'type' => QuestionType::MCQ->value,
                    'body' => $data['body'],
                    'time_limit_seconds' => $data['time_limit_seconds'],
                    'points' => $data['points'],
                    'explanation' => $data['explanation'],
                    'sort_order' => $index + 1,
                ]);

                foreach ($data['options'] as $optIndex => $text) {
                    QuestionOption::create([
                        'question_id' => $question->id,
                        'option_text' => $text,
                        'is_correct' => $optIndex === $data['correct'],
                        'sort_order' => $optIndex,
                    ]);
                }
            }

            Prize::create([
                'quiz_id' => $quiz->id,
                'rank_from' => 1,
                'rank_to' => 1,
                'title' => 'جائزة المركز الأول 🥇',
                'description' => 'هدية خاصة + شهادة تقدير',
            ]);

            Prize::create([
                'quiz_id' => $quiz->id,
                'rank_from' => 2,
                'rank_to' => 3,
                'title' => 'جائزة المركزين الثاني والثالث 🥈🥉',
                'description' => 'هدية تذكارية',
            ]);

            $this->command->info("Sample quiz '{$quiz->title}' created for {$quiz->quiz_date->toDateString()} with 4 questions and 2 prize tiers.");
        });
    }
}
