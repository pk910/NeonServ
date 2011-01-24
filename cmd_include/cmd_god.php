<?php
 
 $_COMMAND("cs:god","cmd_god","%C %1","NEEDPRIV=botop NEEDPRIV=access");
 
 function cmd_god($from,$chan,$mode) {
  if($mode == "on" || $mode == "1") {
   $from['account']['god'] = 1;
   $from['account']['update']=true;
   $this->notice($from,$this->output($from['lang'],"GOD_ON"));
  } elseif($mode == "off" || $mode == "0") {
   $from['account']['god'] = 0;
   $from['account']['update']=true;
   $this->notice($from,$this->output($from['lang'],"GOD_OFF"));
  } else {
   if($from['account']['god']) {
    $from['account']['god']=0;
    $from['account']['update']=true;
	$this->notice($from,$this->output($from['lang'],"GOD_OFF"));
   } else {
    $from['account']['god']=1;
    $from['account']['update']=true;
	$this->notice($from,$this->output($from['lang'],"GOD_ON"));
   }
  }
  if(FORCESAVE) {
   $conn = $this->main->connectmysql();
   mysql_query("UPDATE ".TABLENAME."user SET `god` = '".$from['account']['god']."' WHERE `id` = ".$from['account']['id']);
   $this->main->disconnectmysql($conn);
  }
 }

?>
