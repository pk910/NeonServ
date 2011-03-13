<?php

class TestBot {
	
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
				modcmd::bind($bot, BIND_CMD, $bind['command'], $this, "loadcmd", $bind['function']." %B %U %C ".$dc." %PC ".CMDManager::getFunctionArgs($bind['function']).$params);
			}
		}
	}
	
	public function loadcmd() {
		$args = func_get_args();
		$offset = 5;
		$bot = $args[1];
		$textbot = $bot;
		$from = $args[2];
		$chan = $args[3];
		$db_chan = $args[4];
		$paramcount = $args[5];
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
		echo "join: ".$user->getNick()." (".$user->getAuth().") on ".$channel->getName()."\n";
		if($user == $bot->getBotUser()) {
			for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
				echo $cuser->getNick()." (".$cuser->getAuth().") is on ".$channel->getName()."\n";
			}
		}
	}
	
}

?>