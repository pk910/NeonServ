<?php

class cmd_help extends cmd {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1-";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $user,$textbot;
	
	public static function init() {
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_help($bot, $from, $channel, $name) {
		if($this->textbot == null) $this->textbot = $bot;
		if($name == "") $name = "0";
		$this->user = Database::getUser($from);
		$lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		if(substr($name,0,2) == "::") {
			$exp=explode(" ",$name,2);
			$mylang=substr($exp[0],2);
			$name=$exp[1];
			$newlang = lang::getLangID($mylang);
			if($newlang) $lang=$newlang;
		}
		$content = Help::get($lang,$name);
		if($content == null) {
			$binds = Database::loadBotBinds($bot);
			$mybind = null;
			foreach($binds as $bind) {
				if(strtolower($bind['command']) == strtolower($name)) {
					$mybind=$bind;
					break;
				}
			}
			if($mybind) {
				foreach($binds as $bind) {
					if(strtolower($bind['function']) == strtolower($mybind['function']) && ($content = Help::get($lang,$bind['command']))) {
						break;
					}
				}
			}
		}
		if($content == null) $content = Help::get(DEFAULT_LANG,$name);
		if($content == null) {
			if($mybind) {
				foreach($binds as $bind) {
					if(strtolower($bind['function']) == strtolower($mybind['function']) && ($content = Help::get(DEFAULT_LANG,$bind['command']))) {
						break;
					}
				}
			}
		}
		if($content) {
			$content=str_replace("%BOTNICK",$bot->getBotUser()->getNick(),$content);
			$exp=explode("\n",$content);
			for($i=0;$i<count($exp);$i++) {
				$this->textbot->send("NOTICE",$from,$exp[$i]);
			}
		} else {
			$this->textbot->send("NOTICE",$from,lang::output($lang,"HELP_TOPIC"));
		}
	}
	
}

?>