<?php

namespace App\Livewire\Public;

use App\Services\LeaderboardService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Leaderboard extends Component
{
    public string $selectedDate;

    public function mount(?string $date = null): void
    {
        $this->selectedDate = $date ?: today()->toDateString();
    }

    // The data is passed to the view, so it is not sent back and forth in the Livewire snapshot.
    public function render(LeaderboardService $leaderboardService)
    {
        try {
            $date = Carbon::parse($this->selectedDate);
        } catch (\Exception $e) {
            $date = today();
            $this->selectedDate = $date->toDateString();
        }

        return view('livewire.public.leaderboard', ['data' => $leaderboardService->forDate($date)]);
    }
}
