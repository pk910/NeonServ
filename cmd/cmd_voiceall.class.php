<?php

class cmd_voiceall extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "#canvoice";
	private $lang,$user,$bot,$textbot,$modestr,$modecount;
	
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
	
	public function run_voiceall($bot, $from, $chan, $channel) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($uaccess < $channel->getSetting("canvoice") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		for(list($cuser,$index) = $chan->getUsers(); $cuser != null; list($cuser,$index) = $chan->getUsers($index)) {
			if(($chan->getUserFlags($cuser,true) & irc_chanuser::MODE_VOICED) == 0) {
				$this->voiceUser($cuser->getNick(),$chan);
			}
		}
		if($this->modecount > 0) {
			$this->bot->send("MODE ".$chan->getName()." ".$this->modestr);
			$this->modestr = "";
			$this->modecount = 0;
		}
		$this->fireEvent(); //event entry
	}
	
	private function voiceUser($user,$chan) {
		if($this->modestr != "") $this->modestr.=" ";
		$this->modestr.="+v ".$user;
		$this->modecount++;
		if($this->modecount == 6) {
			$this->bot->send("MODE ".$chan->getName()." ".$this->modestr);
			$this->modestr = "";
			$this->modecount = 0;
		}
	}
	
}

?>