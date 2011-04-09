<?php

class TimerEntry {
	public $nexttimer;
	private $id;
	private $expire,$method,$parameter;
	
	public function TimerEntry($seconds,$class,$command,$parameter) {
		$this->expire = time() + $seconds;
		$this->method = array($class, $command);
		$this->parameter = $parameter;
	}
	
	public function execute() {
		if(is_string($this->method[0])) {
			forward_static_call_array($this->method,$this->parameter);
		} elseif(method_exists($this->method[0],$this->method[1])) {
			call_user_func_array($this->method,$this->parameter);
		}
	}
	
	public function getID() {
		return $this->id;
	}
	
	public function setID($id) {
		$this->id = $id;
	}
	
	public function getExpire() {
		return $this->expire;
	}
	
}

?>