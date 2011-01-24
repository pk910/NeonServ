<?php
//PRECOMPILER required
//This file is not included directly. take a look at functions.inc.php
/*
 {$_PRECOMPILER}
*/

class {$_NAME} {
 var $main,$space,$invites,$modek,$flood,$commands,$rejoin,$chanservsync,$botnet,$async_cache,$rename;
 
 function {$_NAME}($main) {
  $this->main = $main;
  $this->space= "                               ";
  $exp=explode(" ",$this->main->settings['bots']);
  for($i=0;$i<count($exp);$i++) {
   if($exp[$i][0] == "*") {
    $this->modek['auth'][strtolower(substr($exp[$i],1))]=true;
   } else {
    $this->modek['nick'][strtolower($exp[$i])]=true;
   }
  }
  foreach ($this->main->bans as $id => &$ban) {
   if($ban['remove']>0) {
    if($ban['remove'] <= time()) {
     $chan=$this->main->bans[$id]['chan'];
     $mask=$this->main->bans[$id]['mask'];
     $this->main->bans[$id]=null;
     unset($this->main->bans[$id],$this->main->bans_chan[strtolower($chan)][strtolower($mask)]);
    } else {
     $ban['timer'] = timer(($ban['remove']-time()),array(&$this,"timeban_expired"),array($id));
    }
   }
  }
  foreach ($this->main->glines as $mask => &$gline) {
   if($gline['expires']>0) {
    if($gline['expires'] <= time()) {
     unset($this->main->glines[$mask]);
    } else {
     $gline['timer'] = timer(($gline['expires']-time()),array(&$this,"gline_expired"),array($gline['hostmask']));
    }
   }
  }
  foreach ($this->main->dnrlist as $id => &$dnr) {
   if($dnr['expire']>0) {
    if($dnr['expire'] <= time()) {
     unset($this->main->dnrlist_fast[($dnr['chan'] ? 'chan' : 'account')][strtolower(($dnr['chan'] ? $dnr['chan'] : $dnr['account']))],$this->main->dnrlist[$id]);
    } else {
     $dnr['timer'] = timer(($dnr['expire']-time()),array(&$this,"dnr_expired"),array($id));
    }
   }
  }
  timer(10,array(&$this,"backgroundtimer"),array(microtime(true) + 10));
  $mktime=mktime(3,0);
  if($mktime < time()) $mktime=$mktime+(60*60*24);
  timer(($mktime-time()),array(&$this,"channel_expire"),array());
  // LANGUAGES!
  define("LANG_COM",1);
  {$_INCLUDE lang/com.lang.php}
  $this->parsehelp("lang/com.help.txt",LANG_COM);
  define("LANG_DE",2);
  {$_INCLUDE lang/de.lang.php}
  $this->parsehelp("lang/de.help.txt",LANG_DE);
  define("LANG_CZ",3);
  {$_INCLUDE lang/cz.lang.php}
  $this->parsehelp("lang/com.help.txt",LANG_CZ);
  
  define("LANG_FR",4);
  {$_INCLUDE lang/fr.lang.php}
  
  //Register all our functions to the command handler
{$_COMMANDS}
 }
 
 function destroy() {
  global $timers;
  foreach($timers as $id => $timer) {
   if(is_array($timer['function']) && $timer['function'][0] == $this) {
    kill_timer($id);
   }
  }
  //kill our calculating thread!
  if(is_resource($this->async_cache['calc']['proc'])) {
   fclose($this->async_cache['calc']['pipes'][0]);
   fclose($this->async_cache['calc']['pipes'][1]);
   fclose($this->async_cache['calc']['pipes'][2]);
   proc_close($this->async_cache['calc']['proc']);
  }
  if(is_resource($this->async_cache['iplocate']['proc'])) {
   fclose($this->async_cache['iplocate']['pipes'][1]);
   fclose($this->async_cache['iplocate']['pipes'][2]);
   proc_close($this->async_cache['iplocate']['proc']);
  }
 }
 
 function output() {
  $args = func_get_args();
  $lang = $args[0];
  $type = $args[1];
  $args = array_slice($args,2,count($args));
  return $this->main->lang->output($lang,$type,$args);
 }
 
 function put() {
  $args = func_get_args();
  $text = $args[0];
  $args = array_slice($args,1,count($args));
  $text = vsprintf($text,$args);
  $this->main->send($text);
 }
 
 function notice($to,$text,$spamserv=false) {
  if(is_array($to)) {
   if($to['use_spamserv']) $spamserv=true;
   $to = $to['nick'];
  }
  if(MOD_SPAMSERV && $spamserv) {
   $this->main->spamserv_send("NOTICE ".$to." :".$text);
  } else {
   $this->main->send("NOTICE ".$to." :".$text);
  }
 }
 
 function create_user($auth,$mysql=false) {
  $userid = $this->main->user_name[strtolower($auth)];
  if(!$userid) {
   //Ok - we have no user entry, yet! We'll add a new user to our mysql database now (we need the deafault settings)
   //thats a little bit laggy now...
   if($mysql) {
    $conn=$mysql;
   } else {
    $conn=$this->main->connectmysql();
   }
   $result=mysql_query("SELECT value FROM ".TABLENAME."general WHERE name='uid'");
   if(mysql_num_rows($result) == 0) {
    mysql_query("INSERT INTO ".TABLENAME."general (name, value) VALUES ('uid', '1');");
    $uid = 1;
   } else {
    $row = mysql_fetch_array($result);
    $uid = $row['value'];
    $uid++;
    mysql_query("UPDATE ".TABLENAME."general SET value='".$uid."' WHERE name='uid';");
   }
   mysql_free_result($result);
   mysql_query("INSERT INTO ".TABLENAME."user (user, id) VALUES ('".mysql_real_escape_string(str_replace("'","\\'",$auth))."', '".$uid."');");
   $result=mysql_query("SELECT * FROM ".TABLENAME."user WHERE id = ".$uid);
   $row = mysql_fetch_array($result);
   mysql_free_result($result);
   if(!$mysql) $this->main->disconnectmysql($conn);
   $this->main->user[$uid]=$row;
   $this->main->user[$uid]['update']=false;
   $this->main->user_name[strtolower($auth)]=$uid;
   $userid = $this->main->user_name[strtolower($auth)];
  }
  return $userid;
 }
 
 function rename_user($oldauth,$newauth,$mysql=false) {
  if(strtolower($oldauth) == strtolower($newauth)) return false;
  if(!$this->main->user_name[strtolower($oldauth)]) return false;
  if($mysql) {
   $conn=$mysql;
  } else {
   $conn=$this->main->connectmysql();
  }
  $userid = $this->main->user_name[strtolower($newauth)];
  if(!$userid) {
   $userid = $this->main->user_name[strtolower($oldauth)];
   if(!$userid) return false;
   mysql_query("UPDATE ".TABLENAME."user SET `user` = '".mysql_real_escape_string(str_replace("'","\\'",$newauth))."' WHERE id = ".$userid);
   $this->main->users[$userid]['user']=$newauth;
   $this->main->user_name[strtolower($newauth)]=$this->main->user_name[strtolower($oldauth)];
   unset($this->main->user_name[strtolower($oldauth)]);
   mysql_query("UPDATE ".TABLENAME."chanuser SET `uname` = '".mysql_real_escape_string(str_replace("'","\\'",$newauth))."' WHERE uid = ".$userid);
   foreach($this->main->chanuser as $cuid => &$chanuser) {
    if($chanuser['uid'] == $userid) $chanuser['uname']=$newauth;
   }
   unset($chanuser);
   mysql_query("UPDATE ".TABLENAME."bans SET `uname` = '".mysql_real_escape_string(str_replace("'","\\'",$newauth))."' WHERE uname = '".mysql_real_escape_string(str_replace("'","\\'",$oldauth))."'");
   foreach ($this->main->bans as $id => &$ban) {
    if(strtolower($ban['uname']) == strtolower($oldauth)) $ban['uname']=$newauth;
   }
  } else {
   $olduser=$this->main->user_name[strtolower($oldauth)];
   if(!$olduser) return false;
   //We delete the new user to keep the old user access entrys
   mysql_query("DELETE FROM ".TABLENAME."user WHERE `id` = ".$userid);
   mysql_query("UPDATE ".TABLENAME."user SET `user` = '".mysql_real_escape_string(str_replace("'","\\'",$newauth))."', `id` = ".$userid." WHERE id = ".$olduser);
   $this->main->users[$userid]=$this->main->users[$olduser];
   unset($this->main->user_name[strtolower($oldauth)],$this->main->users[$olduser]);
   foreach($this->main->chanuser as $cuid => &$chanuser) {
    if($chanuser['uid'] == $olduser) {
     //check if the new user does already have an access entry on that channel
     if($ocuid=$this->main->chanuser_fast[$chanuser['cid']."-".$userid]) {
      $nchanuser=&$this->main->chanuser[$ocuid];
      if($nchanuser['access'] > $chanuser['access']) {
       $chanuser['access']=$nchanuser['access'];
      }
      unset($this->main->chanuser[$ocuid]);
     }
     $chanuser['uname']=$newauth;
     $chanuser['uid']=$userid;
     $this->main->chanuser_fast[$chanuser['cid']."-".$userid]=$this->main->chanuser_fast[$chanuser['cid']."-".$olduser];
     unset($this->main->chanuser_fast[$chanuser['cid']."-".$olduser]);
    }
   }
   unset($chanuser);
   mysql_query("DELETE FROM ".TABLENAME."chanuser WHERE `uid` = ".$userid);
   mysql_query("UPDATE ".TABLENAME."chanuser SET `uname` = '".mysql_real_escape_string(str_replace("'","\\'",$newauth))."', `uid` = ".$userid." WHERE uid = ".$olduser);
   mysql_query("UPDATE ".TABLENAME."bans SET `uname` = '".mysql_real_escape_string(str_replace("'","\\'",$newauth))."' WHERE uname = '".mysql_real_escape_string(str_replace("'","\\'",$oldauth))."'");
   foreach ($this->main->bans as $id => &$ban) {
    if(strtolower($ban['uname']) == strtolower($oldauth)) $ban['uname']=$newauth;
   }
   $this->main->save_events(true);
   mysql_query("UPDATE ".TABLENAME."events SET uid = ".$userid." WHERE uid = ".$olduser);
   mysql_query("UPDATE ".TABLENAME."channel SET reguser = ".$userid." WHERE reguser = ".$olduser);
   foreach($this->main->channel as $cid => &$channel) {
    if($channel['reguser'] == $olduser) $channel['reguser']=$userid;
   }
   foreach($this->main->fundata as $cid => &$cdata) {
    if($cdata[$olduser]) {
     $cdata[$userid]=$cdata[$olduser];
     unset($cdata[$olduser]);
    }
   }
  }
  foreach($this->main->cache['users'] as $nick => &$user) {
   if(strtolower($user['auth']) == strtolower($oldauth)) {
    $user['auth']=$newauth;
   }
  }
  unset($user);
  if(!$mysql) $this->main->disconnectmysql($conn);
  $this->main->send("PRIVMSG ".$this->main->settings['botwar_alert']." :renamed ".$oldauth." to ".$newauth);
  return $userid;
 }
 
 function time2str($time, $anz=9, $lang=LANG_COM) {
  $str="";
  if(!$anz) $anz=9;
  if($time>(60*60*24*365) && $anz > 0) {
   $anz--;
   $years=floor($time/(60*60*24*365));
   $str.=$years.$this->main->lang->output($lang,"TIME_YEAR".($years != 1 ? "S" : ""),array())." ";
   $time=$time-((60*60*24*365)*$years);
  }
  if($time>(60*60*24) && $anz > 0) {
   $anz--;
   $days=floor($time/(60*60*24));
   $str.=$days.$this->main->lang->output($lang,"TIME_DAY".($years != 1 ? "S" : ""),array())." ";
   $time=$time-((60*60*24)*$days);
  }
  if($time>(60*60) && $anz > 0) {
   $anz--;
   $stunden=floor($time/(60*60));
   $str.=$stunden.$this->main->lang->output($lang,"TIME_HOUR".($years != 1 ? "S" : ""),array())." ";
   $time=$time-((60*60)*$stunden);
  }
  if($time>(60) && $anz > 0) {
   $anz--;
   $min=floor($time/(60));
   $str.=$min.$this->main->lang->output($lang,"TIME_MINUTE".($years != 1 ? "S" : ""),array())." ";
   $time=$time-((60)*$min);
  }
  if(($time>1 || $str == "") && $anz > 0){
   $anz--;
   $str.=$time.$this->main->lang->output($lang,"TIME_SECOND".($years != 1 ? "S" : ""),array())." ";
  }
  return $str;
 }
 
 function str2time($duration,$from = false) {
  $str="";
  $dur=0;
  $mult=1;
  $duration=str_replace(" ","",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_YEARS'])."#i","y",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_YEAR'])."#i","y",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_MONTH'])."#i","M",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_MONTHS'])."#i","M",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_DAYS'])."#i","d",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_DAY'])."#i","d",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_HOURS'])."#i","h",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_HOUR'])."#i","h",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_MINUTES'])."#i","m",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_MINUTE'])."#i","m",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_SECONDS'])."#i","s",$duration);
  $duration=preg_replace("#".strtolower($this->main->lang->lang[LANG_COM]['TIME_SECOND'])."#i","s",$duration);
  if($from && $from['lang'] != LANG_COM) {
   $duration=preg_replace("#(".strtolower($this->main->lang->lang[$from['lang']]['TIME_YEARS'])."|".strtolower($this->main->lang->lang[$from['lang']]['TIME_YEAR']).")#i","y",$duration);
   $duration=preg_replace("#(".strtolower($this->main->lang->lang[$from['lang']]['TIME_MONTHS'])."|".strtolower($this->main->lang->lang[$from['lang']]['TIME_MONTH']).")#i","M",$duration);
   $duration=preg_replace("#(".strtolower($this->main->lang->lang[$from['lang']]['TIME_DAYS'])."|".strtolower($this->main->lang->lang[$from['lang']]['TIME_DAY']).")#i","d",$duration);
   $duration=preg_replace("#(".strtolower($this->main->lang->lang[$from['lang']]['TIME_HOURS'])."|".strtolower($this->main->lang->lang[$from['lang']]['TIME_HOUR']).")#i","h",$duration);
   $duration=preg_replace("#(".strtolower($this->main->lang->lang[$from['lang']]['TIME_MINUTES'])."|".strtolower($this->main->lang->lang[$from['lang']]['TIME_MINUTE']).")#i","m",$duration);
   $duration=preg_replace("#(".strtolower($this->main->lang->lang[$from['lang']]['TIME_SECONDS'])."|".strtolower($this->main->lang->lang[$from['lang']]['TIME_SECOND']).")#i","s",$duration);
  }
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
     case "*":
      $mult=0;
      break;
     default:
      if($from) $this->notice($from,$this->output($from['lang'],"TIMEBAN_DURATION",$duration));
      return false;
      break;
    }
    $dur=$dur+($str*$mult);
    $str="";
   }
  }
  $dur=$dur+$str;
  return $dur;
 }
 
 function getaccess(&$user,$chan,$override = true) {
  if(is_array($user)) {
   if($user['nick']) {
    if($user['auth'] && $userid = $this->main->user_name[strtolower($user['auth'])]) {
     $user = &$this->main->user[$userid];
    } else {
     return 0;
    }
   } else {
    $userid=$user['id'];
   }
  } else {
   if($userid = $this->main->user_name[strtolower($user)]) {
    $user = &$this->main->user[$userid];
   } else {
    return 0;
   }
  }
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if($chanuserid = $this->main->chanuser_fast[$chanid.'-'.$userid]) {
   $chanuser = &$this->main->chanuser[$chanuserid];
   $access = $chanuser['access'];
  }
  if($user['god'] == 1 && $user['access'] > $access && $channel['nogaccess'] != 1 && $override) {
   $access = $user['access'];
  }
  return (is_numeric($access) ? $access : 0);
 }
 
 function is_god(&$user,$chan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if($user['god'] == 1 && $channel['nogaccess'] != 1) {
   return true;
  } else {
   return false;
  }
 }
 
 function save_preg($mask,$star=true) {
  $mask = str_replace("^","\\^",$mask);
  $mask = str_replace("\$","\\\$",$mask);
  $mask = str_replace(".","\\.",$mask);
  $mask = str_replace("[","\\[",$mask);
  $mask = str_replace("]","\\]",$mask);
  $mask = str_replace("|","\\|",$mask);
  $mask = str_replace("(","\\(",$mask);
  $mask = str_replace(")","\\)",$mask);
  $mask = str_replace("?","\\?",$mask);
  if($star) {
   $mask = str_replace("*","(.*)",$mask);
  } else {
   $mask = str_replace("*","\\*",$mask);
  }
  $mask = str_replace("+","\\+",$mask);
  $mask = str_replace("\{","\\\{",$mask);
  $mask = str_replace("\}","\\\}",$mask);
  return $mask;
 }
 
 function getmatching($mask,$chan = false) {
  $mask = $this->save_preg($mask);
  if(is_array($chan)) {
   $match=array();
   foreach ($chan as $id => &$user) {
    if(preg_match("#^".$mask."\$#i",$user['nick']."!".$user['ident']."@".$user['host'])) {
     $match[strtolower($user['nick'])] = &$chan['id'];
    }
   }
  } else {
   $match=array();
   foreach ($this->main->cache['users'] as $nick => &$user) {
    if(preg_match("#^".$mask."\$#i",$user['nick']."!".$user['ident']."@".$user['host']) && (!$chan || $this->main->cache['users'][$nick]['channel'][strtolower($chan)])) {
     $match[$nick] = $this->main->cache['users'][$nick];
    }
   }
  }
  return $match;
 }
 
 function irc_join($from,$chan) {
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $usernode=&$this->main->cache['users'][strtolower($from['nick'])];
  $channode=&$this->main->cache['channel'][strtolower($chan)];
  $hostmask=$from['nick']."!".$from['ident']."@".$from['host'];
  $userid=0;
  foreach ($this->main->glines as $mask => &$gline) {
   $preg_mask = $this->save_preg($mask);
   if(preg_match("#^".$preg_mask."\$#i",$hostmask)) {
    $this->main->send("MODE ".$chan." +b ".$mask);
    $this->main->send("KICK ".$chan." ".$from['nick']." :G-Lined: ".$gline['reason']);
    return false;
   }
  }
  foreach ($this->main->bans_chan[strtolower($chan)] as $mask => &$ban) {
   $preg_mask = $this->save_preg($mask);
   if(preg_match("#^".$preg_mask."\$#i",$hostmask)) {
    $this->main->send("MODE ".$chan." +b ".$mask);
    $this->main->send("KICK ".$chan." ".$from['nick']." :(".$ban['uname'].") ".$ban['reason']);
    return false;
   }
  }
  if(count($channode['users']) > $channel['maxusers']) {
   $channel['maxusers'] = count($this->main->cache['channel'][strtolower($chan)]['users']);
   $channel['update'] = true;
  }
  if($this->invites[strtolower($chan)][strtolower($from['nick'])]) {
   unset($this->invites[strtolower($chan)][strtolower($from['nick'])]);
  }
  $greeting = $channel['text1'];
  if($usernode['auth']) {
   $userid = $this->main->user_name[strtolower($usernode['auth'])];
   $user = &$this->main->user[$userid];
   $chanuserid = $this->main->chanuser_fast[$chanid.'-'.$userid];
   if($chanuserid) {
    $chanuser = &$this->main->chanuser[$chanuserid];
   } else {
    $chanuser = false;
   }
   if($channel['text2'] != "") {
    $greeting = $channel['text2'];
   }
   if($chanuser && $chanuser['suspended'] == 1) {
    $access = 0;
   } else {
    $access = $chanuser['access'];
   }
  } else {
   $user=false;
   $chanuser=false;
   $access = 0;
  }
  if($greeting != "") {
   $greeting = urldecode($greeting);
   $greeting = str_replace("\$A",$access,$greeting);
   $greeting = str_replace("\$B",$this->main->cache['botnick'],$greeting);
   $greeting = str_replace("\$D",strftime("d.%m.%Y"),$greeting);
   $greeting = str_replace("\$N",$from['nick'],$greeting);
   $greeting = str_replace("\$H",$from['ident']."@".$from['host'],$greeting);
   $greeting = str_replace("\$U",$usernode['auth'],$greeting);
   $greeting = str_replace("\$T",strftime("%H:%M:%S"),$greeting);
   $this->main->send("NOTICE ".$from['nick']." :[".$chan."] ".$greeting);
  }
  if($channel['dynlimit'] > 0 && !$channel['dynlimit_active']) {
   $channel['dynlimit_active'] = true;
   timer(30,array(&$this,"timer_dynlimit"),array(&$channel));
  }
  if(!$chanuser || $chanuser['noautoop'] != 1) {
   if($access >= $channel['getop']) {
    if(VOICEANDOP) $this->main->send("MODE ".$chan." +ov ".$from['nick']." ".$from['nick']);
    else $this->main->send("MODE ".$chan." +o ".$from['nick']);
   } elseif($access >= $channel['getvoice']) {
    $this->main->send("MODE ".$chan." +v ".$from['nick']);
   }
  }
  if($chanuser) {
   if($access >= $channel['infoline'] && $chanuser['text'] != "") {
    if((time() - $chanuser['seen']) > 10 && !$chanuser['onchan']) {
     $infoline = urldecode($chanuser['text']);
     $infoline = str_replace("\$A",$access,$infoline);
     $infoline = str_replace("\$B",$this->main->cache['botnick'],$infoline);
     $infoline = str_replace("\$D",strftime("d.%m.%Y"),$infoline);
     $infoline = str_replace("\$N",$from['nick'],$infoline);
     $infoline = str_replace("\$H",$from['ident']."@".$from['host'],$infoline);
     $infoline = str_replace("\$U",$usernode['auth'],$infoline);
     $infoline = str_replace("\$T",strftime("%H:%M:%S"),$infoline);
     $this->main->send("PRIVMSG ".$chan." :".$from['nick'].": ".$infoline);
    }
   }
   $chanuser['onchan']=true;
  } else {
   $channel['lastvisit'] = time();
   $channel['update'] = true;
  }
  if(!$usernode['autoinvited'] && $userid) {
   $usernode['autoinvited']=true;
   foreach($this->main->chanuser as $cuid => &$cuser) {
    if($cuser['uid'] == $userid && $cuser['invite'] && $cuser['access'] >= $this->main->channel[$cuser['cid']]['getinvite'] && !$usernode['channel'][strtolower($cuser['cname'])]) {
     $this->main->send("INVITE ".$from['nick']." ".$cuser['cname']);
    }
   }
   unset($cuser);
  }
  if($this->rename == $from['nick']) {
   $this->rename = null;
   $exp=explode(".",$from['host']);
   if(count($exp) == 3) {
    $newauth=$exp[0];
    $this->main->checkuser($newauth,array(&$this,"irc_rename"),array($usernode['auth']),true);
   }
  }
 }
 
 function irc_rename($oldauth,$newauth = false) {
  if($newauth && is_string($newauth)) {
   $this->rename_user($oldauth,$newauth);
  }
 }
 
 function timer_dynlimit(&$channel) {
  if($channel['dynlimit'] == 0) return false;
  $channode=&$this->main->cache['channel'][strtolower($channel['name'])];
  $channel['dynlimit_active']=false;
  $this->main->send("MODE ".$channel['name']." +l ".(count($channode['users'])+$channel['dynlimit']));
 }
 
 function irc_quit($from,$reason) {
  $usernode=&$this->main->cache['users'][strtolower($from['nick'])];
  if($usernode['auth']) {
   $userid = $this->main->user_name[strtolower($usernode['auth'])];
   $user = &$this->main->user[$userid];
   if($user) {
    foreach ($usernode['channel'] as $chan => $access) {
     $channode=&$this->main->cache['channel'][$chan];
     $chanid=$this->main->channel_name[$chan];
     $chanuserid = $this->main->chanuser_fast[$chanid.'-'.$userid];
     if($chanuserid) {
      $chanuser = &$this->main->chanuser[$chanuserid];
      $useronchan = false;
      foreach ($channode['users'] as $tnick => $access) {
       if($tnick != strtolower($from['nick']) && strtolower($this->main->cache['users'][$tnick]['auth']) == strtolower($user['user'])) {
        $useronchan = true;
       }
      }
      if(!$useronchan) {
       $chanuser['onchan'] = false;
       $chanuser['seen'] = time();
       $chanuser['update'] = true;
      }
     }
    }
   }
   if($reason == "Registered") {
    $this->rename = $from['nick'];
   }
  }
 }
 
 function irc_part($from,$chan,$reason) {
  $usernode=&$this->main->cache['users'][strtolower($from['nick'])];
  if($usernode['auth']) {
   $userid = $this->main->user_name[strtolower($usernode['auth'])];
   $user = &$this->main->user[$userid];
   $channode=&$this->main->cache['channel'][strtolower($chan)];
   $chanid=$this->main->channel_name[strtolower($chan)];
   $chanuserid = $this->main->chanuser_fast[$chanid.'-'.$userid];
   if($chanuserid) {
    $chanuser = &$this->main->chanuser[$chanuserid];
    $useronchan = false;
    foreach ($channode['users'] as $tnick => $access) {
     if($tnick != strtolower($from['nick']) && strtolower($this->main->cache['users'][$tnick]['auth']) == strtolower($user['user'])) {
      $useronchan = true;
     }
    }
    if(!$useronchan) {
     $chanuser['onchan'] = false;
     $chanuser['seen'] = time();
     $chanuser['update'] = true;
    }
   }
  }
 }
 
 function irc_kick($from,$chan,$target,$reason) {
  //First we do the "part" of $target
  $usernode=&$this->main->cache['users'][strtolower($target)];
  if($usernode['auth']) {
   $userid = $this->main->user_name[strtolower($usernode['auth'])];
   $user = &$this->main->user[$userid];
   $channode=&$this->main->cache['channel'][strtolower($chan)];
   $chanid=$this->main->channel_name[strtolower($chan)];
   $chanuserid = $this->main->chanuser_fast[$chanid.'-'.$userid];
   if($chanuserid) {
    $chanuser = &$this->main->chanuser[$chanuserid];
    $useronchan = false;
    foreach ($channode['users'] as $tnick => $access) {
     if($tnick != strtolower($target) && strtolower($this->main->cache['users'][$tnick]['auth']) == strtolower($user['user'])) {
      $useronchan = true;
     }
    }
    if(!$useronchan) {
     $chanuser['onchan'] = false;
     $chanuser['seen'] = time();
     $chanuser['update'] = true;
    }
   }
   $uaccess = $this->getaccess($usernode['auth'],$chan);
  } else {
   $uaccess = 0;
  }
  unset($usernode);
  $this->main->getauth($target,array(&$this,"irc_kick_b"),array($from,$chan,$target,$uaccess));
 }
 
 function irc_kick_b($from,$chan,$target,$uaccess) {
  $usernode=&$this->main->cache['users'][strtolower($from['nick'])];
  $from['lang']=LANG_COM;
  $user=array();
  if($usernode['auth']) {
   $access = $this->getaccess($usernode['auth'],$chan);
   if($userid = $this->main->user_name[strtolower($usernode['auth'])]) {
    $user = &$this->main->user[$userid];
    $from['lang']=$user['lang'];
    if(!$this->main->lang->lang[$from['lang']]) {
     $from['lang'] = LANG_COM; //If the other language isn't existing ;)
    }
   }
  } else {
   $access = 0;
  }
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  switch ($channel['protect']) {
   case "0":
    $needaccess = $uaccess + 1;
    break;
   case "1":
    if($uaccess>0) {
     $needaccess = $uaccess + 1;
    } else {
     $needaccess = 0;
    }
    break;
   case "2":
    $needaccess = $uaccess;
    break;
   case "3":
    $needaccess = 0;
  }
  if($access < $needaccess && !$this->is_god($user,$chan) && !$this->modek['auth'][strtolower($usernode['auth'])] && !$this->modek['nick'][strtolower($from['nick'])]) {
   $this->main->send("KICK ".$chan." ".$from['nick']." :".$this->output($from['lang'],"USER_PROTECTED"));
   return false;
  }
 }
 
 function irc_topic($from,$chan,$topic) {
  $oldtopic=$this->main->cache['channel'][strtolower($chan)]['topic'];
  $this->main->getauth($from['nick'],array(&$this,"irc_topic_b"),array($from,$chan,$topic,$oldtopic));
 }
 
 function irc_topic_b($from,$chan,$topic,$oldtopic) {
  $usernode=&$this->main->cache['users'][strtolower($from['nick'])];
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  $from['lang']=LANG_COM;
  if($usernode['auth']) {
   $access = $this->getaccess($usernode['auth'],$chan);
   if($userid = $this->main->user_name[strtolower($user)]) {
    $user = &$this->main->user[$userid];
    $from['lang']=$user['lang'];
    if(!$this->main->lang->lang[$from['lang']]) {
     $from['lang'] = LANG_COM; //If the other language isn't existing ;)
    }
   }
  } else {
   $access = 0;
  }
  if($access < $channel['changetopic'] && strtolower($from['nick']) != "chanserv") {
   $this->main->send("TOPIC ".$chan." :".$oldtopic);
   $this->notice($from,$this->output($from['lang'],"IRC_TOPIC_ACCESS",$chan));
  } else if($access >= $channel['topicsnarf']) {
   $channel['text4']=urlencode($topic);
  }
 }
 
 function irc_mode($from,$chan,$modes) {
  if($this->modek['nick'][strtolower($from['nick'])]) return false;
  if(strtolower($this->main->cache['botnick']) == strtolower($from['nick'])) return false;
  if(!$from['user']) return false;
  $exp=explode(" ",$modes);
  $refresh=false;
  for($i=1;$i<strlen($exp[0]);$i++) {
   if($exp[0][$i] == "o" || $exp[0][$i] == "v" || $exp[0][$i] == "b") $refresh=true;
  }
  if($refresh) {
   $this->main->recheckall($chan,array(&$this,"irc_mode_b"),array($from,$chan,$modes));
  } else {
   $this->main->getauth($from['nick'],array(&$this,"irc_mode_b"),array($from,$chan,$modes));
  }
 }
 
 function irc_mode_b($from,$chan,$modes) {
  $usernode=&$this->main->cache['users'][strtolower($from['nick'])];
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if($this->modek['auth'][strtolower($usernode['auth'])]) return false;
  $access=$this->getaccess($usernode['auth'],$chan);
  $from['lang']=LANG_COM;
  if($userid = $this->main->user_name[strtolower($usernode['auth'])] && $this->main->user[$userid]['lang']) {
   $from['lang'] = $this->main->user[$userid]['lang'];
  }
  $exp=explode(" ",$modes);
  $reply=array();
  $modech=array();
  $modelock=$this->parse_modelock($channel['modes']);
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
     $user=$exp[$paramcount];
     if(strtolower($user) == strtolower($this->main->cache['botnick'])) break;
     $cusernode=&$this->main->cache['users'][strtolower($user)];
     $uaccess=$this->getaccess($cusernode['auth'],$chan);
     if($access >= $channel['canop']) {
      if(!$add) {
       //check Protect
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
       if($access < $needaccess) {
        $entry['mode']="+o";
        $entry['param']=$user;
        $modech[]=$entry;
        if(!$reply['deop']) {
         $reply['deop']=true;
         $entry['mode']="-o";
         $entry['param']=$from['nick'];
         $modech[]=$entry;
        }
        $this->notice($from,$this->output($from['lang'],"USER_NICK_PROTECTED",$user));
       }
      }
     } else {
      if($add && $uaccess < $channel['getop']) {
       $entry['mode']="-o";
       $entry['param']=$user;
       $modech[]=$entry;
      } elseif(!$add) {
       $entry['mode']="+o";
       $entry['param']=$user;
       $modech[]=$entry;
      }
      if(!$reply['deop']) {
       $reply['deop']=true;
       $entry['mode']="-o";
       $entry['param']=$from['nick'];
       $modech[]=$entry;
      }
      if(!$reply['access_o']) {
       $reply['access_o']=true;
       $this->notice($from,$this->output($from['lang'],"MODE_ACCESS_O",$chan));
      }
     }
     break;
    case "v":
     $paramcount++;
     $user=$exp[$paramcount];
     if(strtolower($user) == strtolower($this->main->cache['botnick'])) break;
     $cusernode=&$this->main->cache['users'][strtolower($user)];
     $uaccess=$this->getaccess($cusernode['auth'],$chan);
     if($access >= $channel['canvoice']) {
      if(!$add) {
       //check Protect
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
       if($access < $needaccess) {
        $entry['mode']="+v";
        $entry['param']=$user;
        $modech[]=$entry;
        if(!$reply['deop']) {
         $reply['deop']=true;
         $entry['mode']="-o";
         $entry['param']=$from['nick'];
         $modech[]=$entry;
        }
        $this->notice($from,$this->output($from['lang'],"USER_NICK_PROTECTED",$user));
       }
      }
     } else {
      if($add && $uaccess < $channel['getvoice']) {
       $entry['mode']="-v";
       $entry['param']=$user;
       $modech[]=$entry;
      } elseif(!$add) {
       $entry['mode']="+v";
       $entry['param']=$user;
       $modech[]=$entry;
      }
      if(!$reply['deop']) {
       $reply['deop']=true;
       $entry['mode']="-o";
       $entry['param']=$from['nick'];
       $modech[]=$entry;
      }
      if(!$reply['access_v']) {
       $reply['access_v']=true;
       $this->notice($from,$this->output($from['lang'],"MODE_ACCESS_V",$chan));
      }
     }
     break;
    case "k":
    case "l":
     if($add && $modelock[$exp[0][$i]] && !$modelock[$exp[0][$i]]['value']) {
      $paramcount++;
      $val=$exp[$paramcount];
      if(!$reply['modelock']) {
       $this->notice($from,$this->output($from['lang'],"MODELOCK_MATCH",$channel['modes'],$chan));
       $reply['modelock']=true;
      }
      $entry['mode']="-".$exp[0][$i];
      $entry['param']=$val;
      $modech[]=$entry;
     } elseif(!$add && $modelock[$exp[0][$i]] && $modelock[$exp[0][$i]]['value']) {
      $paramcount++;
      $val=$exp[$paramcount];
      if(!$reply['modelock']) {
       $this->notice($from,$this->output($from['lang'],"MODELOCK_MATCH",$channel['modes'],$chan));
       $reply['modelock']=true;
      }
      $entry['mode']="+".$exp[0][$i];
      $entry['param']=$modelock[$exp[0][$i]]['value'];
      $modech[]=$entry;
     }
     break;
    default:
     if(($add && $modelock[$exp[0][$i]] && !$modelock[$exp[0][$i]]['value']) || (!$add && $modelock[$exp[0][$i]] && $modelock[$exp[0][$i]]['value'])) {
      if(!$reply['modelock']) {
       $this->notice($from,$this->output($from['lang'],"MODELOCK_MATCH",$channel['modes'],$chan));
       $reply['modelock']=true;
      }
      $entry['mode']=($add ? "-" : "+").$exp[0][$i];
      $entry['param']=false;
      $modech[]=$entry;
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
   if($change['param']) $modestr.=" ".$change['param'];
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
 }
 
 function irc_notice($from,$target,$text) {
  if($this->chanservsync[strtolower($from['nick'])]) {
   $this->recv_chanservsync($from,$target,$text,$this->chanservsync[strtolower($from['nick'])]);
  } else if($target[0] == "#") {
   $from['user'] = &$this->main->cache['users'][strtolower($from['nick'])];
   $from['lang']=LANG_COM;
   if(!$from['user']['auth'] && $from['auth']) $from['user']['auth'] = $from['auth'];
   $access=$this->getaccess($from['user']['auth'],$chan);
   $chanid=$this->main->channel_name[strtolower($chan)];
   $channel=&$this->main->channel[$chanid];
   if($access < $channel['notice']) {
    $reaction=$channel['noticeresult'];
    switch ($reaction) {
     case 0:
      $this->main->send("KICK ".$chan." ".$from['nick']." :disallowed channel notice");
      break;
     case 1:
      $this->main->send("MODE ".$chan." +b *!*@".$from['host']);
      $this->main->send("KICK ".$chan." ".$from['nick']." :disallowed channel notice");
      break;
     case 2:
      spamserv_timeban($from['nick'],$chan,300,"disallowed channel notice",false);
      break;
     case 3:
      spamserv_timeban($from['nick'],$chan,3600,"disallowed channel notice",false);
      break;
    }
   }
  }
 }
 
 function irc_chan_ctcp($from,$target,$text) {
  $from['user'] = &$this->main->cache['users'][strtolower($from['nick'])];
  $from['lang']=LANG_COM;
  if(!$from['user']['auth'] && $from['auth']) $from['user']['auth'] = $from['auth'];
  $access=$this->getaccess($from['user']['auth'],$chan);
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if($access < $channel['ctcp']) {
   $reaction=$channel['ctcpresult'];
   switch ($reaction) {
    case 0:
     $this->main->send("KICK ".$chan." ".$from['nick']." :disallowed channel ctcp");
     break;
    case 1:
     $this->main->send("MODE ".$chan." +b *!*@".$from['host']);
     $this->main->send("KICK ".$chan." ".$from['nick']." :disallowed channel ctcp");
     break;
    case 2:
     spamserv_timeban($from['nick'],$chan,300,"disallowed channel ctcp",false);
     break;
    case 3:
     spamserv_timeban($from['nick'],$chan,3600,"disallowed channel ctcp,",false);
     break;
   }
  }
 }
 
 function irc_privmsg($from,$target,$text,$spamserv = false) {
  if($text[0] == "\001") {
   $text=substr($text,1);
   if($text[strlen($text)-1] == "\001") $text=substr($text,0,-1);
   $exp=explode(" ",$text,2);
   if($target[0] == "#") {
    if($spamserv) return false;
    //CHANNEL CTCP
    if(strtoupper($exp[0]) != "ACTION") { //We'll allow /me's
     $this->main->getauth($from['nick'],array(&$this,"irc_chan_ctcp"),array($from,$target,$text));
    }
   } else {
    //PRIVATE CTCP
    switch (strtoupper($exp[0])) {
     case "VERSION":
      if($spamserv) {
       $this->notice($from,"\001VERSION NeonServ SpamServ Module v".VERSION." by pk910\001");
      } else {
       $this->notice($from,"\001VERSION NeonServ v".VERSION." by pk910  (it's NOT a mIRC Bot - they SUCK!!!)\001");
      }
      break;
     case "FINGER":
      $this->notice($from,"\001FINGER NeonServ v".VERSION." PHP based IRC Bot by pk910 (".($this->main->stats['code']+$this->main->stats['code2'])." lines PHP code)");
      break;
     case "TIME":
      $this->notice($from,"\001TIME ".date('r')."\001");
      break;
     case "PING":
      $this->notice($from,"\001PING ".$exp[1]."\001");
      break;
    }
   }
  } else if($target[0] == "#") {
   if($spamserv) return false;
   $chanid=$this->main->channel_name[strtolower($target)];
   $channel=&$this->main->channel[$chanid];
   $chan=$target;
   if($this->main->channel[$chanid]['botnet']) {
    $hash=substr(md5($text),0,5);
    $botnet=&$this->main->cache['channel'][strtolower($chan)]['botnet'];
    if($botnet[strtolower($hash)] && $botnet[strtolower($hash)]['valid'] > time()) {
     if($botnet[strtolower($hash)]['marked']) {
      $this->main->send("KICK ".$chan." ".$from['nick']." :botnet detected.");
      return false;
     } else if($botnet[strtolower($hash)]['count'] > 5 && count($botnet[strtolower($hash)]['user']) > 2) {
      foreach($botnet[strtolower($hash)]['user'] as $nick => $t) {
       $this->main->send("KICK ".$chan." ".$nick." :botnet detected.");
      }
      $this->main->send("KICK ".$chan." ".$from['nick']." :botnet detected.");
      unset($botnet[strtolower($hash)]['user'],$botnet[strtolower($hash)]['count']);
      $botnet[strtolower($hash)]['marked']=true;
      $botnet[strtolower($hash)]['valid']=time()+2;
      return false;
     } else {
      $botnet[strtolower($hash)]['count']++;
      $botnet[strtolower($hash)]['user'][strtolower($from['nick'])]=true;
      $botnet[strtolower($hash)]['valid']=time()+2;
     }
    } else {
     $botnet[strtolower($hash)]=array();
     $botnet[strtolower($hash)]['count']=1;
     $botnet[strtolower($hash)]['user'][strtolower($from['nick'])]=true;
     $botnet[strtolower($hash)]['valid']=time()+2;
    }
    unset($botnet);
   }
   if(MOD_SPAMSERV && $this->main->channel[$chanid]['spamserv']) {
    $usernode=&$this->main->cache['channel'][strtolower($chan)]['users'][strtolower($from['nick'])];
    if(($channel['scanops'] == 0 && $usernode['o']) || ($channel['scanvoice'] == 0 && $usernode['v'])) {
    } else {
     if($channel['scanflood']) {
      $usernode['floodscan'][]=time();
      $floodsettings=explode(':',$channel['floodsensitive']);
      foreach($usernode['floodscan'] as $i => $time) {
       if(time() - $time > $floodsettings[1]) unset($usernode['floodscan'][$i]);
      }
     }
     if($channel['scanspam']) {
      $hash=substr(md5($text),0,5);
      if($usernode['hash'] == $hash) {
       $usernode['spamcount']++;
      } else {
       $usernode['hash'] = $hash;
       $usernode['spamcount']=1;
      }
     }
     if($channel['scanflood'] && count($usernode['floodscan']) >= $floodsettings[0]) {
      $this->main->getauth($from['nick'],array(&$this,"spamserv_flood"),array($from,$chan,(count($usernode['floodscan']) == $floodsettings[0] ? true : false)));
     } else if($channel['scanspam'] && $usernode['spamcount'] >= ($channel['spam_retype'] + 2)) {
      $this->main->getauth($from['nick'],array(&$this,"spamserv_spam"),array($from,$chan,($usernode['spamcount'] == ($channel['spam_retype'] + 2) ? true : false)));
     }
    }
   }
   if($chanid) {
    $trigger=($this->main->channel[$chanid]['trigger'] ? $this->main->channel[$chanid]['trigger'] : $this->main->settings['trigger']);
    $ss_trigger=($this->main->channel[$chanid]['spamservtrigger'] ? $this->main->channel[$chanid]['spamservtrigger'] : $this->main->settings['spamserv']['trigger']);
   } else {
    $trigger=$this->main->settings['trigger'];
    $ss_trigger=$this->main->settings['spamserv']['trigger'];
   }
   if(strtolower(substr($text,0,strlen($trigger))) == strtolower($trigger)) {
    $cmd=substr($text,strlen($trigger));
    $this->main->getauth($from['nick'],array(&$this,"call_cmd"),array($from,$target,$cmd));
   } else if(MOD_SPAMSERV && $this->main->channel[$chanid]['spamserv'] == "1" && strtolower(substr($text,0,strlen($ss_trigger))) == strtolower($ss_trigger)) {
    $cmd=substr($text,strlen($ss_trigger));
    $this->main->getauth($from['nick'],array(&$this,"call_cmd"),array($from,$target,$cmd,true));
   }
  } else {
   $this->call_cmd($from,$target,$text,$spamserv);
  }
 }
 
 function register_cmd($procname,$function,$params,$privs) {
  if(!is_array($function)) {
   $function=array(&$this,$function);
  }
  if(!is_array($params)) {
    $params=explode(" ",$params);
  }
  $entry['proc']=$procname;
  $entry['func']=$function;
  $entry['params']=$params;
  $entry['privs']=$privs;
  $this->commands[strtolower($procname)]=$entry;
 }
 
 function call_cmd($from, $chan, $cmd, $spamserv = false) {
  {$_DEFINE PARAMCOUNT "if(count($args) < $1) { $this->notice($from,$this->output($from["lang"],"LESS_PARAMCOUNT",$com)); return false; }"}
  {$_DEFINE VALIDCHAN "if(!($chanid = $this->main->channel_name[strtolower($chan)]) || ($this->main->channel[$chanid]["disabled"] == 1)) { $this->notice($from,$this->output($from["lang"],"CMD_CHANNEL",$com)); return false; }"}
  {$_DEFINE NEEDPRIV "if(!$ownprivs && !$from["account"][$1]) { $this->notice($from,$this->output($from["lang"],"CMD_PRIVILEGED",$com)); return false; }"}
  {$_DEFINE ACCOUNT "if(!$from["user"]["auth"]) { $this->notice($from,$this->output($from["lang"],"CMD_AUTH",$com)); return false; }"}
  $from['user'] = &$this->main->cache['users'][strtolower($from['nick'])];
  $from['lang']=LANG_COM;
  if(!$from['user']['auth'] && $from['auth']) $from['user']['auth'] = $from['auth'];
  if($from['user']['auth']) {
   $userid = $this->main->user_name[strtolower($from['user']['auth'])];
   if($userid) {
    $from['account'] = &$this->main->user[$userid];
    if($from['account']['lang']) {
     $from['lang'] = &$from['account']['lang'];
     if(!$this->main->lang->lang[$from['lang']]) {
      $from['lang'] = LANG_COM; //If the other language doesn't exist ;)
     }
    }
   }
  }
  if($spamserv) {
   $from['use_spamserv']=true;
  }
  $trigger_chan=$chan;
  $exp=explode(" ",$cmd);
  $funcmd=false;
  if($exp[0][0] == "#") {
   $c=1;
   $a=2;
   $chan=$exp[0];
  } elseif($exp[1][0] == "#") {
   $c=0;
   $a=2;
   $chan=$exp[1];
  } else {
   $c=0;
   $a=1;
   $funcmd=true;
   if($chan[0] != "#") {
    $chan=false;
    $funcmd=false;
   }
  }
  $com = $exp[$c];
  $args = array_slice($exp,$a,count($exp));
  if($command = $this->main->commands[strtolower(($spamserv ? "spamserv:" : "").$com)]) {
   if(!$spamserv) {
    if(strtolower(substr($command['com'],0,9)) == "spamserv:") {
     return false;
    }
   }
   $access=$this->getaccess($from['account'],$chan);
   if($trigger_chan[0] == "#" && ($chanid = $this->main->channel_name[strtolower($trigger_chan)]) && ($this->main->channel[$chanid]["disabled"] == 0)) {
    $channel=&$this->main->channel[$chanid];
    if($channel['pubcmd'] > $access && !$this->is_god($from['accout'],$chan)) {
     $this->notice($from,$this->output($from['lang'],"PUBCMD",$trigger_chan));
     return false;
    }
    unset($channel);
   }
   if($command['args'] != "") {
    $myargs=$command['args'];
    for($i=1;$i<10;$i++) {
     $myargs=str_replace("\$".$i."-",implode(" ",array_slice($exp,$i-1,count($exp))),$myargs);
     $myargs=str_replace("\$".$i,$args[$i-1],$myargs);
    }
    $myargs=str_replace("\$c",$chan,$myargs);
    $myargs=str_replace("\$n",$from['nick'],$myargs);
    $args = explode(" ",$myargs);
   }
   if($command['flags'] != "") {
    $exp=explode(" ",$command['flags']);
    for($i=0;$i<count($exp);$i++) {
     $expb=explode("=",$exp[$i],2);
     switch (strtolower($expb[0])) {
      case "-priv":
       {$_NEEDPRIV $expb[1]}
       break;
      case "-params":
       {$_PARAMCOUNT $expb[1]}
       break;
      case "-chan":
       {$_VALIDCHAN}
       break;
     }
    }
    $ownprivs=true;
   }
   $myargs=implode(" ",$args);
   $from['fullcmd']=strtoupper($com)." ".$myargs;
   $this->main->stats['trigger'][$command['proc']]++;
   if($command['proc'] == "cs:multi") {
    $scom=$com;
    $com=$com." ".$args[0];
    if($args[0]) {
     if($command = $this->main->commands[strtolower(($spamserv ? "spamserv:" : "").$com)]) {
      if(!$spamserv) {
       if(strtolower(substr($command['com'],0,9)) == "spamserv:") {
        return false;
       }
      }
      $args=array_slice($args,1,count($args));
      if($command['args'] != "") {
       $myargs=$command['args'];
       for($i=1;$i<10;$i++) {
        $myargs=str_replace("\$".$i."-",implode(" ",array_slice($exp,$i-1,count($exp))),$myargs);
        $myargs=str_replace("\$".$i,$args[$i-1],$myargs);
       }
       $myargs=str_replace("\$c",$chan,$myargs);
       $myargs=str_replace("\$n",$from['nick'],$myargs);
       $args = explode(" ",$myargs);
      }
      if($command['flags'] != "") {
       $ownprivs=true;
       $exp=explode(" ",$command['flags']);
       for($i=0;$i<count($exp);$i++) {
        $expb=explode("=",$exp[$i],2);
        switch (strtolower($expb[0])) {
         case "-priv":
          {$_NEEDPRIV $expb[1]}
          break;
         case "-params":
          {$_PARAMCOUNT $expb[1]}
          break;
         case "-chan":
          {$_VALIDCHAN}
          break;
        }
        $ownprivs=true;
       }
      }
      $myargs=implode(" ",$args);
      $from['fullcmd']=strtoupper($com)." ".$myargs;
      $this->main->stats['trigger'][$command['proc']]++;
     } else {
      return 0;
     }
    } else {
     $list=array();
     foreach($this->main->commands as $command => $array) {
      $exp=explode(" ",$command);
      if(count($exp) > 1 && strtolower($exp[0]) == strtolower($scom)) {
       $list[]=$command;
      }
     }
     $list=implode(", ",$list);
     $list=strtoupper($list);
     $this->notice($from,$this->output($from['lang'],"CMD_MULTI",$scom,$list));
     return 0;
    }
   }
   $proc = $this->commands[strtolower($command['proc'])];
   if($proc) {
    if($proc['params'][0] == "%D") {
     $args=array();
     $e=false;
     $str="";
     for($i=0;$i<strlen($myargs);$i++) {
      if($myargs[$i] == "\\" && !$e) {
       $e=true;
      } elseif ($myargs[$i] == " " && !$e) {
       $args[]=$str;
       $str="";
      } else {
       $e=false;
       $str.=$myargs[$i];
      }
     }
     if($str != "") $args[]=$str;
    }
    $params=array();
    $params[]=$from;
    for($i=0;$i<count($proc['params']);$i++) {
     if($proc['params'][$i][0] == "%") {
      $e=explode("|",substr($proc['params'][$i],1),2);
      $p=$e[0];
      if(strtolower($p) == "c") {
       $params[]=$chan;
      } elseif(strtolower($p) == "d") {
       
      } elseif($p[(strlen($p) - 1)] == "-") {
       $all=implode(" ",array_slice($args,($p-1),count($args)));
       $params[]=$all;
      } else {
       $params[]=($args[($p-1)] ? $args[($p-1)] : $e[1]);
      }
     } else {
      $params[]=$proc['params'][$i];
     }
    }
    $privs=explode(" ",$proc['privs']);
    $override=false;
    for($i=0;$i<count($privs);$i++) {
     $priv=explode("=",$privs[$i]);
     switch(strtoupper($priv[0])) {
      case "PARAMCOUNT":
       if(count($args) < $priv[1]) {
        $this->notice($from,$this->output($from["lang"],"LESS_PARAMCOUNT",$com)); 
        return false; 
       }
       break;
      case "VALIDCHAN":
       if(!($chanid = $this->main->channel_name[strtolower($chan)]) || ($this->main->channel[$chanid]["disabled"] == 1)) { 
        $this->notice($from,$this->output($from["lang"],"CMD_CHANNEL",$com)); 
        return false; 
       }
       break;
      case "NEEDPRIV":
       if(!$ownprivs && !$from["account"][$priv[1]]) { 
        $this->notice($from,$this->output($from["lang"],"CMD_PRIVILEGED",$com)); 
        return false; 
       }
       break;
      case "ACCOUNT":
       if(!$from["user"]["auth"]) { 
        $this->notice($from,$this->output($from["lang"],"CMD_AUTH",$com)); 
        return false; 
       }
       break;
      case "REMOTE":
       $override=true;
       break;
      case "NOQUERY":
       if($trigger_chan != $chan) return false;
       break;
     }
    }
    if(!$this->main->cache['channel'][strtolower($chan)]['users'][strtolower($from['nick'])] && $access == 0 && !$this->is_god($from['accout'],$chan) && !$override) {
     $this->notice($from,$this->output($from['lang'],"CMD_NOT_JOINED",$chan));
     return false;
    }
    call_user_func_array($proc['func'],$params);
   }
  } else if($funcmd) {
   $chanid = $this->main->channel_name[strtolower($chan)];
   $channel = &$this->main->channel[$chanid];
   if($channel['toys'] == 0) return false;
   if(!($funcmd = $this->main->funcmd[$from['lang']][strtolower($com)])) {
    if(!($funcmd = $this->main->funcmd[LANG_COM][strtolower($com)])) {
     foreach($this->main->funcmd as $lang => &$funcmds) {
      if($funcmd = $funcmds[strtolower($com)]) break;
     }
     unset($funcmds);
    }
   }
   if($funcmd) {
    $out=$this->parse_funcmd($funcmd['text'],$from,$chan,$args);
    if($channel['toys'] == 1) {
     foreach(explode("\$",$out) as $line) {
      $exp=explode(" ",$line,2);
      if($exp[0] == "ACTION") {
       $out=$exp[1];
      } else {
       $out=implode(" ",$exp);
      }
      $this->notice($from,$out);
     }
    } else {
     foreach(explode("\$",$out) as $line) {
      $exp=explode(" ",$line,2);
      if($exp[0] == "ACTION") {
       $out="\001ACTION ".$exp[1]."\001";
      } else {
       $out=implode(" ",$exp);
      }
      $this->main->send("PRIVMSG ".$chan." :".$out);
     }
    }
   }
  }
 }
 
 function replace_parameters($cmd,$from,$chan,$args) {
  $cmd=str_replace("%n",$from['nick'],$cmd);
  $cmd=str_replace("%c",$chan,$cmd);
  for($i=1;$i<=6;$i++) {
   $all=implode(" ",array_slice($args,($i-1)));
   $cmd=str_replace("%".$i."|n",($args[($i - 1)] ? $args[($i - 1)] : $from['nick']),$cmd);
   $cmd=str_replace("%".$i."-",$all,$cmd);
   $cmd=str_replace("%".$i,$args[($i - 1)],$cmd);
  }
  return $cmd;
 }
 
 function parse_funcmd($cmd,$from,$chan,$topargs,$is_function = false) {
  $special="";
  $open=0;
  for($i=0;$i<strlen($cmd);$i++) {
   if($cmd[$i] == "{") {
    $open++;
   } 
   if($open > 0) {
    $special.=$cmd[$i];
   } else {
    $out.=$cmd[$i];
   }
   if($cmd[$i] == "}") {
    $open--;
    if($open == 0) {
     $special=substr($special,1,strlen($special)-2);
     $out.=$this->parse_funcmd($special,$from,$chan,$topargs,true);
     $special="";
    }
   }
  }
  if($is_function) {
   $exp=array();
   $s=false; $e=false;
   $t="";
   for($i=0;$i<strlen($out);$i++) {
    if($out[$i] == "\\" && !$e) {
     $e=true;
    } elseif($out[$i] == '"' && !$e) {
     if($s) {
      $s=false;
     } else {
      $s=true;
     }
    } elseif($out[$i] == ' ' && !$s && !$e) {
     $exp[]=$t;
     $t="";
    } else {
     $t.=$out[$i];
     $e=false;
    }
   }
   $exp[]=$t;
   if(method_exists(&$this,"funcmd_".$exp[0])) {
    $args=array_slice($exp,1);
    //Very bad work around!
    foreach($args as &$arg) {
     $arg=$this->replace_parameters($arg,$from,$chan,$topargs);
    }
    unset($arg);
    return call_user_func_array(array(&$this, "funcmd_".$exp[0]),$args);
   } else {
    return "?";
   }
  } else {
   $out=$this->replace_parameters($out,$from,$chan,$topargs);
   return $out;
  }
 }
 
 function funcmd_getauth($nick) {
  if($this->main->cache['users'][strtolower($nick)]) {
   $auth = $this->main->cache['users'][strtolower($nick)]['auth'];
  }
  if(!$auth) $auth="0";
  return $auth;
 }
 
 function funcmd_save($chan,$auth,$name,$value) {
  $userid = $this->main->user_name[strtolower($auth)];
  if(!$userid) {
   if($auth == "0") {
    $userid=0;
   }
   if($auth != "*") {
    $userid=$this->create_user($auth);
   }
  }
  if($chan != "0") {
   $chanid=$this->main->channel_name[strtolower($chan)];
  } else {
   $chanid=0;
  }
  $this->main->fundata[$chanid][$userid][strtolower($name)]=array('cid' => $chanid, 'uid' => $userid, 'name' => $name, 'value' => $value, 'update' => true, 'id' => $this->main->fundata[$chanid][$userid][strtolower($name)]['id']);
  return $value;
 }
 
 function funcmd_get($chan,$auth,$name) {
  $userid = $this->main->user_name[strtolower($auth)];
  if(!$userid) {
   $userid=0;
  }
  if($chan != "0") {
   $chanid=$this->main->channel_name[strtolower($chan)];
  } else {
   $chanid=0;
  }
  return $this->main->fundata[$chanid][$userid][strtolower($name)]['value'];
 }
 
 function funcmd_limitchars($text,$chars) {
  for($i=0;$i<strlen($text);$i++) {
   $f=false;
   for($a=0;$a<strlen($chars);$a++) {
    if($chars[$a] == $text[$i]) $f=true;
   }
   if($f) $ret.=$text[$i];
  }
  return $ret;
 }
 
 function funcmd_antimathlag($text) {
  for($i=0;$i<strlen($text);$i++) {
   if($text[$i] == "^") $c++;
   if($c > 4) return "0";
  }
  return $text;
 }
 
 function funcmd_counter($chan,$auth,$name,$incr) {
  $val=$this->funcmd_get($chan,$auth,$name);
  $val=$val + $incr;
  return $this->funcmd_save($chan,$auth,$name,$val);
 }
 
 function funcmd_evil($str) {
  return eval($str);
 }
 
 function funcmd_random_str() {
  $args = func_get_args();
  $rnd=rand(0,(count($args)-1));
  return $args[$rnd];
 }
 
 function funcmd_random_int($min,$max) {
  $rnd=rand($min,$max);
  return $rnd;
 }
 
 function funcmd_random_int_save($min,$max,$chan,$auth,$name) {
  $userid = $this->main->user_name[strtolower($auth)];
  if(!$userid) {
   $userid=0;
  }
  if($chan != "0") {
   $chanid=$this->main->channel_name[strtolower($chan)];
  } else {
   $chanid=0;
  }
  if($this->main->fundata[$chanid][$userid][strtolower($name)]) {
   return $this->main->fundata[$chanid][$userid][strtolower($name)]['value'];
  }
  $value=rand($min,$max);
  $this->funcmd_save($chan,$auth,$name,$value);
  return $value;
 }
 
 function funcmd_hash() {
  return substr(md5(implode(" ",func_get_args())),0,5);
 }
 
 function funcmd_random_str_hash() {
  $all = func_get_args();
  $args=array_slice($all,1);
  if($this->main->fundata[0][0][strtolower('hash_'.$all[0])]) {
   $rnd=$this->main->fundata[0][0][strtolower('hash_'.$all[0])]['value'];
  } else {
   $rnd=rand(0,(count($args)-1));
   $this->main->fundata[0][0][strtolower('hash_'.$all[0])]=array('cid' => 0, 'uid' => 0, 'name' => 'hash_'.$all[0], 'value' => $rnd, 'update' => true, 'id' => $this->main->fundata[0][0][strtolower('hash_'.$all[0])]['id']);
  }
  return $args[$rnd];
 }
 
 
 /*
    TODO: functions
    cs:note
    cs:delnote
    cs:createnote
    cs:staff
    
    cs:nickchange
    
    cs:addfun
    cs:delfun
    cs:showfun
 */
 
 function event($from,$chan,$raw) {
  $entry['uid']=($from['account'] ? $from['account']['id'] : 0);
  $entry['nick']=$from['nick'];
  $chanid=$this->main->channel_name[strtolower($chan)];
  $entry['cid']=$chanid;
  $entry['raw']=$raw;
  $entry['time']=time();
  if(FORCESAVE) {
   $conn = $this->main->connectmysql();
   mysql_query("INSERT INTO ".TABLENAME."events (`uid`,`cid`,`nick`,`raw`,`time`) VALUES ('".$entry['uid']."','".$entry['cid']."','".mysql_real_escape_string($entry['nick'])."','".mysql_real_escape_string($entry['raw'])."',".$entry['time'].")");
   $this->main->disconnectmysql($conn);
  } else {
   $this->main->events[]=$entry;
  }
 }
 
 function parsehelp($file,$lang) {
  $file=file_get_contents($file);
  if(!$file) return false;
  $this->main->help[$lang]=array();
  $file=str_replace("\n","",$file);
  $file=str_replace("\r","",$file);
  $file=str_replace("	"," ",$file);
  $file=str_replace("\");","\")\n",$file);
  $file=str_replace("\";","\"\n",$file);
  $exp=explode("\n",$file);
  for($i=0;$i<count($exp);$i++) {
   $expb=explode('"',$exp[$i],3);
   $name=$expb[1];
   $value=$expb[2];
   while($value[0] == " ") $value=substr($value,1,strlen($value));
   if($value[0] == "(") $value=substr($value,1,-1);
   if($value[0] == "\"") $value=substr($value,1,-1);
   $value=preg_replace("&\"( *),( *)\"&i","\n",$value);
   $value=str_replace("\$u","",$value);
   $value=str_replace("\$b","",$value);
   $value=str_replace("\$C","%BOTNICK",$value);
   $value=str_replace("\$S","%BOTNICK",$value);
   $this->main->help[$lang][strtolower($name)]=$value;
  }
 }
 
 function parse_modelock($modes) {
  $exp=explode(" ",$modes);
  $add=true;
  for($i=0;$i<strlen($exp[0]);$i++) {
   switch ($exp[0][$i]) {
    case "+":
     $add=true;
     break;
    case "-":
     $add=false;
     break;
    case "k":
    case "l":
     $paramcount++;
     $modelock[$exp[0][$i]]['value']=($add ? $exp[$paramcount] : false);
     break;
    default:
     $modelock[$exp[0][$i]]['value']=$add;
   }
  }
  return $modelock;
 }
 
 function spamserv_timeban($nick,$chan,$duration,$reason,$spamserv=true) {
  $user = &$this->main->cache['users'][strtolower($nick)];
  $nick = "*";
  $host = $user['host'];
  $exp[2] = explode(".",$host);
  if(count($exp[2]) == 3 && strlen($exp[2][2]) > 4) {
   $ident = "*";
  } else {
   $matches = $this->getmatching("*!*@".$host,$chan);
   if($matches > 4) {
    $ident = $user['ident'];
    $matches = $this->getmatching("*!".$ident."@".$host,$chan);
   } else {
    $ident = "*";
   }
  }
  $hostmask=$nick."!".$ident."@".$host;
  $matches = $this->getmatching($hostmask,$chan);
  $matchstr="";
  foreach ($matches as $m_nick => &$match) {
   $matchstr.=" ".$match['nick'];
  }
  unset($match);
  $mask = $hostmask;
  $mask = $this->save_preg($mask);
  foreach ($this->main->bans_chan[strtolower($chan)] as $cmask => $ban) {
   if(!$matches && preg_match("#^".$mask."\$#i",$ban['mask'])) {
    if($ban['timer']) {
     kill_timer($ban['timer']);
    }
    unset($this->main->bans[$ban['id']]);
    unset($this->main->bans_chan[strtolower($chan)][$cmask]);
   }
  }
  $entry['chan'] = $chan;
  $entry['uname'] = '*';
  $entry['mask'] = $hostmask;
  $entry['reason'] = $reason;
  $entry['time'] = time();
  $entry['remove'] = ($duration > 0 ? (time()+$duration) : 0);
  $entry['service'] = ($spamserv ? "1" : false);
  $entry['update'] = true;
  if(FORCESAVE) {
   $conn = $this->main->connectmysql();
   mysql_query("INSERT INTO ".TABLENAME."bans (`chan`,`uname`,`mask`,`reason`,`time`,`remove`,`service`) VALUES ('".mysql_real_escape_string($chan)."','".mysql_real_escape_string($from['account']['user'])."','".mysql_real_escape_string($hostmask)."','".mysql_real_escape_string($entry['reason'])."','".$entry['time']."','".$entry['remove']."','".$entry['service']."');");
   $entry['id']=mysql_insert_id();
   $this->main->disconnectmysql($conn);
  } else {
   $md=md5(microtime(true));
   $this->main->bans[]=$md;
   $entry['id']=array_search($md,$this->main->bans);
  }
  if($duration > 0) $entry['timer'] = timer($duration,array(&$this,"timeban_expired"),array($entry['id']));
  $this->main->bans_chan[strtolower($chan)][strtolower($hostmask)] = $entry;
  $this->main->bans[$entry['id']]=&$this->main->bans_chan[strtolower($chan)][strtolower($hostmask)];
  if($spamserv && $this->main->cache['channel'][strtolower($chan)]['users'][strtolower($this->main->cache['spamserv_nick'])]['o']) {
   $this->main->spamserv_send("MODE ".$chan." +b :".$hostmask);
   if($matchstr != "") {
    foreach (explode(" ",$matchstr) as $i => $match) {
     $this->main->spamserv_send("KICK ".$chan." ".$match." :(".$from['nick'].") ".($reason == "" ? "Bye." : $reason));
    }
   }
  } else {
   $this->main->send("MODE ".$chan." +b :".$hostmask);
   if($matchstr != "") {
    foreach (explode(" ",$matchstr) as $i => $match) {
     $this->main->send("KICK ".$chan." ".$match." :(".$from['nick'].") ".($reason == "" ? "Bye." : $reason));
    }
   }
  }
 }
 
 
 function spamserv_flood($from,$chan,$warn=false) {
  $auth = $this->main->cache['users'][strtolower($from['nick'])]['auth'];
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if($auth && $userid = $this->main->user_name[strtolower($auth)]) {
   $access = $this->getaccess($this->main->user[$userid],$chan);
  } else {
   $access = 0;
  }
  if($access < $channel['exceptlevel']) {
   $reason="Flooding the channel is against the network rules. Read the network rules at ".$this->main->settings['spamserv']['networkrules'];
   if($warn) {
    $this->notice($from,$reason,true);
   } else {
    switch ($channel['floodreaction']) {
     case "0":
      if($this->main->cache['channel'][strtolower($chan)]['users'][strtolower($this->main->cache['spamserv_nick'])]['o']) {
       $this->main->spamserv_send("KICK ".$chan." ".$from['nick']." :".$reason);
      } else {
       $this->main->send("KICK ".$chan." ".$from['nick']." :".$reason);
      }
      break;
     case "1":
      $this->spamserv_timeban($from['nick'],$chan,(60*2),$reason);
      break;
     case "2":
      $this->spamserv_timeban($from['nick'],$chan,(60*15),$reason);
      break;
     case "3":
      $this->spamserv_timeban($from['nick'],$chan,(60*60*2),$reason);
      break;
     case "4":
      $this->spamserv_timeban($from['nick'],$chan,0,$reason);
      break;
    }
   }
  }
 }
 
 function spamserv_spam($from,$chan,$warn=false) {
  $auth = $this->main->cache['users'][strtolower($from['nick'])]['auth'];
  $chanid=$this->main->channel_name[strtolower($chan)];
  $channel=&$this->main->channel[$chanid];
  if($auth && $userid = $this->main->user_name[strtolower($auth)]) {
   $access = $this->getaccess($this->main->user[$userid],$chan);
  } else {
   $access = 0;
  }
  if($access < $channel['exceptlevel']) {
   $reason="Spamming is against the network rules. Read the network rules at ".$this->main->settings['spamserv']['networkrules'];
   if($warn) {
    $this->notice($from,$reason,true);
   } else {
    switch ($channel['spamreaction']) {
     case "0":
      if($this->main->cache['channel'][strtolower($chan)]['users'][strtolower($this->main->cache['spamserv_nick'])]['o']) {
       $this->main->spamserv_send("KICK ".$chan." ".$from['nick']." :".$reason);
      } else {
       $this->main->send("KICK ".$chan." ".$from['nick']." :".$reason);
      }
      break;
     case "0":
      if($this->main->cache['channel'][strtolower($chan)]['users'][strtolower($this->main->cache['spamserv_nick'])]['o']) {
       $this->main->spamserv_send("KICK ".$chan." ".$from['nick']." :".$reason);
      } else {
       $this->main->send("KICK ".$chan." ".$from['nick']." :".$reason);
      }
      break;
     case "1":
      $this->spamserv_timeban($from['nick'],$chan,(60*2),$reason);
      break;
     case "2":
      $this->spamserv_timeban($from['nick'],$chan,(60*15),$reason);
      break;
     case "3":
      $this->spamserv_timeban($from['nick'],$chan,(60*60*2),$reason);
      break;
     case "4":
      $this->spamserv_timeban($from['nick'],$chan,0,$reason);
      break;
    }
   }
  }
 }
 
 function backgroundtimer($time) {
  $drivt=(microtime(true) - $time)*1000;
  if($drivt > 10) { 
   $this->main->debug("time drift: ".$drivt."ms\n");
   $fp=fopen("timedrift.log","a");
   fwrite($fp,"time drift: ".$drivt."ms\n");
   fclose($fp);
  }
  timer(2,array(&$this,"backgroundtimer"),array(microtime(true) + 2));
 }
 
 function channel_expire() {
  timer(60*60*24,array(&$this,"channel_expire"),array());
  foreach ($this->main->channel as $cid => &$channel) {
   if(!$channel['name']) {
    unset($this->main->channel[$cid]);
    continue;
   }
   if($channel['disabled'] == 0 && $channel['nodelete'] == 0 && $channel['tmp_lastvisit'] < (time() - $this->main->settings['registration_timeout'])) {
    $lastvisit=0;
    $onchan=array();
    foreach ($this->main->cache['channel'][strtolower($channel['name'])]['users'] as $user => $access) {
     $onchan[strtolower($this->main->cache['users'][$user]['auth'])] = true;
    }
    foreach ($this->main->chanuser as $cuid => &$chanuser) {
     if($chanuser['cid'] == $channel['id'] && $chanuser['access'] >= 300) {
      if($onchan[strtolower($chanuser['uname'])]) {
       $lastvisit=time();
      } else {
       if($chanuser['seen'] > $lastvisit) {
        $lastvisit = $chanuser['seen'];
       }
      }
     }
    }
    $channel['tmp_lastvisit']=$lastvisit;
    if($lastvisit < (time() - $this->main->settings['registration_timeout'])) {
     $this->main->recheckall($channel['name'],array(&$this,"channel_expire_b"),array($cid));
    }
   }
  }
 }
 
 function channel_expire_b($cid) {
  $channel=&$this->main->channel[$cid];
  $lastvisit=0;
  $onchan=array();
  foreach ($this->main->cache['channel'][strtolower($channel['name'])]['users'] as $user => $access) {
   $onchan[strtolower($this->main->cache['users'][$user]['auth'])] = true;
  }
  foreach ($this->main->chanuser as $cuid => &$chanuser) {
   if($chanuser['cid'] == $channel['id'] && $chanuser['access'] >= 300) {
    if($onchan[strtolower($chanuser['uname'])]) {
     $lastvisit=time();
    } else {
     if($chanuser['seen'] > $lastvisit) {
      $lastvisit = $chanuser['seen'];
     }
    }
   }
  }
  $channel['tmp_lastvisit']=$lastvisit;
  if($lastvisit < (time() - $this->main->settings['registration_timeout'])) {
   $this->main->send("PRIVMSG ".$this->main->settings['botwar_alert']." :Registration timeout: ".$channel['name']);
  }
 }
 
 //PRECOMPILER START
 {$_IMPORTS}
 //PRECOMPILER END
 
}

?>
