<?php
require_once("Client.class.php"); //TODO!

class Bot {
	public $nextbot;
	private $socket;
	private $lastConnect;
	private $settings;
	private $botUser;
	
	public function __construct($settings) {
		$this->socket = new Client();
		$this->lastConnect = 0;
		$this->settings = $settings;
	}
	
	public function getBotUser() {
		return $this->botUser;
	}
	
	public function getBotSettings() {
		return $this->settings;
	}
	
	public function send($line) {
		$this->socket->send($line);
	}
	
	public function loop() {
		$noWait = false;
		if($this->socket->connected()) {
			$recv = $this->socket->recv();
			if($recv != null) {
				$this->parseLine($recv);
				$noWait = true;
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
					$this->socket->send("USER ".$this->settings['ident']." \"\" \"\" :".$this->settings['realname']);
					$this->socket->send("NICK ".$this->settings['nick']);
				}
			}
		}
		if($this->nextbot != null) {
			return $noWait || $this->nextbot->loop();
		}
		return $noWait;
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
	
	private function parseLine($line) {
		$tokens = $this->getTokens($line);
		if($tokens[0] == null) return;
		$offset = 0;
		if($tokens[0][0] == ':') {
			$from = IRC_Cache::getUserByMask(substr($tokens[0],1));
			$offset = 1;
		}
		switch (strtoupper($tokens[$offset])) {
		case "PING":
			$this->socket->send("PONG ".$tokens[$offset+1]);
			break;
		case "001":
			$this->botUser = IRC_Cache::newUser($this->settings['nick'], $this->settings['ident'], null);
			IRC_Cache::addBot($this->botUser);
			$this->send("JOIN #pktest");
			break;
		case "JOIN":
			CacheMultiplexer::join($from,$tokens[$offset+1],($from == $this->botUser));
			break;
		case "PART":
			CacheMultiplexer::part($from,$tokens[$offset+1],$tokens[count($tokens)-1],($from == $this->botUser));
			break;
		case "KICK":
			$target = IRC_Cache::getUserByNick($tokens[$offset+2]);
			CacheMultiplexer::kick($from,$tokens[$offset+1],$target,$tokens[$offset+3],($from == $this->botUser));
			break;
		case "QUIT":
			CacheMultiplexer::quit($from,$tokens[$offset+1],($from == $this->botUser));
			break;
		case "PRIVMSG":
			//TODO
			break;
		case "315":
			WhoisHandler::recv315($tokens);
			break;
		case "354":
			WhoisHandler::recv354($tokens);
			break;
		
		}
		
	}
	
	public function join($user, $channel) {
		echo "join: ".$user->getNick()." (".$user->getAuth().") on ".$channel->getName()."\n";
		if($user == $this->botUser) {
			for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
				echo $cuser->getNick()." (".$cuser->getAuth().") is on ".$channel->getName()."\n";
			}
		}
	}
	
	public function part($user, $channel, $reason) {
		echo "part: ".$user->getNick()." (".$user->getAuth().") from ".$channel->getName()."  ".$reason."\n";
		for($cuser = $channel->getUsers(); $cuser != null; $cuser = $channel->getUsers($cuser)) {
			echo $cuser->getNick()." (".$cuser->getAuth().") is on ".$channel->getName()."\n";
		}
	}
	
	public function kick($user, $channel, $target, $reason) {
		
	}
	
	public function quit($user, $reason) {
		echo "quit: ".$user->getNick()." (".$user->getAuth().")  ".$reason."\n";
	}
}

?>