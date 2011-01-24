<?php
 
 $_COMMAND("cs:delme","cmd_delme","%C %1","VALIDCHAN");
 
 function cmd_delme($from,$chan,$valid) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  $userid=$from['account']['id'];
  if($userid && ($chanuserid = $this->main->chanuser_fast[$chanid."-".$userid])) {
   $chanuser = &$this->main->chanuser[$chanuserid];
   if($chanuser['access'] == 500) {
    $this->notice($from,$this->output($from['lang'],"DELME_OWNER",$chan));
    return false;
   }
   $code=substr(md5("blaa".$from['account']['user'].$from['access'].$chanuser['id']),0,7);
   if($valid == $code) {
    $this->notice($from,$this->output($from['lang'],"DELME_DONE",$chanuser['access'],$chan));
    $this->event($from,$chan,$from['fullcmd']);
    if(FORCESAVE) {
     $conn = $this->main->connectmysql();
     mysql_query("DELETE FROM ".TABLENAME."chanuser WHERE id=".$chanuserid);
     $this->main->disconnectmysql($conn);
    }
    unset($this->main->chanuser_fast[$chanid."-".$userid]);
    unset($this->main->chanuser[$chanuserid]);
   } else {
    $this->notice($from,$this->output($from['lang'],"DELME_CODE",$code));
   }
  } else {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
 }

?>
