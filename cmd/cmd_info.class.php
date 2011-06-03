<?php

class cmd_info extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN;
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_info($bot, $from, $channel) {
		if($this->textbot == null) $this->textbot = $bot;
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		$owner = "";
		$users = 0;
		for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
			if($cuser->getAccess() == 500) {
				if($owner != "") $owner.=", ";
				$owner.=$cuser->getUser()->getUsername();
			}
			$users++;
		}
		$this->textbot->send("NOTICE",$from,lang::output($lang,"INFO_TOP",$channel->getName()));
		$this->textbot->send("NOTICE",$from,lang::output($lang,"INFO_LINE1",$channel->getSetting("defaulttopic")));
		$this->textbot->send("NOTICE",$from,lang::output($lang,"INFO_LINE2",$channel->getSetting("modes")));
		$this->textbot->send("NOTICE",$from,lang::output($lang,"INFO_LINE3",$channel->getSetting("maxusers")));
		$this->textbot->send("NOTICE",$from,lang::output($lang,"INFO_LINE4",$owner));
		$this->textbot->send("NOTICE",$from,lang::output($lang,"INFO_LINE5",$users));
		$this->textbot->send("NOTICE",$from,lang::output($lang,"INFO_LINE6",Database::getBanCount($channel->getID())));
		$this->textbot->send("NOTICE",$from,lang::output($lang,"INFO_LINE7",Tools::time2str(time() - $channel->getSetting("lastvisit"),2,$lang)));
		$this->textbot->send("NOTICE",$from,lang::output($lang,"INFO_LINE8",Tools::time2str(time() - $channel->getSetting("registered"),2,$lang)));
		if($user != null && $user->getGodMode() && ($registrator = Database::getUserByID($channel->getSetting("registrator"))) != null) {
			$this->textbot->send("NOTICE",$from,lang::output($lang,"INFO_LINE9",$registrator->getUsername()));
		}
	}
	
}

?>