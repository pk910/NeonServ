<?php

class cmd_delme extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "1";
	private $lang,$user,$access,$textbot;
	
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
	
	public function run_delme($bot, $from, $channel, $valid) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$access = ($this->user == null ? 0 : $this->user->getChannelAccess($channel,false));
		if($access == 500) {
			//pretent channel owners from deleting theirselves
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELME_OWNER",$channel->getName()));
		} elseif($access > 0) {
			$chanuser = $this->user->getChannel($channel);
			$code=substr(md5("blaa".$this->user->getUsername().$access.$chanuser->getID()),0,7);
			if(strtolower($valid) == strtolower($code)) {
				Database::delChanUser($chanuser);
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELME_DONE",$access,$channel->getName()));
				$this->fireEvent(); //event entry
			} else {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELME_CODE",$code));
			}
		} else {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"DELUSER_NOT_ADDED",$from->getNick(),$channel->getName()));
		}
	}
	
}

?>