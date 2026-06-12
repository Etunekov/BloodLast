<?php

declare(strict_types=1);

namespace iwantblood\player\commands;

use iwantblood\Loader;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\Player;

class SaveCommand extends Command {

    public function __construct(
        private Loader $loader
    ) {
        parent::__construct("save", "Сохранить игру", "/save");
        $this->setPermission("bloodlast.command.save");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cТолько в игре.");
            return false;
        }

        return $this->loader->getSaveManager()->saveGame($sender);
    }
}
