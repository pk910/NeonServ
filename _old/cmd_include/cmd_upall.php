<?php
 
 $_COMMAND("cs:upall","cmd_upall","%C","");
 
 function cmd_upall($from,$chan) {
  $usernode = &$this->main->cache['users'][strtolower($from['nick'])];
  foreach ($usernode['channel'] as $chan => $flags) {  
   $chanid=$this->main->channel_name[$chan];
   $channel=&$this->main->channel[$chanid];
   if($from['account'] && $chanuserid = $this->main->chanuser_fast[$chanid."-".$from['account']['id']]) {
    $access = $this->getaccess($from['account'],$chan,false);
    $channode = &$this->main->cache['channel'][$chan];
    if($access >= $channel['getop']) {
     if(!$usernode['channel'][$chan]['o'] || !$usernode['channel'][$chan]['v']) {
      if(VOICEANDOP) $this->main->send("MODE ".$chan." +ov ".$from['nick']." ".$from['nick']);
      else $this->main->send("MODE ".$chan." +o ".$from['nick']);
     }
    } else if($access >= $channel['getvoice']) {
     if(!$usernode['channel'][$chan]['v']) {
      $this->main->send("MODE ".$chan." +v ".$from['nick']);
     }
    }
   }
  }
 }

?>
