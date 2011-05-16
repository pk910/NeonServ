<?php

class DummyServ {
	private $textbot;
	private $bots = array();
	
	public function NeonServ($id) {
		//constructor
		//we can add other bots using this class here
		$bots = Database::getBots($id);
		foreach($bots as $settings) {
			BotHandler::addBot($settings,$this);
		}
	}
	
	public function addBot($bot) {
		$this->bots[] = $bot;
		modcmd::bind($bot, BIND_KICK, null, $this, "kick");
		modcmd::bind($bot, BIND_INVITE, null, $this, "invite");
		modcmd::bind($bot, BIND_CTCP, null, $this, "ctcp");
	}
	
	//Bot $bot, IRC_User $user, IRC_Channel $channel, IRC_User $target, String $reason
	public function kick($bot,$user,$channel,$target,$reason) {
		if($target == $bot->getBotUser()) {
			$bot->send("JOIN ".$channel->getName());
		}
	}
	
	public function invite($bot,$user,$channel) {
		foreach(Database::getBotChannels($bot) as $chan) {
			if(strtolower($channel->getName()) == strtolower($chan[0])) {
				$bot->send("JOIN ".$channel->getName());
				return;
			}
		}
	}
	
	//Bot $bot, IRC_User $user, IRC_Channel $channel, String $text
	public function ctcp($bot,$from,$channel,$text) {
		if($from->isBot()) return;
		$text = explode(" ",$text,2);
		$ctcp = $text[0];
		$text = (count($text) > 1 ? $text[1] : null);
		if($channel == null) {
			switch(strtoupper($ctcp)) {
				case "VERSION":
					$bot->send("NOTICE",$from,"\001VERSION J4k3 version of another top secret organisation\001");
					break;
				case "PING":
					$bot->send("NOTICE",$from,"\001PING pong!\001");
					break;
				case "FINGER":
					$bot->send("NOTICE",$from,"\001FINGER blub? :D\001");
					break;
				case "TIME":
					$bot->send("NOTICE",$from,"\001TIME now\001");
					break;
			}
		}
	}
	
}

?>