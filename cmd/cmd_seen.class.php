<?php

class cmd_seen extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = 0;
	private $lang,$user,$textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN;
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_seen($bot, $from, $chan, $channel, $target) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		if($target == "" || strtolower($target) == strtolower($from->getNick())) {
			$this->seen($bot,$from,$chan,$channel,$from->getAuth(),$from->getNick());
		} else if($target[0] == "*") {
			WhoisHandler::checkUser(substr($target,1),$this,"checkedAuth",array($bot, $from, $chan, $channel));
		} else {
			WhoisHandler::getAuth($target,$this,"checkedUser",array($bot, $from, $chan, $channel));
		}
	}
	
	public function checkedAuth($bot, $from, $chan, $channel, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"AUTH_NOT_EXIST",$whois->auth));
			return;
		}
		$this->seen($bot,$from,$chan,$channel,$whois->auth);
	}
	
	public function checkedUser($bot, $from, $chan, $channel, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_EXIST",$whois->getAuthUser->getNick()));
			return;
		}
		$this->seen($bot,$from,$chan,$channel,$whois->getAuthUser->getAuth(),$whois->getAuthUser->getNick());
	}
	
	public function seen($bot,$from,$chan,$channel,$auth,$nick = null) {
		if($auth == null && $nick != null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_AUTHED",$nick));
			return;
		}
		$user = Database::getUser($auth);
		if($user == null || ($chanuser = $user->getChannel($channel)) == null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_NOT_ADDED",($nick == null ? $auth : $nick),$channel->getName()));
			return;
		}
		if($nick == null) {
			WhoisHandler::recheckAll($chan,$this,"seen_auth",array($bot, $from, $channel, $auth, $chanuser));
		} else {
			$irc_user = irc_cache::getUserByNick($nick);
			if($chan->userOnChan($irc_user)) {
				$seen = -1;
			} else {
				$seen = $chanuser->getLastSeen();
			}
			$this->seen2($bot,$from,$channel,$auth,$nick,$seen);
		}
	}
	
	public function seen_auth($bot,$from,$channel,$auth,$chanuser,$whois) {
		$onchan = array();
		for(list($cuser,$index) = $whois->channel->getUsers(); $cuser != null; list($cuser,$index) = $whois->channel->getUsers($index)) {
			if($cuser->getAuth() != null) {
				$onchan[strtolower($cuser->getAuth())] = true;
			}
		}
		if(array_key_exists(strtolower($auth),$onchan)) {
			$seen = -1;
		} else {
			$seen = $chanuser->getLastSeen();
		}
		$this->seen2($bot,$from,$channel,$auth,null,$seen);
	}
	
	public function seen2($bot,$from,$channel,$auth,$nick,$seen) {
		if($seen == -1) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SEEN_NOW",($nick == null ? $auth : $nick)));
		} elseif($seen == 0) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SEEN_NEVER",($nick == null ? $auth : $nick),$channel->getName()));
		} else {
			$time = Tools::time2str(time() - $seen,2,$this->lang);
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SEEN_TIME",($nick == null ? $auth : $nick),$channel->getName(),$time));
		}
	}
	
}

?>