<?php
 
 $_COMMAND("cs:showban","cmd_showban","%C %1","VALIDCHAN");
 
 function cmd_showban($from,$chan,$match="*") {
  if(!$match) $match="*";
  $chanid=$this->main->channel_name[strtolower($chan)];
  $pmatch = str_replace("*","(.*)",$match);
  $matchbancount=0;
  $chanbancount=0;
  $tmp=array();
  foreach ($this->main->bans_chan[strtolower($chan)] as $mask => &$ban) {
   if(preg_match("/^".$pmatch."\$/i",$mask)) {
    $tmp[]=$ban;
    $matchbancount++;
   }
   $chanbancount++;
  }
  unset($ban);
  $field[0]=strlen($this->output($from['lang'],"SHOWBAN_TOP_MASK"));
  $field[1]=strlen($this->output($from['lang'],"SHOWBAN_TOP_BY"));
  $field[2]=strlen($this->output($from['lang'],"SHOWBAN_TOP_WHEN"));
  $org=$field;
  if(count($tmp) > 0) {
   usort($tmp,"sort_by_banmask");
   foreach ($tmp as $i => $ban) {
    if($field[0] < strlen($tmp[$i]['mask'])) $field[0] = strlen($tmp[$i]['mask']);
    if($field[1] < strlen($tmp[$i]['uname'])) $field[1] = strlen($tmp[$i]['uname']);
    $tmp[$i]['str_time']= $this->time2str(time() - $tmp[$i]['time'],2,$from['lang']);
    if($field[2] < strlen($tmp[$i]['str_time'])) $field[2] = strlen($tmp[$i]['str_time']);
   }
  }
  $output="NOTICE ".$from['nick']." :";
  $output.=$this->output($from['lang'],"SHOWBAN_TOP_MASK").substr($this->space,0,($field[0]-$org[0]))." ";
  $output.=$this->output($from['lang'],"SHOWBAN_TOP_BY").substr($this->space,0,($field[1]-$org[1]))." ";
  $output.=$this->output($from['lang'],"SHOWBAN_TOP_WHEN").substr($this->space,0,($field[2]-$org[2]))." ";
  $output.=$this->output($from['lang'],"SHOWBAN_TOP_REASON")."\n";
  if(count($tmp) > 0) {
   foreach ($tmp as $i => $ban) {
    $output.="NOTICE ".$from['nick']." :".$tmp[$i]['mask'].substr($this->space,0,($field[0]-strlen($tmp[$i]['mask'])))." ";
    $output.=$tmp[$i]['uname'].substr($this->space,0,($field[1] - strlen($tmp[$i]['uname'])))." ";
    $output.=$tmp[$i]['str_time'].substr($this->space,0,($field[2] - strlen($tmp[$i]['str_time'])))." ";
    $tmp[$i]['str_time']=null;
    $output.=$tmp[$i]['reason'];
    $output.="\n";
   }
  } else {
   $output.="NOTICE ".$from['nick']." :".$this->output($from['lang'],"LIST_NONE")."\n";
  }
  $output.="NOTICE ".$from['nick']." :".$this->output($from['lang'],($chanbancount == 1 ? "SHOWBAN_MATCHE" : "SHOWBAN_MATCHES"),$chanbancount);
  if($match != "*") {
   $output.=" ".$this->output($from['lang'],($chanbancount == 1 ? "SHOWBAN_MATCHING" : "SHOWBAN_MATCHINGS"),$matchbancount);
  }
  $output.="\n";
  $this->main->send($output,false);
 }

?>
