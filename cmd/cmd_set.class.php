<?php

class cmd_set {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1 %2-";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "#staticban";
	private $lang,$user,$access,$textbot;
	const VALID_FUNCTION = 0x0001;
	const VALID_STRING = 0x0002;
	const VALID_ACCESS = 0x0004;
	const VALID_NO501 = 0x0008;
	const VALID_OPTIONS = 0x0010;
	const VALID_NUMERIC = 0x0020;
	const VALID_BOOLEAN = 0x0040;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDCHAN | CMDFLAG_DATABASECHAN | CMDFLAG_VALIDAUTH;
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_set($bot, $from, $chan, $channel, $setting, $value) {
		if($this->textbot == null) $this->textbot = $bot;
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
	
	public function setSetting($bot,$from,$chan,$channel,$setting,$value) {
		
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
				if(lang::exists($this->lang,"SET_OPTION_".strtoupper($setting['name'])."_".$value)) {
					$description = lang::output($this->lang,"SET_OPTION_".strtoupper($setting['name'])."_".$value);
				}
			}
			if($help) {
				if($description) {
					$helpmsg = $description;
					$description = "";
				} else if(lang::exists($this->lang,"SET_HELP_".strtoupper($setting['name']))) {
					$helpmsg = lang::output($this->lang,"SET_HELP_".strtoupper($setting['name']));
				} else
					$helpmsg = "";
			}
			if(($setting['valid'] & self::VALID_STRING) > 0)
				$table->add(strtoupper($setting['name']),$value.($description != "" ? " - ".$description : ""));
			else
				$table->add(strtoupper($setting['name']),$value.($description != "" ? " - ".$description : ""),$helpmsg);
		}
		return $table->end();
	}
	
	private function getSettings() {
		$settings = array();
		$i=1;
		$settings[$i]['name'] = "trigger";
		$settings[$i]['valid'] = self::VALID_FUNCTION;
		$settings[$i]['function'] = "trigger"; //TODO
		
		$i++;
		$settings[$i]['name']="defaulttopic";
		$settings[$i]['field']="defaulttopic";
		$settings[$i]['valid']=self::VALID_STRING;
		
		$i++;
		$settings[$i]['name']="topicmask";
		$settings[$i]['field']="topicmask";
		$settings[$i]['valid']=self::VALID_STRING;
		
		$i++;
		$settings[$i]['name']="greeting";
		$settings[$i]['field']="greeting";
		$settings[$i]['valid']=self::VALID_STRING;
		
		$i++;
		$settings[$i]['name']="usergreeting";
		$settings[$i]['field']="usergreeting";
		$settings[$i]['valid']=self::VALID_STRING;
		
		$i++;
		$settings[$i]['name']="userinfo";
		$settings[$i]['field']="userinfo";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="wipeinfo";
		$settings[$i]['field']="wipeinfo";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="modes";
		$settings[$i]['field']="modes";
		$settings[$i]['valid']=self::VALID_FUNCTION;
		$settings[$i]['function'] = "modes"; //TODO
		
		$i++;
		$settings[$i]['name']="inviteme";
		$settings[$i]['field']="getinvite";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="giveops";
		$settings[$i]['field']="getop";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="givevoice";
		$settings[$i]['field']="getvoice";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="enfops";
		$settings[$i]['field']="canop";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="enfvoice";
		$settings[$i]['field']="canvoice";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="kick";
		$settings[$i]['field']="cankick";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="ban";
		$settings[$i]['field']="canban";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="staticban";
		$settings[$i]['field']="staticban";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="pubcmd"; 
		$settings[$i]['field']="pubcmd";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="enfmodes";
		$settings[$i]['field']="enfmodes";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="enftopic";
		$settings[$i]['field']="enftopic";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="topicsnarf";
		$settings[$i]['field']="topicsnarf";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="changetopic";
		$settings[$i]['field']="changetopic";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="setters";
		$settings[$i]['field']="setters";
		$settings[$i]['valid']=self::VALID_ACCESS | self::VALID_NO501;
		
		$i++;
		$settings[$i]['name']="adduser";
		$settings[$i]['field']="canadd";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="deluser";
		$settings[$i]['field']="candel";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="clvl";
		$settings[$i]['field']="canclvl";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="resync";
		$settings[$i]['field']="canresync";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="suspend";
		$settings[$i]['field']="cansuspend";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="noticeusers";
		$settings[$i]['field']="notice";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="noticereaction";
		$settings[$i]['field']="noticereaction";
		$settings[$i]['valid']=self::VALID_OPTIONS;
		$settings[$i]['options']=4; //0,1,2,3
		
		$i++;
		$settings[$i]['name']="ctcpusers";
		$settings[$i]['field']="ctcp";
		$settings[$i]['valid']=self::VALID_ACCESS;
		
		$i++;
		$settings[$i]['name']="ctcpreaction";
		$settings[$i]['field']="ctcpreaction";
		$settings[$i]['valid']=self::VALID_OPTIONS;
		$settings[$i]['options']=4; //0,1,2,3
		
		$i++;
		$settings[$i]['name']="protect";
		$settings[$i]['field']="protect";
		$settings[$i]['valid']=self::VALID_OPTIONS;
		$settings[$i]['options']=4; //0,1,2,3
		
		/* // excluded right now
		$i++;
		$settings[$i]['name']="toys";
		$settings[$i]['field']="toys";
		$settings[$i]['valid']="0|1|2";
		*/
		
		/* // excluded right now
		$i++;
		$settings[$i]['name']="antibotnet";
		$settings[$i]['field']="botnet";
		$settings[$i]['valid']=self::VALID_BOOLEAN;
		*/
		
		$i++;
		$settings[$i]['name']="dynlimit";
		$settings[$i]['field']="dynlimit";
		$settings[$i]['valid']=self::VALID_NUMERIC | self::VALID_FUNCTION;
		$settings[$i]['function'] = "dynlimit"; //TODO
		
		$i++;
		$settings[$i]['name']="nodelete";
		$settings[$i]['field']="nodelete";
		$settings[$i]['valid']=self::VALID_BOOLEAN | self::VALID_FUNCTION;
		$settings[$i]['function']="nodelete"; //TODO
		
		$i++;
		$settings[$i]['name']="nogaccess";
		$settings[$i]['field']="nogaccess";
		$settings[$i]['valid']=self::VALID_BOOLEAN | self::VALID_FUNCTION;
		$settings[$i]['function']="nogaccess"; //TODO
		
		return $settings;
	}
	
	private function dynlimit($channel,$from = null, $value = null) {
		return $channel->getSetting("dynlimit");
	}
	
	private function nodelete($channel,$from = null, $value = null) {
		return $channel->getSetting("nodelete");
	}
	
	private function nogaccess($channel,$from = null, $value = null) {
		return $channel->getSetting("nogaccess");
	}
	
	private function trigger($channel,$from = null, $value = null) {
		return "+";
	}
	
	private function modes($channel,$from = null, $value = null) {
		return "-";
	}
	
}

?>