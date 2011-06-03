<?php

class cmd_op extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1-";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = "#canop";
	private $lang,$user,$bot,$textbot,$modestr,$modecount,$oppedusers,$noprocess;
	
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
	
	public function run_op($bot, $from, $chan, $channel, $targets) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($uaccess < $channel->getSetting("canop") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		$targets=explode(" ",$targets);
		$opauth = array();
		$this->modestr = "";
		$this->modecount = 0;
		$waitforrecheck = 0;
		foreach($targets as $target) {
			if($target[0] == "*") {
				if(!in_array(substr($target,1),$opauth)) {
					$opauth[]=strtolower(substr($target,1));
					$waitforrecheck = true; //we have to wait till recheckAll is finished
				}
			} else {
				$targetuser = irc_cache::getUserByNick($target);
				if(!$chan->userOnChan($targetuser)) {
					//user not on chan
					$this->noprocess = true;
				} else if(($chan->getUserFlags($targetuser,true) & irc_chanuser::MODE_CHANOP) > 0) {
					//user already opped
					$this->oppedusers = true;
				} else {
					//ok - op user
					$this->oppedusers = true;
					$this->opUser($target,$chan);
				}
			}
		}
		if($waitforrecheck) {
			WhoisHandler::recheckAll($chan,$this,"opAuth",array($bot, $from, $chan, $channel, $opauth));
		} else {
			$this->finishOp($from,$chan);
		}
	}
	
	private function opUser($user,$chan) {
		if($this->modestr != "") $this->modestr.=" ";
		$this->modestr.="+o ".$user;
		$this->modecount++;
		if($this->modecount == 6) {
			$this->bot->send("MODE ".$chan->getName()." ".$this->modestr);
			$this->modestr = "";
			$this->modecount = 0;
		}
	}
	
	public function opAuth($bot, $from, $chan, $channel, $opauth, $whois) {
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		$processedauth = array();
		for(list($cuser,$index) = $whois->channel->getUsers(); $cuser != null; list($cuser,$index) = $whois->channel->getUsers($index)) {
			if($cuser->getAuth() != null && in_array(strtolower($cuser->getAuth()),$opauth)) {
				$processedauth[strtolower($cuser->getAuth())] = true;
				$this->oppedusers = true;
				if(($chan->getUserFlags($cuser,true) & irc_chanuser::MODE_CHANOP) == 0) {
					$this->opUser($cuser->getNick(),$chan);
				}
			}
		}
		for($i=0;$i<count($opauth);$i++) {
			if(!in_array($opauth[$i],$processedauth)) {
				$this->noprocess = true;
			}
		}
		$this->finishOp($from,$chan);
	}
	
	private function finishOp($from,$chan) {
		if($this->modecount > 0) {
			$this->bot->send("MODE ".$chan->getName()." ".$this->modestr);
			$this->modestr = "";
			$this->modecount = 0;
		}
		if($this->noprocess) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"NOPROCESS",$this->bot->getBotUser()->getNick()));
		}
		if($this->oppedusers) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"OP_DONE",$chan->getName()));
			$this->fireEvent(); //event entry
		}
	}
}

?>