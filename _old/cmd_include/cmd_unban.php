<?php

 $_COMMAND("cs:unban","cmd_unban","%C %1","VALIDCHAN");
 
 function cmd_unban($from,$chan,$mask) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canban'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $exp[0] = explode("!",$mask,2);
  $exp[1] = explode("@",$mask,2);
  if(count($exp[0]) == 1 && count($exp[1]) == 1) {
   $this->main->getauth($mask,array(&$this,"cmd_unban_b"),array($from,$chan,$mask),2);
  } else {
   $this->cmd_unban_b($from,$chan,$mask);
  }
 }
 
 function cmd_unban_b($from,$chan,$mask,$user = false) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $matches=false;
  $exp[0] = explode("!",$mask,2);
  $exp[1] = explode("@",$mask,2);
  $unban=array();
  if(count($exp[0]) == 1 && count($exp[1]) == 1) {
   if($user) {
    $user = &$this->main->cache['users'][strtolower($mask)];
    $usermask = $user['nick']."!".$user['ident']."@".$user['host'];
    $matches=false;
    foreach ($this->main->cache['channel'][strtolower($chan)]['bans'] as $cmask => $ban) {
     if(!$matches && preg_match("#^".$this->save_preg($cmask)."\$#i",$usermask)) {
      $unban[]=$cmask;
      $matches=true;
     }
    }
    if(!$matches) {
     $this->notice($from,$this->output($from['lang'],"UNBAN_NOMATCH",$usermask));
     return false;
    }
    $mask=false;
   } else {
    $mask=$mask."!*@*";
    $banmask=$mask;
   }
  } else {
   $banmask = $mask;
  }
  if($mask) {
   $mask = $this->save_preg($mask);
   foreach ($this->main->cache['channel'][strtolower($chan)]['bans'] as $cmask => $ban) {
    if(!$matches && preg_match("#^".$mask."\$#i",$cmask)) {
     $matches = true;
    }
   }
   if(!$matches) {
    $this->notice($from,$this->output($from['lang'],"UNBAN_NOMATCH",$banmask));
    return false;
   }
   $unban[]=$banmask;
  }
  $c=0;
  $mode="";
  $modestr="";
  foreach ($unban as $id => $change) {
   $c++;
   $mode.="-b";
   $modestr.=" ".$change;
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
  $this->notice($from,$this->output($from['lang'],"UNBAN_DONE",$banmask));
  $this->event($from,$chan,$from['fullcmd']);
  return true;
 }

?>
