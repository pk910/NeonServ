<?php
 
 $_COMMAND("cs:mdeluser","cmd_mdeluser","%C %1 %2","VALIDCHAN PARAMCOUNT=2");
 
 function cmd_mdeluser($from,$chan,$pattern,$access = false) {
  if(!$access || $access < 1 || $access > 500) {
   $this->notice($from,$this->output($from['lang'],"ADDUSER_BAD_ACCESS",$access));
   return false;
  }
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['candel'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  if($access && $access >= $from['access']) {
   $this->notice($from,$this->output($from['lang'],"ADDUSER_LOW_ACCESS",$auth));
   return false;
  }
  $org_pattern=$pattern;
  $pattern=str_replace("*","(.*)",$pattern);
  $pattern=str_replace("?",".",$pattern);
  $pattern=str_replace(".","\\.",$pattern);
  $del=false;
  foreach ($this->main->chanuser as $cuid => $chanuser) {
   if($chanuser['cid'] == $chanid) {
    if((!$access && $from['access'] < $chanuser['access']) || $access == $chanuser['access']) {
     $del=true;
     if(FORCESAVE) {
      $conn = $this->main->connectmysql();
      mysql_query("DELETE FROM ".TABLENAME."chanuser WHERE id=".$chanuser['id']);
      $this->main->disconnectmysql($conn);
     }
     unset($this->main->chanuser_fast[$chanid."-".$chanuser['uid']]);
     unset($this->main->chanuser[$chanuser['id']]);
    }
   }
  }
  if($access) {
   $this->notice($from,$this->output($from['lang'],"MDEL_DONE_ACCESS",$org_pattern,$access,$chan));
  } else {
   $this->notice($from,$this->output($from['lang'],"MDEL_DONE",$org_pattern,$chan));
  }
  $this->event($from,$chan,$from['fullcmd']);
 }

?>
