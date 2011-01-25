<?php
 
 $_COMMAND("cs:merge","cmd_merge","%C %1","NEEDPRIV=botop PARAMCOUNT=1");
 
 function cmd_merge($from,$chan,$newchan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if(!$chanid || $channel['disabled'] == 1) {
   if($channel['suspended'] == 1) {
    $this->notice($from,$this->output($from['lang'],"MERGE_SUSPENDED"));
   } else {
    $this->notice($from,$this->output($from['lang'],"CMD_CHANNEL"));
   }
   return false;
  }
  if(strtolower($chan) == strtolower($newchan)) {
   $this->notice($from,$this->output($from['lang'],"MERGE_SELF"));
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
  if(!($chanid2=$this->main->channel_name[strtolower($newchan)]) || $this->main->channel[$chanid2]['disabled'] == 1) {
   if($channel['suspended'] == 1) {
    $this->notice($from,$this->output($from['lang'],"MERGE_SUSPENDED"));
   } else {
    $this->notice($from,$this->output($from['lang'],"CMD_CHANNEL"));
   }
   return false;
  }
  if(FORCESAVE) $conn = $this->main->connectmysql();
  unset($this->main->channel_name[strtolower($chan)]);
  unset($this->main->channel[$chanid]);
  if(FORCESAVE) mysql_query("DELETE FROM `".TABLENAME."channel` WHERE `id` = '".$chanid."'");
  foreach($this->main->chanuser as $cuid => &$chanuser) {
   if($chanuser['cid'] == $chanid) {
    unset($this->main->chanuser_fast[$chanuser['cid']."-".$chanuser['uid']]);
    if($this->main->chanuser_fast[$chanid2."-".$chanuser['uid']]) {
     if(FORCESAVE) mysql_query("DELETE FROM `".TABLENAME."chanuser` WHERE `id` = '".$cuid."'");
     unset($this->main->chanuser[$cuid]);
    } else {
     if($chanuser['access'] == 500) $chanuser['access']=499;
     $chanuser['cid']=$chanid2;
     $chanuser['cname']=$this->main->channel[$chanid2]['name'];
     $chanuser['update']=true;
     if(FORCESAVE) mysql_query("UPDATE `".TABLENAME."chanuser` SET `access` = '".$chanuser['access']."', `cid` = '".$chanuser['cid']."', `cname` = '".mysql_real_escape_string($chanuser['cname'])."' WHERE `id` = '".$cuid."'");
     $this->main->chanuser_fast[$chanuser['cid']."-".$chanuser['uid']]=$cuid;
    }
   }
  }
  unset($chanuser);
  foreach($this->main->bans_chan[strtolower($chan)] as $m => $ban) {
   $entry=$this->main->bans_chan[strtolower($chan)];
   $hostmask=$ban['mask'];
   $add=true;
   foreach ($this->main->bans_chan[strtolower($newchan)] as $mask => &$ban) {
    $mask = $this->save_preg($mask);
    if(preg_match("#^".$mask."\$#i",$hostmask)) {
     $add=false;
    }
   }
   if($add) {
    $entry['update']=$true;
    $entry['chan']=$this->main->channel[$chanid2]['name'];
    $mask = $this->save_preg($hostmask);
    foreach ($this->main->bans_chan[strtolower($newchan)] as $cmask => $ban) {
     if(preg_match("#^".$mask."\$#i",$ban['mask'])) {
      if($ban['timer']) {
       kill_timer($ban['timer']);
      }
      unset($this->main->bans[$ban['id']]);
      unset($this->main->bans_chan[strtolower($chan)][$cmask]);
     }
    }
    $this->main->bans_chan[strtolower($newchan)]=$entry;
    $this->main->bans[$entry['id']]=&$this->main->bans_chan[strtolower($newchan)];
    if(FORCESAVE) mysql_query("UPDATE `".TABLENAME."bans` SET `chan` = '".mysql_real_escape_string($newchan)."' WHERE `id` = '".$entry['id']."'");
   } else {
    if(FORCESAVE) mysql_query("DELETE FROM `".TABLENAME."bans` WHERE `id` = '".$entry['id']."'");
   }
  }
  unset($this->main->bans_chan[strtolower($chan)]);
  $this->main->send("PART ".$chan." :merged into another channel");
  if($channel['spamserv']) {
   $this->main->spamserv_send("PART ".$chan." :merged into another channel");
   $newchanid=$this->main->channel_name[strtolower($newchan)];
   $newchannel=&$this->main->channel[$newchanid];
   if($newchannel['spamserv'] == 0) {
   	$newchannel['spamserv']=1;
   	$newchannel['update']=true;
   	if(FORCESAVE) mysql_query("UPDATE `".TABLENAME."channel` SET `spamserv` = '1' WHERE `id` = '".$newchanid."'");
    $this->main->spamserv_send("JOIN ".$newchan);
   }
  }
  if(FORCESAVE) $this->main->disconnectmysql($conn);
 }
 
?>
