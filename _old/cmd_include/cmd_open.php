<?php
 
 $_COMMAND("cs:open","cmd_open","%C","VALIDCHAN");
 
 function cmd_open($from,$chan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] == 0) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $modech=array();
  //check bans
  $unban=array();
  $usermask=$from['nick']."!".$from['ident']."@".$from['host'];
  foreach ($this->main->cache['channel'][strtolower($chan)]['bans'] as $cmask => $ban) {
   if(preg_match("#^".$this->save_preg($cmask)."\$#i",$usermask)) {
    $unban[]=$cmask;
    $entry['mode']='-b';
    $entry['param']=$cmask;
    $modech[]=$entry;
    $matches=true;
   }
  }
  if(count($unban) > 0) {
   if($from['access'] < $channel['canban'] && !$this->is_god($from['account'],$chan)) {
    $this->notice($from,$this->output($from['lang'],"OPEN_ACCESS_BAN"));
    return false;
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
   if($from['access'] < $channel['canstaticban'] && !$this->is_god($from['account'],$chan)) {
    $this->notice($from,$this->output($from['lang'],"OPEN_ACCESS_BAN"));
    return false;
   }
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
  //check for channel modes
  if($from['access'] < $channel['enfmodes']) {
   $modelock=$this->parse_modelock($channel['modes']);
  } else {
   $modelock=array();
  }
  $mode="i";
  if($this->main->cache['channel'][strtolower($chan)]['modes'][$mode]) {
   if($modelock[$mode]['value']) {
    $this->notice($from,$this->output($from['lang'],"OPEN_ACCESS_MODE",$chan));
    return false;
   } else {
    $entry['mode']='-'.$mode;
    $entry['param']=false;
    $modech[]=$entry;
   }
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
  $this->notice($from,$this->output($from['lang'],"OPEN_DONE",$chan));
  $this->event($from,$chan,$from['fullcmd']);
 }

?>
