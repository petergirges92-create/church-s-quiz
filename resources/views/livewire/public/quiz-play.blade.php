<div
    x-data="{
        retry: null,
        init() {
            if (! {{ $needsFingerprint ? 'true' : 'false' }}) return;
            const send = () => $wire.initializeAttempt(window.buildClientFingerprint());
            send();
            this.retry = setInterval(() => this.$refs.preparing ? send() : clearInterval(this.retry), 8000);
        },
        destroy() { clearInterval(this.retry); }
    }"
>
    @if ($needsFingerprint)
        <div x-ref="preparing" class="card text-center">
            <p class="text-ink/60">جارٍ تجهيز الاختبار...</p>
        </div>
    @elseif ($quizFinished)
        <div class="card text-center">
            <h1 class="font-serif text-2xl font-bold text-ink">انتهى الاختبار</h1>
            <p class="mt-2 text-ink/60">شكرًا لمشاركتك. تابع نتيجتك في لوحة الصدارة.</p>
            <a href="{{ route('leaderboard') }}" wire:navigate class="btn-primary mt-6">عرض لوحة الصدارة</a>
        </div>
    @elseif ($currentQuestion)
        <div
            wire:key="question-{{ $currentQuestion['question_id'] }}"
            x-data="{
                questionId: {{ $currentQuestion['question_id'] }},
                limit: {{ max(1, $currentQuestion['time_limit_seconds']) }},
                remaining: {{ $currentQuestion['remaining_seconds'] }},
                selected: {{ $currentQuestion['selected_option_id'] ?? 'null' }},
                sending: false,
                saved: {{ $currentQuestion['selected_option_id'] ? 'true' : 'false' }},
                online: navigator.onLine,
                clock: null,
                resend: null,
                init() {
                    const end = Date.now() + this.remaining * 1000;
                    const tick = () => {
                        this.remaining = Math.max(0, Math.ceil((end - Date.now()) / 1000));
                        if (this.remaining === 0) this.submit();
                    };
                    this.clock = setInterval(tick, 250);
                    tick();
                },
                destroy() {
                    clearInterval(this.clock);
                    clearInterval(this.resend);
                },
                choose(id) {
                    this.selected = id;
                    this.save();
                },
                async save() {
                    const id = this.selected;
                    if (id === null || this.sending) return;
                    this.saved = false;
                    const ok = await $wire.saveSelection(this.questionId, id);
                    if (id === this.selected) this.saved = ok;
                },
                submit() {
                    if (this.sending) return;
                    this.sending = true;
                    clearInterval(this.clock);
                    const send = () => $wire.submitAnswer(this.questionId, this.selected);
                    send();
                    this.resend = setInterval(send, 5000);
                },
                back() {
                    this.online = true;
                    this.sending ? $wire.submitAnswer(this.questionId, this.selected) : this.save();
                }
            }"
            @online.window="back()"
            @offline.window="online = false"
        >
            <div class="sticky top-0 z-10 bg-parchment py-3">
                <div class="mb-2 flex items-center justify-between text-sm font-semibold text-ink/70">
                    <span>السؤال {{ $currentQuestion['question_number'] }} من {{ $currentQuestion['total_questions'] }}</span>
                    <span role="timer" class="text-2xl font-bold tabular-nums" :class="remaining <= 5 ? 'text-burgundy-600' : 'text-ink'" x-text="remaining"></span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-ink/10">
                    <div class="h-full rounded-full transition-all duration-300 ease-linear" :class="remaining <= 5 ? 'bg-burgundy-600' : 'bg-gold-500'" :style="`width: ${Math.min(100, remaining / limit * 100)}%`"></div>
                </div>
            </div>

            <div class="card mt-3">
                <h2 class="text-center text-lg font-bold leading-relaxed sm:text-xl text-ink">{{ $currentQuestion['body'] }}</h2>

                <div class="mt-6 space-y-3">
                    @foreach ($currentQuestion['options'] as $option)
                        <button type="button" class="option" :class="selected === {{ $option['id'] }} && 'option-on'"
                            :aria-pressed="selected === {{ $option['id'] }}" :disabled="sending" @click="choose({{ $option['id'] }})">
                            <span class="h-5 w-5 shrink-0 rounded-full border-2" :class="selected === {{ $option['id'] }} ? 'border-gold-500 bg-gold-500' : 'border-ink/20'"></span>
                            <span>{{ $option['option_text'] }}</span>
                        </button>
                    @endforeach
                </div>

                <button type="button" class="btn-primary mt-6 w-full" :disabled="sending || selected === null" @click="submit()">
                    <span x-text="sending ? 'جارٍ إرسال إجابتك...' : 'تأكيد الإجابة'"></span>
                </button>

                <p class="mt-3 text-center text-sm text-ink/60" aria-live="polite"
                    x-text="! online ? 'لا يوجد اتصال. ابقَ في الصفحة وسنعيد المحاولة.' : (saved ? 'تم حفظ اختيارك' : (selected !== null ? 'جارٍ حفظ اختيارك...' : ''))"></p>
            </div>
        </div>
    @endif
</div>
