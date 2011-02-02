<?php

class CMDManager {
	
	public static function functionExists($name) {
		if(class_exists("cmd_".$name))
			return true;
		if(file_exists("cmd/cmd_".$name.".class.php")) {
			include_once("cmd_".$name.".class.php");
			if(class_exists("cmd_".$name))
				return true;
			}
		return false;
	}
	
	public static function getFunctionArgs($name) {
		if(self::functionExists($name)) {
			$class = "cmd_".$name;
			return $class::$parameters;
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