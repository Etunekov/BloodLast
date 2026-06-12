<?php

declare(strict_types=1);

namespace iwantblood\player\data;

use iwantblood\game\quest\Quest;

class QuestProgress {

    /** @param array<string, int> $objectiveProgress [objectiveTarget => currentAmount] */
    public function __construct(
        private string $questId,
        private string $status = "locked",
        private array $objectiveProgress = [],
        private int $completedAt = 0
    ) {}

    public function getQuestId(): string{ return $this->questId; }
    public function getStatus(): string{ return $this->status; }
    public function setStatus(string $status): void{ $this->status = $status; }

    /** @return array<string, int> */
    public function getObjectiveProgress(): array{ return $this->objectiveProgress; }

    public function getObjectiveProgressFor(string $target): int{
        return $this->objectiveProgress[$target] ?? 0;
    }

    public function incrementObjective(string $target, int $amount = 1): void{
        $this->objectiveProgress[$target] = ($this->objectiveProgress[$target] ?? 0) + $amount;
    }

    public function getCompletedAt(): int{ return $this->completedAt; }
    public function setCompletedAt(int $time): void{ $this->completedAt = $time; }

    public function isComplete(): bool{
        return $this->status === Quest::STATUS_COMPLETED;
    }

    public function toArray(): array{
        return [
            "questId" => $this->questId,
            "status" => $this->status,
            "progress" => $this->objectiveProgress,
            "completedAt" => $this->completedAt
        ];
    }

    public static function fromArray(array $data): self{
        return new self(
            questId: (string)($data["questId"] ?? ""),
            status: (string)($data["status"] ?? "locked"),
            objectiveProgress: (array)($data["progress"] ?? []),
            completedAt: (int)($data["completedAt"] ?? 0)
        );
    }
}
