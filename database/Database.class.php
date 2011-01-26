<?php

class Database {
	
	/* public static array getBots()
	* returns an array containing a settings (sub)array for each Bot.
	*/
	public static function getBots() {
		$bots=array();
		$settings = array();
		$settings['id'] = 1; //used for later identification (e.g. in getChannelTrigger)
		$settings['server'] = "94.23.28.59";
		$settings['port'] = 6667;
		$settings['ssl'] = false;
		$settings['bind'] = false;
		$settings['nick'] = "TestServ";
		$settings['ident'] = "test";
		$settings['realname'] = "TestServ Name";
		$settings['whoisHost'] = true;
		$settings['botclass'] = "TestServ";
		$bots[] = $settings;
		return $bots;
	}
	
	/* public static array getBotChannels(Bot $bot)
	* returns an array containing all channels the bot has to join
	*/
	public static function getBotChannels($bot) {
		if(!is_a($bot,"Bot")) return;
		//bot id ($settings['id']) can be requested with $bot->getBotID();
		return array("#pktest");
	}
	
	/* public String getChannelTrigger(Bot $bot, IRC_Channel $channel)
	* returns the trigger the bot has on the channel (or the default trigger)
	*/
	public static function getChannelTrigger($bot,$channel) {
		if(!is_a($bot,"Bot") || !is_a($channel,"IRC_Channel")) return;
		//bot id ($settings['id']) can be requested with $bot->getBotID();
		return "+";
	}

}

?>