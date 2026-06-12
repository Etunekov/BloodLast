<?php

declare(strict_types=1);

namespace iwantblood\task;

use iwantblood\Loader;
use pocketmine\scheduler\Task;

class TipBoardTask extends Task{

    public function __construct(
        private Loader $loader
    ) {}

    public function onRun($currentTick): void{
        foreach ($this->loader->getServer()->getOnlinePlayers() as $player) {
            /** TODO
             *
             * GAME_NAME
             * Money: ...
             * Level: ... [Exp/Needed exp]
             *
             * Target: ...
             * Mission progress [0/100]
             */
        }
    }
}