<?php

declare(strict_types=1);

namespace iwantblood\game\quest;

class QuestReward {

    /** @param array<string, int> $items [itemId => amount] */
    public function __construct(
        private int $money = 0,
        private int $exp = 0,
        private array $items = []
    ) {}

    public function getMoney(): int{ return $this->money; }
    public function getExp(): int{ return $this->exp; }

    /** @return array<string, int> */
    public function getItems(): array{ return $this->items; }

    public function toArray(): array{
        return [
            "money" => $this->money,
            "exp" => $this->exp,
            "items" => $this->items
        ];
    }

    public static function fromArray(array $data): self{
        return new self(
            money: (int)($data["money"] ?? 0),
            exp: (int)($data["exp"] ?? 0),
            items: (array)($data["items"] ?? [])
        );
    }
}
