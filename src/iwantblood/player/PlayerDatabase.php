<?php

declare(strict_types=1);

namespace iwantblood\player;

use iwantblood\Loader;
use iwantblood\player\data\BloodPlayerData;
use iwantblood\player\data\BloodPlayerStats;
use pocketmine\utils\Config;

class PlayerDatabase {

    private string $dataPath;

    /** @var array<string, BloodPlayerData> */
    private array $cache = [];

    /** @var array<string, true> */
    private array $dirty = [];

    public function __construct(
        private Loader $loader,
    ) {
        $this->dataPath = $this->loader->getDataFolder() . "players/";
        @mkdir($this->dataPath, 0777, true);
    }

    public function loadPlayerData(string $playerName, string $uuid): BloodPlayerData{
        $key = strtolower($playerName);

        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $file = $this->getPlayerFile($playerName);

        if (is_file($file)) {
            $config = new Config($file, Config::JSON);
            $data = BloodPlayerData::fromArray($config->getAll());
        } else {
            $data = new BloodPlayerData($playerName, $uuid, new BloodPlayerStats());
        }

        $this->cache[$key] = $data;
        return $data;
    }

    public function savePlayerData(BloodPlayerData $data): void{
        $key = strtolower($data->getPlayerName());
        $this->cache[$key] = $data;
        $this->dirty[$key] = true;
    }

    public function flush(string $playerName): void{
        $key = strtolower($playerName);
        if (!isset($this->dirty[$key])) {
            return;
        }

        $data = $this->cache[$key] ?? null;
        if ($data === null) {
            unset($this->dirty[$key]);
            return;
        }

        $file = $this->getPlayerFile($playerName);
        $config = new Config($file, Config::JSON);
        $config->setAll($data->toArray());
        $config->save();

        unset($this->dirty[$key]);
    }

    public function flushAll(): void{
        foreach (array_keys($this->dirty) as $key) {
            $data = $this->cache[$key] ?? null;
            if ($data === null) {
                unset($this->dirty[$key]);
                continue;
            }
            $file = $this->dataPath . $key . ".json";
            $config = new Config($file, Config::JSON);
            $config->setAll($data->toArray());
            $config->save();
        }
        $this->dirty = [];
    }

    public function removePlayerData(string $playerName): void{
        $key = strtolower($playerName);
        unset($this->cache[$key], $this->dirty[$key]);

        $file = $this->getPlayerFile($playerName);
        if (is_file($file)) {
            unlink($file);
        }
    }

    public function isDirty(string $playerName): bool{
        return isset($this->dirty[strtolower($playerName)]);
    }

    private function getPlayerFile(string $playerName): string{
        return $this->dataPath . strtolower($playerName) . ".json";
    }
}
