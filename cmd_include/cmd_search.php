<?php
 
 $_COMMAND("cs:search","cmd_search","%C %1 %2-","NEEDPRIV=botop PARAMCOUNT=2");
 $_COMMAND("cs:u_search","cmd_search","%C %1 %2-","PARAMCOUNT=2");
 
 function cmd_search($from,$chan,$action,$criterias) {
  $cpos=0;
  $crit=array();
  $limit=25; //default value for LIMIT
  if(strtolower($action) == "print") {
   $print=true;
  } elseif(strtolower($action) == "count") {
   $print=false;
   $limit=0;
  } else {
   $this->notice($from,$this->output($from['lang'],"SEARCH_ACTION",$action));
   return 0;
  }
  $criterias=explode(" ",$criterias);
  while($criteria = $criterias[$cpos]) {
   $value=$criterias[$cpos + 1];
   $cpos = $cpos + 2;
   if($value == "" && strtolower($criteria) == "unvisited") $value = (60*60*24*3)."s";
   if($value == "" && strtolower($criteria) == "limit") $value = $limit;
   if(!$value || $value == "") {
    $this->notice($from,$this->output($from['lang'],"LESS_PARAMCOUNT",$criteria));
    return 0;
   } else {
    switch (strtolower($criteria)) {
     case "name":
      $crit['name']=str_replace("%","\\%",$this->save_preg($value));
      break;
     case "registrar":
      $crit['registrar']=str_replace("%","\\%",$this->save_preg($value));
      break;
     case "unvisited":
      if(!($crit['unvisited']=$this->str2time($value,$from))) return 0;
      break;
     case "registered":
      if(!($crit['registered']=$this->str2time($value,$from))) return 0;
      break;
     case "onchan":
      $crit['onchan']=$value;
      break;
     case "flags":
      if(strtolower($value) == "nodelete") $crit['flags']['nodelete']=true;
      else if(strtolower($value) == "nogaccess") $crit['flags']['nogaccess']=true;
      else if(strtolower($value) == "suspended") $crit['flags']['suspended']=true;
      else if(strtolower($value) == "-suspended") $crit['flags']['-suspended']=true;
      else if(strtolower($value) == "spamserv") $crit['flags']['spamserv']=true;
      else {
       $this->notice($from,$this->output($from['lang'],"SEARCH_FLAGS",$value));
       return 0;
      }
      break;
     case "state":
      if(strtolower($value) == "opped") $crit['state']['opped']=true;
      else if(strtolower($value) == "deopped") $crit['state']['deopped']=true;
      else if(strtolower($value) == "voiced") $crit['state']['voiced']=true;
      else if(strtolower($value) == "devoiced") $crit['state']['devoiced']=true;
      else if(strtolower($value) == "joined") $crit['state']['joined']=true;
      else if(strtolower($value) == "parted") $crit['state']['parted']=true;
      else {
       $this->notice($from,$this->output($from['lang'],"SEARCH_FLAGS",$value));
       return 0;
      }
      break;
     case "limit":
      if(!is_numeric($value)) {
       $limit=0;
      } else {
       $limit=$value;
      }
      break;
     default:
      $this->notice($from,$this->output($from['lang'],"SEARCH_CRITERIA",$criteria));
      return 0;
    }
   }
  }
  $matches=array();
  $botnick=strtolower($this->main->cache['botnick']);
  foreach($this->main->channel as $chanid => &$channel) {
   if(!$channel['name']) {
    unset($this->main->channel[$chanid]);
    continue;
   }
   if(count($matches) >= $limit && $limit != 0) break;
   if($crit['name'] && !preg_match("%^".$crit['name']."$%i",$channel['name'])) continue;
   if($crit['registrar'] && (!$this->main->user[$channel['reguser']] || !preg_match("%^".$crit['registrar']."$%i",$this->main->user[$channel['reguser']]['user']))) continue;
   $onchan=false;
   if($crit['unvisited']) {
    $lastvisit=0;
    $onchan=array();
    foreach ($this->main->cache['channel'][strtolower($channel['name'])]['users'] as $user => $access) {
     $onchan[strtolower($this->main->cache['users'][$user]['auth'])] = true;
    }
    foreach ($this->main->chanuser as $cuid => $chanuser) {
     if($chanuser['cid'] == $channel['id']) {
      if($onchan[strtolower($chanuser['uname'])]) {
       $lastvisit=time();
      } else {
       if($chanuser['seen'] > $lastvisit) {
        $lastvisit = $chanuser['seen'];
       }
      }
     }
    }
    if((time() - $lastvisit) < $crit['unvisited']) continue;
   }
   if($crit['registered'] && (time() - $channel['registered']) > $crit['registered']) continue;
   if($crit['flags']['nodelete'] && $channel['nodelete'] == "0") continue;
   if($crit['flags']['nogaccess'] && $channel['nogaccess'] == "0") continue;
   if($crit['flags']['suspended'] && $channel['suspended'] == "0") continue;
   if(!$crit['flags']['suspended'] && $channel['disabled']) continue;
   if($crit['flags']['-suspended'] && $channel['suspended'] == "1") continue;
   if($crit['flags']['spamserv'] && $channel['spamserv'] == "0") continue;
   $channode=&$this->main->cache['channel'][strtolower($channel['name'])];
   if($crit['state']['opped'] && (!$channode || !$channode['users'][$botnick]['o'])) continue;
   if($crit['state']['deopped'] && (!$channode || $channode['users'][$botnick]['o'])) continue;
   if($crit['state']['voiced'] && (!$channode || !$channode['users'][$botnick]['v'])) continue;
   if($crit['state']['devoiced'] && (!$channode || $channode['users'][$botnick]['v'])) continue;
   if($crit['onchan']) {
    if($crit['onchan'][0] == "*") {
     if(!$onchan) {
      $onchan=array();
      foreach ($this->main->cache['channel'][strtolower($channel['name'])]['users'] as $user => $access) {
       $onchan[strtolower($this->main->cache['users'][$user]['auth'])] = true;
      }
     }
     if(!$channode || !$onchan[strtolower(substr($crit['onchan'],1))]) continue;
    } else {
     if(!$channode || !$channode['users'][strtolower($crit['onchan'])]) continue;
    }
   }
   if($crit['state']['joined'] && (!$channode)) continue;
   if($crit['state']['parted'] && ($channode)) continue;
   $matches[]=&$this->main->channel[$chanid];
  }
  unset($channel,$channode);
  if($print) $this->notice($from,$this->output($from['lang'],"SEARCH_FOUND"));
  if(count($matches) > 0) {
   usort($matches,"sort_by_name");
   if($print)  {
    foreach($matches as $i => &$channel) {
     $this->notice($from,$channel['name']);
    }
    unset($channel);
   }
   $this->notice($from,$this->output($from['lang'],"SEARCH_COUNT",count($matches)));
  } else {
   $this->notice($from,$this->output($from['lang'],"SEARCH_NONE"));
  }
 }

?>
