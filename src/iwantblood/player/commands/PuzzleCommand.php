<?php

declare(strict_types=1);

namespace iwantblood\player\commands;

use iwantblood\Loader;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\Player;

class PuzzleCommand extends Command {

    public function __construct(
        private Loader $loader
    ) {
        parent::__construct("puzzle", "Головоломки", "/puzzle <view|answer|lever>");
        $this->setPermission("bloodlast.command.puzzle");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cТолько в игре.");
            return false;
        }

        if (!isset($args[0])) {
            $sender->sendMessage("§cИспользование:");
            $sender->sendMessage("§e/puzzle view <id> §7- посмотреть головоломку");
            $sender->sendMessage("§e/puzzle answer <id> <ответ> §7- ответить на загадку");
            $sender->sendMessage("§e/puzzle lever <id> <влево|вправо> §7- потянуть рычаг");
            return false;
        }

        $sub = $args[0];
        $puzzleId = $args[1] ?? "";

        return match ($sub) {
            "view" => $this->viewPuzzle($sender, $puzzleId),
            "answer" => $this->answerRiddle($sender, $puzzleId, $args[2] ?? ""),
            "lever" => $this->pullLever($sender, $puzzleId, $args[2] ?? ""),
            default => false
        };
    }

    private function viewPuzzle(Player $player, string $id): bool{
        if ($id === "") {
            $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
            if ($bp === null) return false;

            $area = $this->loader->getAreaManager()->getArea($bp->getData()->getCurrentArea());
            if ($area === null) return false;

            $solved = $bp->getData()->getSolvedPuzzles();
            $player->sendMessage("§6§lГоловоломки рядом:");
            $found = false;
            foreach ($area->getDoors() as $door) {
                if ($door->getLockType() === "puzzle" && $door->getLockId() !== null) {
                    $puzzle = $this->loader->getPuzzleManager()->getPuzzle($door->getLockId());
                    if ($puzzle !== null) {
                        $status = in_array($puzzle->getId(), $solved, true) ? "§a[Решена]" : "§e[/puzzle view {$puzzle->getId()}]";
                        $player->sendMessage(" §f{$puzzle->getName()} {$status}");
                        $found = true;
                    }
                }
            }
            if (!$found) {
                $player->sendMessage("§7Рядом нет активных головоломок.");
            }
            return true;
        }

        $puzzle = $this->loader->getPuzzleManager()->getPuzzle($id);
        if ($puzzle === null) {
            $player->sendMessage("§cГоловоломка не найдена.");
            return false;
        }

        $this->loader->getPuzzleManager()->showPuzzle($player, $puzzle);
        return true;
    }

    private function answerRiddle(Player $player, string $id, string $answer): bool{
        if ($id === "" || $answer === "") {
            $player->sendMessage("§cИспользование: /puzzle answer <id> <ответ>");
            return false;
        }

        return $this->loader->getPuzzleManager()->solveRiddle($player, $id, $answer);
    }

    private function pullLever(Player $player, string $id, string $direction): bool{
        if ($id === "" || $direction === "") {
            $player->sendMessage("§cИспользование: /puzzle lever <id> <влево|вправо>");
            return false;
        }

        return $this->loader->getPuzzleManager()->pullLever($player, $id, $direction);
    }
}
