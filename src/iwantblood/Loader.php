<?php

declare(strict_types=1);

namespace iwantblood;

use iwantblood\engine\world\WorldManager;
use iwantblood\game\npc\NPCManager;
use iwantblood\game\quest\QuestManager;
use iwantblood\game\story\StoryManager;
use iwantblood\player\BloodLastPlayerManager;
use iwantblood\player\commands\NPCCommand;
use iwantblood\player\commands\QuestCommand;
use iwantblood\player\commands\StoryCommand;
use iwantblood\player\PlayerListener;
use iwantblood\task\TipBoardTask;
use pocketmine\plugin\PluginBase;

class Loader extends PluginBase {

    public const NAME = "BloodLast";
    public const VERSION = "1.0.0";

    private WorldManager $worldManager;
    private BloodLastPlayerManager $playerManager;
    private QuestManager $questManager;
    private StoryManager $storyManager;
    private NPCManager $npcManager;

    public function onLoad(): void{}

    public function onEnable(): void{
        @mkdir($this->getDataFolder());

        $this->worldManager = new WorldManager($this);
        $this->playerManager = new BloodLastPlayerManager($this);
        $this->questManager = new QuestManager($this);
        $this->storyManager = new StoryManager($this);
        $this->npcManager = new NPCManager($this);

        $this->getServer()->getPluginManager()->registerEvents(new PlayerListener($this->playerManager, $this), $this);

        $this->getServer()->getCommandMap()->registerAll("bloodlast", [
            new QuestCommand($this),
            new NPCCommand($this),
            new StoryCommand($this)
        ]);

        $this->getScheduler()->scheduleRepeatingTask(new TipBoardTask($this), 20);

        $this->getLogger()->info(sprintf("Loaded game: %s [%s]", self::NAME, self::VERSION));
    }

    public function onDisable(): void{
        if (isset($this->playerManager)) {
            $this->playerManager->saveAll();
        }
    }

    public function getWorldManager(): WorldManager{
        return $this->worldManager;
    }

    public function getPlayerManager(): BloodLastPlayerManager{
        return $this->playerManager;
    }

    public function getQuestManager(): QuestManager{
        return $this->questManager;
    }

    public function getStoryManager(): StoryManager{
        return $this->storyManager;
    }

    public function getNPCManager(): NPCManager{
        return $this->npcManager;
    }
}