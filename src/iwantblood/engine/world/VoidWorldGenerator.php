<?php

declare(strict_types=1);

namespace iwantblood\engine\world;

use pocketmine\level\ChunkManager;
use pocketmine\level\generator\Generator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

final class VoidWorldGenerator extends Generator {
    private ?Vector3 $spawnPosition = null;

    public function __construct(array $settings = []){
        $pos = $settings['spawnPosition'] ?? null;

        /**
         * parse position for level
         * set getDefaultSpawn if result is null
         * @see getSpawn()
         */
        if ($pos !== null) {
            $x = $pos['x'] ?? throw new \Exception("Pos x is invalid");
            $y = $pos['y'] ?? throw new \Exception("Pos y is invalid");
            $z = $pos['z'] ?? throw new \Exception("Pos z is invalid");

            $this->spawnPosition = new Vector3($x, $y, $z);
        }
    }

    public function init(ChunkManager $level, Random $random) {}
    public function generateChunk($chunkX, $chunkZ){}

    public function populateChunk($chunkX, $chunkZ) {}

    public function getSettings(): array { return []; }

    public function getName(): string{ return "iwantblood"; }

    public function getSpawn(): Vector3 {
        if ($this->spawnPosition == null) {
            $this->spawnPosition = self::getDefaultSpawn();
        }
        return $this->spawnPosition;
    }

    public static function getDefaultSpawn(): Vector3 {
        return new Vector3(0, 100, 0);
    }
}
