<?php

class DB_Channel {
	public $nextchan;
	private $id,$name,$settings,$settings_updated,$lastuse,$disabled;
	private $loaded,$save;
	private $firstuser,$firstban;
	const LOADED_CORE  = 0x0001;
	const LOADED_USERS = 0x0002;
	const LOADED_BANS  = 0x0004;
	
	const SAVE_SETTINGS = 0x0001;
	const SAVE_DISABLED = 0x0002;
	
	public function DB_Channel($data) {
		$this->settings_updated = array();
		if(is_array($data))
			$this->pass_core_data($data);
		else
			$this->name = $data;
	}
	
	public function destroy() {
		for($cban = $this->firstban; $cban != null; $cban = $cban->nextban) {
			$cban->freeChan();
		}
	}
	
	public function pass_core_data($data) {
		if(is_array($data)) {
			$this->name = $data['channel_name'];
			unset($data['channel_name']);
			$this->id = $data['channel_id'];
			unset($data['channel_id']);
			$this->disabled = $data['channel_disabled'];
			unset($data['channel_disabled']);
			$this->settings = array();
			$constants = get_defined_constants(true);
			foreach($data as $index => $value) {
				if(substr($index,0,8) == "channel_") {
					$index = substr($index,8);
					switch(strtolower($index)) {
						default:
							if(is_null($value) && array_key_exists('DEF_CHANNEL_'.strtoupper($index), $constants['user']))
								$value = $constants['user']['DEF_CHANNEL_'.strtoupper($index)];
							$this->settings[$index] = $value;
						}
				}
			}
			$this->loaded |= self::LOADED_CORE;
		}
	}
	
	private function check_core() {
		if(($this->loaded & self::LOADED_CORE) == 0) {
			Database::loadChannel($this);
			$this->loaded |= self::LOADED_CORE;
		}
	}
	
	public function triggered() {
		$this->lastuse = time();
	}
	
	public function isinuse() {
		return ((time() - $this->lastuse) < 600);
	}
	
	public function addUser($chanuser) {
		if($this->firstuser == null) {
			$this->firstuser = $chanuser;
			return;
		}
		for($user = $this->firstuser; $user != null; $user = $user->nextuser) {
			if($user->getUser()->getID() == $chanuser->getUser()->getID()) break;
			if($user->nextuser == null) {
				$user->nextuser = $chanuser;
				return;
			}
		}
	}
	
	public function delUser($cuser) {
		$prevuser = null;
		for($user = $this->firstuser; $user != null; $user = $user->nextuser) {
			if($user->getUser() == $cuser) {
				if($prevuser == null)
					$this->firstuser = $user->nextuser;
				else
					$prevuser->nextuser = $user->nextuser;
			} else {
				$prevuser = $user;
			}
		}
	}
	
	public function getUsers($lastuser = null, $loadifmissing = true) {
		if(($this->loaded & self::LOADED_USERS) == 0 && $loadifmissing) {
			Database::loadUsers($this);
			$this->loaded |= self::LOADED_USERS;
		}
		if($lastuser == null)
			return $this->firstuser;
		else
			return $lastuser->nextuser;
	}
	
	public function addBan($ban,$init = false) {
		$prevban = null;
		$break = false;
		for($cban = $this->firstban; $cban != null; $cban = $cban->nextban) {
			if($cban->match($ban)) return;
			if($cban->nextban == null) {
				$cban->nextban = $ban;
				$break = true;
			}
			if($ban->match($cban)) { //delete this ban (overrided by $ban)
				$cban->destroy();
				Database::delBanByID($cban->getID());
				if($prevban == null)
					$this->firstban = $cban->nextban;
				else
					$prevban->nextban = $cban->nextban;
			} else {
				$prevban = $cban;
			}
			if($break) break;
		}
		if($this->firstban == null) {
			$this->firstban = $ban;
		}
		if(!$init) {
			$ban->setID(Database::addBan($this,$ban));
			$ban->setChan($this);
			$ban->banAdded();
		}
	}
	
	public function delBan($ban) {
		$prevban = null;
		Database::delBanByID($ban->getID());
		$ban->destroy();
		for($cban = $this->firstban; $cban != null; $cban = $cban->nextban) {
			if($cban == $ban) {
				if($prevban == null)
					$this->firstban = $cban->nextban;
				else
					$prevban->nextban = $cban->nextban;
			} else {
				$prevban = $cban;
			}
		}
	}
	
	public function getBans($lastban = null, $loadifmissing = true) {
		if(($this->loaded & self::LOADED_BANS) == 0 && $loadifmissing) {
			Database::loadBans($this);
			$this->loaded |= self::LOADED_BANS;
		}
		if($lastban == null)
			return $this->firstban;
		else
			return $lastban->nextban;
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
	
	public function saved() {
		$this->save = 0;
		$this->settings_updated = array();
	}
	
	public function isUnsaved() {
		return ($this->save > 0);
	}
	
	public function getID() {
		$this->check_core();
		return $this->id;
	}
	
	public function getName() {
		return $this->name;
	}
	
	public function isDisabled() {
		$this->check_core();
		return $this->disabled;
	}
	
	public function setDisabled($disable) {
		$this->check_core();
		if($this->disabled == $disable) return;
		$this->disabled = $disable;
		$this->save |= self::SAVE_DISABLED;
	}
	
	public function getSetting($setting) {
		$this->check_core();
		return $this->settings[$setting];
	}
	
	public function setSetting($setting,$value) {
		$this->check_core(); //we need the core data to see if there is a field for this setting existing
		if(array_key_exists(strtolower($setting),$this->settings)) {
			$this->settings[strtolower($setting)] = $value;
			$this->save |= self::SAVE_SETTINGS;
			$this->settings_updated[strtolower($setting)] = true;
		} else {
			return false; //setting doesn't exist
		}
	}
	
	public function setDefaults() {
		$constants = get_defined_constants(true); // read out defaults from DEF_CHANNEL_*
		foreach($constants['user'] as $constant => $value) {
			if(substr($constant,0,12) == "DEF_CHANNEL_") {
				$setting = strtolower(substr($constant,12));
				if(array_key_exists(strtolower($setting),$this->settings) && $this->settings[strtolower($setting)] != $value) {
					$this->settings[strtolower($setting)] = NULL;
					$this->save |= self::SAVE_SETTINGS;
					$this->settings_updated[strtolower($setting)] = true;
				}
			}
		}
	}
	
	public function getProtectionMinAccess($access) {
		$protect = $this->getSetting("protect");
		switch ($protect) {
			case 0:
			case 1:
				return $access + 1;
				break;
			case 2:
				return $access;
				break;
			case 3:
				return 0;
		}
	}
	
	public function getUnsavedFields() {
		$fields = array();
		if(($this->save & self::SAVE_SETTINGS) > 0) {
			foreach($this->settings_updated as $setting => $true) {
				$fields["channel_".$setting] = $this->settings[$setting];
			}
		} elseif(($this->save & self::SAVE_DISABLED) > 0) {
			$fields['channel_disabled'] = ($this->disabled ? 1 : 0);
		}
		return $fields;
	}
}

?>