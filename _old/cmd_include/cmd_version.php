<?php
 
 $_COMMAND("cs:version","cmd_version","%C","");
 
 function cmd_version($from,$chan) {
  $this->notice($from,"NeonServ v".VERSION."  Copyright 2009-".date('Y')." pk910"); //Don't modify this line!
  $this->notice($from," start: ".date("r",STARTUP)." (".$this->time2str((time()-STARTUP),2).")");
  $this->notice($from," traffic in: ".convert($this->main->stats['recv']).", traffic out: ".convert($this->main->stats['send']));
  $this->notice($from," running with ".($this->main->stats['code']+$this->main->stats['code2'])." lines PHP code (total size: ".convert($this->main->stats['size']+$this->main->stats['size2']).")");
  $this->notice($from,"special thanks to:");
  $this->notice($from," Patschi95, DerGrinch, Darkfly (testing and ideas)");
  $this->notice($from," Buschman, Georg, richard (translating)");
  $this->notice($from," all the users who help me to find (and remove) the bugs ;)");
 }
 
 
?>
