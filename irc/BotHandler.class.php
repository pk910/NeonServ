<?php
require_once("Bot.class.php");

class BotHandler {
	private static $firstbot;
	
	public static function loadBots() {
		$bots = Database::getBots(0);
		foreach($bots as $settings) {
			self::addBot($settings);
		}
	}
	
	public static function shutdown() {
		if(self::$firstbot == null) return;
		self::$firstbot->shutdown();
		self::$firstbot = null;
	}
	
	public static function loop() {
		if(self::$firstbot == null) return true;
		return !self::$firstbot->loop();
	}
	
	public static function addBot($settings,$useclass = false) {
		$newbot = new Bot();
		if(self::$firstbot == null) {
			self::$firstbot = $newbot;
		} else {
			for($bot = self::$firstbot; $bot != null; $bot = $bot->nextbot) {
				if($bot->nextbot == null) {
					$bot->nextbot = $newbot;
					break;
				}
			}
		}
		$newbot->init($settings,$useclass);
	}
	
	public static function delBot($delbot) {
		$prevbot = null;
		for($bot = self::$firstbot; $bot != null; $bot = $bot->nextbot) {
			if($bot == $delbot) {
				$bot->close();
				modcmd::unbindBot($bot);
				if($prevbot == null)
					self::$firstbot = $bot->nextbot;
				else
					$prevbot->nextbot = $bot->nextbot;
			} else {
				$prevbot = $bot;
			}
		}
	}
	
	public static function getBot($lastBot = null) {
		if($lastBot == null) return self::$firstbot;
		return $lastBot->nextbot;
	}
	
}

?>