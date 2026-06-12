<?php

declare(strict_types=1);

namespace iwantblood\game\area;

class Door {

    public const LOCK_NONE = "none";
    public const LOCK_KEY = "key";
    public const LOCK_PUZZLE = "puzzle";
    public const LOCK_QUEST = "quest";

    public function __construct(
        private string $fromAreaId,
        private string $toAreaId,
        private string $direction,
        private string $lockType = self::LOCK_NONE,
        private ?string $lockId = null,
        private string $description = ""
    ) {}

    public function getFromAreaId(): string{ return $this->fromAreaId; }
    public function getToAreaId(): string{ return $this->toAreaId; }
    public function getDirection(): string{ return $this->direction; }
    public function getLockType(): string{ return $this->lockType; }
    public function getLockId(): ?string{ return $this->lockId; }
    public function getDescription(): string{ return $this->description; }

    public function isLocked(): bool{
        return $this->lockType !== self::LOCK_NONE;
    }

    public function toArray(): array{
        return [
            "from" => $this->fromAreaId,
            "to" => $this->toAreaId,
            "dir" => $this->direction,
            "lock" => $this->lockType,
            "lockId" => $this->lockId,
            "desc" => $this->description
        ];
    }

    public static function fromArray(array $data): self{
        return new self(
            fromAreaId: (string)($data["from"] ?? ""),
            toAreaId: (string)($data["to"] ?? ""),
            direction: (string)($data["dir"] ?? ""),
            lockType: (string)($data["lock"] ?? self::LOCK_NONE),
            lockId: $data["lockId"] ?? null,
            description: (string)($data["desc"] ?? "")
        );
    }
}
