<?php

class TestBot {
	
	public function addBot($bot) {
		modcmd::bind($bot, BIND_JOIN, null, $this, "join");
		modcmd::bind($bot, BIND_CMD, "test", $this, "test", "%B %U %C %1");
	}
	
	public function join($bot,$user,$channel) {
		echo "join: ".$user->getNick()." (".$user->getAuth().") on ".$channel->getName()."\n";
		if($user == $bot->getBotUser()) {
			for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
				echo $cuser->getNick()." (".$cuser->getAuth().") is on ".$channel->getName()."\n";
			}
		}
	}
	
	public function test($bot,$user,$channel,$arg) {
		$bot->send($channel,"triggered test() with arg = ".$arg);
	}
	
}

?>