<?php
 
 $_COMMAND("cs:topic","cmd_topic","%C %1-","VALIDCHAN");
 
 function cmd_topic($from,$chan,$topic) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan,false);
  if(($from['access'] < $channel['changetopic']) && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if($from['access'] >= ($channel['enftopic'] ? $channel['enftopic'] : 0)) {
   $this->main->send("TOPIC ".$chan." :".$topic);
  } else {
   if($topic == "") {
    $this->main->send("TOPIC ".$chan." :".urldecode($channel['text4']));
   } else {
    $chantopic=($channel['text3'] == "" ? "*" : urldecode($channel['text3']));
    $chantopic=str_replace("*",$topic,$chantopic);
    $this->main->send("TOPIC ".$chan." :".$chantopic);
   }
  }
 }
 
?>
