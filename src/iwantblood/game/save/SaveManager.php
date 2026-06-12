<?php

declare(strict_types=1);

namespace iwantblood\game\save;

use iwantblood\Loader;
use pocketmine\Player;

class SaveManager {

    public function __construct(
        private Loader $loader
    ) {}

    public function saveGame(Player $player): bool{
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return false;

        $data = $bp->getData();
        $area = $this->loader->getAreaManager()->getArea($data->getCurrentArea());
        if ($area === null || !$area->isSavePoint()) {
            $player->sendMessage("§cВы не можете сохраниться здесь. Найдите точку сохранения.");
            return false;
        }

        // Force flush to disk
        $this->loader->getPlayerManager()->getStorage()->saveData($data);
        $this->loader->getPlayerManager()->getStorage()->flush($data->getPlayerName());

        $stats = $data->getStats();
        $player->sendMessage("§a✔ Игра сохранена!");
        $player->sendMessage("§7Здоровье: §c{$data->getHealth()}§7/§c100 §7| §7Уровень: §b{$stats->getLevel()} §7| §7Зона: §f{$area->getName()}");
        return true;
    }

    public function getSaveInfo(Player $player): string{
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return "§cНет данных.";

        $data = $bp->getData();
        $area = $this->loader->getAreaManager()->getArea($data->getCurrentArea());
        $areaName = $area !== null ? $area->getName() : "Неизвестно";
        $stats = $data->getStats();

        $text = "§6§l=== СОХРАНЕНИЕ ===§r\n";
        $text .= "§7Игрок: §f{$data->getPlayerName()}\n";
        $text .= "§7Здоровье: §c{$data->getHealth()}§7/§c100\n";
        $text .= "§7Уровень: §b{$stats->getLevel()} §7(§b{$stats->getExp()}§7/§b{$stats->getExpToNextLevel()} опыта)\n";
        $text .= "§7Монеты: §e{$stats->getMoney()}\n";
        $text .= "§7Локация: §f{$areaName}\n";
        $text .= "§7Предметов в инвентаре: §e" . count($data->getInventory()) . "\n";
        $text .= "§7Решено головоломок: §e" . count($data->getSolvedPuzzles()) . "\n";
        $text .= "§7Завершено квестов: §e" . count(array_filter($data->getQuestProgress(), fn($qp) => $qp->isComplete())) . "\n";

        return $text;
    }
}
