<?php

//CMD parent class

class cmd {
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