<?php
 
 $_COMMAND("cs:events","cmd_events","%C %1 %2-","VALIDCHAN");
 
 function cmd_events($from,$chan,$duration,$mask) {
  if($duration == "*" || !$duration) {
   $duration="20m";
  }
  $str="";
  $dur=0;
  for($i=0;$i<strlen($duration);$i++) {
   if(is_numeric($duration[$i])) {
    $str.=$duration[$i];
   } else if($duration[$i] != " ") {
    switch ($duration[$i]) {
     case "y":
      $mult=365*24*60*60;
      break;
     case "M":
     $mult=31*24*60*60;
      break;
     case "w":
      $mult=7*24*60*60;
      break;
     case "d":
      $mult=24*60*60;
      break;
     case "h":
      $mult=60*60;
      break;
     case "m":
      $mult=60;
      break;
     case "s":
      $mult=1;
      break;
     default:
      $this->notice($from,$this->output($from['lang'],"TIMEBAN_DURATION",$duration));
      return false;
      break;
    }
    $dur=$dur+($str*$mult);
    $str="";
   }
  }
  $dur=$dur+$str;
  $where="`time` > ".(time()-$dur);
  if($mask) {
   $mask=str_replace("*","%",$mask);
   $where.=" AND ";
   $where.="`raw` LIKE '".mysql_real_escape_string($mask)."'";
  }
  $chanid=$this->main->channel_name[strtolower($chan)];
  $where.=" AND `cid` = ".$chanid;
  $this->notice($from,$this->output($from['lang'],"EVENTS_TOP",$this->time2str($dur,2,$from['lang'])));
  $conn = $this->main->connectmysql();
  $this->main->save_events(true); //Save old events - so we have an actual database (thats slow - but neccesary)
  $result=mysql_query("SELECT * FROM `".TABLENAME."events`".($where == "" ? "" : " WHERE ".$where)." ORDER BY `time` ASC") or $this->main->debug(mysql_error(),"error");
  $count=mysql_num_rows($result);
  $i=0;
  if($count > 0) {
   while($row=mysql_fetch_array($result)) {
    $i++;
    if($i>100) break;
    $this->notice($from,"(".date("H:i:s m.d.Y",$row['time']).") [".$row['nick'].":".($row['uid'] == 0 ? "*" : $this->main->user[$row['uid']]['user'])."] ".$row['raw']);
   }
   if($i>100) $this->notice($from,$this->output($from['lang'],"EVENTS_LIMIT",$i));
  }
  $this->main->disconnectmysql($conn);
  $this->notice($from,$this->output($from['lang'],"EVENTS_END",($count+1-1),$chan));
 }
 
?>
