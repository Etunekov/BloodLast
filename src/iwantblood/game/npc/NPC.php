<?php

declare(strict_types=1);

namespace iwantblood\game\npc;

use pocketmine\entity\Entity;
use pocketmine\level\Level;
use pocketmine\math\Vector3;

class NPC {

    /** @param string[] $dialogues */
    public function __construct(
        private string $id,
        private string $name,
        private string $skinId,
        private Vector3 $position,
        private ?Level $level = null,
        private array $dialogues = [],
        private ?string $questId = null
    ) {}

    public function getId(): string{ return $this->id; }
    public function getName(): string{ return $this->name; }
    public function getSkinId(): string{ return $this->skinId; }
    public function getPosition(): Vector3{ return $this->position; }
    public function getLevel(): ?Level{ return $this->level; }

    /** @return string[] */
    public function getDialogues(): array{ return $this->dialogues; }

    public function getQuestId(): ?string{ return $this->questId; }

    public function getFormattedDialogues(): string{
        $result = "§6§l{$this->name}§r\n§7─────────────────§r\n";
        foreach ($this->dialogues as $line) {
            $result .= "§f{$line}§r\n";
        }
        return $result;
    }
}
