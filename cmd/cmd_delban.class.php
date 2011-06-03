<?php

class cmd_delban extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = "#staticban";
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
	
	public function run_delban($bot, $from, $chan, $channel, $mask) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->access =($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($this->access < $channel->getSetting("staticban") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		$exp[0] = explode("!",$mask,2);
		$exp[1] = explode("@",$mask,2);
		if(count($exp[0]) == 1 && count($exp[1]) == 1 && !preg_match("#(\*|\.)#i",$mask)) {
			WhoisHandler::getAuth($mask,$this,"checkedUser",array($bot, $from, $channel, $mask));
		} else {
			$this->delban($bot,$from,$channel,$mask);
		}
	}
	
	public function checkedUser($bot, $from, $channel, $mask, $whois) {
		if(!$whois->found) {
			$this->delban($bot,$from,$channel,$mask);
			return;
		}
		$genmask = Tools::generateUserBanmask($whois->getAuthUser,true);
		if($genmask != null) $mask = $genmask;
		$this->delban($bot,$from,$channel,$mask);
	}
	
	public function delban($bot, $from, $channel, $mask) {
		$mask = Tools::generateBanmask($mask);
		$ban = new DB_Ban($channel,$mask);
		$c=0;
		for($cban = $channel->getBansMatching($ban); $cban != null; $cban = $channel->getBansMatching($ban,$cban)) {
			$channel->delBan($cban);
			$c++;
		}
		if($c > 0) {
			$bot->send("MODE ".$channel->getName()." -b ".$mask);
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELBAN_DONE",$mask));
			$this->fireEvent(); //event entry
		} else {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELBAN_NONE",$mask));
		}
	}
	
}

?>