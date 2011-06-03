<?php

class cmd_unregister extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $lang,$user,$textbot;
	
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
	
	public function run_unregister($bot, $from, $chan, $channel, $code) {
		if($this->textbot == null) $this->textbot = $bot;
		if($chan == null) {
			$this->textbot->send("NOTICE",$from,lang::output($lang,"LESS_PARAMCOUNT"));
			return;
		}
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$access = ($this->user == null ? 0 : $this->user->getAccess());
		if($access != 500 && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		if($access != 500 && $channel->getSetting("nodelete") == "1" && $access < SET_NODELETE_ACCESS) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNREGISTER_NONE","NODELETE"));
			return;
		}
		if($access != 500 && $channel->getSetting("nogaccess") == "1" && $access < SET_NOGACCESS_ACCESS) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNREGISTER_NONE","NOGACCESS"));
			return;
		}
		if($access == 500 && ($this->user == null || !$this->user->getGodMode())) {
			if($this->user == null) return;  //impossible (user has 500 access so he should exist)
			//check code
			$unregcode=substr(md5("blaa".$channel->getName().$this->user->getUsername().$from->getNick()),0,7);
			if(strtolower($unregcode) != strtolower($code)) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNREGISTER_CODE",$unregcode));
				return;
			}
		}
		Database::delBotChannel($bot,$channel);
		$bot->send("PART ".$chan->getName()." :unregistered");
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNREGISTER_DONE"));
	}
	
	
}

?>