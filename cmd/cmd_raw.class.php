<?php

class cmd_raw extends cmd {
	public static $forcedparams = "%B";
	public static $defaultparams = "%1-";
	public static $forcedflags = 0;
	public static $min_params = 1;
	public static $require_access = 0;
	
	public static function init() {
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function run_raw($bot, $raw) {
		//access to this command is controlled by the database.
		$bot->send($raw);
	}
	
}

?>
