<?php

class cmd_deluser {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 1;
	private $lang,$user,$access;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN | CMDFLAG_VALIDAUTH;
	}
	
	public function run_deluser($bot, $from, $channel, $target) {
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = $this->user->getChannelAccess($channel);
		$this->access = $uaccess;
		if($uaccess < $channel->getSetting("candel") && !$this->user->getGodMode()) {
			$bot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		if($target[0] == "*") {
			$this->deluser($bot, $from, $channel, substr($target,1));
		} else {
			WhoisHandler::getAuth(IRC_Cache::getUserByNick($target),$this,"checkedUser",array($bot, $from, $channel));
		}
	}
	
	public function checkedUser($bot, $from, $channel, $whois) {
		if(!$whois->found) {
			$bot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_EXIST",$whois->getAuthUser->getNick()));
			return;
		}
		$this->deluser($bot,$from,$channel,$whois->getAuthUser->getAuth(),$whois->getAuthUser->getNick());
	}
	
	public function deluser($bot, $from, $channel, $auth, $nick = null) {
		if($auth == null && $nick != null) {
			$bot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_AUTHED",$nick));
			return;
		}
		$user = Database::getUser($auth);
		if($user == null || ($chanuser = $user->getChannel($channel)) == null) {
			//User is not on the channels user list
			$bot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_NOT_ADDED",$auth,$channel->getName()));
			return;
		}
		//remove the user from the userlist
		$access = $chanuser->getAccess();
		if($access >= $this->access) {
			$bot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_OUTRANKED",$auth));
			return;
		}
		Database::delChanUser($chanuser);
		$bot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_DELETED",$auth,$access,$channel->getName()));
	}
	
}

?>