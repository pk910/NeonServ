<?php
require_once("HelpEntry.class.php");

class Help {
	private static $firstentry = array();
	
	public static function init($langID,$filename) {
		$file = file_get_contents("lang/".$filename);
		$file=str_replace("\n","",$file);
		$file=str_replace("\r","",$file);
		$file=str_replace("	"," ",$file);
		$file=str_replace("\");","\")\n",$file);
		$file=str_replace("\";","\"\n",$file);
		$exp=explode("\n",$file);
		$lastentry = null;
		for($i=0;$i<count($exp);$i++) {
			$expb=explode('"',$exp[$i],3);
			if(count($expb) < 3) continue;
			$name=$expb[1];
			$value=$expb[2];
			while($value[0] == " ") $value=substr($value,1,strlen($value));
			if($value[0] == "(") $value=substr($value,1,-1);
			if($value[0] == "\"") $value=substr($value,1,-1);
			$value=preg_replace("&\"( *),( *)\"&i","\n",$value);
			$value=str_replace("\$u","",$value);
			$value=str_replace("\$b","",$value);
			$value=str_replace("\$C","%BOTNICK",$value);
			$value=str_replace("\$S","%BOTNICK",$value);
			$entry = new HelpEntry($name,$value);
			if(!array_key_exists($langID,self::$firstentry) || self::$firstentry[$langID] == null) {
				self::$firstentry[$langID] = $entry;
			} else {
				if($lastentry == null) {
					for($centry = self::$firstentry[$langID]; $centry != null; $centry = $centry->nextentry) {
						if($centry->nextentry == null) {
							$lastentry = $centry;
							break;
						}
					}
				}
				$lastentry->nextentry = $entry;
			}
			$lastentry = $entry;
		}
	}
	
	public static function get($lang,$name) {
		if(!array_key_exists($lang,self::$firstentry) || self::$firstentry[$lang] == null) return null;
		for($centry = self::$firstentry[$lang]; $centry != null; $centry = $centry->nextentry) {
			if(strtolower($centry->getName()) == strtolower($name)) {
				return $centry->getValue();
			}
		}
		return null;
	}
}

?>