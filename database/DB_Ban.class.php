<?php

class DB_Ban {
	public $nextban;
	private $id,$chan,$mask,$triggered,$timeout,$owner,$reason;
	private $save,$timerID;
	const SAVE_REASON = 0x0001;
	
	public function DB_Ban($chan,$data = null) {
		if(is_array($data)) {
			$this->mask = $data['ban_mask'];
			$this->id = $data['ban_id'];
			$this->triggered = $data['ban_triggered'];
			$this->timeout = $data['ban_timeout'];
			$this->owner = $data['ban_owner'];
			$this->reason = $data['ban_reason'];
			if(is_a($chan,"DB_Channel")) {
				$this->chan = $chan;
				$chan->addBan($this,true);
			}
			if($this->timeout > 0) {
				$seconds = $this->timeout - time();
				if($seconds <= 0) {
					$this->timerID = Timer::newTimer(2,$this,"timeout",array()); //Ban is timed out but we wait some seconds until everything is loaded
				} else {
					$this->timerID = Timer::newTimer($seconds,$this,"timeout",array());
				}
			}
		} elseif(is_string($data)) {
			$this->mask = $data;
			$this->triggered = time();
		}
	}
	
	public function destroy() {
		if($this->timerID) {
			Timer::killTimer($this->timerID);
			$this->timerID = 0;
		}
	}
	
	public function timeout() {
		$this->timerID = 0;
		if(is_string($this->chan)) { //channel is unloaded - we don't need to load it again
			$chan = $this->chan;
			Database::delBanByID($this->getID());
		} else {
			$chan = $this->chan->getName();
			$this->chan->delBan($this);
		}
		if(($channel = irc_cache::getChannel($chan)) == null) return;
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if(($user = $bot->getBotUser()) != null && $channel->userOnChan($user) && ($channel->getUserFlags($user,true) & irc_chanuser::MODE_CHANOP) > 0) {
				$bot->send("MODE ".$chan." -b ".$this->getMask());
			}
		}
		//timeout!
	}
	
	public function banAdded() {
		if($this->timeout > 0) {
			$seconds = $this->timeout - time();
			if($seconds <= 0) {
				$this->timerID = Timer::newTimer(2,$this,"timeout",array()); //Ban is timed out but we wait some seconds until everything is loaded
			} else {
				$this->timerID = Timer::newTimer($seconds,$this,"timeout",array());
			}
		}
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
	
	public function setOwner($owner) {
		$this->owner = $owner;
	}
	
	public function getReason() {
		return $this->reason;
	}
	
	public function setReason($reason) {
		$this->save |= self::SAVE_REASON;
		$this->reason = $reason;
	}
	
	public function getTriggered() {
		return $this->triggered;
	}
	
	public function getTimeout() {
		return $this->timeout;
	}
	
	public function setTimeout($seconds) {
		$this->timeout = time() + $seconds;
	}
	
	public function getUnsavedFields() {
		$fields = array();
		if(($this->save & self::SAVE_REASON) > 0) $fields['ban_reason'] = $this->reason;
		return $fields;
	}
	
	public function freeChan() {
		$this->chan = $this->chan->getName();
	}
	
	public function setChan($chan) {
		$this->chan = $chan;
	}
	
	public function match($object) {
		$mask = null;
		if(is_a($object,"DB_Ban") || is_a($object,"irc_ban")) $mask = $object->getMask();
		if(is_a($object,"IRC_User")) $mask = $object->getHostmask();
		if(is_string($object)) $mask = $object;
		return preg_match("#^".Tools::preg_prepare($this->mask)."$#i",$mask);
	}
	
	
}

?>