<?php

class DB_User {
	public $nextuser;
	private $id,$user,$settings,$lastuse,$flags,$access,$lang,$save;
	private $loaded;
	private $firstchan;
	const LOADED_CORE  = 0x0001;
	const LOADED_CHANS = 0x0002;
	
	const FLAG_GOD      = 0x0001;
	
	const SAVE_GOD	= 0x0001;
	const SAVE_LANG	= 0x0002;
	const SAVE_ACCESS=0x0004;
	
	public function DB_User($data) {
		if(is_array($data))
			$this->pass_core_data($data);
		else
			$this->user = $data;
	}
	
	public function pass_core_data($data) {
		if(is_array($data) && ($this->loaded & self::LOADED_CORE) == 0) {
			$this->user = $data['user_user'];
			unset($data['user_user']);
			$this->id = $data['user_id'];
			unset($data['user_id']);
			$this->settings = array();
			$this->flags = 0;
			foreach($data as $index => $value) {
				if(substr($index,0,5) == "user_") {
					switch(strtolower(substr($index,5))) {
						case "god":
							if($value == "1") $this->flags |= self::FLAG_GOD;
							break;
						case "lang":
							$this->lang = $value;
							break;
						case "access":
							$this->access = $value;
							break;
						default:
							$this->settings[substr($index,5)] = $value;
					}
				}
			}
			$this->loaded |= self::LOADED_CORE;
		}
	}
	
	private function check_core() {
		if(($this->loaded & self::LOADED_CORE) == 0) {
			Database::loadUser($this);
			$this->loaded |= self::LOADED_CORE;
		}
	}
	
	public function triggered() {
		$this->lastuse = time();
	}
	
	public function isinuse() {
		return ((time() - $this->lastuse) < 600);
	}
	
	public function addChan($chanuser) {
		if($this->firstchan == null) {
			$this->firstchan = $chanuser;
			return;
		}
		for($chan = $this->firstchan; $chan != null; $chan = $chan->nextchan) {
			if($chan->getChannel()->getID() == $chanuser->getChannel()->getID()) break;
			if($chan->nextchan == null) {
				$chan->nextchan = $chanuser;
				return;
			}
		}
	}
	
	public function delChan($cchan,$removeLoadedFlag = false) {
		$prevchan = null;
		for($chan = $this->firstchan; $chan != null; $chan = $chan->nextchan) {
			if($chan->getChannel() == $cchan) {
				if($prevchan == null)
					$this->firstchan = $chan->nextchan;
				else
					$prevchan->nextchan = $chan->nextchan;
			} else {
				$prevchan = $chan;
			}
		}
		if($removeLoadedFlag) {
			$this->loaded &= ~self::LOADED_CHANS;
		}
	}
	
	public function getChannels($lastchan = null, $loadifmissing = true) {
		if(($this->loaded & self::LOADED_CHANS) == 0 && $loadifmissing) {
			Database::loadChannels($this);
			$this->loaded |= self::LOADED_CHANS;
		}
		if($lastchan == null)
			return $this->firstchan;
		else
			return $lastchan->nextchan;
		
	}
	
	public function getChannel($channel) {
		if(($this->loaded & self::LOADED_CHANS) == 0) {
			Database::loadChannels($this);
			$this->loaded |= self::LOADED_CHANS;
		}
		if(is_a($channel,"IRC_Channel")) {
			$channel = $channel->getName();
		}
		if(is_a($channel,"DB_Channel")) {
			$channel = $channel->getName();
		}
		for($cchan = $this->firstchan; $cchan != null; $cchan = $cchan->nextchan) {
			if(strtolower($cchan->getChannel()->getName()) == strtolower($channel)) {
				return $cchan;
			}
		}
		return null;
	}
	
	public function saved() {
		$this->save = 0;
	}
	
	public function isUnsaved() {
		return ($this->save > 0);
	}
	
	public function getID() {
		$this->check_core();
		return $this->id;
	}
	
	public function getUsername() {
		return $this->user;
	}
	
	public function getAccess() {
		$this->check_core();
		return $this->access;
	}
	
	public function setAccess($access) {
		$this->check_core();
		if($access == $this->getAccess()) return;
		$this->access = $access;
		$this->save |= self::SAVE_ACCESS;
	}
	
	public function getLang() {
		$this->check_core();
		return ($this->lang != null ? $this->lang : DEFAULT_LANG);
	}
	
	public function setLang($lang) {
		$this->check_core();
		if($lang == $this->getLang()) return;
		$this->lang = $lang;
		$this->save |= self::SAVE_LANG;
	}
	
	public function getGodMode() {
		$this->check_core();
		return (($this->flags & self::FLAG_GOD) > 0);
	}
	
	public function setGodMode($state) {
		$this->check_core();
		if($state == $this->getGodMode()) return;
		if($state) {
			$this->flags |= self::FLAG_GOD;
		} else {
			$this->flags &= ~self::FLAG_GOD;
		}
		$this->save |= self::SAVE_GOD;
	}
	
	public function getChannelAccess($channel,$override = true,$override_suspend = false) {
		if($channel == null) return null;
		$chanaccess = 0;
		$found = false;
		for($chanuser = $this->firstchan; $chanuser != null; $chanuser = $chanuser->nextchan) {
			if($chanuser->getChannel() === $channel) {
				$found = true;
				if(!$chanuser->isSuspended() || $override_suspend)
					$chanaccess = $chanuser->getAccess();
				break;
			}
		}
		if(!$found && ($this->loaded & self::LOADED_CHANS) == 0) {
			Database::loadChannels($this);
			$this->loaded |= self::LOADED_CHANS;
			for($chanuser = $this->firstchan; $chanuser != null; $chanuser = $chanuser->nextchan) {
				if($chanuser->getChannel() === $channel) {
					$found = true;
					if(!$chanuser->isSuspended() || $override_suspend)
						$chanaccess = $chanuser->getAccess();
					break;
				}
			}
		}
		if(($channel->getSetting("nogaccess") == "1" && $this->getAccess() < SET_NOGACCESS_ACCESS) || !$this->getGodMode()) {
			return $chanaccess;
		}
		return ($this->getAccess() > $chanaccess && $override ? $this->getAccess() : $chanaccess);
	}
	
	public function getUnsavedFields() {
		$fields = array();
		if(($this->save & self::SAVE_GOD) > 0) $fields['user_god'] = (($this->flags & self::FLAG_GOD) ? "1" : "0");
		if(($this->save & self::SAVE_LANG) > 0) $fields['user_lang'] = $this->lang;
		if(($this->save & self::SAVE_ACCESS) > 0) $fields['user_access'] = $this->access;
		return $fields;
	}
}

?>