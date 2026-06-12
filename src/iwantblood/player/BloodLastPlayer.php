<?php

declare(strict_types=1);

namespace iwantblood\player;

use iwantblood\player\data\BloodPlayerData;
use pocketmine\Player;

class BloodLastPlayer{

    public function __construct(
        private Player $player,
        private BloodPlayerData $data
    ) {}

    public function getPlayer(): Player{
        return $this->player;
    }

    public function getData(): BloodPlayerData{
        return $this->data;
    }
}
