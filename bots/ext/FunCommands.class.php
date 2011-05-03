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
		$params = $header->allcutparams;
		//search fo a funcmd
		//parse funcmd -> parse_funcmd
		//send the output thrown by parse_funcmd
	}
	
	private function parse_funcmd($cmd,$header,$is_function = false) {
		for($i=0;$i<strlen($cmd);$i++) {
			if($cmd[$i] == "{") {
				$open++;
			} 
			if($open > 0) {
				$special.=$cmd[$i];
			} else {
				$out.=$cmd[$i];
			}
			if($cmd[$i] == "}") {
				$open--;
				if($open == 0) {
					$special=substr($special,1,strlen($special)-2);
					$out.=$this->parse_funcmd($special,$from,$chan,$topargs,true);
					$special="";
				}
			}
		}
		if($is_function) {
			$exp=array();
			$s=false; $e=false;
			$t="";
			for($i=0;$i<strlen($out);$i++) {
				if($out[$i] == "\\" && !$e) {
					$e=true;
				} elseif($out[$i] == '"' && !$e) {
					$s = !$s;
				} elseif($out[$i] == ' ' && !$s && !$e) {
					$exp[]=$t;
					$t="";
				} else {
					$t.=$out[$i];
					$e=false;
				}
			}
			$exp[]=$t;
			$args=array_slice($exp,1);
			return $this->call_funcmd($exp[0],$args,$header);
		} else {
			return $this->replace_parameters($out,$header);
		}
	}
	
	private function call_funcmd($cmd,$args,$header) {
		//this function gets called for each subcommand triggered by the funcmd
		$return = null;
		switch(strtolower($cmd)) {
			//add subcommands
			default:
				$return = "?";
		}
		return $return;
	}
	
	private function replace_parameters($text,$header) {
		//replace all %* parameters
		
		return $text;
	}
	
}

?>