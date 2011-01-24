<?php
 
 $_COMMAND("cs:kick","cmd_kick","%C %1 %2-","VALIDCHAN PARAMCOUNT=1");
 
 function cmd_kick($from,$chan,$target,$reason) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['cankick'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if($target[0] == "*") {
   $auth = substr($target,1);
   if($this->modek['auth'][strtolower($auth)]) {
    $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$auth));
    return false;
   }
   $this->cmd_kick_b($from,$chan,$target,$reason);
  } else {
   $channode=&$this->main->cache['channel'][strtolower($chan)];
   if(!$channode['users'][strtolower($target)]) {
    $this->notice($from,$this->output($from['lang'],"USER_NOT_JOINED",$target,$chan));
    return false;
   }
   if($this->modek['nick'][strtolower($target)]) {
    $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$target));
    return false;
   }
   $this->main->getauth($target,array(&$this,"cmd_kick_b"),array($from,$chan,$target,$reason));
  }
 }
 
 function cmd_kick_b($from,$chan,$target,$reason,$notfound = false) {
  if($notfound) {
   $this->notice($from,$this->output($from['lang'],"USER_NOT_EXIST",$target));
   return false;
  }
  if($target[0] == "*") {
   $auth = substr($target,1);
  } else {
   $auth = $this->main->cache['users'][strtolower($target)]['auth'];
  }
  if($this->modek['auth'][strtolower($auth)]) {
   $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$auth));
   return false;
  }
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $access = $this->getaccess($auth,$chan,false);
  switch ($channel['protect']) {
   case "0":
   case "1":
    $needaccess = $access + 1;
    break;
   case "2":
    $needaccess = $access;
    break;
   case "3":
    $needaccess = 0;
  }
  if($from['access'] < $needaccess && !$this->is_god($from['accout'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"USER_PROTECTED"));
   return false;
  }
  if($target[0] == "*") {
   $kicked = false;
   $channode=&$this->main->cache['channel'][strtolower($chan)];
   foreach ($channode['users'] as $user => $flags) {
    if(strtolower($this->main->cache['users'][$user]['auth']) == strtolower($auth)) {
     $this->main->send("KICK ".$chan." ".$user." :(".$from['nick'].") ".$reason);
     $kicked = true;
    }
   }
   if(!$kicked) {
    $this->notice($from,$this->output($from['lang'],"KICK_NO_TARGETS",$auth));
   }
  } else {
   if(!$reason) $reason="Bye.";
   $this->main->send("KICK ".$chan." ".$target." :(".$from['nick'].") ".$reason);
   $this->event($from,$chan,$from['fullcmd']);
  }
 }

?>
