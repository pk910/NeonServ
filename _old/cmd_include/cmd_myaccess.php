<?php
 
 $_COMMAND("cs:myaccess","cmd_myaccess","%C %1","");
 
 function cmd_myaccess($from,$chan,$target) {
  if($target == "") {
   $target = $from['nick'];
  }
  if(strtolower($target) == strtolower($from['nick'])) {
   $this->cmd_myaccess_b($from,$chan,$target,true);
  } else {
   $user = &$from['account'];
   if($user['botop']) {
    if($target[0] == "*") {
     $auth = substr($target,1);
     $this->main->checkuser($auth,array(&$this,"cmd_myaccess_b"),array($from,$chan,$target,false));
    } else {
     $this->main->getauth($target,array(&$this,"cmd_myaccess_b"),array($from,$chan,$target,false));
    }
   } else {
    $this->notice($from,$this->output($from['lang'],"MYACCESS_OPER"));
   }
  }
 }
 
 function cmd_myaccess_b($from,$chan,$target,$nohidden,$notfound = false) {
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
  $user = &$this->main->user[$userid];
  if($user['hiddenaccess'] && !$nohidden) {
   $this->notice($from,$this->output($from['lang'],"MYACCESS_HIDDEN"));
   return false;
  }
  $this->notice($from,$this->output($from['lang'],"MYACCESS_TOP",$user['user']));
  if($user['access'] > 0) {
   if($user['god']) {
    $type="MYACCESS_GACCESS_GOD";
   } else {
    $type="MYACCESS_GACCESS";
   }
   $this->notice($from,$this->output($from['lang'],$type,$user['access']));
  }
  $arr=array();
  foreach ($this->main->chanuser as $id => $chanuser) {
   $chan=&$this->main->channel[$chanuser['cid']];
   if($chanuser['uid'] == $userid && $chan['disabled'] == 0) {
    $arr[$id]=$chanuser;
   }
  }
  usort($arr,"sort_by_chanaccess");
  $owner=0;
  foreach ($arr as $id => $chanuser) {
   $flags="";
   $chan=&$this->main->channel[$chanuser['cid']];
   if($chanuser['access'] >= $chan['getop']) {
    $flags="o";
   }
   if($chanuser['access'] >= $chan['getvoice']) {
    $flags.="v";
   }
   $this->notice($from,"[".$chanuser['cname']." (".$chanuser['access'].",".$flags.")]  ".urldecode($chanuser['text']));
   if($chanuser['access'] >= 500) {
    $owner++;
   }
  }
  $this->notice($from,$this->output($from['lang'],"MYACCESS_END",count($arr),$owner));
 }

?>
