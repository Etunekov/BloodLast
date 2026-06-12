<?php

declare(strict_types=1);

namespace iwantblood\player\data;

use iwantblood\game\area\AreaManager;

class BloodPlayerData {

    /** @var array<string, QuestProgress> */
    private array $questProgress = [];

    /** @var string[] */
    private array $inventory = [];

    /** @var string[] */
    private array $solvedPuzzles = [];

    /** @var array<string, int> */
    private array $leverProgress = [];

    private string $currentArea;
    private int $health = 100;

    public function __construct(
        private string $playerName,
        private string $uuid,
        private BloodPlayerStats $stats,
        array $questProgress = []
    ) {
        $this->questProgress = $questProgress;
        $this->currentArea = AreaManager::getDefaultAreaId();
    }

    public function getPlayerName(): string{ return $this->playerName; }
    public function getUniqueId(): string{ return $this->uuid; }
    public function getStats(): BloodPlayerStats{ return $this->stats; }

    public function getCurrentArea(): string{ return $this->currentArea; }
    public function setCurrentArea(string $area): void{ $this->currentArea = $area; }

    public function getHealth(): int{ return $this->health; }
    public function setHealth(int $health): void{ $this->health = max(0, min(100, $health)); }
    public function damage(int $amount): void{ $this->health = max(0, $this->health - $amount); }
    public function heal(int $amount): void{ $this->health = min(100, $this->health + $amount); }

    /** @return string[] */
    public function getInventory(): array{ return $this->inventory; }

    public function addItem(string $itemId): void{
        if (!in_array($itemId, $this->inventory, true)) {
            $this->inventory[] = $itemId;
        }
    }

    public function removeItem(string $itemId): void{
        $index = array_search($itemId, $this->inventory, true);
        if ($index !== false) {
            unset($this->inventory[$index]);
            $this->inventory = array_values($this->inventory);
        }
    }

    public function hasItem(string $itemId): bool{
        return in_array($itemId, $this->inventory, true);
    }

    /** @return string[] */
    public function getSolvedPuzzles(): array{ return $this->solvedPuzzles; }

    public function addSolvedPuzzle(string $puzzleId): void{
        if (!in_array($puzzleId, $this->solvedPuzzles, true)) {
            $this->solvedPuzzles[] = $puzzleId;
        }
    }

    public function getCurrentLeverIndex(string $puzzleId): int{
        return $this->leverProgress[$puzzleId] ?? 0;
    }

    public function advanceLeverProgress(string $puzzleId): void{
        $this->leverProgress[$puzzleId] = ($this->leverProgress[$puzzleId] ?? 0) + 1;
    }

    public function resetLeverProgress(string $puzzleId): void{
        unset($this->leverProgress[$puzzleId]);
    }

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
            "quests" => $questData,
            "currentArea" => $this->currentArea,
            "health" => $this->health,
            "inventory" => $this->inventory,
            "solvedPuzzles" => $this->solvedPuzzles,
            "leverProgress" => $this->leverProgress
        ];
    }

    public static function fromArray(array $data): self{
        $questProgress = [];
        foreach (($data["quests"] ?? []) as $key => $qpData) {
            $questProgress[$key] = QuestProgress::fromArray($qpData);
        }

        $instance = new self(
            playerName: (string)($data["playerName"] ?? ""),
            uuid: (string)($data["uuid"] ?? ""),
            stats: BloodPlayerStats::fromArray($data["stats"] ?? []),
            questProgress: $questProgress
        );

        $instance->currentArea = (string)($data["currentArea"] ?? AreaManager::getDefaultAreaId());
        $instance->health = (int)($data["health"] ?? 100);
        $instance->inventory = (array)($data["inventory"] ?? []);
        $instance->solvedPuzzles = (array)($data["solvedPuzzles"] ?? []);
        $instance->leverProgress = (array)($data["leverProgress"] ?? []);

        return $instance;
    }
}
