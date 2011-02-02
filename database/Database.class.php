<?php

class Database {
	private static $mysql;
	
	public static function init() {
		if(defined("CONFIG_LOADED")) {
			global $mysql;
			self::$mysql = $mysql;
			self::$mysql['res'] = array();
			$retn = true;
			self::$mysql['conn'] = mysql_connect(self::$mysql['host'],self::$mysql['user'],self::$mysql['pass']) or $retn=false;
			mysql_select_db(self::$mysql['base']) or $retn=false;
			return $retn;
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
			self::$mysql['conn'] = mysql_connect();
			if(!self::$mysql['conn']) return null;
			if(!mysql_select_db(self::$mysql['base'])) return null;
		}
		$result = mysql_query($query) or print(mysql_error());
		if(preg_match("/^SELECT(.*)/i",$query)) {
			self::$mysql['res'][] = $result;
		}
		return $result;
	}
	
	private static function load() {
		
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
		$binds = array();
		$result = self::query("SELECT * FROM `bot_binds` WHERE `botid` = '".$botid."'");
		if(mysql_num_rows($result) == 0) return $binds;
		while($bind = mysql_fetch_array($result)) {
			$binds[] = $bind;
		}
		return $binds;
	}
	
	/* public static void changeAuth(String $oldauth, String $newauth)
	* this function gets called if someone renamed his AuthServ account
	*/
	public static function changeAuth($oldauth,$newauth) {
		
	}
	
	/* public static String getAuthIfExisting(String $auth)
	* this function returns the given Username with correct case if it's known
	*/
	public static function getAuthIfExisting($auth) {
		return null;
	}
	
	/* public static array getBotChannels(Bot $bot)
	* returns an array containing all channels the bot has to join
	*/
	public static function getBotChannels($bot) {
		if(!is_a($bot,"Bot")) return;
		$botid = $bot->getBotID();
		$channels = array();
		$result = self::query("SELECT `channels`.`name` FROM `bot_channels` LEFT JOIN `channels` ON `bot_channels`.`chanid` = `channels`.`id` WHERE `bot_channels`.`botid` = '".$botid."'");
		if(mysql_num_rows($result) == 0) return $binds;
		while($chan = mysql_fetch_row($result)) {
			$channels[] = $chan[0];
		}
		return $channels;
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