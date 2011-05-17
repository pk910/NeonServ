<?php

class CacheMultiplexer {
	private static $myclass;
	
	public function CacheMultiplexer() {
		self::$myclass = $this;
	}
	
	public static function join($user, $chan, $botJoin) {
		if(!IRC_Cache::join($user,$chan) && !$user->isRegistering()) return;
		if($user->isRegistering()) {
			$user->clrRegistering();
		}
		if($botJoin) {
			$channel = IRC_Cache::getChannel($chan);
			
			$anotherBot = false;
			for(list($irc_user,$index) = $channel->getUsers(); $irc_user != null; list($irc_user,$index) = $channel->getUsers($index)) {
				if($irc_user->isBot() && $irc_user != $user) {
					$anotherBot = true;
				}
			}
			if(!$anotherBot) {
				WhoisHandler::recheckAll($channel, self::$myclass, "joinDone", array($user, $chan),true);
				for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
					if($bot->getBotUser() == $user) {
						$bot->send("MODE ".$chan); //request mode list
						$bot->send("MODE ".$chan." +b"); //request ban list
					}
				}
				return;
			}
		}
		WhoisHandler::getAuth($user, self::$myclass, "joinDone", array($user, $chan));
	}
	public function joinDone($user, $chan, $whois) {
		$channel = IRC_Cache::getChannel($chan);
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser() != null && $bot->getBotUser()->isOnChannel($channel) && method_exists($bot,"join")) 
				$bot->join($user, $channel);
		}
	}
	
	public static function part($user, $chan, $reason, $botPart) {
		if(!IRC_Cache::part($user,$chan)) return;
		if($botPart) IRC_Cache::recheckBots();
		$channel = IRC_Cache::getChannel($chan);
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser() != null && $bot->getBotUser()->isOnChannel($channel) && method_exists($bot,"part")) 
				$bot->part($user, $channel, $reason);
		}
	}
	
	public static function kick($user, $chan, $target, $reason, $botPart) {
		$channel = IRC_Cache::getChannel($chan);
		if(!IRC_Cache::part($target,$chan)) return;
		if($botPart) IRC_Cache::recheckBots();
		WhoisHandler::getAuth($user, self::$myclass, "kickDone", array($user, $channel, $target, $reason));
	}
	public function kickDone($user, $channel, $target, $reason, $whois) {
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser() != null && ($bot->getBotUser()->isOnChannel($channel) || $bot->getBotUser() == $target) && method_exists($bot,"kick")) 
				$bot->kick($user, $channel, $target, $reason);
		}
	}
	
	public static function quit($user, $reason, $botPart) {
		if(strtolower($reason) == strtolower("Registered")) {
			$user->setRegistering();
			foreach($user->getChannelsArray() as $chan) {
				self::part($user, $chan, $reason, false); //"part" all channels to join them again later (trigger JOIN event)
			}
			return;
		}
		if(!IRC_Cache::quit($user)) return;
		if($botPart) IRC_Cache::recheckBots();
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser() != null  && method_exists($bot,"quit")) {
				$seeQuit = false;
				foreach($user->getChannelsArray() as $chan) {
					if($bot->getBotUser()->isOnChannel($chan)) {
						$seeQuit = true;
						break;
					}
				}
				if($seeQuit)
					$bot->quit($user, $reason);
			}
		}
	}
	
	public static function nick($user, $newnick) {
		$oldnick = $user->getNick();
		if(!IRC_Cache::nick($user,$newnick)) return;
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser() != null  && method_exists($bot,"nick")) {
				$seeNick = false;
				for(list($chan,$index) = $user->getChannels(null); $chan != null; list($chan,$index) = $user->getChannels($index)) {
					if($bot->getBotUser()->isOnChannel($chan)) {
						$seeNick = true;
						break;
					}
				}
				if($seeNick)
					$bot->nick($user, $oldnick);
			}
		}
	}
	
	public static function mode($user, $chan, $modes) {
		if(!IRC_Cache::mode($user,$chan,$modes)) return;
		WhoisHandler::getAuth($user, self::$myclass, "modeDone", array($user, $chan, $modes));
	}
	public function modeDone($user, $chan, $modes, $whois) {
		$channel = IRC_Cache::getChannel($chan);
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser() != null && $bot->getBotUser()->isOnChannel($channel) && method_exists($bot,"mode")) 
				$bot->mode($user, $channel, $modes);
		}
	}
	
	public static function topic($user, $chan, $newtopic) {
		$channel = IRC_Cache::getChannel($chan);
		$oldtopic = $channel->getTopic();
		if($oldtopic == $newtopic) return;
		$channel->setTopic($newtopic);
		WhoisHandler::getAuth($user, self::$myclass, "topicDone", array($user, $chan, $oldtopic, $newtopic));
	}
	public function topicDone($user, $chan, $oldtopic, $newtopic) {
		$channel = IRC_Cache::getChannel($chan);
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser() != null && $bot->getBotUser()->isOnChannel($channel) && method_exists($bot,"topic")) 
				$bot->topic($user, $channel, $oldtopic, $newtopic);
		}
	}
	
}

?>
