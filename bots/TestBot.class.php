<?php

class TestBot {
	private $textbot;
	
	public function addBot($bot) {
		modcmd::bind($bot, BIND_JOIN, null, $this, "join");
		$binds = Database::loadBotBinds($bot);
		foreach($binds as $bind) {
			if(CMDManager::functionExists($bind['function'])) {
				if(CMDManager::getFunctionFlags($bind['function']) & CMDFLAG_DATABASECHAN) $dc = "%DC"; else $dc = "null";
				if($bind['parameters'] != "") {
					$params = " ".$bind['parameters'];
				} elseif(CMDManager::getFunctionDefaultArgs($bind['function']) != "") {
					$params = " ".CMDManager::getFunctionDefaultArgs($bind['function']);
				} else {
					$params = "";
				}
				modcmd::bind($bot, BIND_CMD, $bind['command'], $this, "loadcmd", $bind['function']." ".$bind['command']." %B %U %C ".$dc." %PC ".$bind['global_access']." ".$bind['flags']." ".CMDManager::getFunctionArgs($bind['function']).$params);
			}
		}
	}
	
	public function loadcmd() {
		$args = func_get_args();
		$offset = 8;
		$command = $args[1];
		$bot = $args[2];
		$textbot = ($this->textbot ? $this->textbot : $bot);
		$from = $args[3];
		$chan = $args[4];
		$db_chan = $args[5];
		$paramcount = $args[6];
		$global_access = $args[7];
		$bind_flags = $args[8];
		$flags = CMDManager::getFunctionFlags($args[0]);
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		if(($flags & CMDFLAG_VALIDCHAN) && $chan == null) {
			$textbot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
			return;
		}
		if(($flags & CMDFLAG_DATABASECHAN) && $db_chan == null) {
			$textbot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
			return;
		}
		if(($flags & CMDFLAG_VALIDAUTH) && $from->getAuth() == null) {
			$textbot->send("NOTICE",$from,lang::output($lang,"CMD_AUTH"));
			return;
		}
		$minparams = CMDManager::getFunctionMinArgs($args[0]);
		if($paramcount < $minparams) {
			$textbot->send("NOTICE",$from,lang::output($lang,"LESS_PARAMCOUNT"));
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
		if(($func = CMDManager::getInstance($args[0])) == null) return;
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
		call_user_func_array(array($func,"run_".$args[0]),array_slice($args,$offset+1));
	}
	
	public function join($bot,$user,$channel) {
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
		$usercount = 0;
		for($user = $channel->getUsers(); $user != null; $user = $channel->getUsers($user)) {
			$usercount++;
		}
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
		$greeting = str_replace("\$A",($db_chanuser != null ? $db_chanuser->getAccess() : 0),$greeting);
		$greeting = str_replace("\$B",$bot->getBotUser()->getNick(),$greeting);
		$greeting = str_replace("\$D",strftime("d.%m.%Y"),$greeting);
		$greeting = str_replace("\$N",$user->getNick(),$greeting);
		$greeting = str_replace("\$H",$user->getIdent()."@".$user->getHost(),$greeting);
		$greeting = str_replace("\$U",$user->getAuth(),$greeting);
		$greeting = str_replace("\$T",strftime("%H:%M:%S"),$greeting);
		$textbot->send("NOTICE",$user,"[".$channel->getName()."] ".$greeting);
		//[END] greeting
		//TODO: dynlimit
		//op/voice
		$access = ($db_chanuser != null ? $db_chanuser->getAccess() : 0);
		if($access >= $db_channel->getSetting("getop")) {
			$bot->send("MODE ".$channel->getName()." +o".(VOICEANDOP ? "v" : "")." ".$user->getNick().(VOICEANDOP ? " ".$user->getNick() : ""));
		} elseif($access >= $db_channel->getSetting("getvoice")) {
			$bot->send("MODE ".$channel->getName()." +v ".$user->getNick());
		}
		//[END] op/voice
		//TODO: continue
	}
	
}

?>