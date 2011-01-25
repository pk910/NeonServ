<?php
require_once("Bot.class.php");

class BotHandler {
	private static $firstbot;
	
	public static function loop() {
		if(self::$firstbot == null) return true;
		return !self::$firstbot->loop();
	}
	
	public static function addBot($settings) {
		if(self::$firstbot == null) {
			self::$firstbot = new Bot(settings);
		} else {
			for($bot = self::$firstbot; $bot != null; $bot = $bot->nextbot) {
				if($bot->nextbot == null) {
					$bot->nextbot = new Bot($settings);
					break;
				}
			}
		}
	}
	
	public static function getBot() {
		return self::$firstbot;
	}
	
	public static function getBot($lastBot) {
		return $lastBot->nextbot;
	}
	
}

?>