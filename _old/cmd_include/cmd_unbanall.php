<?php
 
 $_COMMAND("cs:unbanall","cmd_unbanall","%C","VALIDCHAN");
 
 function cmd_unbanall($from,$chan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canban'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if(count($this->main->cache['channel'][strtolower($chan)]['bans']) == 0) {
   $this->notice($from,$this->output($from['lang'],"UNBANALL_NOMATCH",$chan));
   return false;
  }
  $mode = "";
  $modestr="";
  foreach ($this->main->cache['channel'][strtolower($chan)]['bans'] as $cmask => $ban) {
   $mode.="b";
   $modestr.=" ".$cmask;
   if(strlen($mode)>=6) {
    $this->main->send("MODE ".$chan." -".$mode.$modestr);
    $mode="";
    $modestr="";
   }
  }
  if(strlen($mode)>0) {
   $this->main->send("MODE ".$chan." -".$mode.$modestr);
   $mode="";
   $modestr="";
  }
  $this->notice($from,$this->output($from['lang'],"UNBANALL_DONE",$chan));
  $this->event($from,$chan,$from['fullcmd']);
  return true;
 }

?>
