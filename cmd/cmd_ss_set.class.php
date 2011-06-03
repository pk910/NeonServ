<?php

class cmd_ss_set extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1 %2-";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "#setters";
	private $lang,$user,$access,$textbot,$bot;
	const VALID_FUNCTION = 0x0001;
	const VALID_STRING = 0x0002;
	const VALID_ACCESS = 0x0004;
	const VALID_NO501 = 0x0008;
	const VALID_OPTIONS = 0x0010;
	const VALID_NUMERIC = 0x0020;
	const VALID_BOOLEAN = 0x0040;
	const VALID_LIMITS = 0x0080;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN | CMDFLAG_VALIDAUTH;
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_ss_set($bot, $from, $chan, $channel, $setting, $value) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->bot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->access =($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($setting == "" || strtolower($setting) == "help") {
			//list all settings
			$lines = $this->listSettings($channel, (strtolower($setting) == "help"));
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_SETTINGS"));
			foreach($lines as $line) {
				$this->textbot->send("NOTICE",$from,$line);
			}
			if(strtolower($setting) != "help")
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_HELP",""));
		} else {
			//set a setting
			if($value != "" && $this->access < $channel->getSetting("setters") && ($this->user == null || !$this->user->getGodMode())) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"ACCESS_DENIED",$channel->getName()));
				return;
			}
			if($value == "") $value = NULL;
			$this->setSetting($bot,$from,$chan,$channel,strtolower($setting),$value);
		}
	}
	
	public function setSetting($bot,$from,$chan,$channel,$setting,$newvalue) {
		//find setting
		$settings = $this->getSettings();
		foreach($settings as $csetting) {
			if(strtolower($csetting['name']) == strtolower($setting)) {
				$setting = $csetting;
				break;
			}
		}
		if(!is_array($setting)) {
			//unknown setting!
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_UNKNOWN",$setting));
			return;
		}
		//get the current value
		if(($setting['valid'] & self::VALID_FUNCTION) > 0) {
			$function = $setting['function'];
			$value = call_user_func_array(array($this,$function),array($channel));
		} else {
			$value = $channel->getSetting($setting['field']);
		}
		if($newvalue != "") {
			$oldvalue = $value;
			//change value
			if(($setting['valid'] & self::VALID_ACCESS) > 0) {
				$maxaccess = ($this->access == 500 && ($setting['valid'] & self::VALID_NO501) == 0 ? 501 : $this->access);
				if(!is_numeric($newvalue) || ($newvalue = round($newvalue,0)) > $maxaccess) {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_HIGH_ACCESS"));
					return;
				}
				if($oldvalue > $this->access && $this->access != 500 && ($this->user == null || !$this->user->getGodMode())) {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_LOW_ACCESS"));
					return;
				}
				if($newvalue < 0) $newvalue = 0;
				if($newvalue > 501) $newvalue = 501; //prevent abusing of global access ;)
			}
			if(($setting['valid'] & self::VALID_BOOLEAN) > 0) {
				if(strtolower($newvalue) == "on") $newvalue = "1";
				if(strtolower($newvalue) == "off") $newvalue = "0";
				if($newvalue != "1" && $newvalue != "0") {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_BINARY",$newvalue));
					return;
				}
			}
			if(($setting['valid'] & self::VALID_NUMERIC) > 0) {
				if(!is_numeric($newvalue)) {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_INTEGER",$newvalue));
					return;
				}
			}
			if(($setting['valid'] & self::VALID_STRING) > 0) {
				if($newvalue == "*") $newvalue = "";
			}
			if(($setting['valid'] & self::VALID_OPTIONS) > 0) {
				$maxvalue = $setting['options'];
				if(!is_numeric($newvalue) || ($newvalue = round($newvalue,0)) > $maxvalue-1) {
					$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_OPTIONS",$newvalue,$setting['name']));
					for($i=0;$i<$maxvalue;$i++) {
						if(lang::exists($this->lang,"SSET_OPTION_".strtoupper($setting['name'])."_".$i)) {
							$this->textbot->send("NOTICE",$from,"\002".$i."\002 - ".lang::output($this->lang,"SSET_OPTION_".strtoupper($setting['name'])."_".$value));
						}
					}
					return;
				}
			}
			if(($setting['valid'] & self::VALID_FUNCTION) > 0) {
				$function = $setting['function'];
				$value = call_user_func_array(array($this,$function),array($channel,$from,$newvalue));
			} else {
				$channel->setSetting($setting['field'],$newvalue);
				$value = $newvalue;
			}
			$this->fireEvent(); //event entry
		}
		$description = null;
		if(($setting['valid'] & (self::VALID_OPTIONS | self::VALID_BOOLEAN)) > 0) {
			if(lang::exists($this->lang,"SSET_OPTION_".strtoupper($setting['name'])."_".$value)) {
					$description = lang::output($this->lang,"SSET_OPTION_".strtoupper($setting['name'])."_".$value);
			}
		}
		if($description == null) {
			if(lang::exists($this->lang,"SSET_HELP_".strtoupper($setting['name']))) {
				$description = lang::output($this->lang,"SSET_HELP_".strtoupper($setting['name']));
			}
		}
		$this->textbot->send("NOTICE",$from,"\002".strtoupper($setting['name'])."\002  ".$value.($description == null ? "" : "   ".$description));
	}
	
	public function listSettings($channel,$help = false) {
		$table = new Table(($help ? 3 : 2));
		$table->setBold(0);
		$settings = $this->getSettings();
		foreach($settings as $setting) {
			if(($setting['valid'] & self::VALID_FUNCTION) > 0) {
				$function = $setting['function'];
				$value = call_user_func_array(array($this,$function),array($channel));
			} else {
				$value = $channel->getSetting($setting['field']);
			}
			$helpmsg = null;
			$description = "";
			if(($setting['valid'] & (self::VALID_OPTIONS | self::VALID_BOOLEAN)) > 0) {
				if(lang::exists($this->lang,"SSET_OPTION_".strtoupper($setting['name'])."_".$value)) {
					$description = lang::output($this->lang,"SSET_OPTION_".strtoupper($setting['name'])."_".$value);
				}
			}
			if($help) {
				if($description) {
					$helpmsg = $description;
					$description = "";
				} else if(lang::exists($this->lang,"SSET_HELP_".strtoupper($setting['name']))) {
					$helpmsg = lang::output($this->lang,"SSET_HELP_".strtoupper($setting['name']));
				} else
					$helpmsg = "";
			}
			if(($setting['valid'] & self::VALID_STRING) > 0)
				$table->add($setting['name'],$value.($description != "" ? " - ".$description : ""));
			else
				$table->add($setting['name'],$value.($description != "" ? " - ".$description : ""),$helpmsg);
		}
		return $table->end();
	}
	
	private function getSettings() {
		$settings = array();
		$i=1;
		$settings[$i]['name'] = "Trigger";
		$settings[$i]['valid'] = self::VALID_FUNCTION;
		$settings[$i]['function'] = "trigger";
		
		$i++;
		$settings[$i]['name']="SpamLimit";
		$settings[$i]['field']="maxrepeat";
		$settings[$i]['valid']=self::VALID_OPTIONS;
		$settings[$i]['options']=4; //0,1,2,3
		
		$i++;
		$settings[$i]['name']="SpamReaction";
		$settings[$i]['field']="repeatreaction";
		$settings[$i]['valid']=self::VALID_OPTIONS;
		$settings[$i]['options']=5; //0,1,2,3,4
		
		$i++;
		$settings[$i]['name']="FloodReaction";
		$settings[$i]['field']="floodreaction";
		$settings[$i]['valid']=self::VALID_OPTIONS;
		$settings[$i]['options']=5; //0,1,2,3,4
		
		$i++;
		$settings[$i]['name']="JoinFloodReaction";
		$settings[$i]['field']="joinreaction";
		$settings[$i]['valid']=self::VALID_OPTIONS;
		$settings[$i]['options']=5; //0,1,2,3,4
		
		$i++;
		$settings[$i]['name']="SpamScan";
		$settings[$i]['valid']=self::VALID_BOOLEAN | self::VALID_FUNCTION;
		$settings[$i]['function'] = "spamscan";
		
		$i++;
		$settings[$i]['name']="FloodScan";
		$settings[$i]['valid']=self::VALID_BOOLEAN | self::VALID_FUNCTION;
		$settings[$i]['function'] = "floodscan";
		
		$i++;
		$settings[$i]['name']="JoinFloodScan";
		$settings[$i]['valid']=self::VALID_BOOLEAN | self::VALID_FUNCTION;
		$settings[$i]['function'] = "joinscan";
		
		$i++;
		$settings[$i]['name']="BotnetScan";
		$settings[$i]['valid']=self::VALID_BOOLEAN | self::VALID_FUNCTION;
		$settings[$i]['function'] = "botnetscan";
		
		$i++;
		$settings[$i]['name']="ScanChanOps";
		$settings[$i]['valid']=self::VALID_BOOLEAN | self::VALID_FUNCTION;
		$settings[$i]['function'] = "scanops";
		
		$i++;
		$settings[$i]['name']="ScanVoiced";
		$settings[$i]['valid']=self::VALID_BOOLEAN | self::VALID_FUNCTION;
		$settings[$i]['function'] = "scanvoice";
		
		$i++;
		$settings[$i]['name']="ExceptLevel";
		$settings[$i]['field']="scanexcept";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="FloodSensibility";
		$settings[$i]['valid']=self::VALID_FUNCTION;
		$settings[$i]['function'] = "floodtime";
		
		$i++;
		$settings[$i]['name']="JoinSensibility";
		$settings[$i]['valid']=self::VALID_FUNCTION;
		$settings[$i]['function'] = "jointime";
		
		return $settings;
	}
	
	private function trigger($channel,$from = null, $value = null) {
		$irc_channel = irc_cache::getChannel($channel->getName());
		if($irc_channel == null) $irc_channel = new IRC_Channel($channel->getName());
		if($value) {
			Database::setChannelTrigger($this->bot,$irc_channel,$value);
		}
		return Database::getChannelTrigger($this->bot,$irc_channel);
	}
	
	private function scanner($channel, $flag, $from = null, $value = null) {
		$flags = $channel->getSetting("scanstate");
		if($value != null) {
			if($value == "1")
				$flags |= $flag;
			else
				$flags &= ~$flag;
			$channel->setSetting("scanstate",$flags);
		}
		return (($flags & $flag) > 0 ? "1" : "0");
	}
	
	private function spamscan($channel, $from = null, $value = null) {
		return $this->scanner($channel, SPAMSERV_SCAN_SPAM, $from, $value);
	}
	
	private function floodscan($channel, $from = null, $value = null) {
		return $this->scanner($channel, SPAMSERV_SCAN_FLOOD, $from, $value);
	}
	
	private function joinscan($channel, $from = null, $value = null) {
		return $this->scanner($channel, SPAMSERV_SCAN_JOIN, $from, $value);
	}
	
	private function botnetscan($channel, $from = null, $value = null) {
		return $this->scanner($channel, SPAMSERV_SCAN_BOTNET, $from, $value);
	}
	
	private function scanops($channel, $from = null, $value = null) {
		return $this->scanner($channel, SPAMSERV_SCAN_CHANOPS, $from, $value);
	}
	
	private function scanvoice($channel, $from = null, $value = null) {
		return $this->scanner($channel, SPAMSERV_SCAN_VOICED, $from, $value);
	}
	
	private function sensibility($channel, $countfield, $timefield, $from = null, $value = null) {
		if($value != null) {
			$valexp = explode(":", $value);
			if(count($valexp) != 2 || !is_numeric($valexp[0]) || !is_numeric($valexp[1])) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SS_SET_SENSIBILITY",$value));
			} else if($valexp[1] > SPAMSERV_LIMIT_TIME) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SS_SET_HIGH",$value,"SPAMSERV_LIMIT_TIME"));
			} else {
				$channel->setSetting($countfield,$valexp[0]);
				$channel->setSetting($timefield,$valexp[1]);
			}
		}
		return $channel->getSetting($countfield).":".$channel->getSetting($timefield);
		
	}
	
	private function floodtime($channel, $from = null, $value = null) {
		return $this->sensibility($channel, "maxflood", "floodtime", $from, $value);
	}
	
	private function jointime($channel, $from = null, $value = null) {
		return $this->sensibility($channel, "maxjoin", "jointime", $from, $value);
	}
	
}

?>