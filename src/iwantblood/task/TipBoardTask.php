<?php

declare(strict_types=1);

namespace iwantblood\task;

use iwantblood\game\quest\Quest;
use iwantblood\Loader;
use pocketmine\scheduler\Task;

class TipBoardTask extends Task{

    public function __construct(
        private Loader $loader
    ) {}

    public function onRun($currentTick): void{
        foreach ($this->loader->getServer()->getOnlinePlayers() as $player) {
            $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
            if ($bp === null) continue;

            $stats = $bp->getData()->getStats();
            $lines = [
                "§6§lBloodLast §r§7[v{$this->loader::VERSION}]§r",
                "§7Монеты: §e{$stats->getMoney()}  §7Уровень: §b{$stats->getLevel()}",
                "§7Опыт: §b{$stats->getExp()}§7/§b{$stats->getExpToNextLevel()}  §7Убийств: §c{$stats->getKills()}",
                ""
            ];

            // Show active quest progress
            $hasQuest = false;
            foreach ($bp->getData()->getQuestProgress() as $questId => $progress) {
                if ($progress->getStatus() !== Quest::STATUS_ACTIVE) continue;

                $quest = $this->loader->getQuestManager()->getQuest($questId);
                if ($quest === null) continue;

                $hasQuest = true;
                $lines[] = "§e§l✦ {$quest->getName()}§r";
                foreach ($quest->getObjectives() as $obj) {
                    $current = $progress->getObjectiveProgressFor($obj->getTarget());
                    $lines[] = " " . $obj->getProgressText($current);
                }
                $lines[] = "";
            }

            if (!$hasQuest) {
                $lines[] = "§7Нет активного квеста.";
                $lines[] = "§7Используйте §e/quest list§7";
                $lines[] = "";
            }

            $lines[] = "§7Online: §a{$this->loader->getServer()->getOnlinePlayers()}";

            $player->sendTip(implode("\n", $lines));
        }
    }
}
