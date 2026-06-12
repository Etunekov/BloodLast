<?php

declare(strict_types=1);

namespace iwantblood\engine\world;

use iwantblood\Loader;
use pocketmine\level\generator\Generator;

class WorldManager {

    public function __construct(
        private Loader $loader,
    ) {
        if (!Generator::addGenerator(VoidWorldGenerator::class, "iwantblood")) {
            $this->loader->getLogger()->error("VoidWorldGenerator not registered");
        } else {
            $generator = Generator::getGenerator("iwantblood");
            $this->loader->getLogger()->info(sprintf("VoidWorldGenerator [%s] registered successfully", $generator));
        }
    }

}
