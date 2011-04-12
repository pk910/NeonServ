<?php
class cmd_xChronoSx extends cmd {
	public static $forcedparams = "%B %U %C";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $lang,$bot,$textbot;
	
	public static function init() {
		self::$forcedflags = 0;
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_xChronoSx($bot, $from, $chan, $target) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$user = irc_cache::getUserByNick($target);
		if($chan->userOnChan($user)) {
			$this->textbot->send("NOTICE",$from,$target." ist da");
		} else {
			$this->textbot->send("NOTICE",$from,$target." ist nicht da");
		}
	}
}

?>