<?php

class DB_ChanUser {
	public $nextuser;
	public $nextchan;
	private $id,$user,$chan,$access,$settings;
	
	public function DB_ChanUser($user,$chan,$data) {
		$this->user = $user;
		$this->chan = $chan;
		$this->id = $data['chanuser_id'];
		unset($data['chanuser_id']);
		$this->access = $data['chanuser_access'];
		unset($data['chanuser_access']);
		$this->settings = array();
		foreach($data as $index => $value) {
			if(substr($index,0,9) == "chanuser_") {
				$this->settings[$index] = $value;
			}
		}
		$user->addChan($this);
		$chan->addUser($this);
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
	
	public function isSuspended() {
		return false; //TODO
	}
	
}

?>