<?php

class cmd_netinfo extends cmd {
	public static $forcedparams = "%B %U";
	public static $defaultparams = "";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $textbot;
	
	public static function init() {
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_netinfo($bot, $from) {
		if($this->textbot == null) $this->textbot = $bot;
		$stats = array();
		$files = get_included_files();
		$stats['lines'] = 0;
		$stats['size'] = 0;
		foreach($files as $file) {
			$stats['lines'] += count(file($file));
			$stats['size'] += filesize($file);
		}
		$stats['traffic_in'] = 0;
		$stats['traffic_out'] = 0;
		for($cbot = BotHandler::getBot(); $cbot != null; $cbot = BotHandler::getBot($cbot)) {
			if($cbot->getBotClass() != $bot->getBotClass()) continue;
			$traffic = $cbot->getBotTraffic();
			$stats['traffic_in'] += $traffic['in'];
			$stats['traffic_out'] += $traffic['out'];
		}
		$uptime = time()-STARTUP;
		$serverinfo = $bot->getBotServerInfo();
		$cache = Database::getCacheStats();
		$mysql = Database::getTableStats();
		$this->textbot->send("NOTICE",$from,"Network information"); //Don't modify this line!
		$this->textbot->send("NOTICE",$from,"Uptime:        ".Tools::time2str($uptime,2));
		$this->textbot->send("NOTICE",$from,"Server:        ".$serverinfo['HOST']." (".$serverinfo['NETWORK'].")");
		$this->textbot->send("NOTICE",$from,"Traffic:       ".Tools::readableByteUnit($stats['traffic_in'])." (".Tools::readableByteUnit($stats['traffic_in']/$uptime)."/s), traffic out: ".Tools::readableByteUnit($stats['traffic_out'])." (".Tools::readableByteUnit($stats['traffic_out']/$uptime)."/s)");
		$this->textbot->send("NOTICE",$from,"Channels:      ".$mysql['channels']." (".$cache['channels']." cached)");
		$this->textbot->send("NOTICE",$from,"known Users:   ".$mysql['users']." (".$cache['users']." cached)");
		$this->textbot->send("NOTICE",$from,"Access entrys: ".$mysql['chanusers']." (".$cache['chanusers']." cached)");
		$this->textbot->send("NOTICE",$from,"visible Users: ".irc_cache::getUserCount());
		if(HIPHOP_BUILD)
			$this->textbot->send("NOTICE",$from,"BotCode:       running with HipHop-PHP compiler (https://github.com/facebook/hiphop-php)");
		else
			$this->textbot->send("NOTICE",$from,"Bot Code:      ".$stats['lines']." lines PHP code (total size: ".Tools::readableByteUnit($stats['size']).")");
		$this->textbot->send("NOTICE",$from,"Memory usage:  ".Tools::readableByteUnit(memory_get_usage())." (peek: ".Tools::readableByteUnit(memory_get_peak_usage()).")");
		if(USE_POSIX) {
			$uname = posix_uname();
			$this->textbot->send("NOTICE",$from,"Host System:  ".$uname['sysname']." ".$uname['nodename']." ".$uname['release']." (".$uname['machine'].")");
		}
	}
	
}

?>