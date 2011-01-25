<?php
 
 $_COMMAND("cs:noregister","cmd_noregister","%C %1-","NEEDPRIV=botop PARAMCOUNT=2");
 
 function cmd_noregister($from,$chan,$allparams) {
  $params=explode(" ",$allparams,2);
  if($cid = $this->main->channel_name[strtolower($chan)]) {
   if($this->main->channel[$cid]['disabled'] != 1) {
    $this->notice($from,$this->output($from['lang'],"NOREGISTER_REGISTERED",$chan));
    return 0;
   }
  }
  if($dnrid=$this->main->dnrlist_fast['chan'][strtolower($chan)]) {
   //change reason & duration
   $dnr=&$this->main->dnrlist[$dnrid];
   if(strtolower($params[0]) == "edit") {
    $params=explode(" ",$allparams,3);
    if(!$dur = $this->str2time($params[1],$from)) return false;
    kill_timer($dnr['timer']);
    if(FORCESAVE) {
     $conn = $this->main->connectmysql();
     mysql_query("UPDATE ".TABLENAME."dnrlist SET `expire`,`reason`,`uid`,`time` ('".(time()+$dur)."','".mysql_real_escape_string($params[2])."','".$from['account']['id']."','".time()."' WHERE `id` = ".$dnr['id']);
     $this->main->disconnectmysql($conn);
    }
    $dnr['expire']=time()+$dur;
    $dnr['reason']=$params[2];
    $dnr['uid']=$from['account']['id'];
    $dnr['time']=time();
    $dnr['timer'] = timer($dur,array(&$this,"dnr_expired"),array($dnr['id']));
    $this->notice($from,$this->output($from['lang'],"NOREGISTER_CHANGED"));
   } else {
    $this->notice($from,$this->output($from['lang'],"NOREGISTER_ALREADY",$chan,$this->time2str($dnr['expire']-time(),2,$from['lang']),$dnr['reason']));
    $this->notice($from,$this->output($from['lang'],"NOREGISTER_ALREADY2",$exp[0],$exp[1]));
   }
  } else {
   //add channel to dnrlist
   if(!$dur = $this->str2time($params[0],$from)) return false;
   $entry=array();
   $entry['chan']=$chan;
   $entry['expire']=time()+$dur;
   $entry['time']=time();
   $entry['uid']=$from['account']['id'];
   $entry['reason']=$params[1];
   if(FORCESAVE) {
    $conn = $this->main->connectmysql();
    mysql_query("INSERT INTO ".TABLENAME."dnrlist (`chan`,`account`,`time`,`expire`,`uid`,`reason`) VALUES ('".mysql_real_escape_string($chan)."',NULL,'".$entry['time']."','".$entry['expire']."','".$entry['uid']."','".mysql_real_escape_string($entry['reason'])."');");
    $id=mysql_insert_id();
    $this->main->disconnectmysql($conn);
   } else {
    $md=md5(microtime(true));
    $this->main->dnrlist[]=$md;
    $id=array_search($md,$this->main->dnrlist);
    if($id == 0) {
     unset($this->main->dnrlist[0]);
     $id=1;
    }
   }
   $this->main->dnrlist[$id]['id']=$id;
   $this->main->dnrlist[$id]['timer'] = timer($dur,array(&$this,"dnr_expired"),array($id));
   $this->main->dnrlist_fast['chan'][strtolower($chan)] = $id;
   $this->notice($from,$this->output($from['lang'],"NOREGISTER_ADDED"));
  }
 }
 
 function dnr_expired($id) {
  if($dnr=$this->main->dnrlist[$id]) {
   unset($this->main->dnrlist_fast[($dnr['chan'] ? 'chan' : 'account')][strtolower(($dnr['chan'] ? $dnr['chan'] : $dnr['account']))],$this->main->dnrlist[$id]);
  }
 }

?>
