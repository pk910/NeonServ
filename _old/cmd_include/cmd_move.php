<?php
 
 $_COMMAND("cs:move","cmd_move","%C %1","NEEDPRIV=botop PARAMCOUNT=1");
 
 function cmd_move($from,$chan,$newchan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if(!$chanid || $channel['disabled'] == 1) {
   if($channel['suspended'] == 1) {
    $this->notice($from,$this->output($from['lang'],"MOVE_SUSPENDED"));
   } else {
    $this->notice($from,$this->output($from['lang'],"CMD_CHANNEL"));
   }
  }
  if(strtolower($chan) == strtolower($newchan)) {
   $this->notice($from,$this->output($from['lang'],"MOVE_SELF"));
   return false;
  }
  if($channel['nodelete'] && !$from['accout']['botoper']) {
   $this->notice($from,$this->output($from['lang'],"UNREGISTER_NONE","NODELETE"));
   return false;
  }
  if($channel['nogaccess'] && !$from['accout']['botadmin']) {
   $this->notice($from,$this->output($from['lang'],"UNREGISTER_NONE","NOGACCESS"));
   return false;
  }
  if($chanid2=$this->main->channel_name[strtolower($newchan)] && $this->main->channel[$chanid2]['disabled'] == 0) {
   $this->notice($from,$this->output($from['lang'],"REGISTER_ALREADY",$newchan));
   return false;
  }
  if(FORCESAVE) $conn = $this->main->connectmysql();
  if($chanid2) {
   unset($this->main->channel_name[strtolower($newchan)]);
   unset($this->main->channel[$chanid2]);
   if(FORCESAVE) mysql_query("DELETE FROM `".TABLENAME."channel` WHERE `name` = '".mysql_real_escape_string($newchan)."' AND `id` = '".$chanid2."'");
   foreach($this->main->chanuser as $cuid => $chanuser) {
    if($chanuser['cid'] == $chanid2) {
     unset($this->main->chanuser_fast[$chanuser['cid']."-".$chanuser['uid']]);
     unset($this->main->chanuser[$cuid]);
    }
   }
  }
  unset($this->main->channel_name[strtolower($chan)]);
  $this->main->channel_name[strtolower($newchan)]=$chanid;
  $channel['name']=$newchan;
  $channel['update']=true;
  if(FORCESAVE) mysql_query("UPDATE `".TABLENAME."channel` SET `name` = '".mysql_real_escape_string($newchan)."' WHERE `id` = '".$chanid."'");
  if(FORCESAVE) mysql_query("UPDATE `".TABLENAME."chanuser` SET `cname` = '".mysql_real_escape_string($newchan)."' WHERE `cid` = '".$chanid."'");
  foreach($this->main->chanuser as $cuid => &$chanuser) {
   if($chanuser['cid'] == $chanid) {
    $chanuser['cname']=$newchan;
    $chanuser['update']=true;
   }
  }
  unset($chanuser);
  foreach($this->main->bans_chan[strtolower($chan)] as $m => $ban) {
   $entry=$this->main->bans_chan[strtolower($chan)];
   $entry['chan']=$newchan;
   $entry['update']=$true;
   $this->main->bans_chan[strtolower($newchan)]=$entry;
   $this->main->bans[$entry['id']]=&$this->main->bans_chan[strtolower($newchan)];
  }
  unset($this->main->bans_chan[strtolower($chan)]);
  if(FORCESAVE) mysql_query("UPDATE `".TABLENAME."bans` SET `chan` = '".mysql_real_escape_string($newchan)."' WHERE `chan` = '".mysql_real_escape_string($chan)."'");
  if($channel['spamserv']) {
   $this->main->spamserv_send("PART ".$chan." :moved to another channel");
   $this->main->spamserv_send("JOIN ".$newchan);
  }
  $this->main->send("PART ".$chan." :moved to another channel");
  $this->main->send("JOIN ".$newchan);
 }
 
?>
