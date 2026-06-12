<?php

declare(strict_types=1);

namespace iwantblood\game\area;

use iwantblood\Loader;
use iwantblood\player\data\BloodPlayerData;
use pocketmine\Player;
use pocketmine\utils\Config;

class AreaManager {

    /** @var array<string, Area> */
    private array $areas = [];

    private const DEFAULT_AREA = "entrance_hall";

    public function __construct(
        private Loader $loader
    ) {
        $this->loadAreas();
    }

    private function loadAreas(): void{
        $config = new Config($this->loader->getDataFolder() . "areas.yml", Config::YAML);
        $data = $config->getAll();

        if (empty($data)) {
            $this->generateDefaultAreas();
            return;
        }

        foreach ($data as $id => $areaData) {
            $doors = array_map(
                fn(array $dd) => Door::fromArray($dd),
                $areaData["doors"] ?? []
            );
            $this->areas[$id] = Area::fromArray($areaData, $doors);
        }
    }

    private function generateDefaultAreas(): void{
        $defaults = [
            "entrance_hall" => [
                "id" => "entrance_hall",
                "name" => "§6Вестибюль особняка",
                "desc" => "Тяжёлые дубовые двери захлопнулись за твоей спиной.\nЗапах сырости и старости. Едва работают лампы под потолком.\nНа стене — табличка с планом здания, но часть надписей стёрта.",
                "ambient" => "Где-то капает вода. Тишина давит на уши.",
                "doors" => [
                    ["from" => "entrance_hall", "to" => "library", "dir" => "север", "desc" => "Массивная дверь с табличкой «Библиотека»"],
                    ["from" => "entrance_hall", "to" => "kitchen", "dir" => "восток", "desc" => "Дверь на кухню"],
                    ["from" => "entrance_hall", "to" => "stairs_1f", "dir" => "вверх", "lock" => "puzzle", "lockId" => "lights_puzzle", "desc" => "Лестница на второй этаж перегорожена цепью"],
                    ["from" => "entrance_hall", "to" => "basement_door", "dir" => "вниз", "lock" => "key", "lockId" => "basement_key", "desc" => "Тяжёлая решётка в подвал"]
                ],
                "savePoint" => true
            ],
            "library" => [
                "id" => "library",
                "name" => "§5Библиотека",
                "desc" => "Огромная комната, заставленная стеллажами до потолка.\nКниги разбросаны по полу. В центре — письменный стол с открытой книгой.\nСтранный символ нарисован на стене кровью.",
                "ambient" => "Скрип половиц. Кажется, кто-то ходит наверху.",
                "doors" => [
                    ["from" => "library", "to" => "entrance_hall", "dir" => "юг", "desc" => "Вестибюль"],
                    ["from" => "library", "to" => "hidden_corridor", "dir" => "тайник"]
                ],
                "savePoint" => false,
                "requiredItem" => "old_key"
            ],
            "hidden_corridor" => [
                "id" => "hidden_corridor",
                "name" => "§8Тайный коридор",
                "desc" => "Узкий проход за книжным стеллажом.\nСтены покрыты плесенью. В конце виднеется дверь.\nНа полу — чьи-то следы, ведущие в обе стороны.",
                "ambient" => "Запах гнили. Дышать тяжело.",
                "doors" => [
                    ["from" => "hidden_corridor", "to" => "library", "dir" => "назад"],
                    ["from" => "hidden_corridor", "to" => "ritual_room", "dir" => "вперёд", "lock" => "puzzle", "lockId" => "symbol_puzzle", "desc" => "Дверь с вырезанными символами"]
                ]
            ],
            "ritual_room" => [
                "id" => "ritual_room",
                "name" => "§4Ритуальный зал",
                "desc" => "В центре комнаты — пентаграмма на полу.\nВокруг неё пять свечных подставок, три из которых зажжены.\nНа алтаре лежит дневник. Пол покрыт тёмными разводами.",
                "ambient" => "Свечи мерцают. Тени пляшут на стенах.",
                "doors" => [
                    ["from" => "ritual_room", "to" => "hidden_corridor", "dir" => "назад"],
                    ["from" => "ritual_room", "to" => "basement_door", "dir" => "люк"],
                    ["from" => "ritual_room", "to" => "exit", "dir" => "север"]
                ],
                "savePoint" => true
            ],
            "kitchen" => [
                "id" => "kitchen",
                "name" => "§6Кухня",
                "desc" => "Большая кухня с каменным очагом.\nНа столе — гнилые остатки еды. Ножи разбросаны.\nВ углу стоит старый холодильник, внутри что-то стучит.",
                "ambient" => "Звук капающей воды из крана. Тук-тук из холодильника.",
                "doors" => [
                    ["from" => "kitchen", "to" => "entrance_hall", "dir" => "запад"],
                    ["from" => "kitchen", "to" => "pantry", "dir" => "вниз"]
                ]
            ],
            "pantry" => [
                "id" => "pantry",
                "name" => "§8Кладовая",
                "desc" => "Тёмная кладовая. Полки пусты.\nНа полу валяется ржавый ключ.\nВ углу свалены старые ящики.",
                "ambient" => "Полная тишина. Слишком тихо.",
                "doors" => [
                    ["from" => "pantry", "to" => "kitchen", "dir" => "наверх"]
                ]
            ],
            "stairs_1f" => [
                "id" => "stairs_1f",
                "name" => "§8Лестничная площадка",
                "desc" => "Лестница на второй этаж. Половина ступеней сломана.\nСверху доносится слабый свет. Перила шатаются.",
                "ambient" => "Шепот с верхнего этажа.",
                "doors" => [
                    ["from" => "stairs_1f", "to" => "entrance_hall", "dir" => "вниз"],
                    ["from" => "stairs_1f", "to" => "upper_hall", "dir" => "наверх"]
                ]
            ],
            "upper_hall" => [
                "id" => "upper_hall",
                "name" => "§5Коридор второго этажа",
                "desc" => "Длинный коридор с красной ковровой дорожкой.\nПортреты на стенах — все лица стёрты.\nВ конце коридора дверь с номером «13».",
                "ambient" => "Портреты будто следят за тобой.",
                "doors" => [
                    ["from" => "upper_hall", "to" => "stairs_1f", "dir" => "лестница"],
                    ["from" => "upper_hall", "to" => "master_bedroom", "dir" => "вперёд"]
                ]
            ],
            "master_bedroom" => [
                "id" => "master_bedroom",
                "name" => "§4Хозяйская спальня",
                "desc" => "Роскошная спальня, разгромленная.\nШкафы открыты, матрас разрезан.\nНа стене огромное зеркало, в отражении которого что-то движется.\nНа туалетном столике лежит ключ.",
                "ambient" => "Зеркало не показывает твоё отражение...",
                "doors" => [
                    ["from" => "master_bedroom", "to" => "upper_hall", "dir" => "назад"]
                ],
                "savePoint" => true
            ],
            "basement_door" => [
                "id" => "basement_door",
                "name" => "§0Вход в подвал",
                "desc" => "Тяжёлая железная дверь, покрытая ржавчиной.\nСнизу тянет холодом и сыростью.\nНа двери висит амбарный замок.",
                "ambient" => "Из-за двери слышен низкий гул.",
                "doors" => [
                    ["from" => "basement_door", "to" => "entrance_hall", "dir" => "назад"]
                ]
            ],
            "exit" => [
                "id" => "exit",
                "name" => "§aВыход",
                "desc" => "Свежий воздух. Ты выбрался из особняка.\nНо тьма снаружи не менее густая.\nВдалеке виднеется фигура...\n\n§6§lТы прошёл BloodLast. Пока что...",
                "ambient" => "",
                "doors" => []
            ]
        ];

        $cfg = new Config($this->loader->getDataFolder() . "areas.yml", Config::YAML);
        $cfg->setAll($defaults);
        $cfg->save();
        $this->loadAreas();
    }

    public function getArea(string $id): ?Area{
        return $this->areas[$id] ?? null;
    }

    /** @return Area[] */
    public function getAreas(): array{ return $this->areas; }

    public function getSpawnArea(): Area{
        return $this->areas[self::DEFAULT_AREA] ?? reset($this->areas);
    }

    public function movePlayer(Player $player, string $direction, BloodPlayerData $data): bool{
        $currentId = $data->getCurrentArea();
        $current = $this->getArea($currentId);
        if ($current === null) return false;

        $door = $current->getDoor($direction);
        if ($door === null) {
            $player->sendMessage("§cТуда нельзя пройти.");
            return false;
        }

        if ($door->isLocked()) {
            return $this->handleLockedDoor($player, $door, $data);
        }

        $targetArea = $this->getArea($door->getToAreaId());
        if ($targetArea === null) {
            $player->sendMessage("§cТам ничего нет.");
            return false;
        }

        if ($targetArea->getRequiredItem() !== null) {
            $items = $data->getInventory();
            if (!in_array($targetArea->getRequiredItem(), $items, true)) {
                $player->sendMessage("§cНужен предмет: §e{$targetArea->getRequiredItem()}");
                return false;
            }
        }

        $data->setCurrentArea($targetArea->getId());
        $this->displayArea($player, $targetArea);

        if ($targetArea->isSavePoint()) {
            $player->sendMessage("§a[✓] Точка сохранения. Используйте §f/save§a.");
        }

        return true;
    }

    private function handleLockedDoor(Player $player, Door $door, BloodPlayerData $data): bool{
        return match ($door->getLockType()) {
            Door::LOCK_KEY => $this->handleKeyLock($player, $door, $data),
            Door::LOCK_PUZZLE => $this->handlePuzzleLock($player, $door, $data),
            Door::LOCK_QUEST => $this->handleQuestLock($player, $door, $data),
            default => false
        };
    }

    private function handleKeyLock(Player $player, Door $door, BloodPlayerData $data): bool{
        $keyId = $door->getLockId();
        if ($keyId === null) return false;

        $inventory = $data->getInventory();
        if (in_array($keyId, $inventory, true)) {
            $data->removeItem($keyId);
            $player->sendMessage("§a✔ Вы использовали §e{$keyId}§a и открыли проход!");
            $targetArea = $this->getArea($door->getToAreaId());
            if ($targetArea !== null) {
                $data->setCurrentArea($targetArea->getId());
                $this->displayArea($player, $targetArea);
            }
            return true;
        }

        $player->sendMessage("§cДверь заперта. Нужен ключ: §e{$keyId}");
        $player->sendMessage("§7{$door->getDescription()}");
        return false;
    }

    private function handlePuzzleLock(Player $player, Door $door, BloodPlayerData $data): bool{
        $puzzleId = $door->getLockId();
        if ($puzzleId === null) return false;

        $solved = $data->getSolvedPuzzles();
        if (in_array($puzzleId, $solved, true)) {
            $targetArea = $this->getArea($door->getToAreaId());
            if ($targetArea !== null) {
                $data->setCurrentArea($targetArea->getId());
                $this->displayArea($player, $targetArea);
            }
            return true;
        }

        $player->sendMessage("§cПроход заблокирован механизмом.");
        $player->sendMessage("§7{$door->getDescription()}");
        $player->sendMessage("§eНужно решить головоломку, чтобы пройти.");
        return false;
    }

    private function handleQuestLock(Player $player, Door $door, BloodPlayerData $data): bool{
        $required = $door->getLockId();
        if ($required === null) return false;

        if ($data->hasCompletedQuest($required)) {
            $targetArea = $this->getArea($door->getToAreaId());
            if ($targetArea !== null) {
                $data->setCurrentArea($targetArea->getId());
                $this->displayArea($player, $targetArea);
            }
            return true;
        }

        $player->sendMessage("§cПроход закрыт до выполнения квеста.");
        return false;
    }

    public function displayArea(Player $player, Area $area): void{
        $player->sendMessage($area->getFormattedDescription());

        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return;

        // Check for quest objective: reach location
        $this->loader->getQuestManager()->checkReachObjectives($player, $area->getId());
    }

    public static function getDefaultAreaId(): string{
        return self::DEFAULT_AREA;
    }
}
