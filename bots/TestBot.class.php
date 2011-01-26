<?php

class TestBot() {
	
	public function addBot($bot) {
		modcmd::bind($bot, BIND_JOIN, null, $this, "join");
	}
	
	public function join($bot,$user,$channel) {
		echo "join: ".$user->getNick()." (".$user->getAuth().") on ".$channel->getName()."\n";
		if($user == $this->botUser) {
			for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
				echo $cuser->getNick()." (".$cuser->getAuth().") is on ".$channel->getName()."\n";
			}
		}
	}
	
}

?>