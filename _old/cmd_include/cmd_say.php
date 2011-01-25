<?php
 
 $_COMMAND("cs:say","cmd_say","%C %1 %2-","VALIDCHAN PARAMCOUNT=2");
 
 function cmd_say($from,$chan,$target,$text) {
  $this->main->send("PRIVMSG ".$target." :".$text);
 }
 
?>
