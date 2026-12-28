<?php

namespace App\Livewire\Admin\History;

use App\Actions\DisqualifyAttemptAction;
use App\Enums\AttemptStatus;
use App\Models\QuizAttempt;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class AttemptHistory extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $dateFilter = '';
    public bool $onlySuspicious = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function disqualify(int $attemptId, DisqualifyAttemptAction $action): void
    {
        $attempt = QuizAttempt::findOrFail($attemptId);
        $action->execute($attempt, 'Manually disqualified by admin.');

        session()->flash('success', 'تم استبعاد المحاولة.');
    }

    private function suspiciousFingerprintHashes(): array
    {
        return QuizAttempt::query()
            ->select('fingerprint_hash')
            ->groupBy('fingerprint_hash')
            ->havingRaw('COUNT(DISTINCT player_name) > 1')
            ->pluck('fingerprint_hash')
            ->toArray();
    }

    public function render()
    {
        $query = QuizAttempt::query()->with('quiz')->latest('started_at');

        if ($this->search !== '') {
            $query->where('player_name', 'like', '%' . $this->search . '%');
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->dateFilter !== '') {
            $query->whereHas('quiz', fn ($q) => $q->whereDate('quiz_date', $this->dateFilter));
        }

        if ($this->onlySuspicious) {
            $query->whereIn('fingerprint_hash', $this->suspiciousFingerprintHashes());
        }

        return view('livewire.admin.history.attempt-history', [
            'attempts' => $query->paginate(20),
            'statuses' => AttemptStatus::cases(),
        ]);
    }
}
