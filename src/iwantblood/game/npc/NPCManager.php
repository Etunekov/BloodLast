<?php

declare(strict_types=1);

namespace iwantblood\game\npc;

use iwantblood\game\quest\Quest;
use iwantblood\Loader;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\utils\Config;

class NPCManager {

    /** @var NPC[] */
    private array $npcs = [];

    public function __construct(
        private Loader $loader
    ) {
        $this->loadNPCs();
    }

    private function loadNPCs(): void{
        $config = new Config($this->loader->getDataFolder() . "npcs.yml", Config::YAML);
        $data = $config->getAll();

        if (empty($data)) {
            $this->generateDefaultNPCs();
            return;
        }

        foreach ($data as $id => $npcData) {
            $pos = $npcData["position"] ?? [0, 100, 0];
            $this->npcs[$id] = new NPC(
                id: $id,
                name: (string)($npcData["name"] ?? $id),
                skinId: (string)($npcData["skin"] ?? "standard"),
                position: new Vector3(
                    (float)$pos[0], (float)$pos[1], (float)$pos[2]
                ),
                level: null,
                dialogues: (array)($npcData["dialogues"] ?? []),
                questId: $npcData["quest"] ?? null
            );
        }
    }

    private function generateDefaultNPCs(): void{
        $defaults = [
            "mentor" => [
                "name" => "§bСтарец§r",
                "skin" => "standard",
                "position" => [0, 100, 10],
                "dialogues" => [
                    "Приветствую, путник. Ты здесь новичок?",
                    "Мир BloodLast в опасности. Нам нужны герои.",
                    "Я научу тебя выживать. Возьми первое задание.",
                    "Возвращайся, когда будешь готов."
                ],
                "quest" => "first_blood"
            ],
            "merchant" => [
                "name" => "§6Торговец§r",
                "skin" => "standard",
                "position" => [5, 100, 0],
                "dialogues" => [
                    "Покупай снаряжение, пока есть шанс.",
                    "Цены кусаются, но качество не подведёт.",
                    "Приноси ресурсы — получишь монеты."
                ],
                "quest" => null
            ],
            "general" => [
                "name" => "§cГенерал§r",
                "skin" => "standard",
                "position" => [-5, 100, 0],
                "dialogues" => [
                    "Боец, ты мне нужен.",
                    "Враг на подходе. Готовься к битве.",
                    "Выполняй задания и стань сильнее.",
                    "Мы рассчитываем на тебя."
                ],
                "quest" => "supplies"
            ]
        ];

        $config = new Config($this->loader->getDataFolder() . "npcs.yml", Config::YAML);
        $config->setAll($defaults);
        $config->save();

        $this->loadNPCs();
    }

    public function getNPC(string $id): ?NPC{
        return $this->npcs[$id] ?? null;
    }

    /** @return NPC[] */
    public function getNPCs(): array{
        return $this->npcs;
    }

    public function interact(Player $player, string $npcId): bool{
        $npc = $this->getNPC($npcId);
        if ($npc === null) {
            $player->sendMessage("§cNPC не найден.");
            return false;
        }

        $player->sendMessage($npc->getFormattedDialogues());

        $questId = $npc->getQuestId();
        if ($questId !== null) {
            $quest = $this->loader->getQuestManager()->getQuest($questId);
            if ($quest !== null) {
                $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
                if ($bp !== null) {
                    $progress = $bp->getData()->getQuestProgressFor($questId);
                    if ($progress === null) {
                        // Quest available - show prompt
                        $player->sendMessage("§e✦ Доступен квест: §f{$quest->getName()}");
                        $player->sendMessage("§7{$quest->getDescription()}");
                        $player->sendMessage("§aИспользуйте §f/quest accept {$questId}§a, чтобы взять задание.");
                    } elseif ($progress->getStatus() === Quest::STATUS_ACTIVE) {
                        // Check if quest can be completed by talking
                        foreach ($quest->getObjectives() as $obj) {
                            if ($obj->getType() === "talk" && $obj->getTarget() === $npcId) {
                                $progress->incrementObjective($npcId);
                                $player->sendMessage("§a✔ Диалог с {$npc->getName()} завершён.");
                            }
                        }
                    }
                }
            }
        }

        return true;
    }
}
