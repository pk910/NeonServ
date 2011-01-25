<?php
 
 $_COMMAND("cs:delfun","cmd_delfun","%D %C %1 %2","NEEDPRIV=botadmin PARAMCOUNT=2");
 
 function cmd_delfun($from,$chan,$language,$com) {
  $found=false;
  foreach ($this->main->lang->lang as $id => $lang) {
   if(strtolower($language) == strtolower($lang['name']) || strtolower($language) == strtolower($lang['tag'])) {
    $found=$id;
   }
  }
  if(!$found) {
   $this->notice($from,$this->output($from['lang'],"USET_LANGUAGE_UNKNOWN",$value));
   return false;
  }
  if(!$this->main->funcmd[$found][strtolower($com)]) {
   $this->notice($from,$this->output($from['lang'],"UNBIND_NONE",$com));
   return false;
  }
  $conn = $this->main->connectmysql();
  mysql_query("DELETE FROM `".TABLENAME."funcmd` WHERE `cmd`='".strtolower(mysql_real_escape_string($com))."' AND `lang` = '".$found."'");
  $this->main->disconnectmysql($conn);
  unset($this->main->funcmd[$found][strtolower($com)]);
  $this->notice($from,$this->output($from['lang'],"DELFUN_DONE",$com));
 }

?>
