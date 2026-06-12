<?php

declare(strict_types=1);

namespace iwantblood\player\data;

class BloodPlayerData {

    public function __construct(
        private BloodPlayerStats $stats,
    ) {}

    public function getStats(): BloodPlayerStats{
        return $this->stats;
    }
}
