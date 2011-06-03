<?php

class cmd_deluser extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1";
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
	
	public function run_deluser($bot, $from, $channel, $target) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		$this->access = $uaccess;
		if($uaccess < $channel->getSetting("candel") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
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
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_EXIST",$whois->getAuthUser->getNick()));
			return;
		}
		$this->deluser($bot,$from,$channel,$whois->getAuthUser->getAuth(),$whois->getAuthUser->getNick());
	}
	
	public function deluser($bot, $from, $channel, $auth, $nick = null) {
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
		//remove the user from the userlist
		$access = $chanuser->getAccess();
		if($access >= $this->access) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_OUTRANKED",$auth));
			return;
		}
		Database::delChanUser($chanuser);
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_DELETED",$auth,$access,$channel->getName()));
		$this->fireEvent(); //event entry
	}
	
}

?>