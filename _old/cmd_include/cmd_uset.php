<?php
 
 $_COMMAND("cs:uset","cmd_uset","%C %1 %2-","ACCOUNT");
 //I think you can see it - i haven't been in the mood for writing this, so it's a little bit bad (and maybe buggy) ;)
 
 function cmd_uset($from,$chan,$setting,$value) {
  if(!$from['account']) {
   $userid=$this->create_user($from['user']['auth']); //create user if not exists
   $from['account']=&$this->main->user[$userid];
  } else {
   $userid=$from['account']['id'];
  }
  if($chanid=$this->main->channel_name[strtolower($chan)]) {
   $channel=&$this->main->channel[$chanid];
   if($chanuserid = $this->main->chanuser_fast[$chanid."-".$userid]) {
    $chanuser = &$this->main->chanuser[$chanuserid];
   }
  }
  if($value || strtolower($setting) == "info") { //TODO: Fix this ^^
   switch (strtolower($setting)) {
    case "language":
    case "lang":
     $found=false;
     foreach ($this->main->lang->lang as $id => $lang) {
      if(strtolower($value) == strtolower($lang['name']) || strtolower($value) == strtolower($lang['tag'])) {
       $found=$id;
      }
     }
     if(!$found) {
      $this->notice($from,$this->output($from['lang'],"USET_LANGUAGE_UNKNOWN",$value));
     } else {
      $from['lang']=$found;
      $from['account']['update']=true;
      $this->notice($from,"Language    ".$this->output($from['lang'],"name"));
     }
     break;
    case "noinvite":
     $list=explode(",",$channel['noinvite']);
     $oldlist=$list;
     $found=false;
     $max=count($list);
     for($i=0;$i<$max;$i++) {
      if($list[$i] == $from['account']['id']) {
       $found=true;
       if($value == "0" || strtolower($value) == "off") {
        unset($list[$i]);
        $found=false;
       }
      }
      if(!$this->main->user[$list[$i]]) unset($list[$i]);
     }
     if(!$found && ($value == "1" || strtolower($value) == "on")) {
      $list[]=$from['account']['id'];
      $found=true;
     }
     if(serialize($oldlist) != serialize($list)) {
      $channel['noinvite']=implode(",",$list);
      $channel['update']=true;
     }
     $this->notice($from,"NoInvite    ".($found ? "on" : "off"));
     break;
    case "autoinvite":
     if($chanuser) {
      if($value == "1" || strtolower($value) == "on") {
       if($chanuser['invite'] != 1) {
        $chanuser['invite']=1;
        $chanuser['update']=true;
       }
       $this->notice($from,"AutoInvite  ".($chanuser['invite'] == "1" ? "on" : "off"));
      } else if($value == "0" || strtolower($value) == "off") {
       if($chanuser['invite'] != 0) {
        $chanuser['invite']=0;
        $chanuser['update']=true;
       }
       $this->notice($from,"AutoInvite  ".($chanuser['invite'] == "1" ? "on" : "off"));
      } else {
       $this->notice($from,$this->output($from['lang'],"SET_BINARY",$value));
      }
     } else {
      $this->notice($from,$this->output($from['lang'],"USET_UNKNOWN",$setting));
     }
     break;
    case "noautoop":
     if($chanuser) {
      if($value == "1" || strtolower($value) == "on") {
       if($chanuser['noautoop'] != 1) {
        $chanuser['noautoop']=1;
        $chanuser['update']=true;
       }
       $this->notice($from,"NoAutoOp    ".($chanuser['noautoop'] == "1" ? "on" : "off"));
      } else if($value == "0" || strtolower($value) == "off") {
       if($chanuser['noautoop'] != 0) {
        $chanuser['noautoop']=0;
        $chanuser['update']=true;
       }
       $this->notice($from,"NoAutoOp    ".($chanuser['noautoop'] == "1" ? "on" : "off"));
      } else {
       $this->notice($from,$this->output($from['lang'],"SET_BINARY",$value));
      }
     } else {
      $this->notice($from,$this->output($from['lang'],"USET_UNKNOWN",$setting));
     }
     break;
    case "info":
     if($chanuser) {
      if($value) {
       if($value == "*") $value="";
       $chanuser['text']=urlencode($value);
       $chanuser['update']=true;
      }
      $this->notice($from,"Info        ".urldecode($chanuser['text']));
     } else {
      $this->notice($from,$this->output($from['lang'],"USET_UNKNOWN",$setting));
     }
     break;
    default:
     $this->notice($from,$this->output($from['lang'],"USET_UNKNOWN",$setting));
     break;
   }
  } else {
   $this->notice($from,$this->output($from['lang'],"USET_TOP1"));
   $this->notice($from,"Language    ".$this->output($from['lang'],"name"));
   $langstr="";
   foreach ($this->main->lang->lang as $id => $lang) {
    if($langstr != "") $langstr.=", ";
    $langstr.=$lang['name']." (".$lang['tag'].")";
   }
   $this->notice($from,"   ".$langstr);
   if($channel) {
    $this->notice($from,$this->output($from['lang'],"USET_TOP2"));
    $list=explode(",",$channel['noinvite']);
    $oldlist=$list;
    $found=false;
    $max=count($list);
    for($i=0;$i<$max;$i++) {
     if($list[$i] == $from['account']['id']) {
      $found=true;
     }
     if(!$this->main->user[$list[$i]]) unset($list[$i]);
    }
    if(serialize($oldlist) != serialize($list)) {
     $channel['noinvite']=implode(",",$list);
     $channel['update']=true;
    }
    $this->notice($from,"NoInvite    ".($found ? "on" : "off"));
    if($chanuserid = $this->main->chanuser_fast[$chanid."-".$from['account']['id']]) {
     $chanuser = &$this->main->chanuser[$chanuserid];
     $this->notice($from,"AutoInvite  ".($chanuser['invite'] == "1" ? "on" : "off"));
     $this->notice($from,"NoAutoOp    ".($chanuser['noautoop'] == "1" ? "on" : "off"));
     $this->notice($from,"Info        ".urldecode($chanuser['text']));
    }
   }
  }
 }

?>
