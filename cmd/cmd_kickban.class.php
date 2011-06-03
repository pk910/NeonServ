<?php

class cmd_kickban extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1 %2-";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = "#cankick";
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
	
	public function run_kickban($bot, $from, $chan, $channel, $target, $reason) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->access =($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($this->access < $channel->getSetting("cankick") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		WhoisHandler::recheckAll($chan,$this,"recheckedAll",array($bot, $from, $chan, $channel, $target, $reason));
	}
	
	public function recheckedAll($bot, $from, $chan, $channel, $target, $reason, $users) {
		$this->modestr = "";
		$this->modecount = 0;
		$kickedusers = false;
		$noprocess = false;
		if($target[0] == "*") {
			$auth=substr($target,1);
			$user=Database::getUser($auth);
			if($user != null) {
				$uaccess = $user->getChannelAccess($channel);
			} else {
				$uaccess = 0;
			}
			if($this->access < $channel->getProtectionMinAccess($uaccess)) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NICK_PROTECTED",$target));
				return;
			}
			//TODO: isProtected
			$processed = false;
			for(list($cuser,$index) = $chan->getUsers(); $cuser != null; list($cuser,$index) = $chan->getUsers($index)) {
				if($cuser->getAuth() != null && strtolower($cuser->getAuth()) == strtolower($auth)) {
					$processed = true;
					$bot->send("MODE ".$chan->getName()." +b ".Tools::generateUserBanmask($cuser));
					$bot->send("KICK ".$chan->getName()." ".$cuser->getNick()." :(".$from->getNick().") ".$reason);
					//TODO compress outgoing commands (check for existing bans, remove duplicates)
					$kickedusers = true;
				}
			}
			if(!$processed) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"KICK_NO_TARGETS",$auth));
			}
		} else {
			$targetuser = irc_cache::getUserByNick($target);
			$user=Database::getUser($targetuser);
			if($user != null) {
				$uaccess = $user->getChannelAccess($channel);
			} else {
				$uaccess = 0;
			}
			if($this->access < $channel->getProtectionMinAccess($uaccess)) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NICK_PROTECTED",$target));
				return;
			}
			//TODO: isProtected
			if(!$chan->userOnChan($targetuser)) {
				//USER_NOT_JOINED
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_JOINED",$target,$chan->getName()));
			} else {
				//TODO: generate hostmask
				$mask = $targetuser->getNick()."!*@*";
				$genmask = Tools::generateUserBanmask($targetuser);
				if($genmask != null) $mask = $genmask;
				$bot->send("MODE ".$chan->getName()." +b ".$mask);
				$bot->send("KICK ".$chan->getName()." ".$targetuser->getNick()." :(".$from->getNick().") ".$reason);
				$kickedusers = true;
			}
		}
		if($kickedusers) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"KICK_DONE",$chan->getName()));
			$this->fireEvent(); //event entry
		}
	}
	
}

?>