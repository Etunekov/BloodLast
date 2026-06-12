<?php

declare(strict_types=1);

namespace iwantblood\player\commands;

use iwantblood\Loader;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\Player;

class UseCommand extends Command {

    public function __construct(
        private Loader $loader
    ) {
        parent::__construct("use", "Использовать предмет", "/use <предмет>");
        $this->setAliases(["использовать"]);
        $this->setPermission("bloodlast.command.use");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cТолько в игре.");
            return false;
        }

        if (!isset($args[0])) {
            $sender->sendMessage("§cИспользование: /use <предмет> [цель]");
            $sender->sendMessage("§c/use heal <предмет> §7- восстановить здоровье");
            $sender->sendMessage("§c/use <предмет> §7- применить предмет");
            return false;
        }

        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($sender);
        if ($bp === null) return false;

        $sub = strtolower($args[0]);
        $target = $args[1] ?? "";

        if ($sub === "heal" && $target !== "") {
            return $this->loader->getItemManager()->useItem($sender, $target, "", "heal");
        }

        return $this->loader->getItemManager()->useItem($sender, $args[0], $target, "use");
    }
}
