<?php

class cmd_iplocate extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = 0;
	private $textbot,$header;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN;
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_iplocate($bot, $from, $channel, $ip) {
		if($this->textbot == null) $this->textbot = $bot;
		$pattern = array();
		$pattern['ipv6'] = '/^((([0-9A-Fa-f]{1,4}:){7}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){6}:[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){5}:([0-9A-Fa-f]{1,4}:)?[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){4}:([0-9A-Fa-f]{1,4}:){0,2}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){3}:([0-9A-Fa-f]{1,4}:){0,3}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){2}:([0-9A-Fa-f]{1,4}:){0,4}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){6}((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|(([0-9A-Fa-f]{1,4}:){0,5}:((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|(::([0-9A-Fa-f]{1,4}:){0,5}((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|([0-9A-Fa-f]{1,4}::([0-9A-Fa-f]{1,4}:){0,5}[0-9A-Fa-f]{1,4})|(::([0-9A-Fa-f]{1,4}:){0,6}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){1,7}:))(|\/[0-9]{1,3})$/';
		$pattern['ipv4'] = '/^[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}(|\/[0-9]{1,2})$/';
		if($channel->getSetting("toys") == 0) return;
		$this->header = ($channel->getSetting("toys") == 2 ? "PRIVMSG ".$channel->getName()." :" : "NOTICE ".$from->getNick()." :");
		if(preg_match($pattern['ipv6'],$ip)) {
			if(IPV6LOCATOR == false) {
				$this->textbot->send("NOTICE",$from,"i can't locate ipv6 addresses, yet.");
				return;
			}
			$ipv6=true;
		} elseif(preg_match($pattern['ipv4'],$ip)) {
			if(IPV4LOCATOR == false) {
				$this->textbot->send("NOTICE",$from,"i can't locate ipv4 addresses, yet.");
				return;
			}
			$ipv6 = false;
		} else {
			$this->textbot->send("NOTICE",$from,"invalid ip format.");
			return;
		}
		$php=str_replace("%ip",$ip,($ipv6 ? IPV6LOCATOR : IPV4LOCATOR)); //none free php locating script!  if you want to have a iplocating script, too you have to define it in config.inc.php
		$sandbox = new SandBox();
		$sandbox->setcallback(array($this,"iplocate"));
		$sandbox->run($php);
	}
	
	public function iplocate($result) {
		if($result == null) {
			$result = "error while locating IP adress. please try again later";
		}
		$this->textbot->send($this->header."i can't locate ipv4 addresses, yet.");
	}
	
}

?>