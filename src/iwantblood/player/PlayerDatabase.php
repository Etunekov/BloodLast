<?php

declare(strict_types=1);

namespace iwantblood\player;

use iwantblood\Loader;
use pocketmine\utils\Config;

class PlayerDatabase {

    private Config $config;

    public function __construct(
        private Loader $loader,
    ) {
        $this->config = new Config($this->loader->getDataFolder() . "playerData.yml", Config::YAML);
    }

    public function getConfig(): Config{
        return $this->config;
    }

}
