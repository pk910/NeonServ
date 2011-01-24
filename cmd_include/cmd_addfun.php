<?php
 
 $_COMMAND("cs:addfun","cmd_addfun","%D %C %1 %2 %3-","NEEDPRIV=botadmin PARAMCOUNT=3");
 
 function cmd_addfun($from,$chan,$language,$com,$text) {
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
  if($this->main->funcmd[$found][strtolower($com)] || $this->main->commands[strtolower($com)]) {
   $this->notice($from,$this->output($from['lang'],"BIND_NONE",$com));
   return false;
  }
  $entry['cmd']=strtolower($com);
  $entry['lang']=$found;
  $entry['text']=$text;
  $conn = $this->main->connectmysql();
  mysql_query("INSERT INTO `".TABLENAME."funcmd` (`cmd`,`lang`,`text`) VALUES ('".mysql_real_escape_string($entry['cmd'])."','".mysql_real_escape_string($entry['lang'])."','".mysql_real_escape_string($entry['text'])."')");
  $this->main->disconnectmysql($conn);
  $this->main->funcmd[$found][strtolower($com)]=$entry;
  $this->notice($from,$this->output($from['lang'],"ADDFUN_DONE",$com));
 }

?>
