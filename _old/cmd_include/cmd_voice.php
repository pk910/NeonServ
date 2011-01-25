<?php
 
 $_COMMAND("cs:voice","cmd_voice","%C %1-","VALIDCHAN PARAMCOUNT=1");
 
 function cmd_voice($from,$chan,$targets) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canvoice'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $targets=explode(" ",$targets);
  $opped=false;
  $modes="";
  $modecount=0;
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
   if($usernode['channel'][strtolower($chan)]['v']) {
    $this->notice($from,$this->output($from['lang'],"VOICE_ALREADY",$target,$chan));
    continue;
   }
   $modes.=" +v ".$target;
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
   $this->notice($from,$this->output($from['lang'],"VOICE_DONE",$chan));
   $this->event($from,$chan,$from['fullcmd']);
  }
 }

?>
