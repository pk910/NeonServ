<?php
 
 $_COMMAND("cs:up","cmd_up","%C","VALIDCHAN");
 
 function cmd_up($from,$chan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $usernode = &$this->main->cache['users'][strtolower($from['nick'])];
  $channode = &$this->main->cache['channel'][strtolower($chan)];
  $access = $this->getaccess($from['account'],$chan);
  if($access >= $channel['getop'] || $this->is_god($from['account'],$chan)) {
   if(!$usernode['channel'][strtolower($chan)]['o'] || !$usernode['channel'][strtolower($chan)]['v']) {
    if(VOICEANDOP) $this->main->send("MODE ".$chan." +ov ".$from['nick']." ".$from['nick']);
    else $this->main->send("MODE ".$chan." +o ".$from['nick']);
    return true;
   } else {
    $this->notice($from,$this->output($from['lang'],"UP_ALREADY_OP",$chan));
    return false;
   }
  } else if($access >= $channel['getvoice']) {
   if(!$usernode['channel'][strtolower($chan)]['v']) {
    $this->main->send("MODE ".$chan." +v ".$from['nick']);
    $this->event($from,$chan,$from['fullcmd']);
    return true;
   } else {
    $this->notice($from,$this->output($from['lang'],"UP_ALREADY_VOICE",$chan)); 
    return false;
   }
  } else {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
 }

?>
