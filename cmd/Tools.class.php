<?php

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
		} else {
			//x
			return $input."!*@*";
		}
	}
	
}

class Table {
	private $table;
	
	public function Table($colums) {
		$this->table = array();
		$this->table['set'] = array();
		$this->table['data'] = array();
		$this->table['set']['col'] = $colums;
		for($i = 0; $i < $this->table['set']['col']; $i++) {
			$this->table['set']['max'.$i] = 0;
		}
	}
	
	public function add() {
		$args = func_get_args();
		if(count($args) < $this->table['set']['col']) return;
		$row = array();
		for($i = 0; $i < $this->table['set']['col']; $i++) {
			$row[] = $args[$i];
			if(strlen($args[$i]) > $this->table['set']['max'.$i]) $this->table['set']['max'.$i] = strlen($args[$i]);
		}
		$this->table['data'][] = $row;
		return true;
	}
	
	public function end() {
		$space = "                                                                                       ";
		$output = array();
		for($row = 0; $row < count($this->table['data']); $row++) {
			$out = "";
			for($i = 0; $i < $this->table['set']['col']; $i++) {
				$this->table['data'][$row][$i] .= substr($space,0,$this->table['set']['max'.$i] - strlen($this->table['data'][$row][$i]) + 1);
				$out .= $this->table['data'][$row][$i];
			}
			$output[] = $out;
		}
		return $output;
	}
	
}

?>