<?php

declare(strict_types=1);

namespace iwantblood\player;

use pocketmine\Player;

class BloodLastPlayerManager {
    /** @var array<string, BloodLastPlayer> */
    private array $players = [];

    private BloodLastPlayerStorage $storage;

    public function __construct() {
        $this->storage = new BloodLastPlayerStorage();
    }

    public function addPlayer(Player $player): void{
        $uuid = $player->getUniqueId();
        $this->players[$uuid] = new BloodLastPlayer($player);
    }

    public function removePlayer(Player $player): void{
        $uuid = $player->getUniqueId();
        unset($this->players[$uuid]);
    }

    public function getPlayerByUuid(string $uuid): ?BloodLastPlayer{
        return $this->players[$uuid] ?? null;
    }


    /** @return array<string, BloodLastPlayer> */
    public function getPlayers(): array{
        return $this->players;
    }

    public function getStorage(): BloodLastPlayerStorage{
        return $this->storage;
    }
}
