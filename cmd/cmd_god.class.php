<?php

class cmd_god extends cmd {
	public static $forcedparams = "%B %U";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $lang,$user,$textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDAUTH;
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_god($bot, $from, $state) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		if($this->user == null) return;
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		if($state == "on" || $state == "1") {
			$newstate = true;
		} elseif($state == "off" || $state == "0") {
			$newstate = false;
		} else {
			$newstate = ($this->user ? !$this->user->getGodMode() : false);
		}
		$this->user->setGodMode($newstate);
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,($newstate ? "GOD_ON" : "GOD_OFF")));
	}
	
}

?>