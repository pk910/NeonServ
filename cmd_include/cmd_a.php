<?php
 
 $_COMMAND("cs:a","cmd_a","%C %1","");
 
 function cmd_a($from,$chan,$target) {
  if($target == "") {
   $target = $from['nick'];
  }
  if(strtolower($target) == strtolower($from['nick'])) {
   $this->cmd_a_b($from,$chan,$target);
  } else if($target[0] == "*") {
   $auth = substr($target,1);
   $this->main->checkuser($auth,array(&$this,"cmd_a_b"),array($from,$chan,$target));
  } else {
   $this->main->getauth($target,array(&$this,"cmd_a_b"),array($from,$chan,$target));
  }
 }
 
 function cmd_a_b($from,$chan,$target,$notfound = false) {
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
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if(!$userid) {
   $this->notice($from,$this->output($from['lang'],"DELUSER_NOT_ADDED",$auth,$chan));
   return false;
  }
  if($chanuserid = $this->main->chanuser_fast[$chanid."-".$userid]) {
   $chanuser = &$this->main->chanuser[$chanuserid];
   $access = $chanuser['access'];
  } else {
   $chanuser = false;
   $access = 0;
  }
  if($target[0] == "*") {
   $nick = $auth;
   if($user['god'] == 1) {
    $output = $this->output($from['lang'],"A_KNOWN_AUTH_GOD",$auth,$access,$chan);
   } else {
    $output = $this->output($from['lang'],"A_KNOWN_AUTH",$auth,$access,$chan);
   }
  } else {
   $nick = $this->main->cache['users'][strtolower($target)]['nick'];
   if(!$nick) $nick = $target;
   if($user['god'] == 1) {
    $output = $this->output($from['lang'],"A_KNOWN_NICK_GOD",$nick,$auth,$access,$chan);
   } else {
    $output = $this->output($from['lang'],"A_KNOWN_NICK",$nick,$auth,$access,$chan);
   }
  }
  if($from['account']['botop'] && $user['access'] > 0) {
   $output .= $this->output($from['lang'],"A_GLOBAL_ACCESS",$user['access']);
  }
  if ($user['botadmin']) {
   $output.= $this->output($from['lang'],"A_IS_ADMIN",$nick);
  } else if ($user['botoper']) {
   $output.= $this->output($from['lang'],"A_IS_OPER",$nick);
  } else if ($user['botsupp']) {
   $output.= $this->output($from['lang'],"A_IS_SUPP",$nick);
  }
  $this->notice($from,$output);
  if($chanuser['suspended'] == 1) {
   $this->notice($from,$this->output($from['lang'],"A_SUSPENDED",$nick,$chan));
  }
  if($user['extrainfo'] != "") {
   $this->notice($from,$user['extrainfo']);
  }
  if($chanuser['text']) {
   $infoline=urldecode($chanuser['text']);
   $this->notice($from,$this->output($from['lang'],"A_INFOLINE",$infoline));
  }
 }

?>
