<?php

class cmd_showcommands extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $textbot;
	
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
	
	public function run_showcommands($bot, $from, $chan, $channel, $match) {
		if($this->textbot == null) $this->textbot = $bot;
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		if($match == null) $match = "*";
		$pmatch = Tools::preg_prepare($match);
		$bindlist = array();
		$bindcount = 0;
		$binds = Database::loadBotBinds($bot);
		foreach($binds as $bind) {
			if(preg_match("#^".$pmatch."\$#i",$bind['command'])) {
				$bindlist[] = $bind;
			}
			$bindcount++;
		}
		usort($bindlist,array($this,"sort_by_command"));
		$lines = $this->generateCommandlist($user,$bindlist,$channel);
		foreach($lines as $line) {
			$this->textbot->send("NOTICE",$from,$line);
		}
		$output=lang::output($lang,($bindcount == 1 ? "COMMANDS_MATCHE" : "COMMANDS_MATCHES"),$bindcount);
		if($match != "*") {
			$output.=" ".lang::output($lang,(count($bindlist) == 1 ? "COMMANDS_MATCHING" : "COMMANDS_MATCHINGS"),count($bindlist),$match);
		}
		$this->textbot->send("NOTICE",$from,$output);
	}
	
	public function sort_by_command($bind1,$bind2) {
		return strcmp(strtolower($bind1['command']),strtolower($bind2['command']));
	}
	
	private function generateCommandlist($user,$binds,$channel) {
		$table = new Table(3);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		$table->add(lang::output($lang,"COMMANDS_TOP1"), lang::output($lang,"COMMANDS_TOP2"), lang::output($lang,"COMMANDS_TOP3"));
		if(count($binds) == 0) {
			$out = $table->end();
			$out[] = lang::output($lang,"LIST_NONE");
			return $out;
		}
		foreach($binds as $bind) {
			$table->add($bind['command'], $bind['global_access'], (($bind['flags'] & BINDFLAG_NEEDGOD) > 0 ? "helping" : $this->getChanAccess($bind,$channel)));
		}
		return $table->end();
	}
	
	private function getChanAccess($bind,$channel) {
		$function=$bind['function'];
		if(class_exists("cmd_".$function)) {
			$class = "cmd_".$function;
			$access = call_user_func($class."::get_require_access");
		} else {
			$access = 0;
		}
		$accss = explode(" ",$access);
		$maxaccess = 0;
		foreach($accss as $accs) {
			$access = 0;
			if(is_numeric($accs)) {
				$access = $accs;
			} elseif($accs[0] == "#") { //channel setting
				if($channel == null) $access = 0;
				else $access = $channel->getSetting(substr($accs,1));
			} else {
				
			}
			if($access > $maxaccess) $maxaccess = $access;
		}
		return $maxaccess;
	}
}

?>