<?php
 
 $_COMMAND("cs:cunsuspend","cmd_cunsuspend","%C","NEEDPRIV=botop REMOTE");
 
 function cmd_cunsuspend($from,$chan) {
  if($chanid=$this->main->channel_name[strtolower($chan)]) {
   $channel=&$this->main->channel[$chanid];
   if($channel['suspended'] == 0) {
    $this->notice($from,$this->output($from["lang"],"CUNSUSPEND_NONE",$chan));
   } else {
    if($channel['suspended_timer']) {
     $channel['suspended_expire']=0;
     kill_timer($channel['suspended_timer']);
     unset($channel['suspended_timer']);
    }
    $channel['suspended_uid']=0;
    $channel['suspended_reason']="";
    $channel['disabled']=0;
    $channel['suspended']=0;
    $channel['update']=true;
    $this->main->send("JOIN ".$chan);
    if(FORCESAVE) {
     $conn = $this->main->connectmysql();
     mysql_query("UPDATE `".TABLENAME."channel` SET `suspended` = '".$channel['suspended']."',`disabled` = '".$channel['disabled']."', `suspended_expire` = '".$channel['suspended_expire']."', `suspended_uid` = '".$channel['suspended_uid']."', `suspended_reason` = '".mysql_real_escape_string($channel['suspended_reason'])."' WHERE `id` = ".$chanid);
     $this->main->disconnectmysql($conn);
    }
    $this->notice($from,$this->output($from["lang"],"CUNSUSPEND_DONE",$chan));
   }
  } else {
   $this->notice($from,$this->output($from["lang"],"CMD_CHANNEL"));
  }
 }
 
?>
