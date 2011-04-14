<?php

class cmd_unregister extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $lang,$user,$textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN | CMDFLAG_VALIDAUTH;
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_unregister($bot, $from, $chan, $channel, $code) {
		if($this->textbot == null) $this->textbot = $bot;
        if($chan == null) {
            $this->textbot->send("NOTICE",$from,lang::output($lang,"LESS_PARAMCOUNT"));
            return;
        }
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$access = ($this->user == null ? 0 : $this->user->getAccess());
        if($this->user == null || !$this->user->getGodMode()) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		if($channel->getSetting("nodelete") == "1" && $access < SET_NODELETE_ACCESS) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNREGISTER_NONE","NODELETE"));
			return;
		}
		if($channel->getSetting("nogaccess") == "1" && $access < SET_NOGACCESS_ACCESS) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNREGISTER_NONE","NOGACCESS"));
			return;
		}
		Database::delBotChannel($bot,$channel);
		$bot->send("PART ".$chan->getName()." :unregistered");
		$channel->setDisabled(true);
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNREGISTER_DONE"));
	}
	
	
}

?>