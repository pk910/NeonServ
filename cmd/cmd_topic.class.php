<?php

class cmd_topic extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1-";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "#changetopic";
	private $lang,$user,$bot,$textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN | CMDFLAG_VALIDAUTH;
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_topic($bot, $from, $chan, $channel, $topic) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$access = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($access < $channel->getSetting("changetopic") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		if($access >= $channel->getSetting("enftopic")) {
			$bot->send("TOPIC ".$chan->getName()." :".$topic);
		} else if($topic == null) {
			$bot->send("TOPIC ".$chan->getName()." :".$channel->getSetting("defaulttopic"));
		} else {
			$bot->send("TOPIC ".$chan->getName()." :".str_replace("*",$topic,$channel->getSetting("topicmask")));
		}
	}
	
}

?>