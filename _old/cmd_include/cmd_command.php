<?php
 
 $_COMMAND("cs:command","cmd_command","%C %1-","");
 
 function cmd_command($from,$chan,$cmd) {
  $com=&$this->main->commands[strtolower($cmd)];
  if(!$com) {
   $this->notice($from,$this->output($from['lang'],"CMD_NOT_EXIST",$cmd));
   return false;
  }
  $this->notice($from,$this->output($from['lang'],"CMD_BINDING",$cmd,$com['proc']." ".$com['args']));
  $this->notice($from,$this->output($from['lang'],"CMD_TRIGGERED",$com['proc'],($this->main->stats['trigger'][$com['proc']] + 1 - 1)));
  $lang=$from['lang'];
  $content=$this->main->help[$lang][strtolower($cmd)];
  if(!$content) {
   foreach($this->main->commands as $name => $command) {
    if($command['proc'] == $com['proc'] && $content=$this->main->help[$lang][strtolower($name)]) {
     break;
    }
   }
  }
  if(!$content) {
   $content=$this->main->help[LANG_COM][strtolower($cmd)];
  }
  if(!$content) {
   if($command = $this->main->commands[strtolower($help)]) {
    foreach($this->main->commands as $name => $com) {
     if(strtolower($com['proc']) == strtolower($command['proc']) && $content=$this->main->help[LANG_COM][strtolower($name)]) break; 
    }
   }
  }
  if($content) {
   $content=str_replace("%BOTNICK",$this->main->cache['botnick'],$content);
   $exp=explode("\n",$content);
   for($i=0;$i<count($exp);$i++) {
    $this->notice($from,$exp[$i]);
   }
  }
 }
 
?>
