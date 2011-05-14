<?php
require_once("WhoisEntry.class.php");

class WhoisHandler {
	private static $firstentry;
	const TYPE_GETAUTH = 1;
	const TYPE_RECHECKALL = 2;
	const TYPE_CHECKUSER = 3;
	const TYPE_GETAUTHS = 4;
	private static $lastID = 0;
	
	//WhoisHandler::getAuth($user, self::$myclass, "joinDone", array($user, $chan));
	public static function getAuth($user, $targetclass, $targetmethod, $params) {
		if(is_string($user)) {
			$user = irc_cache::getUserByNick($user);
		}
		$newentry = new WhoisEntry();
		$params[] = $newentry;
		$newentry->type = self::TYPE_GETAUTH;
		$newentry->getAuthUser = $user;
		$newentry->targetclass = $targetclass;
		$newentry->targetmethod = $targetmethod;
		$newentry->params = $params;
		if($user->getAuth() != null) {
			$newentry->found = true;
			self::callFunction($newentry);
		} else {
			$id = self::addEntry($newentry);
			$whoisBot = null;
			for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
				$botSettings = $bot->getBotSettings();
				if($botSettings['whoisbot']) {
					$whoisBot = $bot;
					break;
				}
			}
			if($whoisBot == null) $whoisBot = BotHandler::getBot();
			if($whoisBot == null) return;
			$whoisBot->send("WHO ".$user->getNick().",".$id." %tuhna,".$id);
		}
	}
	
	//WhoisHandler::getAuth(array($user1,$user2), self::$myclass, "joinDone", array($user, $chan));
	public static function getAuths($users, $targetclass, $targetmethod, $params) {
		if(!is_array($users)) return;
		$whois = false;
		$whoisstr = "";
		foreach($users as $i => $user) {
			if(is_string($user)) {
				$users[$i] = irc_cache::getUserByNick($user);
			}
			if($user->getAuth() == null) $whois = true;
			if($whoisstr != "") $whoisstr .= ",";
			$whoisstr .= $user->getNick();
		}
		$newentry = new WhoisEntry();
		$params[] = $newentry;
		$newentry->type = self::TYPE_GETAUTHS;
		$newentry->getAuthUser = $users;
		$newentry->targetclass = $targetclass;
		$newentry->targetmethod = $targetmethod;
		$newentry->params = $params;
		if(!$whois) {
			$newentry->found = true;
			self::callFunction($newentry);
		} else {
			$id = self::addEntry($newentry);
			$whoisBot = null;
			for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
				$botSettings = $bot->getBotSettings();
				if($botSettings['whoisbot']) {
					$whoisBot = $bot;
					break;
				}
			}
			if($whoisBot == null) $whoisBot = BotHandler::getBot();
			if($whoisBot == null) return;
			
			$whoisBot->send("WHO ".$whoisstr.",".$id." %tuhna,".$id);
		}
	}
	
	public static function recheckAll($channel, $targetclass, $targetmethod, $params, $force = false) {
		$newentry = new WhoisEntry();
		$params[] = $newentry;
		$newentry->type = self::TYPE_RECHECKALL;
		$newentry->channel = $channel;
		$newentry->targetclass = $targetclass;
		$newentry->targetmethod = $targetmethod;
		$newentry->params = $params;
		$dowho = false;
		for(list($user,$index) = $channel->getUsers(); $user != null; list($user,$index) = $channel->getUsers($index)) {
			if($user->getAuth() == null) $dowho = true;
		}
		if(!$dowho && !$force) {
			self::callFunction($newentry);
		} else {
			$id = self::addEntry($newentry);
			$whoisBot = null;
			for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
				$botSettings = $bot->getBotSettings();
				if($botSettings['whoisbot'] && $channel->userOnChan($bot->getBotUser())) {
					$whoisBot = $bot;
					break;
				}
			}
			if($whoisBot == null) {
				for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
					if($channel->userOnChan($bot->getBotUser())) {
						$whoisBot = $bot;
						break;
					}
				}
			}
			if($whoisBot == null) return;
			$whoisBot->send("WHO ".$channel->getName().",".$id." d%tuhnaf,".$id);
		}
	}
	
	public static function checkUser($user, $targetclass, $targetmethod, $params) {
		$newentry = new WhoisEntry();
		$params[] = $newentry;
		$newentry->type = self::TYPE_CHECKUSER;
		$newentry->targetclass = $targetclass;
		$newentry->targetmethod = $targetmethod;
		$newentry->params = $params;
		if(($irc_user = IRC_Cache::getUserByAuth($user)) != null) {
			$newentry->found = true;
			$newentry->auth = $irc_user->getAuth();
			self::callFunction($newentry);
		} else if(($auth = Database::getAuthIfExisting($user)) != null) {
			$newentry->found = true;
			$newentry->auth = $auth;
			self::callFunction($newentry);
		} else {
			$newentry->auth = $user;
			$id = self::addEntry($newentry);
			$whoisBot = null;
			for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
				$botSettings = $bot->getBotSettings();
				if($botSettings['whoisbot']) {
					$whoisBot = $bot;
					break;
				}
			}
			if($whoisBot == null) $whoisBot = BotHandler::getBot();
			if($whoisBot == null) return;
			$whoisBot->send("PRIVMSG AuthServ :whois *".$user);
		}
	}
	
	public static function recv354($tokens) {
		$id = $tokens[3];
		$whois = null;
		for($entry = self::$firstentry; $entry != null; $entry = $entry->nextentry) {
			if($entry->id == $id) {
				$whois = $entry;
				break;
			}
		}
		if($whois == null) return;
		switch ($whois->type) {
		case self::TYPE_GETAUTH:
            if(count($tokens) < 8) return;
			//:OGN2.OnlineGamesNet.net 354 Skynet 1 pk910 2001:41d0:2:1d3b::babe Skynet pk910
			//                                         {ident} {host}               {nick} {auth}
			//:OGN2.OnlineGamesNet.net 315 Skynet Skynet,1 :End of /WHO list.
			$whois->getAuthUser->setAuth($tokens[7]);
			$whois->getAuthUser->setIdent($tokens[4]);
			$whois->getAuthUser->setHost($tokens[5]);
			$whois->found = true;
			break;
		case self::TYPE_GETAUTHS:
            if(count($tokens) < 8) return;
			//:OGN2.OnlineGamesNet.net 354 Skynet 1 pk910 2001:41d0:2:1d3b::babe Skynet pk910
			//                                         {ident} {host}               {nick} {auth}
			//:OGN2.OnlineGamesNet.net 315 Skynet Skynet,1 :End of /WHO list.
			$authuser = null;
			foreach($whois->getAuthUser as $user) {
				if(strtolower($user->getNick()) == strtolower($tokens[6])) {
					$authuser = $user;
					break;
				}
			}
			if($authuser == null) return;
			$authuser->setAuth($tokens[7]);
			$authuser->setIdent($tokens[4]);
			$authuser->setHost($tokens[5]);
			$whois->found = true;
			break;
		case self::TYPE_RECHECKALL:
            if(count($tokens) < 9) return;
			//:OGN2.OnlineGamesNet.net 354 skynet 1 pk910 2001:41d0:2:1d3b::babe skynet H@ pk910
			//:OGN2.OnlineGamesNet.net 315 skynet #pk910,1 :End of /WHO list.
			$user = IRC_Cache::getUserByNick($tokens[6]);
			$user->setHost($tokens[5]);
			$user->setIdent($tokens[4]);
			$user->setAuth($tokens[8]);
			IRC_Cache::join($user,$whois->channel);
			$whois->channel->addUserFlags($user,$tokens[7]);
			break;
		}
	}
	
	public static function recv315($tokens) {
		$idsplit = explode(",",$tokens[3]);
		$id = $idsplit[count($idsplit)-1];
		$whois = null;
		for($entry = self::$firstentry; $entry != null; $entry = $entry->nextentry) {
			if($entry->id == $id) {
				$whois = $entry;
				break;
			}
		}
		if($whois == null) return;
		switch ($whois->type) {
		case self::TYPE_GETAUTH:
		case self::TYPE_GETAUTHS:
		case self::TYPE_RECHECKALL:
			self::callFunction($whois);
			break;
		}
		self::delEntry($whois);
	}
	
	public static function recvAuthServNotice($text) {
		if(preg_match("/Account information for (.*):/",$text)) {
			$whois = null;
			for($entry = self::$firstentry; $entry != null; $entry = $entry->nextentry) {
				if($entry->type == self::TYPE_CHECKUSER) {
					$whois = $entry;
					break;
				}
			}
			if($whois == null) return;
			$whois->auth = substr($text,25,-2);
			$whois->found = true;
			self::callFunction($whois);
			self::delEntry($whois);
		} elseif(preg_match("/Account (.*) has not been registered./",$text)) {
			$whois = null;
			for($entry = self::$firstentry; $entry != null; $entry = $entry->nextentry) {
				if($entry->type == self::TYPE_CHECKUSER) {
					$whois = $entry;
					break;
				}
			}
			if($whois == null) return;
			$whois->found = false;
			self::callFunction($whois);
			self::delEntry($whois);
		}
	}
	
	public static function recv401() {
		$preventry = null;
		for($entry = self::$firstentry; $entry != null; $entry = $entry->nextentry) {
			if($entry->type == self::TYPE_CHECKUSER) {
				if($preventry == null) {
					self::$firstentry = $entry->nextentry;
				} else {
					$preventry->nextentry = $entry->nextentry;
				}
			} else {
				$preventry = $entry;
			}
		}
	}
	
	private static function addEntry($newentry) {
		if(self::$firstentry == null) {
			self::$firstentry = $newentry;
			$newentry->id = 1;
		} else {
			$id = 0;
			$count = 0;
			while($id == 0 && $count < 998) {
				if(self::$lastID >= 999) {
					self::$lastID = 0;
				}
				$id = self::$lastID + 1;
				$count++;
				for($entry = self::$firstentry; $entry != null; $entry = $entry->nextentry) {
					if($entry->id == $id) {
						$id = 0;
						self::$lastID++;
					}
				}
			}
			if($id == 0) return 0;	//WHO queue full!!!
			//TODO: maybe we should add a local WHO queue for querys that haven't been sent right now
			//also add a timeout for queue entrys
			$newentry->id = $id;
			for($entry = self::$firstentry; $entry != null; $entry = $entry->nextentry) {
				if($entry->nextentry == null) {
					$entry->nextentry = $newentry;
					break;
				}
			}
		}
		self::$lastID = $newentry->id;
		return $newentry->id;
	}
	
	private static function delEntry($rementry) {
		$preventry = null;
		for($entry = self::$firstentry; $entry != null; $entry = $entry->nextentry) {
			if($entry == $rementry) {
				if($preventry == null) {
					self::$firstentry = $entry->nextentry;
				} else {
					$preventry->nextentry = $entry->nextentry;
				}
				break;
			} else 
				$preventry = $entry;
		}
	}
	
	private static function callFunction($whois) {
		if($whois->targetclass == null) 
			$function=$whois->targetmethod;
		else
			$function=array(&$whois->targetclass,$whois->targetmethod);
		call_user_func_array($function,$whois->params);
	}
	
	public static function channelInUse($channel) {
		for($entry = self::$firstentry; $entry != null; $entry = $entry->nextentry) {
			if($entry->channel == $channel) {
				return true;
			}
		}
		return false;
	}
}

?>