<?php

declare(strict_types=1);

namespace iwantblood\game\puzzle;

class Puzzle {

    public const TYPE_ITEM = "item";
    public const TYPE_RIDDLE = "riddle";
    public const TYPE_LEVER = "lever";

    public function __construct(
        private string $id,
        private string $type,
        private string $name,
        private string $description,
        private string $question = "",
        private string $answer = "",
        private string $requiredItem = "",
        private string $successMessage = "",
        private string $hint = "",
        /** @var array<string, bool> $levers */
        private array $levers = [],
        private string $unlockDoor = ""
    ) {}

    public function getId(): string{ return $this->id; }
    public function getType(): string{ return $this->type; }
    public function getName(): string{ return $this->name; }
    public function getDescription(): string{ return $this->description; }
    public function getQuestion(): string{ return $this->question; }
    public function getAnswer(): string{ return $this->answer; }
    public function getRequiredItem(): string{ return $this->requiredItem; }
    public function getSuccessMessage(): string{ return $this->successMessage; }
    public function getHint(): string{ return $this->hint; }
    public function getLevers(): array{ return $this->levers; }
    public function getUnlockDoor(): string{ return $this->unlockDoor; }

    public function toArray(): array{
        return [
            "id" => $this->id,
            "type" => $this->type,
            "name" => $this->name,
            "desc" => $this->description,
            "question" => $this->question,
            "answer" => $this->answer,
            "requiredItem" => $this->requiredItem,
            "successMsg" => $this->successMessage,
            "hint" => $this->hint,
            "levers" => $this->levers,
            "unlockDoor" => $this->unlockDoor
        ];
    }

    public static function fromArray(array $data): self{
        return new self(
            id: (string)($data["id"] ?? ""),
            type: (string)($data["type"] ?? self::TYPE_ITEM),
            name: (string)($data["name"] ?? ""),
            description: (string)($data["desc"] ?? ""),
            question: (string)($data["question"] ?? ""),
            answer: (string)($data["answer"] ?? ""),
            requiredItem: (string)($data["requiredItem"] ?? ""),
            successMessage: (string)($data["successMsg"] ?? ""),
            hint: (string)($data["hint"] ?? ""),
            levers: (array)($data["levers"] ?? []),
            unlockDoor: (string)($data["unlockDoor"] ?? "")
        );
    }
}
