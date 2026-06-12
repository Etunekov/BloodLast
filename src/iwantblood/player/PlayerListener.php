<?php

declare(strict_types=1);

namespace iwantblood\player;

use iwantblood\game\quest\Quest;
use iwantblood\game\quest\QuestObjective;
use iwantblood\Loader;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\Player;

class PlayerListener implements Listener {

    public function __construct(
        private BloodLastPlayerManager $manager,
        private Loader $loader
    ) {}

    public function onJoin(PlayerJoinEvent $event): void{
        $player = $event->getPlayer();
        $this->manager->addPlayer($player);
        $event->setJoinMessage(null);

        $player->sendMessage("§6§l=== BloodLast ===§r");
        $player->sendMessage("§7Добро пожаловать в мир кровопролития.");
        $player->sendMessage("§e/quest §7- квесты | §e/npc §7- NPC | §e/story §7- сюжет");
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

    private function handleKill(Player $player, \pocketmine\entity\Entity $entity): void{
        $bp = $this->manager->getPlayerByPlayer($player);
        if ($bp === null) return;

        $stats = $bp->getData()->getStats();
        $stats->addKill();
        $stats->addMoney(10);

        $entityName = $entity->getName();
        $player->sendMessage("§a✔ Убит §e$entityName §a(+10 монет)");

        // Update quest objectives for kill type
        $entityType = (new \ReflectionClass($entity))->getShortName();
        $this->updateQuestObjectives($player, QuestObjective::TYPE_KILL, $entityType);
        $this->updateQuestObjectives($player, QuestObjective::TYPE_KILL, $entity->getName());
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
