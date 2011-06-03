<?php

class cmd_resync extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1 @+";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "0";
	private $lang,$user,$bot,$textbot,$modestr,$modecount;
	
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
	
	public function run_resync($bot, $from, $chan, $channel, $mask, $changemodes) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($uaccess < $channel->getSetting("staticban") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		WhoisHandler::recheckAll($chan,$this,"recheckedAll",array($bot, $from, $chan, $channel, $mask, $changemodes));
	}
	
	public function recheckedAll($bot, $from, $chan, $channel, $match, $changemodes, $users) {
		$op = false;
		$voice = false;
		for($i = 0; $i < strlen($changemodes); $i++) {
			if($changemodes[$i] == "@") $op = true;
			if($changemodes[$i] == "+") $voice = true;
		}
		if($match == "") $match = "*";
		$pmatch = Tools::preg_prepare($match);
		$channel->loadUsers();
		foreach($users->channel->getUsersArray() as $cuser) {
			if(!preg_match("#^".$pmatch."\$#i",$cuser->getNick()) || $cuser->isBot() || $cuser->isProtected()) continue;
			$flags = $chan->getUserFlags($cuser,true);
			$rights = 0;
			$user = Database::getUser($cuser);
			$access = ($user == null ? 0 : $user->getChannelAccess($channel,false));
			if($access >= $channel->getSetting("getop")) {
				$rights |= irc_chanuser::MODE_CHANOP | (VOICEANDOP ? irc_chanuser::MODE_VOICED : 0);
			} elseif($access >= $channel->getSetting("getvoice")) {
				$rights |= irc_chanuser::MODE_VOICED;
			}
			$setflags = $rights & ~$flags;
			$clrflags = $flags & ~$rights;
			if(($setflags & irc_chanuser::MODE_CHANOP) > 0 && $op) {
				$this->userMode($cuser->getNick(),$chan,"+o");
			} elseif(($setflags & irc_chanuser::MODE_VOICED) > 0 && $voice) {
				$this->userMode($cuser->getNick(),$chan,"+v");
			}
			if(($clrflags & irc_chanuser::MODE_CHANOP) > 0 && $op) {
				$this->userMode($cuser->getNick(),$chan,"-o");
			} elseif(($clrflags & irc_chanuser::MODE_VOICED) > 0 && $voice) {
				$this->userMode($cuser->getNick(),$chan,"-v");
			}
		}
		if($this->modestr != "") {
			$this->bot->send("MODE ".$chan->getName()." ".$this->modestr);
			$this->modestr = "";
			$this->modecount = 0;
		}
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"RESYNC_DONE",$channel->getName()));
		$this->fireEvent(); //event entry
	}
	
	private function userMode($user,$chan,$mode) {
		if($this->modestr != "") $this->modestr.=" ";
		$this->modestr.=$mode." ".$user;
		$this->modecount++;
		if($this->modecount == 6) {
			$this->bot->send("MODE ".$chan->getName()." ".$this->modestr);
			$this->modestr = "";
			$this->modecount = 0;
		}
	}
	
}

?>