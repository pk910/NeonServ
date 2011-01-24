<?php
 
 $_COMMAND("cs:bind","cmd_bind","%D %C %1 %2 %3-","NEEDPRIV=botadmin PARAMCOUNT=2");
 
 function cmd_bind($from,$chan,$com,$proc,$args) {
  if($this->main->commands[strtolower($com)]) {
   $this->notice($from,$this->output($from['lang'],"BIND_NONE",$com));
   return false;
  }
  $entry['com']=strtolower($com);
  $entry['proc']=strtolower($proc);
  $entry['args']=$args;
  $conn = $this->main->connectmysql();
  mysql_query("INSERT INTO `".TABLENAME."commands` (`com`,`proc`,`args`) VALUES ('".mysql_real_escape_string($entry['com'])."','".mysql_real_escape_string($entry['proc'])."','".mysql_real_escape_string($entry['args'])."')");
  $this->main->disconnectmysql($conn);
  $this->main->commands[strtolower($com)]=$entry;
  $this->notice($from,$this->output($from['lang'],"BIND_DONE",$com,$proc.($args ? " ".$args : "")));
 }

?>
