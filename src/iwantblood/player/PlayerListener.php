<?php

declare(strict_types=1);

namespace iwantblood\player;

use iwantblood\game\area\AreaManager;
use iwantblood\game\quest\Quest;
use iwantblood\game\quest\QuestObjective;
use iwantblood\Loader;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\item\Item;
use pocketmine\Player;

class PlayerListener implements Listener {

    private const HORROR_MESSAGES = [
        "§8Тьма сгущается вокруг тебя...",
        "§8Ты слышишь шёпот из стены...",
        "§8Что-то скребётся за дверью...",
        "§8Твоё сердце бешено колотится.",
        "§8В зеркале промелькнул силуэт...",
        "§8Шаги затихают за твоей спиной.",
        "§8Воздух становится холоднее.",
        "§8Чьи-то пальцы коснулись твоего плеча...",
        "§8Из темноты доносится детский смех.",
        "§8Свеча погасла сама собой."
    ];

    public function __construct(
        private BloodLastPlayerManager $manager,
        private Loader $loader
    ) {}

    public function onJoin(PlayerJoinEvent $event): void{
        $player = $event->getPlayer();
        $this->manager->addPlayer($player);
        $event->setJoinMessage(null);

        $bp = $this->manager->getPlayerByPlayer($player);
        if ($bp === null) return;

        $area = $this->loader->getAreaManager()->getArea($bp->getData()->getCurrentArea());
        if ($area !== null) {
            $this->loader->getAreaManager()->displayArea($player, $area);
        }

        $player->sendMessage("§6§l=== BloodLast ===§r");
        $player->sendMessage("§7Хоррор на выживание с головоломками.");
        $player->sendMessage("§e/move §7- перемещение | §e/use §7- предметы §e/puzzle §7- головоломки");
    }

    public function onQuit(PlayerQuitEvent $event): void{
        $player = $event->getPlayer();
        $this->manager->removePlayer($player);
        $event->setQuitMessage(null);
    }

    public function onEntityDeath(EntityDeathEvent $event): void{
        $entity = $event->getEntity();
        $cause = $entity->getLastDamageCause();

        if ($cause instanceof EntityDamageByEntityEvent) {
            $damager = $cause->getDamager();
            if ($damager instanceof Player) {
                $this->handleKill($damager, $entity);
            }
        }
    }

    public function onEntityDamage(EntityDamageByEntityEvent $event): void{
        if ($event->getDamager() instanceof Player) {
            // Player attacking - apply horror effect
            $damager = $event->getDamager();
            if (mt_rand(1, 5) === 1) {
                $damager->sendTip("§c💀 " . self::HORROR_MESSAGES[array_rand(self::HORROR_MESSAGES)]);
            }
        }

        $entity = $event->getEntity();
        if ($entity instanceof Player) {
            $bp = $this->manager->getPlayerByPlayer($entity);
            if ($bp === null) return;

            $data = $bp->getData();
            $finalDamage = $event->getFinalDamage();
            $data->damage((int)$finalDamage);

            if ($data->getHealth() <= 20) {
                $entity->sendTip("§c⚠ ОПАСНОСТЬ! Здоровье: {$data->getHealth()}/100");
                $entity->setHealth(20); // Keep PM health high to avoid death, game manages it
            }

            if ($data->getHealth() <= 0) {
                $this->handlePlayerDeath($entity, $event);
            }
        }
    }

    private function handleKill(Player $player, \pocketmine\entity\Entity $entity): void{
        $bp = $this->manager->getPlayerByPlayer($player);
        if ($bp === null) return;

        $stats = $bp->getData()->getStats();
        $stats->addKill();
        $stats->addMoney(10);

        $entityName = $entity->getName();
        $player->sendMessage("§a✔ Убит §e$entityName §a(+10 монет)");

        // Random drop on kill
        if (mt_rand(1, 3) <= 1) {
            $drops = ["bone", "rotten_flesh", "string", "herb"];
            $drop = $drops[array_rand($drops)];
            $player->getInventory()->addItem(Item::get($this->getItemIdFromName($drop), 0, 1));
        }

        $entityType = (new \ReflectionClass($entity))->getShortName();
        $this->updateQuestObjectives($player, QuestObjective::TYPE_KILL, $entityType);
        $this->updateQuestObjectives($player, QuestObjective::TYPE_KILL, $entity->getName());
    }

    private function getItemIdFromName(string $name): int{
        return match ($name) {
            "bone" => Item::BONE,
            "rotten_flesh" => Item::ROTTEN_FLESH,
            "string" => Item::STRING,
            "herb" => Item::NETHER_WART, // placeholder
            default => Item::STICK
        };
    }

    private function handlePlayerDeath(Player $player, EntityDamageByEntityEvent $event): void{
        $bp = $this->manager->getPlayerByPlayer($player);
        if ($bp === null) return;

        $data = $bp->getData();
        $data->setHealth(100);
        $data->getStats()->addDeath();

        $killer = $event->getDamager();
        $killerName = $killer instanceof Player ? $killer->getName() : "монстр";

        $player->sendMessage("§4§lТЫ УМЕР!§r §7Тебя убил §c{$killerName}");
        $player->sendMessage("§7Возвращаемся к последней точке сохранения...");

        // Reset to spawn area or saved area
        $area = $this->loader->getAreaManager()->getArea(AreaManager::getDefaultAreaId());
        if ($area !== null) {
            $data->setCurrentArea($area->getId());
            $this->loader->getAreaManager()->displayArea($player, $area);
        }
    }

    private function updateQuestObjectives(Player $player, string $objectiveType, string $target): void{
        $bp = $this->manager->getPlayerByPlayer($player);
        if ($bp === null) return;

        $qm = $this->loader->getQuestManager();

        foreach ($bp->getData()->getQuestProgress() as $questId => $progress) {
            if ($progress->getStatus() !== Quest::STATUS_ACTIVE) continue;

            $quest = $qm->getQuest($questId);
            if ($quest === null) continue;

            foreach ($quest->getObjectives() as $objective) {
                if ($objective->getType() !== $objectiveType) continue;
                if ($objective->getTarget() !== $target) continue;

                $progress->incrementObjective($target);
                $current = $progress->getObjectiveProgressFor($target);
                $required = $objective->getRequiredAmount();

                $player->sendMessage("§8[§e{$quest->getName()}§8] {$objective->getProgressText($current)}");

                if ($current >= $required && $qm->checkObjectiveCompletion($progress, $quest)) {
                    $qm->completeQuest($player, $questId);
                }
            }
        }
    }
}
