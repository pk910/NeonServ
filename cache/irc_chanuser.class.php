<?php

class IRC_ChanUser {
	public $nextchannel;
	public $nextuser;
	const MODE_CHANOP = 0x1;
	const MODE_VOICED = 0x2;
	private $channel;
	private $user;
	private $mode;
	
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