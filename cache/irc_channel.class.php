<?php

class IRC_Channel {
	public $nextchannel;
	private $name;
	private $firstuser,$firstban;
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
		if($this->firstuser == null) {
			$this->firstuser = $user;
			return;
		}
		for($cuser = $this->firstuser; $cuser != null; $cuser = $cuser->nextuser) {
			if($cuser->nextuser == null) {
				$cuser->nextuser = $user;
				break;
			}
		}
	}
	
	public function delUser($user) {
		if(!is_a($user,"IRC_User")) return;
		$prevuser = null;
		for($cuser = $this->firstuser; $cuser != null; $cuser = $cuser->nextuser) {
			if($cuser->getUser() == $user) {
				if($prevuser == null) {
					$this->firstuser = $cuser->nextuser;
				} else {
					$prevuser->nextuser = $cuser->nextuser;
				}
				break;
			} else
				$prevuser = $cuser;
		}
	}
	
	public function userOnChan($user) {
		if(!is_a($user,"IRC_User")) return;
		for($cuser = $this->firstuser; $cuser != null; $cuser = $cuser->nextuser) {
			if($cuser->getUser() == $user) 
				return true;
		}
		return false;
	}
	
	public function getUserFlags($user,$intvalue = false) {
		if(!is_a($user,"IRC_User")) return;
		for($cuser = $this->firstuser; $cuser != null; $cuser = $cuser->nextuser) {
			if($cuser->getUser() == $user) 
				return $cuser->getFlags($intvalue);
		}
		return null;
	}
	
	public function addUserFlags($user,$flags) {
		if(!is_a($user,"IRC_User")) return;
		for($cuser = $this->firstuser; $cuser != null; $cuser = $cuser->nextuser) {
			if($cuser->getUser() == $user) 
				return $cuser->setFlags($flags);
		}
		return null;
	}
	
	public function delUserFlags($user,$flags) {
		if(!is_a($user,"IRC_User")) return;
		for($cuser = $this->firstuser; $cuser != null; $cuser = $cuser->nextuser) {
			if($cuser->getUser() == $user) 
				return $cuser->clrFlags($flags);
		}
		return null;
	}
	
	public function getUsers($lastUser = null) {
		if($lastUser == null) {
			return ($this->firstuser == null ? null : $this->firstuser->getUser());
		}
		if(!is_a($lastUser,"IRC_User")) return;
		for($user = $this->firstuser; $user != null; $user = $user->nextuser) {
			if($user->getUser() == $lastUser) 
				return ($user->nextuser == null ? null : $user->nextuser->getUser());
		}
		return null;
	}
	
	public function getChanUser($user) {
		if(!is_a($user,"IRC_User")) return;
		for($cuser = $this->firstuser; $cuser != null; $cuser = $cuser->nextuser) {
			if($cuser->getUser() == $user) return $cuser;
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
		if($last == null) $last = $this->cache;
		else $last = $last->nextobject;
		for($lastobject = $last; $lastobject != null; $lastobject = $lastobject->nextobject) {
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
		for($user = $this->firstuser; $user != null; $user = $user->nextuser) {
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
				for($user = $this->firstuser; $user != null; $user = $user->nextuser) {
					if(strtolower($user->getUser()->getNick()) == strtolower($nick)) {
						if(!$user->setMode($modes[$i],$add)) return false;
						break;
					}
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
					$this->modevalues[$modeflag] = ($add ? $params[$param++] : null);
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