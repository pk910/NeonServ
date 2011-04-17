<?php
require_once("Table.class.php");


class Tools {
	
	public static function time2str($time, $anz = 9, $lang = DEFAULT_LANG) {
		$str="";
		if(!$anz) $anz=9;
		if($time>(60*60*24*365) && $anz > 0) {
			$anz--;
			$years=floor($time/(60*60*24*365));
			$str.=$years.lang::output($lang,"TIME_YEAR".($years != 1 ? "S" : ""),array());
			$time=$time-((60*60*24*365)*$years);
		}
		if($time>(60*60*24) && $anz > 0) {
			$anz--;
			$days=floor($time/(60*60*24));
			if($str != "") $str.=" ";
			$str.=$days.lang::output($lang,"TIME_DAY".($days != 1 ? "S" : ""),array());
			$time=$time-((60*60*24)*$days);
		}
		if($time>(60*60) && $anz > 0) {
			$anz--;
			$stunden=floor($time/(60*60));
			if($str != "") $str.=" ";
			$str.=$stunden.lang::output($lang,"TIME_HOUR".($stunden != 1 ? "S" : ""),array());
			$time=$time-((60*60)*$stunden);
		}
		if($time>(60) && $anz > 0) {
			$anz--;
			$min=floor($time/(60));
			if($str != "") $str.=" ";
			$str.=$min.lang::output($lang,"TIME_MINUTE".($min != 1 ? "S" : ""),array());
			$time=$time-((60)*$min);
		}
		if(($time>1 || $str == "") && $anz > 0){
			$anz--;
			if($str != "") $str.=" ";
			$str.=$time.lang::output($lang,"TIME_SECOND".($time != 1 ? "S" : ""),array());
		}
		return $str;
	}
	
	public static function preg_prepare($string,$wildcards = true,$pregstart = "#") {
		$in = array("\\","^",".","$","|","(",")","[","]","+","?","{","}",",",$pregstart);
		if(!$wildcards) array_push($in,"*");
		$out = array();
		foreach($in as $item) {
			$out[] = "\\".$item;
		}
		if($wildcards) { 
			array_push($in,"*");
			array_push($out,"(.*)");
		}
		$string = str_replace($in,$out,$string);
		return $string;
	}
	
	public static function generateBanmask($input) {
		if($input == "") return "";
		if(preg_match("#(.*)!(.*)@(.*)#i",$input)) {
			//x!y@z
			$exp=explode("!",$input);
			$exp2=explode("@",$exp[1]);
			return ($exp[0] == "" ? "*" : $exp[0])."!".($exp2[0] == "" ? "*" : $exp2[0])."@".($exp2[1] == "" ? "*" : $exp2[1]);
		} else if(preg_match("#(.*)@(.*)#i",$input)) {
			//y@z
			$exp=explode("@",$input);
			return "*!".($exp[0] == "" ? "*" : $exp[0])."@".($exp[1] == "" ? "*" : $exp[1]);
		} else if(preg_match("#(.*)!(.*)#i",$input)) {
			//x!y
			$exp=explode("!",$input);
			return ($exp[0] == "" ? "*" : $exp[0])."!".($exp[1] == "" ? "*" : $exp[1])."@*";
		} else if(preg_match("#^~(.*)#i",$input)) {
			//y
			return "*!".$input."@*";
		} else if(preg_match("#\.#i",$input)) {
			return "*!*@".$input;
		} else {
			//x
			return $input."!*@*";
		}
	}
	
	public static function generateUserBanmask($user,$hostonly = false) {
		if(!is_a($user,"IRC_User")) return null;
		//generate user banmask (unique)
		$hostexp = explode(".",$user->getHost());
		if(strlen($hostexp[count($hostexp)-1]) > 5 || $hostonly) { // >5 chars => it's NOT a TLD
			$mask = "*!*@".$user->getHost();
		} else {
			//check how many users are connected with this host
			$matchcount = 0;
			for($cuser = irc_cache::getUsers(); $cuser != null; $cuser = irc_cache::getUsers($cuser)) {
				if(strtolower($cuser->getHost()) == strtolower($user->getHost())) {
					$matchcount++;
					if($matchcount >= 5) { //trusted host
						break;
					}
				}
			}
			if($matchcount >= 5) {
				$mask = "*!".$user->getIdent()."@".$user->getHost();
			} else {
				$mask = "*!*@".$user->getHost();
			}
		}
		return $mask;
	}
	
	public static function debug_backtrace() {
		$backtrace = debug_backtrace();
		$output="";
		$i=0;
		foreach($backtrace as $trace) {
			$args=self::debug_backtrace_arg($trace['args'],true);
			$output.="#".$i."  ".(array_key_exists("class",$trace) ? $trace['class'].$trace['type'] : "").$trace['function']."(".$args.")".(array_key_exists("file",$trace) ? " called at [".$trace['file'].":".$trace['line']."]" : "")."\n";
			$i++;
		}
		return $output;
	}
	
	private static function debug_backtrace_arg($targs,$followarray) {
		$args="";
		foreach($targs as $arg) {
			if($args != "") $args.=", ";
			$args.=gettype($arg);
			if(is_object($arg)) {
				$args.=" ".get_class($arg);
			} elseif(is_string($arg)) {
				$args.=" \"".$arg."\"";
			} elseif(is_integer($arg) || is_float($arg)) {
				$args.=" ".$arg;
			} elseif(is_bool($arg)) {
				$args.=" ".($arg ? "true" : "false");
			} elseif(is_integer($arg)) {
				$args.=" ".$arg;
			} elseif(is_array($arg)) {
				$args.="[".count($arg)."] (".($followarray ? self::debug_backtrace_arg($arg,false) : "").")";
			}
		}
		return $args;
	}
	
	public static function readableByteUnit($bytes) {
		$unit=array('b','kb','mb','gb','tb','pb');
		$i=floor(log($bytes,1024));
		if($i<0) $i = 0;
		return @round($bytes/pow(1024,$i),2).' '.$unit[$i];
	}
	
	function str2time($duration,$from = null) {
		$str="";
		$dur=0;
		$mult=1;
		$duration=str_replace(" ","",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_YEARS'))."#i","y",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_YEAR'))."#i","y",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_MONTH'))."#i","M",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_MONTHS'))."#i","M",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_DAYS'))."#i","d",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_DAY'))."#i","d",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_HOURS'))."#i","h",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_HOUR'))."#i","h",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_MINUTES'))."#i","m",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_MINUTE'))."#i","m",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_SECONDS'))."#i","s",$duration);
		$duration=preg_replace("#".strtolower(lang::output(DEFAULT_LANG,'TIME_SECOND'))."#i","s",$duration);
		$user = Database::getUser($from);
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		if($lang != DEFAULT_LANG) {
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_YEARS'))."#i","y",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_YEAR'))."#i","y",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_MONTH'))."#i","M",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_MONTHS'))."#i","M",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_DAYS'))."#i","d",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_DAY'))."#i","d",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_HOURS'))."#i","h",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_HOUR'))."#i","h",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_MINUTES'))."#i","m",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_MINUTE'))."#i","m",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_SECONDS'))."#i","s",$duration);
			$duration=preg_replace("#".strtolower(lang::output($lang,'TIME_SECOND'))."#i","s",$duration);
		}
		for($i=0;$i<strlen($duration);$i++) {
			if(is_numeric($duration[$i])) {
				$str.=$duration[$i];
			} else if($duration[$i] != " ") {
				switch ($duration[$i]) {
					case "y":
						$mult=365*24*60*60;
						break;
					case "M":
						$mult=31*24*60*60;
						break;
					case "w":
						$mult=7*24*60*60;
						break;
					case "d":
						$mult=24*60*60;
						break;
					case "h":
						$mult=60*60;
						break;
					case "m":
						$mult=60;
						break;
					case "s":
						$mult=1;
						break;
					case "*":
						$mult=0;
						break;
					default:
						return null;
						break;
				}
				$dur=$dur+($str*$mult);
				$str="";
			}
		}
		$dur=$dur+$str;
		return $dur;
	}
	
}

?>