<?php
class xChronoSx {
	public static $forcedparams = "%B %U";
	public static $defaultparams = "";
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
	
	public function run_xChronoSx($bot, $from) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$user = Database::getUser($from);
		if($user == null) return;
		$this->textbot->send("NOTICE","Hallo Welt");
	}
}

?>