<?php
 
 $_COMMAND("cs:help","cmd_help","%C %1-","");
 
 function cmd_help($from,$chan,$help) {
  $lang=$from['lang'];
  if(substr($help,0,2) == "::") {
   $exp=explode(" ",$help,2);
   $mylang=substr($exp[0],2);
   $help=$exp[1];
   $found=false;
   foreach ($this->main->lang->lang as $id => $lang) {
    if(strtolower($mylang) == strtolower($lang['name']) || strtolower($mylang) == strtolower($lang['tag'])) {
     $found=$id;
    }
   }
   if($found) $lang=$found;
  }
  if($help == "" || !$help) $help = "0";
  $content=$this->main->help[$lang][strtolower($help)];
  if(!$content) {
   if($command = $this->main->commands[strtolower($help)]) {
    foreach($this->main->commands as $cmd => $com) {
     if(strtolower($com['proc']) == strtolower($command['proc']) && $content=$this->main->help[$lang][$cmd]) break; 
    }
   }
  }
  if(!$content) {
   $content=$this->main->help[LANG_COM][strtolower($help)];
  }
  if(!$content) {
   if($command = $this->main->commands[strtolower($help)]) {
    foreach($this->main->commands as $cmd => $com) {
     if(strtolower($com['proc']) == strtolower($command['proc']) && $content=$this->main->help[LANG_COM][$cmd]) break; 
    }
   }
  }
  if($content) {
   $content=str_replace("%BOTNICK",$this->main->cache['botnick'],$content);
   $exp=explode("\n",$content);
   for($i=0;$i<count($exp);$i++) {
    $this->notice($from,$exp[$i]);
   }
  } else {
   $this->notice($from,$this->output($from['lang'],"HELP_TOPIC"));
  }
 }
 
?>
