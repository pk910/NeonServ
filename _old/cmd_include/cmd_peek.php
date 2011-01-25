<?php
 
 $_COMMAND("cs:peek","cmd_peek","%C","VALIDCHAN");
 
 function cmd_peek($from,$chan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $channode=&$this->main->cache['channel'][strtolower($chan)];
  $owner="";
  $users=array();
  $users['v']=0;
  $users['-']=0;
  foreach ($channode['users'] as $s_nick => &$chanusernode) {
   if($chanusernode['o']) {
    $users['o'][]=$this->main->cache['users'][$s_nick]['nick'];
   } elseif($chanusernode['v']) {
    $users['v']++;
   } else {
    $users['-']++;
   }
  }
  $modes="+";
  $params="";
  ksort($channode['modes'],SORT_STRING);
  foreach($channode['modes'] as $mode => $value) {
   $modes.=$mode;
   if($mode == "k" || $mode == "A" || $mode == "U") {
    if($channode['users'][strtolower($from['nick'])]['o'] || $from['account']['god']) {
     $params.=" ".$value;
    } else {
     $params.=" *";
    }
   } else if($mode == "l") {
    $params.=" ".$value;
   }
  }
  $modes.=$params;
  $this->notice($from,$this->output($from['lang'],"PEEK_TOP",$chan));
  $this->notice($from,$this->output($from['lang'],"PEEK_LINE1",$channode['topic']));
  $this->notice($from,$this->output($from['lang'],"PEEK_LINE2",$modes));
  $this->notice($from,$this->output($from['lang'],"PEEK_LINE3",count($channode['users']),count($users['o']),$users['v'],$users['-']));
  $this->notice($from,$this->output($from['lang'],"PEEK_LINE4"));
  $maxchars=0;
  for($i=0;$i<count($users['o']);$i++) {
   if(strlen($users['o'][$i]) > $maxchars) $maxchars=strlen($users['o'][$i]);
  }
  $send="";
  for($i=0;$i<count($users['o']);$i++) {
   if($i % 5 == 0 && $send != "") {
    $this->notice($from,$send);
    $send="";
   }
   $send.=$users['o'][$i];
   $send.=" ".substr($this->space,1,($maxchars-strlen($users['o'][$i])));
  }
  if($send != "") {
   $this->notice($from,$send);
  }
 }
 
?>
