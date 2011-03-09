<?php

class DB_ChanUser {
	public $nextuser;
	public $nextchan;
	private $id,$user,$chan,$access,$settings,$infoline,$seen,$save;
	const SAVE_ACCESS = 0x0001;
	
	public function DB_ChanUser($user,$chan,$data) {
		$this->user = $user;
		$this->chan = $chan;
		$this->id = $data['chanuser_id'];
		unset($data['chanuser_id']);
		$this->settings = array();
		foreach($data as $index => $value) {
			if(substr($index,0,9) == "chanuser_") {
				$index = substr($index,9);
				switch(strtolower($index)) {
					case"access":
						$this->access = $value;
						break;
					case"info":
						$this->infoline = ($value == "" ? null : $value);
						break;
					case"seen":
						$this->seen = $value;
						break;
					default:
						$this->settings[$index] = $value;
				}
			}
		}
		$user->addChan($this);
		$chan->addUser($this);
	}
	
	public function saved() {
		$this->save = 0;
	}
	
	public function isUnsaved() {
		return ($this->save > 0);
	}
	
	public function getID() {
		return $this->id;
	}
	
	public function getChannel() {
		return $this->chan;
	}
	
	public function getUser() {
		return $this->user;
	}
	
	public function getAccess() {
		return $this->access;
	}
	
	public function getInfoLine() {
		return $this->infoline;
	}
	
	public function getLastSeen() {
		return $this->seen;
	}
	
	public function isSuspended() {
		return false; //TODO
	}
	
	public function setAccess($access) {
		//need's to be saved!
		$this->access = $access;
		$this->save |= self::SAVE_ACCESS;
		//Database::save(); // TODO
	}
	
}

?>