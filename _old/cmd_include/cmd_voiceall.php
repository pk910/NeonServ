<?php
 
 $_COMMAND("cs:voiceall","cmd_voiceall","%C %1","VALIDCHAN");
 
 function cmd_voiceall($from,$chan,$mask) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['canvoice'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $this->main->recheckall($chan,array(&$this,"cmd_voiceall_b"),array($from,$chan,$mask),true);
 }
 
 function cmd_voiceall_b($from,$chan,$mask,$onchan) {
  if($mask == "") $mask = "*";
  $mask = $this->save_preg($mask);
  $modech=array();
  foreach ($onchan as $id => $modes) {
   if($modes['v'] == 0 && preg_match("#^".$mask."\$#i",$modes['nick'])) {
    $entry['mode']="+v";
    $entry['param']=$modes['nick'];
    $modech[]=$entry;
   }
  }
  $c=0;
  $mode="";
  $modestr="";
  foreach ($modech as $id => $change) {
   $c++;
   $mode.=$change['mode'];
   $modestr.=" ".$change['param'];
   if($c>=6) {
    $this->main->send("MODE ".$chan." ".$mode.$modestr);
    $c=0;
    $mode="";
    $modestr="";
   }
  }
  if($c>0) {
   $this->main->send("MODE ".$chan." ".$mode.$modestr);
  }
  $this->event($from,$chan,$from['fullcmd']);
 }
 
?>
