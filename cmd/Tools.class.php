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