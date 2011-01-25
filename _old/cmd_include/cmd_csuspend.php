<?php
 
 $_COMMAND("cs:csuspend","cmd_csuspend","%C %1 %2-","VALIDCHAN NEEDPRIV=botop PARAMCOUNT=2 REMOTE");
 
 function cmd_csuspend($from,$chan,$duration,$reason) {
  if($chanid=$this->main->channel_name[strtolower($chan)]) {
   $channel=&$this->main->channel[$chanid];
   if($channel['disabled'] == 1) {
    if($channel['suspended'] == 1) {
     $this->notice($from,$this->output($from["lang"],"CSUSPEND_ALREADY",$chan));
    } else {
     $this->notice($from,$this->output($from["lang"],"CMD_CHANNEL"));
    }
   } else {
    if($channel['nodelete'] && !$from['accout']['botoper']) {
     $this->notice($from,$this->output($from['lang'],"UNREGISTER_NONE","NODELETE"));
     return false;
    }
    if($channel['nogaccess'] && !$from['accout']['botadmin']) {
     $this->notice($from,$this->output($from['lang'],"UNREGISTER_NONE","NOGACCESS"));
     return false;
    }
    $dur = $this->str2time($duration,$from);
    if($dur === false) return false;
    $entry=array();
    if($dur > 0) {
     $channel['suspended_expire']=time()+$dur;
     $channel['suspended_timer']=timer($dur,array(&$this,"csuspend_expire"),array($chanid));
    }
    $channel['suspended_uid']=$from['account']['id'];
    $channel['suspended_reason']=$reason;
    $channel['disabled']=1;
    $channel['suspended']=1;
    $channel['update']=true;
    $this->main->send("PART ".$chan." :suspended.");
    if(FORCESAVE) {
     $conn = $this->main->connectmysql();
     mysql_query("UPDATE `".TABLENAME."channel` SET `suspended` = '".$channel['suspended']."',`disabled` = '".$channel['disabled']."', `suspended_expire` = '".$channel['suspended_expire']."', `suspended_uid` = '".$channel['suspended_uid']."', `suspended_reason` = '".mysql_real_escape_string($channel['suspended_reason'])."' WHERE `id` = ".$chanid);
     $this->main->disconnectmysql($conn);
    }
    $this->notice($from,$this->output($from["lang"],"CSUSPEND_DONE",$chan));
   }
  } else {
   $this->notice($from,$this->output($from["lang"],"CMD_CHANNEL"));
  }
 }
 
 function csuspend_expire($chanid) {
  if($channel=&$this->main->channel[$chanid]) {
   $channel['suspended_expire']=time()+$dur;
   unset($channel['suspended_timer']);
   $channel['suspended_uid']=0;
   $channel['suspended_reason']="";
   $channel['disabled']=0;
   $channel['suspended']=0;
   $channel['update']=true;
   $this->main->send("JOIN ".$channel['name']);
    if(FORCESAVE) {
     $conn = $this->main->connectmysql();
     mysql_query("UPDATE `".TABLENAME."channel` SET `suspended` = '".$channel['suspended']."',`disabled` = '".$channel['disabled']."', `suspended_expire` = '".$channel['suspended_expire']."', `suspended_uid` = '".$channel['suspended_uid']."', `suspended_reason` = '".mysql_real_escape_string($channel['suspended_reason'])."' WHERE `id` = ".$chanid);
     $this->main->disconnectmysql($conn);
    }
  }
 }
 
?>
