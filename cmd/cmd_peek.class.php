<?php

class cmd_peek extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = 0;
	private $lang,$user,$textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_BOTONCHAN;
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_peek($bot, $from, $chan, $channel) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"PEEK_TOP",$chan->getName()));
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"PEEK_LINE1",$chan->getTopic()));
		$chanmodes = irc_cache::flagsToChanModes($chan->getModes());
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"PEEK_LINE2","+".$chanmodes));
		$usercount = array();
		$usercount[0] = 0; //all users
		$usercount[1] = 0; //ops
		$usercount[2] = 0; //voiced
		$usercount[3] = 0; //normal
		$ops = array();
		$ops[0] = "";
		$opsline = 0;
		for(list($user,$index) = $chan->getUsers(); $user != null; list($user,$index) = $chan->getUsers($index)) {
			$flags = $chan->getUserFlags($user,true);
			$usercount[0]++;
			if(($flags & irc_chanuser::MODE_CHANOP) > 0) {
				$usercount[1]++;
				//NOTICE  :
				//123456789
				if(strlen($ops[$opsline])+strlen($user->getNick())+11+strlen($from->getNick()) > 500) {
					$opsline++;
					$ops[$opsline] = $user->getNick();
				} else {
					if($ops[$opsline] != "") $ops[$opsline].=", ";
					$ops[$opsline].=$user->getNick();
				}
			} elseif(($flags & irc_chanuser::MODE_VOICED) > 0) {
				$usercount[2]++;
			} else {
				$usercount[3]++;
			}
		}
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"PEEK_LINE3",$usercount[0],$usercount[1],$usercount[2],$usercount[3]));
		$this->textbot->send("NOTICE",$from,lang::output($this->lang,"PEEK_LINE4",""));
		foreach($ops as $line) {
			$this->textbot->send("NOTICE",$from,$line);
		}
	}
	
}

?>