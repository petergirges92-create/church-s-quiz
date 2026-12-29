<div>
    <h1 class="mb-6 text-2xl font-extrabold text-gray-800">السجل الكامل وكشف الغش</h1>

    @if (session('success'))
        <div class="mb-4 rounded-xl bg-green-50 p-3 text-sm font-semibold text-green-700">{{ session('success') }}</div>
    @endif

    <div class="card mb-6">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <input type="text" wire:model.live.debounce.400ms="search" placeholder="بحث باسم اللاعب..." class="input-field">

            <select wire:model.live="statusFilter" class="input-field">
                <option value="">كل الحالات</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->value }}</option>
                @endforeach
            </select>

            <input type="date" wire:model.live="dateFilter" class="input-field">

            <label class="flex items-center gap-2 rounded-xl border border-gray-200 px-3">
                <input type="checkbox" wire:model.live="onlySuspicious" class="rounded">
                <span class="text-sm font-semibold text-gray-700">مشبوه فقط</span>
            </label>
        </div>
    </div>

    <div class="card overflow-x-auto">
        <table class="table-cards w-full text-right text-sm">
            <thead>
                <tr class="border-b border-gray-100 text-xs font-semibold text-gray-400">
                    <th class="pb-3">اللاعب</th>
                    <th class="pb-3">الاختبار</th>
                    <th class="pb-3">النقاط</th>
                    <th class="pb-3">الحالة</th>
                    <th class="pb-3">البصمة (مختصرة)</th>
                    <th class="pb-3">IP (مجمّع)</th>
                    <th class="pb-3">إجراء</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach ($attempts as $attempt)
                    <tr wire:key="attempt-{{ $attempt->id }}">
                        <td data-label="اللاعب" class="py-3 font-semibold text-gray-800">{{ $attempt->player_name }}</td>
                        <td data-label="الاختبار" class="py-3 text-gray-500">{{ $attempt->quiz->title }}</td>
                        <td data-label="النقاط" class="py-3 text-gray-500">{{ $attempt->score }}</td>
                        <td data-label="الحالة" class="py-3">
                            <span class="rounded-full px-2 py-1 text-xs font-bold
                                {{ $attempt->status === \App\Enums\AttemptStatus::DISQUALIFIED ? 'bg-red-100 text-red-700' : ($attempt->status === \App\Enums\AttemptStatus::COMPLETED ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500') }}">
                                {{ $attempt->status->value }}
                            </span>
                        </td>
                        <td data-label="البصمة" class="py-3 font-mono text-xs text-gray-400">{{ Str::limit($attempt->fingerprint_hash, 10, '…') }}</td>
                        <td data-label="IP" class="py-3 font-mono text-xs text-gray-400">{{ Str::limit($attempt->ip_hash, 10, '…') }}</td>
                        <td data-label="إجراء" class="py-3">
                            @if ($attempt->status !== \App\Enums\AttemptStatus::DISQUALIFIED)
                                <button wire:click="disqualify({{ $attempt->id }})" wire:confirm="استبعاد هذه المحاولة؟" class="font-semibold text-red-600">استبعاد</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-4">{{ $attempts->links() }}</div>
    </div>
</div>
