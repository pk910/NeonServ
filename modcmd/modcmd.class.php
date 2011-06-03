<?php
require_once("Bind.class.php");
require_once("CMDHeader.class.php");

$bindid = 1;
//         TYPE                PARAMETERS
define("BIND_JOIN",$bindid++);  //Bot $bot, IRC_User $user, IRC_Channel $channel											a user joined a channel
define("BIND_PART",$bindid++);  //Bot $bot, IRC_User $user, IRC_Channel $channel, String $reason							a user left a channel
define("BIND_KICK",$bindid++);  //Bot $bot, IRC_User $user, IRC_Channel $channel, IRC_User $target, String $reason			a user ($user) kicked another user ($target) from a channel
define("BIND_QUIT",$bindid++);  //Bot $bot, IRC_User $user, String $reason													a user disconnected from the network
define("BIND_MODE",$bindid++);  //Bot $bot, IRC_User $user, IRC_Channel $channel, String $modes							a user set a channel mode
define("BIND_TOPIC",$bindid++); //Bot $bot, IRC_User $user, IRC_Channel $channel, String $oldtopic, String $newtopic		a user changed the channel topic
define("BIND_NICK",$bindid++);  //Bot $bot, IRC_User $user, String $oldnick												a user changed it's nick
define("BIND_PUB",$bindid++);   //Bot $bot, IRC_User $user, IRC_Channel $channel, String $command, String[] $parameters	a user sent something to a channel beginning with $command ($typematch used)
define("BIND_PUBM",$bindid++);  //Bot $bot, IRC_User $user, IRC_Channel $channel, String $text								a user sent something to a channel (no other BIND_PUB or BIND_CMD matching)
define("BIND_MSG",$bindid++);   //Bot $bot, IRC_User $user, IRC_Channel $channel, String $command, String[] $parameters	a user sent something to the bot beginning with $command ($typematch used)  $channel is NULL!
define("BIND_MSGM",$bindid++);  //Bot $bot, IRC_User $user, IRC_Channel $channel, String $text								a user sent something to the bot (no other BIND_PUB or BIND_CMD matching)  $channel is NULL!
define("BIND_RAW",$bindid++);   //Bot $bot, IRC_User $user, String[] $tokens												simple raw bind ($typematch used)
define("BIND_INVITE",$bindid++);   //Bot $bot, IRC_User $user, IRC_Channel $channel										a user invited the bot to a channel
define("BIND_CTCP",$bindid++);   //Bot $bot, IRC_User $user, IRC_Channel $channel, String $text							a user sent a ctcp to a channel or to the bot
define("BIND_NOTICE",$bindid++);   //Bot $bot, IRC_User $user, IRC_Channel $channel, String $text							a user sent a notice to a channel or to the bot


//Special bind type for commands (channel trigger and combinations like +#channel or +command #channel gets parsed)
//Note: $channel can be NULL if the command gets passed as an query without a channel name in the command
//there also has to be passed a parameter mask:
//%H = CMDHeader
//%B = Bot $bot
//%U = User $user
//%C = Channel $channel
//%DC = DB_Channel $channel  (Database Object of the channel)
//%1 = parameter 1
//%2 = parameter 2
//...
//%1- = all parameters from parameter 1 to end
//%2- = all parameters from parameter 2 to end
//...
define("BIND_CMD",$bindid++);   //$mask 	a user sent a command $command beginning with the bots channel trigger ($typematch used)
define("BIND_NOCMD",$bindid++);   //$mask  a user sent a command $command beginning with the bots channel trigger ($typematch NOT used)


//bind Flags
define("BINDFLAG_NEEDGOD",0x0001);

class modcmd {
	private static $binds;
	private static $modcmd;
	
	public function modcmd() {
		self::$modcmd = $this;
	}
	
	public static function bind($bot,$type,$typematch,$class,$function,$mask = null,$header = null) {
		if(!method_exists($class,$function)) return;
		$newbind = new Bind($bot,$type,$typematch,$class,$function,$mask,0,$header);
		if(self::$binds == null) {
			self::$binds = $newbind;
			return;
		}
		for($bind = self::$binds; $bind != null; $bind = $bind->nextbind) {
			if($bind->match($bot,$type,$typematch) && $bind->targetclass == $class && $bind->targetfunction == $function) return; //bind already existing!
			if($bind->nextbind == null) {
				$bind->nextbind = $newbind;
				break;
			}
		}
	}
	
	public static function unbind($bot,$type,$typematch,$class,$function) {
		$prevbind = null;
		for($bind = self::$binds; $bind != null; $bind = $bind->nextbind) {
			if($bind->match($bot,$type,$typematch) && $bind->targetclass == $class && $bind->targetfunction == $function) {
				if($prevbind == null)
					self::$binds = $bind->nextbind;
				else
					$prevbind->nextbind = $bind->nextbind;
			} else {
				$prevbind = $bind;
			}
		}
	}
	
	public static function unbindBot($bot) {
		$prevbind = null;
		for($bind = self::$binds; $bind != null; $bind = $bind->nextbind) {
			if($bind->bot == $bot) {
				if($prevbind == null)
					self::$binds = $bind->nextbind;
				else
					$prevbind->nextbind = $bind->nextbind;
			} else {
				$prevbind = $bind;
			}
		}
	}
	
	private static function triggerBind($bot,$type,$params,$typematch = null) {
		for($bind = self::$binds; $bind != null; $bind = $bind->nextbind) {
			if($bind->match($bot,$type,$typematch)) {
				call_user_func_array(array($bind->targetclass,$bind->targetfunction),$params);
			}
		}
	}
	
	public static function fire_join($bot,$user,$channel) {
		self::triggerBind($bot,BIND_JOIN,array($bot,$user,$channel));
	}
	
	public static function fire_part($bot,$user,$channel,$reason) {
		self::triggerBind($bot,BIND_PART,array($bot,$user,$channel,$reason));
	}
	
	public static function fire_kick($bot,$user,$channel,$target,$reason) {
		self::triggerBind($bot,BIND_KICK,array($bot,$user,$channel,$target,$reason));
	}
	
	public static function fire_quit($bot,$user,$reason) {
		self::triggerBind($bot,BIND_QUIT,array($bot,$user,$reason));
	}
	
	public static function fire_mode($bot,$user,$channel,$modes) {
		self::triggerBind($bot,BIND_MODE,array($bot,$user,$channel,$modes));
	}
	
	public static function fire_topic($bot,$user,$channel,$oldtopic,$newtopic) {
		self::triggerBind($bot,BIND_TOPIC,array($bot,$user,$channel,$oldtopic,$newtopic));
	}
	
	public static function fire_nick($bot,$user,$oldnick) {
		self::triggerBind($bot,BIND_NICK,array($bot,$user,$oldnick));
	}
	
	public static function fire_invite($bot,$user,$channel) {
		self::triggerBind($bot,BIND_INVITE,array($bot,$user,$channel));
	}
	
	public static function fire_raw($bot,$from,$tokens) {
		self::triggerBind($bot,BIND_RAW,array($bot,$from,$tokens),$tokens[0]);
	}
	
	public static function fire_ctcp($bot,$from,$channel,$text) {
		self::triggerBind($bot,BIND_CTCP,array($bot,$from,$channel,$text));
	}
	
	public static function fire_notice($bot,$from,$channel,$text) {
		self::triggerBind($bot,BIND_NOTICE,array($bot,$from,$channel,$text));
	}
	
	public static function fire_privmsg($bot,$user,$channel,$text) {
		$foundbind = false;
		$split = explode(" ",$text);
		for($bind = self::$binds; $bind != null; $bind = $bind->nextbind) {
			if($bind->match($bot,($channel == null ? BIND_MSG : BIND_PUB),$split[0])) {
				call_user_func_array(array($bind->targetclass,$bind->targetfunction),array($bot,$user,$channel,$split[0],array_slice($split,1)));
				$foundbind = true;
			}
		}
		$isquery = ($channel == null);
		$checkcmd = $isquery; //check cmd if it's a query. otherwise we have to check the trigger first
		if($channel != null) {
			$trigger = Database::getChannelTrigger($bot,$channel);
			if($trigger != null && strtolower(substr($text,0,strlen($trigger))) == strtolower($trigger)) {
				$checkcmd = true;
				$text = substr($text,strlen($trigger));
				$split = explode(" ",$text);
			}
		}
		if($checkcmd && $text != null) {
			$cutsplit = array();
			for($i=0;$i<count($split);$i++) {
				if($split[$i] != "") $cutsplit[] = $split[$i];
			}
			$foundchan = false;
			if($cutsplit[0][0] == "#") {
				$channel = IRC_Cache::getChannel($cutsplit[0]);
				$foundchan = true;
				$command = $cutsplit[1];
				$offset = 1;
			}
			if(!$foundchan && count($cutsplit) > 1 && $cutsplit[1][0] == "#") {
				$channel = IRC_Cache::getChannel($cutsplit[1]);
				$foundchan = true;
				$command = $cutsplit[0];
				$offset = 1;
			}
			if(!$foundchan) {
				$offset = 0;
				$command = $cutsplit[0];
			}
			if($command != null) {
				for($bind = self::$binds; $bind != null; $bind = $bind->nextbind) {
					if($bind->match($bot,BIND_CMD,$command)) {
						$foundbind = true;
						WhoisHandler::getAuth($user,self::$modcmd,"fire_privmsg_auth",array($bot,$user,$channel,$isquery,$split,false));
						break;
					}
				}
				if(!$foundbind) {
					for($bind = self::$binds; $bind != null; $bind = $bind->nextbind) {
						if($bind->match($bot,BIND_NOCMD,null)) {
							$foundbind = true;
							self::$modcmd->fire_privmsg_auth($bot,$user,$channel,$isquery,$split,true,null);
							break;
						}
					}
				}
			}
		}
		if(!$foundbind) {
				self::triggerBind($bot,($channel == null ? BIND_MSGM : BIND_PUBM),array($bot,$user,$channel,$text));
		}
	}
	
	public function fire_privmsg_auth($bot,$user,$channel,$isquery,$split,$nocmd,$whois) {
		$cutsplit = array();
		for($i=0;$i<count($split);$i++) {
			if($split[$i] != "") $cutsplit[] = $split[$i];
		}
		if($channel && !$isquery && ($db_channel = Database::getChannel($channel))) {
			$pubcmd = $db_channel->getSetting("pubcmd");
			if($pubcmd > 0) {
				$db_user = Database::getUser($user);
				$access = ($db_user == null ? 0 : $db_user->getChannelAccess($db_channel));
				if($access < $pubcmd) {
					$lang = ($db_user == null ? DEFAULT_LANG : $db_user->getLang());
					$bot->send("NOTICE",$user,lang::output($lang,"PUBCMD",$channel->getName()));
					return;
				}
			}
		}
		$foundchan = false;
		if($cutsplit[0][0] == "#") {
			$channel = IRC_Cache::getChannel($cutsplit[0],true);
			$foundchan = true;
			$command = $cutsplit[1];
			$offset = 1;
		}
		if(!$foundchan && count($cutsplit) > 1 && $cutsplit[1][0] == "#") {
			$channel = IRC_Cache::getChannel($cutsplit[1],true);
			$foundchan = true;
			$command = $cutsplit[0];
			$offset = 1;
		}
		if(!$foundchan) {
			$offset = 0;
			$command = $cutsplit[0];
		}
		if($channel != null) {
			$notjoined = !$channel->userOnChan($user);
			if($notjoined) {
				$db_channel = Database::getChannel($channel);
				if($db_channel) {
					$db_user = Database::getUser($user);
					$access = ($db_user == null ? 0 : $db_user->getChannelAccess($db_channel));
					if($access > 0) $notjoined = false;
				}
			}
			if($notjoined) {
				if(!isset($db_user)) $db_user = Database::getUser($user);
				$lang = ($db_user == null ? DEFAULT_LANG : $db_user->getLang());
				$bot->send("NOTICE",$user,lang::output($lang,"CMD_NOT_JOINED",$channel->getName()));
			}
		}
		for($bind = self::$binds; $bind != null; $bind = $bind->nextbind) {
			if($bind->match($bot,($nocmd ? BIND_NOCMD : BIND_CMD),($nocmd ? null : $command))) {
				$params = array();
				$paramcount = count($cutsplit)-$offset-1;
				$mask = explode(" ",$bind->mask);
				for($i=0;$i<count($mask);$i++) {
					if($mask[$i][0] != "%") {
						$paramcount++;
						$params[] = $mask[$i];
						continue;
					}
					if($mask[$i] == "%H") {
						$header = $bind->header;
						if($header == null) {
							$header = new CMDHeader();
						}
						$header->bot = $bot;
						$header->from = $user;
						$header->chan = $channel;
						$header->command = $command;
						$header->allparams = implode(" ",array_slice($split,$offset + 1));
						$header->allcutparams = array_slice($cutsplit,$offset + 1);
						$params[] = $header;
					}
					if($mask[$i] == "%CMD")
						$params[] = $command;
					if($mask[$i] == "%B")
						$params[] = $bot;
					if($mask[$i] == "%U")
						$params[] = $user;
					if($mask[$i] == "%C")
						$params[] = $channel;
					if($mask[$i] == "%PC") {
						$params[] = &$paramcount;
					}
					if($mask[$i] == "%DC") {
						$params[] = ($channel == null ? null : (($db_channel = Database::getChannel($channel)) != null ? (Database::isBotOnChannel($bot,$db_channel,true) ? $db_channel : null) : null));
					}
					if(is_numeric(substr($mask[$i],1)))
						$params[] = (($offset + substr($mask[$i],1)) <= count($cutsplit)-1 ? $cutsplit[$offset + substr($mask[$i],1)] : null);
					if(is_numeric(substr($mask[$i],1,-1)) && $mask[$i][strlen($mask[$i])-1] == "-") {
						$splitpos = 0;
						$cutsplitpos = 0;
						while($splitpos < count($split)) {	//we have to cut leading spaces again because we want to allow doubled spaces in strings (e.g. topic)
							if($split[$splitpos] != "") $cutsplitpos++;
							$splitpos++;
							if($cutsplitpos == $offset + substr($mask[$i],1,-1)) break;
						}
						$params[] = (count($split) > $splitpos ? implode(" ",array_slice($split,$splitpos)) : null);
					}
				}
				unset($paramcount);
				call_user_func_array(array($bind->targetclass,$bind->targetfunction),$params);
			}
		}
	}
	
}

?>