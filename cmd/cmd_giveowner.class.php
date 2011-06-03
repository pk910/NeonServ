<?php

class cmd_giveowner extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1 %2";
	public static $forcedflags = 0;
	public static $min_params = 2;
	public static $require_access = "#canclvl";
	private $lang,$user,$textbot;
	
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
	
	public function run_giveowner($bot, $from, $channel, $target, $code) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($uaccess < 500) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		if($target[0] == "*") {
			WhoisHandler::checkUser(substr($target,1),$this,"checkedAuth",array($bot, $from, $channel, $code));
		} else {
			WhoisHandler::getAuth(IRC_Cache::getUserByNick($target),$this,"checkedUser",array($bot, $from, $channel, $code));
		}
	}
	
	public function checkedAuth($bot, $from, $channel, $access, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"AUTH_NOT_EXIST",$whois->auth));
			return;
		}
		$this->giveowner($bot,$from,$channel,$whois->auth,$code);
	}
	
	public function checkedUser($bot, $from, $channel, $code, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_EXIST",$whois->getAuthUser->getNick()));
			return;
		}
		if($whois->getAuthUser->getAuth() == null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_AUTHED",$whois->getAuthUser->getNick()));
			return;
		}
		$this->giveowner($bot,$from,$channel,$whois->getAuthUser->getAuth(),$code);
	}
	
	public function giveowner($bot, $from, $channel, $auth, $code) {
		$user = Database::getUser($auth);
		if($user == null || ($chanuser = $user->getChannel($channel)) == null) {
			//User is not on the channels user list
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_NOT_ADDED",$auth,$channel->getName()));
			return;
		}
		//change the access of the user
		$chanuser->setAccess(500);
		$chanuser2 = $this->user->getChannel($channel);
		$chanuser2->setAccess(499);
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"GIVEOWNER_DONE",$channel->getName(),$auth,$from->getAuth()));
		$this->fireEvent(); //event entry
	}
	
}

?>