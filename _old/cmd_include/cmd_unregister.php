<?php
 
 $_COMMAND("cs:unregister","cmd_unregister","%C %1-","NEEDPRIV=botop REMOTE");
 
 function cmd_unregister($from,$chan,$reason) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if($channel['nodelete'] && !$from['accout']['botoper']) {
   $this->notice($from,$this->output($from['lang'],"UNREGISTER_NONE","NODELETE"));
   return false;
  }
  if($channel['nogaccess'] && !$from['accout']['botadmin']) {
   $this->notice($from,$this->output($from['lang'],"UNREGISTER_NONE","NOGACCESS"));
   return false;
  }
  $channel['disabled']=1;
  $channel['update']=true;
  if(FORCESAVE) {
   $conn = $this->main->connectmysql();
   mysql_query("UPDATE ".TABLENAME."channel SET `disabled` = '1', spamserv='0' WHERE `id` = ".$channel['id']);
   $this->main->disconnectmysql($conn);
  }
  if($channel['spamserv']) {
   $this->main->spamserv_send("PART ".$chan." :".($reason == "" ? "Bye." : $reason));
   $channel['spamserv']=0;
  }
  $this->main->send("PART ".$chan." :".($reason == "" ? "Bye." : $reason));
 }
 
?>
