<?php
 
 $_COMMAND("cs:timeban","cmd_timeban","%C %1 %2 %3-","VALIDCHAN PARAMCOUNT=2");
 
 function cmd_timeban($from,$chan,$mask,$duration,$reason) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canstaticban'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if(!$dur = $this->str2time($duration,$from)) return false;
  $this->main->recheckall($chan,array(&$this,"cmd_timeban_b"),array($from,$chan,$mask,$dur,$reason));
 }
 
 function cmd_timeban_b($from,$chan,$mask,$duration,$reason) {
  $exp[0] = explode("!",$mask,2);
  $exp[1] = explode("@",$mask,2);
  if(count($exp[0]) == 1 && count($exp[1]) == 1) {
   $this->main->getauth($mask,array(&$this,"cmd_timeban_c"),array($from,$chan,$mask,$duration,$reason),2);
  } else {
   $this->cmd_timeban_c($from,$chan,$mask,$duration,$reason);
  }
 }
 function cmd_timeban_c($from,$chan,$mask,$duration,$reason,$user = false) {
  $exp[0] = explode("!",$mask,2);
  $exp[1] = explode("@",$mask,2);
  $matches = false;
  if(count($exp[0]) == 1 && count($exp[1]) == 1) {
   if($user) {
    $user = &$this->main->cache['users'][strtolower($mask)];
    $nick = "*";
    $host = $user['host'];
    $exp[2] = explode(".",$host);
    if(count($exp[2]) == 3 && strlen($exp[2][2]) > 4) {
     $ident = "*";
    } else {
     $matches = $this->getmatching("*!*@".$host,$chan);
     if($matches > 4) {
      $ident = $user['ident'];
      $matches = $this->getmatching("*!".$ident."@".$host,$chan);
     } else {
      $ident = "*";
     }
    }
   } else {
    $nick = $mask;
    $ident = "*";
    $host = "*";
   }
  } else {
   if(count($exp[0]) > 1) {
    $nick = ($exp[0][0] == "" ? "*" : $exp[0][0]);
    $exp[2] = explode("@",$exp[0][1],2);
    $ident = ($exp[2][0] == "" ? "*" : $exp[2][0]);
    $host = ($exp[2][1] == "" ? "*" : $exp[2][1]);
   } else {
    $nick="*";
    $ident = ($exp[1][0] == "" ? "*" : $exp[1][0]);
    $host = ($exp[1][1] == "" ? "*" : $exp[1][1]);
   }
  }
  $hostmask=$nick."!".$ident."@".$host;
  foreach ($this->main->bans_chan[strtolower($chan)] as $mask => &$ban) {
   $mask = $this->save_preg($mask);
   if(preg_match("#^".$mask."\$#i",$hostmask)) {
    if(strtolower($hostmask) == strtolower($ban['mask']) && strtolower($ban['reason']) != strtolower($reason)) {
     $ban['reason'] = $reason;
     $ban['remove'] = (time()+$duration);
     $this->notice($from,$this->output($from['lang'],"ADDBAN_REASON",$hostmask));
     return false;
    }
    $this->notice($from,$this->output($from['lang'],"BAN_ALREADY",$hostmask,$chan));
    return false;
   }
  }
  unset($ban);
  $matches = $this->getmatching($hostmask,$chan);
  $authlist=array();
  $matchstr="";
  foreach ($matches as $m_nick => &$match) {
   if($match['auth']) {
    $authlist[strtolower($match['auth'])] = &$match;
   }
   if($this->modek['nick'][strtolower($match['nick'])]) {
    $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$match['nick']));
    return false;
   }
   $matchstr.=" ".$match['nick'];
  }
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  foreach ($authlist as $m_auth => &$user) {
   if($this->modek['auth'][strtolower($user['auth'])]) {
    $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$user['auth']));
    return false;
   }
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
   if($from['access'] < $needaccess && !$this->is_god($from['accout'],$chan)) {
    $this->notice($from,$this->output($from['lang'],"BAN_PROTECTED",$user['nick']));
    return false;
   }
  }
  $mask = $hostmask;
  $mask = $this->save_preg($mask);
  foreach ($this->main->bans_chan[strtolower($chan)] as $cmask => $ban) {
   if(!$matches && preg_match("#^".$mask."\$#i",$ban['mask'])) {
    if($ban['timer']) {
     kill_timer($ban['timer']);
    }
    unset($this->main->bans[$ban['id']]);
    unset($this->main->bans_chan[strtolower($chan)][$cmask]);
   }
  }
  $entry['chan'] = $chan;
  $entry['uname'] = $from['account']['user'];
  $entry['mask'] = $hostmask;
  $entry['reason'] = ($reason == "" ? "Bye." : $reason);
  $entry['time'] = time();
  $entry['remove'] = (time()+$duration);
  $entry['update'] = true;
  if(FORCESAVE) {
   $conn = $this->main->connectmysql();
   mysql_query("INSERT INTO ".TABLENAME."bans (`chan`,`uname`,`mask`,`reason`,`time`,`remove`) VALUES ('".mysql_real_escape_string($chan)."','".mysql_real_escape_string($from['account']['user'])."','".mysql_real_escape_string($hostmask)."','".mysql_real_escape_string($entry['reason'])."','".$entry['time']."','".(time()+$duration)."');");
   $entry['id']=mysql_insert_id();
   $this->main->disconnectmysql($conn);
  } else {
   $md=md5(microtime(true));
   $this->main->bans[]=$md;
   $entry['id']=array_search($md,$this->main->bans);
  }
  $entry['timer'] = timer($duration,array(&$this,"timeban_expired"),array($entry['id']));
  $this->main->bans_chan[strtolower($chan)][strtolower($hostmask)] = $entry;
  $this->main->bans[$entry['id']]=&$this->main->bans_chan[strtolower($chan)][strtolower($hostmask)];
  $this->main->send("MODE ".$chan." +b :".$hostmask);
  if($matchstr != "") {
   foreach (explode(" ",$matchstr) as $i => $match) {
    $this->main->send("KICK ".$chan." ".$match." :(".$from['nick'].") ".($reason == "" ? "Bye." : $reason));
   }
  }
  $this->notice($from,$this->output($from['lang'],"TIMEBAN_ADDED",$hostmask,$this->time2str($duration,2,$from['lang']),$chan));
  $this->event($from,$chan,$from['fullcmd']);
 }
 
 function timeban_expired($id) {
  if($this->main->bans[$id]['service'] == "1" && $this->main->cache['channel'][strtolower($this->main->bans[$id]['chan'])]['users'][strtolower($this->main->cache['spamserv_nick'])]['o']) {
   $this->main->spamserv_send("MODE ".$this->main->bans[$id]['chan']." -b ".$this->main->bans[$id]['mask']);
  } else {
   $this->main->send("MODE ".$this->main->bans[$id]['chan']." -b ".$this->main->bans[$id]['mask']);
  }
  $chan=$this->main->bans[$id]['chan'];
  $mask=$this->main->bans[$id]['mask'];
  if(FORCESAVE) {
   $conn = $this->main->connectmysql();
   mysql_query("DELETE FROM ".TABLENAME."bans WHERE id=".$id);
   $this->main->disconnectmysql($conn);
  }
  $this->main->bans[$id]=null;
  unset($this->main->bans[$id],$this->main->bans_chan[strtolower($chan)][strtolower($mask)]);
 }
 
?>
