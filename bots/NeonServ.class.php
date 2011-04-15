<?php

class NeonServ {
	private $textbot;
	private $bots = array();
	
	public function NeonServ($id) {
		//constructor
		//we can add other bots using this class here
		$bots = Database::getBots($id);
		foreach($bots as $settings) {
			BotHandler::addBot($settings,$this);
		}
	}
	
	public function addBot($bot) {
		$this->bots[] = $bot;
		modcmd::bind($bot, BIND_JOIN, null, $this, "join");
		modcmd::bind($bot, BIND_PART, null, $this, "part");
		modcmd::bind($bot, BIND_QUIT, null, $this, "quit");
		modcmd::bind($bot, BIND_KICK, null, $this, "kick");
		$binds = Database::loadBotBinds($bot);
		foreach($binds as $bind) {
			if(CMDManager::functionExists($bind['function'])) {
				if($bind['parameters'] != "") {
					$params = " ".$bind['parameters'];
				} elseif(CMDManager::getFunctionDefaultArgs($bind['function']) != "") {
					$params = " ".CMDManager::getFunctionDefaultArgs($bind['function']);
				} else {
					$params = "";
				}
				$header = new CMDHeader();
				$header->extras = $bind;
				modcmd::bind($bot, BIND_CMD, $bind['command'], $this, "loadcmd", "%H %PC ".CMDManager::getFunctionArgs($bind['function']).$params,$header);
			}
		}
	}
	
	public function loadcmd() {
		$args = func_get_args();
		$offset = 1;
		$header = $args[0];
		$paramcount = $args[1];
		$command = $header->command;
		$bot = $header->bot;
		$textbot = ($this->textbot ? $this->textbot : $bot);
		$from = $header->from;
		$chan = $header->chan;
		$bind = $header->extras;
		$global_access = $bind['global_access'];
		$bind_flags = $bind['flags'];
		$allparams = $header->allparams;
		$flags = CMDManager::getFunctionFlags($bind['function']);
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		if(($flags & CMDFLAG_VALIDCHAN) && ($chan == null || $chan->getUsers() == null)) {
			$textbot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
			return;
		}
		$db_chan = null;
		if(($flags & CMDFLAG_DATABASECHAN) > 0) {
			if($chan == null || ($db_chan = Database::getChannel($chan)) == null) {
				$textbot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
				return;
			}
		}
		
		//TODO Check if the Bot is on the channel - if not select another bot!
		if($chan != null) {
			if(!$chan->userOnChan($bot->getBotUser())) {
				foreach($this->bots as $cbot) {
					if($chan->userOnChan($cbot->getBotUser())) {
						//we've replaced $bot
						//we also have to replace $bot in the other param
						for($i = $offset+1; $i<count($args); $i++) {
							if($args[$i] == $bot) $args[$i] = $cbot; //TODO: dirty!!!
						}
						$bot = $cbot;
						break;
					}
				}
			}
		}
		if(($flags & CMDFLAG_BOTONCHAN) && !$chan->userOnChan($bot->getBotUser())) {
			$textbot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
			return;
		}
		if(($flags & CMDFLAG_VALIDAUTH) && $from->getAuth() == null) {
			$textbot->send("NOTICE",$from,lang::output($lang,"CMD_AUTH"));
			return;
		}
		$minparams = CMDManager::getFunctionMinArgs($bind['function']);
		if($paramcount < $minparams) {
			$textbot->send("NOTICE",$from,lang::output($lang,"LESS_PARAMCOUNT"));
			return;
		}
		$user = Database::getUser($from);
		if($global_access > 0) {
			if($user == null || $user->getAccess() < $global_access) {
				$textbot->send("NOTICE",$from,lang::output($lang,"CMD_PRIVILEGED",$command));
				return;
			}
		}
		/*
		define("BINDFLAG_NEEDGOD",0x0001);
		*/
		if(($bind_flags & BINDFLAG_NEEDGOD) > 0) {
			if($user == null || !$user->getGodMode()) {
				$textbot->send("NOTICE",$from,lang::output($lang,"CMD_GODMODE"));
				return;
			}
		}
		if(($func = CMDManager::getInstance($bind['function'])) == null) return;
		/* debugging only (shows the type of the passed variables)
		foreach(array_slice($args,$offset+1) as $entry) {
			if(is_object($entry))
				echo "[object] ".get_class($entry)."\n";
			else
				echo gettype($entry)."\n";
		}
		*/
		if($bot != $textbot && method_exists($func,"settextbot")) {
			$func->settextbot($textbot);
		}
		if(is_subclass_of($func,"cmd")) {
			$func->setupEvent($from,$chan,$db_chan,$command." ".$allparams);
		}
		call_user_func_array(array($func,"run_".$bind['function']),array_slice($args,$offset+1));
	}
	
	public function join($bot,$user,$channel) {
		WhoisHandler::getAuth($user,$this,"join_auth",array($bot, $user, $channel));
	}
	
	public function join_auth($bot,$user,$channel,$whois) {
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		$db_user = Database::getUser($user);
		$db_chanuser = ($db_user == null ? null : $db_user->getChannel($db_channel));
		$textbot = ($this->textbot ? $this->textbot : $bot);
		//check for active bans
		$ban = $db_channel->getMatchingBan($user);
		if($ban != null) {
			$bot->send("MODE ".$channel->getName()." +b ".$ban->getMask());
			$bot->send("KICK ".$channel->getName()." ".$user->getNick()." :(".$ban->getOwner().") ".$ban->getReason());
			return null;
		}
		//[END] check for active bans
		//update channel maximum users
		$usercount = 0;
		for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
			$usercount++;
		}
		if($db_channel->getSetting("maxusers") < $usercount) {
			$db_channel->setSetting("maxusers",$usercount);
		}
		//[END]update channel maximum users
		//greeting
		if($db_chanuser != null && $db_channel->getSetting("usergreeting") != "") {
			$greeting = $db_channel->getSetting("usergreeting");
		} else {
			$greeting = $db_channel->getSetting("greeting");
		}
		if($greeting != "") {
			$greeting = str_replace("\$A",($db_chanuser != null ? $db_chanuser->getAccess() : 0),$greeting);
			$greeting = str_replace("\$B",$bot->getBotUser()->getNick(),$greeting);
			$greeting = str_replace("\$D",strftime("d.%m.%Y",time()),$greeting);
			$greeting = str_replace("\$N",$user->getNick(),$greeting);
			$greeting = str_replace("\$H",$user->getIdent()."@".$user->getHost(),$greeting);
			$greeting = str_replace("\$U",$user->getAuth(),$greeting);
			$greeting = str_replace("\$T",strftime("%H:%M:%S",time()),$greeting);
			$textbot->send("NOTICE",$user,"[".$channel->getName()."] ".$greeting);
		}
		//[END] greeting
		if($db_channel->getSetting("dynlimit") > 0 && $channel->getFromCache(__CLASS__."_dynlimit") == null) {
			$timer = Timer::newTimer(30,$this,"dynlimitTimer",array($bot,$channel));
			$channel->saveToCache(__CLASS__."_dynlimit",$timer,30);
		}
		//TODO: dynlimit
		//op/voice
		if($db_chanuser == null || $db_chanuser->isNoAutoOp() == false) {
			$access = ($db_chanuser != null ? $db_chanuser->getAccess() : 0);
			if($access >= $db_channel->getSetting("getop") || $user->isBot()) {
				$bot->send("MODE ".$channel->getName()." +o".(VOICEANDOP ? "v" : "")." ".$user->getNick().(VOICEANDOP ? " ".$user->getNick() : ""));
			} elseif($access >= $db_channel->getSetting("getvoice")) {
				$bot->send("MODE ".$channel->getName()." +v ".$user->getNick());
			}
		}
		//[END] op/voice
		//infoline & seen update & autoinvite
		if($db_chanuser != null) {
			if($access >= $db_channel->getSetting("userinfo") && $db_chanuser->getInfoLine() != "") {
				$onchan = false;
				//check if the user is already on the channel
				for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
					if($cuser->getAuth() != null && strtolower($cuser->getAuth()) == strtolower($user->getAuth())) {
						$onchan = true;
						break;
					}
				}
				if(time() - $db_chanuser->getLastSeen() > 10 && !$onchan) {
					$infoline = $db_chanuser->getInfoLine();
					$infoline = str_replace("\$A",$access,$infoline);
					$infoline = str_replace("\$B",$bot->getBotUser()->getNick(),$infoline);
					$infoline = str_replace("\$D",strftime("d.%m.%Y"),$infoline);
					$infoline = str_replace("\$N",$user->getNick(),$infoline);
					$infoline = str_replace("\$H",$user->getIdent()."@".$user->getHost(),$infoline);
					$infoline = str_replace("\$U",$user->getAuth(),$infoline);
					$infoline = str_replace("\$T",strftime("%H:%M:%S"),$infoline);
					$textbot->send("PRIVMSG",$channel,$user->getNick().": ".$infoline);
				}
			}
			$otherchan = false;
			for($cchan = $user->getChannels(); $cchan != null; $cchan = $user->getChannels($cchan)) {
				if($cchan != $channel) {
					//TODO: Check if theres a bot using this class on the channel
					$otherchan = true;
					break;
				}
			}
			if(!$otherchan) {
				//invite the user to all channels the user has autoinvite enabled
				for($cchanuser = $db_user->getChannels();$cchanuser != null;$cchanuser=$db_user->getChannels($cchanuser)) {
					if($cchanuser != $db_chanuser && $cchanuser->isAutoInvite() && ($circ_chan=irc_cache::getChannel($cchanuser->getChannel()->getName())) != null) {
						foreach($this->bots as $cbot) {
							if($cbot->getBotUser()->isOnChannel($circ_chan)) {
								//check if bot has op on the channel
								if(($circ_chan->getUserFlags($cbot->getBotUser(),true) & irc_chanuser::MODE_CHANOP) == 0) continue; //check another bot
								$cbot->send("INVITE ".$user->getNick()." ".$circ_chan->getName());
								break;
							}
						}
					}
				}
			}
			$db_chanuser->setLastSeen();
		} else {
			$db_channel->setSetting("lastvisit",time());
		}
		//[END] infoline & seen update & autoinvite
	}
	
	public function dynlimitTimer($bot,$channel) {
		$channel->deleteFromCache(__CLASS__."_dynlimit");
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		$dynlimit = $db_channel->getSetting("dynlimit");
		if($dynlimit == 0) return;
		$usercount = 0;
		for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
			$usercount++;
		}
		$found = false;
		if($chan->userOnChan($bot->getBotUser()) && ($chan->getUserFlags($bot->getBotUser(),true) & irc_chanuser::MODE_CHANOP) > 0) $found = true;
		if($found == false) {
			for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
				if($chan->userOnChan($bot->getBotUser()) && ($chan->getUserFlags($bot->getBotUser(),true) & irc_chanuser::MODE_CHANOP) > 0) break;
			}
		}
		if($bot == null) return; //no oped bots on the channel - do nothing
		$bot->send("MODE ".$channel->getName()." +l ".($usercount + $dynlimit));
	}
	
	//Bot $bot, IRC_User $user, IRC_Channel $channel, String $reason
	public function part($bot,$user,$channel,$reason) {
		WhoisHandler::getAuth($mask,$this,"part_auth",array($bot, $user, $channel, $reason));
	}
	
	public function part_auth($bot,$user,$channel,$reason) {
		//just update seen
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		$db_user = Database::getUser($user);
		$db_chanuser = ($db_user == null ? null : $db_user->getChannel($db_channel));
		if($db_chanuser != null) $db_chanuser->setLastSeen();
	}
	
	//Bot $bot, IRC_User $user, String $reason
	public function quit($bot,$user,$reason) {
		//just update seen
		if(($db_user = Database::getUser($user)) != null) {
			for($chanuser = $db_user->getChannels(); $chanuser != null; $chanuser = $db_user->getChannels($chanuser)) {
				$chanuser->setLastSeen();
			}
		}
	}
	
	//Bot $bot, IRC_User $user, IRC_Channel $channel, IRC_User $target, String $reason
	public function kick($bot,$user,$channel,$target,$reason) {
		WhoisHandler::getAuths(array($user,$target),$this,"kick_auth",array($bot,$user,$channel,$target,$reason));
	}
	
	public function kick_auth($bot,$user,$channel,$target,$reason) {
		//update seen of the target
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		$uaccess = 0;
		if(($target_user = Database::getUser($target)) != null) {
			$target_chanuser = $target_user->getChannel($db_channel);
			if($target_chanuser != null) {
				$target_chanuser->setLastSeen();
				$uaccess = $target_chanuser->getAccess();
			}
		}
		//check if target was protected
		$user_user = Database::getUser($user);
		$access = ($user_user == null ? 0 : $user_user->getChannelAccess($db_channel));
		if($access < $db_channel->getProtectionMinAccess($uaccess)) {
			//protected
			$bot->send("KICK ".$channel->getName()." ".$user->getNick()." :".lang::output($this->lang,"USER_NICK_PROTECTED",$target->getNick()));
		}
	}
	
	
	
}

?>