<?php

class cmd_up extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "0";
	private $lang,$user,$bot,$textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN | CMDFLAG_VALIDAUTH;
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_up($bot, $from, $chan, $channel) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		$flags = $chan->getUserFlags($from,true);
		if($uaccess >= $channel->getSetting("getop") || ($this->user != null && $this->user->getGodMode())) {
			$pattern = irc_chanuser::MODE_CHANOP | (VOICEANDOP ? irc_chanuser::MODE_VOICED : 0);
			if(($flags & $pattern) < $pattern) {
				//op
				$bot->send("MODE ".$chan->getName()." +o".(VOICEANDOP ? "v" : "")." ".$from->getNick().(VOICEANDOP ? " ".$from->getNick() : ""));
			} else {
				//already oped
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UP_ALREADY_OP",$chan->getName()));
			}
		} elseif($uaccess >= $channel->getSetting("getvoice")) {
			if(($flags & irc_chanuser::MODE_VOICED) == 0) {
				//voice
				$bot->send("MODE ".$chan->getName()." +v ".$from->getNick());
			} else {
				//already voiced
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UP_ALREADY_VOICE",$chan->getName()));
			}
		}
	}
	
}

?>