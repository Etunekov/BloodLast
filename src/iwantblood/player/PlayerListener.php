<?php

declare(strict_types=1);

namespace iwantblood\player;

use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;

class PlayerListener implements Listener {

    public function __construct(
        private BloodLastPlayerManager $manager
    ) {}

    public function onJoin(PlayerJoinEvent $event): void{
        $player = $event->getPlayer();
        $this->manager->addPlayer($player);
        $event->setJoinMessage(null);
    }

    public function onQuit(PlayerQuitEvent $event): void{
        $player = $event->getPlayer();
        $this->manager->removePlayer($player);
        $event->setQuitMessage(null);
    }
}
