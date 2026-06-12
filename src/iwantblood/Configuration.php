<?php

declare(strict_types=1);

namespace iwantblood;

use pocketmine\utils\Config;

class Configuration {

    private Config $config;

    public function __construct(
        private Loader $loader
    ) {
        $this->config = new Config($this->loader->getDataFolder() . "settings.yml", Config::YAML);
    }

    public function getConfig(): Config{
        return $this->config;
    }
}
