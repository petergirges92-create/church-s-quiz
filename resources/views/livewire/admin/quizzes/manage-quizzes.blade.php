<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-extrabold text-gray-800">الاختبارات اليومية</h1>
        <button wire:click="create" class="btn-primary">+ اختبار جديد</button>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl bg-green-50 p-3 text-sm font-semibold text-green-700">{{ session('success') }}</div>
    @endif

    <div class="card overflow-x-auto">
        <table class="table-cards w-full text-right text-sm">
            <thead>
                <tr class="border-b border-gray-100 text-xs font-semibold text-gray-400">
                    <th class="pb-3">العنوان</th>
                    <th class="pb-3">التاريخ</th>
                    <th class="pb-3">الأسئلة</th>
                    <th class="pb-3">المشاركون</th>
                    <th class="pb-3">الحالة</th>
                    <th class="pb-3">إجراءات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach ($quizzes as $quiz)
                    <tr wire:key="quiz-{{ $quiz->id }}">
                        <td data-label="العنوان" class="py-3 font-semibold text-gray-800">{{ $quiz->title }}</td>
                        <td data-label="التاريخ" class="py-3 text-gray-500">{{ $quiz->quiz_date->format('Y-m-d') }}</td>
                        <td data-label="الأسئلة" class="py-3 text-gray-500">{{ $quiz->questions_count }}</td>
                        <td data-label="المشاركون" class="py-3 text-gray-500">{{ $quiz->attempts_count }}</td>
                        <td data-label="الحالة" class="py-3">
                            <button wire:click="toggleActive({{ $quiz->id }})"
                                class="rounded-full px-3 py-1 text-xs font-bold {{ $quiz->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $quiz->is_active ? 'نشط' : 'متوقف' }}
                            </button>
                        </td>
                        <td data-label="إجراءات" class="py-3 space-x-2 space-x-reverse">
                            <a href="{{ route('admin.questions', $quiz) }}" wire:navigate class="font-semibold text-brand-600">الأسئلة</a>
                            <a href="{{ route('admin.prizes', $quiz) }}" wire:navigate class="font-semibold text-brand-600">الجوائز</a>
                            <button wire:click="edit({{ $quiz->id }})" class="font-semibold text-gray-600">تعديل</button>
                            <button wire:click="delete({{ $quiz->id }})" wire:confirm="هل أنت متأكد من حذف هذا الاختبار؟" class="font-semibold text-red-600">حذف</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4">{{ $quizzes->links() }}</div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-2 sm:items-center sm:p-4">
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto overscroll-contain rounded-2xl bg-white p-4 sm:p-6">
                <h2 class="mb-4 text-lg font-bold text-gray-800">
                    {{ $form->id ? 'تعديل الاختبار' : 'اختبار جديد' }}
                </h2>

                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-gray-700">العنوان</label>
                        <input type="text" wire:model="form.title" class="input-field">
                        @error('form.title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-gray-700">الوصف</label>
                        <textarea wire:model="form.description" rows="2" class="input-field"></textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-gray-700">التاريخ</label>
                        <input type="date" wire:model="form.quiz_date" class="input-field">
                        @error('form.quiz_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-gray-700">مدة السؤال الافتراضية (ثانية)</label>
                        <input type="number" wire:model="form.default_question_seconds" class="input-field" placeholder="30">
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model="form.speed_bonus_enabled" id="speed_bonus" class="rounded">
                        <label for="speed_bonus" class="text-sm font-semibold text-gray-700">تفعيل مكافأة السرعة</label>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model="form.is_active" id="is_active" class="rounded">
                        <label for="is_active" class="text-sm font-semibold text-gray-700">نشط الآن</label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showModal', false)" class="rounded-xl px-4 py-2 font-semibold text-gray-500">إلغاء</button>
                        <button type="submit" class="btn-primary">حفظ</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
