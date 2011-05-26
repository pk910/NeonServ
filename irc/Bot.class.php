<?php
require_once("Client.class.php");

class Bot {
	public $nextbot;
	private $socket;
	private $lastConnect;
	private $lastRecv;
	private $settings;
	private $botUser;
	private $botclass;
	private $serverinfo;
	private $connected;
	
	public function init($settings,$useclass = false) {
		$this->socket = new Client();
		$this->lastConnect = 0;
		$this->settings = $settings;
		if(!$useclass) {
			$useclass = $settings['botclass'];
			if(!class_exists($useclass)) {
				if(!HIPHOP_BUILD) {
					require_once("bots/".$useclass.".class.php");
				} else {
					return; //HipHop build
				}
			}
			$useclass = new $useclass($settings['id']);
		}
		if(method_exists($useclass,"addBot"))
			$useclass->addBot($this);
		$this->botclass = $useclass; //just a reference to store this object in the memory
	}
	
	public function close() {
		if(method_exists($this->botclass,"delBot")) {
			$this->botclass->delBot($this);
		}
		$this->send("QUIT :Bye :D");
		IRC_Cache::delBot($this->botUser);
		$this->botUser = null;
	}
	
	public function getBotUser() {
		return $this->botUser;
	}
	
	public function getBotClass() {
		return $this->botclass;
	}
	
	public function getBotSettings() {
		return $this->settings;
	}
	
	public function getBotID() {
		return $this->settings['id'];
	}
	
	public function getBotTraffic() {
		return $this->socket->getTraffic();
	}
	
	public function getBotServerInfo() {
		return $this->serverinfo;
	}
	
	public function getBotBindID() {
		if($this->settings['bindFrom']) {
			return $this->settings['bindFrom'];
		} else {
			return $this->settings['id'];
		}
	}
	
	public function send() {
		$args = func_get_args();
		if(count($args) > 1) {
			if(is_a($args[0],"IRC_Channel"))
				$this->socket->send("PRIVMSG ".$args[0]->getName()." :".$args[1]);
			else if(is_a($args[0],"IRC_User"))
				$this->socket->send("PRIVMSG ".$args[0]->getNick()." :".$args[1]);
			else if(is_string($args[0]) && strtoupper($args[0]) == "NOTICE") {
				if(is_a($args[1],"IRC_Channel"))
					$this->socket->send("NOTICE ".$args[1]->getName()." :".$args[2]);
				else if(is_a($args[1],"IRC_User"))
					$this->socket->send("NOTICE ".$args[1]->getNick()." :".$args[2]);
			}
		} else
			$this->socket->send($args[0]);
	}
	
	public function loop() {
		$noWait = false;
		if($this->socket->connected()) {
			$recv = $this->socket->recv();
			if($recv != null) {
				$this->lastRecv = time();
				foreach(explode("\n",$recv) as $line) {
					$this->parseLine($line);
				}
				$noWait = true;
			}
			if(time() - $this->lastRecv > 90 && time() - $this->lastConnect > 60) {
				$this->lastRecv = time();
				$this->socket->send("PING ".time());
			}
		} else {
			if($this->botUser != null) {
				IRC_Cache::delBot($this->botUser);
				$this->botUser = null;
			}
			if($this->lastConnect + 60 < time()) {
				$this->lastConnect = time();
				$this->socket->connect($this->settings);
				if($this->socket->connected()) {
					if($this->settings['pass'] != "")
						$this->socket->send("PASS ".$this->settings['pass']);
					$this->socket->send("USER ".$this->settings['ident']." \"\" \"\" :".$this->settings['realname']);
					$this->socket->send("NICK ".$this->settings['nick']);
					$this->connected = false;
				}
			}
		}
		if($this->nextbot != null) {
			return $noWait || $this->nextbot->loop();
		}
		return $noWait;
	}
	
	public function shutdown() {
		if($this->nextbot != null) {
			$this->nextbot->shutdown();
		}
		$this->close();
	}
	
	function getTokens($line) {
		$b=0;
		$l=false;
		$tokens=array();
		$tokens[0]="";
		for($i=0;$i<strlen($line);$i++) {
			if($line[$i] == ":" && $l) {
				$all=substr($line,$i+1);
				$tokens[$b].=$all;
				break;
			} elseif($line[$i] == " ") {
				$b++;
				$tokens[$b]="";
				$l=true;
			} else {
				$tokens[$b].=$line[$i];
				$l=false;
			}
		}
		return $tokens;
	}
	
	private function firstBotOnChannel($chan) {
		//only handle this event if we're the first bot on this channel
		if(($channel = IRC_Cache::getChannel($chan)) != null) {
			$handle = true;
			for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
				if($bot->getBotUser() != null && $bot->getBotUser()->isOnChannel($channel)) {
					if($bot != $this) $handle = false;
					break;
				}
			}
			if(!$handle) return false;
		}
		return true;
	}
	
	private function parseLine($line) {
		$tokens = $this->getTokens($line);
		if($tokens[0] == null) return;
		$offset = 0;
		$from = null;
		if($tokens[0][0] == ':') {
			$from = IRC_Cache::getUserByMask(substr($tokens[0],1));
			$offset = 1;
		}
		switch (strtoupper($tokens[$offset])) {
		case "PING":
			$this->socket->send("PONG ".$tokens[$offset+1]);
			break;
		case "001":
			if($this->settings['automodes'] != "") {
				$this->socket->send("MODE ".$tokens[$offset+1]." ".$this->settings['automodes']);
			}
			if(!$this->connected) {
				$this->botUser = IRC_Cache::newUser($tokens[$offset+1], $this->settings['ident'], null);
				IRC_Cache::addBot($this->botUser);
				$this->connected = true;
			}
			$channels = Database::getBotChannels($this);
			$joinstr = "";
			$keyjoinstr = "";
			$keystr = " ";
			foreach($channels as $channel) {
				if($channel[1] == "") {
					if(strlen($joinstr)+6+strlen($channel[0]) >= 511) {
						$this->socket->send("JOIN ".$joinstr);
						$joinstr = "";
					}
					if($joinstr != "") $joinstr.=",";
					$joinstr.=$channel[0];
				} else {
					if(strlen($keyjoinstr)+7+strlen($channel[0])+strlen($channel[1]) >= 511) {
						$this->socket->send("JOIN ".$keyjoinstr.$keystr);
						$keyjoinstr = "";
						$keystr = "";
					}
					if($keyjoinstr != "") $keyjoinstr.=",";
					if($keystr != " ") $keystr.=",";
					$keyjoinstr.=$channel[0];
					$keystr.=$channel[1];
				}
			}
			if($joinstr != "") {
				$this->socket->send("JOIN ".$joinstr);
			}
			if($keyjoinstr != "") {
				$this->socket->send("JOIN ".$keyjoinstr.$keystr);
			}
			$this->serverinfo = array("HOST" => $from->getHost());
			break;
		case "005":
			for($i = $offset+2;$i<count($tokens)-1;$i++) {
				$setting = explode("=",$tokens[$i],2);
				switch($setting[0]) {
					case "CHANMODES":
						irc_cache::setValidChanModes($setting[1]);
						break;
					case "PREFIX":
						irc_cache::setValidChanFlags($setting[1]);
						break;
				}
				$this->serverinfo[$setting[0]] = (count($setting)>1 ? $setting[1] : true);
			}
			break;
		case "JOIN":
			if(!$this->firstBotOnChannel($tokens[$offset+1])) break;
			CacheMultiplexer::join($from,$tokens[$offset+1],($from == $this->botUser));
			break;
		case "PART":
			if(!$this->firstBotOnChannel($tokens[$offset+1])) break;
			CacheMultiplexer::part($from,$tokens[$offset+1],$tokens[count($tokens)-1],($from == $this->botUser));
			break;
		case "KICK":
			if(!$this->firstBotOnChannel($tokens[$offset+1])) break;
			$target = IRC_Cache::getUserByNick($tokens[$offset+2]);
			CacheMultiplexer::kick($from,$tokens[$offset+1],$target,$tokens[$offset+3],($target == $this->botUser));
			break;
		case "QUIT":
			CacheMultiplexer::quit($from,$tokens[$offset+1],($from == $this->botUser));
			break;
		case "MODE":
			if(!$this->firstBotOnChannel($tokens[$offset+1])) break;
			if($tokens[$offset+1][0] == "#") {
				$channel = IRC_Cache::getChannel($tokens[$offset+1]);
				$wasop = ($channel != null && $channel->getUserFlags($this->botUser,true) & irc_chanuser::MODE_CHANOP);
				CacheMultiplexer::mode($from,$tokens[$offset+1],implode(" ",array_slice($tokens,3)));
				if($channel != null && !$wasop && ($channel->getUserFlags($this->botUser,true) & irc_chanuser::MODE_CHANOP)) {
					//user got oped
					$this->send("MODE ".$tokens[$offset+1]); //request modes again
				}
			}
			break;
		case "NICK":
			if(!$this->connected){
				$from->setNick($tokens[$offset+1]);
				$this->botUser = $from;
				IRC_Cache::addBot($this->botUser);
				$this->connected = true;
				break;
			}
			CacheMultiplexer::nick($from,$tokens[$offset+1]);
			break;
		case "TOPIC":
			if(!$this->firstBotOnChannel($tokens[$offset+1])) break;
			CacheMultiplexer::topic($from,$tokens[$offset+1],$tokens[$offset+2]);
			break;
		case "PRIVMSG":
			if($tokens[$offset+1][0] == "#")
				$channel = IRC_Cache::getChannel($tokens[$offset+1]);
			else
				$channel = null;
			if($tokens[$offset+2][0] == "\001") {
				//CTCP
				if($tokens[$offset+2][strlen($tokens[$offset+2])-1] == "\001")
					$tokens[$offset+2] = substr($tokens[$offset+2],1,-1);
				modcmd::fire_ctcp($this,$from,$channel,$tokens[$offset+2]);
			} else {
				modcmd::fire_privmsg($this,$from,$channel,$tokens[$offset+2]);
			}
			break;
		case "INVITE":
			$channel = IRC_Cache::getChannel($tokens[$offset+2]);
			modcmd::fire_invite($this,$from,$channel);
			break;
		case "NOTICE":
			if($from && strtolower($from->getNick()) == "authserv") {
				WhoisHandler::recvAuthServNotice($tokens[$offset+2]);
			} else {
				$channel = IRC_Cache::getChannel($tokens[$offset+2]);
				modcmd::fire_notice($this,$from,$channel,$tokens[$offset+2]);
			}
			break;
		case "401": //No such nick
			if(strtolower($tokens[$offset+2]) == "authserv") {
				WhoisHandler::recv401();
			}
			break;
		case "332":
			$channel = IRC_Cache::getChannel($tokens[$offset+2]);
			$channel->setTopic($tokens[$offset+3]);
			break;
		case "315":
			WhoisHandler::recv315($tokens);
			break;
		case "354":
			WhoisHandler::recv354($tokens);
			break;
		case "433": //Nick in use
			$this->socket->send("NICK ".$tokens[$offset+2]."_");
			break;
		case "367":
			irc_cache::recv367($tokens[$offset+2],$tokens[$offset+3]);
			break;
		case "324":
			$modes = array_slice($tokens,$offset+3);
			irc_cache::mode324($tokens[$offset+2],implode(" ",$modes));
			break;
		case "396":
			$this->botUser->setHost($tokens[$offset+2]);
			break;
		default:
			modcmd::fire_raw($this,$from,array_slice($tokens,$offset));
		}
	}
	
	public function join($user, $channel) {
		modcmd::fire_join($this,$user,$channel);
	}
	
	public function part($user, $channel, $reason) {
		modcmd::fire_part($this,$user,$channel,$reason);
	}
	
	public function kick($user, $channel, $target, $reason) {
		modcmd::fire_kick($this,$user,$channel,$target,$reason);
	}
	
	public function mode($user, $channel, $modes) {
		modcmd::fire_mode($this,$user,$channel,$modes);
	}
	
	public function topic($user, $channel, $oldtopic, $newtopic) {
		modcmd::fire_topic($this,$user,$channel,$oldtopic,$newtopic);
	}
	
	public function quit($user, $reason) {
		modcmd::fire_quit($this,$user,$reason);
	}
	
	public function nick($user, $oldnick) {
		modcmd::fire_nick($this,$user,$oldnick);
	}
}

?>
