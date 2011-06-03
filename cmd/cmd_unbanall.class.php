<?php

class cmd_unbanall extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "#canban";
	private $lang,$user,$access,$textbot;
	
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
	
	public function run_unbanall($bot, $from, $chan, $channel) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->access =($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($this->access < $channel->getSetting("canban") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		$this->unbanall($bot,$from,$chan,$channel,"*!*@*");
	}
	
	public function unbanall($bot, $from, $chan, $channel, $mask) {
		$ban = new irc_ban($mask);
		if(($cban = $chan->getBansMatching($ban)) == null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNBANALL_NOMATCH",$chan->getName()));
			return;
		}
		$bot->send("MODE ".$chan->getName()." -b *!*@*");
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNBANALL_DONE",$chan->getName()));
		$this->fireEvent(); //event entry
	}
	
}

?>