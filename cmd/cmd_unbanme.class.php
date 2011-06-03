<?php

class cmd_unbanme extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "";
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
	
	public function run_unbanme($bot, $from, $chan, $channel) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->access =($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($this->access < $channel->getSetting("canban") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		$this->unbanme_dynamic($bot,$from,$chan,$channel,$from->getHostmask());
		$this->unbanme_static($bot,$from,$chan,$channel,$from->getHostmask());
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNBANME_DONE",$chan->getName()));
		$this->fireEvent(); //event entry
	}
	
	public function unbanme_dynamic($bot, $from, $chan, $channel, $mask) {
		if(($cban = $chan->getMatchingBan($mask)) == null) {
			return;
		}
		$modestr = "";
		$modecount = 0;
		for($chanban = $cban; $chanban != null; $chanban = $chan->getMatchingBan($mask,$chanban)) {
			if($modecount > 0) $modestr.=" ";
			$modestr .= "-b ".$chanban->getmask();
			$modecount++;
			if($modecount >= 6) {
				$bot->send("MODE ".$chan->getName()." ".$modestr);
				$modestr = "";
				$modecount = 0;
			}
		}
		if($modecount > 0) {
			$bot->send("MODE ".$chan->getName()." ".$modestr);
		}
	}
	
	public function unbanme_static($bot, $from, $chan, $channel, $mask) {
		if(($cban = $channel->getMatchingBan($mask)) == null) {
			return;
		}
		if($this->access < $channel->getSetting("staticban") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		$modestr = "";
		$modecount = 0;
		for($chanban = $cban; $chanban != null; $chanban = $channel->getMatchingBan($mask,$chanban)) {
			if($modecount > 0) $modestr.=" ";
			$modestr .= "-b ".$chanban->getmask();
			$modecount++;
			if($modecount >= 6) {
				$bot->send("MODE ".$chan->getName()." ".$modestr);
				$modestr = "";
				$modecount = 0;
			}
		}
		if($modecount > 0) {
			$bot->send("MODE ".$chan->getName()." ".$modestr);
		}
	}
	
}

?>