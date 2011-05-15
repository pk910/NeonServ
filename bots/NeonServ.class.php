<?php
require_once("ext/FunCommands.class.php");

class NeonServ {
	private $textbot;
	private $bots = array();
	private $funcmds;
	
	public function NeonServ($id) {
		//constructor
		$this->funcmds = new FunCommands();
		//we can add other bots using this class here
		$bots = Database::getBots($id);
		foreach($bots as $settings) {
			BotHandler::addBot($settings,$this);
		}
	}
	
	public function addBot($bot) {
		$this->bots[] = $bot;
		modcmd::bind($bot, BIND_JOIN, null, $this, "join");
		modcmd::bind($bot, BIND_PART, null, $this, "part");
		modcmd::bind($bot, BIND_QUIT, null, $this, "quit");
		modcmd::bind($bot, BIND_KICK, null, $this, "kick");
		modcmd::bind($bot, BIND_MODE, null, $this, "mode");
		modcmd::bind($bot, BIND_INVITE, null, $this, "invite");
		modcmd::bind($bot, BIND_CTCP, null, $this, "ctcp");
		modcmd::bind($bot, BIND_NOTICE, null, $this, "notice");
		modcmd::bind($bot, BIND_TOPIC, null, $this, "topic");
		modcmd::bind($bot, BIND_NOCMD, null, $this->funcmds, "fireCommand","%H");
		$binds = Database::loadBotBinds($bot);
		foreach($binds as $bind) {
			if(CMDManager::functionExists($bind['function'])) {
				if($bind['parameters'] != "") {
					$params = " ".$bind['parameters'];
				} elseif(CMDManager::getFunctionDefaultArgs($bind['function']) != "") {
					$params = " ".CMDManager::getFunctionDefaultArgs($bind['function']);
				} else {
					$params = "";
				}
				$header = new CMDHeader();
				$header->extras = $bind;
				modcmd::bind($bot, BIND_CMD, $bind['command'], $this, "loadcmd", "%H %PC ".CMDManager::getFunctionArgs($bind['function']).$params,$header);
			}
		}
	}
	
	public function loadcmd() {
		$args = func_get_args();
		$offset = 1;
		$header = $args[0];
		if(!is_a($header,"CMDHeader")) return;
		$paramcount = $args[1];
		$command = $header->command;
		$bot = $header->bot;
		$settings = $bot->getBotSettings();
		if($settings['textbot'] == "0") {
			$textbot = null;
			foreach($this->bots as $abot) {
				$settings = $abot->getBotSettings();
				if($settings['textbot'] == "1") {
					$textbot = $abot;
					break;
				}
			}
			if($textbot == null) {
				$textbot = $bot;
			}
		} else {
			$textbot = $bot;
		}
		$from = $header->from;
		$chan = $header->chan;
		$bind = $header->extras;
		$global_access = $bind['global_access'];
		$bind_flags = $bind['flags'];
		$allparams = $header->allparams;
		$flags = CMDManager::getFunctionFlags($bind['function']);
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		$chanuser = ($chan == null ? array(null) : $chan->getUsers());
		if(($flags & CMDFLAG_VALIDCHAN) > 0 && $chanuser[0] == null) {
			$textbot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
			return;
		}
		$db_chan = null;
		if(($flags & CMDFLAG_DATABASECHAN) > 0) {
			if($chan == null || ($db_chan = Database::getChannel($chan)) == null || (($flags & CMDFLAG_DATABASECHAN_DISABLED) == 0 && !Database::isBotOnChannel($bot,$db_chan,true))) {
				$textbot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
				return;
			}
		}
		
		//TODO Check if the Bot is on the channel - if not select another bot!
		if($chan != null) {
			if(!$chan->userOnChan($bot->getBotUser())) {
				foreach($this->bots as $cbot) {
					if($chan->userOnChan($cbot->getBotUser())) {
						//we've replaced $bot
						//we also have to replace $bot in the other param
						for($i = $offset+1; $i<count($args); $i++) {
							if($args[$i] == $bot) $args[$i] = $cbot; //TODO: dirty!!!
						}
						$bot = $cbot;
						break;
					}
				}
			}
		}
		if(($flags & CMDFLAG_BOTONCHAN) && !$chan->userOnChan($bot->getBotUser())) {
			$textbot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
			return;
		}
		if(($flags & CMDFLAG_VALIDAUTH) && $from->getAuth() == null) {
			$textbot->send("NOTICE",$from,lang::output($lang,"CMD_AUTH"));
			return;
		}
		$minparams = CMDManager::getFunctionMinArgs($bind['function']);
		if($paramcount < $minparams) {
			$textbot->send("NOTICE",$from,lang::output($lang,"LESS_PARAMCOUNT",$command));
			return;
		}
		$user = Database::getUser($from);
		if($global_access > 0) {
			if($user == null || $user->getAccess() < $global_access) {
				$textbot->send("NOTICE",$from,lang::output($lang,"CMD_PRIVILEGED",$command));
				return;
			}
		}
		/*
		define("BINDFLAG_NEEDGOD",0x0001);
		*/
		if(($bind_flags & BINDFLAG_NEEDGOD) > 0) {
			if($user == null || !$user->getGodMode()) {
				$textbot->send("NOTICE",$from,lang::output($lang,"CMD_GODMODE"));
				return;
			}
		}
		if(($func = CMDManager::getInstance($bind['function'])) == null) return;
		/* debugging only (shows the type of the passed variables)
		foreach(array_slice($args,$offset+1) as $entry) {
			if(is_object($entry))
				echo "[object] ".get_class($entry)."\n";
			else
				echo gettype($entry)."\n";
		}
		*/
		if($bot != $textbot && method_exists($func,"settextbot")) {
			$func->settextbot($textbot);
		}
		if(is_subclass_of($func,"cmd")) {
			$func->setupEvent($from,$chan,$db_chan,$command." ".$allparams);
		}
		call_user_func_array(array($func,"run_".$bind['function']),array_slice($args,$offset+1));
	}
	
	public function join($bot,$user,$channel) {
		if($user->isBot()) return;
		//WhoisHandler::getAuth($user,$this,"join_auth",array($bot, $user, $channel));
		//already whoised by CacheMultiplexer
		$this->join_auth($bot,$user,$channel,null);
	}
	
	public function join_auth($bot,$user,$channel,$whois) {
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		$db_user = Database::getUser($user);
		$db_chanuser = ($db_user == null ? null : $db_user->getChannel($db_channel));
		$textbot = ($this->textbot ? $this->textbot : $bot);
		//check for active bans
		$ban = $db_channel->getMatchingBan($user);
		if($ban != null) {
			$bot->send("MODE ".$channel->getName()." +b ".$ban->getMask());
			$bot->send("KICK ".$channel->getName()." ".$user->getNick()." :(".$ban->getOwner().") ".$ban->getReason());
			return null;
		}
		//[END] check for active bans
		//update channel maximum users
		$usercount = $channel->getUserCount();
		if($db_channel->getSetting("maxusers") < $usercount) {
			$db_channel->setSetting("maxusers",$usercount);
		}
		//[END]update channel maximum users
		//greeting
		if($db_chanuser != null && $db_channel->getSetting("usergreeting") != "") {
			$greeting = $db_channel->getSetting("usergreeting");
		} else {
			$greeting = $db_channel->getSetting("greeting");
		}
		if($greeting != "") {
			$greeting = str_replace("\$A",($db_chanuser != null ? $db_chanuser->getAccess() : 0),$greeting);
			$greeting = str_replace("\$B",$bot->getBotUser()->getNick(),$greeting);
			$greeting = str_replace("\$D",strftime("d.%m.%Y",time()),$greeting);
			$greeting = str_replace("\$N",$user->getNick(),$greeting);
			$greeting = str_replace("\$H",$user->getIdent()."@".$user->getHost(),$greeting);
			$greeting = str_replace("\$U",$user->getAuth(),$greeting);
			$greeting = str_replace("\$T",strftime("%H:%M:%S",time()),$greeting);
			$textbot->send("NOTICE",$user,"[".$channel->getName()."] ".$greeting);
		}
		//[END] greeting
		if($db_channel->getSetting("dynlimit") > 0 && $channel->getFromCache(__CLASS__."_dynlimit") == null) {
			$timer = Timer::newTimer(30,$this,"dynlimitTimer",array($bot,$channel));
			$channel->saveToCache(__CLASS__."_dynlimit",$timer,30);
		}
		//TODO: dynlimit
		//op/voice
		if($db_chanuser == null || $db_chanuser->isNoAutoOp() == false) {
			$access = ($db_chanuser != null ? $db_chanuser->getAccess() : 0);
			if($access >= $db_channel->getSetting("getop") || $user->isBot()) {
				$bot->send("MODE ".$channel->getName()." +o".(VOICEANDOP ? "v" : "")." ".$user->getNick().(VOICEANDOP ? " ".$user->getNick() : ""));
			} elseif($access >= $db_channel->getSetting("getvoice")) {
				$bot->send("MODE ".$channel->getName()." +v ".$user->getNick());
			}
		}
		//[END] op/voice
		//infoline & seen update & autoinvite
		if($db_chanuser != null) {
			if($access >= $db_channel->getSetting("userinfo") && $db_chanuser->getInfoLine() != "") {
				$onchan = false;
				//check if the user is already on the channel
				for(list($cuser,$index) = $channel->getUsers(); $cuser != null; list($cuser,$index) = $channel->getUsers($index)) {
					if($cuser->getAuth() != null && strtolower($cuser->getAuth()) == strtolower($user->getAuth())) {
						$onchan = true;
						break;
					}
				}
				if(time() - $db_chanuser->getLastSeen() > 10 && !$onchan) {
					$infoline = $db_chanuser->getInfoLine();
					$infoline = str_replace("\$A",$access,$infoline);
					$infoline = str_replace("\$B",$bot->getBotUser()->getNick(),$infoline);
					$infoline = str_replace("\$D",strftime("d.%m.%Y"),$infoline);
					$infoline = str_replace("\$N",$user->getNick(),$infoline);
					$infoline = str_replace("\$H",$user->getIdent()."@".$user->getHost(),$infoline);
					$infoline = str_replace("\$U",$user->getAuth(),$infoline);
					$infoline = str_replace("\$T",strftime("%H:%M:%S"),$infoline);
					$textbot->send("PRIVMSG",$channel,$user->getNick().": ".$infoline);
				}
			}
			$otherchan = false;
			for(list($cchan,$index) = $user->getChannels(null); $cchan != null; list($cchan,$index) = $user->getChannels($index)) {
				if($cchan != $channel) {
					//TODO: Check if theres a bot using this class on the channel
					$otherchan = true;
					break;
				}
			}
			if(!$otherchan) {
				//invite the user to all channels the user has autoinvite enabled
				for($cchanuser = $db_user->getChannels();$cchanuser != null;$cchanuser=$db_user->getChannels($cchanuser)) {
					if($cchanuser != $db_chanuser && $cchanuser->isAutoInvite() && ($circ_chan=irc_cache::getChannel($cchanuser->getChannel()->getName())) != null) {
						foreach($this->bots as $cbot) {
							if($cbot->getBotUser()->isOnChannel($circ_chan)) {
								//check if bot has op on the channel
								if(($circ_chan->getUserFlags($cbot->getBotUser(),true) & irc_chanuser::MODE_CHANOP) == 0) continue; //check another bot
								$cbot->send("INVITE ".$user->getNick()." ".$circ_chan->getName());
								break;
							}
						}
					}
				}
			}
			$db_chanuser->setLastSeen();
		} else {
			$db_channel->setSetting("lastvisit",time());
		}
		//[END] infoline & seen update & autoinvite
	}
	
	public function dynlimitTimer($bot,$channel) {
		$channel->deleteFromCache(__CLASS__."_dynlimit");
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		$dynlimit = $db_channel->getSetting("dynlimit");
		if($dynlimit == 0) return;
		$usercount = $channel->getUserCount();
		$found = false;
		if($channel->userOnChan($bot->getBotUser()) && ($channel->getUserFlags($bot->getBotUser(),true) & irc_chanuser::MODE_CHANOP) > 0) $found = true;
		if($found == false) {
			for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
				if($channel->userOnChan($bot->getBotUser()) && ($channel->getUserFlags($bot->getBotUser(),true) & irc_chanuser::MODE_CHANOP) > 0) break;
			}
		}
		if($bot == null) return; //no oped bots on the channel - do nothing
		$bot->send("MODE ".$channel->getName()." +l ".($usercount + $dynlimit));
	}
	
	//Bot $bot, IRC_User $user, IRC_Channel $channel, String $reason
	public function part($bot,$user,$channel,$reason) {
		WhoisHandler::getAuth($user,$this,"part_auth",array($bot, $user, $channel, $reason));
		//check if there are 0 users in the channel
		$bots = array();
		$users = false;
		for(list($cuser,$index) = $channel->getUsers(); $cuser != null; list($cuser,$index) = $channel->getUsers($index)) {
			if($cuser->isBot()) {
				$bots[] = $cuser;
			} else {
				$users = true;
				break;
			}
		}
		if(!$users) {
			//TODO: REJOIN
		}
	}
	
	public function part_auth($bot,$user,$channel,$reason) {
		//just update seen
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		$db_user = Database::getUser($user);
		$db_chanuser = ($db_user == null ? null : $db_user->getChannel($db_channel));
		if($db_chanuser != null) $db_chanuser->setLastSeen();
	}
	
	//Bot $bot, IRC_User $user, String $reason
	public function quit($bot,$user,$reason) {
		//just update seen
		if(($db_user = Database::getUser($user)) != null) {
			for($chanuser = $db_user->getChannels(); $chanuser != null; $chanuser = $db_user->getChannels($chanuser)) {
				$chanuser->setLastSeen();
			}
		}
	}
	
	//Bot $bot, IRC_User $user, IRC_Channel $channel, IRC_User $target, String $reason
	public function kick($bot,$user,$channel,$target,$reason) {
		if($target == $bot->getBotUser()) {
			$bot->send("JOIN ".$channel->getName());
		} elseif(!$user->isBot() && !$user->isProtected()) {
			WhoisHandler::getAuths(array($user,$target),$this,"kick_auth",array($bot,$user,$channel,$target,$reason));
		}
	}
	
	public function kick_auth($bot,$user,$channel,$target,$reason) {
		//update seen of the target
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		$uaccess = 0;
		if(($target_user = Database::getUser($target)) != null) {
			$target_chanuser = $target_user->getChannel($db_channel);
			if($target_chanuser != null) {
				$target_chanuser->setLastSeen();
				$uaccess = $target_chanuser->getAccess();
			}
		}
		//check if target was protected
		$user_user = Database::getUser($user);
		$access = ($user_user == null ? 0 : $user_user->getChannelAccess($db_channel));
		if($access < $db_channel->getProtectionMinAccess($uaccess)) {
			//protected
			$bot->send("KICK ".$channel->getName()." ".$user->getNick()." :".lang::output(DEFAULT_LANG,"USER_NICK_PROTECTED",$target->getNick()));
		}
	}
	
	//Bot $bot, IRC_User $user, IRC_Channel $channel, String $modes
	public function mode($bot,$user,$channel,$modes) {
		if($this->checkBotwar($bot,$user,$channel,"mode")) return;
		if($user->isBot() || $user->isProtected()) return;
		WhoisHandler::recheckAll($channel,$this,"mode_auth",array($bot, $user, $channel, $modes)); //we recheck all everytime
	}
	
	public function mode_auth($bot, $from, $chan, $modes) {
		$channel = Database::getChannel($chan);
		if($channel == null) return;
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		$access = ($user == null ? 0 : $user->getChannelAccess($channel));
		$modes = explode(" ",$modes);
		$newmode_set = 0;
		$newmode_params = array();
		$newmode_clr = 0;
		$modelock_set = 0;
		$modelock_params = array();
		$modelock_clr = 0;
		$modelock = explode(" ",$channel->getSetting("modes"));
		$pc = 1;
		$add = true;
		$replys = array();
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
		$add = true;
		$paramcount = 0;
		for($c = 0; $c < strlen($modes[0]); $c++) {
			if($modes[0][$c] == "+") {
				$add = true;
				continue;
			}
			if($modes[0][$c] == "-") {
				$add = false;
				continue;
			}
			$modeflag = irc_cache::getModeFlag($modes[0][$c]);
			$flagtype = irc_cache::getModeType($modes[0][$c]);
			if($modeflag == 0) {
				continue;
			}
			$param = null;
			echo$flagtype;
			if(($flagtype == 3 && $add) || $flagtype == 5 || $flagtype == 1) {
				$paramcount++;
				$param = $modes[$paramcount];
			}
			if($flagtype == 2) {
				$paramcount++;
				if($paramcount >= count($modes)) {
					$paramcount--;
				} else 
					$param = $modes[$paramcount];
			}
			//check modeflag against modelock
			$ml_check = ($add ? $modelock_clr : $modelock_set);
			if(($ml_check & $modeflag) > 0 && $access < $channel->getSetting("enfmodes")) {
				//ERR: modelock
				$bot->send("NOTICE",$from,lang::output($lang,"MODELOCK_MATCH",$modelock[0],$chan->getName()));
				if($add) {
					$newmode_clr |= $modeflag;
					$newmode_set &= ~$modeflag;
					$newmode_params[$modeflag] = $param;
				} else {
					$newmode_set |= $modeflag;
					$newmode_clr &= ~$modeflag;
					$newmode_params[$modeflag] = $param;
				}
				continue;
			}
			if($flagtype == 1) { //ban
				if(!$this->mode_handle_ban($bot,$from,$chan,$channel,$add,$modeflag,$param,$access,&$replys)) {
					if($add) {
						$newmode_clr |= $modeflag;
						$newmode_set &= ~$modeflag;
						$newmode_params[$modeflag] = $param;
					} else {
						$newmode_set |= $modeflag;
						$newmode_clr &= ~$modeflag;
						$newmode_params[$modeflag] = $param;
					}
				}
			} else if($flagtype == 5) { //op, voice
				if(!$this->mode_handle_userflag($bot,$from,$chan,$channel,$add,$modeflag,$param,$access,&$replys)) {
					if($add) {
						$newmode_clr |= $modeflag;
						$newmode_set &= ~$modeflag;
						$newmode_params[$modeflag] = $param;
					} else {
						$newmode_set |= $modeflag;
						$newmode_clr &= ~$modeflag;
						$newmode_params[$modeflag] = $param;
					}
				}
			} else if($flagtype == 4) { //normal modes (check if already set)
				if(($add && ($chan->getModes() & $modeflag) == 0) || (!$add && ($chan->getModes() & $modeflag) > 0)) {
					continue;
				}
			} else {
				continue;
			}
		}
		$modestr = "";
		$modearg = "";
		$modecnt = 0;
		$totalcnt = 0;
		$serverinfo = $bot->getBotServerInfo();
		$maxmodes = $serverinfo['MODES'];
		if(!$maxmodes) $maxmodes = 6;
		if(!is_array($newmode_params)) return;
		foreach($newmode_params as $modeflag => $param) {
			$added = false;
			if(($newmode_set & $modeflag) > 0) {
				$modestr.="+".irc_cache::flagToChanMode($modeflag);
				$added = true;
				$modecnt++;
			} elseif(($newmode_clr & $modeflag) > 0) {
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
	}
	
	private function mode_handle_userflag($bot,$from,$chan,$channel,$add,$modeflag,$param,$access,$replys) {
		$target = irc_cache::getUserByNick($param);
		$user=Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		//check if user is already opped/voiced
		if($target == $bot->getBotUser()) return true;
		$modeflag_char = irc_cache::flagToChanMode($modeflag,true);
		if($modeflag_char == "@") { //op
			$chansetting = "canop";
			$notallowed = "MODE_ACCESS_O";
		} else if($modeflag_char == "+") { //voice
			$chansetting = "canvoice";
			$notallowed = "MODE_ACCESS_V";
		} else
			return false; //other userflags (like +h HALFOP) are NOT supported, yet
		
		if($access < $channel->getSetting($chansetting) && ($user == null || !$user->getGodMode())) {
			if(!array_key_exists($notallowed,$replys)) {
				$replys[$notallowed] = true;
				$bot->send("NOTICE",$from,lang::output($lang,$notallowed,$chan->getName()));
			}
			return false;
		}
		//check for protect
		if(!$add) {
			$uuser=Database::getUser($from);
			if($uuser != null) {
				$uaccess = $uuser->getChannelAccess($channel);
			} else {
				$uaccess = 0;
			}
			if($access < $channel->getProtectionMinAccess($uaccess)) {
				$bot->send("NOTICE",$from,lang::output($lang,"USER_NICK_PROTECTED",$target->getNick()));
				return false;
			}
		}
		return true;
	}
	
	private function mode_handle_ban($bot,$from,$chan,$channel,$add,$modeflag,$param,$access,$replys) {
		$user=Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		if($access < $channel->getSetting("canban") && ($this->user == null || !$this->user->getGodMode())) {
			if(!array_key_exists("MODE_ACCESS_B",$replys)) {
				$replys["MODE_ACCESS_B"] = true;
				$bot->send("NOTICE",$from,lang::output($lang,"MODE_ACCESS_B",$chan->getName()));
			}
			return false;
		}
		$ban = new irc_ban($mask);
		if($add) {
			if(($cban = $chan->getMatchingBan($mask)) != null) {
				$this->textbot->send("NOTICE",$from,lang::output($lang,"BAN_ALREADY",$cban->getmask(),$channel->getName()));
				return false;
			}
			for(list($cuser,$index) = $chan->getUsers(); $cuser != null; list($cuser,$index) = $chan->getUsers($index)) {
				if($ban->match($cuser)) {
					if($cuser->getAuth() != null && $user = Database::getUser($cuser)) {
						$uaccess = $user->getChannelAccess($channel,false);
						$minaccess = $channel->getProtectionMinAccess($uaccess);
						if($access < $minaccess) {
							//PROTECTED!
							$bot->send("NOTICE",$from,lang::output($lang,"BAN_PROTECTED",$cuser->getNick()));
							return false;
						}
					}
				}
			}
		}
		return true;
	}
	
	public function invite($bot,$user,$channel) {
		if(($db_channel = Database::getChannel($channel)) != null) {
			if(Database::isBotOnChannel($bot,$db_channel)) {
				$bot->send("JOIN ".$channel->getName());
			} else {
				//maybe rejoin?
			}
		}
	}
	
	//Bot $bot, IRC_User $user, IRC_Channel $channel, String $text
	public function ctcp($bot,$from,$channel,$text) {
		if($from->isBot() || $from->isProtected()) return;
		$text = explode(" ",$text,2);
		$ctcp = $text[0];
		$text = (count($text) > 1 ? $text[1] : null);
		if($channel == null) {
			switch(strtoupper($ctcp)) {
				case "VERSION":
					$bot->send("NOTICE",$from,"\001VERSION NeonServ v".VERSION." by pk910 (it's NOT a mIRC Bot - they SUCK!!!)\001");
					break;
				case "PING":
					if(is_numeric($text)) $text -= 60*60*1337 + 42; //mIRC really shows  1337hrs 42secs  :D
					$bot->send("NOTICE",$from,"\001PING ".$text."\001");
					break;
				case "FINGER":
					$bot->send("NOTICE",$from,"\001VERSION NeonServ v".VERSION." PHP based IRC Bot by pk910\001");
					break;
				case "TIME":
					$bot->send("NOTICE",$from,"\001TIME ".date("r")."\001");
					break;
			}
		} else {
			//channel ctcp
			if(strtoupper($ctcp) == "ACTION") return; //allow ACTIONS
			$db_channel = Database::getChannel($channel);
			if($db_channel == null) return;
			$user = Database::getUser($from);
			$access = ($user_user == null ? 0 : $user_user->getChannelAccess($db_channel));
			if($access < $db_channel->getSetting("ctcp")) {
				//unautorized channel ctcp
				$reaction=$db_channel->getSetting('ctcpreaction');
				switch ($reaction) {
					case 0:
						//kick only
						break;
					case 1:
						$bot->send("MODE ".$channel->getName()." +b *!*@".Tools::generateUserBanmask($user));
						break;
					case 2:
						$ban = new DB_Ban($db_channel,Tools::generateUserBanmask($user));
						$ban->setReason("disallowed channel CTCP");
						$ban->setOwner($bot->getBotUser()->getNick());
						$ban->setTimeout(300);
						$db_channel->addBan($ban);
						$bot->send("MODE ".$channel->getName()." +b *!*@".Tools::generateUserBanmask($user));
						break;
					case 3:
						$ban = new DB_Ban($db_channel,Tools::generateUserBanmask($user));
						$ban->setReason("disallowed channel CTCP");
						$ban->setOwner($bot->getBotUser()->getNick());
						$ban->setTimeout(3600);
						$db_channel->addBan($ban);
						$bot->send("MODE ".$channel->getName()." +b *!*@".Tools::generateUserBanmask($user));
						break;
				}
				$bot->send("KICK ".$channel->getName()." ".$from->getNick()." :disallowed channel CTCP");
			}
		}
	}
	
	//Bot $bot, IRC_User $user, IRC_Channel $channel, String $text
	public function notice($bot,$from,$channel,$text) {
		if($from == null || $from->isBot() || $from->isProtected()) return;
		if($channel == null) {
			//private notice
		} else {
			//channel notice
			$db_channel = Database::getChannel($channel);
			if($db_channel == null) return;
			$user = Database::getUser($from);
			$access = ($user_user == null ? 0 : $user_user->getChannelAccess($db_channel));
			if($access < $db_channel->getSetting("notice")) {
				//unautorized channel ctcp
				$reaction = $db_channel->getSetting('noticereaction');
				switch ($reaction) {
					case 0:
						//kick only
						break;
					case 1:
						$bot->send("MODE ".$channel->getName()." +b *!*@".Tools::generateUserBanmask($user));
						break;
					case 2:
						$ban = new DB_Ban($db_channel,Tools::generateUserBanmask($user));
						$ban->setReason("disallowed channel notice");
						$ban->setOwner($bot->getBotUser()->getNick());
						$ban->setTimeout(300);
						$db_channel->addBan($ban);
						$bot->send("MODE ".$channel->getName()." +b *!*@".Tools::generateUserBanmask($user));
						break;
					case 3:
						$ban = new DB_Ban($db_channel,Tools::generateUserBanmask($user));
						$ban->setReason("disallowed channel notice");
						$ban->setOwner($bot->getBotUser()->getNick());
						$ban->setTimeout(3600);
						$db_channel->addBan($ban);
						$bot->send("MODE ".$channel->getName()." +b *!*@".Tools::generateUserBanmask($user));
						break;
				}
				$bot->send("KICK ".$channel->getName()." ".$from->getNick()." :disallowed channel notice");
			}
		}
	}
	
	//Bot $bot, IRC_User $user, IRC_Channel $channel, String $oldtopic, String $newtopic
	public function topic($bot,$user,$channel,$oldtopic,$newtopic) {
		if($this->checkBotwar($bot,$user,$channel,"topic")) return;
		if(!$user->isBot() && !$user->isProtected()) {
			WhoisHandler::getAuth($user,$this,"topic_auth",array($bot,$user,$channel,$oldtopic,$newtopic));
		}
	}
	
	public function topic_auth($bot,$user,$channel,$oldtopic,$newtopic) {
		$db_channel = Database::getChannel($channel);
		if($db_channel == null) return;
		$user_user = Database::getUser($user);
		$lang = ($user_user == null ? DEFAULT_LANG : $user_user->getLang());
		$access = ($user_user == null ? 0 : $user_user->getChannelAccess($db_channel));
		if($access < $db_channel->getSetting("changetopic")) {
			//no access to change the topic
			$bot->send("TOPIC ".$channel->getName()." :".$oldtopic);
			$bot->send("NOTICE",$from,lang::output($lang,"IRC_TOPIC_ACCESS",$channel->getName()));
		} elseif($access >= $db_channel->getSetting("topicsnarf")) {
			$db_channel->setSetting("defaulttopic",$newtopic);
		}
	}
	
	private function checkBotwar($bot,$user,$channel,$type) {
		$botwarnode = $channel->getFromCache(__CLASS__ . "_".$type."warnode");
		if($botwarnode != null) {
			$botwarobject = $botwarnode->getObject();
			if(time() - $botwarobject->time <= 2) {
				$found = false;
				foreach($botwarobject->users as $cuser) {
					if($cuser == $user) $found = true;
				}
				if(!$found) $botwarobject->users[] = $user;
				$botwarobject->count++;
				if($botwarobject->count > 5 && count($botwarobject->users) > 1) {
					if(!$botwarobject->noticed) {
						$opponents = array();
						foreach($botwarobject->users as $cuser) {
							//kickban old users
							if($cuser != $bot->getBotuser()) $opponents[] = $cuser;
						}
						$bot->send("NOTICE @".$channel->getName()." :4BOTWAR DETECTED! Please check the channel configuration! ".(defined("ALERT_CHANNEL") ? "a supporter has been informed to help you preventing botwars in the future." : ""));
						if(defined("ALERT_CHANNEL")) {
							$bot->send("PRIVMSG ".ALERT_CHANNEL." :4BOTWAR ALERT: ".$type." change botwar in ".$channel->getName()." detected. (opponents: ".$opponents.") Please join and help them preventing Botwars.");
						}
						$botwarobject->noticed = true;
					}
					return true;
				}
			} else {
				$botwarobject->time = time();
				$botwarobject->botreaction = $user->isBot();
				$botwarobject->noticed = false;
				$botwarobject->count = 1;
				$botwarobject->users = array($user);
				$channel->updateCacheExpire(__CLASS__ . "_".$type."warnode",60); //60 seconds to prevent massive add/deletes
			}
		} else {
			$botwarnode = new NeonServ_BotwarNode();
			$botwarnode->time = time();
			$botwarnode->botreaction = $user->isBot();
			$botwarnode->noticed = false;
			$botwarnode->count = 1;
			$botwarnode->users = array($user);
			$channel->saveToCache(__CLASS__ . "_".$type."warnode",$botwarnode,60); //60 seconds to prevent massive add/deletes
		}
		return false;
	}
	
}

class NeonServ_BotwarNode {
	public $time;
	public $count = 1, $botreaction = false, $noticed = false, $users = array();
	
}

?>