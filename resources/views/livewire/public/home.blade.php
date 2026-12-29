<div wire:poll.15s.visible="poll">
    @if ($todaysQuizzes->isEmpty())
        <div class="card text-center">
            <h1 class="font-serif text-2xl font-bold text-ink">لا يوجد اختبار نشط اليوم</h1>
            <p class="mt-2 text-ink/60">يرجى العودة لاحقًا، سيتم نشر اختبار جديد قريبًا.</p>
        </div>
    @else
        <div class="text-center">
            <h1 class="font-serif text-3xl font-bold text-ink">اختبارات اليوم</h1>
            <div class="divider-gold mt-5"></div>
        </div>

        <div class="card mx-auto mt-8 max-w-md">
            <label class="mb-1 block text-sm font-semibold text-ink/70">اكتب اسمك (هيُستخدم لأي اختبار تبدأه)</label>
            <input type="text" wire:model="playerName" class="input-field" placeholder="مثال: مارك جرجس" maxlength="60">
            @error('playerName') <p class="mt-1 text-sm text-burgundy-600">{{ $message }}</p> @enderror
        </div>

        <div class="mt-8 space-y-6">
            @foreach ($todaysQuizzes as $quiz)
                <div class="card">
                    <h2 class="font-serif text-xl font-bold text-ink">{{ $quiz->title }}</h2>
                    @if ($quiz->description)
                        <p class="mt-2 text-ink/60">{{ $quiz->description }}</p>
                    @endif

                    @if ($quiz->prizes->isNotEmpty())
                        <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
                            @foreach ($quiz->prizes as $prize)
                                <div class="rounded-xl border border-gold-500/15 p-3 text-center">
                                    <p class="text-xs text-ink/45">
                                        المركز {{ $prize->rank_from }}@if($prize->rank_to != $prize->rank_from) - {{ $prize->rank_to }} @endif
                                    </p>
                                    <p class="mt-1 text-sm font-bold text-ink">{{ $prize->title }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-5">
                        @if (isset($playedAttempts[$quiz->id]))
                            @php $attempt = $playedAttempts[$quiz->id]; @endphp
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-sage/10 px-4 py-3">
                                <span class="text-sm font-semibold text-ink">شاركت بالفعل في هذا الاختبار</span>
                                <span class="font-serif font-bold text-ink">{{ $attempt->score }} نقطة</span>
                            </div>
                        @elseif ($quiz->questions_count === 0)
                            <div class="rounded-xl bg-ink/5 px-4 py-3 text-center text-sm font-semibold text-ink/50">
                                لم تتم إضافة أسئلة لهذا الاختبار بعد
                            </div>
                        @else
                            <button
                                wire:click="startQuiz({{ $quiz->id }})"
                                wire:loading.attr="disabled"
                                class="btn-primary w-full"
                            >
                                ابدأ هذا الاختبار
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8 text-center">
            <a href="{{ route('leaderboard') }}" wire:navigate class="font-semibold text-gold-600">
                عرض لوحة الصدارة
            </a>
        </div>
    @endif
</div>
