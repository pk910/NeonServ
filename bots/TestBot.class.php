<?php

class TestBot {
	
	public function addBot($bot) {
		modcmd::bind($bot, BIND_JOIN, null, $this, "join");
		$binds = Database::loadBotBinds($bot);
		foreach($binds as $bind) {
			if(CMDManager::functionExists($bind['function'])) {
				if(CMDManager::getFunctionFlags($bind['function']) & CMDFLAG_DATABASECHAN) $dc = "%DC"; else $dc = "null";
				modcmd::bind($bot, BIND_CMD, $bind['command'], $this, "loadcmd", $bind['function']." %B %U %C ".$dc." ".CMDManager::getFunctionArgs($bind['function']));
			}
		}
	}
	
	public function loadcmd() {
		$args = func_get_args();
		$offset = 4;
		$bot = $args[1];
		$from = $args[2];
		$chan = $args[3];
		$db_chan = $args[4];
		$flags = CMDManager::getFunctionFlags($args[0]);
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		if(($flags & CMDFLAG_VALIDCHAN) && $chan == null) {
			$bot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
			return;
		}
		if(($flags & CMDFLAG_DATABASECHAN) && $db_chan == null) {
			$bot->send("NOTICE",$from,lang::output($lang,"CMD_CHANNEL"));
			return;
		}
		if(($flags & CMDFLAG_VALIDAUTH) && $from->getAuth() == null) {
			$bot->send("NOTICE",$from,lang::output($lang,"CMD_AUTH"));
			return;
		}
		$minparams = CMDManager::getFunctionMinArgs($args[0]);
		$haveparams = 0;
		for($i = $offset+1; $i < count($args); $i++) {
			if($args[$i] != null) $haveparams++;
		}
		if($haveparams < $minparams) {
			$bot->send("NOTICE",$from,lang::output($lang,"LESS_PARAMCOUNT"));
			return;
		}
		if(($func = CMDManager::getInstance($args[0])) == null) return;
		call_user_func_array(array($func,"run_".$args[0]),array_slice($args,$offset+1));
	}
	
	public function join($bot,$user,$channel) {
		echo "join: ".$user->getNick()." (".$user->getAuth().") on ".$channel->getName()."\n";
		if($user == $bot->getBotUser()) {
			for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
				echo $cuser->getNick()." (".$cuser->getAuth().") is on ".$channel->getName()."\n";
			}
		}
	}
	
}

?>