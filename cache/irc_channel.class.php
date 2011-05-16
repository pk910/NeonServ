<?php

class IRC_Channel {
	private $name;
	private $users = array(),$firstban;
	private $modes,$modevalues;
	private $topic;
	private $cache;
	
	public function IRC_Channel($name) {
		$this->name = $name;
		$this->modevalues = array();
		$this->modes = 0;
	}
	
	public function getName() {
		return $this->name;
	}
	
	public function addUser($user) {
		if(!is_a($user,"IRC_ChanUser")) return;
		$this->users[strtolower($user->getUser()->getNick())] = $user;
	}
	
	public function changeUserNick($oldnick,$newnick) {
		if(array_key_exists(strtolower($oldnick),$this->users)) {
			$this->users[strtolower($newnick)] = $this->users[strtolower($oldnick)];
			unset($this->users[strtolower($oldnick)]);
		}
	}
	
	public function delUser($user) {
		if(!is_a($user,"IRC_User")) return;
		if(array_key_exists(strtolower($user->getNick()),$this->users)) {
			unset($this->users[strtolower($user->getNick())]);
		}
	}
	
	public function userOnChan($user) {
		if(!is_a($user,"IRC_User")) return;
		return array_key_exists(strtolower($user->getNick()),$this->users);
	}
	
	public function getUserFlags($user,$intvalue = false) {
		if(!is_a($user,"IRC_User")) return;
		if(array_key_exists(strtolower($user->getNick()),$this->users)) {
			$cuser = $this->users[strtolower($user->getNick())];
			return $cuser->getFlags($intvalue);
		}
		return null;
	}
	
	public function addUserFlags($user,$flags) {
		if(!is_a($user,"IRC_User")) return;
		if(array_key_exists(strtolower($user->getNick()),$this->users)) {
			$cuser = $this->users[strtolower($user->getNick())];
			return $cuser->setFlags($flags);
		}
		return null;
	}
	
	public function delUserFlags($user,$flags) {
		if(!is_a($user,"IRC_User")) return;
		if(array_key_exists(strtolower($user->getNick()),$this->users)) {
			$cuser = $this->users[strtolower($user->getNick())];
			return $cuser->clrFlags($flags);
		}
		return null;
	}
	
	public function getUsers($lastindex = false) {
		$f = false;
		$nextindex = null;
		$currentindex = null;
		foreach($this->users as $index => $chanuser) {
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
		return array(($currentindex == null ? null : $this->users[$currentindex]->getUser()) ,$nextindex);
	}
	
	public function getUsersArray() {
		$return = array();
		foreach($this->users as $index => $chanuser) {
			$return[] = $chanuser->getUser();
		}
		return $return;
	}
	
	public function getUserCount() {
		return count($this->users);
	}
	
	public function getChanUser($user) {
		if(!is_a($user,"IRC_User")) return;
		if(array_key_exists(strtolower($user->getNick()),$this->users)) {
			$cuser = $this->users[strtolower($user->getNick())];
			return $cuser;
		}
		return null;
	}
	
	public function saveToCache($name,$object,$expire) {
		if($this->cache == null) {
			$this->cache = new CacheObject($name,$object,$expire);
		} else {
			for($lastobject = $this->cache; $lastobject != null; $lastobject = $lastobject->nextobject) {
				if($lastobject->nextobject == null) {
					$lastobject->nextobject = new CacheObject($name,$object,$expire);
					break;
				}
			}
		}
	}
	
	public function getFromCache($name, $last = null) {
		if($last == null) $last = $this->cache;
		else $last = $last->nextobject;
		for($lastobject = $last; $lastobject != null; $lastobject = $lastobject->nextobject) {
			if($name == null || $lastobject->getName() == $name) {
				return $lastobject;
			}
		}
		return null;
	}
	
	public function updateCacheExpire($name, $expire) {
		for($lastobject = $this->cache; $lastobject != null; $lastobject = $lastobject->nextobject) {
			if($lastobject->getName() == $name) {
				$lastobject->setExpire($expire);
			}
		}
	}
	
	public function deleteFromCache($name) {
		$prevobject = null;
		for($lastobject = $this->cache; $lastobject != null; $lastobject = $lastobject->nextobject) {
			if($lastobject->getName() == $name) {
				if($prevobject == null) {
					$this->cache = $lastobject->nextobject;
				} else {
					$prevobject->nextobject = $lastobject->nextobject;
				}
			} else {
				$prevobject = $lastobject;
			}
		}
	}
	
	public function checkCacheTimeout() {
		$prevobject = null;
		for($lastobject = $this->cache; $lastobject != null; $lastobject = $lastobject->nextobject) {
			if($lastobject->isExpired()) {
				if($prevobject == null) {
					$this->cache = $lastobject->nextobject;
				} else {
					$prevobject->nextobject = $lastobject->nextobject;
				}
			} else {
				$prevobject = $lastobject;
			}
		}
		foreach($this->users as $user) {
			$user->checkCacheTimeout();
		}
	}
	
	public function setMode($modes) {
		$params = explode(" ",$modes);
		$modes = $params[0];
		$param = 1;
		$add = true;
		for($i=0;$i<strlen($modes);$i++) {
			switch($modes[$i]) {
			case "+":
				$add = true;
				break;
			case "-":
				$add = false;
				break;
			case "o": //TODO fix static definition of +o
			case "v": //TODO fix static definition of +v
				$nick = $params[$param++];
				if(array_key_exists(strtolower($nick),$this->users)) {
					$user = $this->users[strtolower($nick)];
					if(!$user->setMode($modes[$i],$add)) return false;
					break;
				}
				break;
			case "b": //TODO fix static definition of +b
				$mask = $params[$param++];
				if($add) {
					$this->addBan($mask);
				} else {
					$prevban = null;
					for($ban = $this->firstban; $ban != null; $ban = $ban->nextban) {
						if(strtolower($ban->getMask()) == strtolower($mask)) {
							if($prevban == null) {
								$this->firstban = $ban->nextban;
							} else {
								$prevban->nextban = $ban->nextban;
							}
						} else {
							$prevban = $ban;
						}
					}
				}
				break;
			default:
				$modeflag = irc_cache::getModeFlag($modes[$i]);
				$flagtype = irc_cache::getModeType($modes[$i]);
				if($flagtype == 2 || $flagtype = 3) { //TYPE B: Mode takes parameter   TYPE C: Mode takes parameter if set
					$this->modevalues[$modeflag] = ($add && count($params) > $param ? $params[$param++] : null); //DIRTY FIX!
					if($modes[$i] == 'k') {	//dirty
						if(!($add && $this->modevalues[$modeflag] == null))Database::setChannelKey($this,($add ? $this->modevalues[$modeflag] : ""));
					}
				}
				if($add) {
					$this->modes |= $modeflag;
				} else {
					$this->modes &= ~$modeflag;
				}
				break;
			}
		}
		return true;
	}
	
	public function getModes() {
		return $this->modes;
	}
	
	public function getModeValues() {
		return $this->modevalues;
	}
	
	public function addBan($mask) {
		if($this->firstban == null) {
			$this->firstban = new irc_ban($mask);
		} else {
			for($ban = $this->firstban; $ban != null; $ban = $ban->nextban) {
				if(strtolower($ban->getMask()) == strtolower($mask)) {
					return;
				}
				if($ban->nextban == null) break;
			}
			$ban->nextban = new irc_ban($mask);
		}
	}
	
	public function getMatchingBan($mask, $lastBan = null) {
		if($lastBan == null) $lastBan = $this->firstban;
		else $lastBan = $lastban->nextban;
		for($cban = $lastBan; $cban != null; $cban = $cban->nextban) {
			if($cban->match($mask)) {
				return $cban;
			}
		}
		return null;
	}
	
	public function getBansMatching($ban, $lastBan = null) {
		if($lastBan == null) $lastBan = $this->firstban;
		else $lastBan = $lastBan->nextban;
		for($cban = $lastBan; $cban != null; $cban = $cban->nextban) {
			if($ban->match($cban)) {
				return $cban;
			}
		}
		return null;
	}
	
	public function setTopic($topic) {
		$this->topic = $topic;
	}
	
	public function getTopic() {
		return $this->topic;
	}
	
}

?>