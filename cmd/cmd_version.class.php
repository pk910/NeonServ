<?php

class cmd_version extends cmd {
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
	
	public function run_version($bot, $from) {
		if($this->textbot == null) $this->textbot = $bot;
		$stats = array();
		if(!HIPHOP_BUILD) {
			$files = get_included_files();
			$stats['lines'] = 0;
			$stats['size'] = 0;
			foreach($files as $file) {
				$stats['lines'] += count(file($file));
				$stats['size'] += filesize($file);
			}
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
		$this->textbot->send("NOTICE",$from,"NeonServ v".VERSION."  written by pk910"); //Don't modify this line!
		$this->textbot->send("NOTICE",$from," start: ".date("r",STARTUP)." (".Tools::time2str($uptime,2).")");
		$this->textbot->send("NOTICE",$from," traffic in: ".Tools::readableByteUnit($stats['traffic_in'])." (".Tools::readableByteUnit($stats['traffic_in']/$uptime)."/s), traffic out: ".Tools::readableByteUnit($stats['traffic_out'])." (".Tools::readableByteUnit($stats['traffic_out']/$uptime)."/s)");
		if(HIPHOP_BUILD)
			$this->textbot->send("NOTICE",$from," running with HipHop-PHP compiler (https://github.com/facebook/hiphop-php)");
		else
			$this->textbot->send("NOTICE",$from," running with ".$stats['lines']." lines PHP code (total size: ".Tools::readableByteUnit($stats['size']).")");
		$this->textbot->send("NOTICE",$from," memory usage: ".Tools::readableByteUnit(memory_get_usage())." (peek: ".Tools::readableByteUnit(memory_get_peak_usage()).")");
		if(USE_POSIX) {
			$uname = posix_uname();
			$this->textbot->send("NOTICE",$from," running on `".$uname['sysname']." ".$uname['nodename']." ".$uname['release']." (".$uname['machine'].")`");
		}
		$this->textbot->send("NOTICE",$from,"special thanks to:");
		$this->textbot->send("NOTICE",$from," Patschi95, DerGrinch, Darkfly (testing and ideas neonserv v3)");
		$this->textbot->send("NOTICE",$from," Zer0n, Buschman (testing and ideas neonserv v4)");
		$this->textbot->send("NOTICE",$from," Buschman, Georg, richard (translating)");
		$this->textbot->send("NOTICE",$from," all the users who help me to find (and remove) the bugs ;)");
		$this->textbot->send("NOTICE",$from,"\002If you found a bug or if you have a good idea report it on http://krypton-bouncer.de/mantis\002");
		/*
		$this->textbot->send("NOTICE",$from,"");
		$this->textbot->send("NOTICE",$from,"");
		$this->textbot->send("NOTICE",$from,"");
		*/
	}
	
}

?>