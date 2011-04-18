<?php

class cmd_events extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1 %2-";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN;
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_events($bot, $from, $channel, $period, $match) {
		if($this->textbot == null) $this->textbot = $bot;
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		if($match == null) $match = "*";
		if($period == null) $period = "20m";
		$duration = Tools::str2time($period,$from);
		if($duration === null) {
			$this->textbot->send("NOTICE",$from,lang::output($lang,"TIMEBAN_DURATION",$period));
            return;
		}
		$events = Database::getEvents($channel,$duration,$match);
		$this->textbot->send("NOTICE",$from,lang::output($lang,"EVENTS_TOP",Tools::time2str($duration,2,$lang)));
		$count = 0;
		foreach($events as $event) {
			if($count++ > 100) {
				$this->textbot->send("NOTICE",$from,lang::output($lang,"EVENTS_LIMIT",$count-1));
				break;
			}
			$this->textbot->send("NOTICE",$from,"(".date("H:i:s m.d.Y",$event['time']).") [".$event['nick'].":".$event['auth']."] ".$event['command']);
		}
		$this->textbot->send("NOTICE",$from,lang::output($lang,"EVENTS_END",$count,$channel->getName()));
	}
	
}

?>