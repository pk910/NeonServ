<?php
 
 $_COMMAND("cs:adduser","cmd_adduser","%C %1 %2","VALIDCHAN PARAMCOUNT=2");
 
 function cmd_adduser($from,$chan,$target,$access) {
  switch (strtolower($access)) {
   case "owner":
    $access = 500;
    break;
   case "coowner":
    $access = 400;
    break;
   case "master":
    $access = 300;
    break;
   case "op":
    $access = 200;
    break;
   case "peon":
    $access = 500;
    break;
  }
  if($access < 1 || $access > 500) {
   $this->notice($from,$this->output($from['lang'],"ADDUSER_BAD_ACCESS",$target));
   return false;
  }
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canadd'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if($access >= $from['access']) {
   $this->notice($from,$this->output($from['lang'],"ADDUSER_LOW_ACCESS"));
   return false;
  }
  if($target[0] == "*") {
   $auth = substr($target,1);
   $this->main->checkuser($auth,array(&$this,"cmd_adduser_b"),array($from,$chan,$target,$access),true);
  } else {
   $this->main->getauth($target,array(&$this,"cmd_adduser_b"),array($from,$chan,$target,$access));
  }
 }
 
 function cmd_adduser_b($from,$chan,$target,$access,$notfound = false) {
  if($notfound && $target[0] == "*") {
   if(!is_string($notfound)) {
    $target = substr($target,1);
    $this->notice($from,$this->output($from['lang'],"AUTH_NOT_EXIST",$target));
    return false;
   }
  } elseif($notfound) {
   $this->notice($from,$this->output($from['lang'],"USER_NOT_EXIST",$target));
   return false;
  }
  if($target[0] == "*") {
   $auth = $notfound;
  } else {
   $auth = $this->main->cache['users'][strtolower($target)]['auth'];
  }
  if(!$auth) {
   $this->notice($from,$this->output($from['lang'],"USER_NOT_AUTHED",$target));
   return false;
  }
  $this->create_user($auth); //create user if not exists
  $chanid=$this->main->channel_name[strtolower($chan)];
  $userid=$this->main->user_name[strtolower($auth)];
  $channel=&$this->main->channel[$chanid];
  $user = &$this->main->user[$userid];
  if($chanuserid = $this->main->chanuser_fast[$chanid."-".$userid]) {
   $chanuser = &$this->main->chanuser[$chanuserid];
   $this->notice($from,$this->output($from['lang'],"ADDUSER_ALREADY_ADDED",$auth,$chan,$chanuser['access']));
   return false;
  }
  $entry['cid']=$chanid;
  $entry['uid']=$userid;
  $entry['cname']=$channel['name'];
  $entry['uname']=$user['user'];
  $entry['access']=floor($access);
  $entry['update']=true;
  $this->main->chanuser[]=$entry;
  $i=array_search($entry, $this->main->chanuser);
  if(FORCESAVE) {
   $conn = $this->main->connectmysql();
   mysql_query("INSERT INTO ".TABLENAME."chanuser (`cid`,`uid`,`cname`,`uname`,`access`) VALUES (".$chanid.",".$userid.",'".mysql_real_escape_string($channel['name'])."','".mysql_real_escape_string($user['user'])."','".floor($access)."');");
   $id=mysql_insert_id();
   $this->main->chanuser[$i]['id']=$id;
   $this->main->disconnectmysql($conn);
  }
  $this->main->chanuser_fast[$chanid."-".$userid] = $i;
  $this->notice($from,$this->output($from['lang'],"ADDUSER_ADDED",$auth,$chan,$access));
  $this->event($from,$chan,$from['fullcmd']);
 }

?>
