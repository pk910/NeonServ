<?php

class cmd_myaccess extends cmd {
	public static $forcedparams = "%B %U";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $textbot,$user,$lang;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDAUTH;
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_myaccess($bot, $from, $target) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		if($target != "" && strtolower($target) != $from->getNick()) {
			if($this->user == null || !$this->user->getGodMode()) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"MYACCESS_OPER"));
				return;
			}
			if($target[0] == "*") {
				WhoisHandler::checkUser(substr($target,1),$this,"checkedAuth",array($bot, $from));
			} else {
				WhoisHandler::getAuth($target,$this,"checkedUser",array($bot, $from));
			}
		} else {
			$this->myaccess($bot,$from,$this->user,$from->getAuth());
		}
	}
	
	public function checkedAuth($bot, $from, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"AUTH_NOT_EXIST",$whois->auth));
			return;
		}
		$user = Database::getUser($whois->auth);
		$this->myaccess($bot,$from,$user,$whois->auth);
	}
	
	public function checkedUser($bot, $from, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_EXIST",$whois->getAuthUser->getNick()));
			return;
		}
		$user = Database::getUser($whois->getAuthUser);
		$this->myaccess($bot,$from,$user,$whois->getAuthUser->getAuth());
	}
	
	public function myaccess($bot, $from, $user, $auth) {
		$table = new Table(3);
		$channels = 0;
		$owners = 0;
		if($user != null) {
			for($chanuser = $user->getChannels(); $chanuser != null; $chanuser = $user->getChannels($chanuser)) {
				if(!Database::isBotOnChannel($bot,$chanuser->getChannel(),true)) continue;
				$chan = $chanuser->getChannel();
				$access = $user->getChannelAccess($chan,false,true);
				if($access == 500) $owners++;
				$channels++;
				$flags = "";
				if($chanuser->isSuspended())
					$flags .= "-";
				elseif($access >= $chan->getSetting("getop"))
					$flags .= "@";
				elseif($access >= $chan->getSetting("getvoice"))
					$flags .= "+";
				$table->add($chan->getName(),$flags.$access,$chanuser->getInfoLine());
			}
		}
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"MYACCESS_TOP",($user != null ? $user->getUsername() : $auth)));
		$lines = $table->end();
		if($channels == 0) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"LIST_NONE"));
		} else {
			foreach($lines as $line) {
				$this->textbot->send("NOTICE",$from,$line);
			}
		}
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"MYACCESS_END",$channels,$owners));
	}
	
}

?>