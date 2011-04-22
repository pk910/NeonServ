<?php

class NeonSpam {
	private $textbot;
	private $bots = array();
	
	public function NeonSpam($id) {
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
		modcmd::bind($bot, BIND_PUBM, null, $this, "message");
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
		if(!is_a($header,"CMDHeader")) return;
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
			if($chan == null || ($db_chan = Database::getChannel($chan)) == null || (($flags & CMDFLAG_DATABASECHAN_DISABLED) == 0 && $db_chan->isDisabled())) {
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
			$textbot->send("NOTICE",$from,lang::output($lang,"LESS_PARAMCOUNT",$command));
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
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		$db_user = Database::getUser($user);
		$db_chanuser = ($db_user == null ? null : $db_user->getChannel($db_channel));
		$textbot = ($this->textbot ? $this->textbot : $bot);
		//joinflood check
	}
	
	public function message($bot,$user,$channel,$text) {
		if($user->isBot()) return;
		$irc_chanuser = $channel->getChanUser($user);
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		if(!$irc_chanuser) return;
		$scanstate = $db_channel->getSetting("scanstate");
		$userstate = $channel->getUserFlags($user,true);
		if(($scanstate & SPAMSERV_SCAN_CHANOPS) == 0 && ($userstate & irc_chanuser::MODE_CHANOP) > 0) return;
		echo"scanops passed\n";
		if(($scanstate & SPAMSERV_SCAN_VOICED) == 0 && ($userstate & irc_chanuser::MODE_VOICED) > 0) return;
		echo"scanvoices passed\n";
		$user = Database::getUser($user);
		$access =($user == null ? 0 : $user->getChannelAccess($db_channel,false));
		if($access >= $db_channel->getSetting("scanexcept")) return;
		echo"scanexcept passed\n";
		if(($scanstate & SPAMSERV_SCAN_SPAM) > 0) {
			echo"spamscan\n";
			$alert = $this->spamscan($bot,$user,$channel,$db_channel,$irc_chanuser);
			if($alert) return;
		}
		if(($scanstate & SPAMSERV_SCAN_FLOOD) > 0) {
			echo"floodscan\n";
			$alert = $this->floodscan($bot,$user,$channel,$db_channel,$irc_chanuser);
			if($alert) return;
		}
	}
	
	private function spamscan($bot,$user,$channel,$db_channel,$irc_chanuser) {
		//spam check
		$spamobject = $irc_chanuser->getFromCache(__CLASS__ . "_spamnode");
		if($spamobject == null) {
			echo"null\n";
			$spamnode = new NeonSpam_SpamNode();
			$irc_chanuser->saveToCache(__CLASS__ . "_spamnode",$spamnode,3600);
		} else {
			echo"not null\n";
			$irc_chanuser->updateCacheExpire(__CLASS__ . "_spamnode",3600);
			$spamnode = $spamobject->getObject();
		}
		$crc32 = crc32($text);
		echo$crc32."\n";
		if($spamnode->spam_lastmessage == $crc32) {
			$spamnode->spam_repeated++;
			$maxrepeat = $db_channel->getSetting("maxrepeat");
			if($spamnode->spam_repeated > $maxrepeat + 2) {
				//SPAM!
				$bot->send("NOTICE",$user,"SPAM!");
				return true;
			} else if($spamnode->spam_repeated == $maxrepeat + 2) {
				//WARNING!
			}
		} else {
			$spamnode->spam_lastmessage = $crc32;
			$spamnode->spam_repeated = 1;
		}
		return false;
	}
	
	private function floodscan($bot,$user,$channel,$db_channel,$irc_chanuser) {
		//flood check
		$floodtime = $db_channel->getSetting("floodtime");
		$maxflood = $db_channel->getSetting("maxflood");
		$flood = 0;
		for($floodnode = $irc_chanuser->getFromCache(__CLASS__ . "_floodnode"); $floodnode != null; $floodnode = $irc_chanuser->getFromCache(__CLASS__ . "_floodnode",$floodnode)) {
			$floodobject = $floodnode->getObject();
			if($floodobject->time + $floodtime >= time()) $flood++;
		}
		$flood++;
		if($flood > $maxflood) {
			//FLOOD!
			$bot->send("NOTICE",$user,"FLOOD!");
			return true;
			return;
		} else if($flood == $maxflood) {
			//WARNING!
		}
		$floodnode = new NeonSpam_FloodNode();
		$floodnote->time = time();
		$irc_chanuser->saveToCache(__CLASS__ . "_floodnode",$floodnode,$floodtime);
		return false;
	}
	
}

class NeonSpam_SpamNode {
	public $spam_lastmessage,$spam_repeated;
}

class NeonSpam_FloodNode {
	public $time;
}

?>