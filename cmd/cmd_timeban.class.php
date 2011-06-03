<?php

class cmd_timeban extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1 %2 %3-";
	public static $forcedflags = 0;
	public static $min_params = 2;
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
	
	public function run_timeban($bot, $from, $chan, $channel, $mask, $duration, $reason) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->access =($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($this->access < $channel->getSetting("staticban") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		$duration = Tools::str2time($duration,$from);
		if($duration === null) {
			$this->textbot->send("NOTICE",$from,lang::output($lang,"TIMEBAN_DURATION",$period));
		}
		WhoisHandler::recheckAll($chan,$this,"recheckedAll",array($bot, $from, $channel, $mask, $duration, $reason));
	}
	
	public function recheckedAll($bot, $from, $channel, $mask, $duration, $reason, $users) {
		$exp[0] = explode("!",$mask,2);
		$exp[1] = explode("@",$mask,2);
		if(count($exp[0]) == 1 && count($exp[1]) == 1) {
			WhoisHandler::getAuth($mask,$this,"checkedUser",array($bot, $from, $channel, $mask, $duration, $reason, $users));
		} else {
			$this->addban($bot,$from,$channel,$mask,$duration,$reason,$users);
		}
	}
	
	public function checkedUser($bot, $from, $channel, $mask, $duration, $reason, $users, $whois) {
		if(!$whois->found) {
			$this->addban($bot,$from,$channel,$mask,$duration,$reason,$users);
			return;
		}
		$genmask = Tools::generateUserBanmask($whois->getAuthUser);
		if($genmask != null) $mask = $genmask;
		$this->addban($bot,$from,$channel,$mask,$duration,$reason,$users);
	}
	
	public function addban($bot, $from, $channel, $mask, $duration, $reason, $users) {
		$mask = Tools::generateBanmask($mask);
		$ban = new DB_Ban($channel,$mask);
		$ban->setReason($reason);
		$ban->setOwner($from->getNick());
		if(($cban = $channel->getMatchingBan($mask)) != null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"BAN_ALREADY",$cban->getmask(),$channel->getName()));
			return;
		}
		$matching = array();
		for(list($cuser,$index) = $users->channel->getUsers(); $cuser != null; list($cuser,$index) = $users->channel->getUsers($index)) {
			if($ban->match($cuser)) {
				if($cuser->getAuth() != null && $user = Database::getUser($cuser,false)) {
					$uaccess = $user->getChannelAccess($channel,false);
					$minaccess = $channel->getProtectionMinAccess($uaccess);
					if($this->access < $minaccess) {
						//PROTECTED!
						$this->textbot->send("NOTICE",$from,lang::output($this->lang,"BAN_PROTECTED",$cuser->getNick()));
						return;
					}
				}
				//TODO: check if user is protected (+k - Network Service)
				
				$matching[] = $cuser;
			}
		}
		$bot->send("MODE ".$channel->getName()." +b ".$mask);
		foreach($matching as $user) {
			$bot->send("KICK ".$channel->getName()." ".$user->getNick()." :(".$ban->getOwner().") ".$ban->getReason());
		}
		$ban->setTimeout($duration);
		$channel->addBan($ban);
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ADDBAN_ADDED",$mask,$channel->getName()));
		$this->fireEvent(); //event entry
	}
	
}

?>