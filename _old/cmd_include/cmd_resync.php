<?php
 
 $_COMMAND("cs:resync","cmd_resync","%C","VALIDCHAN");
 $_COMMAND("cs:opresync","cmd_resync","%C 0","VALIDCHAN");
 
 function cmd_resync($from,$chan,$voice="1") {
  if($voice == "0") $voice=false;
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canresync'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $this->main->recheckall($chan,array(&$this,"cmd_resync_b"),array($from,$chan,$voice),true);
 }
 
 function cmd_resync_b($from,$chan,$voice,$onchan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  foreach ($onchan as $s_nick => $flags) {
   $usernode=&$flags;
   $access = 0;
   if($usernode['auth']) {
    $userid = $this->main->user_name[strtolower($usernode['auth'])];
    $user = $this->main->user[$userid];
    $access = $this->getaccess($user,$chan,false);
    if($this->modek['auth'][strtolower($usernode['auth'])]) {
     $access=501;
    }
   }
   if($this->modek['nick'][strtolower($usernode['nick'])]) {
    $access=501;
   }
   if($access >= $channel['getop']) {
    if(!$usernode['o']) {
     $entry['mode']="+o";
     $entry['param']=$usernode['nick'];
     $modech[]=$entry;
    }
    /*
    if(!$usernode['v'] && $voice) {
     $entry['mode']="+v";
     $entry['param']=$usernode['nick'];
     $modech[]=$entry;
    }
    */
   } else if($access >= $channel['getvoice']) {
    if($usernode['o']) {
     $entry['mode']="-o";
     $entry['param']=$usernode['nick'];
     $modech[]=$entry;
    }
    if(!$usernode['v'] && $voice) {
     $entry['mode']="+v";
     $entry['param']=$usernode['nick'];
     $modech[]=$entry;
    }
   } else {
    if($usernode['o']) {
     $entry['mode']="-o";
     $entry['param']=$usernode['nick'];
     $modech[]=$entry;
    }
    if($usernode['v'] && $voice) {
     $entry['mode']="-v";
     $entry['param']=$usernode['nick'];
     $modech[]=$entry;
    }
   }
  }
  $c=0;
  $mode="";
  $modestr="";
  foreach ($modech as $id => $change) {
   $c++;
   $mode.=$change['mode'];
   $modestr.=" ".$change['param'];
   if($c>=6) {
    $this->main->send("MODE ".$chan." ".$mode.$modestr);
    $c=0;
    $mode="";
    $modestr="";
   }
  }
  if($c>0) {
   $this->main->send("MODE ".$chan." ".$mode.$modestr);
  }
  $this->notice($from,$this->output($from['lang'],"RESYNC_DONE",$chan));
  $this->event($from,$chan,$from['fullcmd']);
 }

?>
