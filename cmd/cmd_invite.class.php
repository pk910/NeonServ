<?php

class cmd_invite extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1-";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "#getinvite";
	private $lang,$user,$textbot,$error;
	const ERROR_NOACCESS = 0x0001;
	const ERROR_SELF_ONCHAN = 0x0002;
	
	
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
	
	public function run_invite($bot, $from, $chan, $channel, $targets) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		$targets = explode(" ",$targets);
		$invite = array();
		foreach($targets as $target) {
			if((count($targets) == 1 && $target == "") || strtolower($target) == strtolower($from->getNick())) {
				//self invite
				foreach($invite as $invited) {
					if($invited == strtolower($from->getNick())) continue;
				}
				if($uaccess < $channel->getSetting("getinvite") && ($this->user == null || !$this->user->getGodMode())) {
					if(($this->error & self::ERROR_NOACCESS) == 0) {
						$this->error |= self::ERROR_NOACCESS;
						$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
					}
					continue;
				}
				if($chan->userOnChan($from)) {
					if(($this->error & self::ERROR_SELF_ONCHAN) == 0) {
						$this->error |= self::ERROR_SELF_ONCHAN;
						$this->textbot->send("NOTICE",$from,lang::output($this->lang,"INVITE_SELF_IN_CHAN",$channel->getName()));
					}
					continue;
				}
				$invite[]=strtolower($from->getNick());
				$bot->send("INVITE ".$from->getNick()." ".$channel->getName());
				$this->fireEvent(); //event entry
			} else {
				//invite others
				foreach($invite as $invited) {
					if($invited == strtolower($target)) continue;
				}
				$user=irc_cache::getUserByNick($target);
				if($uaccess < $channel->getSetting("getop") && ($this->user == null || !$this->user->getGodMode())) {
					if(($this->error & self::ERROR_NOACCESS) == 0) {
						$this->error |= self::ERROR_NOACCESS;
						$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
					}
					continue;
				}
				$invite[] = strtolower($target);
				if($chan->userOnChan($user)) {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"INVITE_IN_CHAN",$target,$channel->getName()));
					continue;
				}
				$continue = false;
				for($cobj = $chan->getFromCache("invited",null); $cobj != null; $cobj = $chan->getFromCache("invited",$cobj)) {
					if($cobj->getObject() == strtolower($target)) {
						$this->textbot->send("NOTICE",$from,lang::output($this->lang,"INVITE_TIMEOUT",$target,$channel->getName()));
						$continue = true;
						break;
					}
				}
				if($continue) continue;
				WhoisHandler::getAuth($user,$this,"inviteUser",array($bot, $from, $chan, $channel));
			}
		}
	}
	
	
	public function inviteUser($bot, $from, $chan, $channel, $whois) {
		//to be continued
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_EXIST",$whois->getAuthUser->getNick()));
			return;
		}
		if(($user = Database::getUser($whois->getAuthUser)) != null) {
			if(Database::isNoInvite($user,$channel)) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"INVITE_RESTRICTED",$whois->getAuthUser->getNick(),$channel->getName()));
				return;
			}
		}
		$chan->saveToCache("invited",strtolower($whois->getAuthUser->getNick()),300);
		$bot->send("INVITE ".$whois->getAuthUser->getNick()." ".$channel->getName());
		$userlang= ($user == null ? DEFAULT_LANG : $user->getLang());;
		$this->textbot->send("NOTICE",$whois->getAuthUser,lang::output($userlang,"INVITE_INVITED_USER",$channel->getName(),$from->getNick(),$bot->getBotUser()->getNick(),$channel->getName(),$channel->getName()));
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"INVITE_INVITED_FROM",$whois->getAuthUser->getNick(),$channel->getName()));
		$this->fireEvent(); //event entry
	}
	
}

?>