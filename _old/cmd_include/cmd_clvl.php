<?php
 
 $_COMMAND("cs:clvl","cmd_clvl","%C %1 %2","VALIDCHAN PARAMCOUNT=2");
 
 function cmd_clvl($from,$chan,$target,$access) {
  if($access < 1 || $access > 500) {
   $this->notice($from,$this->output($from['lang'],"ADDUSER_BAD_ACCESS",$access));
   return false;
  }
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canclvl'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if($access >= $from['access']) {
   $this->notice($from,$this->output($from['lang'],"ADDUSER_LOW_ACCESS",$auth));
   return false;
  }
  if($target[0] == "*") {
   $auth = substr($target,1);
   $this->main->checkuser($auth,array(&$this,"cmd_clvl_b"),array($from,$chan,$target,$access));
  } else {
   $this->main->getauth($target,array(&$this,"cmd_clvl_b"),array($from,$chan,$target,$access));
  }
 }
 
 function cmd_clvl_b($from,$chan,$target,$access,$notfound = false) {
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
   if(!$userid) {
    echo"userid\n";
   }
   $this->notice($from,$this->output($from['lang'],"DELUSER_NOT_ADDED",$auth,$chan));
   return false;
  }
  $chanuser = &$this->main->chanuser[$chanuserid];
  if($chanuser['access'] >= $from['access']) {
   $this->notice($from,$this->output($from['lang'],"DELUSER_OUTRANKED",$auth));
   return false;
  }
  $chanuser['access'] = floor($access);
  $chanuser['update'] = true;
  if(FORCESAVE) {
   $conn = $this->main->connectmysql();
   mysql_query("UPDATE ".TABLENAME."chanuser SET `access` = '".floor($access)."' WHERE `id` = ".$chanuser['id']);
   $this->main->disconnectmysql($conn);
  }
  $this->notice($from,$this->output($from['lang'],"CLVL_CHANGED",$auth,$chanuser['access'],$chan)); 
  $this->event($from,$chan,$from['fullcmd']);
 }

?>
