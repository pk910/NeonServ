<?php
 
 $_COMMAND("cs:unbanme","cmd_unbanme","%C","VALIDCHAN");
 
 function cmd_unbanme($from,$chan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canban'] || $from['access'] < $channel['canstaticban']) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $modech=array();
  //check bans
  $usermask=$from['nick']."!".$from['ident']."@".$from['host'];
  foreach ($this->main->cache['channel'][strtolower($chan)]['bans'] as $cmask => $ban) {
   if(preg_match("#^".$this->save_preg($cmask)."\$#i",$usermask)) {
    $entry['mode']='-b';
    $entry['param']=$cmask;
    $modech[]=$entry;
    $matches=true;
   }
  }
  //check for static bans
  $unban=array();
  $usermask=$from['nick']."!".$from['ident']."@".$from['host'];
  foreach ($this->main->bans_chan[strtolower($chan)] as $cmask => &$ban) {
   if(preg_match("#^".$this->save_preg($cmask)."\$#i",$usermask)) {
    $unban[]=&$this->main->bans_chan[strtolower($chan)][$cmask];
    $matches=true;
   }
  }
  if(count($unban) > 0) {
   if(FORCESAVE) $conn = $this->main->connectmysql();
   foreach($unban as $i => $ban) {
    if(FORCESAVE) {
     mysql_query("DELETE FROM ".TABLENAME."bans WHERE `id` = '".$ban['id']."'");
    }
    if($ban['timer']) {
     kill_timer($ban['timer']);
    }
    unset($this->main->bans[$ban['id']]);
    unset($this->main->bans_chan[strtolower($chan)][strtolower($ban['mask'])]);
   }
   if(FORCESAVE) $this->main->disconnectmysql($conn);
  }
  $c=0;
  $mode="";
  $modestr="";
  foreach ($modech as $id => $change) {
   $c++;
   $mode.=$change['mode'];
   if($change['param']) {
    $modestr.=" ".$change['param'];
   }
   if($c>=6) {
    $this->main->send("MODE ".$chan." ".$mode.$modestr);
    $c=0;
    $mode="";
    $modestr="";
   }
  }
  if($c>0) {
   $this->main->send("MODE ".$chan." ".$mode.$modestr);
  }
  $this->notice($from,$this->output($from['lang'],"UNBANME_DONE",$chan));
  $this->event($from,$chan,$from['fullcmd']);
 }

?>
