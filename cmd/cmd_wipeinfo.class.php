<?php

class cmd_wipeinfo extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1 %2";
	public static $forcedflags = 0;
	public static $min_params = 2;
	public static $require_access = "#wipeinfo";
	private $lang,$user,$textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN | CMDFLAG_VALIDAUTH;
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_wipeinfo($bot, $from, $channel, $target) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($uaccess < $channel->getSetting("wipeinfo") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		if($target[0] == "*") {
			WhoisHandler::checkUser(substr($target,1),$this,"checkedAuth",array($bot, $from, $channel));
		} else {
			WhoisHandler::getAuth(IRC_Cache::getUserByNick($target),$this,"checkedUser",array($bot, $from, $channel));
		}
	}
	
	public function checkedAuth($bot, $from, $channel, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"AUTH_NOT_EXIST",$whois->auth));
			return;
		}
		$this->wipeinfo($bot,$from,$channel,$whois->auth);
	}
	
	public function checkedUser($bot, $from, $channel, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_EXIST",$whois->getAuthUser->getNick()));
			return;
		}
		$this->wipeinfo($bot,$from,$channel,$whois->getAuthUser->getAuth(),$whois->getAuthUser->getNick());
	}
	
	public function wipeinfo($bot, $from, $channel, $auth, $nick = null) {
		if($auth == null && $nick != null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_AUTHED",$nick));
			return;
		}
		$user = Database::getUser($auth);
		if($user == null || ($chanuser = $user->getChannel($channel)) == null) {
			//User is not on the channels user list
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_NOT_ADDED",$auth,$channel->getName()));
			return;
		}
		$uaccess = $chanuser->getAccess();
		if($uaccess >= $this->user->getChannelAccess($channel)) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_OUTRANKED",$auth));
			return;
		}
		//remove the infoline of the user
		$chanuser->setInfoLine("");
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"WIPEINFO_DONE",$auth,$channel->getName()));
		$this->fireEvent(); //event entry
	}
	
}

?>