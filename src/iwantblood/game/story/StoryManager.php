<?php

declare(strict_types=1);

namespace iwantblood\game\story;

use iwantblood\Loader;
use iwantblood\player\data\QuestProgress;
use pocketmine\Player;
use pocketmine\utils\Config;

class StoryManager {

    /** @var StoryChapter[] */
    private array $chapters = [];

    public function __construct(
        private Loader $loader
    ) {
        $this->loadChapters();
    }

    private function loadChapters(): void{
        $this->chapters = [
            new StoryChapter(1, "Пробуждение", [
                "Добро пожаловать в мир BloodLast.",
                "Ты очнулся в разрушенном мире, где монстры захватили всё.",
                "Твоя цель — выжить, найти союзников и узнать правду."
            ]),
            new StoryChapter(2, "Тень в лесу", [
                "Ты слышал шёпот в темноте. Что-то древнее пробуждается.",
                "Местные жители говорят о Храме в центре леса.",
                "Тебе нужно пробраться туда и узнать, что скрыто внутри."
            ]),
            new StoryChapter(3, "Восстание", [
                "Ты узнал правду. Тьма — это лишь начало.",
                "Собери армию. Построй крепость. Дай отпор.",
                "Финальная битва за BloodLast начинается."
            ])
        ];
    }

    /** @return StoryChapter[] */
    public function getChapters(): array{
        return $this->chapters;
    }

    public function getChapter(int $number): ?StoryChapter{
        foreach ($this->chapters as $chapter) {
            if ($chapter->getNumber() === $number) return $chapter;
        }
        return null;
    }

    public function getCurrentChapter(Player $player): int{
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return 1;

        $highestChapter = 1;
        foreach ($bp->getData()->getQuestProgress() as $progress) {
            if ($progress->isComplete()) {
                $quest = $this->loader->getQuestManager()->getQuest($progress->getQuestId());
                if ($quest !== null && $quest->getChapter() >= $highestChapter) {
                    $highestChapter = $quest->getChapter() + 1;
                }
            }
        }

        return min($highestChapter, count($this->chapters) + 1);
    }

    public function isChapterUnlocked(Player $player, int $chapter): bool{
        return $this->getCurrentChapter($player) >= $chapter;
    }
}
