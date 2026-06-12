<?php

declare(strict_types=1);

namespace iwantblood\player;

use iwantblood\Loader;
use iwantblood\player\data\BloodPlayerData;
use pocketmine\utils\Config;

class PlayerDatabase {

    private string $dataPath;

    public function __construct(
        private Loader $loader,
    ) {
        $this->dataPath = $this->loader->getDataFolder() . "players/";
        @mkdir($this->dataPath, 0777, true);
    }

    public function loadPlayerData(string $playerName, string $uuid): BloodPlayerData{
        $file = $this->getPlayerFile($playerName);

        if (is_file($file)) {
            $config = new Config($file, Config::JSON);
            return BloodPlayerData::fromArray($config->getAll());
        }

        return new BloodPlayerData($playerName, $uuid, new \iwantblood\player\data\BloodPlayerStats());
    }

    public function savePlayerData(BloodPlayerData $data): void{
        $file = $this->getPlayerFile($data->getPlayerName());
        $config = new Config($file, Config::JSON);
        $config->setAll($data->toArray());
        $config->save();
    }

    public function removePlayerData(string $playerName): void{
        $file = $this->getPlayerFile($playerName);
        if (is_file($file)) {
            unlink($file);
        }
    }

    private function getPlayerFile(string $playerName): string{
        return $this->dataPath . strtolower($playerName) . ".json";
    }
}
