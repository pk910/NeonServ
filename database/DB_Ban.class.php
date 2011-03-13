<?php

class DB_Ban {
	public $nextban;
	private $id,$chan,$mask,$triggered,$timeout,$owner;
	private $save,$timerID;
	
	
	public function DB_Ban($chan,$data = null) {
		if(is_array($data)) {
			$this->mask = $data['ban_mask'];
			$this->id = $data['ban_id'];
			$this->triggered = $data['ban_triggered'];
			$this->timeout = $data['ban_timeout'];
			$this->owner = $data['ban_owner'];
			$chan->addBan($this,true);
			if($this->timeout > 0) {
				$seconds = $this->timeout - time();
				if($seconds <= 0) {
					$this->timeout();//timeout
				} else {
					$this->timerID = Timer::addTimer($seconds,$this,"timeout",array());
				}
			}
		}
	}
	
	public function timeout() {
		$this->timerID = 0;
		//timeout!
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
	
	public function setID($id) {
		$this->id = $id;
	}
	
	public function getMask() {
		return $this->mask;
	}
	
	public function getOwner() {
		return $this->owner;
	}
	
	public function getTimeout() {
		return $this->timeout;
	}
	
	public function getUnsavedFields() {
		$fields = array();
		return $fields;
	}
	
	public function freeChan() {
		$this->chan = $chan->getName();
	}
}

?>