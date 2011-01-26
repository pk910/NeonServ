<?php
require_once("Bot.class.php");

class BotHandler {
	private static $firstbot;
	
	public static function loadBots() {
		$bots = Database::getBots();
		foreach($bots as $settings) {
			$this->addBot($settings);
		}
	}
	
	public static function loop() {
		if(self::$firstbot == null) return true;
		return !self::$firstbot->loop();
	}
	
	public static function addBot($settings) {
		if(self::$firstbot == null) {
			self::$firstbot = new Bot($settings);
		} else {
			for($bot = self::$firstbot; $bot != null; $bot = $bot->nextbot) {
				if($bot->nextbot == null) {
					$bot->nextbot = new Bot($settings);
					break;
				}
			}
		}
	}
	
	public static function getBot($lastBot = null) {
		if($lastBot == null) return self::$firstbot;
		return $lastBot->nextbot;
	}
	
}

?>