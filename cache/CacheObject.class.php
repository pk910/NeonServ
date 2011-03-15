<?php

class CacheObject {
	public $nextobject;
	private $name,$object,$expire;
	
	public function CacheObject($name,$object,$expire) {
		$this->name = $name;
		$this->object = $object;
		$this->expire = time()+$expire;
	}
	
	public function getName() {
		return $this->name;
	}
	
	public function getObject() {
		return $this->object;
	}
	
	public function getExpire() {
		return $this->expire;
	}
	
	public function setExpire($expire) {
		$this->expire = time() + $expire;
	}
	
	public function isExpired() {
		return ($this->expire - time() <= 0);
	}
}

?>