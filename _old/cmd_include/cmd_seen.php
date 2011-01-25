<?php
 
 $_COMMAND("cs:seen","cmd_seen","%C %1","VALIDCHAN PARAMCOUNT=1");
 
 function cmd_seen($from,$chan,$target) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canclvl'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $this->main->recheckall($chan,array(&$this,"cmd_seen_b"),array($from,$chan,$target));
 }
 
 function cmd_seen_b($from,$chan,$target) {
  if($target[0] == "*") {
   $auth = substr($target,1);
   $this->main->checkuser($auth,array(&$this,"cmd_seen_c"),array($from,$chan,$target));
  } else {
   $this->main->getauth($target,array(&$this,"cmd_seen_c"),array($from,$chan,$target));
  }
 }
 
 function cmd_seen_c($from,$chan,$target,$notfound = false) {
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
  $onchan=false;
  foreach ($this->main->cache['channel'][strtolower($chan)]['users'] as $user => $access) {
   if(strtolower($this->main->cache['users'][$user]['auth']) == strtolower($auth)) {
    $onchan=true;
   }
  }
  $userid = $this->main->user_name[strtolower($auth)];
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if(!$userid || !($chanuserid = $this->main->chanuser_fast[$chanid."-".$userid])) {
   $this->notice($from,$this->output($from['lang'],"DELUSER_NOT_ADDED",$auth,$chan));
   return false;
  }
  $chanuser = &$this->main->chanuser[$chanuserid];
  if($onchan) {
   $this->notice($from,$this->output($from['lang'],"SEEN_NOW",$auth));
  } elseif($chanuser['seen'] == 0) {
   $this->notice($from,$this->output($from['lang'],"SEEN_NEVER",$auth,$chan));
  } else {
   $this->notice($from,$this->output($from['lang'],"SEEN_TIME",$auth,$chan,$this->time2str((time()-$chanuser['seen']),2,$from['lang'])));
  }
 }
 
?>
