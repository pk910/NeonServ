<?php

class cmd_bind extends cmd {
	public static $forcedparams = "%B %U";
	public static $defaultparams = "%1 %2 %3 %4-";
	public static $forcedflags = 0;
	public static $min_params = 3;
	public static $require_access = 0;
	private $lang,$user,$textbot;
	
	public static function init() {
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_bind($bot, $from, $botnick, $command, $function, $params) {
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
		foreach($binds as $bind) {
			if(strtolower($bind['command']) == strtolower($command)) {
				//command already bound.
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"BIND_NONE",$command));
				return;
			}
		}
		$function = strtolower($function);
		$command = strtolower($command);
		if(CMDManager::functionExists($function)) {
			Database::addBotBind($bot,$command,$function,$params);
			if($params != "") {
				$parameters = " ".$params;
			} elseif(CMDManager::getFunctionDefaultArgs($function) != "") {
				$parameters = " ".CMDManager::getFunctionDefaultArgs($function);
			} else {
				$parameters = "";
			}
			$bind = array();
			$bind['command'] = $command;
			$bind['function'] = $function;
			$bind['parameters'] = $params;
			$bind['global_access'] = 0;
			$bind['flags'] = 0;
			$header = new CMDHeader();
			$header->extras = $bind;
			modcmd::bind($bot, BIND_CMD, $command, $bot->getBotClass(), "loadcmd", "%H %PC ".CMDManager::getFunctionArgs($function).$parameters,$header);
			//command bound.
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"BIND_DONE",$command,$function.($params == "" ? "" : " ".$params)));
		} else {
			//function doesn't exist.
			$this->textbot->send("NOTICE",$from,"Function `".$function."` does not exist!");
		}
	}
	
	
}

?>