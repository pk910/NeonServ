<?php
 
 $_COMMAND("cs:suspend","cmd_suspend","%C %1","VALIDCHAN PARAMCOUNT=1");
 
 function cmd_suspend($from,$chan,$target) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['cansuspend'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if($target[0] == "*") {
   $auth = substr($target,1);
   $this->main->checkuser($auth,array(&$this,"cmd_suspend_b"),array($from,$chan,$target));
  } else {
   $this->main->getauth($target,array(&$this,"cmd_suspend_b"),array($from,$chan,$target));
  }
 }
 
 function cmd_suspend_b($from,$chan,$target,$notfound = false) {
  if($notfound && $target[0] == "*") {
   $target = substr($target,1);
   $this->notice($from,$this->output($from['lang'],"AUTH_NOT_EXIST",$target));
   return false;
  } elseif($notfound) {
   $this->notice($from,$this->output($from['lang'],"USER_NOT_EXIST",$target));
   return false;
  }
  if($target[0] == "*") {
   $auth = substr($target,1);
  } else {
   $auth = $this->main->cache['users'][strtolower($target)]['auth'];
  }
  if(!$auth) {
   $this->notice($from,$this->output($from['lang'],"USER_NOT_AUTHED",$target));
   return false;
  }
  $userid = $this->main->user_name[strtolower($auth)];
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if(!$userid || !($chanuserid = $this->main->chanuser_fast[$chanid."-".$userid])) {
   $this->notice($from,$this->output($from['lang'],"DELUSER_NOT_ADDED",$auth,$chan));
   return false;
  }
  $chanuser = &$this->main->chanuser[$chanuserid];
  if($chanuser['access'] >= $from['access'] && !($this->is_god($from['account'],$chan) && $from['account']['access'] >= $chanuser['access'])) {
   $this->notice($from,$this->output($from['lang'],"DELUSER_OUTRANKED",$auth));
   return false;
  }
  if($chanuser['suspended'] == 1) {
   $this->notice($from,$this->output($from['lang'],"SUSPEND_ALREADY",$auth)); 
   return false;
  }
  $chanuser['suspended'] = 1;
  $chanuser['update'] = true;
  if(FORCESAVE) {
   $conn = $this->main->connectmysql();
   mysql_query("UPDATE ".TABLENAME."chanuser SET `suspended` = '1' WHERE `id` = ".$chanuser['id']);
   $this->main->disconnectmysql($conn);
  }
  $this->notice($from,$this->output($from['lang'],"SUSPEND_DONE",$auth,$chan)); 
  $this->event($from,$chan,$from['fullcmd']);
 }

?>
