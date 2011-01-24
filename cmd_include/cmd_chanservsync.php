<?php
 
 $_COMMAND("cs:chanservsync","cmd_chanservsync","%C %1","VALIDCHAN");
 /*
  * This function is wrote for the currently most wanted bots in the OnlineGamesNet network.
  */
 
 function cmd_chanservsync($from,$chan,$bot) {
  $bots=array();
  $bots['chanserv']=true;
  $bots['airb0t']=array('airb0t','airbot');
  $bots['centravi']=array('centravi');
  $bots['chip']=array('chip');
  $bots['arcticserv']=array('arcticserv');
  //add bots here
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < 500) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if(!$bot || $bot == "") $bot="chanserv";
  $channode=&$this->main->cache['channel'][strtolower($chan)];
  if(!$channode['users'][strtolower($bot)]) {
   $this->notice($from,$this->output($from['lang'],"USER_NOT_JOINED",$bot,$chan));
   return false;
  }
  if(strtolower($bot) == "chanserv") {
   //Chanserv is not authed so we bypass this check
   $this->cmd_chanservsync_b($from,$chan,$bot,false);
  } else {
   $this->main->getauth($bot,array(&$this,"cmd_chanservsync_b"),array($from,$chan,$bot,$bots));
  }
 }
 
 function cmd_chanservsync_b($from,$chan,$bot,$bots) {
  if($bots) {
   $auth = $this->main->cache['users'][strtolower($bot)]['auth'];
   $f=false;
   foreach($bots as $bi => $b) {
    foreach($b as $a) {
     if(strtolower($auth) == strtolower($a)) $f = $bi;
    }
   }
   if(!$f) {
    $this->notice($from,$this->output($from['lang'],"CSERVSYNC_UNKNOWN",$bot));
    return false;
   }
   $botident=$f;
  } else {
   $botident='chanserv';
  }
  $entry=array();
  $entry['from']=$from;
  $entry['chan']=$chan;
  $entry['ident']=$botident;
  $this->chanservsync[strtolower($bot)]=$entry;
  if($botident == "chip") {
   $this->main->send("PRIVMSG ".$chan." :chip users");
  } else {
   $this->main->send("PRIVMSG ".$bot." :users ".$chan);
  }
  $this->event($from,$chan,$from['fullcmd']);
 }
 
 function recv_chanservsync($from,$target,$text,$csync) {
  $text=str_replace(chr(9)," ",$text);
  $text=str_replace("","",$text);
  $text=str_replace("   "," ",$text);
  while(preg_match("/  /",$text)) {
   $text=str_replace("  "," ",$text);
  }
  echo$text."\n";
  $data=array();
  $exp=explode(" ",$text);
  switch (strtolower($csync['ident'])) {
   case "chanserv": 
    if($exp[0] == "Access" || strtolower($exp[0]) == strtolower($csync['chan'])) break;
    $data['access']=$exp[0];
    $data['auth']=$exp[1];
    $data['suspended']=(strtolower($exp[count($exp)-1]) == "suspended" ? true : false);
    $data['seen']=(strtolower($exp[2]) == "here" ? time() : (strtolower($exp[2]) == "never" ? 0 : $this->str2time(implode(" ",array_slice($exp,2,count($exp)-3)))));
    break;
   case "airb0t":
    if($exp[0] == "Userlist" || $exp[0] == "----") break;
    $data['access']=$exp[2];
    $data['auth']=$exp[0];
    $data['suspended']=false;
    $data['seen']=0;
    break;
   case "chip":
    if($exp[0] == "Owner:") {
     $data['access']=500;
     $data['auth']=$exp[1];
    } elseif($exp[0][0] == "@") {
     $data['access']=200;
     $data['auth']=substr($exp[0],1);
    } elseif($exp[0][0] == "+") {
     $data['access']=100;
     $data['auth']=substr($exp[0],1);
    }
    $data['suspended']=false;
    $data['seen']=0;
    break;
   case "centravi": 
    if($exp[0] == "Access" || strtolower($exp[0]) == strtolower($csync['chan']) || $exp[0] == "End") break;
    $data['access']=$exp[0];
    $data['auth']=$exp[1];
    $data['suspended']=(strtolower($exp[count($exp)-1]) == "suspended" ? true : false);
    $data['seen']=(strtolower($exp[2]) == "here" ? time() : (strtolower($exp[2]) == "never" ? 0 : $this->str2time(implode(" ",array_slice($exp,2,count($exp)-3)))));
    break;
   case "arcticserv": 
    if($exp[0] == "Access" || strtolower($exp[0]) == strtolower($csync['chan']) || $exp[0] == "There") break;
    $data['access']=$exp[0];
    $data['auth']=$exp[1];
    $data['suspended']=($exp[2] == "suspended" ? true : false);
    $data['seen']=0;
    break;
  }
  if(is_numeric($data['access'])) {
   if($data['access'] == 500) $data['access'] = 499;
   if($userid=$this->main->user_name[strtolower($auth)]) {
    $this->recv_chanservsync_b($csync,$data);
   } else {
    $this->main->checkuser($data['auth'],array(&$this,"recv_chanservsync_b"),array($csync,$data),true);
   }
  }
 }
 
 function recv_chanservsync_b($csync,$data,$notfound = false) {
  if($notfound && is_string($notfound) && $notfound != "") { //if this is not true, the authnick doesn't exist. so we ignore it
   $this->create_user($notfound); //create user if not exists
  } elseif($notfound) {
   return 0;
  }
  $chan=$csync['chan'];
  $chanid=$this->main->channel_name[strtolower($chan)];
  $userid=$this->main->user_name[strtolower($data['auth'])];
  $channel=&$this->main->channel[$chanid];
  $user = &$this->main->user[$userid];
  $auth=&$user['user'];
  if($chanuserid = $this->main->chanuser_fast[$chanid."-".$userid]) {
   //User is already added - only change access if the old one is lower
   $chanuser = &$this->main->chanuser[$chanuserid];
   if($chanuser['access'] < $data['access']) {
    $chanuser['access']=$data['access'];
    $chanuser['update']=true;
    if(FORCESAVE) {
     $conn = $this->main->connectmysql();
     mysql_query("UPDATE ".TABLENAME."chanuser SET `access` = ".$data['access']." WHERE `id` = ".$chanuser['id']);
     $id=mysql_insert_id();
     $this->main->chanuser[$i]['id']=$id;
     $this->main->disconnectmysql($conn);
    }
    $this->notice($csync['from'],$this->output($csync['from']['lang'],"CLVL_CHANGED",$user['user'],$chanuser['access'],$chan)); 
   }
  } else {
   $entry['cid']=$chanid;
   $entry['uid']=$userid;
   $entry['cname']=$channel['name'];
   $entry['uname']=$user['user'];
   $entry['access']=$data['access'];
   $entry['update']=true;
   $this->main->chanuser[]=$entry;
   $i=array_search($entry, $this->main->chanuser);
   if(FORCESAVE) {
    $conn = $this->main->connectmysql();
    mysql_query("INSERT INTO ".TABLENAME."chanuser (`cid`,`uid`,`cname`,`uname`,`access`) VALUES (".$chanid.",".$userid.",'".mysql_real_escape_string($channel['name'])."','".mysql_real_escape_string($user['user'])."','".$data['access']."');");
    $id=mysql_insert_id();
    $this->main->chanuser[$i]['id']=$id;
    $this->main->disconnectmysql($conn);
   }
   $this->main->chanuser_fast[$chanid."-".$userid] = $i;
   $this->notice($csync['from'],$this->output($csync['from']['lang'],"ADDUSER_ADDED",$user['user'],$chan,$data['access']));
  }
 }

?>
