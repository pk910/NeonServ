<?php
require_once("cmd.class.php");

define("CMDFLAG_VALIDCHAN", 0x0001);
define("CMDFLAG_DATABASECHAN", 0x0002);
define("CMDFLAG_VALIDAUTH", 0x0004);
define("CMDFLAG_BOTONCHAN", 0x0008);
define("CMDFLAG_DATABASECHAN_DISABLED", 0x0010);

class CMDManager {
	
	public static function functionExists($name) {
		if(class_exists("cmd_".$name))
			return true;
		if(!HIPHOP_BUILD) {
			if(file_exists("cmd/cmd_".$name.".class.php")) {
				include_once("cmd_".$name.".class.php");
				if(class_exists("cmd_".$name)) {
					$class = "cmd_".$name;
					call_user_func($class."::init");
					return true;
				}
			}
		}
		return false;
	}
	
	public static function getFunctionArgs($name) {
		if(self::functionExists($name)) {
			$class = "cmd_".$name;
			return call_user_func($class."::get_forcedparams");
		} else
			return null;
	}
	
	public static function getFunctionDefaultArgs($name) {
		if(self::functionExists($name)) {
			$class = "cmd_".$name;
			return call_user_func($class."::get_defaultparams");
		} else
			return null;
	}
	
	public static function getFunctionFlags($name) {
		if(self::functionExists($name)) {
			$class = "cmd_".$name;
			return call_user_func($class."::get_forcedflags");
		} else
			return null;
	}
	
	public static function getFunctionMinArgs($name) {
		if(self::functionExists($name)) {
			$class = "cmd_".$name;
			return call_user_func($class."::get_min_params");
		} else
			return null;
	}
	
	public static function getInstance($name) {
		if(self::functionExists($name)) {
			$class = "cmd_".$name;
			return new $class;
		} else
			return null;
	}
	
}

?>