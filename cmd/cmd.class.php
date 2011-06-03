<?php

//CMD parent class

abstract class cmd {
	public abstract static function init();
	public abstract static function get_forcedparams();
	public abstract static function get_defaultparams();
	public abstract static function get_forcedflags();
	public abstract static function get_min_params();
	public abstract static function get_require_access();
	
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