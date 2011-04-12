<?php

//CMD parent class

class cmd {
	private $from,$fullcmd;
	
	public function setupEvent($from, $chan, $channel, $fullcmd) {
		$this->from = $from;
		$this->fullcmd = $fullcmd;
	}
	
	protected function fireEvent() {
		//TODO: save event to Database
	}
	
	
}


?>