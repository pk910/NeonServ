<?php

class cmd_devoice extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1-";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = "#canvoice";
	private $lang,$user,$bot,$textbot,$modestr,$modecount,$access;
	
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
	
	public function run_devoice($bot, $from, $chan, $channel, $targets) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->access = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($this->access < $channel->getSetting("canvoice") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		WhoisHandler::recheckAll($chan,$this,"devoice",array($bot, $from, $chan, $channel, $targets));
	}
	
	public function devoice($bot, $from, $chan, $channel, $targets, $whois) {
		$targets=explode(" ",$targets);
		$this->modestr = "";
		$this->modecount = 0;
		$devoicedusers = false;
		$noprocess = false;
		foreach($targets as $target) {
			if($target[0] == "*") {
				$auth=substr($target,1);
				$user=Database::getUser($auth);
				if($user != null) {
					$uaccess = $user->getChannelAccess($channel,false);
				} else {
					$uaccess = 0;
				}
				if($this->access < $channel->getProtectionMinAccess($uaccess)) {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NICK_PROTECTED",$target));
					continue;
				}
				$processed = false;
				for(list($cuser,$index) = $chan->getUsers(); $cuser != null; list($cuser,$index) = $chan->getUsers($index)) {
					if($cuser->getAuth() != null && strtolower($cuser->getAuth()) == strtolower($auth)) {
						$processed = true;
						$devoicedusers = true;
						if(($chan->getUserFlags($cuser,true) & irc_chanuser::MODE_VOICED) > 0) {
							$this->devoiceUser($cuser->getNick(),$chan);
						}
					}
				}
				if(!$processed) $noprocess = true;
			} else {
				$targetuser = irc_cache::getUserByNick($target);
				$user=Database::getUser($targetuser);
				if($user != null) {
					$uaccess = $user->getChannelAccess($channel,false);
				} else {
					$uaccess = 0;
				}
				if($this->access < $channel->getProtectionMinAccess($uaccess)) {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NICK_PROTECTED",$target));
					continue;
				}
				if(!$chan->userOnChan($targetuser)) {
					//user not on chan
					$noprocess = true;
				} else if(($chan->getUserFlags($targetuser,true) & irc_chanuser::MODE_VOICED) > 0) {
					$this->devoiceUser($target,$chan);
					$devoicedusers = true;
				} else {
					//user not voiced
					$devoicedusers = true;
				}
			}
		}
		if($this->modecount > 0) {
			$this->bot->send("MODE ".$chan->getName()." ".$this->modestr);
			$this->modestr = "";
			$this->modecount = 0;
		}
		if($noprocess) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"NOPROCESS",$this->bot->getBotUser()->getNick()));
		}
		if($devoicedusers) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DEVOICE_DONE",$chan->getName()));
			$this->fireEvent(); //event entry
		}
	}
	
	private function devoiceUser($user,$chan) {
		if($this->modestr != "") $this->modestr.=" ";
		$this->modestr.="-v ".$user;
		$this->modecount++;
		if($this->modecount == 6) {
			$this->bot->send("MODE ".$chan->getName()." ".$this->modestr);
			$this->modestr = "";
			$this->modecount = 0;
		}
	}
	
}

?>