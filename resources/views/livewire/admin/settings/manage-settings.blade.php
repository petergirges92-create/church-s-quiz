<div>
    <h1 class="mb-6 text-2xl font-extrabold text-gray-800">الإعدادات العامة</h1>

    @if (session('success'))
        <div class="mb-4 rounded-xl bg-green-50 p-3 text-sm font-semibold text-green-700">{{ session('success') }}</div>
    @endif

    <div class="card max-w-xl">
        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="mb-1 block text-sm font-semibold text-gray-700">اسم التطبيق / عنوان الاختبار</label>
                <input type="text" wire:model="quiz_title" class="input-field">
                @error('quiz_title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700">المدة الافتراضية للسؤال (ثانية)</label>
                    <input type="number" wire:model="default_question_seconds" class="input-field">
                    @error('default_question_seconds') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700">فترة السماح (ثانية)</label>
                    <input type="number" wire:model="grace_period_seconds" class="input-field">
                    @error('grace_period_seconds') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" wire:model="speed_bonus_enabled" id="sb" class="rounded">
                <label for="sb" class="text-sm font-semibold text-gray-700">تفعيل مكافأة السرعة افتراضيًا للاختبارات الجديدة</label>
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" wire:model="maintenance_mode" id="mm" class="rounded">
                <label for="mm" class="text-sm font-semibold text-gray-700">وضع الصيانة (إيقاف اللعب العام مؤقتًا)</label>
            </div>

            <button type="submit" class="btn-primary w-full">حفظ الإعدادات</button>
        </form>
    </div>
</div>
