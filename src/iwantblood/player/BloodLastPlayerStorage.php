<?php

declare(strict_types=1);

namespace iwantblood\player;

use iwantblood\Loader;
use iwantblood\player\data\BloodPlayerData;

class BloodLastPlayerStorage{

    private PlayerDatabase $database;

    public function __construct(
        private Loader $loader
    ) {
        $this->database = new PlayerDatabase($loader);
    }

    public function loadData(string $playerName, string $uuid): BloodPlayerData{
        return $this->database->loadPlayerData($playerName, $uuid);
    }

    public function saveData(BloodPlayerData $data): void{
        $this->database->savePlayerData($data);
    }

    public function flush(string $playerName): void{
        $this->database->flush($playerName);
    }

    public function flushAll(): void{
        $this->database->flushAll();
    }

    public function getDatabase(): PlayerDatabase{
        return $this->database;
    }
}
