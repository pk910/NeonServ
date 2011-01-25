<?php
 
 $_COMMAND("cs:mode","cmd_mode","%C %1-","VALIDCHAN PARAMCOUNT=1");
 
 function cmd_mode($from,$chan,$modes) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['getop'] && !$this->is_god($from['account'],$chan)) {
   $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
   return false;
  }
  $exp=explode(" ",$modes);
  $refresh=false;
  for($i=1;$i<strlen($exp[0]);$i++) {
   if($exp[0][$i] == "o" || $exp[0][$i] == "v" || $exp[0][$i] == "b") $refresh=true;
  }
  if($refresh) {
   $this->main->recheckall($chan,array(&$this,"cmd_mode_b"),array($from,$chan,$modes));
  } else {
   $this->cmd_mode_b($from,$chan,$modes);
  }
 }
 
 function cmd_mode_b($from,$chan,$modes) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['access'] = $this->getaccess($from['account'],$chan);
  if($from['access'] < $channel['enfmodes']) {
   $modelock=$this->parse_modelock($channel['modes']);
  } else {
   $modelock=array();
  }
  $exp=explode(" ",$modes);
  $reply=array();
  $modech=array();
  for($i=0;$i<strlen($this->main->settings['modes']);$i++) {
   if($this->main->settings['modes'][$i] != "+") {
    $validmode[$this->main->settings['modes'][$i]]=true;
   }
  }
  $add=true;
  $paramcount=0;
  for($i=0;$i<strlen($exp[0]);$i++) {
   switch ($exp[0][$i]) {
    case "+":
     $add=true;
     break;
    case "-":
     $add=false;
     break;
    case "o":
     $paramcount++;
     if(count($exp) <= $paramcount) {
      $this->notice($from,$this->output($from['lang'],"MODE_INVALID",($add ? '+' : '-').$exp[0][$i]));
      break;
     }
     if($from['access'] < $channel['canop'] && !$this->is_god($from['account'],$chan)) {
      if(!$reply['o']) {
       $this->notice($from,$this->output($from['lang'],"MODE_ACCESS_O",$chan));
       $reply['o']=true;
      }
     } else {
      $user=$exp[$paramcount];
      if(!$add) {
       $usernode=&$this->main->cache['users'][strtolower($user)];
       $protected=false;
       if($this->modek['nick'][strtolower($usernode['nick'])]) {
        $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$usernode['nick']));
        $protected=true;
       }
       if($usernode['auth']) {
        if($this->modek['auth'][strtolower($usernode['auth'])]) {
         $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$usernode['auth']));
         $protected=true;
        }
        $userid = $this->main->user_name[strtolower($usernode['auth'])];
        $tuser = $this->main->user[$userid];
        $uaccess = $this->getaccess($tuser,$chan,false);
        switch ($channel['protect']) {
         case "0":
         case "1":
          $needaccess = $uaccess + 1;
          break;
         case "2":
          $needaccess = $uaccess;
          break;
         case "3":
          $needaccess = 0;
        }
        if($from['access'] < $needaccess) {
         $this->notice($from,$this->output($from['lang'],"USER_NICK_PROTECTED",$user));
         $protected=true;
        }
       }
       if(!$protected) {
        $entry['mode']="-o";
        $entry['param']=$user;
        $modech[]=$entry;
       }
      } else {
       $entry['mode']="+o";
       $entry['param']=$user;
       $modech[]=$entry;
      }
     }
     break;
    case "v":
     $paramcount++;
     if(count($exp) <= $paramcount) {
      $this->notice($from,$this->output($from['lang'],"MODE_INVALID",($add ? '+' : '-').$exp[0][$i]));
      break;
     }
     if($from['access'] < $channel['canvoice'] && !$this->is_god($from['account'],$chan)) {
      if(!$reply['v']) {
       $this->notice($from,$this->output($from['lang'],"MODE_ACCESS_V",$chan));
       $reply['v']=true;
      }
     } else {
      $user=$exp[$paramcount];
      if(!$add) {
       $usernode=&$this->main->cache['users'][strtolower($user)];
       $protected=false;
       if($this->modek['nick'][strtolower($usernode['nick'])]) {
        $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$usernode['nick']));
        $protected=true;
       }
       if($usernode['auth']) {
        if($this->modek['auth'][strtolower($usernode['auth'])]) {
         $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$usernode['auth']));
         $protected=true;
        }
        $userid = $this->main->user_name[strtolower($usernode['auth'])];
        $tuser = $this->main->user[$userid];
        $uaccess = $this->getaccess($tuser,$chan,false);
        switch ($channel['protect']) {
         case "0":
         case "1":
          $needaccess = $uaccess + 1;
          break;
         case "2":
          $needaccess = $uaccess;
          break;
         case "3":
          $needaccess = 0;
        }
        if($from['access'] < $needaccess) {
         $this->notice($from,$this->output($from['lang'],"USER_NICK_PROTECTED",$user));
         $protected=true;
        }
       }
       if(!$protected) {
        $entry['mode']="-v";
        $entry['param']=$user;
        $modech[]=$entry;
       }
      } else {
       $entry['mode']="+v";
       $entry['param']=$user;
       $modech[]=$entry;
      }
     }
     break;
    case "b":
     $paramcount++;
     $hostmask=$exp[$paramcount];
     if(count($exp) <= $paramcount) {
      $this->notice($from,$this->output($from['lang'],"MODE_INVALID",($add ? '+' : '-').$exp[0][$i]));
      break;
     }
     if($from['access'] < $channel['canban'] && !$this->is_god($from['account'],$chan)) {
      if(!$reply['b']) {
       $this->notice($from,$this->output($from['lang'],"MODE_ACCESS_B",$chan));
       $reply['b']=true;
      }
     } elseif($add) {
      $matches=false;
      foreach ($this->main->cache['channel'][strtolower($chan)]['bans'] as $mask => $ban) {
       $mask = str_replace(".","\\.",$mask);
       $mask = str_replace("*","(.*)",$mask);
       $mask = str_replace("#","\\#",$mask);
       $mask = str_replace("^","\\^",$mask);
       $mask = str_replace("\$","\\\$",$mask);
       if(!$matches && preg_match("#^".$mask."\$#i",$hostmask)) {
        $matches = true;
       }
      }
      if($matches) {
       $this->notice($from,$this->output($from['lang'],"BAN_ALREADY",$hostmask,$chan));
      } else {
       $matches = $this->getmatching($hostmask,$chan);
       $authlist=array();
       $matchstr="";
       $break=false;
       foreach ($matches as $m_nick => &$match) {
        if($match['auth']) {
         $authlist[strtolower($match['auth'])] = &$match;
        }
        if($this->modek['nick'][strtolower($match['nick'])]) {
         $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$match['nick']));
         $break=true;
        } else {
         $matchstr.=" ".$match['nick'];
        }
       }
       if(!$break) {
        $protected=false;
        foreach ($authlist as $m_auth => &$user) {
         if($this->modek['auth'][strtolower($user['auth'])]) {
          $this->notice($from,$this->output($from['lang'],"USER_MODE_K",$user['auth']));
         } else {
          $uaccess = $this->getaccess($user,$chan,false);
          switch ($channel['protect']) {
           case "0":
           case "1":
            $needaccess = $uaccess + 1;
            break;
           case "2":
            $needaccess = $uaccess;
            break;
           case "3":
            $needaccess = 0;
          }
          if($from['access'] < $needaccess && !$this->is_god($from['accout'],$chan)) {
           $this->notice($from,$this->output($from['lang'],"BAN_PROTECTED",$user['nick']));
           $protected=true;
           break;
          }
         }
        }
        if(!$protected) {
         $entry['mode']="+b";
         $entry['param']=$hostmask;
         $modech[]=$entry;
        }
       }
      }
     } else {
      $matches=false;
      $mask = str_replace(".","\\.",$hostmask);
      $mask = str_replace("*","(.*)",$mask);
      $mask = str_replace("#","\\#",$mask);
      $mask = str_replace("^","\\^",$mask);
      $mask = str_replace("\$","\\\$",$mask);
      foreach ($this->main->cache['channel'][strtolower($chan)]['bans'] as $cmask => $ban) {
       if(!$matches && preg_match("#^".$mask."\$#i",$cmask)) {
        $matches = true;
       }
      }
      if(!$matches) {
       $this->notice($from,$this->output($from['lang'],"UNBAN_NOMATCH",$hostmask));
      } else {
       $entry['mode']="-b";
       $entry['param']=$hostmask;
       $modech[]=$entry;
      }
     }
     break;
    case "k":
     $paramcount++;
     if(count($exp) < $paramcount) {
      $this->notice($from,$this->output($from['lang'],"MODE_INVALID",($add ? '+' : '-').$exp[0][$i]));
      break;
     }
     if(($add && $modelock['k'] && $modelock['l']['value'] == false) || (!$add && $modelock['k'] && $modelock['l']['value']) || ($add && $modelock['k'] && $modelock['l']['value'] != $exp[$paramcount])) {
      if(!$reply['modelock']) {
       $reply['modelock']=true;
       $this->notice($from,$this->output($from['lang'],"MODELOCK_MATCH",$channel['modes'],$chan));
      }
     } else {
      $entry['mode']=($add ? '+' : '-')."k";
      $entry['param']=($add ? $exp[$paramcount] : $this->main->cache['channel'][strtolower($chan)]['modes']['k']);
      $modech[]=$entry;
     }
     break;
    case "l":
     if($add) {
      $paramcount++;
      if(count($exp) < $paramcount) {
       $this->notice($from,$this->output($from['lang'],"MODE_INVALID",($add ? '+' : '-').$exp[0][$i]));
       break;
      }
      if(($add && $modelock['l'] && $modelock['l']['value'] == false) || (!$add && $modelock['l'] && $modelock['l']['value']) || ($add && $modelock['l'] && $modelock['l']['value'] != $exp[$paramcount])) {
       if(!$reply['modelock']) {
        $reply['modelock']=true;
        $this->notice($from,$this->output($from['lang'],"MODELOCK_MATCH",$channel['modes'],$chan));
       }
      } else {
       $entry['mode']="+l";
       $entry['param']=$exp[$paramcount];
       $modech[]=$entry;
      }
     } else {
      if(($add && $modelock['l'] && $modelock['l']['value'] == false) || (!$add && $modelock['l'] && $modelock['l']['value']) || ($add && $modelock['l'] && $modelock['l']['value'] != $exp[$paramcount])) {
       if(!$reply['modelock']) {
        $reply['modelock']=true;
        $this->notice($from,$this->output($from['lang'],"MODELOCK_MATCH",$channel['modes'],$chan));
       }
      } else {
       $entry['mode']="-l";
       $entry['param']=false;
       $modech[]=$entry;
      }
     }
     break;
    default:
     if($validmode[$exp[0][$i]]) {
      if(($add && $modelock[$exp[0][$i]] && !$modelock[$exp[0][$i]]['value']) || (!$add && $modelock[$exp[0][$i]] && $modelock[$exp[0][$i]]['value'])) {
      //if(($add && !$modelock[$exp[0][$i]]) || (!$add && $modelock[$exp[0][$i]]))  OLD
       if(!$reply['modelock']) {
        $reply['modelock']=true;
        $this->notice($from,$this->output($from['lang'],"MODELOCK_MATCH",$channel['modes'],$chan));
       }
      } else {
       $entry['mode']=($add ? '+' : '-').$exp[0][$i];
       $entry['param']=false;
       $modech[]=$entry;
      }
     } else {
      $this->notice($from,$this->output($from['lang'],"MODE_INVALID",($add ? '+' : '-').$exp[0][$i]));
     }
     break;
   }
  }
  $c=0;
  $mode="";
  $modestr="";
  foreach ($modech as $id => $change) {
   $c++;
   $mode.=$change['mode'];
   if($change['param']) {
    $modestr.=" ".$change['param'];
   }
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
