<?php
 
 $_COMMAND("cs:ungline","cmd_ungline","%C %1","NEEDPRIV=botoper NEEDPRIV=god PARAMCOUNT=1");
 
 function cmd_ungline($from,$chan,$mask) {
  $exp[0] = explode("!",$mask,2);
  $exp[1] = explode("@",$mask,2);
  if(count($exp[0]) == 1 && count($exp[1]) == 1) {
   $this->main->getauth($mask,array(&$this,"cmd_ungline_b"),array($from,$chan,$mask),2);
  } else {
   $this->cmd_ungline_b($from,$chan,$mask);
  }
 }
 
 function cmd_ungline_b($from,$chan,$mask) {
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
  $mymask = $this->save_preg($hostmask);
  $matched=0;
  foreach ($this->main->glines as $mask => &$gline) {
   if(preg_match("#^".$mymask."\$#i",$mask)) {
    if($gline['timer']) {
     kill_timer($gline['timer']);
    }
    unset($this->main->glines[$mask]);
    $matched++;
    $this->notice($from,$this->output($from['lang'],"GLINE_REMOVE",$mask));
   }
  }
  unset($gline);
  if($matched == 0) {
   $this->notice($from,$this->output($from['lang'],"GLINE_MATCH",$hostmask));
  }
 }
 
?>
