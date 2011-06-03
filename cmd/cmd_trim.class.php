<?php

class cmd_trim extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1 %2";
	public static $forcedflags = 0;
	public static $min_params = 2;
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
	
	public function run_trim($bot, $from, $chan, $channel, $group, $duration) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		$this->access = $uaccess;
		if(strtolower($group) == "ban" || strtolower($group) == "bans") {
			if($uaccess < $channel->getSetting("staticban") && ($this->user == null || !$this->user->getGodMode())) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
				return;
			}
			$duration = Tools::str2time($duration,$from);
			if($duration === null) {
				$this->textbot->send("NOTICE",$from,lang::output($lang,"TIMEBAN_DURATION",$period));
			}
			$this->trim_bans($bot, $from, $channel, $duration);
		} else {
			if(strtolower($group) == "user" || strtolower($group) == "users") {
				$lower_access = 1;
				$higher_access = $this->access - 1;
			} else {
				$exp = explode("-", $access);
				$lower_access = $exp[0];
				$higher_access = (count($exp) > 1 ? $exp[1] : $exp[0]);
			}
			if($uaccess < $channel->getSetting("candel") && ($this->user == null || !$this->user->getGodMode())) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
				return;
			}
			$duration = Tools::str2time($duration,$from);
			if($duration === null) {
				$this->textbot->send("NOTICE",$from,lang::output($lang,"TIMEBAN_DURATION",$period));
			}
			WhoisHandler::recheckAll($chan,$this,"trim_users",array($bot, $from, $channel, $lower_access, $higher_access, $duration));
		}
	}
	
	public function trim_users($bot, $from, $channel, $lower_access, $higher_access, $duration, $whois) {
		$onchan = array();
		for(list($cuser,$index) = $whois->channel->getUsers(); $cuser != null; list($cuser,$index) = $whois->channel->getUsers($index)) {
			if($cuser->getAuth() != null) {
				$onchan[strtolower($cuser->getAuth())] = true;
			}
		}
		$delcount = 0;
		for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
			if($cuser->getAccess() >= $lower_access && $cuser->getAccess() <= $higher_access && (!$onchan[strtolower($cuser->getUser()->getUsername())] && time() - $cuser->getLastSeen() > $duration)) {
				$access = $cuser->getAccess();
				if($access >= $this->access) {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_OUTRANKED",$cuser->getUser()->getUsername()));
				} else {
					$delcount++;
					Database::delChanUser($cuser);
				}
			}
		}
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"TRIM_USERS_DONE",$delcount,$lower_access,$higher_access,$channel->getName(),Tools::time2str($duration,2,$this->lang)));
		if($delcount > 0) {
			$this->fireEvent(); //event entry
		}
	}
	
	public function trim_bans($bot, $from, $channel, $duration) {
		$delcount = 0;
		$masks = array();
		for($ban = $channel->getBans(); $ban != null; $ban = $channel->getBans($ban)) {
			if(time() - $ban->getTriggered() >= $duration) {
				$masks[] = $ban->getMask();
				$channel->delBan($ban);
				$delcount++;
			}
		}
		$modestr = "";
		$modecount = 0;
		$serverinfo = $bot->getBotServerInfo();
		$maxmodes = $serverinfo['MODES'];
		if(!$maxmodes) $maxmodes = 6;
		for($i = 0; $i < count($masks); $i++) {
			$modestr += "-b ".$masks[$i]." ";
			$modecount++;
			if($modecount == $maxmodes) {
				$bot->send("MODE ".$channel->getName()." ".$modestr);
				$modecount = 0;
				$modestr = "";
			}
		}
		if($modestr != "") {
			$bot->send("MODE ".$channel->getName()." ".$modestr);
		}
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"TRIM_BANS_DONE",$delcount,$channel->getName(),Tools::time2str($duration,2,$this->lang)));
		if($delcount > 0) {
			$this->fireEvent(); //event entry
		}
	}
	
}

?>