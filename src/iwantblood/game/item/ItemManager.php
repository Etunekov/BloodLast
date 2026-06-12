<?php

declare(strict_types=1);

namespace iwantblood\game\item;

use iwantblood\game\puzzle\Puzzle;
use iwantblood\Loader;
use iwantblood\player\data\BloodPlayerData;
use pocketmine\Player;
use pocketmine\utils\Config;

class ItemManager {

    /** @var array<string, array> */
    private array $itemDefs = [];

    public function __construct(
        private Loader $loader
    ) {
        $this->loadItems();
    }

    private function loadItems(): void{
        $config = new Config($this->loader->getDataFolder() . "items.yml", Config::YAML);
        $data = $config->getAll();

        if (empty($data)) {
            $this->generateDefaultItems();
            return;
        }

        $this->itemDefs = $data;
    }

    private function generateDefaultItems(): void{
        $defaults = [
            "old_key" => [
                "name" => "§6Старый ключ",
                "description" => "Ржавый ключ с затейливым узором. Подходит к одной из дверей.",
                "isKey" => true,
                "heal" => 0
            ],
            "basement_key" => [
                "name" => "§6Ключ от подвала",
                "description" => "Тяжёлый железный ключ с номером «13». Влажный на ощупь.",
                "isKey" => true,
                "heal" => 0
            ],
            "herb" => [
                "name" => "§aЛечебная трава",
                "description" => "Зелёная трава с красными прожилками. Слегка светится.",
                "isKey" => false,
                "heal" => 20
            ],
            "bandage" => [
                "name" => "§fБинт",
                "description" => "Чистый медицинский бинт. Остановит кровотечение.",
                "isKey" => false,
                "heal" => 15
            ],
            "first_aid" => [
                "name" => "§cАптечка",
                "description" => "Полная аптечка первой помощи. Восстанавливает 50 здоровья.",
                "isKey" => false,
                "heal" => 50
            ],
            "note_1" => [
                "name" => "§7Обрывок дневника #1",
                "description" => "«Оно приходит ночью. Я слышу шаги в коридоре... больше не могу спать.»",
                "isKey" => false,
                "heal" => 0
            ],
            "note_2" => [
                "name" => "§7Обрывок дневника #2",
                "description" => "«Символы на двери. Δ ○ ◈ ☆. Я видел это раньше. В зеркале.»",
                "isKey" => false,
                "heal" => 0
            ],
            "torch" => [
                "name" => "§6Факел",
                "description" => "Старый факел. Даёт немного света во тьме.",
                "isKey" => false,
                "heal" => 0
            ]
        ];

        $cfg = new Config($this->loader->getDataFolder() . "items.yml", Config::YAML);
        $cfg->setAll($defaults);
        $cfg->save();
        $this->loadItems();
    }

    public function getItemDef(string $id): ?array{
        return $this->itemDefs[$id] ?? null;
    }

    /** @return array<string, array> */
    public function getAllItemDefs(): array{ return $this->itemDefs; }

    public function getItemName(string $id): string{
        return $this->itemDefs[$id]["name"] ?? $id;
    }

    public function getItemDescription(string $id): string{
        return $this->itemDefs[$id]["description"] ?? "";
    }

    public function getHealAmount(string $id): int{
        return (int)($this->itemDefs[$id]["heal"] ?? 0);
    }

    public function useItem(Player $player, string $itemId, string $targetId, string $useType): bool{
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return false;

        $inventory = $bp->getData()->getInventory();
        if (!in_array($itemId, $inventory, true)) {
            $player->sendMessage("§cУ вас нет этого предмета.");
            return false;
        }

        return match ($useType) {
            "heal" => $this->useHealItem($player, $itemId, $bp->getData()),
            "examine" => $this->examineItem($player, $itemId),
            "use" => $this->useGenericItem($player, $itemId, $targetId, $bp->getData()),
            default => false
        };
    }

    private function useHealItem(Player $player, string $itemId, BloodPlayerData $data): bool{
        $heal = $this->getHealAmount($itemId);
        if ($heal <= 0) {
            $player->sendMessage("§cЭтот предмет нельзя использовать для лечения.");
            return false;
        }

        $health = $data->getHealth();
        if ($health >= 100) {
            $player->sendMessage("§cУ вас полное здоровье.");
            return false;
        }

        $newHealth = min(100, $health + $heal);
        $data->setHealth($newHealth);
        $data->removeItem($itemId);
        $player->sendMessage("§a✔ Вы использовали {$this->getItemName($itemId)}. +{$heal} здоровья (§e{$newHealth}§7/§e100§a)");
        return true;
    }

    private function examineItem(Player $player, string $itemId): bool{
        $desc = $this->getItemDescription($itemId);
        if ($desc === "") {
            $player->sendMessage("§f{$this->getItemName($itemId)}§7 — обычный предмет.");
            return true;
        }
        $player->sendMessage("§6§l{$this->getItemName($itemId)}§r");
        $player->sendMessage("§7{$desc}");
        return true;
    }

    private function useGenericItem(Player $player, string $itemId, string $targetId, BloodPlayerData $data): bool{
        // Try to find a puzzle that requires this item
        $pm = $this->loader->getPuzzleManager();
        $solved = $data->getSolvedPuzzles();

        foreach ($pm->getPuzzles() as $pid => $puzzle) {
            if (in_array($pid, $solved, true)) continue;
            if ($puzzle->getType() !== Puzzle::TYPE_ITEM) continue;
            if ($puzzle->getRequiredItem() !== $itemId) continue;

            $pm->useItemOnPuzzle($player, $pid);
            return true;
        }

        $player->sendMessage("§cНе удалось применить этот предмет здесь.");
        return false;
    }
}
