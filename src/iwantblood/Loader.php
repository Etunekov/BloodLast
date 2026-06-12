<?php

declare(strict_types=1);

namespace iwantblood;

use iwantblood\engine\world\WorldManager;
use iwantblood\player\PlayerListener;
use pocketmine\plugin\PluginBase;

class Loader extends PluginBase {

    public const NAME = "BloodLast";
    public const VERSION = "1.0.0";

    private WorldManager $worldManager;

    public function onLoad(): void{
        //todo job
    }

    public function onEnable(): void{
        // Load logic
        $this->getServer()->getPluginManager()->registerEvents(new PlayerListener(), $this);
        $this->worldManager = new WorldManager($this);



        // Finish
        $this->getLogger()->info(sprintf("Loaded game: %s [%s]", self::NAME, self::VERSION));
    }

    public function onDisable(): void{}

    public function getWorldManager(): WorldManager{
        return $this->worldManager;
    }
}