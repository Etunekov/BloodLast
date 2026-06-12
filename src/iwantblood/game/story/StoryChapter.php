<?php

declare(strict_types=1);

namespace iwantblood\game\story;

class StoryChapter {

    /** @param string[] $storyTexts */
    public function __construct(
        private int $number,
        private string $title,
        private array $storyTexts = []
    ) {}

    public function getNumber(): int{ return $this->number; }
    public function getTitle(): string{ return $this->title; }

    /** @return string[] */
    public function getStoryTexts(): array{ return $this->storyTexts; }

    public function getFormatted(): string{
        $text = "§6§l=== Глава {$this->number}: {$this->title} ===§r\n\n";
        foreach ($this->storyTexts as $line) {
            $text .= "§7{$line}§r\n";
        }
        return $text;
    }
}
