<?php

declare(strict_types=1);

namespace iwantblood\game\quest;

use iwantblood\Loader;
use iwantblood\player\data\QuestProgress;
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
            "first_blood" => [
                "name" => "Первая кровь",
                "description" => "Убейте 3 зомби, чтобы доказать свою силу",
                "story" => "§8[Архив миссий]§r\n\n§7Добро пожаловать в §cBloodLast§7.\nМир на грани уничтожения. Ты — последняя надежда.\nДокажи, что достоин выжить.",
                "chapter" => 1,
                "objectives" => [
                    ["type" => "kill", "target" => "Zombie", "amount" => 3, "display" => "Зомби"]
                ],
                "reward" => ["money" => 100, "exp" => 50]
            ],
            "supplies" => [
                "name" => "Критические припасы",
                "description" => "Соберите ресурсы для выживания",
                "story" => "§8[Связь с базой]§r\n\n§7Отлично, боец. Но одной крови мало.\nНам нужно снаряжение. Собери всё, что найдёшь.",
                "chapter" => 1,
                "required" => "first_blood",
                "objectives" => [
                    ["type" => "gather", "target" => "IRON_INGOT", "amount" => 5, "display" => "Железные слитки"],
                    ["type" => "gather", "target" => "APPLE", "amount" => 10, "display" => "Яблоки"]
                ],
                "reward" => ["money" => 150, "exp" => 75, "items" => ["STONE_SWORD" => 1]]
            ],
            "dark_forest" => [
                "name" => "Тёмный лес",
                "description" => "Исследуйте Тёмный лес и уничтожьте скелетов-разведчиков",
                "story" => "§8[Разведка]§r\n\n§7По нашим данным, в северном лесу засели скелеты.\nОни готовят атаку на базу. Уничтожь их, пока не поздно.",
                "chapter" => 1,
                "required" => "supplies",
                "objectives" => [
                    ["type" => "kill", "target" => "Skeleton", "amount" => 5, "display" => "Скелеты"],
                    ["type" => "kill", "target" => "Creeper", "amount" => 1, "display" => "Крипер"]
                ],
                "reward" => ["money" => 300, "exp" => 150, "items" => ["IRON_SWORD" => 1]]
            ],
            "survivor" => [
                "name" => "Выживший",
                "description" => "Достигните 5-го уровня",
                "story" => "§8[Штаб]§r\n\n§7Ты показал себя настоящим бойцом.\nНо это только начало. Стань сильнее.\nДостигни 5 уровня — и получишь доступ к новым заданиям.",
                "chapter" => 1,
                "required" => "dark_forest",
                "objectives" => [
                    ["type" => "reach", "target" => "level_5", "amount" => 1, "display" => "Уровень 5"]
                ],
                "reward" => ["money" => 500, "exp" => 300, "items" => ["CHAINMAIL_CHESTPLATE" => 1]]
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
            $item = \pocketmine\item\Item::get((int)$itemId, 0, $amount);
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
}
