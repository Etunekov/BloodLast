<?php

declare(strict_types=1);

namespace iwantblood\player;

use iwantblood\Loader;
use pocketmine\Player;

class BloodLastPlayerManager {
    /** @var array<string, BloodLastPlayer> */
    private array $players = [];

    private BloodLastPlayerStorage $storage;

    public function __construct(
        private Loader $loader
    ) {
        $this->storage = new BloodLastPlayerStorage($loader);
    }

    public function addPlayer(Player $player): void{
        $uuid = $player->getUniqueId()->toString();
        $data = $this->storage->loadData($player->getName(), $uuid);
        $this->players[$uuid] = new BloodLastPlayer($player, $data);
    }

    public function removePlayer(Player $player): void{
        $uuid = $player->getUniqueId()->toString();
        $bp = $this->players[$uuid] ?? null;
        if ($bp !== null) {
            $this->storage->saveData($bp->getData());
            $this->storage->flush($bp->getData()->getPlayerName());
        }
        unset($this->players[$uuid]);
    }

    public function getPlayerByUuid(string $uuid): ?BloodLastPlayer{
        return $this->players[$uuid] ?? null;
    }

    public function getPlayerByPlayer(Player $player): ?BloodLastPlayer{
        return $this->players[$player->getUniqueId()->toString()] ?? null;
    }

    /** @return array<string, BloodLastPlayer> */
    public function getPlayers(): array{
        return $this->players;
    }

    public function getStorage(): BloodLastPlayerStorage{
        return $this->storage;
    }

    public function saveAll(): void{
        foreach ($this->players as $bp) {
            $this->storage->saveData($bp->getData());
        }
        $this->storage->flushAll();
    }
}
