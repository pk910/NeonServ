<?php

class cmd_upall extends cmd {
	public static $forcedparams = "%B %U";
	public static $defaultparams = "";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "0";
	private $lang,$bot,$textbot;
	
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
	
	public function run_upall($bot, $from) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$user = Database::getUser($from);
		$this->lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		if($user == null) return;
		$pattern = irc_chanuser::MODE_CHANOP | (VOICEANDOP ? irc_chanuser::MODE_VOICED : 0);
		for(list($chan,$index) = $from->getChannels(null); $chan != null; list($chan,$index) = $from->getChannels($index)) {
			$channel = Database::getChannel($chan);
			if($channel == null) continue;
			$uaccess = $user->getChannelAccess($channel);
			if($uaccess < $channel->getSetting("getop") && $uaccess < $channel->getSetting("getvoice")) continue;
			$chan = irc_cache::getChannel($channel->getName());
			if($chan == null) continue;			
			$flags = $chan->getUserFlags($from,true);
			if($uaccess >= $channel->getSetting("getop")) {
				if(($flags & $pattern) < $pattern) {
					//op
					$chanbot = $this->getChanbot($chan,$bot);
					if($chanbot == null) continue;
					$chanbot->send("MODE ".$chan->getName()." +o".(VOICEANDOP ? "v" : "")." ".$from->getNick().(VOICEANDOP ? " ".$from->getNick() : ""));
				}
			} elseif($uaccess >= $channel->getSetting("getvoice")) {
				if(($flags & irc_chanuser::MODE_VOICED) == 0) {
					//voice
					$chanbot = $this->getChanbot($chan,$bot);
					if($chanbot == null) continue;
					$chanbot->send("MODE ".$chan->getName()." +v ".$from->getNick());
				}
			}
		}
	}
	
	private function getChanbot($chan,$prefered) {
		if($chan->userOnChan($prefered->getBotUser()) && ($chan->getUserFlags($prefered->getBotUser(),true) & irc_chanuser::MODE_CHANOP) > 0) return $prefered;
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($chan->userOnChan($bot->getBotUser()) && ($chan->getUserFlags($bot->getBotUser(),true) & irc_chanuser::MODE_CHANOP) > 0) return $bot;
		}
		return null;
	}
	
}

?>