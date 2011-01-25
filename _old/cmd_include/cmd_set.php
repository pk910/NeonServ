<?php
 
 $_COMMAND("cs:set","cmd_set","%C %1 %2-","VALIDCHAN");
 
 function cmd_set($from,$chan,$setting,$value) {
  define("VALID_ACCESS",1);
  define("VALID_MODE",2);
  define("VALID_BOOLEAN",3);
  define("VALID_STRING",4);
  define("VALID_EXTRA",5);
  define("VALID_NUMERIC",6);
  define("VALID_PERSEC",7);
  $i=1;
  $settings[$i]['name']="trigger";
  $settings[$i]['field']="trigger";
  $settings[$i]['valid']=VALID_STRING;
  $settings[$i]['extra']['nostar']=true;
  $settings[$i]['encode']=false;
  $i++;
  $settings[$i]['name']="defaulttopic";
  $settings[$i]['field']="text4";
  $settings[$i]['valid']=VALID_STRING;
  $settings[$i]['encode']=true;
  $i++;
  $settings[$i]['name']="topicmask";
  $settings[$i]['field']="text3";
  $settings[$i]['valid']=VALID_STRING;
  $settings[$i]['encode']=true;
  $i++;
  $settings[$i]['name']="greeting";
  $settings[$i]['field']="text1";
  $settings[$i]['valid']=VALID_STRING;
  $settings[$i]['encode']=true;
  $i++;
  $settings[$i]['name']="usergreeting";
  $settings[$i]['field']="text2";
  $settings[$i]['valid']=VALID_STRING;
  $settings[$i]['encode']=true;
  $i++;
  $settings[$i]['name']="userinfo";
  $settings[$i]['field']="infoline";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="wipeinfo";
  $settings[$i]['field']="deluinfo";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="modes";
  $settings[$i]['field']="modes";
  $settings[$i]['valid']=VALID_MODE;
  $settings[$i]['extra']['execmode']=true;
  $i++;
  $settings[$i]['name']="inviteme";
  $settings[$i]['field']="getinvite";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="giveops";
  $settings[$i]['field']="getop";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="givevoice";
  $settings[$i]['field']="getvoice";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="enfops";
  $settings[$i]['field']="canop";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="enfvoice";
  $settings[$i]['field']="canvoice";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="kick";
  $settings[$i]['field']="cankick";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="ban";
  $settings[$i]['field']="canban";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="staticban";
  $settings[$i]['field']="canstaticban";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="pubcmd"; 
  $settings[$i]['field']="pubcmd";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="enfmodes";
  $settings[$i]['field']="enfmodes";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="enftopic";
  $settings[$i]['field']="enftopic";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="topicsnarf";
  $settings[$i]['field']="topicsnarf";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="changetopic";
  $settings[$i]['field']="changetopic";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="setters";
  $settings[$i]['field']="setters";
  $settings[$i]['valid']=VALID_ACCESS;
  $settings[$i]['no501']=true;
  $i++;
  $settings[$i]['name']="adduser";
  $settings[$i]['field']="canadd";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="deluser";
  $settings[$i]['field']="candel";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="clvl";
  $settings[$i]['field']="canclvl";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="resync";
  $settings[$i]['field']="canresync";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="suspend";
  $settings[$i]['field']="cansuspend";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="noticeusers";
  $settings[$i]['field']="notice";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="noticereaction";
  $settings[$i]['field']="noticeresult";
  $settings[$i]['valid']="0|1|2|3";
  $i++;
  $settings[$i]['name']="ctcpusers";
  $settings[$i]['field']="ctcp";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="ctcpreaction";
  $settings[$i]['field']="ctcpresult";
  $settings[$i]['valid']="0|1|2|3";
  $i++;
  $settings[$i]['name']="watchdog";
  $settings[$i]['field']="watchdog";
  $settings[$i]['valid']=VALID_BOOLEAN;
  $i++;
  $settings[$i]['name']="protect";
  $settings[$i]['field']="protect";
  $settings[$i]['valid']="0|1|2|3";
  $i++;
  $settings[$i]['name']="toys";
  $settings[$i]['field']="toys";
  $settings[$i]['valid']="0|1|2";
  $i++;
  $settings[$i]['name']="antibotnet";
  $settings[$i]['field']="botnet";
  $settings[$i]['valid']=VALID_BOOLEAN;
  $i++;
  $settings[$i]['name']="dynlimit";
  $settings[$i]['field']="dynlimit";
  $settings[$i]['valid']=VALID_NUMERIC;
  $i++;
  $settings[$i]['name']="nodelete";
  $settings[$i]['field']="nodelete";
  $settings[$i]['valid']=VALID_EXTRA;
  $settings[$i]['extra']="user:botoper:1:SET_NOT_OPER"; //function
  $i++;
  $settings[$i]['name']="nogaccess";
  $settings[$i]['field']="nogaccess";
  $settings[$i]['valid']=VALID_EXTRA;
  $settings[$i]['extra']="user:botadmin:1:SET_NOT_ADMIN"; //function
  if(MOD_SPAMSERV) {
   $i++;
   $settings[$i]['name']="spamserv";
   $settings[$i]['field']="spamserv";
   $settings[$i]['valid']=VALID_EXTRA;
   $settings[$i]['spamserv']=true;
   $settings[$i]['extra']="spamserv:20:SET_SPAMSERV"; //function
   $i++;
   $settings[$i]['name']="spamservtrigger";
   $settings[$i]['field']="spamservtrigger";
   $settings[$i]['valid']=VALID_STRING;
   $settings[$i]['encode']=false;
   
  }
  $i++;
  $settings[$i]['name']="";
  $settings[$i]['field']="";
  $settings[$i]['valid']=VALID_STRING;
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $maxlength = 0;
  for($i=0;$i<count($settings);$i++) {
   $index[strtolower($settings[$i]['name'])]=$i;
   if(strlen($settings[$i]['name']) > $maxlength) $maxlength = strlen($settings[$i]['name']);
  }
  if($setting == "" || $setting == "help") {
   $this->notice($from,$this->output($from['lang'],"SET_SETTINGS"));
   for($i=0;$i<count($settings);$i++) {
    $out = strtoupper($settings[$i]['name']);
    $out = "".$out." ".substr($this->space,0,($maxlength - strlen($out)))."";
    $val = $channel[$settings[$i]['field']];
    if($settings[$i]['encode']) {
     $val = urldecode($val);
    }
    if($settings[$i]['name'] == "trigger" && $val == "") {
     $val = "+"; //default trigger
    }
    $out.= $val;
    if($this->main->lang->exists($from['lang'],"SET_OPTION_".strtoupper($settings[$i]['name'])."_".$val)) {
     $out.=" - ".$this->output($from['lang'],"SET_OPTION_".strtoupper($settings[$i]['name'])."_".$val);
    } else if($setting == "help" && $this->main->lang->exists($from['lang'],"SET_HELP_".strtoupper($settings[$i]['name']))) {
     $out.=" ".$this->output($from['lang'],"SET_HELP_".strtoupper($settings[$i]['name']));
    }
    $this->notice($from,$out);
   }
   if($setting != "help") {
    $this->notice($from,$this->output($from['lang'],"SET_HELP",$channel['trigger']));
   }
  } else {
   if($id = $index[strtolower($setting)]) {
    if($value != "") {
     // Now we have to check the users access
     $access = $this->getaccess($from['account'],$chan);
     if($access < $channel['setters'] && !$this->is_god($from['account'],$chan)) {
      $this->notice($from,$this->output($from['lang'],"ACCESS_DENIED",$chan));
      return false;
     }
     switch ($settings[$id]['valid']) {
      case VALID_ACCESS:
       if($channel[$settings[$id]['field']] > $access && $access != 500) {
        $this->notice($from,$this->output($from['lang'],"SET_HIGH_ACCESS"));
        return false;
       }
       if($value > $access && $access != 500 && !$this->is_god($from['account'],$chan)) {
        $this->notice($from,$this->output($from['lang'],"SET_LOW_ACCESS"));
        return false;
       }
       $value=round($value);
       $value++;
       $value--;
       if($value < 0) $value=0;
       if($value > 500) $value=($settings[$id]['no501'] ? 500 : 501);
       break;
      case VALID_BOOLEAN:
       if(strtolower($value) == "on") $value = "1";
       if(strtolower($value) == "off") $value = "0";
       if($value != "1" && $value != "0") {
        $this->notice($from,$this->output($from['lang'],"SET_BINARY",$value));
        return false;
       }
       break;
      case VALID_MODE:
       //todo
       break;
      case VALID_NUMERIC:
       if(!is_numeric($value)) {
        $this->notice($from,$this->output($from['lang'],"SET_INTEGER",$value));
        return false;
       }
       break;
      case VALID_STRING:
       if($value == "*" && (!$settings[$id]['extra'] || !$settings[$id]['extra']['nostar'] )) $value = "";
       break;
      case VALID_EXTRA:
       $exp=explode(":",$settings[$id]['extra']);
       if($exp[0] == "user") {
        if($from['account'][$exp[1]] != $exp[2]) {
         $this->notice($from,$this->output($from['lang'],$exp[3]));
         return false;
        }
       } elseif($exp[0] == "spamserv") {
        if(strtolower($value) == "on") $value = "1";
        if(strtolower($value) == "off") $value = "0";
        if($value != "1" && $value != "0") {
         $this->notice($from,$this->output($from['lang'],"SET_BINARY",$value));
         return false;
        }
        if($value == "1") {
         $channode = &$this->main->cache['channel'][strtolower($chan)];
         if(count($channode['users']) < $exp[1] && !$this->is_god($from['account'],$chan)) {
          $this->notice($from,$this->output($from['lang'],$exp[2],$exp[1],$chan));
          return false;
         }
        }
       }
       break;
      default:
       $exp=explode("|",$settings[$id]['valid']);
       $valid = false;
       for($i=0;$i<count($exp);$i++) {
        if (strtolower($exp[$i]) == strtolower($value)) $valid = true;
       }
       if(!$valid) {
        $out = $this->output($from['lang'],"SET_OPTIONS",$value,$settings[$id]['name']);
        $extra = false;
        $tadd = "";
        for($i=0;$i<count($exp);$i++) {
         if($this->main->lang->exists($from['lang'],"SET_OPTION_".strtoupper($settings[$id]['name'])."_".$exp[$i])) {
          $extra = true;
         }
         if($tadd != "") $tadd.=", ";
         $tadd.=$exp[$i];
        }
        if($extra) {
         $this->notice($from,$out);
         for($i=0;$i<count($exp);$i++) {
          $out = "  ".$exp[$i]."";
          if($this->main->lang->exists($from['lang'],"SET_OPTION_".strtoupper($settings[$id]['name'])."_".$exp[$i])) {
           $out.=" - ".$this->output($from['lang'],"SET_OPTION_".strtoupper($settings[$id]['name'])."_".$exp[$i]);
          }
          $this->notice($from,$out);
         }
        } else {
         $out.=" ".$tadd;
         $this->notice($from,$out);
        }
        return false;
       }
       break;
     }
     if($settings[$id]['encode']) {
      $value = urlencode($value);
     }
     $channel[$settings[$id]['field']] = $value;
     $this->event($from,$chan,$from['fullcmd']);
     if(FORCESAVE) {
      $conn = $this->main->connectmysql();
      mysql_query("UPDATE ".TABLENAME."channel SET `".$settings[$id]['field']."` = '".mysql_real_escape_string($value)."' WHERE `id` = ".$channel['id']);
      $this->main->disconnectmysql($conn);
     }
     if($settings[$id]['field'] == "dynlimit") {
      $channode = &$this->main->cache['channel'][strtolower($chan)];
      $this->main->send("MODE ".$channel['name']." ".($value == 0 ? "-" : "+")."l ".($value == 0 ? "" : (count($channode['users'])+$value)));
     }
     if($settings[$id]['extra']['execmode']) {
      $this->main->send("MODE ".$chan." ".$value);
     }
     if($settings[$id]['spamserv']) {
      if($value == "1") {
       $this->main->spamserv_send("JOIN ".$chan);
      } else {
       $this->main->spamserv_send("PART ".$chan." :Unregistered by ".$from['nick']);
      }
     }
     $channel['update'] = true;
    }
    $out = strtoupper($settings[$id]['name']);
    $out = "".$out."    ";
    $val = $channel[$settings[$id]['field']];
    if($settings[$id]['encode']) {
     $val = urldecode($val);
    }
    if($settings[$id]['name'] == "trigger" && $val == "") {
     $val = "+"; //default trigger
    }
    
    $out.= $val;
    if($this->main->lang->exists($from['lang'],"SET_OPTION_".strtoupper($settings[$id]['name'])."_".$val)) {
     $out.=" - ".$this->output($from['lang'],"SET_OPTION_".strtoupper($settings[$id]['name'])."_".$val);
    } else if($this->main->lang->exists($from['lang'],"SET_HELP_".strtoupper($settings[$id]['name']))) {
     $out.=" ".$this->output($from['lang'],"SET_HELP_".strtoupper($settings[$id]['name']));
    }
    $this->notice($from,$out);
   } else {
    $this->notice($from,$this->output($from['lang'],"SET_UNKNOWN",$setting));
   }
  }
 }

?>
