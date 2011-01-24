<?php
 
 $_COMMAND("cs:giveownership","cmd_giveowner","%C %1","VALIDCHAN PARAMCOUNT=1");
 
 function cmd_giveowner($from,$chan,$target) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < 500) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if($target[0] == "*") {
   $auth = substr($target,1);
   $this->main->checkuser($auth,array(&$this,"cmd_giveowner_b"),array($from,$chan,$target));
  } else {
   $this->main->getauth($target,array(&$this,"cmd_giveowner_b"),array($from,$chan,$target));
  }
 }
 
 function cmd_giveowner_b($from,$chan,$target,$notfound = false) {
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
  
  $chanuseridb = $this->main->chanuser_fast[$chanid."-".$from['account']['id']];
  $chanuser = &$this->main->chanuser[$chanuserid];
  $chanuserb = &$this->main->chanuser[$chanuseridb];
  if($chanuser != $chanuserb) {
   $chanuserb['access'] = 499;
   $chanuserb['update'] = true;
   $chanuser['access'] = 500;
   $chanuser['update'] = true;
   if(FORCESAVE) {
    $conn = $this->main->connectmysql();
    mysql_query("UPDATE ".TABLENAME."chanuser SET `access` = '499' WHERE `id` = ".$chanuserb['id']);
    mysql_query("UPDATE ".TABLENAME."chanuser SET `access` = '500' WHERE `id` = ".$chanuser['id']);
    $this->main->disconnectmysql($conn);
   }
  }
  $this->notice($from,$this->output($from['lang'],"GIVEOWNER_DONE",$chan,$auth,$from['account']['user'])); 
  $this->event($from,$chan,$from['fullcmd']);
 }
 
?>
