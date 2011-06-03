<?php

class cmd_mdeluser extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1 %2 %3";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = "#candel";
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
	
	public function run_mdeluser($bot, $from, $channel, $match, $access, $access_to) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		$this->access = $uaccess;
		if($uaccess < $channel->getSetting("candel") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		if($access == null) {
			$lower_access = 1;
			$higher_access = $this->access - 1;
			$set_access = false;
		} else if($access_to == null) {
			$exp = explode("-", $access);
			$lower_access = $exp[0];
			$higher_access = (count($exp) > 1 ? $exp[1] : $exp[0]);
			$set_access = true;
		} else {
			$higher_access = $access_to;
			$lower_access = $access;
			$set_access = true;
		}
		if($match == null) $match = "*";
		$pmatch = Tools::preg_prepare($match);
		$delcount = 0;
		for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
			if($cuser->getAccess() >= $lower_access && $cuser->getAccess() <= $higher_access && preg_match("#^".$pmatch."\$#i",$cuser->getUser()->getUsername())) {
				$access = $cuser->getAccess();
				if($access >= $this->access) {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_OUTRANKED",$cuser->getUser()->getUsername()));
				} else {
					$delcount++;
					Database::delChanUser($cuser);
				}
			}
		}
		if($set_access) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"MDEL_DONE_ACCESS",$match,($lower_access == $higher_access ? $higher_access : $lower_access."-".$higher_access),$channel->getName()));
		} else {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"MDEL_DONE",$match,$channel->getName()));
		}
		if($delcount > 0) {
			$this->fireEvent(); //event entry
		}
	}
	
}

?>