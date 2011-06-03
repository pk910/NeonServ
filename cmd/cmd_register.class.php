<?php

class cmd_register extends cmd {
	public static $forcedparams = "%B %U %C";
	public static $defaultparams = "%1 %2";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $lang,$user,$textbot;
	
	public static function init() {
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_register($bot, $from, $chan, $target, $noreset) {
		if($this->textbot == null) $this->textbot = $bot;
		if($chan == null) {
			$this->textbot->send("NOTICE",$from,lang::output($lang,"LESS_PARAMCOUNT"));
			return;
		}
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		//access to this command is controlled by the database.
		if($target == "") {
			$channel = Database::getChannel($chan->getName());
			if(!Database::isAnyBotOnChannel($channel)) {
				$this->textbot->send("NOTICE",$from,lang::output($lang,"LESS_PARAMCOUNT"));
				return;
			}
			$this->register($bot,$from,$chan,"2","<old owner>",null);
		} else if(strtolower($target) == strtolower($from->getNick())) {
			$this->register($bot,$from,$chan,$from->getAuth(),$from->getNick(),$noreset);
		} else if($target[0] == "*") {
			WhoisHandler::checkUser(substr($target,1),$this,"checkedAuth",array($bot, $from, $chan, $noreset));
		} else {
			WhoisHandler::getAuth($target,$this,"checkedUser",array($bot, $from, $chan, $noreset));
		}
	}
	
	public function checkedAuth($bot, $from, $chan, $noreset, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"AUTH_NOT_EXIST",$whois->auth));
			return;
		}
		$this->register($bot,$from,$chan,$noreset,$whois->auth);
	}
	
	public function checkedUser($bot, $from, $chan, $noreset, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_EXIST",$whois->getAuthUser->getNick()));
			return;
		}
		$this->register($bot,$from,$chan,$noreset,$whois->getAuthUser->getAuth(),$whois->getAuthUser->getNick());
	}
	
	public function register($bot,$from,$chan,$noreset,$auth,$nick = null) {
		if($auth == null && $nick != null && $noreset != "2") {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_AUTHED",$nick));
			return;
		}
		$channel = Database::getChannel($chan->getName());
		if($channel != null && Database::isBotOnChannel($bot,$channel,true)) {
			//already registered
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"REGISTER_ALREADY",$chan->getName()));
			return;
		}
		if($noreset != "2") {
			$user = Database::getUser($auth);
			if($user == null) {
				$user = Database::newUser($auth);
			}
		}
		$ownerset = false;
		if($channel != null && $noreset != "1" && $noreset != "2") {
			for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
				Database::delChanUser($cuser);
			}
		} elseif($channel != null && $noreset != "2") {
			for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
				if($cuser->getAccess() == 500) {
					if($cuser->getUser() == $user) 
						$ownerset = true;
					else
						$cuser->setAccess(499); //prevent 2 users with 500 Access
				} elseif($user->getUser() == $user) {
					$cuser->setAccess(500);
					$ownerset = true;
				}
			}
		} else if($channel == null) {
			if($noreset == "2") {
				$this->textbot->send("NOTICE",$from,"This channel is NOT in the database, yet. so you can't pass the \0022\002 (do not touch userlist) argument");
				return;
			} else {
				$channel = Database::newChannel($chan);
			}
		}
		if(!$ownerset && $noreset != "2") {
			$chanuser = Database::newChanUser($channel,$user,500);
		}
		Database::addBotChannel($bot,$channel);
		$bot->send("JOIN ".$chan->getName());
		if(is_a($bot->getBotClass(),"NeonServ")) { //HACK HACK HACK! TODO: find a better solution
			$channel->setSetting("registered",time());
			$channel->setSetting("registrator",$this->user->getID());
		}
		//registered
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"REGISTER_DONE",$chan->getName(),$auth));
	}
	
	
}

?>