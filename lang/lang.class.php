<?php
require_once("Help.class.php");

define("DEFAULT_LANG",1);

class lang {
	public static $lang;
	private $langs;
	
	public function lang() {
		self::$lang = $this;
		$this->langs = array();
		$dh = opendir("./lang");
		while (($file = readdir($dh)) !== false) {
			if(preg_match("/([a-zA-Z]+).lang.php/", $file)) {
				$lang = array();
				if(HIPHOP_BUILD) {
					$phpcode = file_get_contents($file);
					eval($phpcode);
				} else include($file);
				$this->handleLang($lang);
			}
		}
		closedir($dh);
	}
	
	public static function output() {
		return self::$lang->langoutput(func_get_args());
	}
	
	public static function exists() {
		return self::$lang->langexists(func_get_args());
	}
	
	public function langoutput($args) {
		$lang = $args[0];
		$ident = $args[1];
		$args = array_slice($args,2,count($args));
		if(array_key_exists($lang,$this->langs) && array_key_exists($ident,$this->langs[$lang]))$text = $this->langs[$lang][$ident];
		elseif(array_key_exists($ident,$this->langs[DEFAULT_LANG])) $text = $this->langs[DEFAULT_LANG][$ident];
		else $text = "";
		$search = array("§b");
		$replace = array("\002");
		for($i=0;$i<count($args);$i++) {
			$search[] = "%s".($i+1);
			$replace[] = $args[$i];
		}
		$text=str_replace($search,$replace,$text);
		$text = vsprintf($text,$args);
		return $text;
	}
	
	public function langexists($args) {
		$lang = $args[0];
		$ident = $args[1];
		return array_key_exists($lang,$this->langs) && array_key_exists($ident,$this->langs[$lang]);
	}
	
	private function handleLang($lang) {
		$langid = 0;
		foreach($lang as $entry) {
			if($entry[0] == "id") {
				$langid = $entry[1];
				if(array_key_exists($langid,$this->langs)) break;
				$this->langs[$langid] = array();
			}
			if($langid == 0) continue;
			if($entry[0] == "help") {
				Help::init($langid,$entry[1]);
			}
			$this->langs[$langid][$entry[0]] = $entry[1];
		}
		return $langid;
	}
	
	public static function getLangID($name) {
		return self::$lang->_getLangID($name);
	}
	
	public function _getLangID($name) {
		foreach($this->langs as $langid => $lang) {
			if(strtolower($lang['name']) == strtolower($name)) return $langid;
			if(strtolower($lang['tag']) == strtolower($name)) return $langid;
		}
	}
	
	public static function getLanguages() {
		return self::$lang->_getLanguages();
	}
	
	public function _getLanguages() {
		$ids = array();
		foreach($this->langs as $langid => $lang) {
			$ids[] = $langid;
		}
		return $ids;
	}
	
}

?>