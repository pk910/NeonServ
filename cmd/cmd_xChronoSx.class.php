<?php
class xChronoSx {
	public static $forcedparams = "%B %U";
	public static $defaultparams = "$1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "0";
	private $lang,$bot,$textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN | CMDFLAG_VALIDAUTH;
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_xChronoSx($bot, $from, $target) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		if($user == null) return;
		if($bot->userOnChan($target)) {
		$this->textbot->send("NOTICE",$from,$target." ist nicht da");
		}
	}
}

?>