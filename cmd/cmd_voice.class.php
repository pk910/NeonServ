<?php

class cmd_voice extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1-";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = "#canvoice";
	private $lang,$user,$bot,$textbot,$modestr,$modecount,$voicedusers,$noprocess;
	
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
	
	public function run_voice($bot, $from, $chan, $channel, $targets) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($uaccess < $channel->getSetting("canvoice") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		$targets=explode(" ",$targets);
		$voiceauth = array();
		$this->modestr = "";
		$this->modecount = 0;
		$waitforrecheck = 0;
		foreach($targets as $target) {
			if($target[0] == "*") {
				if(!in_array(substr($target,1),$voiceauth)) {
					$voiceauth[]=strtolower(substr($target,1));
					$waitforrecheck = true; //we have to wait till recheckAll is finished
				}
			} else {
				$targetuser = irc_cache::getUserByNick($target);
				if(!$chan->userOnChan($targetuser)) {
					//user not on chan
					$this->noprocess = true;
				} else if(($chan->getUserFlags($targetuser,true) & irc_chanuser::MODE_VOICED) > 0) {
					//user already opped
					$this->voicedusers = true;
				} else {
					//ok - op user
					$this->voicedusers = true;
					$this->voiceUser($target,$chan);
				}
			}
		}
		if($waitforrecheck) {
			WhoisHandler::recheckAll($chan,$this,"voiceAuth",array($bot, $from, $chan, $channel, $voiceauth));
		} else {
			$this->finishVoice($from,$chan);
		}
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
	
	public function voiceAuth($bot, $from, $chan, $channel, $voiceauth, $whois) {
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		$processedauth = array();
		for(list($cuser,$index) = $whois->channel->getUsers(); $cuser != null; list($cuser,$index) = $whois->channel->getUsers($index)) {
			if($cuser->getAuth() != null && in_array(strtolower($cuser->getAuth()),$voiceauth)) {
				$processedauth[strtolower($cuser->getAuth())] = true;
				$this->voicedusers = true;
				if(($chan->getUserFlags($cuser,true) & irc_chanuser::MODE_VOICED) == 0) {
					$this->voiceUser($cuser->getNick(),$chan);
				}
			}
		}
		for($i=0;$i<count($voiceauth);$i++) {
			if(!in_array($voiceauth[$i],$processedauth)) {
				$this->noprocess = true;
			}
		}
		$this->finishVoice($from,$chan);
	}
	
	private function finishVoice($from,$chan) {
		if($this->modecount > 0) {
			$this->bot->send("MODE ".$chan->getName()." ".$this->modestr);
			$this->modestr = "";
			$this->modecount = 0;
		}
		if($this->noprocess) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"NOPROCESS",$this->bot->getBotUser()->getNick()));
		}
		if($this->voicedusers) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"VOICE_DONE",$chan->getName()));
			$this->fireEvent(); //event entry
		}
	}
}

?>