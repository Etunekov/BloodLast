<?php

declare(strict_types=1);

namespace iwantblood\game\quest;

class QuestObjective {

    public const TYPE_KILL = "kill";
    public const TYPE_GATHER = "gather";
    public const TYPE_TALK = "talk";
    public const TYPE_REACH = "reach";
    public const TYPE_PUZZLE = "puzzle";

    public function __construct(
        private string $type,
        private string $target,
        private int $requiredAmount = 1,
        private string $displayName = ""
    ) {}

    public function getType(): string{ return $this->type; }
    public function getTarget(): string{ return $this->target; }
    public function getRequiredAmount(): int{ return $this->requiredAmount; }
    public function getDisplayName(): string{
        return $this->displayName !== "" ? $this->displayName : $this->target;
    }

    public function toArray(): array{
        return [
            "type" => $this->type,
            "target" => $this->target,
            "amount" => $this->requiredAmount,
            "display" => $this->displayName
        ];
    }

    public static function fromArray(array $data): self{
        return new self(
            type: (string)($data["type"] ?? self::TYPE_KILL),
            target: (string)($data["target"] ?? ""),
            requiredAmount: (int)($data["amount"] ?? 1),
            displayName: (string)($data["display"] ?? "")
        );
    }

    public function getProgressText(int $current): string{
        return match ($this->type) {
            self::TYPE_KILL => "§7Убить §c{$this->getDisplayName()}§7: §e{$current}§7/§e{$this->requiredAmount}",
            self::TYPE_GATHER => "§7Собрать §a{$this->getDisplayName()}§7: §e{$current}§7/§e{$this->requiredAmount}",
            self::TYPE_TALK => "§7Поговорить с §b{$this->getDisplayName()}",
            self::TYPE_REACH => "§7Добраться до §d{$this->getDisplayName()}",
            self::TYPE_PUZZLE => "§7Решить §5{$this->getDisplayName()}§7: §e{$current}§7/§e{$this->requiredAmount}",
            default => "§7{$this->getDisplayName()}: §e{$current}§7/§e{$this->requiredAmount}"
        };
    }
}
