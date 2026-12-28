<div>
    <h1 class="mb-6 text-2xl font-extrabold text-gray-800">نظرة عامة</h1>

    @if (! $todaysQuiz)
        <div class="card text-center text-gray-500">
            لا يوجد اختبار مُنشأ لتاريخ اليوم بعد.
            <a href="{{ route('admin.quizzes') }}" wire:navigate class="font-semibold text-brand-600">إنشاء اختبار جديد</a>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card">
                <p class="text-xs font-semibold text-gray-400">عدد المشاركين اليوم</p>
                <p class="mt-2 text-3xl font-extrabold text-brand-700">{{ $playersToday }}</p>
            </div>
            <div class="card">
                <p class="text-xs font-semibold text-gray-400">متوسط النقاط</p>
                <p class="mt-2 text-3xl font-extrabold text-brand-700">{{ $averageScore }}</p>
            </div>
            <div class="card">
                <p class="text-xs font-semibold text-gray-400">نسبة الإكمال</p>
                <p class="mt-2 text-3xl font-extrabold text-brand-700">{{ $completionRate }}%</p>
            </div>
            <div class="card">
                <p class="text-xs font-semibold text-gray-400">الأعلى نتيجة</p>
                @if ($topScorer)
                    <p class="mt-2 text-lg font-extrabold text-brand-700">{{ $topScorer->player_name }}</p>
                    <p class="text-xs text-gray-400">{{ $topScorer->score }} نقطة</p>
                @else
                    <p class="mt-2 text-lg text-gray-400">—</p>
                @endif
            </div>
        </div>

        <div class="card mt-6">
            <p class="font-bold text-gray-800">{{ $todaysQuiz->title }}</p>
            <p class="mt-1 text-sm text-gray-500">{{ $todaysQuiz->description }}</p>
            <a href="{{ route('admin.questions', $todaysQuiz) }}" wire:navigate class="btn-primary mt-4 inline-block">
                إدارة الأسئلة
            </a>
        </div>
    @endif
</div>
