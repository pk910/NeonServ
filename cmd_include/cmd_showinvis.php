<?php
 $_COMMAND("cs:showinvis","cmd_showinvis","%C","VALIDCHAN");
 
 function cmd_showinvis($from,$chan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $this->main->recheckall($chan,array(&$this,"cmd_showinvis_b"),array($from,$chan,$voice),true);
 }
 
 function cmd_showinvis_b($from,$chan,$voice,$onchan) {
  foreach($onchan as $i => $user) {
   if($user['invisible']) {
    $invisible[]=&$onchan[$i];
   }
  }
  if(count($invisible) > 0) {
   $this->notice($from,$this->output($from['lang'],"SHOWINVIS_TOP",$chan));
   foreach($invisible as $user) {
    $this->notice($from,$user['nick']."  ".$user['ident']."@".$user['host'].($user['auth'] ? "  (Auth: ".$user['auth'].")" : ""));
   }
   $this->notice($from,$this->output($from['lang'],"SEARCH_COUNT",count($invisible)));
  } else {
   $this->notice($from,$this->output($from['lang'],"SHOWINVIS_NONE",$chan));
  }
 }

?>