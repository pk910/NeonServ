<?php
 
 $_COMMAND("cs:trace","cmd_trace","%C %1 %2-","NEEDPRIV=botop PARAMCOUNT=2");
 $_COMMAND("cs:u_trace","cmd_trace","%C %1 %2-","PARAMCOUNT=2");
 
 function cmd_trace($from,$chan,$action,$criterias) {
  $cpos=0;
  $crit=array();
  $kill=false;
  $limit=25; //default value for LIMIT
  if(strtolower($action) == "print") {
   $print=true;
  } elseif(strtolower($action) == "count") {
   $print=false;
   $limit=0;
  } elseif(strtolower($action) == "kill") {
   $kill=true;
  } else {
   $this->notice($from,$this->output($from['lang'],"TRACE_ACTION",$action));
   return 0;
  }
  $criterias=explode(" ",$criterias);
  while($criteria = $criterias[$cpos]) {
   $value=$criterias[$cpos + 1];
   $cpos = $cpos + 2;
   if($value == "" && strtolower($criteria) == "unseen") $value = (60*60*24*3)."s";
   if($value == "" && strtolower($criteria) == "limit") $value = $limit;
   if(!$value || $value == "") {
    $this->notice($from,$this->output($from['lang'],"LESS_PARAMCOUNT",$criteria));
    return 0;
   } else {
    switch (strtolower($criteria)) {
     case "mask":
      $crit['mask']=str_replace("%","\\%",$this->save_preg($value));
      break;
     case "nick":
      $crit['nick']=str_replace("%","\\%",$this->save_preg($value));
      break;
     case "ident":
      $crit['ident']=str_replace("%","\\%",$this->save_preg($value));
      break;
     case "host":
      $crit['host']=str_replace("%","\\%",$this->save_preg($value));
      break;
     case "authed":
      $crit['authed']['v']=($value == "1" || $value == "yes" ? true : false);
      break;
     case "account":
      $crit['account']=str_replace("%","\\%",$this->save_preg($value));
      break;
     case "channel":
      $crit['channel']=str_replace("%","\\%",$this->save_preg($value));
      break;
     case "ip":
      $pattern['ipv6'] = '/^((([0-9A-Fa-f]{1,4}:){7}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){6}:[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){5}:([0-9A-Fa-f]{1,4}:)?[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){4}:([0-9A-Fa-f]{1,4}:){0,2}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){3}:([0-9A-Fa-f]{1,4}:){0,3}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){2}:([0-9A-Fa-f]{1,4}:){0,4}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){6}((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|(([0-9A-Fa-f]{1,4}:){0,5}:((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|(::([0-9A-Fa-f]{1,4}:){0,5}((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|([0-9A-Fa-f]{1,4}::([0-9A-Fa-f]{1,4}:){0,5}[0-9A-Fa-f]{1,4})|(::([0-9A-Fa-f]{1,4}:){0,6}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){1,7}:))(|\/[0-9]{1,3})$/';
      //WHAT THE HELL!? Thats called a long pattern :D
      $pattern['ipv4'] = '/^[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}(|\/[0-9]{1,2})$/';
      if(preg_match($pattern['ipv4'],$value) || preg_match($pattern['ipv6'],$value)) {
       $crit['ip']=$value;
      } else {
       $this->notice($from,$this->output($from['lang'],"TRACE_INVALID_IP",$criteria));
       return 0;
      }
      break;
     case "flags":
      if(strtolower($value) == "botadmin") $crit['flags']['botadmin']=true;
      else if(strtolower($value) == "botoper") $crit['flags']['botoper']=true;
      else if(strtolower($value) == "botop") $crit['flags']['botop']=true;
      else {
       $this->notice($from,$this->output($from['lang'],"TRACE_FLAGS",$value));
       return 0;
      }
      break;
     case "access":
      $crit['access']=(is_numeric($value) ? $value : 0);
      break;
     case "limit":
      if(!is_numeric($value)) {
       $limit=0;
      } else {
       $limit=$value;
      }
      break;
     default:
      $this->notice($from,$this->output($from['lang'],"TRACE_CRITERIA",$criteria));
      return 0;
    }
   }
  }
  if($crit['ip']) {
   $this->main->get_iprange($crit['ip'],array(&$this,"cmd_trace_b"),array($from,$crit,$limit,$print,$kill));
  } else {
   $this->cmd_trace_b($from,$crit,$limit,$print,$kill,&$this->main->cache['users']);
  }
 }
 
 function cmd_trace_b($from,$crit,$limit,$print,$kill,$list) {
  $matches=array();
  foreach($list as $n => $user) {
   if(count($matches) >= $limit && $limit != 0) break;
   if($crit['mask'] && !preg_match("%^".$crit['mask']."$%i",$user['nick']."!".$user['ident']."@".$user['host'])) continue;
   if($crit['nick'] && !preg_match("%^".$crit['nick']."$%i",$user['nick'])) continue;
   if($crit['ident'] && !preg_match("%^".$crit['ident']."$%i",$user['ident'])) continue;
   if($crit['host'] && !preg_match("%^".$crit['host']."$%i",$user['host'])) continue;
   if($crit['authed'] && (($crit['authed']['v'] && !$user['auth']) || (!$crit['authed']['v'] && $user['auth']))) continue;
   if($crit['account'] && !preg_match("%^".$crit['account']."$%i",$user['auth'])) continue;
   if($crit['channel'] && !$user['channel'][strtolower($crit['channel'])]) continue;
   if($user['auth']) {
    $userid = $this->main->user_name[strtolower($user['auth'])];
    $account = &$this->main->user[$userid];
   } else {
    unset($account);
    $account=array();
   }
   if($crit['access'] && $account['access'] < $crit['access']) continue;
   if($crit['flags']['botadmin'] && $account['botadmin'] != 1) continue;
   if($crit['flags']['botoper'] && $account['botoper'] != 1) continue;
   if($crit['flags']['botop'] && $account['botop'] != 1) continue;
   $matches[]=$user;   
  }
  if($print) $this->notice($from,$this->output($from['lang'],"TRACE_FOUND"));
  if(count($matches) > 0) {
   usort($matches,"sort_by_nick");
   if($print)  {
    foreach($matches as $i => $user) {
     $this->notice($from,$user['nick']." (".$user['ident']."@".$user['host'].") ".$user['auth']);
    }
   }
   $this->notice($from,$this->output($from['lang'],"TRACE_COUNT",count($matches)));
  } else {
   $this->notice($from,$this->output($from['lang'],"TRACE_NONE"));
  }
 }

?>
