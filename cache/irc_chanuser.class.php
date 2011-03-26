<?php

class IRC_ChanUser {
	public $nextchannel;
	public $nextuser;
	const MODE_CHANOP = 0x1;
	const MODE_VOICED = 0x2;
	private $channel;
	private $user;
	private $mode;
	private $cache;
	
	public function IRC_ChanUser($user, $channel) {
		$this->user = $user;
		$this->channel = $channel;
		$this->mode = 0;
	}
	
	public function getChannel() {
		return $this->channel;
	}
	
	public function getUser() {
		return $this->user;
	}
	
	public function getFlags($inint) {
		if($inint) return $this->mode;
		$flags = "";
		if(($this->mode & self::MODE_VOICED) > 0) $flags.="+";
		if(($this->mode & self::MODE_CHANOP) > 0) $flags.="@";
		return $flags;
	}
	
	public function setFlags($flags) {
		if(is_numeric($flags)) {
			$this->mode |= $flags;
		}
		for($i=0;$i<strlen($flags);$i++) {
			if($flags[$i] == "@") $this->mode |= self::MODE_CHANOP;
			if($flags[$i] == "+") $this->mode |= self::MODE_VOICED;
		}
	}
	
	public function clrFlags($flags) {
		if(is_numeric($flags)) {
			$this->mode &= ~$flags;
		}
		for($i=0;$i<strlen($flags);$i++) {
			if($flags[$i] == "@") $this->mode &= ~self::MODE_CHANOP;
			if($flags[$i] == "+") $this->mode &= ~self::MODE_VOICED;
		}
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
				return ($name == null ? $lastobject : $lastobject->getObject());
			}
		}
		return null;
	}
	
	public function updateCacheExpire($name, $expire, $last = null) {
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
	}
	
	public function setMode($mode,$add) {
		switch($mode) {
		case "o":
			if($add && ($this->mode & self::MODE_CHANOP) > 0) return false;
			if(!$add && ($this->mode & self::MODE_CHANOP) == 0) return false;
			if($add) $this->mode |= self::MODE_CHANOP;
			else $this->mode &= ~self::MODE_CHANOP;
			break;
		case "v":
			if($add && ($this->mode & self::MODE_VOICED) > 0) return false;
			if(!$add && ($this->mode & self::MODE_VOICED) == 0) return false;
			if($add) $this->mode |= self::MODE_VOICED;
			else $this->mode &= ~self::MODE_VOICED;
			break;
		}
		return true;
	}
}

?>