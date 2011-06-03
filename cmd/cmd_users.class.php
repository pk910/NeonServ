<?php

class cmd_users extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1 %2 %3";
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
	
	public function run_users($bot, $from, $chan, $channel, $match, $min_accs, $max_accs) {
		if($this->textbot == null) $this->textbot = $bot;
		if($match == null) $match = "*";
		if($min_accs == null) $min_accs = 1;
		if($max_accs == null) $max_accs = 500;
		WhoisHandler::recheckAll($chan,$this,"users2",array($bot, $from, $channel, $match, $min_accs, $max_accs));
	}
	
	public function sort_by_access($user1,$user2) {
		return ($user2->getAccess() == $user1->getAccess() ? strcmp(strtolower($user1->getUser()->getUsername()),strtolower($user2->getUser()->getUsername())) : ($user2->getAccess() - $user1->getAccess()));
	}
	
	public function users2($bot, $from, $channel, $match, $min_accs, $max_accs, $whois) {
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		$tmp = array();
		$onchan = array();
		$pmatch = Tools::preg_prepare($match);
		for(list($cuser,$index) = $whois->channel->getUsers(); $cuser != null; list($cuser,$index) = $whois->channel->getUsers($index)) {
			if($cuser->getAuth() != null) {
				$onchan[strtolower($cuser->getAuth())] = true;
			}
		}
		$usercount = 0;
		for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
			if($cuser->getAccess() >= $min_accs && $cuser->getAccess() <= $max_accs && preg_match("#^".$pmatch."\$#i",$cuser->getUser()->getUsername())) {
				$tmp[] = $cuser;
			}
			$usercount++;
		}
		usort($tmp,array($this,"sort_by_access"));
		$lines = $this->generateUserlist($user, $tmp, $onchan);
		foreach($lines as $line) {
			$this->textbot->send("NOTICE",$from,$line);
		}
		$this->textbot->send("NOTICE",$from,lang::output($lang,($match == "*" ? "USERS_END" : "USERS_END_MATCH"),$usercount,count($tmp)));
	}
	
	private function generateUserlist($user, $tmp, $onchan) {
		$table = new Table(4);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		$table->add(lang::output($lang,"USERS_ACCESS"), lang::output($lang,"USERS_ACCOUNT"), lang::output($lang,"USERS_STATE"), lang::output($lang,"USERS_SEEN"));
		if(count($tmp) == 0) {
			$out = $table->end();
			$out[] = lang::output($lang,"LIST_NONE");
			return $out;
		}
		foreach($tmp as $chanuser) {
			if(array_key_exists(strtolower($chanuser->getUser()->getUsername()),$onchan)) {
				$seen = lang::output($lang,"USERS_SEEN_HERE");
			} else if($chanuser->getLastSeen() == 0) {
				$seen = lang::output($lang,"USERS_SEEN_NEVER");
			} else {
				$seen = Tools::time2str(time() - $chanuser->getLastSeen(),2,$lang);
			}
			if($chanuser->isSuspended()) {
				$state = lang::output($lang,"USERS_STATE_SUSPENDED");
			} else {
				$state = lang::output($lang,"USERS_STATE_NORMAL");
			}
			$table->add($chanuser->getAccess(), $chanuser->getUser()->getUsername(), $state, $seen);
		}
		return $table->end();
	}
	
}

?>