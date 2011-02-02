<?php

class TestBot {
	
	public function addBot($bot) {
		modcmd::bind($bot, BIND_JOIN, null, $this, "join");
		$binds = Database::loadBotBinds($bot);
		foreach($binds as $bind) {
			echo$bind['function']."\n";
			if(CMDManager::functionExists($bind['function'])) {
				modcmd::bind($bot, BIND_CMD, $bind['command'], $this, "loadcmd", $bind['function']." ".CMDManager::getFunctionArgs($bind['function']));
			}
		}
	}
	
	public function loadcmd() {
		$args = func_get_args();
		echo$args[0]."\n";
		if(($func = CMDManager::getInstance($args[0])) == null) return;
		call_user_func_array(array($func,"run_".$args[0]),array_slice($args,1));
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