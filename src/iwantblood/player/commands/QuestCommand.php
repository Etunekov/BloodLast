<?php

declare(strict_types=1);

namespace iwantblood\player\commands;

use iwantblood\Loader;
use iwantblood\game\quest\Quest;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\Player;

class QuestCommand extends Command {

    public function __construct(
        private Loader $loader
    ) {
        parent::__construct("quest", "Система квестов", "/quest <list|accept|info>");
        $this->setPermission("bloodlast.command.quest");
    }

    public function execute(CommandSender $sender, string $label, array $args): bool{
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cТолько в игре.");
            return false;
        }

        $subCommand = $args[0] ?? "list";

        return match ($subCommand) {
            "list" => $this->listQuests($sender),
            "accept" => $this->acceptQuest($sender, $args[1] ?? ""),
            "info" => $this->questInfo($sender, $args[1] ?? ""),
            default => $this->sendUsage($sender)
        };
    }

    private function listQuests(Player $player): bool{
        $qm = $this->loader->getQuestManager();
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return false;

        $player->sendMessage("§6§l=== КВЕСТЫ ===§r");

        $available = $qm->getAvailableQuests($player);
        if (!empty($available)) {
            $player->sendMessage("§a§lДоступные:");
            foreach ($available as $id => $quest) {
                $progress = $bp->getData()->getQuestProgressFor($id);
                $status = $progress !== null ? "§e[Взято]" : "§7[/quest accept $id]";
                $player->sendMessage(" §f{$quest->getName()} §7- {$status}");
            }
        }

        $completed = array_filter(
            $bp->getData()->getQuestProgress(),
            fn($qp) => $qp->isComplete()
        );
        if (!empty($completed)) {
            $player->sendMessage("§a§lЗавершённые:");
            foreach ($completed as $id => $qp) {
                $quest = $qm->getQuest($id);
                if ($quest !== null) {
                    $player->sendMessage(" §f{$quest->getName()} §7✔");
                }
            }
        }

        return true;
    }

    private function acceptQuest(Player $player, string $questId): bool{
        if ($questId === "") {
            $player->sendMessage("§cИспользование: /quest accept <id>");
            return false;
        }

        if ($this->loader->getQuestManager()->acceptQuest($player, $questId)) {
            $quest = $this->loader->getQuestManager()->getQuest($questId);
            $player->sendMessage("§a✔ Квест принят: §e{$quest->getName()}");
            $player->sendMessage("§7{$quest->getStoryText()}");
            return true;
        }

        $player->sendMessage("§cНе удалось принять квест. Возможно, он уже активен или заблокирован.");
        return false;
    }

    private function questInfo(Player $player, string $questId): bool{
        if ($questId === "") {
            $player->sendMessage("§cИспользование: /quest info <id>");
            return false;
        }

        $quest = $this->loader->getQuestManager()->getQuest($questId);
        if ($quest === null) {
            $player->sendMessage("§cКвест не найден.");
            return false;
        }

        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        $progress = $bp !== null ? $bp->getData()->getQuestProgressFor($questId) : null;

        $player->sendMessage("§6§l=== {$quest->getName()} ===§r");
        $player->sendMessage("§7{$quest->getDescription()}");

        if ($progress !== null && $progress->getStatus() === Quest::STATUS_ACTIVE) {
            $player->sendMessage("§e§lЦели:");
            foreach ($quest->getObjectives() as $obj) {
                $current = $progress->getObjectiveProgressFor($obj->getTarget());
                $player->sendMessage(" " . $obj->getProgressText($current));
            }

            $reward = $quest->getReward();
            $player->sendMessage("§a§lНаграда: §6{$reward->getMoney()} монет, §b{$reward->getExp()} опыта");
        }

        return true;
    }

    private function sendUsage(Player $player): bool{
        $player->sendMessage("§6§l=== /quest ===§r");
        $player->sendMessage("§e/quest list §7- список квестов");
        $player->sendMessage("§e/quest accept <id> §7- взять квест");
        $player->sendMessage("§e/quest info <id> §7- информация о квесте");
        return true;
    }
}
