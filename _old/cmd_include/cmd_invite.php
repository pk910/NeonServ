<?php
 
 $_COMMAND("cs:inviteme","cmd_invite","%C %1","VALIDCHAN");
 
 function cmd_invite($from,$chan,$target) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $access = $this->getaccess($from['account'],$chan);
  if($target == "") $target = $from['nick'];
  if(strtolower($target) == strtolower($from['nick'])) {
   if($this->main->cache['users'][strtolower($from['nick'])]['channel'][strtolower($chan)]) {
    $this->notice($from,$this->output($from['lang'],"INVITE_SELF_IN_CHAN",$chan));
    return false;
   }
   if($access < $channel['getinvite'] && !$this->is_god($from['account'],$chan)) {
    $this->notice($from,$this->output($from['lang'],"LACK_ACCESS",$chan));
    return false;
   }
   $this->main->send("INVITE ".$target." ".$chan);
  } else {
   if($this->main->cache['channel'][strtolower($chan)]['users'][strtolower($target)]) {
    $this->notice($from,$this->output($from['lang'],"INVITE_IN_CHAN",$target,$chan));
    return false;
   }
   if($access < $channel['getop'] && !$this->is_god($from['account'],$chan)) {
    $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
    return false;
   }
   if($this->invites[strtolower($chan)][strtolower($target)] > time() && !$this->is_god($from['account'],$chan)) {
    $this->notice($from,$this->output($from['lang'],"INVITE_TIMEOUT",$target,$chan));
    return false;
   }
   $this->main->getauth($target,array(&$this,"cmd_invite_b"),array($from,$chan,$target),true);
  }
 }
 
 function cmd_invite_b($from,$chan,$target,$auth,$notfound = false) {
  if($notfound) {
   $this->notice($from,$this->output($from['lang'],"USER_NOT_EXIST",$target));
   return false;
  }
  if($auth) {
   $userid = $this->main->user_name[strtolower($auth)];
   $chanid=$this->main->channel_name[strtolower($chan)]; 
   $user = $this->main->user[$userid];
   $channel=&$this->main->channel[$chanid];
   $list=explode(",",$channel['noinvite']);
   $oldlist=$list;
   $found=false;
   $max=count($list);
   for($i=0;$i<$max;$i++) {
    if($list[$i] == $userid) {
     $found=true;
    }
    if(!$this->main->user[$list[$i]]) unset($list[$i]);
   }
   if(serialize($oldlist) != serialize($list)) {
    $channel['noinvite']=implode(",",$list);
    $channel['update']=true;
   }
   if($user['noinvite'] || $found) {
    $this->notice($from,$this->output($from['lang'],"INVITE_RESTRICTED",$target,$chan));
    return false;
   }
  }
  $this->invites[strtolower($chan)][strtolower($target)] = (time() + 60*5);
  $this->main->send("INVITE ".$target." ".$chan);
  $this->notice($target,$this->output($from['lang'],"INVITE_INVITED_USER",$chan,$from['nick'],$this->main->cache['botnick'],$chan,$chan));
  $this->notice($from,$this->output($from['lang'],"INVITE_INVITED_FROM",$target,$chan));
  $this->event($from,$chan,$from['fullcmd']);
 }

?>
