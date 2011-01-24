<?php
 
 $_COMMAND("cs:delban","cmd_delban","%C %1","VALIDCHAN PARAMCOUNT=1");
 
 function cmd_delban($from,$chan,$mask) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canstaticban'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $exp[0] = explode("!",$mask,2);
  $exp[1] = explode("@",$mask,2);
  if(count($exp[0]) == 1 && count($exp[1]) == 1) {
   $this->main->getauth($mask,array(&$this,"cmd_delban_b"),array($from,$chan,$mask),2);
  } else {
   $this->cmd_delban_b($from,$chan,$mask);
  }
 }
 
 function cmd_delban_b($from,$chan,$mask,$reason,$user = false) {
  $exp[0] = explode("!",$mask,2);
  $exp[1] = explode("@",$mask,2);
  $matches = false;
  if(count($exp[0]) == 1 && count($exp[1]) == 1) {
   if($user) {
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
  $preg_hostmask=$this->save_preg($hostmask);
  $matches=false;
  if(FORCESAVE) $conn = $this->main->connectmysql();
  foreach ($this->main->bans_chan[strtolower($chan)] as $mask => &$ban) {
   if(preg_match("#^".$preg_hostmask."\$#i",$mask)) {
    $matches=true;
    if(FORCESAVE) {
     mysql_query("DELETE FROM ".TABLENAME."bans WHERE `id` = '".$ban['id']."'");
    }
    if($ban['timer']) {
     kill_timer($ban['timer']);
    }
    unset($this->main->bans[$ban['id']]);
    unset($this->main->bans_chan[strtolower($chan)][strtolower($ban['mask'])]);
    $ban=null;
   }
  }
  if(FORCESAVE) $this->main->disconnectmysql($conn);
  if(!$matches) {
   $this->notice($from,$this->output($from['lang'],"DELBAN_NONE",$hostmask));
   return false;
  }
  $this->main->send("MODE ".$chan." -b ".$hostmask);
  $this->notice($from,$this->output($from['lang'],"DELBAN_DONE",$hostmask));
  $this->event($from,$chan,$from['fullcmd']);
 }
?>
