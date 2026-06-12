<?php

declare(strict_types=1);

namespace iwantblood\player;

use pocketmine\Player;

class BloodLastPlayer{

    public function __construct(
        private Player $player
    ) {}

    public function getPlayer(): Player{
        return $this->player;
    }
}
