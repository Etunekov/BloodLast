<?php

declare(strict_types=1);

namespace iwantblood\player\commands;

use iwantblood\Loader;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\Player;

class InventoryCommand extends Command {

    public function __construct(
        private Loader $loader
    ) {
        parent::__construct("inventory", "Инвентарь", "/inventory");
        $this->setAliases(["inv", "i"]);
        $this->setPermission("bloodlast.command.inventory");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cТолько в игре.");
            return false;
        }

        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($sender);
        if ($bp === null) return false;

        $data = $bp->getData();
        $inv = $data->getInventory();

        $sender->sendMessage("§6§l═══ ИНВЕНТАРЬ ═══§r");
        $sender->sendMessage("§7Здоровье: §c{$data->getHealth()}§7/§c100");
        $sender->sendMessage("");

        if (empty($inv)) {
            $sender->sendMessage("§7Пусто.");
        } else {
            foreach ($inv as $itemId) {
                $name = $this->loader->getItemManager()->getItemName($itemId);
                $sender->sendMessage(" §f• {$name} §8[§7{$itemId}§8]");
            }
        }

        $sender->sendMessage("");
        $sender->sendMessage("§7Используйте §f/use <предмет>§7, §f/examine <предмет>§7");
        return true;
    }
}
