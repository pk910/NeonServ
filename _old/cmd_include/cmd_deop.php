<?php
 
 $_COMMAND("cs:deop","cmd_deop","%C %1-","VALIDCHAN PARAMCOUNT=1");
 
 function cmd_deop($from,$chan,$targets) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canop'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $this->main->recheckall($chan,array(&$this,"cmd_deop_b"),array($from,$chan,$targets));
 }
 
 function cmd_deop_b($from,$chan,$targets) {
  $targets=explode(" ",$targets);
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $opped=false;
  $modes="";
  $modecount=0;
  $access = $from['access'];
  for($i=0;$i<count($targets);$i++) {
   $target=$targets[$i];
   if(!($usernode=&$this->main->cache['users'][strtolower($target)])) {
    $this->notice($from,$this->output($from['lang'],"USER_NOT_EXIST",$target));
    continue;
   }
   if(!$usernode['channel'][strtolower($chan)]) {
    $this->notice($from,$this->output($from['lang'],"USER_NOT_JOINED",$target,$chan));
    continue;
   }
   if(!$usernode['channel'][strtolower($chan)]['o']) {
    $this->notice($from,$this->output($from['lang'],"DEOP_ALREADY",$target,$chan));
    continue;
   }
   if($this->modek['nick'][strtolower($usernode['nick'])]) {
    $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$usernode['nick']));
    continue;
   }
   if($usernode['auth']) {
    if($this->modek['auth'][strtolower($usernode['auth'])]) {
     $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$usernode['auth']));
     continue;
    }
    $userid = $this->main->user_name[strtolower($usernode['auth'])];
    $user = $this->main->user[$userid];
    $uaccess = $this->getaccess($user,$chan,false);
    switch ($channel['protect']) {
     case "0":
     case "1":
      $needaccess = $uaccess + 1;
      break;
     case "2":
      $needaccess = $uaccess;
      break;
     case "3":
      $needaccess = 0;
    }
    if($access < $needaccess) {
     $this->notice($from,$this->output($from['lang'],"USER_NICK_PROTECTED",$target));
     continue;
    }
   }
   $modes.=" -o ".$target;
   $modecount++;
   $opped=true;
   if($modecount>=6) {
    $modecount=0;
    $this->main->send("MODE ".$chan.$modes);
    $modes="";
   }
  }
  if($modecount > 0) {
   $modecount=0;
   $this->main->send("MODE ".$chan.$modes);
   $modes="";
  }
  if($opped) {
   $this->notice($from,$this->output($from['lang'],"DEOP_DONE",$chan));
   $this->event($from,$chan,$from['fullcmd']);
  }
 }

?>
