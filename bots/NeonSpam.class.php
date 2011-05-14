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
		$chanuser = ($chan == null ? array(null) : $chan->getUsers());
		if(($flags & CMDFLAG_VALIDCHAN) > 0 && $chanuser[0] == null) {
			$textbot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
			return;
		}
		$db_chan = null;
		if(($flags & CMDFLAG_DATABASECHAN) > 0) {
			if($chan == null || ($db_chan = Database::getChannel($chan)) == null || (($flags & CMDFLAG_DATABASECHAN_DISABLED) == 0 && !Database::isBotOnChannel($bot,$db_chan,true))) {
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
		if($user->isBot()) return;
		$db_channel = Database::getChannel($channel);
		$irc_chanuser = $channel->getChanUser($user);
		if($db_channel == null) return;
		if(!$irc_chanuser) return;
		$db_user = Database::getUser($user);
		$textbot = ($this->textbot ? $this->textbot : $bot);
		$scanstate = $db_channel->getSetting("scanstate");
		$access =($db_user == null ? 0 : $db_user->getChannelAccess($db_channel,false));
		if(($scanstate & SPAMSERV_SCAN_CHANOPS) == 0 && ($access >= $db_channel->getSetting("getop"))) return;
		if(($scanstate & SPAMSERV_SCAN_VOICED) == 0 && ($access >= $db_channel->getSetting("getvoice"))) return;
		if($access >= $db_channel->getSetting("scanexcept")) return;
		if(($scanstate & SPAMSERV_SCAN_JOIN) > 0) {
			$alert = $this->joinscan($bot,$user,$channel,$db_channel,$irc_chanuser);
			if($alert) return;
		}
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
		if(($scanstate & SPAMSERV_SCAN_VOICED) == 0 && ($userstate & irc_chanuser::MODE_VOICED) > 0) return;
		$db_user = Database::getUser($user);
		$access =($db_user == null ? 0 : $db_user->getChannelAccess($db_channel,false));
		if($access >= $db_channel->getSetting("scanexcept")) return;
		if(($scanstate & SPAMSERV_SCAN_BOTNET) > 0) {
			$alert = $this->botnetscan($bot,$user,$channel,$db_channel,$irc_chanuser,$text);
			if($alert) return;
		}
		if(($scanstate & SPAMSERV_SCAN_SPAM) > 0) {
			$alert = $this->spamscan($bot,$user,$channel,$db_channel,$irc_chanuser,$text);
			if($alert) return;
		}
		if(($scanstate & SPAMSERV_SCAN_FLOOD) > 0) {
			$alert = $this->floodscan($bot,$user,$channel,$db_channel,$irc_chanuser);
			if($alert) return;
		}
	}
	
	private function spamscan($bot,$user,$channel,$db_channel,$irc_chanuser,$text) {
		//spam check
		$spamobject = $irc_chanuser->getFromCache(__CLASS__ . "_spamnode");
		if($spamobject == null) {
			$spamnode = new NeonSpam_SpamNode();
			$irc_chanuser->saveToCache(__CLASS__ . "_spamnode",$spamnode,3600);
		} else {
			$irc_chanuser->updateCacheExpire(__CLASS__ . "_spamnode",3600);
			$spamnode = $spamobject->getObject();
		}
		$crc32 = crc32($text);
		if($spamnode->spam_lastmessage == $crc32) {
			$spamnode->spam_repeated++;
			$maxrepeat = $db_channel->getSetting("maxrepeat");
			$message = "Spamming is against the network rules. Read the network rules at ".SPAMSERV_NETWORKRULES;
			if($spamnode->spam_repeated > $maxrepeat + 2) {
				//SPAM!
				$this->react($bot,$user,$db_channel,$db_channel->getSetting("repeatreaction"),$message);
				return true;
			} else if($spamnode->spam_repeated == $maxrepeat + 2) {
				//WARNING!
				$bot->send("NOTICE",$user,$message);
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
			if(time() - $floodobject->time < $floodtime) $flood++;
		}
		$flood++;
		$message = "Flooding the channel is against the network rules. Read the network rules at ".SPAMSERV_NETWORKRULES;
		if($flood > $maxflood) {
			//FLOOD!
			$this->react($bot,$user,$db_channel,$db_channel->getSetting("floodreaction"),$message);
			return true;
		} else if($flood == $maxflood) {
			//WARNING!
			$bot->send("NOTICE",$user,$message);
		}
		$floodnode = new NeonSpam_FloodNode();
		$floodnode->time = time();
		$irc_chanuser->saveToCache(__CLASS__ . "_floodnode",$floodnode,$floodtime);
		return false;
	}
	
	private function joinscan($bot,$user,$channel,$db_channel,$irc_chanuser) {
		//joinflood check
		$floodtime = $db_channel->getSetting("jointime");
		$maxflood = $db_channel->getSetting("maxjoin");
		$flood = 0;
		for($joinnode = $channel->getFromCache(__CLASS__ . "_joinnode"); $joinnode != null; $joinnode = $channel->getFromCache(__CLASS__ . "_joinnode",$joinnode)) {
			$joinobject = $joinnode->getObject();
			if(strtolower($joinobject->hostmask) != strtolower($user->getHostmask(false))) continue;
			if(time() - $joinobject->time < $floodtime) $flood++;
		}
		$flood++;
		$message = "Join flooding the channel is against the network rules. Read the network rules at ".SPAMSERV_NETWORKRULES;
		if($flood > $maxflood) {
			//FLOOD!
			$this->react($bot,$user,$db_channel,$db_channel->getSetting("joinreaction"),$message);
			return true;
		} else if($flood == $maxflood) {
			//WARNING!
			$bot->send("NOTICE",$user,$message);
		}
		$joinnode = new NeonSpam_JoinNode();
		$joinnode->time = time();
		$joinnode->hostmask = $user->getHostmask(false);
		$channel->saveToCache(__CLASS__ . "_joinnode",$joinnode,$floodtime);
		return false;
	}
	
	private function botnetscan($bot,$user,$channel,$db_channel,$irc_chanuser,$text) {
		$botnetnode = $channel->getFromCache(__CLASS__ . "_botnetnode");
		$crc32 = crc32($text);
		if($botnetnode != null) {
			$botnetobject = $botnetnode->getObject();
			if($crc32 == $botnetobject->message && (time() - $botnetobject->time <= 2 || ($botnetobject->activated && time() - $botnetobject->time <= 10))) {
				$found = false;
				foreach($botnetobject->users as $cuser) {
					if($cuser == $user) $found = true;
				}
				if(!$found) $botnetobject->users[] = $user;
				$botnetobject->message_count++;
				if($botnetobject->message_count > 5 && count($botnetobject->users) > 2) {
					if(!$botnetobject->activated) {
						foreach($botnetobject->users as $cuser) {
							//kickban old users
							$mask = Tools::generateUserBanmask($cuser);
							$bot->send("MODE ".$channel->getName()." +b ".$mask);
							$bot->send("KICK ".$channel->getName()." ".$user->getNick()." :Botnet detected.");
						}
						$botnetobject->activated = true;
					} else {
						//just kickban the new user
						$mask = Tools::generateUserBanmask($cuser);
						$bot->send("MODE ".$channel->getName()." +b ".$mask);
						$bot->send("KICK ".$channel->getName()." ".$user->getNick()." :Botnet detected.");
					}
					// update time
					$botnetobject->time = time();
					$channel->updateCacheExpire(__CLASS__ . "_botnetnode",60); //60 seconds to prevent massive add/deletes
					return true;
				}
			} else {
				$botnetobject->message = $crc32;
				$botnetobject->message_count = 1;
				$botnetobject->time = time();
				$botnetobject->users = array($user);
				$botnetobject->activated = false;
				$channel->updateCacheExpire(__CLASS__ . "_botnetnode",60); //60 seconds to prevent massive add/deletes
			}
		} else {
			$botnetnode = new NeonSpam_BotnetNode();
			$botnetnode->time = time();
			$botnetnode->message = $crc32;
			$botnetnode->message_count = 1;
			$botnetnode->users = array($user);
			$channel->saveToCache(__CLASS__ . "_botnetnode",$botnetnode,60); //60 seconds to prevent massive add/deletes
		}
		return false;
	}
	
	private function react($bot,$user,$channel,$reaction,$message) {
		if($reaction > 0) {
			$mask = Tools::generateUserBanmask($user);
			$ban = new DB_Ban($channel,$mask);
			$ban->setReason($message);
			$ban->setOwner($bot->getBotUser()->getNick());
		}
		switch ($reaction) {
			case "0":
				break;
			case "1":
				$ban->setTimeout(60*2);
				break;
			case "2":
				$ban->setTimeout(60*15);
				break;
			case "3":
				$ban->setTimeout(60*60*2);
				break;
			case "4":
				break;
		}
		if($reaction > 0) {
			$channel->addBan($ban);
			$bot->send("MODE ".$channel->getName()." +b ".$mask);
		}
		$bot->send("KICK ".$channel->getName()." ".$user->getNick()." :".$message);
	}
	
}

class NeonSpam_SpamNode {
	public $spam_lastmessage,$spam_repeated;
}

class NeonSpam_FloodNode {
	public $time;
}

class NeonSpam_JoinNode {
	public $hostmask;
	public $time;
}

class NeonSpam_BotnetNode {
	public $message, $message_count, $users = array();
	public $activated = false;
	public $time;
}

?>