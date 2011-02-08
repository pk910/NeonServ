<?php

class DB_User {
	public $nextuser;
	private $id,$user,$settings,$lastuse;
	private $loaded;
	private $firstchan;
	const LOADED_CORE  = 0x0001;
	const LOADED_CHANS = 0x0002;
	
	
	public function DB_User($data) {
		if(is_array($data))
			$this->pass_core_data($data);
		else
			$this->user = $data;
	}
	
	public function pass_core_data($data) {
		if(is_array($data)) {
			$this->user = $data['user_user'];
			unset($data['user_user']);
			$this->id = $data['user_id'];
			unset($data['user_id']);
			$this->settings = array();
			foreach($data as $index => $value) {
				if(substr($index,0,5) == "user_") {
					$this->settings[$index] = $value;
				}
			}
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
			if($chan->nextchan == null) {
				$chan->nextchan = $chanuser;
				return;
			}
		}
	}
	
	public function getChannels($lastchan = null) {
		if(($this->loaded & self::LOADED_CHANS) == 0) {
			Database::loadChannels($this);
			$this->loaded |= self::LOADED_CHANS;
		}
		if($lastchan == null)
			return $this->firstchan;
		else
			return $lastchan->nextchan;
		
	}
	
	public function getID() {
		return $this->id;
	}
	
	public function getUsername() {
		return $this->user;
	}
	
	public function getLang() {
		return DEFAULT_LANG; //TODO
	}
	
}

?>