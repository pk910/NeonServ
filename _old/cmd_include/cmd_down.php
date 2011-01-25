<?php
 
 $_COMMAND("cs:down","cmd_down","%C","VALIDCHAN");
 
 function cmd_down($from,$chan) {
  $usernode = &$this->main->cache['users'][strtolower($from['nick'])];
  $channode = &$this->main->cache['channel'][strtolower($chan)];
  if($usernode['channel'][strtolower($chan)]['o'] || $usernode['channel'][strtolower($chan)]['v']) {
   $this->main->send("MODE ".$chan." -ov ".$from['nick']." ".$from['nick']);
   $this->event($from,$chan,$from['fullcmd']);
   return true;
  } else {
   $this->notice($from,$this->output($from['lang'],"DOWN_NOT_OPED_OR_VOICED",$chan));
   return false;
  }
 }

?>
