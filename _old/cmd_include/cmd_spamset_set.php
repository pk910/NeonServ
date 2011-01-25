<?php
 
 $_COMMAND("ss:set","cmd_spamserv_set","%C %1 %2-","VALIDCHAN");
 
 function cmd_spamserv_set($from,$chan,$setting,$value) {
  define("VALID_ACCESS",1);
  define("VALID_MODE",2);
  define("VALID_BOOLEAN",3);
  define("VALID_STRING",4);
  define("VALID_EXTRA",5);
  define("VALID_NUMERIC",6);
  define("VALID_PERSEC",7);  //SYNCRONIZE THESE DEFINITIONS WITH cmd_set
  $i=1;
  $settings[$i]['name']="SpamLimit";
  $settings[$i]['field']="spam_retype";
  $settings[$i]['valid']="0|1|2|3";
  $i++;
  $settings[$i]['name']="SpamReaction";
  $settings[$i]['field']="spamreaction";
  $settings[$i]['valid']="0|1|2|3|4";
  $i++;
  $settings[$i]['name']="FloodReaction";
  $settings[$i]['field']="floodreaction";
  $settings[$i]['valid']="0|1|2|3|4";
  $i++;
  $settings[$i]['name']="JoinFloodReaction";
  $settings[$i]['field']="joinreaction";
  $settings[$i]['valid']="0|1|2|3|4";
  $i++;
  $settings[$i]['name']="SpamScan";
  $settings[$i]['field']="scanspam";
  $settings[$i]['valid']=VALID_BOOLEAN;
  $i++;
  $settings[$i]['name']="FloodScan";
  $settings[$i]['field']="scanflood";
  $settings[$i]['valid']=VALID_BOOLEAN;
  $i++;
  $settings[$i]['name']="JoinFloodScan";
  $settings[$i]['field']="scanjoin";
  $settings[$i]['valid']=VALID_BOOLEAN;
  $i++;
  $settings[$i]['name']="ScanChanOps";
  $settings[$i]['field']="scanops";
  $settings[$i]['valid']=VALID_BOOLEAN;
  $i++;
  $settings[$i]['name']="ScanVoiced";
  $settings[$i]['field']="scanvoice";
  $settings[$i]['valid']=VALID_BOOLEAN;
  $i++;
  $settings[$i]['name']="ExceptLevel";
  $settings[$i]['field']="exceptlevel";
  $settings[$i]['valid']=VALID_ACCESS;
  $i++;
  $settings[$i]['name']="FloodSensibility";
  $settings[$i]['field']="floodsensitive";
  $settings[$i]['valid']=VALID_PERSEC;
  $settings[$i]['extra']['maxtime']=60;
  $settings[$i]['help']="";
  $i++;
  $settings[$i]['name']="JoinSensibility";
  $settings[$i]['field']="joinsensitive";
  $settings[$i]['valid']=VALID_PERSEC;
  $settings[$i]['extra']['maxtime']=60;
  $settings[$i]['help']="";
  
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
    $out.= $val;
    if($this->main->lang->exists($from['lang'],"SSET_OPTION_".strtoupper($settings[$i]['name'])."_".$val)) {
     $out.=" - ".$this->output($from['lang'],"SSET_OPTION_".strtoupper($settings[$i]['name'])."_".$val);
    } else if($this->main->lang->exists($from['lang'],"SSET_OPTION_".strtoupper($settings[$i]['name'])."_*")) {
     $out.=" - ".$this->output($from['lang'],"SSET_OPTION_".strtoupper($settings[$i]['name'])."_*");
    } else if($setting == "help" && $this->main->lang->exists($from['lang'],"SSET_HELP_".strtoupper($settings[$i]['name']))) {
     $out.=" ".$this->output($from['lang'],"SSET_HELP_".strtoupper($settings[$i]['name']));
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
       if($value > 501) $value=501;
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
      case VALID_PERSEC:
       $exp=explode(":",$value);
       if(count($exp) != 2 || !is_numeric($exp[0]) || !is_numeric($exp[1]) || ($settings[$id]['extra']['maxtime'] && $exp[1] > $settings[$id]['extra']['maxtime'])) {
        $this->notice($from,$this->output($from['lang'],"SET_PERSEC",$value));
        return false;
       }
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
         if($this->main->lang->exists($from['lang'],"SSET_OPTION_".strtoupper($settings[$id]['name'])."_".$exp[$i])) {
          $extra = true;
         }
         if($tadd != "") $tadd.=", ";
         $tadd.=$exp[$i];
        }
        if($extra) {
         $this->notice($from,$out);
         for($i=0;$i<count($exp);$i++) {
          $out = "  ".$exp[$i]."";
          if($this->main->lang->exists($from['lang'],"SSET_OPTION_".strtoupper($settings[$id]['name'])."_".$exp[$i])) {
           $out.=" - ".$this->output($from['lang'],"SSET_OPTION_".strtoupper($settings[$id]['name'])."_".$exp[$i]);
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
     $channel['update'] = true;
    }
    $out = strtoupper($settings[$id]['name']);
    $out = "".$out."    ";
    $val = $channel[$settings[$id]['field']];
    if($settings[$id]['encode']) {
     $val = urldecode($val);
    }
    $out.= $val;
    if($this->main->lang->exists($from['lang'],"SSET_OPTION_".strtoupper($settings[$id]['name'])."_".$val)) {
     $out.=" - ".$this->output($from['lang'],"SSET_OPTION_".strtoupper($settings[$id]['name'])."_".$val);
    } else if($this->main->lang->exists($from['lang'],"SSET_OPTION_".strtoupper($settings[$i]['name'])."_*")) {
     $out.=" - ".$this->output($from['lang'],"SSET_OPTION_".strtoupper($settings[$i]['name'])."_*");
    } else if($this->main->lang->exists($from['lang'],"SSET_HELP_".strtoupper($settings[$id]['name']))) {
     $out.=" ".$this->output($from['lang'],"SSET_HELP_".strtoupper($settings[$id]['name']));
    }
    $this->notice($from,$out);
   } else {
    $this->notice($from,$this->output($from['lang'],"SET_UNKNOWN",$setting));
   }
  }
 }

?>
