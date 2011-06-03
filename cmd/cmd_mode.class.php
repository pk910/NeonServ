<?php

class cmd_mode extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1-";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = "#getop";
	private $lang,$user,$bot,$textbot,$modeset,$modeclr,$modeparams,$uaccess,$replys;
	
	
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
	
	public function run_mode($bot, $from, $chan, $channel, $modes) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->uaccess = ($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($this->uaccess < $channel->getSetting("getop") && ($this->user == null || !$this->user->getGodMode())) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
			return;
		}
		WhoisHandler::recheckAll($chan,$this,"mode",array($bot, $from, $chan, $channel, $modes)); //we recheck all everytime
	}
	
	public function mode($bot, $from, $chan, $channel, $modes) {
		$modes = explode(" ",$modes);
		$modelock_set = 0;
		$modelock_params = array();
		$modelock_clr = 0;
		$modelock = explode(" ",$channel->getSetting("modes"));
		$pc = 1;
		$add = true;
		for($i=0;$i<strlen($modelock[0]);$i++) {
			switch($modelock[0][$i]) {
				case"+":
					$add=true;
					break;
				case"-":
					$add=false;
					break;
				default:
					$modeflag = irc_cache::getModeFlag($modelock[0][$i]);
					$flagtype = irc_cache::getModeType($modeflag);
					if($modeflag == 0) break;
					if($flagtype == 5) break; //ignore +-ov
					if($add && ($flagtype == 2 || $flagtype == 3)) {
						$modelock_params[$modeflag] = $modelock[$pc++];
					}
					if($add) {
						$modelock_clr &= ~$modeflag;
						$modelock_set |= $modeflag;
					} else {
						$modelock_clr |= $modeflag;
						$modelock_set &= ~$modeflag;
						unset($modelock_params[$modeflag]);
					}
			}
		}
		//parse modelock
		for($i = 0; $i < count($modes); $i++) {
			$add = true;
			$paramcount = 0;
			for($c = 0; $c < strlen($modes[$i]); $c++) {
				if($modes[$i][$c] == "+") {
					$add = true;
					continue;
				}
				if($modes[$i][$c] == "-") {
					$add = false;
					continue;
				}
				$modeflag = irc_cache::getModeFlag($modes[$i][$c]);
				$flagtype = irc_cache::getModeType($modes[$i][$c]);
				if($modeflag == 0) {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"MODE_INVALID",($add ? "+" : "-").$modes[$i][$c]));
					continue;
				}
				$param = null;
				echo$flagtype;
				if(($flagtype == 3 && $add) || $flagtype == 5 || $flagtype == 1) {
					$paramcount++;
					if($i + $paramcount >= count($modes)) {
						//ERR: less paramcount
						$this->textbot->send("NOTICE",$from,lang::output($this->lang,"LESS_PARAMCOUNT",($add ? "+" : "-").$modes[$i][$c]));
						continue;
					}
					$param = $modes[$i+$paramcount];
				}
				if($flagtype == 2) {
					$paramcount++;
					if($i + $paramcount >= count($modes)) {
						if($add) {
							//ERR: less paramcount
							$this->textbot->send("NOTICE",$from,lang::output($this->lang,"LESS_PARAMCOUNT",($add ? "+" : "-").$modes[$i][$c]));
							continue;
						} else
							$paramcount--;
					} else 
						$param = $modes[$i+$paramcount];
				}
				//check modeflag against modelock
				$ml_check = ($add ? $modelock_clr : $modelock_set);
				if(($ml_check & $modeflag) > 0 && $this->uaccess < $channel->getSetting("enfmodes")) {
					//ERR: modelock
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"MODELOCK_MATCH",$modelock[0],$chan->getName()));
					continue;
				}
				if($flagtype == 1) { //ban
					if($this->handle_ban($bot,$from,$chan,$channel,$add,$modeflag,$param)) {
						$this->setMode($add,$modeflag,$param);
					}
				} else if($flagtype == 5) { //op, voice
					if($this->handle_userflag($bot,$from,$chan,$channel,$add,$modeflag,$param)) {
						$this->setMode($add,$modeflag,$param);
					}
				} else if($flagtype == 4) { //normal modes (check if already set)
					if(($add && ($chan->getModes() & $modeflag) == 0) || (!$add && ($chan->getModes() & $modeflag) > 0)) {
						$this->setMode($add,$modeflag,$param);
					}
				} else {
					$this->setMode($add,$modeflag,$param);
				}
			}
			$i+=$paramcount;
		}
		$modechanges = $this->fireModes($bot,$chan);
		if($modechanges > 0) {
			$this->fireEvent(); //event entry
		}
	}
	
	private function setMode($add,$modeflag,$param) {
		if($add) {
			$this->modeset |= $modeflag;
			$this->modeclr &= ~$modeflag;
		} else {
			$this->modeclr |= $modeflag;
			$this->modeset &= ~$modeflag;
		}
		if(!is_array($this->modeparams)) $this->modeparams = array();
		$this->modeparams[$modeflag] = $param;
	}
	
	private function fireModes($bot,$chan) {
		$modestr = "";
		$modearg = "";
		$modecnt = 0;
		$totalcnt = 0;
		$serverinfo = $bot->getBotServerInfo();
		$maxmodes = $serverinfo['MODES'];
		if(!$maxmodes) $maxmodes = 6;
		if(!is_array($this->modeparams)) return;
		foreach($this->modeparams as $modeflag => $param) {
			$added = false;
			if(($this->modeset & $modeflag) > 0) {
				$modestr.="+".irc_cache::flagToChanMode($modeflag);
				$added = true;
				$modecnt++;
			} elseif(($this->modeclr & $modeflag) > 0) {
				$modestr.="-".irc_cache::flagToChanMode($modeflag);
				$added = true;
				$modecnt++;
			}
			if($added && $param != null) {
				$modearg.=" ".$param;
			}
			if($modecnt >= $maxmodes) {
				$bot->send("MODE ".$chan->getName()." ".$modestr.$modearg);
				$modestr = "";
				$modearg = "";
				$totalcnt += $modecnt;
				$modecnt = 0;
			}
		}
		if($modecnt > 0) {
			$totalcnt+=$modecnt;
			$bot->send("MODE ".$chan->getName()." ".$modestr.$modearg);
		}
		return $totalcnt;
	}
	
	private function handle_userflag($bot,$from,$chan,$channel,$add,$modeflag,$param) {
		$target = irc_cache::getUserByNick($param);
		if(!$chan->userOnChan($target)) return false;
		//check if user is already opped/voiced
		$targetflags_str = $chan->getUserFlags($target);
		$targetflags = 0;
		for($i = 0; $i < strlen($targetflags_str); $i++) {
			$targetflags |= irc_cache::getUserModeFlag($targetflags_str[$i]);
		}
		if(!($add xor ($targetflags & $modeflag) > 0)) return false;
		$modeflag_char = irc_cache::flagToChanMode($modeflag,true);
		if($modeflag_char == "@") { //op
			$chansetting = "canop";
			$notallowed = "MODE_ACCESS_O";
		} else if($modeflag_char == "+") { //voice
			$chansetting = "canvoice";
			$notallowed = "MODE_ACCESS_V";
		} else
			return false; //other userflags (like +h HALFOP) are NOT supported, yet
		
		if($this->uaccess < $channel->getSetting($chansetting) && ($this->user == null || !$this->user->getGodMode())) {
			if(!is_array($this->replys)) $this->replys = array();
			if(!array_key_exists($notallowed,$this->replys)) {
				$this->replys[$notallowed] = true;
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,$notallowed,$chan->getName()));
			}
			return false;
		}
		//check for protect
		if(!$add) {
			$user=Database::getUser($target);
			if($user != null) {
				$uaccess = $user->getChannelAccess($channel);
			} else {
				$uaccess = 0;
			}
			if($this->uaccess < $channel->getProtectionMinAccess($uaccess)) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NICK_PROTECTED",$target->getNick()));
				return false;
			}
		}
		return true;
	}
	
	private function handle_ban($bot,$from,$chan,$channel,$add,$modeflag,$param) {
		if($this->uaccess < $channel->getSetting("canban") && ($this->user == null || !$this->user->getGodMode())) {
			if(!is_array($this->replys)) $this->replys = array();
			if(!array_key_exists("MODE_ACCESS_B",$this->replys)) {
				$this->replys["MODE_ACCESS_B"] = true;
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"MODE_ACCESS_B",$chan->getName()));
			}
			return false;
		}
		$ban = new irc_ban($mask);
		if($add) {
			if(($cban = $chan->getMatchingBan($mask)) != null) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"BAN_ALREADY",$cban->getmask(),$channel->getName()));
				return false;
			}
			for(list($cuser,$index) = $chan->getUsers(); $cuser != null; list($cuser,$index) = $chan->getUsers($index)) {
				if($ban->match($cuser)) {
					if($cuser->getAuth() != null && $user = Database::getUser($cuser,false)) {
						$uaccess = $user->getChannelAccess($channel,false);
						$minaccess = $channel->getProtectionMinAccess($uaccess);
						if($this->access < $minaccess) {
							//PROTECTED!
							$this->textbot->send("NOTICE",$from,lang::output($this->lang,"BAN_PROTECTED",$cuser->getNick()));
							return false;
						}
					}
				}
			}
		} else {
			if(($cban = $chan->getBansMatching($ban)) == null) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"UNBAN_NOMATCH",$ban->getmask()));
				return false;
			}
		}
		return true;
	}
	
}

?>