<?php

declare(strict_types=1);

namespace iwantblood\player\data;

class BloodPlayerStats {

    public function __construct(
        private int $kills = 0,
        private int $deaths = 0,
        private float $exp = 0.0,
        private int $level = 1,
        private int $money = 0
    ) {}

    public function getKills(): int{ return $this->kills; }
    public function setKills(int $kills): void{ $this->kills = $kills; }
    public function addKill(): void{ $this->kills++; }

    public function getDeaths(): int{ return $this->deaths; }
    public function setDeaths(int $deaths): void{ $this->deaths = $deaths; }
    public function addDeath(): void{ $this->deaths++; }

    public function getExp(): float{ return $this->exp; }
    public function setExp(float $exp): void{ $this->exp = $exp; }
    public function addExp(float $amount): void{
        $this->exp += $amount;
        $this->checkLevelUp();
    }

    public function getLevel(): int{ return $this->level; }
    public function setLevel(int $level): void{ $this->level = $level; }

    public function getMoney(): int{ return $this->money; }
    public function setMoney(int $money): void{ $this->money = $money; }
    public function addMoney(int $amount): void{ $this->money += $amount; }
    public function removeMoney(int $amount): void{ $this->money = max(0, $this->money - $amount); }

    public function getExpToNextLevel(): int{
        return $this->level * 100;
    }

    private function checkLevelUp(): void{
        $needed = $this->getExpToNextLevel();
        while ($this->exp >= $needed) {
            $this->exp -= $needed;
            $this->level++;
            $needed = $this->getExpToNextLevel();
        }
    }

    public function toArray(): array{
        return [
            "kills" => $this->kills,
            "deaths" => $this->deaths,
            "exp" => $this->exp,
            "level" => $this->level,
            "money" => $this->money
        ];
    }

    public static function fromArray(array $data): self{
        return new self(
            kills: (int)($data["kills"] ?? 0),
            deaths: (int)($data["deaths"] ?? 0),
            exp: (float)($data["exp"] ?? 0.0),
            level: (int)($data["level"] ?? 1),
            money: (int)($data["money"] ?? 0)
        );
    }
}
