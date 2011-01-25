<?php
 
 $_COMMAND("cs:devoice","cmd_devoice","%C %1-","VALIDCHAN PARAMCOUNT=1");
 
 function cmd_devoice($from,$chan,$targets) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canvoice'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $this->main->recheckall($chan,array(&$this,"cmd_devoice_b"),array($from,$chan,$targets));
 }
 
 function cmd_devoice_b($from,$chan,$targets) {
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
   if(!$usernode['channel'][strtolower($chan)]['v']) {
    $this->notice($from,$this->output($from['lang'],"DEVOICE_ALREADY",$target,$chan));
    continue;
   }
   if($usernode['auth']) {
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
   $modes.=" -v ".$target;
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
   $this->notice($from,$this->output($from['lang'],"DEVOICE_DONE",$chan));
   $this->event($from,$chan,$from['fullcmd']);
  }
 }

?>
