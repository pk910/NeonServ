<?php
 
 $_COMMAND("cs:commands","cmd_commands","%C %1|*","");
 
 function cmd_commands($from,$chan,$match) {
  $max=array();
  $commands=array();
  foreach($this->main->commands as $cmd => $command) {
   if($proc=&$this->commands[strtolower($command['proc'])] || strtolower($command['proc']) == "cs:multi") {
    if($command['proc'] == "cs:multi") {
     $proc['func'][1]="-";
     $proc['privs']="";
    }
    $entry['cmd']=$cmd;
    if(strlen($cmd) > $max['cmd']) $max['cmd']=strlen($cmd);
    $entry['bind']=$proc['func'][1];
    if(strlen($proc['func'][1]) > $max['bind']) $max['bind']=strlen($proc['func'][1]);
    $entry['privs']=$proc['privs'];
    $commands[]=$entry;
   }
  }
  usort($commands,"sort_by_cmd");
  $l=array(strlen($this->output($from['lang'],"COMMANDS_TOP1")),strlen($this->output($from['lang'],"COMMANDS_TOP2")));
  if($l[0] > $max['cmd']) $max['cmd']=$l[0];
  if($l[1] > $max['bind']) $max['bind']=$l[1];
  $this->notice($from,$this->output($from['lang'],"COMMANDS_TOP1").substr($this->space,0,$max['cmd']-$l[0])." ".$this->output($from['lang'],"COMMANDS_TOP2").substr($this->space,0,$max['bind']-$l[1])." ".$this->output($from['lang'],"COMMANDS_TOP3"));
  foreach($commands as $i => $command) {
   $lines[]=$command['cmd'].substr($this->space,0,$max['cmd']-strlen($command['cmd']))." ".$command['bind'].substr($this->space,0,$max['bind']-strlen($command['bind']))." ".$command['privs'];
  }
  foreach($lines as $i => $line) {
   $this->notice($from,$line);
  }
 }
 
?>