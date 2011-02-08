<?php

class Bind {
	public $nextbind;
	public $bot,$type,$typematch,$targetclass,$targetfunction,$count,$mask;
	
	public function Bind($bot,$type,$typematch,$class,$function,$mask,$flags = 0) {
		$this->bot = $bot;
		$this->type = $type;
		$this->typematch = $typematch;
		$this->targetclass = $class;
		$this->targetfunction = $function;
		$this->count = 0;
		$this->mask = $mask;
	}
	
	public function match($bot,$type,$typematch = null) {
		if($bot != $this->bot) return false;
		if($type != $this->type) return false;
		if($typematch != null && $typematch != $this->typematch) return false;
		return true;
	}
	
}

?>