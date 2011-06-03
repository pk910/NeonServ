<?php

class cmd_showban extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1";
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
	
	public function run_showban($bot, $from, $chan, $channel, $match) {
		if($this->textbot == null) $this->textbot = $bot;
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		if($match == null) $match = "*";
		$pmatch = Tools::preg_prepare($match);
		$bans = array();
		$bancount = 0;
		for($ban = $channel->getBans(); $ban != null; $ban = $channel->getBans($ban)) {
			if(preg_match("#".$pmatch."#i",$ban->getMask())) {
				$bans[] = $ban;
			}
			$bancount++;
		}
		usort($bans,array($this,"sort_by_mask"));
		$lines = $this->generateBanlist($user,$bans);
		foreach($lines as $line) {
			$this->textbot->send("NOTICE",$from,$line);
		}
		$output=lang::output($lang,($bancount == 1 ? "SHOWBAN_MATCHE" : "SHOWBAN_MATCHES"),$bancount);
		if($match != "*") {
			$output.=" ".lang::output($lang,(count($bans) == 1 ? "SHOWBAN_MATCHING" : "SHOWBAN_MATCHINGS"),count($bans),$match);
		}
		$this->textbot->send("NOTICE",$from,$output);
	}
	
	public function sort_by_mask($ban1,$ban2) {
		return strcmp(strtolower($ban1->getMask()),strtolower($ban2->getMask()));
	}
	
	private function generateBanlist($user,$bans) {
		$table = new Table(5);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		$table->add(lang::output($lang,"SHOWBAN_TOP_MASK"), lang::output($lang,"SHOWBAN_TOP_BY"), lang::output($lang,"SHOWBAN_TOP_WHEN"), lang::output($lang,"SHOWGLINE_TOP_EXPIRE"), lang::output($lang,"SHOWBAN_TOP_REASON"));
		if(count($bans) == 0) {
			$out = $table->end();
			$out[] = lang::output($lang,"LIST_NONE");
			return $out;
		}
		foreach($bans as $ban) {
			$table->add($ban->getMask(), $ban->getOwner(), Tools::time2str(time() - $ban->getTriggered(),2,$lang), ($ban->getTimeout() == 0 ? lang::output($lang,"TIME_NEVER") : Tools::time2str($ban->getTimeout() - time(),2,$lang)), $ban->getReason());
		}
		return $table->end();
	}
	
}

?>