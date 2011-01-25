<?php
 
 $_COMMAND("cs:info","cmd_info","%C","VALIDCHAN");
 
 function cmd_info($from,$chan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $owner="";
  $users=0;
  foreach ($this->main->chanuser as $cuid => $chanuser) {
   if($chanuser['cid'] == $chanid) {
    if($chanuser['access'] == 500) {
     if($owner != "") $owner.=", ";
     $owner.=$chanuser['uname'];
    }
    $users++;
   }
  }
  $this->notice($from,$this->output($from['lang'],"INFO_TOP",$chan));
  $this->notice($from,$this->output($from['lang'],"INFO_LINE1",urldecode($channel['text4'])));
  $this->notice($from,$this->output($from['lang'],"INFO_LINE2",$channel['modes']));
  $this->notice($from,$this->output($from['lang'],"INFO_LINE3",$channel['maxusers']));
  $this->notice($from,$this->output($from['lang'],"INFO_LINE4",$owner));
  $this->notice($from,$this->output($from['lang'],"INFO_LINE5",$users));
  $this->notice($from,$this->output($from['lang'],"INFO_LINE6",count($this->main->bans_chan[strtolower($chan)])));
  $this->notice($from,$this->output($from['lang'],"INFO_LINE7",$this->time2str((time()-$channel['lastvisit']),2,$from['lang'])));
  $this->notice($from,$this->output($from['lang'],"INFO_LINE8",$this->time2str((time()-$channel['registered']),2,$from['lang'])));
  if($from['account']['botop']) {
   $this->notice($from,$this->output($from['lang'],"INFO_LINE9",$this->main->user[$channel['reguser']]['user']));
  }
 }
 
?>
