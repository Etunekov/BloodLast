<?php

declare(strict_types=1);

namespace iwantblood;

use iwantblood\engine\world\WorldManager;
use iwantblood\player\BloodLastPlayerManager;
use iwantblood\player\PlayerListener;
use pocketmine\plugin\PluginBase;

class Loader extends PluginBase {

    public const NAME = "BloodLast";
    public const VERSION = "1.0.0";

    private WorldManager $worldManager;
    private BloodLastPlayerManager $playerManager;

    public function onLoad(): void{
        //todo job
    }

    public function onEnable(): void{
        $this->worldManager = new WorldManager($this);
        $this->playerManager = new BloodLastPlayerManager($this);

        $this->getServer()->getPluginManager()->registerEvents(new PlayerListener($this->playerManager), $this);

        $this->getLogger()->info(sprintf("Loaded game: %s [%s]", self::NAME, self::VERSION));
    }

    public function onDisable(): void{
        if (isset($this->playerManager)) {
            $this->playerManager->saveAll();
        }
    }

    public function getWorldManager(): WorldManager{
        return $this->worldManager;
    }

    public function getPlayerManager(): BloodLastPlayerManager{
        return $this->playerManager;
    }
}