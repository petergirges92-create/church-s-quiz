<?php

namespace App\DTOs;

class ImportResult
{
    public int $addedCount = 0;
    public array $skipped = [];
    public array $failed = [];

    public function addSuccess(): void
    {
        $this->addedCount++;
    }

    public function addSkipped(int $index, string $reason): void
    {
        $this->skipped[] = ['index' => $index, 'reason' => $reason];
    }

    public function addFailed(int $index, array $errors): void
    {
        $this->failed[] = ['index' => $index, 'errors' => $errors];
    }

    public function toArray(): array
    {
        return [
            'added' => $this->addedCount,
            'skipped_count' => count($this->skipped),
            'failed_count' => count($this->failed),
            'skipped' => $this->skipped,
            'failed' => $this->failed,
        ];
    }
}
