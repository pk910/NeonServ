<?php
 
 $_COMMAND("cs:downall","cmd_downall","%C","");
 
 function cmd_downall($from,$chan) {
  $usernode = &$this->main->cache['users'][strtolower($from['nick'])];
  foreach ($usernode['channel'] as $chan => $flags) { 
   $channode = &$this->main->cache['channel'][$chan];
   if($usernode['channel'][$chan]['o'] || $usernode['channel'][$chan]['v']) {
    $this->main->send("MODE ".$chan." -ov ".$from['nick']." ".$from['nick']);
   }
  }
 }

?>
