<?php

declare(strict_types=1);

namespace iwantblood\player\commands;

use iwantblood\Loader;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\Player;

class StoryCommand extends Command {

    public function __construct(
        private Loader $loader
    ) {
        parent::__construct("story", "Сюжет игры", "/story [глава]");
        $this->setPermission("bloodlast.command.story");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cТолько в игре.");
            return false;
        }

        $story = $this->loader->getStoryManager();
        $chapterNum = isset($args[0]) ? (int)$args[0] : $story->getCurrentChapter($sender);

        if ($chapterNum < 1) $chapterNum = 1;

        $chapter = $story->getChapter($chapterNum);
        if ($chapter === null) {
            $sender->sendMessage("§cГлава не найдена.");
            return false;
        }

        if (!$story->isChapterUnlocked($sender, $chapterNum)) {
            $sender->sendMessage("§cЭта глава ещё не открыта. Завершайте квесты текущей главы.");
            return false;
        }

        $sender->sendMessage($chapter->getFormatted());

        $chapters = $story->getChapters();
        $sender->sendMessage("§7Прогресс: §e{$story->getCurrentChapter($sender)}§7/§e" . (count($chapters) + 1) . " глав");
        return true;
    }
}
