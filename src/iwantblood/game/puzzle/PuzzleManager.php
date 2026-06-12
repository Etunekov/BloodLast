<?php

declare(strict_types=1);

namespace iwantblood\game\puzzle;

use iwantblood\Loader;
use pocketmine\Player;
use pocketmine\utils\Config;

class PuzzleManager {

    /** @var array<string, Puzzle> */
    private array $puzzles = [];

    public function __construct(
        private Loader $loader
    ) {
        $this->loadPuzzles();
    }

    private function loadPuzzles(): void{
        $config = new Config($this->loader->getDataFolder() . "puzzles.yml", Config::YAML);
        $data = $config->getAll();

        if (empty($data)) {
            $this->generateDefaultPuzzles();
            return;
        }

        foreach ($data as $id => $puzzleData) {
            $this->puzzles[$id] = Puzzle::fromArray($puzzleData);
        }
    }

    private function generateDefaultPuzzles(): void{
        $defaults = [
            "lights_puzzle" => [
                "id" => "lights_puzzle",
                "type" => "lever",
                "name" => "Электрический щиток",
                "desc" => "Ряд рычагов на стене. Только правильная комбинация включит свет.",
                "question" => "Введите комбинацию рычагов (влево/вправо через пробел):",
                "hint" => "На стене царапина: ППЛПВ",
                "levers" => ["вправо", "вправо", "влево", "вправо", "влево"],
                "successMsg" => "§aСвет загорелся! Цепь упала, путь наверх открыт.",
                "unlockDoor" => "lights_puzzle"
            ],
            "symbol_puzzle" => [
                "id" => "symbol_puzzle",
                "type" => "riddle",
                "name" => "Загадка символов",
                "desc" => "На двери вырезаны символы: Δ ○ ◈ ☆\nВнизу подпись: «То, что видит всех, но не видит себя»",
                "question" => "Что это? (напишите ответ):",
                "answer" => "зеркало",
                "hint" => "Оно отражает, но само не имеет души.",
                "successMsg" => "§aСимволы засветились! Дверь со скрежетом открылась.",
                "unlockDoor" => "symbol_puzzle"
            ],
            "altar_riddle" => [
                "id" => "altar_riddle",
                "type" => "riddle",
                "name" => "Алтарная головоломка",
                "desc" => "На алтаре высечено: «Чем больше берёшь, тем больше оставляешь. Что это?»",
                "question" => "Ваш ответ:",
                "answer" => "шаги",
                "hint" => "Ты оставляешь их на земле, уходя вперёд.",
                "successMsg" => "§aАлтарь открылся, внутри лежит ржавый ключ.",
                "unlockDoor" => ""
            ]
        ];

        $cfg = new Config($this->loader->getDataFolder() . "puzzles.yml", Config::YAML);
        $cfg->setAll($defaults);
        $cfg->save();
        $this->loadPuzzles();
    }

    public function getPuzzle(string $id): ?Puzzle{
        return $this->puzzles[$id] ?? null;
    }

    /** @return Puzzle[] */
    public function getPuzzles(): array{ return $this->puzzles; }

    public function showPuzzle(Player $player, Puzzle $puzzle): void{
        $player->sendMessage("§6§l═══ {$puzzle->getName()} ═══§r");
        $player->sendMessage("§7{$puzzle->getDescription()}\n");

        match ($puzzle->getType()) {
            Puzzle::TYPE_RIDDLE => $this->showRiddle($player, $puzzle),
            Puzzle::TYPE_LEVER => $this->showLever($player, $puzzle),
            Puzzle::TYPE_ITEM => $this->showItemPuzzle($player, $puzzle),
            default => null
        };
    }

    private function showRiddle(Player $player, Puzzle $puzzle): void{
        $player->sendMessage("§e{$puzzle->getQuestion()}");
        $player->sendMessage("§7Подсказка: {$puzzle->getHint()}");
        $player->sendMessage("§8Используйте: §f/puzzle answer {$puzzle->getId()} <ответ>");
    }

    private function showLever(Player $player, Puzzle $puzzle): void{
        $player->sendMessage("§e{$puzzle->getQuestion()}");
        $player->sendMessage("§7Подсказка: {$puzzle->getHint()}");
        $player->sendMessage("§8Используйте: §f/puzzle lever {$puzzle->getId()} <влево|вправо>");
    }

    private function showItemPuzzle(Player $player, Puzzle $puzzle): void{
        $player->sendMessage("§eТребуется предмет: §f{$puzzle->getRequiredItem()}");
        $player->sendMessage("§8Используйте: §f/puzzle use {$puzzle->getId()}");
    }

    public function solveRiddle(Player $player, string $puzzleId, string $answer): bool{
        $puzzle = $this->getPuzzle($puzzleId);
        if ($puzzle === null || $puzzle->getType() !== Puzzle::TYPE_RIDDLE) {
            $player->sendMessage("§cГоловоломка не найдена.");
            return false;
        }

        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return false;

        $solved = $bp->getData()->getSolvedPuzzles();
        if (in_array($puzzleId, $solved, true)) {
            $player->sendMessage("§cГоловоломка уже решена.");
            return false;
        }

        if (strtolower(trim($answer)) !== strtolower(trim($puzzle->getAnswer()))) {
            $player->sendMessage("§cНеверный ответ. Попробуйте ещё раз.");
            return false;
        }

        return $this->completePuzzle($player, $puzzle);
    }

    public function pullLever(Player $player, string $puzzleId, string $direction): bool{
        $puzzle = $this->getPuzzle($puzzleId);
        if ($puzzle === null || $puzzle->getType() !== Puzzle::TYPE_LEVER) {
            $player->sendMessage("§cГоловоломка не найдена.");
            return false;
        }

        $dir = strtolower(trim($direction));
        if (!in_array($dir, ["влево", "вправо"], true)) {
            $player->sendMessage("§cИспользуйте: /puzzle lever {$puzzleId} <влево|вправо>");
            return false;
        }

        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return false;

        $leverIndex = $bp->getData()->getCurrentLeverIndex($puzzleId);
        $expected = $puzzle->getLevers()[$leverIndex] ?? null;

        if ($expected === null) {
            return false;
        }

        if ($dir !== $expected) {
            $player->sendMessage("§cРычаг заскрежетал, но ничего не произошло. Нужно начать заново.");
            $bp->getData()->resetLeverProgress($puzzleId);
            return false;
        }

        $bp->getData()->advanceLeverProgress($puzzleId);

        if ($bp->getData()->getCurrentLeverIndex($puzzleId) >= count($puzzle->getLevers())) {
            return $this->completePuzzle($player, $puzzle);
        }

        $player->sendMessage("§aРычаг встал на место. Осталось: " . (count($puzzle->getLevers()) - $bp->getData()->getCurrentLeverIndex($puzzleId)));
        return true;
    }

    public function useItemOnPuzzle(Player $player, string $puzzleId): bool{
        $puzzle = $this->getPuzzle($puzzleId);
        if ($puzzle === null || $puzzle->getType() !== Puzzle::TYPE_ITEM) {
            $player->sendMessage("§cГоловоломка не найдена.");
            return false;
        }

        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return false;

        $inventory = $bp->getData()->getInventory();
        if (!in_array($puzzle->getRequiredItem(), $inventory, true)) {
            $player->sendMessage("§cНужен предмет: §e{$puzzle->getRequiredItem()}");
            return false;
        }

        return $this->completePuzzle($player, $puzzle);
    }

    private function completePuzzle(Player $player, Puzzle $puzzle): void{
        $bp = $this->loader->getPlayerManager()->getPlayerByPlayer($player);
        if ($bp === null) return;

        $bp->getData()->addSolvedPuzzle($puzzle->getId());

        $msg = $puzzle->getSuccessMessage() !== ""
            ? $puzzle->getSuccessMessage()
            : "§a✔ Головоломка «{$puzzle->getName()}» решена!";

        $player->sendMessage($msg);

        // Reward
        $stats = $bp->getData()->getStats();
        $stats->addExp(50);
        $stats->addMoney(30);
        $player->sendMessage("§6+30 монет | +50 опыта");

        $this->loader->getQuestManager()->checkPuzzleObjectives($player, $puzzle->getId());

        // Check if player is standing near the unlocked door
        $areaManager = new \iwantblood\game\area\AreaManager($this->loader);
        $current = $areaManager->getArea($bp->getData()->getCurrentArea());
        if ($current !== null) {
            foreach ($current->getDoors() as $door) {
                if ($door->getLockId() === $puzzle->getId()) {
                    $player->sendMessage("§aВы чувствуете, что замок {$door->getDirection()} открылся!");
                }
            }
        }

        $this->loader->getQuestManager()->checkQuestCompletion($player);
    }
}
