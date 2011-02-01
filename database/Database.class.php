<?php

class Database {
	private static $mysql;
	
	public static function init() {
		if(defined("CONFIG_LOADED")) {
			global $mysql;
			self::$mysql = $mysql;
			self::$mysql['res'] = array();
			self::$mysql['conn'] = mysql_connect(self::$mysql['host'],self::$mysql['user'],self::$mysql['pass']) or return false;
			mysql_select_db(self::$mysql['base']) or return false;
		} else return false;
	}
	
	public static function cleanup() {
		foreach(self::$mysql['res'] as $id => $result) {
			mysql_free_result($result);
			unset(self::$mysql['res'][$id]);
		}
	}
	
	private static function query($query) {
		if(!mysql_ping()) {
			self::$mysql['conn'] = mysql_connect() or return false;
			mysql_select_db(self::$mysql['base']) or return false;
		}
		$result = mysql_query($query) or print(mysql_error());
		if(preg_match("/^SELECT(.*)/i",$query)) {
			self::$mysql['res'][] = $result;
		}
		return $result;
	}
	
	/* public static array getBots()
	* returns an array containing a settings (sub)array for each Bot.
	*/
	public static function getBots() {
		$bots=array();
		$result = self::query("SELECT * FROM `bots` WHERE `active` = '1'");
		while($settings = mysql_fetch_array($result)) {
			$settings['ssl'] = ($settings['ssl'] == "1");
			$settings['whoisbot'] = ($settings['whoisbot'] == "1");
			$bots[] = $settings;
		}
		return $bots;
	}
	
	/* public static void getBotBinds(Bot $bot)
	*/
	public static function loadBotBinds($bot) {
		if(!is_a($bot,"Bot")) return;
		$botid = $bot->getBotID();
		
	}
	
	/* public static void changeAuth(String $oldauth, String $newauth)
	* this function gets called if someone renamed his AuthServ account
	*/
	public static function changeAuth($oldauth,$newauth) {
		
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