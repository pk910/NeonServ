<?php
 
 $_COMMAND("cs:flags","cmd_flags","%D %C %1 %2-","NEEDPRIV=botadmin PARAMCOUNT=1");
 
 function cmd_flags($from,$chan,$com,$flags) {
  if(!$this->main->commands[strtolower($com)]) {
   $this->notice($from,$this->output($from['lang'],"UNBIND_NONE",$com));
   return false;
  }
  if($flags != "") {
   if($flags == "*") $flags="";
   $conn = $this->main->connectmysql();
   mysql_query("UPDATE `".TABLENAME."commands` SET `flags` = '".mysql_real_escape_string($flags)."' WHERE `com` = '".mysql_real_escape_string($com)."'");
   $this->main->disconnectmysql($conn);
   $this->main->commands[strtolower($com)]['flags']=$flags;
  }
  $this->notice($from,$this->output($from['lang'],"BIND_FLAGS",$com,$this->main->commands[strtolower($com)]['flags']));
 }

?>
