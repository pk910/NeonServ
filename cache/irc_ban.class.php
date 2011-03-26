<?php

class irc_ban {
	public $nextban;
	private $mask;
	
	public function irc_ban($mask) {
		$this->mask = $mask;
	}
	
	public function getMask() {
		return $this->mask;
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