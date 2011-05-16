<?php

class IRC_User {
	private $nick,$user,$host,$auth;
	const FLAG_BOT = 0x0001;
	const FLAG_REGISTERING = 0x0002;
	const FLAG_PROTECTED = 0x0004;
	private $flags;
	private $channels = array();
	
	public function IRC_User($nick, $user, $host) {
		$this->nick = $nick;
		$this->user = $user;
		$this->host = $host;
		if(in_array($nick,explode(" ",PROTECTED_USERS)))
			$this->setProtected();
	}
	
	public function getNick() {
		return $this->nick;
	}
	
	public function setNick($nick) {
		if(strtolower($this->nick) == strtolower($nick)) return;
		irc_cache::changenick($this->nick,$nick);
		foreach($this->channels as $channel) {
			$channel->getChannel()->changeUserNick($this->nick,$nick);
		}
		$this->nick = $nick;
	}
	
	public function setBot($isBot) {
		if($isBot) {
			$this->flags |= self::FLAG_BOT;
		} else {
			$this->flags &= ~self::FLAG_BOT;
		}
	}
	
	public function isBot() {
		return (($this->flags & self::FLAG_BOT) > 0);
	}
	
	public function isProtected() {
		return (($this->flags & self::FLAG_PROTECTED) > 0);
	}
	
	private function setProtected() {
		$this->flags |= self::FLAG_PROTECTED;
	}
	
	public function setRegistering() {
		$this->flags |= self::FLAG_REGISTERING;
	}
	
	public function clrRegistering() {
		$this->flags &= ~self::FLAG_REGISTERING;
	}
	
	public function isRegistering() {
		return (($this->flags & self::FLAG_REGISTERING) > 0);
	}
	
	public function register($host) {
		$exp1 = explode(".",$this->host);
		if(strlen($exp1[count($exp1)-1]) > 4) {
			$oldauth = $exp1[0];
			$exp2 = explode(".",$host);
			if(strlen($exp2[count($exp2)-1]) > 4) {
				$newauth = $exp2[0];
				Database::changeAuth($oldauth,$newauth);
			}
		}
		$this->host = $host;
	}
	
	public function setIdent($ident) {
		$this->user = $ident;
	}
	
	public function getIdent() {
		return $this->user;
	}
	
	public function setHost($host) {
		$this->host = $host;
	}
	
	public function getHost() {
		return $this->host;
	}
	
	public function setAuth($auth,$force = false) {
		if($auth == "*" || $auth == "0") return;
		if($this->auth != null && !$force) return; //don't allow to change Auth if it is already set! (maybe we want to fake the authname of a user  e.g. when someone changed it's auth)
		$this->auth = $auth;
		if(in_array("*".$auth,explode(" ",PROTECTED_USERS)))
			$this->setProtected();
	}
	
	public function getAuth() {
		return $this->auth;
	}
	
	public function addChannel($channel) {
		if(!is_a($channel,"IRC_ChanUser")) return;
		$this->channels[strtolower($channel->getChannel()->getName())] = $channel;
	}
	
	public function delChannel($channel) {
		if(!is_a($channel,"IRC_Channel")) return;
		if(array_key_exists(strtolower($channel->getName()),$this->channels))
			unset($this->channels[strtolower($channel->getName())]);
	}
	
	public function isOnChannel($channel) {
		if(!is_a($channel,"IRC_Channel")) return;
		return array_key_exists(strtolower($channel->getName()),$this->channels);
	}
	
	public function getChannels($lastindex = false) {
		$f = false;
		$nextindex = null;
		$currentindex = null;
		foreach($this->channels as $index => $chanuser) {
			if($f == true) {
				$nextindex = $index;
				break;
			}
			if($lastindex === false) $f = true;
			elseif($index == $lastindex) $f = true;
			if($f) {
				$currentindex = $index;
			}
		}
		return array(($currentindex == null ? null : $this->channels[$currentindex]->getChannel()) ,$nextindex);
	}
	
	public function getChannelsArray() {
		$return = array();
		foreach($this->channels as $index => $chanuser) {
			$return[] = $chanuser->getChannel();
		}
		return $return;
	}
	
	public function getChannelCount() {
		return count($this->channels);
	}
	
	public function getHostmask($nick = true) {
		return ($nick ? $this->nick."!" : "").$this->user."@".$this->host;
	}
}

?>
