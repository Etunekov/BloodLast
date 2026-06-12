<?php

declare(strict_types=1);

namespace iwantblood\player\data;

class BloodPlayerData {

    public function __construct(
        private string $playerName,
        private string $uuid,
        private BloodPlayerStats $stats
    ) {}

    public function getPlayerName(): string{ return $this->playerName; }
    public function getUniqueId(): string{ return $this->uuid; }
    public function getStats(): BloodPlayerStats{ return $this->stats; }

    public function toArray(): array{
        return [
            "playerName" => $this->playerName,
            "uuid" => $this->uuid,
            "stats" => $this->stats->toArray()
        ];
    }

    public static function fromArray(array $data): self{
        return new self(
            playerName: (string)($data["playerName"] ?? ""),
            uuid: (string)($data["uuid"] ?? ""),
            stats: BloodPlayerStats::fromArray($data["stats"] ?? [])
        );
    }
}
