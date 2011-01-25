<?php
 
 $_COMMAND("cs:debug","cmd_debug","%C %1-","NEEDPRIV=botadmin PARAMCOUNT=1");
 
 function cmd_debug($from,$chan,$cmd) {
  $this->main->save(); //security first
  ob_start();
  $ret = eval($cmd);
  $out = ob_get_contents();
  ob_end_clean();
  $lines = explode("\n",$out);
  for($i=0;$i<count($lines);$i++) {
   if($lines[$i]!="") {
    $this->main->send("PRIVMSG ".($chan ? $chan : $from['nick'])." :".$lines[$i]);
   }
  }
  $lines = explode("\n",$ret);
  for($i=0;$i<count($lines);$i++) {
   if($lines[$i]!="") {
    $this->main->send("PRIVMSG ".($chan ? $chan : $from['nick'])." :".$lines[$i]);
   }
  }
 }
 
?>
