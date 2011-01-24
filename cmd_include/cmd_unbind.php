<?php
 
 $_COMMAND("cs:unbind","cmd_unbind","%D %C %1","NEEDPRIV=botadmin PARAMCOUNT=1");
 
 function cmd_unbind($from,$chan,$com) {
  if(!$this->main->commands[strtolower($com)]) {
   $this->notice($from,$this->output($from['lang'],"UNBIND_NONE",$com));
   return false;
  }
  $conn = $this->main->connectmysql();
  mysql_query("DELETE FROM `".TABLENAME."commands` WHERE `com`='".strtolower(mysql_real_escape_string($com))."'");
  $this->main->disconnectmysql($conn);
  unset($this->main->commands[strtolower($com)]);
  $this->notice($from,$this->output($from['lang'],"UNBIND_DONE",$com));
 }

?>
