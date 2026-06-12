<?php

declare(strict_types=1);

namespace iwantblood\player\commands;

use iwantblood\Loader;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\Player;

class MoveCommand extends Command {

    public function __construct(
        private Loader $loader
    ) {
        parent::__construct("move", "Переместиться по локации", "/move <направление>");
        $this->setAliases(["go", "идти"]);
        $this->setPermission("bloodlast.command.move");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cТолько в игре.");
            return false;
        }

        if (!isset($args[0])) {
            $sender->sendMessage("§cИспользование: /move <направление>");
            $sender->sendMessage("§7Пример: /move север");
            return false;
        }

        $direction = strtolower(implode(" ", $args));
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($sender);
        if ($bp === null) return false;

        return $this->loader->getAreaManager()->movePlayer($sender, $direction, $bp->getData());
    }
}
