<div
    x-data="{
        fingerprintSent: false,
        init() {
            if (! {{ $needsFingerprint ? 'true' : 'false' }}) return;
            const fp = window.buildClientFingerprint();
            this.fingerprintSent = true;
            $wire.initializeAttempt(fp);
        }
    }"
>
    @if ($needsFingerprint)
        <div class="card text-center">
            <p class="text-ink/60">جارِ تجهيز الاختبار...</p>
        </div>
    @elseif ($quizFinished)
        <div class="card text-center">
            <svg class="mx-auto mb-3 h-12 w-12 text-gold-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M12 2l2.4 6.6L21 10l-5 4.2L17.5 21 12 17.3 6.5 21 8 14.2 3 10l6.6-1.4z" stroke-linejoin="round"/>
            </svg>
            <h1 class="font-serif text-2xl font-bold text-ink">انتهى الاختبار</h1>
            <p class="mt-2 text-ink/60">شكرًا لمشاركتك. تحقق من نتيجتك في لوحة الصدارة.</p>
            <a href="{{ route('leaderboard') }}" wire:navigate class="btn-primary mt-6 inline-block">
                عرض لوحة الصدارة
            </a>
        </div>
    @elseif ($currentQuestion)
        <div
            wire:key="question-{{ $currentQuestion['question_id'] }}"
            x-data="{
                timeLimit: {{ $currentQuestion['time_limit_seconds'] }},
                startedAt: new Date('{{ $currentQuestion['question_started_at'] }}').getTime(),
                remaining: 0,
                interval: null,
                circumference: 263.89,
                selected: null,
                locked: false,
                dashOffset() {
                    const ratio = this.timeLimit > 0 ? (this.remaining / this.timeLimit) : 0;
                    return this.circumference * (1 - ratio);
                },
                tick() {
                    const elapsed = Math.floor((Date.now() - this.startedAt) / 1000);
                    this.remaining = Math.max(0, this.timeLimit - elapsed);
                    if (this.remaining <= 0) {
                        clearInterval(this.interval);
                        this.locked = true;
                        $wire.call('onTimerExpired', this.selected);
                    }
                },
                init() {
                    this.tick();
                    this.interval = setInterval(() => this.tick(), 250);
                }
            }"
            x-init="init()"
        >
            <p class="mb-4 text-center text-sm text-ink/45">
                السؤال {{ $currentQuestion['question_number'] }} من {{ $currentQuestion['total_questions'] }}
            </p>

            <div class="relative mx-auto mb-6 h-24 w-24">
                <svg class="h-24 w-24 -rotate-90" viewBox="0 0 100 100">
                    <circle cx="50" cy="50" r="42" fill="none" stroke-width="8" class="stroke-ink/10"></circle>
                    <circle
                        cx="50" cy="50" r="42" fill="none" stroke-width="8" stroke-linecap="round"
                        class="stroke-gold-500 transition-[stroke-dashoffset] duration-200 ease-linear"
                        stroke-dasharray="263.89"
                        :stroke-dashoffset="dashOffset()"
                    ></circle>
                </svg>
                <div class="absolute inset-0 flex items-center justify-center font-serif text-2xl font-bold text-ink" x-text="remaining"></div>
            </div>

            <div class="card">
                <h2 class="text-center text-xl font-bold leading-relaxed text-ink">{{ $currentQuestion['body'] }}</h2>

                <div class="mt-6 space-y-2">
                    @foreach ($currentQuestion['options'] as $option)
                        <button
                            type="button"
                            @click="selected = {{ $option['id'] }}"
                            :disabled="locked"
                            class="flex w-full items-center gap-3 rounded-xl border p-4 text-right transition disabled:cursor-not-allowed"
                            :class="selected === {{ $option['id'] }}
                                ? 'border-gold-500 bg-gold-50'
                                : 'border-ink/10 bg-white hover:border-gold-500/40'"
                        >
                            <span
                                class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2"
                                :class="selected === {{ $option['id'] }} ? 'border-gold-500 bg-gold-500' : 'border-ink/20'"
                            ></span>
                            <span class="font-semibold text-ink">{{ $option['option_text'] }}</span>
                        </button>
                    @endforeach
                </div>

                <button
                    type="button"
                    @click="locked = true; $wire.call('submitAnswer', selected)"
                    :disabled="locked || selected === null"
                    class="btn-primary mt-6 w-full"
                >
                    تأكيد الإجابة
                </button>
            </div>
        </div>
    @endif
</div>
