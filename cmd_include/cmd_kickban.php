<?php
 
 $_COMMAND("cs:kickban","cmd_kickban","%C %1 %2-","VALIDCHAN PARAMCOUNT=1");
 
 function cmd_kickban($from,$chan,$mask,$reason) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canban'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if($from['access'] < $channel['cankick'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $this->main->recheckall($chan,array(&$this,"cmd_kickban_b"),array($from,$chan,$mask,$reason),true);
 }
 
 function cmd_kickban_b($from,$chan,$mask,$reason,$onchan) {
  $exp[0] = explode("!",$mask,2);
  $exp[1] = explode("@",$mask,2);
  if(count($exp[0]) == 1 && count($exp[1]) == 1) {
   $this->main->getauth($mask,array(&$this,"cmd_kickban_c"),array($from,$chan,$mask,$reason,$onchan),2);
  } else {
   $this->cmd_kickban_c($from,$chan,$mask,$reason,$onchan);
  }
 }
 
 function cmd_kickban_c($from,$chan,$mask,$reason,$onchan,$user = false) {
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
     $matches = $this->getmatching("*!*@".$host,$onchan);
     $differentauth = false;
     $cauth = false;
     foreach ($matches as $m_nick => &$match) {
      if($match['auth']) {
       if($cauth && strtolower($cauth) == strtolower($match['auth'])) $diffrentauth = true;
       $cauth = $match['auth'];
      }
     }
     if($matches > 4 || $differentauth) {
      $ident = $user['ident'];
      $matches = $this->getmatching("*!".$ident."@".$host,$onchan);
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
    $exp[2] = explode("@",$$exp[0][1],2);
    $ident = ($exp[2][0] == "" ? "*" : $exp[2][0]);
    $host = ($exp[2][1] == "" ? "*" : $exp[2][1]);
   } else {
    $nick="*";
    $ident = ($exp[1][0] == "" ? "*" : $exp[1][0]);
    $host = ($exp[1][1] == "" ? "*" : $exp[1][1]);
   }
  }
  $hostmask=$nick."!".$ident."@".$host;
  if(!$matches) {
   $matches = $this->getmatching($mask,$onchan);
  }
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
   $uaccess = 0;
   if($user['auth']) $uaccess = $this->getaccess($user['auth'],$chan,false);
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
    $this->notice($from,$this->output($from['lang'],"KICKBAN_PROTECTED",$user['nick']));
    return false;
   }
  }
  if(!$reason) $reason="Bye.";
  $this->main->send("MODE ".$chan." +b :".$hostmask);
  foreach ($matches as $i => &$match) {
   $this->main->send("KICK ".$chan." ".$match['nick']." :(".$from['nick'].") ".$reason);
  }
  $this->event($from,$chan,$from['fullcmd']);
 }

?>
