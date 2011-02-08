<?php

class Tools {
	
	
}

class Table {
	private $table;
	
	public function Table($colums) {
		$this->table = array();
		$this->table['set'] = array();
		$this->table['data'] = array();
		$this->table['set']['col'] = $colums;
		for($i = 0; $i < $table['set']['col']; $i++) {
			$this->table['set']['max'.$i] = 0;
		}
	}
	
	public static function add() {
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
	
	public static function end() {
		$space = "                                                                                       ";
		$output = array();
		for($i = 0; $i < $this->table['set']['col']-1; $i++) {
			$out = "";
			for($row = 0; $row < count($this->table['data']); $row++) {
				$this->table['data'][$row][$i] .= substr($space,0,strlen($this->table['data'][$row][$i])-$this->table['set']['max'.$i]+1);
				$out .= $this->table['data'][$row][$i];
			}
			$output[] = $out;
		}
		return $output;
	}
	
}

?>