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

            $data = $bp->getData();
            $stats = $data->getStats();
            $area = $this->loader->getAreaManager()->getArea($data->getCurrentArea());
            $areaName = $area !== null ? $area->getName() : "Неизвестно";

            $healthBar = $this->getHealthBar($data->getHealth());
            $lines = [
                "§4§lBLOODLAST§r §8[v{$this->loader::VERSION}]",
                "§7{$areaName}",
                "§cHP: {$healthBar} §c{$data->getHealth()}§7/§c100",
                "§7Монеты: §e{$stats->getMoney()}  §7Уровень: §b{$stats->getLevel()}",
                ""
            ];

            // Active quest
            $hasQuest = false;
            foreach ($data->getQuestProgress() as $questId => $progress) {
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
                break; // Only show first active quest
            }

            if (!$hasQuest) {
                $lines[] = "§7Нет активного квеста.";
                $lines[] = "";
            }

            $lines[] = "§7Инвентарь: §e" . count($data->getInventory()) . " §7предметов";
            $lines[] = "§8/move | /use | /puzzle | /examine";

            $player->sendTip(implode("\n", $lines));
        }
    }

    private function getHealthBar(int $health): string{
        $bar = "";
        $fullBars = (int)($health / 10);
        for ($i = 0; $i < 10; $i++) {
            if ($i < $fullBars) {
                $bar .= ($i < 3) ? "§c█" : ($i < 7 ? "§e█" : "§a█");
            } else {
                $bar .= "§8█";
            }
        }
        return $bar;
    }
}
