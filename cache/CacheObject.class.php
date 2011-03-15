<?php

class CacheObject {
	public $nextobject;
	private $name,$object;
	
	public function CacheObject($name,$object) {
		$this->name = $name;
		$this->object = $object;
	}
	
	public function getName() {
		return $this->name;
	}
	
	public function getObject() {
		return $this->object;
	}
}

?>