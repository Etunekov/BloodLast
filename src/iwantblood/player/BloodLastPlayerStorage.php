<?php

declare(strict_types=1);

namespace iwantblood\player;

use pocketmine\Player;

class BloodLastPlayerStorage{

    public function __construct(
        private Loader $loader
    ) {}

    public function fetchPlayerData(string $playerName): void{

    }
}
