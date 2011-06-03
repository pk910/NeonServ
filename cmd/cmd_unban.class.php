<?php

class cmd_unban extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 1;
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
	
	public function run_unban($bot, $from, $chan, $channel, $mask) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->access =($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($this->access < $channel->getSetting("canban") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		$exp[0] = explode("!",$mask,2);
		$exp[1] = explode("@",$mask,2);
		if(count($exp[0]) == 1 && count($exp[1]) == 1 && !preg_match("#(\*|\.)#i",$mask)) {
			WhoisHandler::getAuth($mask,$this,"checkedUser",array($bot, $from, $chan, $channel, $mask));
		} else {
			$this->unban($bot,$from,$chan,$channel,$mask);
		}
	}
	
	public function checkedUser($bot, $from, $chan, $channel, $mask, $whois) {
		if(!$whois->found) {
			$this->unban($bot,$from,$chan,$channel,$mask);
			return;
		}
		$genmask = Tools::generateUserBanmask($whois->getAuthUser,true);
		if($genmask != null) $mask = $genmask;
		$this->unban($bot,$from,$chan,$channel,$mask);
	}
	
	public function unban($bot, $from, $chan, $channel, $mask) {
		$mask = Tools::generateBanmask($mask);
		$ban = new irc_ban($mask);
		if(($cban = $chan->getBansMatching($ban)) == null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNBAN_NOMATCH",$ban->getmask()));
			return;
		}
		$modestr = "";
		$modecount = 0;
		for($chanban = $cban; $chanban != null; $chanban = $chan->getBansMatching($ban,$chanban)) {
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
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNBAN_DONE",$ban->getMask()));
		$this->fireEvent(); //event entry
	}
	
}

?>