<div wire:poll.3s>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-serif text-2xl font-bold text-ink">لوحة الصدارة</h1>
        <input type="date" wire:model.live="selectedDate" class="input-field w-auto" max="{{ today()->toDateString() }}">
    </div>

    @if ($data->isEmpty())
        <p class="mt-10 text-center text-ink/40">لا يوجد اختبار بتاريخ {{ $selectedDate }}.</p>
    @else
        <div class="mt-8 space-y-10">
            @foreach ($data as $board)
                @php
                    $top3 = $board['players']->take(3);
                    $rest = $board['players']->slice(3);
                    $order = ['order-2', 'order-1', 'order-3'];
                    $heights = ['h-28', 'h-20', 'h-14'];
                @endphp

                <div>
                    <p class="text-sm font-bold text-ink/70">{{ $board['quiz']->title }}</p>

                    @if ($top3->isNotEmpty())
                        <div class="mt-5 flex items-end justify-center gap-2 sm:gap-3">
                            @foreach ($top3 as $index => $player)
                                <div class="flex min-w-0 max-w-28 flex-1 flex-col items-center {{ $order[$index] ?? '' }}">
                                    <div class="flex h-14 w-14 items-center justify-center rounded-full border-2 border-gold-500/50 bg-gold-50 font-serif text-xl font-bold text-gold-600">
                                        {{ mb_substr($player->player_name, 0, 1) }}
                                    </div>
                                    <p class="mt-2 w-full truncate text-center text-sm font-bold text-ink">{{ $player->player_name }}</p>
                                    <p class="font-serif text-lg font-bold text-ink">{{ $player->score }}</p>
                                    <div class="mt-2 w-full rounded-t-xl bg-ink/90 {{ $heights[$index] ?? 'h-14' }} flex items-start justify-center pt-2">
                                        <span class="font-serif text-xl font-bold text-gold-400">{{ $index + 1 }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($board['prizes']->isNotEmpty())
                        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            @foreach ($board['prizes'] as $prize)
                                @php
                                    $from = max(1, (int) $prize->rank_from);
                                    $to = max($from, (int) $prize->rank_to);
                                    $winners = $board['players']->slice($from - 1, $to - $from + 1)->values();
                                @endphp
                                <div class="card text-center" wire:key="board-prize-{{ $prize->id }}">
                                    <p class="text-xs text-ink/45">
                                        المركز {{ $from }}@if($to != $from) - {{ $to }} @endif
                                    </p>
                                    <p class="mt-1 font-serif font-bold text-ink">{{ $prize->title }}</p>

                                    <div class="mt-3 rounded-xl bg-gold-50 px-3 py-2">
                                        @if ($winners->isEmpty())
                                            <p class="text-sm text-ink/45">لم يصل أحد لهذا المركز بعد</p>
                                        @else
                                            <p class="text-xs text-ink/55">{{ $selectedDate === today()->toDateString() ? 'من نصيب حاليًا' : 'حصل عليها' }}</p>
                                            @foreach ($winners as $winner)
                                                <p class="font-bold text-ink">{{ $winner->player_name }}</p>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($rest->isNotEmpty())
                        <div class="card mt-5 divide-y divide-ink/5">
                            @foreach ($rest as $index => $player)
                                <div class="flex items-center justify-between gap-3 py-3" wire:key="player-{{ $player->id }}">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="w-6 text-center font-serif font-bold text-ink/40">{{ $index + 4 }}</span>
                                        <span class="truncate font-semibold text-ink">{{ $player->player_name }}</span>
                                    </div>
                                    <div class="shrink-0 text-left">
                                        <div class="font-serif font-bold text-ink">{{ $player->score }}</div>
                                        <div class="text-xs text-ink/40">{{ $player->correct_count }} صحيحة</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($top3->isEmpty())
                        <p class="mt-4 text-center text-ink/40">لا يوجد مشاركون بعد في هذا الاختبار.</p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
