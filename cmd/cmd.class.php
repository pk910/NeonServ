<?php

//CMD parent class

class cmd {
	public static $forcedparams = "";
	public static $defaultparams = "";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "";
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	
	private $from,$chan,$channel,$fullcmd;
	
	public function setupEvent($from, $chan, $channel, $fullcmd) {
		$this->from = $from;
		$this->chan = $chan;
		$this->channel = $channel;
		$this->fullcmd = $fullcmd;
	}
	
	protected function fireEvent() {
		if($this->channel == null && ($this->channel = Database::getChannel($this->chan)) == null) return;
		Database::storeEvent($this->channel,$this->from->getNick(),($this->from->getAuth() == null ? '*' : $this->from->getAuth()),$this->fullcmd);
	}
	
	
}


?>