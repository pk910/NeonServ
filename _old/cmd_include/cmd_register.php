<?php
 
 $_COMMAND("cs:register","cmd_register","%C %1 %2","NEEDPRIV=botop PARAMCOUNT=1 REMOTE");
 
 function cmd_register($from,$chan,$owner,$override=0) {
  if($chan[0] != "#") {
   $chan="#".$chan;
  }
  if($chanid=$this->main->channel_name[strtolower($chan)]) {
   $channel=&$this->main->channel[$chanid];
   if($channel['disabled'] == 0 || $channel['suspended'] == 1) {
    $this->notice($from,$this->output($from['lang'],"REGISTER_ALREADY",$chan));
    return false;
   }
  }
  if($dnrid = $this->main->dnrlist_fast['chan'][strtolower($chan)]) {
   $dnr=&$this->main->dnrlist[$dnrid];
   $this->notice($from,$this->output($from['lang'],"REGISTER_NOREGISTER",$chan,$this->time2str($dnr['expire']-time(),2,$from['lang']),$dnr['reason']));
   return false;
  }
  if($owner[0] == "*") {
   $auth = substr($owner,1);
   $this->main->checkuser($auth,array(&$this,"cmd_register_b"),array($from,$chan,$owner,$override),true);
  } else {
   $this->main->getauth($owner,array(&$this,"cmd_register_b"),array($from,$chan,$owner,$override));
  }
 }
  
 function cmd_register_b($from,$chan,$owner,$override,$notfound = false) {
  if($notfound && $owner[0] == "*") {
   if(!is_string($notfound)) {
    $owner = substr($owner,1);
    $this->notice($from,$this->output($from['lang'],"AUTH_NOT_EXIST",$owner));
    return false;
   }
  } elseif($notfound) {
   $this->notice($from,$this->output($from['lang'],"USER_NOT_EXIST",$owner));
   return false;
  }
  if($owner[0] == "*") {
   $auth = $notfound;
  } else {
   $auth = $this->main->cache['users'][strtolower($owner)]['auth'];
  }
  if(!$auth) {
   $this->notice($from,$this->output($from['lang'],"USER_NOT_AUTHED",$owner));
   return false;
  }
  $conn = $this->main->connectmysql();
  $userid = $this->create_user($auth,$conn); //create user if not exists
  $channel=false;
  if($chanid=$this->main->channel_name[strtolower($chan)]) {
   if($override == 1) {
    $channel=&$this->main->channel[$chanid];
    $channel['disabled']=0;
    $channel['registered']=time();
    $channel['update']=true;
    if(FORCESAVE) {
     mysql_query("UPDATE ".TABLENAME."channel SET `disabled` = '0' WHERE `id` = ".$channel['id']);
    }
   } else {
    $this->main->channel[$chanid]=null;
    unset($this->main->channel_name[strtolower($chan)]);
    mysql_query("DELETE FROM channel WHERE id=".$chanid);  
    foreach ($this->main->chanuser as $cuid => $chanuser) {
     if($chanuser['cid'] == $chanid) {
      if(FORCESAVE) {
       mysql_query("DELETE FROM ".TABLENAME."chanuser WHERE id=".$chanuser['id']);
      }
      unset($this->main->chanuser_fast[$chanuser['cid']."-".$chanuser['uid']]);
      $this->main->chanuser[$cuid]=null;
      unset($this->main->chanuser[$cuid]);
     }
    }
   }
  }
  if(!$channel) {
   $result=mysql_query("SELECT value FROM general WHERE name='cid'");
   if(mysql_num_rows($result) == 0) {
    mysql_query("INSERT INTO general (name, value) VALUES ('cid', '1');");
    $cid = 1;
   } else {
    $row = mysql_fetch_array($result);
    $cid = $row['value'];
    $cid++;
    mysql_query("UPDATE general SET value='".$cid."' WHERE name='cid';");
   }
   mysql_free_result($result);
   mysql_query("INSERT INTO channel (name, id) VALUES ('".mysql_real_escape_string($chan)."', '".$cid."');");
   $result=mysql_query("SELECT * FROM channel WHERE id = ".$cid);
   $row = mysql_fetch_array($result);
   mysql_free_result($result);
   $this->main->channel[$cid]=$row;
   $this->main->channel[$cid]['registered']=time();;
   $this->main->channel[$cid]['update']=false;
   $this->main->channel_name[strtolower($chan)]=$cid;
  } else {
   $cid=$channel['id'];
  }
  $found=false;
  foreach ($this->main->chanuser as $cuid => &$chanuser) {
   if($chanuser['cid'] == $cid && $chanuser['uid'] == $userid) {
    $chanuser['access']=500;
    $chanuser['update']=true;
    if(FORCESAVE) {
     mysql_query("UPDATE ".TABLENAME."chanuser SET access='500' WHERE id=".$chanuser['id']);
    }
    $found=true;
   } else if($chanuser['cid'] == $cid && $chanuser['access'] == 500) {
    $chanuser['access']=499;
    if(FORCESAVE) {
     mysql_query("UPDATE ".TABLENAME."chanuser SET access='499' WHERE id=".$chanuser['id']);
    }
    $chanuser['update']=true;
   }
  }
  if(!$found) {
   $entry['cid']=$cid;
   $entry['uid']=$userid;
   $entry['cname']=$chan;
   $entry['uname']=$auth;
   $entry['access']=500;
   $entry['update']=true;
   $this->main->chanuser[]=$entry;
   $i=array_search($entry, $this->main->chanuser);
   if(FORCESAVE) {
    mysql_query("INSERT INTO ".TABLENAME."chanuser (`cid`,`uid`,`cname`,`uname`,`access`) VALUES (".$cid.",".$userid.",'".mysql_real_escape_string($chan)."','".mysql_real_escape_string($auth)."','500');");
    $id=mysql_insert_id();
    $this->main->chanuser[$i]['id']=$id;
   }
   $this->main->chanuser_fast[$cid."-".$userid] = $i;
  }
  mysql_close($conn);
  $this->main->send("JOIN ".$chan);
  $this->notice($from,$this->output($from['lang'],"REGISTER_DONE",$chan,$auth));
 }
 
 
?>
