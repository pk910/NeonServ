<?php

class cmd_uset extends cmd {
	public static $forcedparams = "%B %U %C %DC";
	public static $defaultparams = "%1 %2-";
	public static $forcedflags = 0;
	public static $min_params = 0;
	public static $require_access = "1";
	private static $global_settings,$local_settings;
	private $lang,$user,$access,$textbot;
	
	public static function init() {
		self::$forcedflags = CMDFLAG_VALIDAUTH;
		self::$global_settings = array(
			"language" => "uset_language"
		);
		self::$local_settings = array(
			"noinvite" => "uset_noinvite",
			"autoinvite" => "uset_autoinvite",
			"noautoop" => "uset_noautoop",
			"info" => "uset_info"
		);
	}
	
	public static function get_forcedparams() { return self::$forcedparams; }
	public static function get_defaultparams() { return self::$defaultparams; }
	public static function get_forcedflags() { return self::$forcedflags; }
	public static function get_min_params() { return self::$min_params; }
	public static function get_require_access() { return self::$require_access; }
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_uset($bot, $from, $chan, $channel, $setting, $value) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		$this->access =($this->user == null ? 0 : $this->user->getChannelAccess($channel));
		if($setting == "" || strtolower($setting) == "help") {
			//list all settings
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USET_TOP1"));
			foreach(self::$global_settings as $func) {
				$this->$func($bot,$from,$this->user,null);
			}
			if($channel != null) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USET_TOP2"));
				foreach(self::$local_settings as $func) {
					$this->$func($bot,$from,$this->user,$channel,null);
				}
			}
		} else {
			//set a setting
			$triggered = false;
			foreach(self::$global_settings as $name => $func) {
				if(strtolower($name) == strtolower($setting)) {
					$this->$func($bot,$from,$this->user,$value);
					$triggered = true;
					break;
				}
			}
			foreach(self::$local_settings as $name => $func) {
				if(strtolower($name) == strtolower($setting)) {
					$this->$func($bot,$from,$this->user,$channel,$value);
					$triggered = true;
					break;
				}
			}
			if(!$triggered) {
				//unknown setting
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USET_UNKNOWN",$setting));
			}
		}
	}
	
	private function uset_language($bot,$from,$user,$value) {
		if($value != null) {
			$lang = lang::getLangID($value);
			if(!$lang) {
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USET_LANGUAGE_UNKNOWN",$value));
				return;
			}
			if($user == null) {
				//create an user
				if($from->getAuth() == null) return; //shouldn't happen ever (assert)
				$user = Database::newUser($from->getAuth());
			}
			$user->setLang($lang);
		}
		$lang = ($user == null ? DEFAULT_LANG : $user->getLang());
		$this->textbot->send("NOTICE",$from,"Language    ".lang::output($lang,"name"));
		if($value == null) {
			$langstr = "";
			foreach(lang::getLanguages() as $language) {
				if($langstr != "") $langstr.=", ";
				$langstr.=lang::output($language,"name")." (".lang::output($language,"tag").")";
			}
			$this->textbot->send("NOTICE",$from,"  ".$langstr);
		}
	}
	
	private function uset_noinvite($bot,$from,$user,$channel,$value) {
		if($channel == null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USET_UNKNOWN","noinvite"));
			return;
		}
		if($value != null) {
			if($value == "on" || $value == "1") {
				$value = true;
			} elseif($value == "off" || $value == "0") {
				$value = false;
			} else {
				//unknown binary value.
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_BINARY",$value));
				return;
			}
			if($value && $user == null) {
				//create an user
				if($from->getAuth() == null) return; //shouldn't happen ever (assert)
				Database::newUser($from->getAuth());
			}
			Database::setNoInvite($user,$channel,$value);
		}
		$is_noinvite = ($user != null ? Database::isNoInvite($user,$channel) : false);
		$this->textbot->send("NOTICE",$from,"NoInvite    ".($is_noinvite ? "on" : "off"));
	}
	
	private function uset_autoinvite($bot,$from,$user,$channel,$value) {
		if($channel == null || $user == null || ($chanuser = $user->getChannel($channel)) == null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USET_UNKNOWN","autoinvite"));
			return;
		}
		if($value != null) {
			if($value == "on" || $value == "1") {
				$value = true;
			} elseif($value == "off" || $value == "0") {
				$value = false;
			} else {
				//unknown binary value.
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_BINARY",$value));
				return;
			}
			$chanuser->setAutoInvite($value);
		}
		$is_autoinvite = $chanuser->isAutoInvite();
		$this->textbot->send("NOTICE",$from,"AutoInvite  ".($is_autoinvite ? "on" : "off"));
	}
	
	private function uset_noautoop($bot,$from,$user,$channel,$value) {
		if($channel == null || $user == null || ($chanuser = $user->getChannel($channel)) == null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USET_UNKNOWN","noautoop"));
			return;
		}
		if($value != null) {
			if($value == "on" || $value == "1") {
				$value = true;
			} elseif($value == "off" || $value == "0") {
				$value = false;
			} else {
				//unknown binary value.
				$this->textbot->send("NOTICE",$from,lang::output($this->lang,"SET_BINARY",$value));
				return;
			}
			$chanuser->setNoAutoOp($value);
		}
		$is_noautoop = $chanuser->isNoAutoOp();
		$this->textbot->send("NOTICE",$from,"NoAutoOp    ".($is_noautoop ? "on" : "off"));
	}
	
	private function uset_info($bot,$from,$user,$channel,$value) {
		if($channel == null || $user == null || ($chanuser = $user->getChannel($channel)) == null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USET_UNKNOWN","info"));
			return;
		}
		if($value != null) {
			if($value == "*") {
				$value = "";
			}
			$chanuser->setInfoLine($value);
		}
		$infoline = $chanuser->getInfoLine();
		$this->textbot->send("NOTICE",$from,"Info        ".$infoline);
	}
	
}

?>