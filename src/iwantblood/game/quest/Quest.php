<?php

declare(strict_types=1);

namespace iwantblood\game\quest;

class Quest {

    public const STATUS_LOCKED = "locked";
    public const STATUS_AVAILABLE = "available";
    public const STATUS_ACTIVE = "active";
    public const STATUS_COMPLETED = "completed";

    /** @param QuestObjective[] $objectives */
    public function __construct(
        private string $id,
        private string $name,
        private string $description,
        private string $storyText,
        private array $objectives,
        private QuestReward $reward,
        private int $chapter = 1,
        private ?string $requiredQuestId = null
    ) {}

    public function getId(): string{ return $this->id; }
    public function getName(): string{ return $this->name; }
    public function getDescription(): string{ return $this->description; }
    public function getStoryText(): string{ return $this->storyText; }

    /** @return QuestObjective[] */
    public function getObjectives(): array{ return $this->objectives; }
    public function getReward(): QuestReward{ return $this->reward; }
    public function getChapter(): int{ return $this->chapter; }
    public function getRequiredQuestId(): ?string{ return $this->requiredQuestId; }

    public function toArray(): array{
        return [
            "id" => $this->id,
            "name" => $this->name,
            "description" => $this->description,
            "story" => $this->storyText,
            "objectives" => array_map(fn(QuestObjective $o) => $o->toArray(), $this->objectives),
            "reward" => $this->reward->toArray(),
            "chapter" => $this->chapter,
            "required" => $this->requiredQuestId
        ];
    }

    public static function fromArray(array $data): self{
        $objectives = array_map(
            fn(array $od) => QuestObjective::fromArray($od),
            $data["objectives"] ?? []
        );

        return new self(
            id: (string)($data["id"] ?? ""),
            name: (string)($data["name"] ?? ""),
            description: (string)($data["description"] ?? ""),
            storyText: (string)($data["story"] ?? ""),
            objectives: $objectives,
            reward: QuestReward::fromArray($data["reward"] ?? []),
            chapter: (int)($data["chapter"] ?? 1),
            requiredQuestId: $data["required"] ?? null
        );
    }
}
