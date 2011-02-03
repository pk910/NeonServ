<?php

class lang {
	public static $lang;
	private $lang;
	
	public function lang() {
		self::$lang = $this;
		$this->lang = array();
		$dh = opendir("./lang");
		while (($file = readdir($dh)) !== false) {
			if(preg_match("/([a-zA-Z]+).lang.php/", $file)) {
				$lang = array();
				include($file);
				$this->handleLang($lang);
			}
		}
		closedir($dh);
	}
	
	public static function output() {
		return self::$lang->output(func_get_args());
	}
	
	public function output($args) {
		$lang = $args[0];
		$ident = $args[1];
		$args = array_slice($args,2,count($args));
		$text = $this->lang[$lang][$ident];
		if(!$text) $text = $this->lang[LANG_COM][$ident];
		for($i=0;$i<count($args);$i++) {
			$text=str_replace("%s".($i+1),$args[$i],$text);
		}
		$text = vsprintf($text,$args);
		return $text;
	}
	
	private function handleLang($lang) {
		$langid = 0;
		foreach($lang as $entry) {
			if($entry[0] == "id") {
				$langid = $entry[1];
				if($this->lang[$langid]) break;
				$this->lang[$langid] = array();
			}
			if($langid == 0) continue;
			$this->lang[$langid][$entry[0]] = $entry[1];
		}
	}
	
}

?>