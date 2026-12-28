<?php

namespace App\Livewire\Admin\Prizes;

use App\Models\Prize;
use App\Models\Quiz;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class ManagePrizes extends Component
{
    use WithFileUploads;

    public Quiz $quiz;

    public ?int $editingId = null;
    public int $rank_from = 1;
    public int $rank_to = 1;
    public string $title = '';
    public ?string $description = null;
    public $image = null;

    public function mount(Quiz $quiz): void
    {
        $this->quiz = $quiz;
    }

    public function edit(Prize $prize): void
    {
        abort_unless($prize->quiz_id === $this->quiz->id, 403);

        $this->editingId = $prize->id;
        $this->rank_from = $prize->rank_from;
        $this->rank_to = $prize->rank_to;
        $this->title = $prize->title;
        $this->description = $prize->description;
    }

    public function save(): void
    {
        $this->validate([
            'rank_from' => ['required', 'integer', 'min:1'],
            'rank_to' => ['required', 'integer', 'gte:rank_from'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $imagePath = null;

        if ($this->image) {
            $filename = Str::random(32) . '.' . $this->image->getClientOriginalExtension();
            $imagePath = $this->image->storeAs('prizes', $filename, 'public');
        }

        if ($this->editingId) {
            $prize = Prize::findOrFail($this->editingId);

            if ($imagePath && $prize->image_path) {
                Storage::disk('public')->delete($prize->image_path);
            }

            $prize->update([
                'rank_from' => $this->rank_from,
                'rank_to' => $this->rank_to,
                'title' => $this->title,
                'description' => $this->description,
                'image_path' => $imagePath ?? $prize->image_path,
            ]);
        } else {
            Prize::create([
                'quiz_id' => $this->quiz->id,
                'rank_from' => $this->rank_from,
                'rank_to' => $this->rank_to,
                'title' => $this->title,
                'description' => $this->description,
                'image_path' => $imagePath,
            ]);
        }

        $this->reset(['editingId', 'title', 'description', 'image']);
        $this->rank_from = 1;
        $this->rank_to = 1;

        session()->flash('success', 'تم حفظ الجائزة.');
    }

    public function delete(Prize $prize): void
    {
        abort_unless($prize->quiz_id === $this->quiz->id, 403);

        if ($prize->image_path) {
            Storage::disk('public')->delete($prize->image_path);
        }

        $prize->delete();
        session()->flash('success', 'تم حذف الجائزة.');
    }

    public function render()
    {
        return view('livewire.admin.prizes.manage-prizes', [
            'prizes' => $this->quiz->prizes()->orderBy('rank_from')->get(),
        ]);
    }
}
