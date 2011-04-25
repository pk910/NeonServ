<?php
/* outsider fun commands class
 this is not a part of the regular bot set.
*/

class FunCommands { 
	
	//incoming command (triggered by modcmd)
	public function fireCommand($header) {
		if(!is_a($header,"CMDHeader")) return;
		$command = strtolower($header->command);
		$bot = $header->bot;
		$from = $header->from;
		$chan = $header->chan;
		$params = $header->allparams;
		
	}
	
}

?>