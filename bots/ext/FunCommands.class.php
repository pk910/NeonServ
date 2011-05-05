<?php
/* outsider fun commands class
 this is not a part of the regular bot set.
*/

class FunCommands { 
	
	//incoming command (triggered by modcmd)
	public function fireCommand($header) {
		if(!is_a($header,"CMDHeader")) return;
		$command = strtolower($header->command);
		$bot = $header->bot;
		$from = $header->from;
		$chan = $header->chan;
		$params = $header->allcutparams;
		//search fo a funcmd
		//parse funcmd -> parse_funcmd
		//send the output thrown by parse_funcmd
		$channel = Database::getChannel($chan);
		if($channel == null) return;
		$db_user = Database::getUser($from);
		$lang = ($db_user == null ? DEFAULT_LANG : $db_user->getLang());
		$result = $this->query("SELECT `text` FROM `funcmd` WHERE `cmd` = '".mysql_real_escape_string($command)."' AND (`lang` = '".$lang."'".($lang != DEFAULT_LANG ? " OR `lang` = '".DEFAULT_LANG."'" : "").") ORDER BY `lang` DESC");
		if(($funcmd = mysql_fetch_array($result)) == null) return;
		if($channel->getSetting("toys") == 1) {
			$out=$this->parse_funcmd($funcmd['text'],$header);
			foreach(explode("\$",$out) as $line) {
				$exp=explode(" ",$line,2);
				if($exp[0] == "ACTION") {
					$out=$exp[1];
				} else {
					$out=implode(" ",$exp);
				}
				$bot->send("NOTICE",$from,$out);
			}
		} else {
			$out=$this->parse_funcmd($funcmd['text'],$header);
			foreach(explode("\$",$out) as $line) {
				$exp=explode(" ",$line,2);
				if($exp[0] == "ACTION") {
					$out="\001ACTION ".$exp[1]."\001";
				} else {
					$out=implode(" ",$exp);
				}
				$bot->send($chan,$out);
			}
		}
	}
	
	private function query($query) {
		return Database::query($query);
	}
	
	private function fundata_get($chanid,$userid,$name) {
		$result = $this->query("SELECT `value` FROM `fundata` WHERE `uid` = '".mysql_real_escape_string($userid)."' AND `cid` = '".mysql_real_escape_string($chanid)."' AND `name` = '".mysql_real_escape_string($name)."'");
		if($row = mysql_fetch_array($result)) {
			return $row['value'];
		}
	}
	
	private function fundata_set($chanid,$userid,$name,$value) {
		$result = $this->query("SELECT `id`,`value` FROM `fundata` WHERE `uid` = '".mysql_real_escape_string($userid)."' AND `cid` = '".mysql_real_escape_string($chanid)."' AND `name` = '".mysql_real_escape_string($name)."'");
		if($row = mysql_fetch_array($result)) {
			if($value != $row['value']) {
				$this->query("UPDATE `fundata` SET `value` = '".mysql_real_escape_string($value)."' WHERE `id` = '".$row['id']."'");
			}
		} else {
			$this->query("INSERT INTO `fundata` (`uid`,`cid`,`name`,`value`) VALUES ('".mysql_real_escape_string($userid)."','".mysql_real_escape_string($chanid)."','".mysql_real_escape_string($name)."','".mysql_real_escape_string($value)."')");
		}
	}
	
	private function parse_funcmd($cmd,$header,$is_function = false) {
		$open = 0;
		$out = "";
		$special = "";
		for($i=0;$i<strlen($cmd);$i++) {
			if($cmd[$i] == "{") {
				$open++;
			} 
			if($open > 0) {
				$special.=$cmd[$i];
			} else {
				$out.=$cmd[$i];
			}
			if($cmd[$i] == "}") {
				$open--;
				if($open == 0) {
					$special=substr($special,1,strlen($special)-2);
					$out.=$this->parse_funcmd($special,$header,true);
					$special="";
				}
			}
		}
		if($is_function) {
			$exp=array();
			$s=false; $e=false;
			$t="";
			for($i=0;$i<strlen($out);$i++) {
				if($out[$i] == "\\" && !$e) {
					$e=true;
				} elseif($out[$i] == '"' && !$e) {
					$s = !$s;
				} elseif($out[$i] == ' ' && !$s && !$e) {
					$exp[]=$t;
					$t="";
				} else {
					$t.=$out[$i];
					$e=false;
				}
			}
			$exp[]=$t;
			$args=array_slice($exp,1);
			return $this->call_funcmd($exp[0],$args,$header);
		} else {
			return $this->replace_parameters($out,$header);
		}
	}
	
	private function call_funcmd($cmd,$args,$header) {
		//this function gets called for each subcommand triggered by the funcmd
		$return = null;
		switch(strtolower($cmd)) {
			//add subcommands
			case "getauth":
			case "save":
			case "get":
			case "limitchars":
			case "counter":
			case "random_str":
			case "random_int":
			case "random_int_save":
			case "hash":
			case "random_str_hash":
				$args = $this->replace_parameters($args,$header);
				call_user_func_array(array($this, "funcmd_".strtolower($cmd)),$args);
				break;
			default:
				$return = "?";
		}
		return $return;
	}
	
	private function replace_parameters($text,$header) {
		if(is_array($text)) {
			foreach($text as &$part) {
				$part = $this->replace_parameters($part, $header);
			}
			return $text;
		}
		//replace all %* parameters
		$cmd=str_replace("%n",$header->from->getNick(),$text);
		$cmd=str_replace("%c",$header->chan->getName(),$cmd);
		$args = $header->allcutparams;
		for($i=1;$i<=6;$i++) {
			$all=implode(" ",array_slice($args,($i-1)));
			$arg = (array_key_exists($i-1,$args) ? $args[$i-1] : null);
			$cmd=str_replace("%".$i."|n",($arg ? $arg : $header->from->getNick()),$cmd);
			$cmd=str_replace("%".$i."-",$all,$cmd);
			$cmd=str_replace("%".$i,$arg,$cmd);
		}
		return $cmd;
	}
	
	
	function funcmd_getauth($nick) {
		$user = irc_cache::getUserByNick($nick);
		if($user != null) {
			$auth = $user->getAuth();
		}
		if($auth == null) $auth="0";
		return $auth;
	}
	
	function funcmd_save($chan,$auth,$name,$value) {
		$db_user = Database::getUser($auth);
		if($db_user == null && $auth != "*" && $auth != "0") {
			$db_user = Database::newUser($auth);
		}
		$userid = ($db_user == null ? 0 : $db_user->getID());
		$db_channel = Database::getChannel($chan);
		$chanid = ($db_channel == null ? 0 : $db_channel->getID());
		$this->fundata_set($chanid,$userid,$name,$value);
		return $value;
	}
 
	function funcmd_get($chan,$auth,$name) {
		$db_user = Database::getUser($auth);
		if($db_user == null && $auth != "*" && $auth != "0") {
			$db_user = Database::newUser($auth);
		}
		$userid = ($db_user == null ? 0 : $db_user->getID());
		$db_channel = Database::getChannel($chan);
		$chanid = ($db_channel == null ? 0 : $db_channel->getID());
		return $this->fundata_get($chanid,$userid,$name);
	}
	
	function funcmd_limitchars($text,$chars) {
		for($i=0;$i<strlen($text);$i++) {
			$f=false;
			for($a=0;$a<strlen($chars);$a++) {
				if($chars[$a] == $text[$i]) $f=true;
			}
			if($f) $ret.=$text[$i];
		}
		return $ret;
	}
	
	function funcmd_counter($chan,$auth,$name,$incr) {
		$val=$this->funcmd_get($chan,$auth,$name);
		$val=$val + $incr;
		return $this->funcmd_save($chan,$auth,$name,$val);
	}
	
	function funcmd_random_str() {
		$args = func_get_args();
		$rnd=rand(0,(count($args)-1));
		return $args[$rnd];
	}
	
	function funcmd_random_int($min,$max) {
		$rnd=rand($min,$max);
		return $rnd;
	}
	
	function funcmd_random_int_save($min,$max,$chan,$auth,$name) {
		if(($value = $this->funcmd_get($chan,$auth,$name)) != null) {
			return $value;
		}
		$value=rand($min,$max);
		$this->funcmd_save($chan,$auth,$name,$value);
		return $value;
	}
	
	function funcmd_hash() {
		return substr(md5(implode(" ",func_get_args())),0,5);
	}
	
	function funcmd_random_str_hash() {
		$all = func_get_args();
		$args=array_slice($all,1);
		if(($value = $this->funcmd_get(null,null,strtolower('hash_'.$all[0]))) != null) {
			$rnd = $value;
		} else {
			$rnd=rand(0,(count($args)-1));
			$this->funcmd_save(null,null,strtolower('hash_'.$all[0]),$rnd);
		}
		return $args[$rnd];
	}
	
}

?>