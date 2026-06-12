<?php

declare(strict_types=1);

namespace iwantblood\player\commands;

use iwantblood\Loader;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\Player;

class ExamineCommand extends Command {

    public function __construct(
        private Loader $loader
    ) {
        parent::__construct("examine", "Осмотреть предмет", "/examine <предмет>");
        $this->setAliases(["осмотреть", "check"]);
        $this->setPermission("bloodlast.command.examine");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cТолько в игре.");
            return false;
        }

        if (!isset($args[0])) {
            $sender->sendMessage("§cИспользование: /examine <предмет>");
            $sender->sendMessage("§7Пример: /examine old_key");
            return false;
        }

        return $this->loader->getItemManager()->useItem($sender, $args[0], "", "examine");
    }
}
