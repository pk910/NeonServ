<?php
 
 $_COMMAND("cs:netinfo","cmd_netinfo","%C","");
 
 function cmd_netinfo($from,$chan) {
  $channels=0;
  foreach($this->main->channel as $cid => $chan) {
   if($chan['disabled'] == 0) $channels++;
  }
  $this->notice($from,"Network information");
  $this->notice($from,"Uptime:        ".$this->time2str((time()-STARTUP),2,LANG_COM));
  $this->notice($from,"Server:        ".$this->main->cache['network']['host']." (".$this->main->cache['network']['name'].")");
  $this->notice($from,"Channels:      ".$channels);
  $this->notice($from,"known Users:   ".count($this->main->user));
  $this->notice($from,"visible Users: ".count($this->main->cache['users']));
  $this->notice($from,"Bot Code:      ".($this->main->stats['code']+$this->main->stats['code2'])." lines PHP code (total size: ".convert($this->main->stats['size']+$this->main->stats['size2']).")");
 }
 
 
?>
