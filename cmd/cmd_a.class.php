<?php

class cmd_a {
	public static $forcedparams = "%B %U %DC";
	public static $defaultparams = "%1";
	public static $forcedflags = 0;
	public static $min_params = 0;
	private $lang,$user,$textbot;
	
	public static function init() {
	}
	
	public function settextbot($bot) {
		$this->textbot = $bot;
	}
	
	public function run_a($bot, $from, $channel, $target) {
		if($this->textbot == null) $this->textbot = $bot;
		$this->user = Database::getUser($from);
		$this->lang = ($this->user == null ? DEFAULT_LANG : $this->user->getLang());
		if($target == "" || strtolower($target) == strtolower($from->getNick())) {
			$this->showAccess($bot,$from,$channel,$from->getAuth(),$from->getNick());
		} else if($target[0] == "*") {
			WhoisHandler::checkUser(substr($target,1),$this,"checkedAuth",array($bot, $from, $channel));
		} else {
			WhoisHandler::getAuth($target,$this,"checkedUser",array($bot, $from, $channel));
		}
	}
	
	public function checkedAuth($bot, $from, $channel, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"AUTH_NOT_EXIST",$whois->auth));
			return;
		}
		$this->showAccess($bot,$from,$channel,$whois->auth);
	}
	
	public function checkedUser($bot, $from, $channel, $whois) {
		if(!$whois->found) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_EXIST",$whois->getAuthUser->getNick()));
			return;
		}
		$this->showAccess($bot,$from,$channel,$whois->getAuthUser->getAuth(),$whois->getAuthUser->getNick());
	}
	
	public function showAccess($bot,$from,$channel,$auth,$nick = null) {
		if($auth == null && $nick != null) {
			$this->textbot->send("NOTICE",$from,lang::output($this->lang,"USER_NOT_AUTHED",$nick));
			return;
		}
		$user = Database::getUser($auth);
		if($user == null) {
			//dummy output -> 0 access
			if($nick == null)  
				$out = lang::output($this->lang,"A_KNOWN_AUTH",$auth,0,$channel->getName());
			else
				$out = lang::output($this->lang,"A_KNOWN_NICK",$nick,$auth,0,$channel->getName());
			$this->textbot->send("NOTICE",$from,$out);
			return;
		}
		$chanuser = $user->getChannel($channel);
		if($chanuser == null)
			$access = 0;
		else
			$access = $chanuser->getAccess();
		$godmode = $user->getGodMode();
		if($nick == null)  
			$out = lang::output($this->lang,($godmode ? "A_KNOWN_AUTH_GOD" : "A_KNOWN_AUTH"),$auth,$access,$channel->getName());
		else
			$out = lang::output($this->lang,($godmode ? "A_KNOWN_NICK_GOD" : "A_KNOWN_NICK"),$nick,$auth,$access,$channel->getName());
		if(($gaccess = $user->getAccess()) > 0)
			$out .= lang::output($this->lang,"A_GLOBAL_ACCESS",$gaccess);
		if($user->isBotAdmin())
			$out.= lang::output($this->lang,"A_IS_ADMIN",($nick == null ? $auth : $nick));
		elseif($user->isBotOper())
			$out.= lang::output($this->lang,"A_IS_OPER",($nick == null ? $auth : $nick));
		elseif($user->isBotSupp())
			$out.= lang::output($this->lang,"A_IS_SUPP",($nick == null ? $auth : $nick));
		$this->textbot->send("NOTICE",$from,$out);
		if($chanuser != null && $chanuser->isSuspended())
			$this->textbot->send("NOTICE",$from,$this->output($this->lang,"A_SUSPENDED",($nick == null ? $auth : $nick),$channel->getName()));
		if($chanuser != null && ($infoline = $chanuser->getInfoLine()) != null)
			$this->textbot->send("NOTICE",$from,$this->output($this->lang,"A_INFOLINE",$infoline));
	}
	
	
}

?>