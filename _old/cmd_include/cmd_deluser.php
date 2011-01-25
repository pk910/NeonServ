<?php
 
 $_COMMAND("cs:deluser","cmd_deluser","%C %1","VALIDCHAN PARAMCOUNT=1");

 function cmd_deluser($from,$chan,$target) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['candel'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if($target[0] == "*") {
   $auth = substr($target,1);
   $this->cmd_deluser_b($from,$chan,$target);
  } else {
   $this->main->getauth($target,array(&$this,"cmd_deluser_b"),array($from,$chan,$target));
  }
 }
 
 function cmd_deluser_b($from,$chan,$target,$notfound = false) {
  if($notfound) {
   $this->notice($from,$this->output($from['lang'],"USER_NOT_EXIST",$target));
   return false;
  }
  if($target[0] == "*") {
   $auth = substr($target,1);
  } else {
   $auth = $this->main->cache['users'][strtolower($target)]['auth'];
  }
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $userid=$this->main->user_name[strtolower($auth)];
  if($userid && ($chanuserid = $this->main->chanuser_fast[$chanid."-".$userid])) {
   $chanuser = &$this->main->chanuser[$chanuserid];
   if($chanuser['access'] >= $from['access']) {
    $this->notice($from,$this->output($from['lang'],"DELUSER_OUTRANKED",$auth));
    return false;
   }
   $this->notice($from,$this->output($from['lang'],"DELUSER_DELETED",$auth,$chanuser['access'],$chan)); 
   $this->event($from,$chan,$from['fullcmd']);
   if(FORCESAVE) {
    $conn = $this->main->connectmysql();
    mysql_query("DELETE FROM ".TABLENAME."chanuser WHERE id=".$chanuserid);
    $this->main->disconnectmysql($conn);
   }
   unset($this->main->chanuser_fast[$chanid."-".$userid]);
   unset($this->main->chanuser[$chanuserid]);
  } else {
   $this->notice($from,$this->output($from['lang'],"DELUSER_NOT_ADDED",$auth,$chan));
  }
 }

?>
