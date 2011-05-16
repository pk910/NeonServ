<?php

class cmd_raw extends cmd {
	public static $forcedparams = "%B";
	public static $defaultparams = "%1-";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = 0;
	
	public static function init() {
	}
	
	public function run_raw($bot, $raw) {
		//access to this command is controlled by the database.
		$bot->send($raw);
	}
	
}

?>
