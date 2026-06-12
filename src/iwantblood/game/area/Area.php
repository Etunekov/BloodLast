<?php

declare(strict_types=1);

namespace iwantblood\game\area;

class Area {

    /** @param Door[] $doors */
    public function __construct(
        private string $id,
        private string $name,
        private string $description,
        private string $ambientText = "",
        private array $doors = [],
        private bool $isSavePoint = false,
        private ?string $requiredItem = null
    ) {}

    public function getId(): string{ return $this->id; }
    public function getName(): string{ return $this->name; }
    public function getDescription(): string{ return $this->description; }
    public function getAmbientText(): string{ return $this->ambientText; }
    public function isSavePoint(): bool{ return $this->isSavePoint; }
    public function getRequiredItem(): ?string{ return $this->requiredItem; }

    /** @return Door[] */
    public function getDoors(): array{ return $this->doors; }

    public function getDoor(string $direction): ?Door{
        foreach ($this->doors as $door) {
            if ($door->getDirection() === $direction) return $door;
        }
        return null;
    }

    public function getFormattedDescription(): string{
        $text = "§8╔══════════════════════════╗\n";
        $text .= "§8║ §6{$this->name} §8║\n";
        $text .= "§8╚══════════════════════════╝\n\n";
        $text .= "§7{$this->description}§r\n";

        if ($this->ambientText !== "") {
            $text .= "\n§8[ {$this->ambientText} ]§r\n";
        }

        $exits = [];
        foreach ($this->doors as $door) {
            $icon = $door->isLocked() ? "§c🔒" : "§a🚪";
            $exits[] = " {$icon} §f{$door->getDirection()}";
        }

        if (!empty($exits)) {
            $text .= "\n§7Выходы:" . implode("", $exits);
        }

        return $text;
    }

    public function toArray(): array{
        return [
            "id" => $this->id,
            "name" => $this->name,
            "desc" => $this->description,
            "ambient" => $this->ambientText,
            "doors" => array_map(fn(Door $d) => $d->toArray(), $this->doors),
            "savePoint" => $this->isSavePoint,
            "requiredItem" => $this->requiredItem
        ];
    }

    /** @param Door[] $doors */
    public static function fromArray(array $data, array $doors): self{
        return new self(
            id: (string)($data["id"] ?? ""),
            name: (string)($data["name"] ?? ""),
            description: (string)($data["desc"] ?? ""),
            ambientText: (string)($data["ambient"] ?? ""),
            doors: $doors,
            isSavePoint: (bool)($data["savePoint"] ?? false),
            requiredItem: $data["requiredItem"] ?? null
        );
    }
}
