<?php
 
 $_COMMAND("cs:showgline","cmd_showgline","%C %1|*","NEEDPRIV=botoper");
 
 function cmd_showgline($from,$chan,$match="*") {
  if(!$match) $match="*";
  $pmatch = $this->save_preg($match);
  $matchglinecount=0;
  $changlinecount=0;
  $tmp=array();
  foreach ($this->main->glines as $mask => $gline) {
   if(preg_match("/^".$pmatch."\$/i",$mask)) {
    $gline['uname']=$this->main->user[$gline['uid']]['user'];
    $tmp[]=$gline;
    $matchglinecount++;
   }
   $changlinecount++;
  }
  unset($gline);
  $field[0]=strlen($this->output($from['lang'],"SHOWGLINE_TOP_MASK"));
  $field[1]=strlen($this->output($from['lang'],"SHOWGLINE_TOP_BY"));
  $field[2]=strlen($this->output($from['lang'],"SHOWGLINE_TOP_EXPIRE"));
  $org=$field;
  if(count($tmp) > 0) {
   usort($tmp,"sort_by_glinemask");
   foreach ($tmp as $i => $gline) {
    if($field[0] < strlen($tmp[$i]['hostmask'])) $field[0] = strlen($tmp[$i]['hostmask']);
    if($field[1] < strlen($tmp[$i]['uname'])) $field[1] = strlen($tmp[$i]['uname']);
    if($tmp[$i]['expires'] == 0) {
     $tmp[$i]['str_time']=$this->output($from['lang'],"TIME_NEVER");
    } else {
     $tmp[$i]['str_time']= $this->time2str($tmp[$i]['expires']-time(),2,$from['lang']);
    }
    if($field[2] < strlen($tmp[$i]['str_time'])) $field[2] = strlen($tmp[$i]['str_time']);
   }
  }
  $output="NOTICE ".$from['nick']." :";
  $output.=$this->output($from['lang'],"SHOWGLINE_TOP_MASK").substr($this->space,0,($field[0]-$org[0]))." ";
  $output.=$this->output($from['lang'],"SHOWGLINE_TOP_BY").substr($this->space,0,($field[1]-$org[1]))." ";
  $output.=$this->output($from['lang'],"SHOWGLINE_TOP_EXPIRE").substr($this->space,0,($field[2]-$org[2]))." ";
  $output.=$this->output($from['lang'],"SHOWGLINE_TOP_REASON")."\n";
  if(count($tmp) > 0) {
   foreach ($tmp as $i => $gline) {
    $output.="NOTICE ".$from['nick']." :".$tmp[$i]['hostmask'].substr($this->space,0,($field[0]-strlen($tmp[$i]['hostmask'])))." ";
    $output.=$tmp[$i]['uname'].substr($this->space,0,($field[1] - strlen($tmp[$i]['uname'])))." ";
    $output.=$tmp[$i]['str_time'].substr($this->space,0,($field[2] - strlen($tmp[$i]['str_time'])))." ";
    $tmp[$i]['str_time']=null;
    $output.=$tmp[$i]['reason'];
    $output.="\n";
   }
  } else {
   $output.="NOTICE ".$from['nick']." :".$this->output($from['lang'],"LIST_NONE")."\n";
  }
  $output.="NOTICE ".$from['nick']." :".$this->output($from['lang'],($changlinecount == 1 ? "SHOWGLINE_MATCHE" : "SHOWGLINE_MATCHES"),$changlinecount);
  if($match != "*") {
   $output.=" ".$this->output($from['lang'],($changlinecount == 1 ? "SHOWGLINE_MATCHING" : "SHOWGLINE_MATCHINGS"),$matchglinecount);
  }
  $output.="\n";
  $this->main->send($output,false);
 }

?>
