<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-800">أسئلة: {{ $quiz->title }}</h1>
            <p class="text-sm text-gray-500">{{ $quiz->quiz_date->format('Y-m-d') }}</p>
        </div>
        <a href="{{ route('admin.quizzes') }}" wire:navigate class="font-semibold text-gray-500">العودة للاختبارات</a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl bg-green-50 p-3 text-sm font-semibold text-green-700">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="card">
            <h2 class="mb-4 font-bold text-gray-800">{{ $editingId ? 'تعديل السؤال' : 'إضافة سؤال يدويًا' }}</h2>

            <form wire:submit="addManualQuestion" class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700">نص السؤال</label>
                    <textarea wire:model="body" rows="2" class="input-field"></textarea>
                    @error('body') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-gray-700">مدة السؤال (ثانية)</label>
                        <input type="number" wire:model="time_limit_seconds" class="input-field" placeholder="افتراضي">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-gray-700">النقاط</label>
                        <input type="number" wire:model="points" class="input-field">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700">الخيارات</label>
                    <div class="space-y-2">
                        @foreach ($options as $index => $value)
                            <div class="flex items-center gap-2">
                                <input type="radio" wire:model="correctOptionIndex" value="{{ $index }}" class="shrink-0">
                                <input type="text" wire:model="options.{{ $index }}" class="input-field" placeholder="خيار {{ $index + 1 }}">
                                @if (count($options) > 2)
                                    <button type="button" wire:click="removeOptionField({{ $index }})" class="h-11 w-11 shrink-0 text-red-500">✕</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @error('options') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

                    @if (count($options) < 8)
                        <button type="button" wire:click="addOptionField" class="mt-2 text-sm font-semibold text-brand-600">+ إضافة خيار</button>
                    @endif
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700">الشرح (اختياري)</label>
                    <textarea wire:model="explanation" rows="2" class="input-field"></textarea>
                </div>

                <button type="submit" class="btn-primary w-full">{{ $editingId ? 'حفظ التعديل' : 'إضافة السؤال' }}</button>
                @if ($editingId)
                    <button type="button" wire:click="cancelEdit" class="btn-ghost w-full">إلغاء التعديل</button>
                @endif
            </form>
        </div>

        <div class="card" x-data="{
            sample: '',
            async copySample() {
                this.sample = await $wire.copySampleJson();
                navigator.clipboard.writeText(this.sample);
            }
        }">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-bold text-gray-800">استيراد أسئلة بصيغة JSON</h2>
                <button type="button" @click="copySample()" class="text-sm font-semibold text-brand-600">نسخ نموذج JSON</button>
            </div>

            <form wire:submit="runBulkImport" class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700">الصق JSON هنا</label>
                    <textarea wire:model="jsonText" rows="8" class="input-field font-mono text-xs" placeholder='[{"body": "...", "type": "mcq", "options": ["A","B"], "correct_option_index": 0}]'></textarea>
                    @error('jsonText') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700">أو ارفع ملف .json</label>
                    <input type="file" wire:model="jsonFile" accept=".json" class="input-field">
                </div>

                <button type="submit" wire:loading.attr="disabled" class="btn-primary w-full">
                    <span wire:loading.remove>استيراد الأسئلة</span>
                    <span wire:loading>جارِ الاستيراد...</span>
                </button>
            </form>

            @if ($importReport)
                <div class="mt-4 rounded-xl bg-gray-50 p-4 text-sm">
                    <p class="font-bold text-green-700">تمت إضافة: {{ $importReport['added'] }}</p>
                    @if ($importReport['skipped_count'] > 0)
                        <p class="mt-1 font-bold text-yellow-700">تم التخطي: {{ $importReport['skipped_count'] }}</p>
                        <ul class="mt-1 list-inside list-disc text-xs text-gray-500">
                            @foreach ($importReport['skipped'] as $s)
                                <li>سطر {{ $s['index'] }}: {{ $s['reason'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($importReport['failed_count'] > 0)
                        <p class="mt-1 font-bold text-red-700">فشل: {{ $importReport['failed_count'] }}</p>
                        <ul class="mt-1 list-inside list-disc text-xs text-gray-500">
                            @foreach ($importReport['failed'] as $f)
                                <li>سطر {{ $f['index'] }}: {{ collect($f['errors'])->flatten()->implode(', ') }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="card mt-6" x-data="{ copied: false }">
        <button type="button" wire:click="exportJson" class="btn-ghost">تصدير أسئلة الاختبار JSON</button>
        @if ($exportText !== '')
            <textarea x-ref="export" readonly rows="8" dir="ltr" class="input-field mt-3 font-mono text-xs">{{ $exportText }}</textarea>
            <button type="button" class="btn-primary mt-3"
                @click="navigator.clipboard.writeText($refs.export.value).then(() => copied = true)"
                x-text="copied ? 'تم النسخ' : 'نسخ'"></button>
        @endif
    </div>

    <div class="card mt-6">
        <h2 class="mb-4 font-bold text-gray-800">الأسئلة الحالية ({{ $questions->count() }})</h2>

        <div class="divide-y divide-gray-50">
            @foreach ($questions as $question)
                <div class="py-3" wire:key="q-{{ $question->id }}">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-semibold text-gray-800">{{ $question->sort_order }}. {{ $question->body }}</p>
                            <p class="mt-1 text-xs text-gray-400">
                                {{ $question->time_limit_seconds ?? 'افتراضي' }} ث · {{ $question->points }} نقطة · {{ $question->type->label() }}
                            </p>
                            <ul class="mt-2 space-y-1 text-sm">
                                @foreach ($question->options as $opt)
                                    <li class="{{ $opt->is_correct ? 'font-bold text-green-700' : 'text-gray-600' }}">
                                        {{ $opt->is_correct ? '✓' : '—' }} {{ $opt->option_text }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" wire:click="editQuestion({{ $question->id }})" @click="window.scrollTo({ top: 0, behavior: 'smooth' })" class="min-h-[2.75rem] shrink-0 self-start sm:ms-auto sm:me-4 text-sm font-semibold text-gold-600">تعديل</button>
                        <button wire:click="deleteQuestion({{ $question->id }})" wire:confirm="هل أنت متأكد؟" class="min-h-[2.75rem] shrink-0 self-start text-sm font-semibold text-red-600">حذف</button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
