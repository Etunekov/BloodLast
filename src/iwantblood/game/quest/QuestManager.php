<?php

declare(strict_types=1);

namespace iwantblood\game\quest;

use iwantblood\Loader;
use iwantblood\player\data\QuestProgress;
use pocketmine\item\Item;
use pocketmine\Player;
use pocketmine\utils\Config;

class QuestManager {

    /** @var array<string, Quest> */
    private array $quests = [];

    private Config $config;

    public function __construct(
        private Loader $loader
    ) {
        $this->config = new Config($this->loader->getDataFolder() . "quests.yml", Config::YAML);
        $this->loadQuests();
    }

    private function loadQuests(): void{
        $data = $this->config->getAll();
        if (empty($data)) {
            $this->generateDefaultQuests();
            return;
        }

        foreach ($data as $id => $questData) {
            $questData["id"] = $id;
            $this->quests[$id] = Quest::fromArray($questData);
        }
    }

    private function generateDefaultQuests(): void{
        $defaults = [
            "escape_mansion" => [
                "name" => "Побег из особняка",
                "description" => "Выберитесь из проклятого особняка. Найдите выход через ритуальный зал.",
                "story" => "§8[Дневник]§r\n\n§7Я очнулся в этом жутком месте.\nОсобняк дышит. Стены помнят боль.\nНужно выбраться. Любой ценой.",
                "chapter" => 1,
                "objectives" => [
                    ["type" => "reach", "target" => "ritual_room", "amount" => 1, "display" => "Добраться до ритуального зала"],
                    ["type" => "reach", "target" => "exit", "amount" => 1, "display" => "Покинуть особняк"]
                ],
                "reward" => ["money" => 500, "exp" => 200]
            ],
            "library_secret" => [
                "name" => "Тайна библиотеки",
                "description" => "Найдите тайный проход в библиотеке.",
                "story" => "§8[Записка на столе]§r\n\n§7«За шкафом есть проход. Но нужен старый ключ.\nКлюч у Генерала. Он никогда не расстаётся с ним.»",
                "chapter" => 1,
                "required" => "escape_mansion",
                "objectives" => [
                    ["type" => "reach", "target" => "hidden_corridor", "amount" => 1, "display" => "Найти тайный коридор"]
                ],
                "reward" => ["money" => 300, "exp" => 100, "items" => ["0" => 1]] // item id 0 = AIR for now
            ],
            "light_in_darkness" => [
                "name" => "Свет во тьме",
                "description" => "Восстановите электричество, чтобы открыть путь наверх.",
                "story" => "§8[Шёпот]§r\n\n§7«Выключи свет... нет, включи... нет...\nПросто найди правильную последовательность. Или умри в темноте.»",
                "chapter" => 1,
                "required" => "escape_mansion",
                "objectives" => [
                    ["type" => "puzzle", "target" => "lights_puzzle", "amount" => 1, "display" => "Решить головоломку с рычагами"]
                ],
                "reward" => ["money" => 200, "exp" => 150]
            ],
            "symbol_gate" => [
                "name" => "Врата символов",
                "description" => "Разгадайте загадку символов, чтобы войти в ритуальный зал.",
                "story" => "§8[Гравировка на двери]§r\n\n§7Четыре символа. Один ответ.\nΔ — Это начало всего.\n○ — Бесконечность без границ.\n◈ — Судьба, что нельзя разбить.\n☆ — Свет в конце пути.\n\nЧто видит всех, но не видит себя?",
                "chapter" => 1,
                "required" => "library_secret",
                "objectives" => [
                    ["type" => "puzzle", "target" => "symbol_puzzle", "amount" => 1, "display" => "Решить загадку символов"]
                ],
                "reward" => ["money" => 250, "exp" => 150, "items" => ["277" => 1]] // 277 = IRON_SWORD? no, just use 0 placeholder
            ]
        ];

        $this->config->setAll($defaults);
        $this->config->save();
        $this->loadQuests();
    }

    public function getQuest(string $id): ?Quest{
        return $this->quests[$id] ?? null;
    }

    /** @return Quest[] */
    public function getQuests(): array{
        return $this->quests;
    }

    /** @return Quest[] */
    public function getQuestsByChapter(int $chapter): array{
        return array_filter($this->quests, fn(Quest $q) => $q->getChapter() === $chapter);
    }

    public function getAvailableQuests(Player $player): array{
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return [];

        $questProgress = $bp->getData()->getQuestProgress();
        $completedQuestIds = array_keys(array_filter(
            $questProgress, fn(QuestProgress $qp) => $qp->isComplete()
        ));

        $available = [];
        foreach ($this->quests as $id => $quest) {
            $progress = $questProgress[$id] ?? null;

            if ($progress !== null && $progress->isComplete()) {
                continue;
            }
            if ($progress !== null && $progress->getStatus() === Quest::STATUS_ACTIVE) {
                $available[$id] = $quest;
                continue;
            }

            $req = $quest->getRequiredQuestId();
            if ($req !== null && !in_array($req, $completedQuestIds, true)) {
                continue;
            }

            $available[$id] = $quest;
        }

        return $available;
    }

    public function acceptQuest(Player $player, string $questId): bool{
        $quest = $this->getQuest($questId);
        if ($quest === null) return false;

        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return false;

        $progress = $bp->getData()->getQuestProgressFor($questId);
        if ($progress !== null && $progress->getStatus() !== Quest::STATUS_AVAILABLE) {
            return false;
        }

        $newProgress = new QuestProgress($questId, Quest::STATUS_ACTIVE);
        $bp->getData()->addQuestProgress($newProgress);
        return true;
    }

    public function completeQuest(Player $player, string $questId): bool{
        $quest = $this->getQuest($questId);
        if ($quest === null) return false;

        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return false;

        $progress = $bp->getData()->getQuestProgressFor($questId);
        if ($progress === null || $progress->getStatus() !== Quest::STATUS_ACTIVE) {
            return false;
        }

        if (!$this->checkObjectiveCompletion($progress, $quest)) {
            return false;
        }

        $progress->setStatus(Quest::STATUS_COMPLETED);
        $progress->setCompletedAt(time());

        $reward = $quest->getReward();
        $stats = $bp->getData()->getStats();
        $stats->setMoney($stats->getMoney() + $reward->getMoney());
        $stats->setExp($stats->getExp() + $reward->getExp());

        foreach ($reward->getItems() as $itemId => $amount) {
            $item = Item::get((int)$itemId, 0, $amount);
            $player->getInventory()->addItem($item);
        }

        $player->sendMessage("§a✔ Квест §e{$quest->getName()}§a завершён!");
        $player->sendMessage("§6+{$reward->getMoney()} монет | +{$reward->getExp()} опыта");

        return true;
    }

    public function checkObjectiveCompletion(QuestProgress $progress, Quest $quest): bool{
        foreach ($quest->getObjectives() as $objective) {
            $current = $progress->getObjectiveProgressFor($objective->getTarget());
            if ($current < $objective->getRequiredAmount()) {
                return false;
            }
        }
        return true;
    }

    public function checkReachObjectives(Player $player, string $target): void{
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return;

        foreach ($bp->getData()->getQuestProgress() as $questId => $progress) {
            if ($progress->getStatus() !== Quest::STATUS_ACTIVE) continue;

            $quest = $this->getQuest($questId);
            if ($quest === null) continue;

            foreach ($quest->getObjectives() as $objective) {
                if ($objective->getType() !== QuestObjective::TYPE_REACH) continue;
                if ($objective->getTarget() !== $target) continue;

                $progress->incrementObjective($target);
                $current = $progress->getObjectiveProgressFor($target);
                $player->sendMessage("§8[§e{$quest->getName()}§8] {$objective->getProgressText($current)}");

                if ($current >= $objective->getRequiredAmount()) {
                    $this->checkAndComplete($player, $questId);
                }
            }
        }
    }

    public function checkPuzzleObjectives(Player $player, string $puzzleId): void{
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return;

        foreach ($bp->getData()->getQuestProgress() as $questId => $progress) {
            if ($progress->getStatus() !== Quest::STATUS_ACTIVE) continue;

            $quest = $this->getQuest($questId);
            if ($quest === null) continue;

            foreach ($quest->getObjectives() as $objective) {
                if ($objective->getType() !== QuestObjective::TYPE_PUZZLE) continue;
                if ($objective->getTarget() !== $puzzleId) continue;

                $progress->incrementObjective($puzzleId);
                $current = $progress->getObjectiveProgressFor($puzzleId);
                $player->sendMessage("§8[§e{$quest->getName()}§8] {$objective->getProgressText($current)}");

                if ($current >= $objective->getRequiredAmount()) {
                    $this->checkAndComplete($player, $questId);
                }
            }
        }
    }

    public function checkQuestCompletion(Player $player): void{
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return;

        foreach ($bp->getData()->getQuestProgress() as $questId => $progress) {
            if ($progress->getStatus() !== Quest::STATUS_ACTIVE) continue;

            $quest = $this->getQuest($questId);
            if ($quest === null) continue;

            if ($this->checkObjectiveCompletion($progress, $quest)) {
                // Don't auto-complete, let quest-specific triggers handle it
            }
        }
    }

    private function checkAndComplete(Player $player, string $questId): void{
        $quest = $this->getQuest($questId);
        if ($quest === null) return;

        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return;

        $progress = $bp->getData()->getQuestProgressFor($questId);
        if ($progress === null) return;

        if ($this->checkObjectiveCompletion($progress, $quest)) {
            $this->completeQuest($player, $questId);
        }
    }
}
