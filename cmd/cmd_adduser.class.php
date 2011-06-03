<?php

class cmd_adduser extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1 %2";
	public static $forcedflags = 0;
	public static $min_params = 2;
	public static $require_access = "#canadd";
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
	
	public function run_adduser($bot, $from, $channel, $target, $access) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		if(strtolower($access) == "peon" || strtolower($access) == "voice") $access = 100;
		if(strtolower($access) == "op") $access = 200;
		if(strtolower($access) == "master") $access = 300;
		if(strtolower($access) == "coowner" || strtolower($access) == "co") $access = 400;
		if(strtolower($access) == "owner") $access = 500;
		if(!is_numeric($access) || $access < 1 || $access > 500) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ADDUSER_BAD_ACCESS",$access));
			return;
		}
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($uaccess < $channel->getSetting("canadd") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		if($access > $uaccess-1) { //We don't use  $access >= $uaccess  because users can also pass 499.9 ...  (499.9 >= 500) = FALSE  and the entry would be added (rounded to 500)
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ADDUSER_LOW_ACCESS"));
			return;
		}
		if($target[0] == "*") {
			WhoisHandler::checkUser(substr($target,1),$this,"checkedAuth",array($bot, $from, $channel, $access));
		} else {
			WhoisHandler::getAuth(IRC_Cache::getUserByNick($target),$this,"checkedUser",array($bot, $from, $channel, $access));
		}
	}
	
	public function checkedAuth($bot, $from, $channel, $access, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"AUTH_NOT_EXIST",$whois->auth));
			return;
		}
		$this->adduser($bot,$from,$channel, $access,$whois->auth);
	}
	
	public function checkedUser($bot, $from, $channel, $access, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_EXIST",$whois->getAuthUser->getNick()));
			return;
		}
		$this->adduser($bot,$from,$channel,$access,$whois->getAuthUser->getAuth(),$whois->getAuthUser->getNick());
	}
	
	public function adduser($bot, $from, $channel, $access, $auth, $nick = null) {
		if($auth == null && $nick != null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_AUTHED",$nick));
			return;
		}
		$user = Database::getUser($auth);
		if($user == null) {
			//Add a new user to the database
			$user = Database::newUser($auth);
		} elseif(($chanuser = $user->getChannel($channel)) != null) { //User is already on the userlist
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ADDUSER_ALREADY_ADDED",$auth,$channel->getName(),$chanuser->getAccess()));
			return;
		}
		//add the user
		$chanuser = Database::newChanUser($channel,$user,$access);
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ADDUSER_ADDED",$auth,$channel->getName(),$access));
		$this->fireEvent(); //event entry
	}
	
}

?>