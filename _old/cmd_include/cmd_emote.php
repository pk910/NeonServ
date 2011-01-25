<?php
 
 $_COMMAND("cs:emote","cmd_emote","%C %1 %2-","VALIDCHAN PARAMCOUNT=2");
 
 function cmd_emote($from,$chan,$target,$text) {
  $this->main->send("PRIVMSG ".$target." :\001ACTION ".$text."\001");
 }
 
?>
