<?php

declare(strict_types=1);

namespace iwantblood\player\commands;

use iwantblood\Loader;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\Player;

class NPCCommand extends Command {

    public function __construct(
        private Loader $loader
    ) {
        parent::__construct("npc", "Взаимодействие с NPC", "/npc <id>");
        $this->setPermission("bloodlast.command.npc");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cТолько в игре.");
            return false;
        }

        if (!isset($args[0])) {
            $npcManager = $this->loader->getNPCManager();
            $sender->sendMessage("§6§lNPC поблизости:§r");
            foreach ($npcManager->getNPCs() as $id => $npc) {
                $sender->sendMessage(" §e/$label $id §7- {$npc->getName()}");
            }
            return true;
        }

        return $this->loader->getNPCManager()->interact($sender, $args[0]);
    }
}
