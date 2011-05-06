<?php

class DB_ChanUser {
	public $nextuser;
	public $nextchan;
	private $id,$user,$chan,$access,$settings,$infoline,$seen,$save;
	private $flags;
	const FLAG_SUSPENDED = 0x0001;
	const FLAG_AUTOINVITE = 0x0002;
	const FLAG_NOAUTOOP = 0x0004;
	
	const SAVE_ACCESS = 0x0001;
	const SAVE_FLAGS = 0x0002;
	const SAVE_SEEN = 0x0004;
	const SAVE_INFOLINE = 0x0008;
	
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
	
	public function destroy() {
		$this->user->delChan($this,true);
		$this->chan->delUser($this,true);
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
	
	public function setInfoLine($infoline) {
		$this->infoline = $infoline;
		$this->save |= self::SAVE_INFOLINE;
	}
	
	public function getLastSeen() {
		return $this->seen;
	}
	
	public function setLastSeen($seen = 0) {
		if($seen == 0) $seen = time();
		$this->seen = $seen;
		$this->save |= self::SAVE_SEEN;
	}
	
	public function isSuspended() {
		return ($this->flags & self::FLAG_SUSPENDED);
	}
	
	public function setSuspended($enabled) {
		if($this->isSuspended() == $enabled) return;
		if($enabled) {
			$this->flags |= self::FLAG_SUSPENDED;
		} else {
			$this->flags &= ~self::FLAG_SUSPENDED;
		}
		$this->save |= self::SAVE_FLAGS;
	}
	
	public function isAutoInvite() {
		return ($this->flags & self::FLAG_AUTOINVITE);
	}
	
	public function setAutoInvite($enabled) {
		if($this->isAutoInvite() == $enabled) return;
		if($enabled) {
			$this->flags |= self::FLAG_AUTOINVITE;
		} else {
			$this->flags &= ~self::FLAG_AUTOINVITE;
		}
		$this->save |= self::SAVE_FLAGS;
	}
	
	public function isNoAutoOp() {
		return ($this->flags & self::FLAG_NOAUTOOP);
	}
	
	public function setNoAutoOp($enabled) {
		if($this->isNoAutoOp() == $enabled) return;
		if($enabled) {
			$this->flags |= self::FLAG_NOAUTOOP;
		} else {
			$this->flags &= ~self::FLAG_NOAUTOOP;
		}
		$this->save |= self::SAVE_FLAGS;
	}
	
	public function setAccess($access) {
		//need's to be saved!
		$this->access = $access;
		$this->save |= self::SAVE_ACCESS;
	}
	
	public function getUnsavedFields() {
		$fields = array();
		if(($this->save & self::SAVE_ACCESS) > 0) $fields['chanuser_access'] = $this->access;
		if(($this->save & self::SAVE_FLAGS) > 0) $fields['chanuser_flags'] = $this->flags;
		if(($this->save & self::SAVE_SEEN) > 0) $fields['chanuser_seen'] = $this->seen;
		if(($this->save & self::SAVE_INFOLINE) > 0) $fields['chanuser_infoline'] = $this->infoline;
		return $fields;
	}
}

?>