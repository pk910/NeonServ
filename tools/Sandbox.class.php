<?php
define("SANDBOX",true);

class Sandbox {
	private static $instances = array();
	private $method,$php,$pipes,$start;
	
	public static function loop() {
		foreach(self::$instances as $instance) {
			$instance->check();
		}
	}
	
	function setcallback($function) {
		$this->method = $function;
	}
	
	public function run($phpcode) {
		$descriptor = array(0 => array("pipe", "r"),1 => array("pipe", "w"),2 => array("pipe", "w"));
		$this->php = proc_open('php', $descriptor, $this->pipes);
		if(!is_resource($this->php)) {
			return false;
		}
		$this->start = time();
		fwrite($this->pipes[0], $phpcode);
		fclose($this->pipes[0]);
		self::$instances[] = $this;
	}
	
	public function check() {
		$data=proc_get_status($this->php);
		if(!$data['running']) {
			$out="";
			while(!feof($this->pipes[1])) { 
				$out .= fgets($this->pipes[1], 128); 
			}
			$out=str_replace("\n","",$out);
			$out=str_replace("\r","",$out);
			$this->callback($out);
			fclose($this->pipes[1]);
			fclose($this->pipes[2]);
			proc_close($this->php);
		} else {
			if($this->start+3 <= time()) {
				//TIMEOUT
				fclose($this->pipes[1]);
				fclose($this->pipes[2]);
				proc_close($this->php);
				$this->callback(null);
			}
		}
	}
	
	private function callback($return) {
		$id = array_search($this,self::$instances);
		unset(self::$instances[$id]);
		call_user_func_array($this->method,array($return));
	}
	
}

?>