<?php

class cmd_bind extends cmd {
	public static $forcedparams = "%B %U";
	public static $defaultparams = "%1 %2 %3-";
	public static $forcedflags = 0;
	public static $min_params = 2;
	public static $require_access = 0;
	private $lang,$user,$textbot;
	
	public static function init() {
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_bind($bot, $from, $command, $function, $params) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
        //access to this command is controlled by the database.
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
			if(CMDManager::getFunctionFlags($bind['function']) & CMDFLAG_DATABASECHAN) $dc = "%DC"; else $dc = "null";
			if($params != "") {
				$parameters = " ".$params;
			} elseif(CMDManager::getFunctionDefaultArgs($function) != "") {
				$parameters = " ".CMDManager::getFunctionDefaultArgs($function);
			} else {
				$parameters = "";
			}
			modcmd::bind($bot, BIND_CMD, $command, $bot->getBotClass(), "loadcmd", "%%".$function." %CMD %B %U %C ".$dc." %PC 0 0 ".CMDManager::getFunctionArgs($function).$parameters);
			//command bound.
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"BIND_DONE",$command,$function.($params == "" ? "" : " ".$params)));
		} else {
			//function doesn't exist.
			$this->textbot->send("NOTICE",$from,"Function `".$function."` does not exist!");
		}
	}
	
	
}

?>