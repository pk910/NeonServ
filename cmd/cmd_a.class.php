<?php

class cmd_a extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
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
	
	public function run_a($bot, $from, $channel, $target) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		if($target == "" || strtolower($target) == strtolower($from->getNick())) {
			$this->showAccess($bot,$from,$channel,$from->getAuth(),$from->getNick());
		} else if($target[0] == "*") {
			WhoisHandler::checkUser(substr($target,1),$this,"checkedAuth",array($bot, $from, $channel));
		} else {
			WhoisHandler::getAuth($target,$this,"checkedUser",array($bot, $from, $channel));
		}
	}
	
	public function checkedAuth($bot, $from, $channel, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"AUTH_NOT_EXIST",$whois->auth));
			return;
		}
		$this->showAccess($bot,$from,$channel,$whois->auth);
	}
	
	public function checkedUser($bot, $from, $channel, $whois) {
		$this->showAccess($bot,$from,$channel,$whois->getAuthUser->getAuth(),$whois->getAuthUser->getNick());
	}
	
	public function showAccess($bot,$from,$channel,$auth,$nick = null) {
		if(($auth == null && $nick != null) || ($user = Database::getUser($auth)) == null) {
			//dummy output -> 0 access
			if($nick == null || $auth == null)  
				$out = lang::output($this->lang,"A_KNOWN_AUTH",($nick == null ? $auth : $nick),0,$channel->getName());
			else
				$out = lang::output($this->lang,"A_KNOWN_NICK",$nick,$auth,0,$channel->getName());
			$this->textbot->send("NOTICE",$from,$out);
			return;
		}
		$chanuser = $user->getChannel($channel);
		if($chanuser == null)
			$access = 0;
		else
			$access = $chanuser->getAccess();
		$godmode = $user->getGodMode();
		if($nick == null)  
			$out = lang::output($this->lang,($godmode ? "A_KNOWN_AUTH_GOD" : "A_KNOWN_AUTH"),$auth,$access,$channel->getName());
		else
			$out = lang::output($this->lang,($godmode ? "A_KNOWN_NICK_GOD" : "A_KNOWN_NICK"),$nick,$auth,$access,$channel->getName());
		if(($gaccess = $user->getAccess()) > 0)
			$out .= lang::output($this->lang,"A_GLOBAL_ACCESS",$gaccess);
		$this->textbot->send("NOTICE",$from,$out);
		if($chanuser != null && $chanuser->isSuspended())
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"A_SUSPENDED",($nick == null ? $auth : $nick),$channel->getName()));
		if($chanuser != null && ($infoline = $chanuser->getInfoLine()) != null)
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"A_INFOLINE",$infoline));
	}
	
	
}

?>