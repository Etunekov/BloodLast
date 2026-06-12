<?php

declare(strict_types=1);

namespace iwantblood\player\data;

class BloodPlayerData {

    /** @var array<string, QuestProgress> */
    private array $questProgress = [];

    public function __construct(
        private string $playerName,
        private string $uuid,
        private BloodPlayerStats $stats,
        array $questProgress = []
    ) {
        $this->questProgress = $questProgress;
    }

    public function getPlayerName(): string{ return $this->playerName; }
    public function getUniqueId(): string{ return $this->uuid; }
    public function getStats(): BloodPlayerStats{ return $this->stats; }

    /** @return array<string, QuestProgress> */
    public function getQuestProgress(): array{ return $this->questProgress; }

    public function getQuestProgressFor(string $questId): ?QuestProgress{
        return $this->questProgress[$questId] ?? null;
    }

    public function addQuestProgress(QuestProgress $progress): void{
        $this->questProgress[$progress->getQuestId()] = $progress;
    }

    public function hasCompletedQuest(string $questId): bool{
        $qp = $this->questProgress[$questId] ?? null;
        return $qp !== null && $qp->isComplete();
    }

    public function toArray(): array{
        $questData = [];
        foreach ($this->questProgress as $qp) {
            $questData[$qp->getQuestId()] = $qp->toArray();
        }

        return [
            "playerName" => $this->playerName,
            "uuid" => $this->uuid,
            "stats" => $this->stats->toArray(),
            "quests" => $questData
        ];
    }

    public static function fromArray(array $data): self{
        $questProgress = [];
        foreach (($data["quests"] ?? []) as $key => $qpData) {
            $questProgress[$key] = QuestProgress::fromArray($qpData);
        }

        return new self(
            playerName: (string)($data["playerName"] ?? ""),
            uuid: (string)($data["uuid"] ?? ""),
            stats: BloodPlayerStats::fromArray($data["stats"] ?? []),
            questProgress: $questProgress
        );
    }
}
