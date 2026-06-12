<?php

declare(strict_types=1);

namespace iwantblood\player;

use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;

class PlayerListener implements Listener {

    public function onJoin(PlayerJoinEvent $event): void{
        $player = $event->getPlayer();


        $event->setJoinMessage(null);
    }

    public function onQuit(PlayerQuitEvent $event): void{
        $player = $event->getPlayer();


        $event->setQuitMessage(null);
    }

}