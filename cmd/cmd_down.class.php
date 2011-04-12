<?php

class cmd_down extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "0";
	private $lang,$user,$bot,$textbot,$modestr,$modecount,$oppedusers,$noprocess;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN | CMDFLAG_VALIDAUTH;
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_down($bot, $from, $chan, $channel) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$flags = $chan->getUserFlags($from,true);
		if(($flags & (irc_chanuser::MODE_CHANOP | irc_chanuser::MODE_VOICED)) > 0) {
			//deop and devoice
			$bot->send("MODE ".$chan->getName()." -ov ".$from->getNick()." ".$from->getNick());
		} else {
			//not opped or voiced
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DOWN_NOT_OPED_OR_VOICED",$chan->getName()));
		}
	}
	
}

?>