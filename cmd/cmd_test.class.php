<?php

class cmd_test {
	public static $forcedparams = "%B %U %C %1";
	public static $defaultparams = "";
	public static $forcedflags = 0;
	public static $min_params = 1;
	
	public static function init() {
	}
	
	public function run_test($bot,$from,$chan,$arg) {
		WhoisHandler::checkUser($arg,$this,"test2",array($bot,$from,$chan,$arg));
	}
	
	public function test2($bot,$from,$chan,$arg,$whois) {
		$bot->send($chan,"triggered function run_test with arg = ".$arg."  ".($whois->found ? "found: ".$whois->auth : "not found"));
	}
	
}

?>