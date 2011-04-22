<?php

class cmd_unbind extends cmd {
	public static $forcedparams = "%B %U";
	public static $defaultparams = "%1 %2";
	public static $forcedflags = 0;
	public static $min_params = 2;
	public static $require_access = 0;
	private $lang,$user,$textbot;
	
	public static function init() {
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_unbind($bot, $from, $botnick, $command) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
        //access to this command is controlled by the database.
		//find a bot with this nick
		$foundbot = false;
		for($cbot = BotHandler::getBot(); $cbot != null; $cbot = BotHandler::getBot($cbot)) {
			if(($user = $cbot->getBotUser()) != null && strtolower($user->getNick()) == strtolower($botnick)) {
				$foundbot = true;
				$bot = $cbot;
			}
		}
		if(!$foundbot) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"BIND_UNKNOWN_BOT",$botnick));
			return;
		}
		$binds = Database::loadBotBinds($bot);
		$found = false;
		foreach($binds as $bind) {
			if(strtolower($bind['command']) == strtolower($command)) {
				$found = $bind;
			}
		}
		if($found == false) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNBIND_NONE",$command));
			return;
		}
		Database::delBotBind($found['id']);
		modcmd::unbind($bot, BIND_CMD, $command, $bot->getBotClass(), "loadcmd");
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNBIND_DONE",$command));
	}
	
	
}

?>