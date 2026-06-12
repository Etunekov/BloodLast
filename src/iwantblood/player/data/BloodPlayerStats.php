<?php

declare(strict_types=1);

namespace iwantblood\player\data;

class BloodPlayerStats {

    public function __construct(
        private int $kills,
        private int $deaths,
        private float $exp,
        private int $level,
        private int $money
    ) {}

    public function getKills(): int{
        return $this->kills;
    }

    public function getDeaths(): int{
        return $this->deaths;
    }

    public function getExp(): float{
        return $this->exp;
    }

    public function getLevel(): int{
        return $this->level;
    }

    public function getMoney(): float{
        return $this->money;
    }
}

