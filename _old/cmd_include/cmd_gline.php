<?php
 
 $_COMMAND("cs:gline","cmd_gline","%C %1 %2 %3-","NEEDPRIV=botoper NEEDPRIV=god PARAMCOUNT=3");
 
 function cmd_gline($from,$chan,$mask,$duration,$reason) {
  if(!$dur = $this->str2time($duration,$from)) return false;
  $exp[0] = explode("!",$mask,2);
  $exp[1] = explode("@",$mask,2);
  if(count($exp[0]) == 1 && count($exp[1]) == 1) {
   $this->main->getauth($mask,array(&$this,"cmd_gline_b"),array($from,$chan,$mask,$dur,$reason),2);
  } else {
   $this->cmd_gline_b($from,$chan,$mask,$dur,$reason);
  }
 }
 
 function cmd_gline_b($from,$chan,$mask,$duration,$reason,$user = false) {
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
  $matches = $this->getmatching($hostmask);
  $md=md5(serialize($matches).$hostmask.$from['nick']);
  $md=substr($md,0,10);
  $exp=explode(" ",$reason);
  if(strtolower($exp[count($exp)-1]) != strtolower($md)) {
   $this->notice($from,$this->output($from['lang'],"GLINE_CONFIRM",$hostmask,count($matches),$hostmask,$reason,$md));
   return false;
  }
  $reason=implode(" ",array_slice($exp,0,count($exp)-1));
  //TODO: Check if already Glined (maybe with a higher level?) - remove Glines with lower level
  foreach ($this->main->glines as $mask => &$gline) {
   $mask = $this->save_preg($mask);
   if(preg_match("#^".$mask."\$#i",$hostmask)) {
    if(strtolower($hostmask) == strtolower($gline['hostmask'])) {
     $gline['reason'] = $reason;
     $this->notice($from,$this->output($from['lang'],"GLINE_REASON",$hostmask));
     return false;
    }
    $this->notice($from,$this->output($from['lang'],"GLINE_ALREADY",$hostmask,$gline['hostmask']));
    return false;
   }
  }
  unset($gline);
  $mymask = $this->save_preg($hostmask);
  foreach ($this->main->glines as $mask => &$gline) {
   if(preg_match("#^".$mymask."\$#i",$mask)) {
    if($gline['timer']) {
     kill_timer($gline['timer']);
    }
    unset($this->main->glines[$mask]);
    $this->notice($from,$this->output($from['lang'],"GLINE_REMOVE",$mask));
   }
  }
  unset($gline);
  $kicked=0;
  foreach ($matches as $c_nick => &$match) {
   foreach ($match['channel'] as $c_chan => $privs) {
    if(!$gline[$c_chan]) {
     $gline[$c_chan]=$true;
     $this->main->send("MODE ".$c_chan." +b ".$hostmask);
    }
    $this->main->send("KICK ".$c_chan." ".$c_nick." :G-Lined: ".$reason);
    $kicked++;
   }
  }
  $entry['hostmask']=$hostmask;
  $entry['time']=time();
  $entry['reason']=$reason;
  $entry['uid']=$from['account']['id'];
  if($duration > 0) {
   $entry['expires']=(time()+$duration);
   $entry['timer'] = timer($duration,array(&$this,"gline_expired"),array($hostmask));
  } else {
   $entry['expires']=0;
  }
  $entry['update']=true;
  $this->main->glines[strtolower($hostmask)]=$entry;
  if(FORCESAVE) {
   $conn = $this->main->connectmysql();
   mysql_query("INSERT INTO `".TABLENAME."glines` (`hostmask`, `time`, `reason`, `uid`, `expires`) VALUES ('".mysql_real_escape_string($entry['hostmask'])."', '".$entry['time']."','".mysql_real_escape_string($entry['reason'])."','".$entry['uid']."','".$entry['expires']."')");
   $this->main->disconnectmysql($conn);
  }
  $this->notice($from,$this->output($from['lang'],"GLINE_DONE",$kicked));
  //$this->admin_event($from,$chan,$from['fullcmd']);
 }
 
 function gline_expired($mask) {
  $gline=&$this->main->glines[strtolower($mask)];
  if($gline) {
   foreach ($this->main->cache['channel'] as $chan => $channel) {
    if($channel['bans'][strtolower($mask)]) {
     $this->main->send("MODE ".$chan." -b ".$mask);
    }
   }
   unset($this->main->glines[strtolower($mask)]);
  }
 }

?>
