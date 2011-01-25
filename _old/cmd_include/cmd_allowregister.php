<?php
 
 $_COMMAND("cs:allowregister","cmd_allowregister","%C","NEEDPRIV=botop");
 
 function cmd_allowregister($from,$chan) {
  if($dnrid=$this->main->dnrlist_fast['chan'][strtolower($chan)]) {
   $dnr=$this->main->dnrlist[$dnrid];
   kill_timer($dnr['timer']);
   unset($this->main->dnrlist_fast[($dnr['chan'] ? 'chan' : 'account')][strtolower(($dnr['chan'] ? $dnr['chan'] : $dnr['account']))],$this->main->dnrlist[$id]);
   $this->notice($from,$this->output($from['lang'],"ALLOWREGISTER_DONE",$chan));
  } else {
   $this->notice($from,$this->output($from['lang'],"ALLOWREGISTER_NONE",$chan));
  }
 }

?>
