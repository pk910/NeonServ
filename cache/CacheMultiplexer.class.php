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
			for($irc_user = $channel->getUsers(); $irc_user != null; $irc_user = $channel->getUsers($irc_user)) {
				if($irc_user->isBot() && $irc_user != $user) {
					$anotherBot = true;
				}
			}
			if(!$anotherBot) {
				WhoisHandler::recheckAll($channel, self::$myclass, "joinDone", array($user, $chan),true);
				return;
			}
		}
		WhoisHandler::getAuth($user, self::$myclass, "joinDone", array($user, $chan));
	}
	public function joinDone($user, $chan, $whois) {
		$channel = IRC_Cache::getChannel($chan);
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser()->isOnChannel($channel)) 
				$bot->join($user, $channel);
		}
	}
	
	public static function part($user, $chan, $reason, $botPart) {
		if(!IRC_Cache::part($user,$chan)) return;
		if($botPart) IRC_Cache::recheckBots();
		$channel = IRC_Cache::getChannel($chan);
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser() != null && $bot->getBotUser()->isOnChannel($channel)) 
				$bot->part($user, $channel, $reason);
		}
	}
	
	public static function kick($user, $chan, $target, $reason, $botPart) {
		if(!IRC_Cache::part($target,$chan)) return;
		if($botPart) IRC_Cache::recheckBots();
		WhoisHandler::getAuth($user, self::$myclass, "kickDone", array($user, $chan, $target, $reason));
	}
	public function kickDone($user, $chan, $target, $reason, $whois) {
		$channel = IRC_Cache::getChannel($chan);
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser() != null && $bot->getBotUser()->isOnChannel($channel)) 
				$bot->kick($user, $channel, $target, $reason);
		}
	}
	
	public static function quit($user, $reason, $botPart) {
		if(strtolower($reason) == strtolower("Registered")) {
			$user->setRegistering();
			return;
		}
		if(!IRC_Cache::quit($user)) return;
		if($botPart) IRC_Cache::recheckBots();
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotUser() != null) {
				$seeQuit = false;
				for($chan = $user->getChannels(); $chan != null; $chan = $user->getChannels($chan)) {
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
	
}

?>