<?php
 
 $_COMMAND("cs:nick","cmd_nick","%C %1","NEEDPRIV=botadmin PARAMCOUNT=1");
 
 function cmd_nick($from,$chan,$newnick,$spamserv="0") {
  if($spamserv == "0") {
   if(strtolower($this->main->cache['botnick']) == strtolower($newnick)) {
    if($this->main->cache['botnick'] != $newnick) {
     $this->cmd_nick_b($from,$chan,$newnick,$spamserv,true);
    }
    return false;
   }
  } else {
   if(strtolower($this->main->cache['spamserv_nick']) == strtolower($newnick)) {
    if($this->main->cache['spamserv_nick'] != $newnick) {
     $this->cmd_nick_b($from,$chan,$newnick,$spamserv,true);
    }
    return false;
   }
  }
  $this->main->getauth($newnick,array(&$this,"cmd_nick_b"),array($from,$chan,$newnick,$spamserv));
 }
 
 function cmd_nick_b($from,$chan,$newnick,$spamserv,$notfound=false) {
  if($notfound) {
   $this->main->cache[($spamserv == "1" ? 'spamserv_' : '').'newnick'] = $newnick;
   if($spamserv == "0") {
    $this->main->send("NICK ".$newnick);
   } else {
    $this->main->spamserv_send("NICK ".$newnick);
   }
  } else {
   $this->notice($from,$this->output($from['lang'],"NICK_ALREADY"));
  }
 }

?>
