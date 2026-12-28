<?php

namespace App\Livewire\Public;

use App\Services\LeaderboardService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Leaderboard extends Component
{
    public string $selectedDate;
    public ?Collection $data = null;

    public function mount(LeaderboardService $leaderboardService, ?string $date = null): void
    {
        $this->selectedDate = $date ?: today()->toDateString();
        $this->loadData($leaderboardService);
    }

    public function updatedSelectedDate(LeaderboardService $leaderboardService): void
    {
        $this->loadData($leaderboardService);
    }

    // ADD: called by wire:poll every 3 seconds to refresh scores live.
    public function poll(LeaderboardService $leaderboardService): void
    {
        $this->loadData($leaderboardService);
    }

    private function loadData(LeaderboardService $leaderboardService): void
    {
        try {
            $date = Carbon::parse($this->selectedDate);
        } catch (\Exception $e) {
            $date = today();
            $this->selectedDate = $date->toDateString();
        }

        $this->data = $leaderboardService->forDate($date);
    }

    public function render()
    {
        return view('livewire.public.leaderboard');
    }
}
