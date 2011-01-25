<?php
 
 $_COMMAND("cs:users","cmd_users","%C %1|* %2|1 %3|500","VALIDCHAN");
 
 function cmd_users($from,$chan,$match = "*",$min_accs = 1, $max_accs = 500) {
  $this->main->recheckall($chan,array(&$this,"cmd_users_b"),array($from,$chan,$match,$min_accs,$max_accs));
 }
 
 function cmd_users_b($from,$chan,$match = "*",$min_accs = 1, $max_accs = 500) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $pmatch = str_replace("*","(.*)",$match);
  foreach ($this->main->chanuser as $cuid => $chanuser) {
   if($chanuser['cid'] == $chanid) {
    if(($chanuser['access'] >= $min_accs || $min_accs == 1) && $chanuser['access'] <= $max_accs && preg_match("/^".$pmatch."\$/i",$chanuser['uname'])) {
     $tmp[]=$chanuser;
     $matchusercount++;
    }
    $chanusercount++;
   }
  }
  foreach ($this->main->cache['channel'][strtolower($chan)]['users'] as $user => $access) {
   $onchan[strtolower($this->main->cache['users'][$user]['auth'])] = true;
  }
  $field[0]=7;
  $field[1]=9;
  if(count($tmp) > 0) {
   usort($tmp,"sort_by_access");
   foreach ($tmp as $i => $chanuser) {
    if($field[0] < strlen($tmp[$i]['uname'])) $field[0] = strlen($tmp[$i]['uname']);
    if($onchan[strtolower($tmp[$i]['uname'])]) {
     $tmp[$i]['str_seen']= $this->output($from['lang'],"USERS_SEEN_HERE");
     if($field[1] < strlen($tmp[$i]['str_seen'])) $field[1] = strlen($tmp[$i]['str_seen']);
    } else {
     if($tmp[$i]['seen'] == 0) {
      $tmp[$i]['str_seen']= $this->output($from['lang'],"USERS_SEEN_NEVER");
      if($field[1] < strlen($tmp[$i]['str_seen'])) $field[1] = strlen($tmp[$i]['str_seen']);
     } else {
      $tmp[$i]['str_seen']= $this->time2str(time() - $tmp[$i]['seen'],2,$from['lang']);
      if($field[1] < strlen($tmp[$i]['str_seen'])) $field[1] = strlen($tmp[$i]['str_seen']);
     }
    }
   }
  }
  $output="NOTICE ".$from['nick']." :".$this->output($from['lang'],($match == "*" ? "USERS_TOP" : "USERS_TOP_MATCH"),$chan,$min_accs,$max_accs,$match)."\n";
  $accs=$this->output($from['lang'],"USERS_ACCESS");
  $accslen=strlen($accs);
  if($accslen < 3) {
   $accs .= substr($this->space,0,(3 - $accslen));
   $accslen=strlen($accs);
  }
  $output.="NOTICE ".$from['nick']." :".$accs." ";
  $tmpb=$this->output($from['lang'],"USERS_ACCOUNT");
  $tmpb.=substr($this->space,0,($field[0] - strlen($tmpb)));
  $output.=$tmpb." ";
  $tmpb=$this->output($from['lang'],"USERS_SEEN");
  $tmpb.=substr($this->space,0,($field[1] - strlen($tmpb)));
  $output.=$tmpb." ".$this->output($from['lang'],"USERS_STATE")."\n";
  if(count($tmp) > 0) {
   foreach ($tmp as $i => $chanuser) {
    $output.="NOTICE ".$from['nick']." :".$tmp[$i]['access'].substr($this->space,0,($accslen - strlen($tmp[$i]['access'])))." ";
    $output.=$tmp[$i]['uname'].substr($this->space,0,($field[0] - strlen($tmp[$i]['uname'])))." ";
    $output.=$tmp[$i]['str_seen'].substr($this->space,0,($field[1] - strlen($tmp[$i]['str_seen'])))." ";
    if($tmp[$i]['suspended'] == 1) {
     $output .= $this->output($from['lang'],"USERS_STATE_SUSPENDED");
    } else {
     $output .= $this->output($from['lang'],"USERS_STATE_NORMAL");
    }
    $output.="\n";
   }
  } else {
   $output.="NOTICE ".$from['nick']." :".$this->output($from['lang'],"LIST_NONE")."\n";
  }
  $output.="NOTICE ".$from['nick']." :".$this->output($from['lang'],($match == "*" ? "USERS_END" : "USERS_END_MATCH"),$chanusercount,$matchusercount)."\n";
  $this->main->send($output,false);
 }

?>
