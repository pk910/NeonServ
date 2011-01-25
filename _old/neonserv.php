<?php
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
declare(ticks = 1);

if(strtolower(PHP_OS) == "winnt") {
 define(WIN32,true);
} else {
 define(WIN32,false);
}

if(!defined("PHP_BINARY")) {
 define("PHP_BINARY",PHP_BINDIR.(WIN32 ? "\\php.exe" : "/php"));
}

if(file_exists("defs.inc.php")) include("defs.inc.php");

define("STARTUP",time());
define("TABLENAME","");
define("TABLEVERSION","0.0.9"); //checkpoint: database version
define("VERSION","3.2.19");
define("MAXCHECKPERHOUR",3);
define("VOICEANDOP",false);

define("IPV4LOCATOR",FALSE); //Here you can define your iplocator script (normal php style <\?php echo"hi"; ?\>)
define("IPV6LOCATOR",FALSE);

if(!defined("FLOODCONTROL")) define("FLOODCONTROL",true); //here you can turn off the flood control if you have special flood privileges!

define("NORMAL",-30);
define("BLACK",0);
define("RED",1);
define("GREEN",2);
define("YELLOW",3);
define("BLUE",4);
define("PURPLE",5);
define("CYAN",6);
define("WHITE",7);
define("EVENT",2);

require_once("functions.inc.php"); //Precompiler to include functions.pre.php
require_once("timer.inc.php");
require_once("language.inc.php");
if(file_exists("floodcontrol.class.php")) include("floodcontrol.class.php");
$code=count(file("neonserv.php"));
$size=shell_exec("du -bs .");
$size=explode("	",$size);
$size=$size[0];
$code=$code+count(file("functions.inc.php"));
$code=$code+count(file("timer.inc.php"));
$code=$code+count(file("language.inc.php"));
$code=$code+count(file("floodcontrol.class.php"));

function splittokens($line) {
 $b=0;
 $l=false;
 $tokens=array();
 $tokens[0]="";
 for($i=0;$i<strlen($line);$i++) {
  if($line[$i] == ":" && $l) {
   $all=substr($line,$i+1);
   $tokens[$b].=$all;
   break;
  } elseif($line[$i] == " ") {
   $b++;
   $tokens[$b]="";
   $l=true;
  } else {
   $tokens[$b].=$line[$i];
   $l=false;
  }
 }
 return $tokens;
}

function convert($size) {
 $unit=array('b','kb','mb','gb','tb','pb');
 return @round($size/pow(1024,($i=floor(log($size,1024)))),2).' '.$unit[$i];
}

function sort_by_access($a,$b) {
 return ($b['access'] == $a['access'] ? strcmp(strtolower($a['uname']),strtolower($b['uname'])) : ($b['access']-$a['access']));
}
function sort_by_chanaccess($a,$b) {
 return ($b['access'] == $a['access'] ? strcmp(strtolower($a['cname']),strtolower($b['cname'])) : ($b['access']-$a['access']));
}
function sort_by_banmask($a,$b) {
 return strcmp(strtolower($a['mask']),strtolower($b['mask']));
}
function sort_by_glinemask($a,$b) {
 return strcmp(strtolower($a['hostmask']),strtolower($b['hostmask']));
}
function sort_by_name($a,$b) {
 return strcmp(strtolower($a['name']),strtolower($b['name']));
}
function sort_by_nick($a,$b) {
 return strcmp(strtolower($a['nick']),strtolower($b['nick']));
}
function sort_by_cmd($a,$b) {
 return strcmp(strtolower($a['cmd']),strtolower($b['cmd']));
}
function sort_by_validtime($a,$b) {
 return $a['valid']-$b['valid'];
}

function shell_color($fg,$bg,$attr=1) {
 if(WIN32) return false;
 echo sprintf("%c[%d;%d;%dm", 0x1B, $attr, $fg + 30, $bg + 40);
}

function gethostbyname6($host, $try_a = false) {
  $dns = gethostbynamel6($host, $try_a);
  if ($dns == false) { return false; }
  else { return $dns[0]; }
 }

 function gethostbynamel6($host, $try_a = false) {
  $dns6 = dns_get_record($host, DNS_AAAA);
  if ($try_a == true) {
   $dns4 = dns_get_record($host, DNS_A);
   $dns = array_merge($dns4, $dns6);
  }
  else { $dns = $dns6; }
  $ip6 = array();
  $ip4 = array();
  foreach ($dns as $record) {
   if ($record["type"] == "A") {
    $ip4[] = $record["ip"];
   }
   if ($record["type"] == "AAAA") {
    $ip6[] = $record["ipv6"];
   }
  }
  if (count($ip6) < 1) {
   if ($try_a == true) {
    if (count($ip4) < 1) {
     return false;
    }
    else {
     return $ip4;
    }
   }
   else {
    return false;
   }
  }
  else {
   return $ip6;
  }
 }
 
 function is_ipv6($ip) {
  $pattern = '/^((([0-9A-Fa-f]{1,4}:){7}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){6}:[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){5}:([0-9A-Fa-f]{1,4}:)?[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){4}:([0-9A-Fa-f]{1,4}:){0,2}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){3}:([0-9A-Fa-f]{1,4}:){0,3}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){2}:([0-9A-Fa-f]{1,4}:){0,4}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){6}((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|(([0-9A-Fa-f]{1,4}:){0,5}:((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|(::([0-9A-Fa-f]{1,4}:){0,5}((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|([0-9A-Fa-f]{1,4}::([0-9A-Fa-f]{1,4}:){0,5}[0-9A-Fa-f]{1,4})|(::([0-9A-Fa-f]{1,4}:){0,6}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){1,7}:))(|\/[0-9]{1,3})$/';
  if(preg_match($pattern,$ip)) {
   return true;
  } else return false;
 }
 
 function is_ipv4($ip) {
  $pattern = '/^[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}(|\/[0-9]{1,2})$/';
  if(preg_match($pattern,$ip)) {
   return true;
  } else return false;
 }

class main {
 var $socket,$pipes,$settings,$cache,$channel,$channel_name,$user,$user_name,$chanuser;
 var $chanuser_fast,$functions,$precompiler,$bans,$bans_chan,$commands,$lang,$stats;
 var $events,$botwar,$help,$glines,$spamserv,$rejoin,$dnrlist,$dnrlist_fast,$funcmd,$fundata;
 var $floodcontrol,$bots,$modules;
 
 function connectmysql() {
  $db = $this->settings['mysql'];
  $db['conn'] = @mysql_connect($db['host'], $db['user'], $db['pass']);
  if($db['conn']){$mysql_connection=TRUE;}
  @mysql_select_db($db['base'], $db['conn']) OR $mysql_connection=FALSE;
  if($mysql_connection) {
   return $db['conn'];
  } else {
   $this->debug("ERROR connecting to mysql server...","error");
   return false;
  }
 }
 
 function disconnectmysql($conn) {
  mysql_close($conn);
 }
 
 function debug($string,$loglevel = "normal",$override=false) {
  if($this->settings['log_level'][$loglevel] || $override) {
   switch ($loglevel) {
    case "normal":
     echo$string;
     break;
    case "start":
     shell_color(GREEN,BLACK);
     echo$string;
     shell_color(NORMAL,BLACK);
     break;
    case "ircraw":
     shell_color(CYAN,BLACK);
     echo$string;
     shell_color(NORMAL,BLACK);
     break;
    case "spamserv_ircraw":
     shell_color(BLUE,BLACK);
     echo$string;
     shell_color(NORMAL,BLACK);
     break;
    case "bot_ircraw":
     shell_color(BLUE,BLACK);
     echo$string;
     shell_color(NORMAL,BLACK);
     break;
    case "warning":
     shell_color(YELLOW,BLACK);
     echo$string;
     shell_color(NORMAL,BLACK);
     break;
    case "error":
     shell_color(RED,BLACK);
     echo$string;
     shell_color(NORMAL,BLACK);
     break;
   }
  }
 }
 
 function load() {
  $start=microtime(true);
  $conn = $this->connectmysql();
  $memory[0] = memory_get_usage();
  $this->debug(" loading channel database... ");
  $result=mysql_query("SELECT * FROM `".TABLENAME."channel`");
  while($chan=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $this->channel[$chan['id']]=$chan;
   $this->channel[$chan['id']]['update']=false;
   $this->channel_name[strtolower($chan['name'])]=$chan['id'];
  }
  mysql_free_result($result);
  $memory[1] = memory_get_usage();
  $this->debug("done. (allocated ".convert($memory[1]-$memory[0])." memory)\n");
  $this->debug(" loading user database... ");
  $result=mysql_query("SELECT * FROM `".TABLENAME."user`");
  while($user=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $this->user[$user['id']]=$user;
   $this->user[$user['id']]['update']=false;
   $this->user_name[strtolower($user['user'])]=$user['id'];
  }
  mysql_free_result($result);
  $memory[2] = memory_get_usage();
  $this->debug("done. (allocated ".convert($memory[2]-$memory[1])." memory)\n");
  $this->debug(" loading chanuser database... ");
  $result=mysql_query("SELECT * FROM `".TABLENAME."chanuser`");
  while($chanuser=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $this->chanuser[$chanuser['id']]=$chanuser;
   $this->chanuser[$chanuser['id']]['update']=false;
   $this->chanuser_fast[$chanuser['cid']."-".$chanuser['uid']]=$chanuser['id'];
  }
  mysql_free_result($result);
  $memory[3] = memory_get_usage();
  $this->debug("done. (allocated ".convert($memory[3]-$memory[2])." memory)\n");
  $this->debug(" loading commands database... ");
  $result=mysql_query("SELECT * FROM `".TABLENAME."commands`");
  while($commands=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $this->commands[strtolower($commands['com'])]=$commands;
   $this->commands[strtolower($commands['com'])]['update']=false;
  }
  mysql_free_result($result);
  $memory[4] = memory_get_usage();
  $this->debug("done. (allocated ".convert($memory[4]-$memory[3])." memory)\n");
  $this->debug(" loading bans database... ");
  $result=mysql_query("SELECT * FROM `".TABLENAME."bans`");
  while($ban=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $this->bans[$ban['id']]=$ban;
   $this->bans[$ban['id']]['update']=false;
   $this->bans_chan[strtolower($ban['chan'])][strtolower($ban['mask'])] = &$this->bans[$ban['id']];
  }
  mysql_free_result($result);
  $memory[5] = memory_get_usage();
  $this->debug("done. (allocated ".convert($memory[5]-$memory[4])." memory)\n");
  
  $this->debug(" loading gline database... ");
  $result=mysql_query("SELECT * FROM `".TABLENAME."glines`");
  while($gline=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $this->glines[strtolower($gline['hostmask'])]=$gline;
   $this->glines[strtolower($gline['hostmask'])]['update']=false;
  }
  mysql_free_result($result);
  $memory[6] = memory_get_usage();
  $this->debug("done. (allocated ".convert($memory[6]-$memory[5])." memory)\n");
  
  $this->debug(" loading dnr database... ");
  $result=mysql_query("SELECT * FROM `".TABLENAME."dnrlist`");
  while($dnr=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $this->dnrlist[$dnr['id']]=$dnr;
   $this->dnrlist[$dnr['id']]['update']=false;
   $this->dnrlist_fast[($dnr['chan'] ? 'chan' : 'account')][strtolower(($dnr['chan'] ? $dnr['chan'] : $dnr['account']))]=$dnr['id'];
  }
  mysql_free_result($result);
  $memory[7] = memory_get_usage();
  $this->debug("done. (allocated ".convert($memory[7]-$memory[6])." memory)\n");
  
  $this->debug(" loading funcmd database... ");
  $result=mysql_query("SELECT * FROM `".TABLENAME."funcmd`");
  while($funcmd=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $this->funcmd[$funcmd['lang']][strtolower($funcmd['cmd'])]=$funcmd;
  }
  mysql_free_result($result);
  $memory[8] = memory_get_usage();
  $this->debug("done. (allocated ".convert($memory[8]-$memory[7])." memory)\n");
  
  $this->debug(" loading fundata database... ");
  $result=mysql_query("SELECT * FROM `".TABLENAME."fundata`");
  while($fundata=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $this->fundata[$fundata['cid']][$fundata['uid']][strtolower($fundata['name'])]=$fundata;
   $this->fundata[$fundata['cid']][$fundata['uid']][strtolower($fundata['name'])]['update']=false;
  }
  mysql_free_result($result);
  $memory[9] = memory_get_usage();
  $this->debug("done. (allocated ".convert($memory[9]-$memory[8])." memory)\n");
  
  $this->disconnectmysql($conn);
  $stop=microtime(true);
  $time = $stop - $start;
  return $time;
 }
 
 function save($silent = false) {
  $start=microtime(true);
  $conn = $this->connectmysql();
  foreach ($this->channel as $chanid => $chan) {
   if($this->channel[$chanid]['update']) {
    $result=mysql_query("SELECT * FROM `".TABLENAME."channel` WHERE id=".$chanid) or $this->debug("MYSQL ERROR: ".mysql_error()."\n  Query: SELECT * FROM `".TABLENAME."channel` WHERE id=".$chanid."\n");
    if(mysql_num_rows($result) == 0) {
     mysql_query("INSERT INTO `".TABLENAME."channel` (`id`, `name`) VALUES (".$chanid.", '".mysql_real_escape_string(str_replace("'","\\'",$chan['name']))."')");
     if(!$silent) $this->debug("  INSERT INTO `".TABLENAME."channel` (`id`, `name`) VALUES (".$chanid.", '".mysql_real_escape_string(str_replace("'","\\'",$chan['name']))."')\n");
     $result=mysql_query("SELECT * FROM `".TABLENAME."channel` WHERE id=".$chanid);
    }
    //UPDATE  (but not everything)
    $old=mysql_fetch_array($result,MYSQL_ASSOC);
    $update="";
    foreach ($old as $setting => $value) {
     if($old[$setting] != $this->channel[$chanid][$setting]) {
      if($update != "") $update.=", ";
      $new=$this->channel[$chanid][$setting];
      $new=str_replace("'","\\'",$new);
      $update.="`".$setting."` = '".mysql_real_escape_string($new)."'";
     }
    }
    mysql_free_result($result);
    if($update != "") {
     mysql_query("UPDATE `".TABLENAME."channel` SET ".$update." WHERE id = ".$chanid);
     if(!$silent) $this->debug("  UPDATE `".TABLENAME."channel` SET ".$update." WHERE id = ".$chanid."\n");
    }
    $this->channel[$chanid]['update']=false;
   }
  }
  foreach ($this->user as $userid => $user) {
   if($this->user[$userid]['update']) {
    $result=mysql_query("SELECT * FROM `".TABLENAME."user` WHERE id=".$userid);
    if(mysql_num_rows($result) == 0) {
     mysql_query("INSERT INTO `".TABLENAME."user` (`id`, `user`) VALUES (".$userid.", '".mysql_real_escape_string(str_replace("'","\\'",$user['user']))."')");
     if(!$silent) $this->debug("  INSERT INTO `".TABLENAME."user` (`id`, `user`) VALUES (".$userid.", '".mysql_real_escape_string(str_replace("'","\\'",$user['user']))."')\n");
     $result=mysql_query("SELECT * FROM `".TABLENAME."user` WHERE id=".$userid);
    }
    //UPDATE  (but not everything)
    $old=mysql_fetch_array($result,MYSQL_ASSOC);
    $update="";
    foreach ($old as $setting => $value) {
     if($old[$setting] != $this->user[$userid][$setting]) {
      if($update != "") $update.=", ";
      $new=$this->user[$userid][$setting];
      $new=str_replace("'","\\'",$new);
      $update.="`".$setting."` = '".mysql_real_escape_string($new)."'";
     }
    }
    mysql_free_result($result);
    if($update != "") {
     mysql_query("UPDATE `".TABLENAME."user` SET ".$update." WHERE id = ".$userid);
     if(!$silent) $this->debug("  UPDATE `".TABLENAME."user` SET ".$update." WHERE id = ".$userid."\n");
    }
    $this->user[$userid]['update']=false;
   }
  }
  $result=mysql_query("SELECT * FROM `".TABLENAME."chanuser`");
  unset($tmp);
  while($row=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $tmp[$row['id']]=$row;
  }
  mysql_free_result($result);
  foreach ($this->chanuser as $chanuserid => $chanuser) {
   if($chanuser && $this->chanuser[$chanuserid]['update']) {
    $mysql_chanuserid = $chanuserid;
    if(!$tmp[$chanuserid]) {
     mysql_query("INSERT INTO `".TABLENAME."chanuser` (`uid`, `cid`, `uname`, `cname`) VALUES (".$chanuser['uid'].", ".$chanuser['cid'].", '".mysql_real_escape_string(str_replace("'","\\'",$chanuser['uname']))."', '".mysql_real_escape_string(str_replace("'","\\'",$chanuser['cname']))."')");
     $mysql_chanuserid = mysql_insert_id();
     if(!$silent) $this->debug("  INSERT INTO `".TABLENAME."chanuser` (`uid`, `cid`, `uname`, `cname`) VALUES (".$chanuser['uid'].", ".$chanuser['cid'].", '".mysql_real_escape_string(str_replace("'","\\'",$chanuser['uname']))."', '".mysql_real_escape_string(str_replace("'","\\'",$chanuser['cname']))."')\n");
     $result=mysql_query("SELECT * FROM `".TABLENAME."chanuser` WHERE id=".$mysql_chanuserid);
     $tmp[$chanuserid]=mysql_fetch_array($result,MYSQL_ASSOC);
     mysql_free_result($result);
    }
    //UPDATE  (but not everything)
    $old=$tmp[$chanuserid];
    $update="";
    foreach ($old as $setting => $value) {
     if($old[$setting] != $this->chanuser[$chanuserid][$setting] && $this->chanuser[$chanuserid][$setting]) {
      if($update != "") $update.=", ";
      $new=$this->chanuser[$chanuserid][$setting];
      $new=str_replace("'","\\'",$new);
      $update.="`".$setting."` = '".mysql_real_escape_string($new)."'";
     }
    }
    if($update != "") {
     mysql_query("UPDATE `".TABLENAME."chanuser` SET ".$update." WHERE id=".$mysql_chanuserid);
     if(!$silent) $this->debug("  UPDATE `".TABLENAME."chanuser` SET ".$update." WHERE id=".$mysql_chanuserid."\n");
    }
    $this->chanuser[$chanuserid]['update']=false;
   }
   unset($tmp[$chanuserid]);
  }
  foreach ($tmp as $chanuserid => $chanuser) {
   //removed entrys
   mysql_query("DELETE FROM `".TABLENAME."chanuser` WHERE id=".$chanuserid);
   if(!$silent) $this->debug("  DELETE FROM `".TABLENAME."chanuser` WHERE id=".$chanuserid."\n");
  }
  
  $result=mysql_query("SELECT * FROM `".TABLENAME."bans`");
  unset($tmp);
  while($row=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $tmp[$row['id']]=$row;
  }
  mysql_free_result($result);
  foreach ($this->bans as $banid => $ban) {
   if($this->bans[$banid]['update']) {
    $mysql_banid = $banid;
    if(!$tmp[$banid]) {
     mysql_query("INSERT INTO `".TABLENAME."bans` (`chan`, `mask`) VALUES ('".mysql_real_escape_string($ban['chan'])."', '".mysql_real_escape_string($ban['mask'])."')");
     $mysql_banid = mysql_insert_id();
     if(!$silent) $this->debug("  INSERT INTO `".TABLENAME."bans` (`chan`, `mask`) VALUES ('".mysql_real_escape_string($ban['chan'])."', '".mysql_real_escape_string($ban['mask'])."')\n");
     $result=mysql_query("SELECT * FROM `".TABLENAME."bans` WHERE id=".$mysql_banid);
     $tmp[$banid]=mysql_fetch_array($result,MYSQL_ASSOC);
     mysql_free_result($result);
    }
    //UPDATE  (but not everything)
    $old=$tmp[$banid];
    $update="";
    foreach ($old as $setting => $value) {
     if($old[$setting] != $this->bans[$banid][$setting] && $this->bans[$banid][$setting]) {
      if($update != "") $update.=", ";
      $new=$this->bans[$banid][$setting];
      $new=str_replace("'","\\'",$new);
      $update.="`".$setting."` = '".mysql_real_escape_string($new)."'";
     }
    }
    if($update != "") {
     mysql_query("UPDATE `".TABLENAME."bans` SET ".$update." WHERE id=".$mysql_banid);
     if(!$silent) $this->debug("  UPDATE `".TABLENAME."bans` SET ".$update." WHERE id=".$mysql_banid."\n");
    }
    $this->bans[$banid]['update']=false;
   }
   unset($tmp[$banid]);
  }
  foreach ($tmp as $banid => $ban) {
   //removed entrys
   mysql_query("DELETE FROM `".TABLENAME."bans` WHERE id=".$banid);
   if(!$silent) $this->debug("  DELETE FROM `".TABLENAME."bans` WHERE id=".$banid."\n");
  }
  
  $result=mysql_query("SELECT * FROM `".TABLENAME."dnrlist`");
  unset($tmp);
  while($row=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $tmp[$row['id']]=$row;
  }
  mysql_free_result($result);
  foreach ($this->dnrlist as $id => $dnr) {
   if($this->dnrlist[$id]['update']) {
    if(!$tmp[$id]) {
     mysql_query("INSERT INTO `".TABLENAME."dnrlist` (`chan`, `account`, `time`, `expire`, `uid`, `reason`) VALUES (".($dnr['chan'] ? "'".mysql_real_escape_string($dnr['chan'])."'" : "NULL").", ".($dnr['account'] ? "'".mysql_real_escape_string($dnr['account'])."'" : "NULL").",'".$dnr['time']."','".$dnr['expire']."','".$dnr['uid']."','".mysql_real_escape_string($dnr['reason'])."')");
     if(!$silent) $this->debug("  INSERT INTO `".TABLENAME."dnrlist` (`chan`, `account`, `time`, `expire`, `uid`, `reason`) VALUES (".($dnr['chan'] ? "'".mysql_real_escape_string($dnr['chan'])."'" : "NULL").", ".($dnr['account'] ? "'".mysql_real_escape_string($dnr['account'])."'" : "NULL").",'".$dnr['time']."','".$dnr['expire']."','".$dnr['uid']."','".mysql_real_escape_string($dnr['reason'])."')\n");
     $this->dnrlist[$host]['update']=false;
    } else {
     //UPDATE  (but not everything)
     $old=$tmp[$id];
     $update="";
     foreach ($old as $setting => $value) {
      if($old[$setting] != $this->dnrlist[$id][$setting] && $this->dnrlist[$id][$setting]) {
       if($update != "") $update.=", ";
       $new=$this->dnrlist[$id][$setting];
       $new=str_replace("'","\\'",$new);
       $update.="`".$setting."` = '".mysql_real_escape_string($new)."'";
      }
     }
     if($update != "") {
      mysql_query("UPDATE `".TABLENAME."dnrlist` SET ".$update." WHERE `id`=".$dnr['id']);
      if(!$silent) $this->debug("  UPDATE `".TABLENAME."dnrlist` SET ".$update." WHERE `id`=".$dnr['id']."\n");
     }
     $this->dnrlist[$id]['update']=false;
    }
   }
   unset($tmp[$id]);
  }
  foreach ($tmp as $id => $dnr) {
   //removed entrys
   mysql_query("DELETE FROM `".TABLENAME."dnrlist` WHERE `id`=".$id);
   if(!$silent) $this->debug("  DELETE FROM `".TABLENAME."dnrlist` WHERE `id`=".$id."\n");
  }
  
  $result=mysql_query("SELECT * FROM `".TABLENAME."fundata`");
  unset($tmp);
  while($row=mysql_fetch_array($result,MYSQL_ASSOC)) {
   $tmp[$row['id']]=$row;
  }
  mysql_free_result($result);
  foreach ($this->fundata as $cid => $useless) {
   foreach ($this->fundata[$cid] as $uid => $useless) {
    foreach ($this->fundata[$cid][$uid] as $name => &$fundata) {
     if($fundata['update']) {
      if(!$tmp[$fundata['id']]) {
       mysql_query("INSERT INTO `".TABLENAME."fundata` (`cid`, `uid`, `name`, `value`) VALUES (".$cid.", ".$uid.",'".mysql_real_escape_string($fundata['name'])."','".mysql_real_escape_string($fundata['value'])."')");
       if(!$silent) $this->debug("  INSERT INTO `".TABLENAME."fundata` (`cid`, `uid`, `name`, `value`) VALUES (".$cid.", ".$uid.",'".mysql_real_escape_string($fundata['name'])."','".mysql_real_escape_string($fundata['value'])."')\n");
       $fundata['update']=false;
      } else {
       //UPDATE  (but not everything)
       $old=$tmp[$id];
       $update="";
       foreach ($old as $setting => $value) {
        if($old[$setting] != $fundata[$setting] && $fundata[$setting]) {
         if($update != "") $update.=", ";
         $new=$fundata[$setting];
         $new=str_replace("'","\\'",$new);
         $update.="`".$setting."` = '".mysql_real_escape_string($new)."'";
        }
       }
       if($update != "") {
        mysql_query("UPDATE `".TABLENAME."fundata` SET ".$update." WHERE `id`=".$fundata['id']);
        if(!$silent) $this->debug("  UPDATE `".TABLENAME."fundata` SET ".$update." WHERE `id`=".$fundata['id']."\n");
       }
       $fundata['update']=false;
      }
     }
     unset($tmp[$fundata['id']]);
    }
   }
  }
  foreach ($tmp as $id => $fundata) {
   //removed entrys
   mysql_query("DELETE FROM `".TABLENAME."fundata` WHERE `id`=".$id);
   if(!$silent) $this->debug("  DELETE FROM `".TABLENAME."fundata` WHERE `id`=".$id."\n");
  }
  
  $this->disconnectmysql($conn);
  $stop=microtime(true);
  $time = $stop - $start;
  return $time;
 }
 
 function first_run() {
  $old_log=$this->settings['log_level'];
  $this->settings['log_level']['normal'] = true;
  $this->settings['log_level']['ircraw'] = true;
  $this->settings['log_level']['start'] = true;
  $this->settings['log_level']['warning'] = true;
  $this->settings['log_level']['error'] = true;
  $this->debug("first run... starting configuration tool\n","warning");
  $fp = fopen("php://stdin", "r");
  if(!$fp) {
   $this->debug("ERROR reading stdin\n","error");
   die();
  }
  shell_color(GREEN,BLACK);
  echo"First username? (AuthServ User) ";
  $line="";
  while($line == "") {
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
  }
  $auth=$line;
  echo"\n";
  $conn = $this->connectmysql();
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
  mysql_query("INSERT INTO ".TABLENAME."user (user, id, access, botadmin, botoper, botop) VALUES ('".mysql_real_escape_string(str_replace("'","\\'",$auth))."', '".$uid."', 1000, 1, 1, 1);");
  $result=mysql_query("SELECT * FROM ".TABLENAME."user WHERE id = ".$uid);
  $row = mysql_fetch_array($result,MYSQL_ASSOC);
  mysql_free_result($result);
  mysql_close($conn);
  $this->user[$uid]=$row;
  $this->user[$uid]['update']=false;
  $this->user_name[strtolower($auth)]=$uid;
  shell_color(NORMAL,BLACK);
  $this->settings['log_level']=$old_log;
 }
 
 
 function shutdown($signal) {
  if($signal == SIGINT) $type="SIGINT";
  else if($signal == SIGTERM) $type="SIGTERM";
  else $type = $signal;
  unset($this->cache);
  $this->debug("\n\nrecived shutdown instruction... ".$type."\n","error");
  if($this->socket) {
   $this->send("QUIT :Heute ist nicht alle Tage, Ich komm wieder, keine Frage!");
   if(MOD_SPAMSERV) $this->spamserv_send("QUIT :Heute ist nicht alle Tage, Ich komm wieder, keine Frage!");
   $this->debug("Disconnected from IRC.\n");
  }
  $time = $this->save();
  $this->save_events();
  $this->debug("Updated all datas in ".$time." seconds!\n");
  if(file_exists("memorydump.dump")) {
   unlink("memorydump.dump");
   $this->debug("removed temponary memory dump.\n");
  }
  if(file_exists("neonserv.pid")) {
   unlink("neonserv.pid");
   $this->debug("removed pid file.\n");
  }
  $this->debug("Shutting down... \n\n");
  shell_color(NORMAL,NORMAL);
  exit;
 }
 
 function auto_save($interval) {
  $this->save();
  timer($interval,array(&$this,"auto_save"),array($interval));
 }
 
 function auto_save_events($interval) {
  $this->save_events();
  timer($interval,array(&$this,"auto_save_events"),array($interval));
 }
 
 function save_events($connected=false,$silent=false) {
  $query="";
  if(!$connected) $conn = $this->connectmysql();
  foreach ($this->events as $id => $event) {
   if($query != "") $query.=", ";
   $query.="('".$event['uid']."','".$event['cid']."','".mysql_real_escape_string($event['nick'])."','".mysql_real_escape_string($event['raw'])."','".$event['time']."')";
  }
  if($query != "") {
   mysql_query("INSERT INTO `".TABLENAME."events` (`uid`,`cid`,`nick`,`raw`,`time`) VALUES ".$query.";") or $this->debug(mysql_error()." ","error");
   if(!$silent) $this->debug("INSERT INTO `".TABLENAME."events` (`uid`,`cid`,`nick`,`raw`,`time`) VALUES ".$query.";\n");
  }
  if(!$connected) $this->disconnectmysql($conn);
  $this->events=array();
 }
 
 function error_handler($errno,$errstr,$errfile,$errline,$errcontext) {
  //handler ( int $errno , string $errstr [, string $errfile [, int $errline [, array $errcontext ]]] )
  //$this->save(true);
  $extra="";
  if(preg_match("%functions_(.*)\.tmp\.php%i",$errfile) && $errline >= $this->precompiler->debug['symbols']['START_IMPORTS']) {
   $line=0;
   foreach($this->precompiler->debug['lines']['imports'] as $linenum => $file) {
    if($linenum > ($errline - $this->precompiler->debug['symbols']['START_IMPORTS'])) break;
	$line_number = $errline - $this->precompiler->debug['symbols']['START_IMPORTS'] - $linenum;
   }
   if(isset($file)) {
    $extra=" (in file ".$file." on line ".$line_number.")";
   }
  }
  if($this->settings['debugmode']) $this->send("PRIVMSG ".$this->settings['botwar_alert']." :4PHP ERROR: ".$errstr." (".$errno.") in ".$errfile." on line ".$errline."");
  return true;
 }
 
 function main($settings) {
  set_error_handler(array(&$this,"error_handler"), E_WARNING | E_RECOVERABLE_ERROR | E_USER_ERROR | E_USER_WARNING | E_DEPRECATED );
  for($i=1;$i<count($argv);$i++) {
   switch ($argv[$i]) {
    case "-d": //DEBUG Mode
     $debugmode=true;
     break;
    case "-m": //memory dumps
     $createdump=true;
     break;
    case "-i": //start installation
     $install=true;
     break;
    case "-b": //daemonize
     $daemon=true;
     break;
    case "--help": //help
     echo "NeonServ v3.0 (".VERSION.")\n";
     echo "-d  - Debug Mode\n";
     echo "-m  - Create Memory Dumps\n";
     echo "-i  - start setup script\n";
     //echo "-b  - start NeonServ in background";
     die();
     break;
   }
  }
  if($debugmode) define("DEBUGMODE",true);
  if($createdump) define("CREATEDUMP",true);
  if(!file_exists("config.inc.php") || $install) {
   $this->install();
  }
  require_once("config.inc.php");
  $this->settings=$settings;
  if($this->settings['mod']['spamserv']) {
   define("MOD_SPAMSERV",true);
   $this->cache['spamserv_nick']=$settings['spamserv']['nick'];
  } else define("MOD_SPAMSERV",false);
  if(AVAILABLE_FLOODCONTROL) {
   $this->floodcontrol = new floodcontrol(&$this);
  } elseif(FLOODCONTROL) {
   $this->debug("Error: Floodcontrol class isn't available\n","error",true);
   die("\n");
  }
  $this->debug("NeonServ v3.0 (".VERSION.")\n","start",true);
  $this->debug("written by pk910 (Skynet)\n","start",true);
  if(WIN32 || !function_exists("pcntl_signal")) {
   define("FORCESAVE",true);
   if(WIN32) $this->debug("[WARNING] You are running NeonServ under Windows!\n","warning",true);
   if(!WIN32) $this->debug("[WARNING] You are running NeonServ without the pcntl module!\n","warning",true);
   $this->debug("This code is not written for windows and requires the pcntl module. Save intervall is set to 5minutes (There won't be any auto-saves on shutdown).\n","warning",true);
   $fp = fopen("php://stdin", "r");
   if(!$fp) {
    $this->debug("ERROR reading stdin\n","error");
    sleep(10);
   } else {
    $this->debug("Press any key or wait 10 seconds...\n","warning",true);
    $continue=false;
    $time=time();
    while(!$continue) {
     $read   = array($fp);
     $write  = NULL;
     $except = NULL;
     if (false === ($num = stream_select($read, $write, $except, 0))) {
      $continue=true;
      $this->debug("ERROR on stream_select\n","error");
     } elseif ($num > 0) {
      $continue=true;
     }
     if($time+10 < time()) $continue=true;
     usleep(100000); //10 checks per second
    }
    fclose($fp);
   }
  } else {
   define("FORCESAVE",false);
   pcntl_signal(SIGINT, array(&$this, 'shutdown'));
   pcntl_signal(SIGTERM, array(&$this, 'shutdown'));
  }
  $conn = $this->connectmysql();
  $result=mysql_query("SELECT * FROM `".TABLENAME."general` WHERE `name` = 'version'");
  if(mysql_num_rows($result)) {
   $ver=mysql_fetch_array($result);
   $ver=$ver['value'];
  } else {
   $result=mysql_query("SELECT * FROM `".TABLENAME."version`");
   $ver=mysql_fetch_array($result);
   $ver=$ver['version'];
  }
  if($ver != TABLEVERSION) {
   $this->debug("Database seems to be outdated... Updating...\n","warning");
   $update=file_get_contents("history.sql");
   if(!$update) {
    $this->debug("missing file 'history.sql'\n","error");
    die('error');
   }
   $exp=explode("--v ".$ver,$update);
   $update=$exp[1];
   $exp=explode("\n",$update);
   for($i=0;$i<count($exp);$i++) {
    if(substr($exp[$i],0,3) == "--v") unset($exp[$i]);
   }
   $update=implode("\n",$exp);
   $exp=explode("--next",$update);
   for($i=0;$i<count($exp);$i++) {
    mysql_query($exp[$i]) or die(mysql_error());
    $this->debug($exp[$i]."\n");
   }
  }
  mysql_close($conn);
  /* future use :D
  if($daemon) {
   if(function_exists("pcntl_fork") && function_exists("posix_setsid")) {
    $pid=pcntl_fork();
    if ($pid === -1) {
     $this->debug("Can't start NeonServ as a daemon!\n","error");
    } else if ($pid) {
     //parent
     $this->debug("moving neonserv to background...\n","start");
     exit(0);
    } else {
     posix_setsid();
     $processpid=posix_getpid();
     $handle=fopen("neonserv.pid","w");
     fwrite($processpid,$handle);
     fclose($handle);
     if(file_exists("neonserv.log")) {
      if(file_exists("neonserv.log~")) unlink("neonserv.log~");
      shell_exec("mv neonserv.log neonserv.log~");
     }
     $this->cache['output']="neonserv.log";
    }
   } else {
    $this->debug("Can't start NeonServ as a daemon!\n","error");
   }
  } */
  $this->cache['running']=true;
  $this->cache['botnick']=$settings['nick'];
  $this->lang = new language();
  $restore=false;
  if(file_exists("memorydump.dump")) {
   $this->debug("Memory dump found! Maybe we crashed last time?\n","warning");
   $fp = fopen("php://stdin", "r");
   if(!$fp) {
    $this->debug("ERROR reading stdin\n","error");
    sleep(10);
   } else {
    $this->debug("Do you want to restore this memory dump? [y] ","warning",true);
    $continue=false;
    $time=time();
    while(!$continue) {
     $read   = array($fp);
     $write  = NULL;
     $except = NULL;
     if (false === ($num = stream_select($read, $write, $except, 0))) {
      $continue=true;
      $this->debug("ERROR on stream_select\n","error");
     } elseif ($num > 0) {
      while($line != "y" && $line != "n") {
       $line = fgets($fp, 4096);
       $line = str_replace("\n","",$line);
       $line = str_replace("\r","",$line);
       if($line == "") {
        $line="y";
       }
       if($line != "y" && $line != "n") {
        $this->debug("unknown option (y,n) [y] \n","error");
       }
      }
      if($line == "y") {
       $restore = true;
      }
      $continue=true;
     }
     if($time+10 < time()) {
      $continue=true;
      $restore = true;
      echo"y\n";
     }
     usleep(100000); //10 checks per second
    }
    fclose($fp);
   }
  }
  if($restore) {
   $fp=fopen("memorydump.dump","r");
   $data=fread($fp,filesize("memorydump.dump"));
   fclose($fp);
   $dump=unserialize($data);
   $this->load();
   $this->channel=$dump['channel'];
   $this->channel_name=$dump['channame'];
   $this->user=$dump['user'];
   $this->user_name=$dump['username'];
   $this->chanuser=$dump['chanuser'];
   $this->chanuser_fast=$dump['chanuser_fast'];
   $this->bans=$dump['bans'];
   $this->bans_chan=$dump['bans_chan'];
   $this->debug("restored memorydump...\n","start");
  } else {
   $time = $this->load();
   $this->debug("Loaded all datas in ".$time." seconds!\n","start");
  }
  if(!FORCESAVE) {
   timer((60*60*6),array(&$this,"auto_save"),array((60*60*6)));
  }
  timer((60*60),array(&$this,"auto_save_events"),array((60*60)));
  timer((60*3),array(&$this,"check_validation"),array()); //First check after 3minutes
  timer((60*10),array(&$this,"tidy_up"),array());
  timer(5,array(&$this,"rejoin_timer"),array());
  if(count($this->user) == 0) {
   $this->first_run();
  }
  $this->precompiler = new functions($this);
  $this->functions = &$this->precompiler->functions;
  $this->chanuser[0]=false;
  $dir="modules";
  $dh = opendir($dir);
  while (($file = readdir($dh)) !== false) {
   $fh = fopen($dir.(WIN32 ? "\\" : "/").$file, "r");
   $code = fread($fh, filesize($dir.(WIN32 ? "\\" : "/").$file));
   fclose($fh);
   preg_match_all('&\$_MODULE(.*)&i', $code, $treffer, PREG_OFFSET_CAPTURE);
   $matches=$treffer[0];
   $file=$dir.(WIN32 ? "\\" : "/").$file;
   for($i=0;$i<count($matches);$i++) {
    $command="\$this->register_module".$treffer[1][$i][0]."\n";
    eval($command);
   }
  }
 }
 
 function register_module($name,$file = false) {
  if(!$file) {
   if(!$this->modules[strtolower($name)]['file']) return false;
   $file=$this->modules[strtolower($name)]['file'];
  } else {
   $this->modules[strtolower($name)]['file']=$file;
  }
  $fh = fopen($file, "r");
  $code = fread($fh, filesize($file));
  fclose($fh);
  preg_match_all('&\$_MODULE(.*)&i', $code, $treffer, PREG_OFFSET_CAPTURE);
  $matches=$treffer[0];
  for($i=0;$i<count($matches);$i++) {
   $code = str_replace($matches[$i][0],"",$code);
  }
  $code=str_replace(array("<"."?php","?".">"),"",$code);
  $this->modules[strtolower($name)]['id']++;
  $id=$this->modules[strtolower($name)]['id'];
  $classname=$name."_".$id;
  $code=str_replace("{\$_NAME}",$classname,$code);
  eval($code); //very bad work around...
  if(class_exists($classname)) {
   $this->modules[strtolower($name)]['class'] = $newmod = new $classname(&$this,$name);
   $this->debug("Registered module: ".$name."\n","start");
  }
 }
 
 function loop() {
  $loops = $this->settings['loops'];
  if(!$loops) $loops = 10;
  $sleep = 1000000 / $loops;
  while($this->cache['running']) {
   $wait = true;
   if($this->socket) {
    if($this->recv()) $wait = false;
   } else {
    $this->connect();
   }
   if(MOD_SPAMSERV) {
    if($this->spamserv['socket']) {
     if($this->spamserv_recv()) $wait = false;
    } else {
     $this->connect(true);
    }
   }
   foreach($this->bots as &$bot) {
    if($bot['socket']) {
     if($this->bot_recv($bot)) $wait = false;
    } else {
     $this->bot_connect($bot);
    }
   }
   if(timer_loop()) $wait = false;
   if(!WIN32 && function_exists("pcntl_signal_dispatch")) pcntl_signal_dispatch();
   if($wait) usleep($sleep);
  }
  $this->shutdown("shutdown requested...","start"); //We HAVE TO use this function! There are still important unsaved data in memory...
 }
 
 function connect($spamserv = false) {
  if($this->cache['reconnect'] > time()) {
   if((($this->cache['reconnect'] - time()) <= $this->cache['treconnect'] - 10) || (($this->cache['reconnect'] - time()) <= 10 && ($this->cache['reconnect'] - time()) <= $this->cache['treconnect'] - 1) ) {
    $this->cache['treconnect'] = ($this->cache['reconnect'] - time());
    $this->debug("Waiting ".($this->cache['reconnect'] - time())." seconds...\n");
   }
   return false;
  }
  //Connect
  /*
   if($this->settings['ipv6']) {
    $type=AF_INET6;
   } else {
    $type=AF_INET;
   }
   $sock = socket_create($type, SOCK_STREAM, 0);
   if($this->settings['bind']) {
    @socket_bind($sock, $this->settings['bind']);
   }
   */
   if (function_exists('stream_context_create') && function_exists('stream_socket_client')) {
    if($spamserv && $this->settings['spamserv']['bind']) {
     $options = array('socket' => array('bindto' => $this->settings['spamserv']['bind'].":0"));
    } elseif($this->settings['bind']) {
     $options = array('socket' => array('bindto' => $this->settings['bind'].":0"));
    } else {
     $options=array();
    }
    $context = stream_context_create($options);
    $sock = stream_socket_client(($this->settings['ssl'] ? 'ssl://' : '').$this->settings['server'].':'.$this->settings['port'], $errno, $errstr, 3, STREAM_CLIENT_CONNECT, $context);
   } else {
    $sock = @fsockopen( ($this->settings['ssl'] ? 'ssl://' : '').$this->settings['server'] , $this->settings['port'] , $errno , $errstr , 3 );
   }
   //if(socket_connect($sock,$this->settings['server'],$this->settings['port']))
   if($sock) {
    stream_set_blocking($sock,0);
    if($spamserv) {
     $this->spamserv['socket'] = $sock;
     if($this->settings['spamserv']['passwd']) {
      $this->spamserv_send("PASS ".$this->settings['spamserv']['passwd']);
     }
     $this->spamserv_send("USER ".$this->settings['spamserv']['ident']." \"\" \"\" :".$this->settings['spamserv']['realname']);
     $this->spamserv_send("NICK ".$this->settings['spamserv']['nick']);
     $this->cache['spamserv_nick']=$this->settings['spamserv']['nick'];
    } else {
     $this->socket = $sock;
     if($this->settings['passwd']) {
      $this->send("PASS ".$this->settings['passwd']);
     }
     $this->send("USER ".$this->settings['ident']." \"\" \"\" :".$this->settings['realname']);
     $this->send("NICK ".$this->settings['nick']);
     $this->cache['botnick']=$this->settings['nick'];
    }
   } else {
    if($spamserv) {
     $this->spamserv['socket'] = false;
     $this->spamserv['active'] = false;
    } else {
     $this->socket = false;
     $this->cache['active']=false;
    }
   }
 }
 
 function bot_connect(&$bot) {
  if($this->cache['reconnect'] > time()) {
   if((($this->cache['reconnect'] - time()) <= $this->cache['treconnect'] - 10) || (($this->cache['reconnect'] - time()) <= 10 && ($this->cache['reconnect'] - time()) <= $this->cache['treconnect'] - 1) ) {
    $this->cache['treconnect'] = ($this->cache['reconnect'] - time());
    $this->debug("Waiting ".($this->cache['reconnect'] - time())." seconds...\n");
   }
   return false;
  }
  if (function_exists('stream_context_create') && function_exists('stream_socket_client')) {
   if($bot['bind']) {
    if(is_ipv6($bot['bind'])) $bind="[".$bot['bind']."]";
    else $bind=$bot['bind'];
    $options = array('socket' => array('bindto' => $bind.":0"));
   } else {
    $options=array();
   }
   $context = stream_context_create($options);
   $sock = stream_socket_client(($bot['ssl'] ? 'ssl://' : '').$bot['server'].':'.$bot['port'], $errno, $errstr, 2, STREAM_CLIENT_CONNECT, $context);
  } else {
   $sock = @fsockopen(($bot['ssl'] ? 'ssl://' : '').$bot['server'] , $bot['port'] , $errno , $errstr , 2 );
  }
  if($sock) {
   stream_set_blocking($sock,0);
   $bot['socket'] = $sock;
   if($bot['passwd']) {
    $this->bot_send("PASS ".$bot['passwd'],$bot);
   }
   $this->bot_send("USER ".$bot['ident']." \"\" \"\" :".$bot['realname'],$bot);
   $this->bot_send("NICK ".$bot['nick'],$bot);
   $bot['botnick']=$bot['nick'];
  } else {
   $bot['socket']=false;
   $bot['active']=false;
  }
 }
 
 function bot_send($text,&$bot,$newline="\r\n") {
  if($bot['floodcontrol']) {
   $id=array_search($bot,$this->bots,true);
   $this->floodcontrol->send((10+$id),$text.$newline);
  } else {
   $this->debug("<= ".$bot['nick'].": ".$text.$newline,'bot_ircraw');
   $this->stats['send']=$this->stats['send']+strlen($text.$newline);
   //$this->stats['send2']=$this->stats['send2']+strlen($text.$newline);
   //@socket_write($this->socket,$text.$newline);
   @fwrite($bot['socket'],$text.$newline);
  }
 }
 
 function send($text,$newline="\r\n") {
  if(FLOODCONTROL) {
   $this->floodcontrol->send(1,$text.$newline);
  } else {
   $this->debug("<= ".$text.$newline,'ircraw');
   $this->stats['send']=$this->stats['send']+strlen($text.$newline);
   //$this->stats['send2']=$this->stats['send2']+strlen($text.$newline);
   //@socket_write($this->socket,$text.$newline);
   @fwrite($this->socket,$text.$newline);
  }
 }
 
 function spamserv_send($text,$newline="\r\n") {
  if(FLOODCONTROL) {
   $this->floodcontrol->send(2,$text.$newline);
  } else {
   $this->debug("<= ".$text.$newline,'spamserv_ircraw');
   $this->stats['send']=$this->stats['send']+strlen($text.$newline);
   //@socket_write($this->spamserv['socket'],$text.$newline);
   @fwrite($this->spamserv['socket'],$text.$newline);
  }
 }
 
 function sendserv($socket,$text) {
  if($socket == 1) {
   $this->debug("<= ".$text,'ircraw');
   @fwrite($this->socket,$text);
  } elseif($socket == 2) {
   $this->debug("<= ".$text,'spamserv_ircraw');
   @fwrite($this->spamserv['socket'],$text);
  } elseif($socket >= 10) {
   @fwrite($this->bots[($socket-10)],$text);
  }
  $this->stats['send']=$this->stats['send']+strlen($text);
 }
 
 function recv() {
  $read = array($this->socket);
  $write= null;
  $except=null;
  $n=stream_select($read, $write, $except, 0);
  if($n === FALSE || feof($this->socket)) {
   $this->socket = false;
   $this->cache['active']=false;
   $this->cache['who']=array();
   return false;
  } elseif($n > 0) {
   $line = @fgets($this->socket);
   $line=trim($line);
   if(!empty($line)) {
    $this->handle_line($line);
   }
   return true;
  }
 }
 
 /*
 function spamserv_recv() {
  $read = array($this->spamserv['socket']);
  $write= null;
  $except=null;
  $n=socket_select($read, $write, $except, 0);
  if ($n < 1)
   return false;
  $line = @socket_read($this->spamserv['socket'], 512, PHP_NORMAL_READ);
  if ($line === false) {
   $this->spamserv['socket'] = false;
   $this->spamserv['active'] = false;
   return false;
  }
  $line=trim($line);
  if(!empty($line)) {
   $this->handle_line($line,true);
  }
  return true;
 }*/
 
 function spamserv_recv() {
  $read = array($this->spamserv['socket']);
  $write= null;
  $except=null;
  $n=stream_select($read, $write, $except, 0);
  if($n === FALSE || feof($this->spamserv['socket'])) {
   $this->spamserv['socket'] = false;
   $this->spamserv['active'] = false;
   return false;
  } elseif($n > 0) {
   $line = @fgets($this->spamserv['socket']);
   $line=trim($line);
   if(!empty($line)) {
    $this->handle_line($line,true);
   }
   return true;
  }
 }
 
 function bot_recv(&$bot) {
  $read = array($bot['socket']);
  $write= null;
  $except=null;
  $n=stream_select($read, $write, $except, 0);
  if($n === FALSE || feof($bot['socket'])) {
   $bot['socket'] = false;
   $bot['active']=false;
   foreach($bot['bind']['disconnect'] as &$bind) {
    call_user_func_array($bind,array());
   }
   return false;
  } elseif($n > 0) {
   $line = @fgets($bot['socket']);
   $line=trim($line);
   if(!empty($line)) {
    $this->debug("=> ".$bot['nick'].": ".$line."\n",'bot_ircraw');
    $this->stats['recv']=$this->stats['recv']+strlen($line);
    if($line[0] == ":") {
     $tokens=splittokens($line);
     $hostmask=substr($tokens[0],1);
     $from=$this->splithost($hostmask);
     $tokens=array_slice($tokens,1,count($tokens));
    } else {
     $tokens=splittokens($line);
     $from=false;
    }
    switch (strtoupper($tokens[0])) {
     case "PING":
      $this->bot_send("PONG :".$tokens[1],$bot);
      break;
     case "ERROR":
      if(substr($tokens[1],0,strlen("Your host")) == "Your host") {
       $this->cache['reconnect']=(time()+66);
       $this->cache['treconnect'] = 70;
      }
      break;
    }
    foreach($bot['bind']['raw_'.strtolower($tokens[0])] as &$bind) {
     call_user_func_array($bind,array($from,$tokens));
    }
   }
   return true;
  }
 }
  
 function handle_line($line,$spamserv=false) {
  $this->debug("=> ".$line."\n",($spamserv ? "spamserv_" : "").'ircraw');
  $this->stats['recv']=$this->stats['recv']+strlen($line);
  $this->stats['recv2']=$this->stats['recv2']+strlen($line);
  if($line[0] == ":") {
   $tokens=splittokens($line);
   $hostmask=substr($tokens[0],1);
   $from=$this->splithost($hostmask);
   $tokens=array_slice($tokens,1,count($tokens));
  } else {
   $tokens=splittokens($line);
   $from=false;
  }
  switch (strtoupper($tokens[0])) {
   case "PING":
    if($spamserv) $this->spamserv_send("PONG :".$tokens[1]);
    else $this->send("PONG :".$tokens[1]);
    break;
   case "ERROR":
    if(substr($tokens[1],0,strlen("Your host")) == "Your host") {
     $this->cache['reconnect']=(time()+66);
     $this->cache['treconnect'] = 70;
    }
    break;
   case "001":
    $this->startup($spamserv);
    break;
   case "002":
    if($spamserv) break;
    $exp=explode(" ",$tokens[2]);
    $this->cache['network']['host']=substr($exp[3],0,-1);
    break;
   case "005":
    if($spamserv) break;
    for($i=1; $i<count($tokens); $i++) {
     $token=explode("=",$tokens[$i]);
     if($token[0] == "are") break;
     if(count($token) > 0) {
      $this->cache['005'][strtoupper($token[0])] = $token[1];
     } else {
      $this->cache['005'][strtoupper($token[0])] = true;
     }
     if(strtoupper($token[0]) == "NETWORK") {
      $this->cache['network']['name']=$token[1];
     } elseif(strtoupper($token[0]) == "CHANMODES") {
      $exp=explode(",",$token[1]);
      $modes=$exp[1].$exp[2].$exp[3];
      $this->settings['modes']=$modes;
     }
     
    }
    break;
   case "433": //Nickname is already in use.
    if($spamserv) {
     $this->cache['spamserv_nick']=$this->cache['spamserv_nick']."_";
     $this->spamserv_send("NICK ".$this->cache['spamserv_nick']);
    } else {
     $this->cache['botnick']=$this->cache['botnick']."_";
     $this->send("NICK ".$this->cache['botnick']);
    }
    break;
   case "JOIN":
    if($spamserv) break;
    $this->recv_join($from,$tokens[1]);
    break;
   case "PART":
    if($spamserv) break;
    $this->recv_part($from,$tokens[1],$tokens[2]);
    break;
   case "QUIT":
    if($spamserv) break;
    $this->recv_quit($from,$tokens[1]);
    break;
   case "KICK":
    if($spamserv) {
     if(strtolower($tokens[2]) == strtolower($this->cache['spamserv_nick'])) {
      $this->spamserv_kicked($from,$tokens[1],$tokens[2],$tokens[3]);
     }
     break;
    }
    if(strtolower($tokens[2]) == strtolower($this->cache['botnick'])) {
     $this->send("JOIN ".$tokens[1]);
    }
    $this->recv_kick($from,$tokens[1],$tokens[2],$tokens[3]);
    break;
   case "NICK":
    if($spamserv && strtolower($from['nick']) == strtolower($this->cache['spamserv_nick'])) {
     $this->cache['spamserv_nick']=$tokens[1];
     unset($this->cache['spamserv_newnick']);
     if($this->cache['spamserv_nickchange_part']) {
      foreach(explode(" ",$this->cache['spamserv_nickchange_part']) as $chan) {
       if($chan != "") $this->spamserv_send("JOIN ".$chan);
      }
      unset($this->cache['spamserv_nickchange_part']);
     }
    } elseif(!$spamserv && strtolower($from['nick']) == strtolower($this->cache['nick'])) {
     $this->cache['botnick']=$tokens[1];
     unset($this->cache['newnick']);
     if($this->cache['nickchange_part']) {
      foreach(explode(" ",$this->cache['nickchange_part']) as $chan) {
       if($chan != "") $this->send("JOIN ".$chan);
      }
      unset($this->cache['nickchange_part']);
     }
    }
    if($spamserv) break;
    $this->recv_nick($from,$tokens[1]);
    break;
   case "MODE":
    if($spamserv) break;
    $this->recv_mode($from,$tokens);
    break;
   case "PRIVMSG":
    if($spamserv) {
     if($tokens[1][0] != "#") {
      $this->recv_privmsg($from,$tokens[1],$tokens[2],true);
     }
     break;
    }
    $this->recv_privmsg($from,$tokens[1],$tokens[2]);
    break;
   case "NOTICE":
    if($spamserv && $tokens[1][0] == "#") {
     break;
    }
    $this->recv_notice($from,$tokens[1],$tokens[2],$spamserv);
    break;
   case "TOPIC":
    if($spamserv) break;
    $this->recv_topic($from,$tokens[1],$tokens[2],$tokens[3]);
    break;
   case "INVITE":
    if($spamserv) break;
    $this->recv_invite($from,$tokens[2]);
    break;
   case "332":
    if($spamserv) break;
    $this->recv_332($tokens); // TOPIC
    break;
   case "354":
    $this->recv_354($tokens); // WHO
    break;
   case "324":
    if($spamserv) break;
    $this->recv_324($tokens); // MODES
    break;
   case "315":
    $this->recv_315($tokens); // END WHO
    break;
   case "367":
    if($spamserv) break;
    $this->recv_367($tokens); // BANS
    break;
   case "471":
   case "473":
   case "474":
   case "475":
    if($spamserv && $this->cache['active'] && $this->cache['users'][strtolower($this->cache['botnick'])]['channel'][strtolower($tokens[2])]['o']) {
     $this->send("INVITE ".$this->cache['spamserv_nick']." ".$tokens[2]);
    } elseif(!$spamserv) {
     $rejoin['time']=time();
     $rejoin['chan']=$tokens[2];
     $this->rejoin[]=$rejoin;
    }
    break;
   case "437":
    if($this->cache[($spamserv ? 'spamserv_' : '').'newnick']) {
     $this->cache[($spamserv ? 'spamserv_' : '').'nickchange_part'].=' '.$tokens[2];
     if($spamserv) {
      $this->spamserv_send("PART ".$tokens[2]);
      $this->spamserv_send("NICK ".$this->cache['spamserv_newnick']);
     } else {
      $this->send("PART ".$tokens[2]);
      $this->send("NICK ".$this->cache['newnick']);
     }
    }
    break;
    
  }
 }
 
  
 function startup($spamserv = false) {
  if($spamserv) {
   $this->spamserv_send("MODE ".$this->cache['spamserv_nick']." +inIcd"); // We set mode +d (DEAF) here, because we get everything we need on the main Bot uplink.
   foreach ($this->channel as $chanid => $chan) {
    if($chan['disabled'] == 0 && $chan['spamserv'] == 1) {
     $this->spamserv_send("JOIN ".$chan['name']);
    }
   }
   $this->spamserv['active']=true;
  } else {
   $modes = $this->settings['umodes'];
   $this->cache['users']=array();
   $this->cache['channel']=array();
   if($modes[0] != "+") $modes="+".$modes;
   $this->send("MODE ".$this->cache['botnick']." ".$modes);
   foreach ($this->channel as $chanid => $chan) {
    if($chan['disabled'] == 0 && $chan['present'] == 1) {
     $this->send("JOIN ".$chan['name']);
    }
   }
   $this->cache['active']=true;
  }
 }
 
 function splithost($hostmask) {
  $exp=explode("!",$hostmask,2);
  if(count($exp) > 1) {
   $ret['nick']=$exp[0];
   $expb = explode("@",$exp[1],2);
   $ret['ident']=$expb[0];
   $ret['host']=$expb[1];
   $ret['user']=true;
  } else {
   //Server
   $ret['user']=false;
   $ret['host']=$exp[0];
  }
  return $ret;
 }
 
 function getauth($nick,$function,$params,$addauth = false) {
  $usernode = &$this->cache['users'][strtolower($nick)];
  if($usernode['auth']) {
   if($addauth) array_push($params,$usernode['auth']);
   call_user_func_array($function,$params);
  } else {
   $entry['type']=3;
   $entry['idx'] = 3;
   $entry['checksum']=rand(1,999);
   $entry['timeout']=time()+10;
   $entry['function'] = $function;
   $entry['params'] = $params;
   $entry['nick'] = $nick;
   $entry['addauth'] = $addauth;
   $this->cache['who'][]=$entry;
   if($this->settings['loadbalance'] && $this->spamserv['active']) {
    $this->spamserv_send("WHO ".$nick.",".$entry['checksum']." %tuhna,".$entry['checksum']);
   } else {
    $this->send("WHO ".$nick.",".$entry['checksum']." %tuhna,".$entry['checksum']);
   }
  }
 }
 
 function recheckall($chan,$function,$params,$addonchan = false) {
  $entry['idx']=3;
  $entry['type']=4;
  $entry['checksum']=rand(1,999);
  $entry['timeout']=time()+10;
  $entry['function'] = $function;
  $entry['params'] = $params;
  $entry['nick'] = $nick;
  $entry['chan'] = $chan;
  $entry['addonchan'] = $addonchan;
  $this->cache['who'][]=$entry;
  $this->send("WHO ".$chan.",".$entry['checksum']." d%tuhnaf,".$entry['checksum']);
 }
 
 function get_iprange($ip,$function,$params) {
  $entry['ipscan'] = true;
  $entry['type']=5;
  $entry['checksum']=rand(1,999);
  $entry['timeout']=time()+10;
  $entry['function'] = $function;
  $entry['params'] = $params;
  $this->cache['who'][]=$entry;
  $this->send("WHO ".$ip." id%tuhna,".$entry['checksum']);
 }
 
 function checkuser($user,$function,$params,$addauth = false,$via_spamserv = false) {
  if(($id=$this->user_name[strtolower($user)]) && $function) {
   if($addauth) array_push($params,$this->user[$id]['user']);
   if($function) call_user_func_array($function,$params);
  } else {
   $entry['idx'] = 1;
   $entry['function'] = $function;
   $entry['params'] = $params;
   $entry['addauth'] = $addauth;
   $this->cache['accinfo'][]=$entry;
   $this->send("PRIVMSG AuthServ :accountinfo *".$user);
  }
 }
 
 function rejoin_timer() {
  if(is_array($this->rejoin) && count($this->rejoin) > 0) {
   foreach($this->rejoin as $id => $entry) {
    if($entry['time'] + 60 < time()) {
     $rejoin=$entry;
     break;
    }
   }
   if(isset($rejoin)) {
    $this->send("JOIN ".$entry['chan']);
    unset($this->rejoin[$id]);
   }
  }
  timer(5,array(&$this,"rejoin_timer"),array());
 }
 
 function check_validation($manuell = false) {
  foreach ($this->user as $id => &$user) {
   if($user['valid'] - time() < (60*60*24*4) && ($user['valid'] - time() > (0-(60*60*24*7)) || $user['valid'] == 0)) {
    $tmp[]=&$user;
   }
  }
  usort($tmp,"sort_by_validtime");
  $max=MAXCHECKPERHOUR;
  if($manuell) $max = $manuell;
  $i=0;
  foreach($tmp as $id => &$user) {
   $i++;
   if(MOD_SPAMSERV) {
    if($i > ($max * 2)) break;
    $this->checkuser($user['user'],false,false,false,($i > $max));
   } else {
    if($i>$max) break;
    $this->checkuser($user['user'],false,false);
   }
  }
  if(!$manuell) timer((60*60),array(&$this,"check_validation"),array());
 }
 
 function tidy_up() {
  timer((60*10),array(&$this,"tidy_up"),array());
  unset($this->botwar); //free memory
  $this->botwar=array();
  foreach($this->cache['channel'] as $chan => &$channel) {
   foreach($channel['botnet'] as $hash => $botnet) {
    if($botnet['valid'] < time()) unset($channel['botnet'][$hash]); //free memory
   }
  }
  if(date('d') != $this->stats['day']) {
   $this->stats['recv_yesterday']=$this->stats['recv2'];
   $this->stats['send_yesterday']=$this->stats['send2'];
   $this->stats['recv2']=0;
   $this->stats['send2']=0;
   $this->stats['day']=date('d');
  }
  //Create a memory dump (if the bot crashs)
  if(CREATEDUMP) {
   $dump=array();
   $dump['channel']=&$this->channel;
   $dump['channame']=&$this->channel_name;
   $dump['user']=&$this->user;
   $dump['username']=&$this->user_name;
   $dump['chanuser']=&$this->chanuser;
   $dump['chanuser_fast']=&$this->chanuser_fast;
   $dump['bans']=&$this->bans;
   $dump['bans_chan']=&$this->bans_chan;
   $dumpstr=serialize($dump);
   $handle=fopen("memorydump.dump","w");
   fwrite($handle,$dumpstr);
   fclose($handle);
  }
 }
 
 function recv_354($tokens) {
  foreach ($this->cache['who'] as $id => $who) { // get first who in queue
   if($tokens[2] == $who['checksum']) break;
  }
  $tokens[2]=$who['type'];
  if($tokens[2] == "1") {
   if(!$this->cache['users'][strtolower($tokens[6])]) {
    $entry['nick'] = $tokens[6];
    $entry['host'] = $tokens[5];
    $entry['ident']=$tokens[4];
    $this->cache['users'][strtolower($tokens[6])] = $entry;
   }
   if($tokens[8] != "0" && !$this->cache['users'][strtolower($tokens[6])]['auth']) {
    $this->cache['users'][strtolower($tokens[6])]['auth'] = $tokens[8];
   }
   unset($entry);
   $entry['o']=false;
   $entry['v']=false;
   for($i=0;$i<strlen($tokens[7]);$i++) {
    if($tokens[7][$i] == "@") $entry['o']=true;
    if($tokens[7][$i] == "+") $entry['v']=true;
   }
   $entry['joined']=true;
   $this->cache['users'][strtolower($tokens[6])]['channel'][strtolower($tokens[3])]=$entry;
   $this->cache['channel'][strtolower($tokens[3])]['users'][strtolower($tokens[6])]=$entry;
  } elseif($tokens[2] == "2" || $tokens[2] == "3") {
   $from['nick'] = $tokens[5];
   $from['host'] = $tokens[4];
   $from['ident']= $tokens[3];
   $from['auth'] = $tokens[6];
   if((!$this->cache['users'][strtolower($from['nick'])] || !$this->cache['users'][strtolower($from['nick'])]['nick']) && $tokens[2] == "2") {
    if($this->cache['users'][strtolower($from['nick'])]) {
     $entry=$this->cache['users'][strtolower($from['nick'])];
    }
    $entry['nick'] = $from['nick'];
    $entry['host'] = $from['host'];
    $entry['ident']=$from['ident'];
    $this->cache['users'][strtolower($from['nick'])] = $entry;
   }
   if($from['auth'] != "0" && !$this->cache['users'][strtolower($from['nick'])]['auth'] && $this->cache['users'][strtolower($from['nick'])]) {
    $this->cache['users'][strtolower($from['nick'])]['auth'] = $from['auth'];
   }
   if($this->cache['users'][strtolower($from['nick'])]['auth']) {
    $from['auth']=$this->cache['users'][strtolower($from['nick'])]['auth'];
   }
   switch ($who['idx']) {
    case "1":
     $this->recv_join_who($from,$who['chan']);
     break;
    case "2":
     $this->functions->irc_privmsg($from,$who['chan'],$who['text'],$who['spamserv']);
     break;
    case "3":
     if(strtolower($from['nick']) == strtolower($who['nick'])) {
      $params = $who['params'];
      if($who['addauth']) {
       $auth = $from['auth'];
       if($auth == 0) $auth = false;
       array_push($params,$auth);
      }
      call_user_func_array($who['function'],$params);
      $this->cache['who'][$id]['found']++;
     }
     break;
    case "5":
     $this->functions->irc_notice($from,$who['chan'],$who['text']);
     break;
   }
  } elseif($tokens[2] == "4") {
   $entry['o']=false;
   $entry['v']=false;
   for($i=0;$i<strlen($tokens[6]);$i++) {
    if($tokens[6][$i] == "@") $entry['o']=true;
    if($tokens[6][$i] == "+") $entry['v']=true;
    if($tokens[6][$i] == "<") $entry['invisible']=true;
   }
   $entry['joined']=true;
   $entryb['nick'] = $tokens[5];
   $entryb['host'] = $tokens[4];
   $entryb['ident']=$tokens[3];
   if(!$this->cache['users'][strtolower($tokens[5])] && !$entry['invisible']) {
    $this->cache['users'][strtolower($tokens[5])] = $entryb;
   }
   if($tokens[7] != "0" && !$this->cache['users'][strtolower($tokens[5])]['auth']) {
    $this->cache['users'][strtolower($tokens[5])]['auth'] = $tokens[7];
   }
   if($tokens[7] != "0") $entryb['auth']=$tokens[7];
   if($this->cache['users'][strtolower($entryb['nick'])]['auth']) {
    $entryb['auth']=$this->cache['users'][strtolower($entryb['nick'])]['auth'];
   }
   if(!$entry['invisible']) {
    $this->cache['users'][strtolower($tokens[5])]['channel'][strtolower($who['chan'])]=$entry;
    $this->cache['channel'][strtolower($who['chan'])]['users'][strtolower($tokens[5])]=$entry;
   }
   $entry['nick']=$entryb['nick'];
   $entry['host']=$entryb['host'];
   $entry['ident']=$entryb['ident'];
   $entry['auth']=$entryb['auth'];
   $this->cache['who'][$id]['onchan'][]=$entry;
  } elseif($tokens[2] == "5") {
   $entry['nick'] = $tokens[5];
   $entry['host'] = $tokens[4];
   $entry['ident']=$tokens[3];
   if($tokens[6] != "0" && !$this->cache['users'][strtolower($tokens[5])]['auth']) {
    $this->cache['users'][strtolower($tokens[5])]['auth'] = $tokens[6];
   }
   if($tokens[6] != "0") $entry['auth']=$tokens[6];
   if($this->cache['users'][strtolower($entry['nick'])]['auth']) {
    $entry['auth']=$this->cache['users'][strtolower($entryb['nick'])]['auth'];
   }
   $entry['channel']=&$this->cache['users'][strtolower($tokens[5])]['channel'];
   $this->cache['who'][$id]['onchan'][]=$entry;
  }
 }
 
 function recv_315($tokens) {
  $exp=explode(",",$tokens[2]);
  foreach ($this->cache['who'] as $id => $who) { // get first who in queue
   if(count($exp) < 2 || $exp[1] == $who['checksum']) {
    unset($this->cache['who'][$id]);
    break;
   }
   if($who['timeout'] < $time) unset($this->cache['who'][$id]);
  }
  $exp[1]=$who['type'];
  if($exp[1] == "1") {
  } else if($exp[1] == "2" || $exp[1] == "3") {
   if($who['idx'] == "3" && !$who['found']) {
    if($who['addauth']) array_push($who['params'],false);
    array_push($who['params'],true);
    call_user_func_array($who['function'],$who['params']);
   }
  } else if($exp[1] == "4") {
   switch ($who['idx']) {
    case "3":
     $params = $who['params'];
     if($who['addonchan']) $params[]=$who['onchan'];
     call_user_func_array($who['function'],$params);
     break;
   }
  } else if($exp[1] == "5") { //It's an IP Scan!
   $params = $who['params'];
   $params[]=$who['onchan'];
   call_user_func_array($who['function'],$params);
  }
 }
 
 function recv_367($tokens) {
  $chan = $tokens[2];
  $ban = $tokens[3];
  $entry['user'] = $tokens[4];
  $entry['time'] = $tokens[5];
  $this->cache['channel'][strtolower($chan)]['bans'][strtolower($ban)]=$entry;
 }
 
 function recv_324($tokens) {
  $chan = $tokens[2];
  $add = true;
  $parc = 3;
  for($i=0;$i<strlen($tokens[3]);$i++) {
   switch ($tokens[3][$i]) {
    case "+":
     $add=true;
     break;
    case "-":
     $add=true;
     break;
    case "l":
    case "k":
    case "A":
    case "U":
     $parc++;
     $this->cache['channel'][strtolower($chan)]['modes'][$tokens[3][$i]] = ($add ? $tokens[$parc] : false);
     break;
    default:
     $this->cache['channel'][strtolower($chan)]['modes'][$tokens[3][$i]] = $add;
     break;
   }
  }
 }
 
 function recv_332($tokens) {
  $chan=$tokens[2];
  $topic=$tokens[3];
  $this->cache['channel'][strtolower($chan)]['topic']=$topic;
 }
 
 function recv_topic($from,$chan,$topic) {
  if($from['user']) {
   if($this->botwar[$from['nick']]) {
    if(time() - $this->botwar[$from['nick']]['time'] > 2) {
     $this->botwar[$from['nick']]['time']=time();
     $this->botwar[$from['nick']]['count']=1;
     $this->botwar[$from['nick']]['noticed']=false;
    } else {
     $this->botwar[$from['nick']]['count']++;
    }
   } else {
    $this->botwar[$from['nick']]['time']=time();
    $this->botwar[$from['nick']]['count']=1;
    $this->botwar[$from['nick']]['noticed']=false;
   }
   if(($this->botwar[$from['nick']]['count'] > 10 && $this->botwar[$this->cache['botnick']]['count'] > 5) && $from['nick'] != $this->cache['botnick']) {
    $this->botwar[$from['nick']]['time']=time();
    if(!$this->botwar[$from['nick']]['noticed']) {
     $this->botwar[$from['nick']]['noticed']=true;
     $this->send("NOTICE @".$chan." :4BOTWAR DETECTED! Please check the channel configuration! ".($this->settings['botwar_alert'] ? "a supporter has been informed to help you preventing botwars in the future." : ""));
     if($this->settings['botwar_alert']) {
      $this->send("PRIVMSG ".$this->settings['botwar_alert']." :4BOTWAR ALERT: topic change botwar in ".$chan." detected. (opponent: ".$from['nick'].") Please join and help them preventing Botwars.");
     }
    }
   } elseif($from['nick'] != $this->cache['botnick']) {
    $this->functions->irc_topic($from,$chan,$topic);
   }
  }
  $this->cache['channel'][strtolower($chan)]['topic']=$topic;
 }
 
 function recv_join($from,$chan) {
  if($from['nick'] == $this->cache['botnick']) {
   //Bot joins a channel
   //maybe thats too much traffic? We mustn't exceed out server send queue!!!
   
   //new WHO handling - We need to add a entry in the who queue.
   $entry['type']=1;
   $entry['timeout']=time()+10;
   $entry['checksum']=rand(1,999);
   $this->cache['who'][]=$entry;
   $this->send("WHO ".$chan.",".$entry['checksum']." %tcuhnaf,".$entry['checksum']);
   $this->send("MODE ".$chan); //request channel modes
   $this->send("MODE ".$chan." +b"); //request banlist
  } else {
   //User joins a channel
   if($this->cache['users'][strtolower($from['nick'])] && $this->cache['users'][strtolower($from['nick'])]['auth']) {
    $entry['o']=false;
    $entry['v']=false;
    $entry['joined']=true;
    $this->cache['users'][strtolower($from['nick'])]['channel'][strtolower($chan)]=$entry;
    $this->cache['channel'][strtolower($chan)]['users'][strtolower($from['nick'])]=$entry;
    $this->functions->irc_join($from,$chan);
   } else {
    $entry['type']=2;
    $entry['checksum']=rand(1,999);
    $entry['idx'] = 1;
	   $entry['chan'] = $chan;
	   $entry['timeout']=time()+10;
    $this->cache['who'][]=$entry;
    $this->send("WHO ".$from['nick'].",".$entry['checksum']." %tuhna,".$entry['checksum']);
   }
  }
 }
 
 function recv_join_who($from,$chan) {
  if(!$this->cache['users'][strtolower($from['nick'])]['channel'][strtolower($chan)]) {
   $entry['o']=false;
   $entry['v']=false;
  } else {
   $entry=$this->cache['users'][strtolower($from['nick'])]['channel'][strtolower($chan)];
  }
  $entry['joined']=true;
  $this->cache['users'][strtolower($from['nick'])]['channel'][strtolower($chan)]=$entry;
  $this->cache['channel'][strtolower($chan)]['users'][strtolower($from['nick'])]=$entry;
  $this->functions->irc_join($from,$chan);
 }
 
 function recv_part($from,$chan,$reason) {
  $this->functions->irc_part($from,$chan,$reason);
  unset($this->cache['users'][strtolower($from['nick'])]['channel'][strtolower($chan)]);
  unset($this->cache['channel'][strtolower($chan)]['users'][strtolower($from['nick'])]);
  if(count($this->cache['users'][strtolower($from['nick'])]['channel']) == 0) {
   unset($this->cache['users'][strtolower($from['nick'])]);
  }
  if(strtolower($from['nick']) == strtolower($this->cache['botnick'])) {
   foreach($this->cache['channel'][strtolower($chan)]['users'] as $uid => $user) {
    unset($this->cache['users'][strtolower($user)]['channel'][strtolower($chan)]);
    if(count($this->cache['users'][strtolower($user)]['channel']) == 0) {
     unset($this->cache['users'][strtolower($user)]);
    }
   }
   unset($this->cache['channel'][strtolower($chan)]);
  } else {
   if(!$this->cache['channel'][strtolower($chan)]['users'][strtolower($this->cache['botnick'])]['o']) {
    if(count($this->cache['channel'][strtolower($chan)]['users']) == 1) {
     $this->send("PART ".$chan." :rejoin to get op");
     $this->send("JOIN ".$chan);
     $cid=$this->channel_name[strtolower($chan)];
     $channel=&$this->channel[$cid];
     if($channel['spamserv']) {
      $this->spamserv_send("JOIN ".$chan);
     }
    } elseif(count($this->cache['channel'][strtolower($chan)]['users']) == 2 && MOD_SPAMSERV && $this->cache['channel'][strtolower($chan)]['users'][strtolower($this->cache['spamserv_nick'])]) {
     $this->spamserv_send("PART ".$chan." :rejoin to get op");
    }
   }
  }
 }
 
 function recv_quit($from,$reason) {
  $this->functions->irc_quit($from,$reason);
  foreach ($this->cache['users'][strtolower($from['nick'])]['channel'] as $s_chan => $c_entry) {
   unset($this->cache['users'][strtolower($from['nick'])]['channel'][$s_chan]);
   unset($this->cache['channel'][$s_chan]['users'][strtolower($from['nick'])]);
   if(!$this->cache['channel'][$s_chan]['users'][strtolower($this->cache['botnick'])]['o']) {
    if(count($this->cache['channel'][$s_chan]['users']) == 1) {
     $this->send("PART ".$s_chan." :rejoin to get op");
     $this->send("JOIN ".$s_chan);
     $cid=$this->channel_name[$s_chan];
     $channel=&$this->channel[$cid];
     if($channel['spamserv']) {
      $this->spamserv_send("JOIN ".$s_chan);
     }
    } elseif(count($this->cache['channel'][$s_chan]['users']) == 2 && MOD_SPAMSERV && $this->cache['channel'][$s_chan]['users'][strtolower($this->cache['spamserv_nick'])]) {
     $this->spamserv_send("PART ".$s_chan." :rejoin to get op");
    }
   }
  }
  unset($this->cache['users'][strtolower($from['nick'])]);
 }
 
 function recv_kick($from,$chan,$target,$reason) {
  $this->functions->irc_kick($from,$chan,$target,$reason);
  unset($this->cache['users'][strtolower($target)]['channel'][strtolower($chan)]);
  unset($this->cache['channel'][strtolower($chan)]['users'][strtolower($target)]);
  if(count($this->cache['users'][strtolower($target)]['channel']) == 0) {
   unset($this->cache['users'][strtolower($target)]);
  }
  if(strtolower($target) == strtolower($this->cache['botnick'])) {
   foreach($this->cache['channel'][strtolower($chan)]['users'] as $uid => $user) {
    unset($this->cache['users'][strtolower($user)]['channel'][strtolower($chan)]);
    if(count($this->cache['users'][strtolower($user)]['channel']) == 0) {
     unset($this->cache['users'][strtolower($user)]);
    }
   }
   unset($this->cache['channel'][strtolower($chan)]);
  } else {
   if(!$this->cache['channel'][strtolower($chan)]['users'][strtolower($this->cache['botnick'])]['o']) {
    if(count($this->cache['channel'][strtolower($chan)]['users']) == 1) {
     $this->send("PART ".$chan." :rejoin to get op");
     $this->send("JOIN ".$chan);
     $cid=$this->channel_name[strtolower($chan)];
     $channel=&$this->channel[$cid];
     if($channel['spamserv']) {
      $this->spamserv_send("JOIN ".$chan);
     }
    } elseif(count($this->cache['channel'][strtolower($chan)]['users']) == 2 && MOD_SPAMSERV && $this->cache['channel'][strtolower($chan)]['users'][strtolower($this->cache['spamserv_nick'])]) {
     $this->spamserv_send("PART ".$chan." :rejoin to get op");
    }
   }
  }
 }
 
 function recv_nick($from,$nick) {
  if(strtolower($from['nick']) != strtolower($nick)) {
   foreach ($this->cache['users'][strtolower($from['nick'])]['channel'] as $s_chan => $c_entry) {
    $this->cache['channel'][$s_chan]['users'][strtolower($nick)] = $this->cache['channel'][$s_chan]['users'][strtolower($from['nick'])];
    unset($this->cache['channel'][$s_chan]['users'][strtolower($from['nick'])]);
   }
   $this->cache['users'][strtolower($nick)] = $this->cache['users'][strtolower($from['nick'])];
   $this->cache['users'][strtolower($nick)]['nick'] = $nick;
   unset($this->cache['users'][strtolower($from['nick'])]);
  }
  if($from['nick'] == $this->cache['botnick']) {
   $this->cache['botnick'] = $nick;
  }
 }
 
 function recv_invite($from,$chan) {
  if($cid = $this->channel_name[strtolower($chan)]) {
   $channel = &$this->channel[$cid];
   if($channel['disabled'] == 0) {
    $this->send("JOIN ".$chan);
   } elseif($channel['allowinvite']) {
    $channel['disabled']=0;
    $chhanel['allowinvite']=0;
    $channel['update']=true;
    $this->send("JOIN ".$chan);
    if($this->settings['support_chan']) {
     $this->send("PRIVMSG ".$this->settings['support_chan']." :registered ".$chan); //TODO: gescheite meldung ^^
    }
   }
  }
 }
 
 function recv_mode($from,$tokens) {
  $target = $tokens[1];
  if($target[0] == "#") {
   $chan=$target;
   $add = true;
   $parc = 2;
   for($i=0;$i<strlen($tokens[2]);$i++) {
    switch ($tokens[2][$i]) {
     case "+":
      $add=true;
      break;
     case "-":
      $add=false;
      break;
     case "o":
     case "v":
      $parc++;
      $this->cache['channel'][strtolower($chan)]['users'][strtolower($tokens[$parc])][$tokens[2][$i]]=$add;
      $this->cache['users'][strtolower($tokens[$parc])]['channel'][strtolower($chan)][$tokens[2][$i]]=$add;
      if(strtolower($tokens[$parc]) == strtolower($this->cache['botnick'])) {
       $this->send("MODE ".$chan);
       if(MOD_SPAMSERV && $this->cache['channel'][strtolower($chan)]['users'][strtolower($this->cache['spamserv_nick'])]) {
       	$this->send("MODE ".$chan." +o ".$this->cache['spamserv_nick']);
	   }
	  } elseif(MOD_SPAMSERV && strtolower($tokens[$parc]) == strtolower($this->cache['spamserv_nick'])) {
       if($this->cache['channel'][strtolower($chan)]['users'][strtolower($this->cache['botnick'])]) {
       	$this->spamserv_send("MODE ".$chan." +o ".$this->cache['botnick']);
	   }
	  }
      break;
     case "b":
      $parc++;
      if($add) {
       $entry['user'] = $from['nick'];
       $entry['time'] = time();
       $this->cache['channel'][strtolower($chan)]['bans'][strtolower($tokens[$parc])]=$entry;
      } else {
       unset($this->cache['channel'][strtolower($chan)]['bans'][strtolower($tokens[$parc])]);
      }
     case "l":
     case "k":
     case "A":
     case "U":
      $parc++;
      $this->cache['channel'][strtolower($chan)]['modes'][$tokens[2][$i]] = ($add ? $tokens[$parc] : false);
      break;
     default:
      $this->cache['channel'][strtolower($chan)]['modes'][$tokens[2][$i]] = $add;
      break;
    }
   }
   if($from['user']) {
    if($this->botwar[$from['nick']]) {
     if(time() - $this->botwar[$from['nick']]['time'] > 2) {
      $this->botwar[$from['nick']]['time']=time();
      $this->botwar[$from['nick']]['count']=1;
      $this->botwar[$from['nick']]['noticed']=false;
     } else {
      $this->botwar[$from['nick']]['count']++;
     }
    } else {
     $this->botwar[$from['nick']]['time']=time();
     $this->botwar[$from['nick']]['count']=1;
     $this->botwar[$from['nick']]['noticed']=false;
    }
    if(($this->botwar[$from['nick']]['count'] > 10 && $this->botwar[$this->cache['botnick']]['count'] > 5) && strtolower($from['nick']) != strtolower($this->cache['botnick'])) {
     $this->botwar[$from['nick']]['time']=time();
     if(!$this->botwar[$from['nick']]['noticed']) {
      $this->botwar[$from['nick']]['noticed']=true;
      $this->send("NOTICE @".$chan." :4BOTWAR DETECTED! Please check the channel configuration! ".($this->settings['botwar_alert'] ? "a supporter has been informed to help you preventing botwars in the future." : ""));
      if($this->settings['botwar_alert']) {
       $this->send("PRIVMSG ".$this->settings['botwar_alert']." :4BOTWAR ALERT: mode change botwar in ".$chan." detected. (opponent: ".$from['nick'].") Please join and help them preventing Botwars.");
      }
     }
    } else if(strtolower($from['nick']) != strtolower($this->cache['botnick'])) {
     $modes=array_slice($tokens,2,count($tokens));
     $modes=implode(" ",$modes);
     $this->functions->irc_mode($from,$chan,$modes);
    }
   }
  } else {
   //Usermode (we won't need that)
  }
 }
 
 function recv_privmsg($from,$target,$text,$spamserv = false) {
  if($target[0] == "#") {
   $this->functions->irc_privmsg($from,$target,$text,$spamserv);
  } else {
   if($this->cache['users'][strtolower($from['nick'])]['auth'] || $from['nick'] == "ChanServ") {
    $this->functions->irc_privmsg($from,$target,$text,$spamserv);
   } else {
    $entry['idx'] = 2;
    $entry['type']=3;
    $entry['checksum']=rand(1,999);
    $entry['timeout']=time()+10;
    $entry['chan'] = $target;
    $entry['text'] = $text;
    $entry['spamserv']=$spamserv;
    $this->cache['who'][]=$entry;
    $this->send("WHO ".$from['nick'].",".$entry['checksum']." \%tuhna,".$entry['checksum']);
   }
  }
 }
 
 function recv_notice($from,$target,$text,$spamserv=false) {
  if(strtolower($from['nick']) == "authserv") {
   if(substr($text,0,strlen("Account")) == "Account") {
    foreach ($this->cache['accinfo'] as $id => $accinfo) {
     if(substr($text,0,strlen("Account information")) != "Account information") {
      array_push($accinfo['params'],true);
      //user existiert nicht!!!
      $auth=explode(" ",$text);
      $auth=substr($auth[1],1,-1);
      if($uid = $this->user_name[strtolower($auth)]) {
       $conn=$this->connectmysql();
       mysql_query("DELETE FROM `".TABLENAME."chanuser` WHERE `uid` = '".$uid."'");
       foreach($this->chanuser as $cuid => $chanuser) {
        if($chanuser['uid'] == $uid) {
         unset($this->chanuser_fast[$chanuser['cid'].'-'.$uid]);
         if($chanuser['access'] == 500) {
          $channel=&$this->channel[$chanuser['cid']];
          $channel['disabled']=1;
          mysql_query("UPDATE ".TABLENAME."channel SET `disabled` = '1' WHERE `id` = ".$channel['id']);
          $this->send("PART ".$channel['name']." :Owner Account unregistered.");
         }
         unset($this->chanuser[$cuid]);
        }
       }
       mysql_query("DELETE FROM `".TABLENAME."user` WHERE `id` = '".$uid."'");
       unset($this->user[$uid]);
       if($dnrid=$this->dnrlist_fast['account'][strtolower($auth)]) {
        unset($this->dnrlist[$dnrid],$this->dnrlist_fast['account'][strtolower($auth)]);
        mysql_query("DELETE FROM `".TABLENAME."dnrlist` WHERE `account` = '".mysql_real_escape_string($auth)."'");
       }
       $this->disconnectmysql($conn);
      }
     } else {
      $auth=explode(" ",$text);
      $auth=substr($auth[3],1,-2);
      if($accinfo['addauth']) array_push($accinfo['params'],$auth);
      $userid=$this->user_name[strtolower($auth)];
      if($userid) {
       $this->cache['authuser']=$this->user[$userid]['id'];
      } else {
       $this->cache['authuser']=false;
      }
     }
     if($accinfo['function']) {
      call_user_func_array($accinfo['function'],$accinfo['params']);
     }
     unset($this->cache['accinfo'][$id]);
     break;
    }
   }
   if(substr($text,0,strlen("  Last seen:")) == "  Last seen:" && $this->cache['authuser']) {
    $seen=substr($text,strlen("  Last seen:")+1,strlen($text));
    $user=&$this->user[$this->cache['authuser']];
    $seen=str_replace(" ","",$seen);
    $seen=str_replace("Rightnow!","",$seen);
    $seen=str_replace("and","",$seen);
    $seen=str_replace("years","y",$seen);
    $seen=str_replace("year","y",$seen);
    $seen=str_replace("weeks","w",$seen);
    $seen=str_replace("week","w",$seen);
    $seen=str_replace("days","d",$seen);
    $seen=str_replace("day","d",$seen);
    $seen=str_replace("hours","h",$seen);
    $seen=str_replace("hour","h",$seen);
    $seen=str_replace("minutes","m",$seen);
    $seen=str_replace("minute","m",$seen);
    $seen=str_replace("seconds","s",$seen);
    $duration=str_replace("second","s",$seen);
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
        $mult=0;
       break;
      }
      $dur=$dur+($str*$mult);
      $str="";
     }
    }
    $dur=$dur+$str;
    $valid=($this->settings['account_expire'] ? $this->settings['account_expire'] : (60*60*24*7*4*3))-$dur;
    $user['valid']=time()+$valid; 
    $user['update']=true;
   }
  } else if($spamserv) {
   return false;
  } else if($from['user']) {
   if($this->cache['users'][strtolower($from['nick'])]['auth'] || $from['nick'] == "ChanServ") {
    $this->functions->irc_notice($from,$target,$text);
   } else {
    $entry['idx'] = 5;
    $entry['type']=3;
    $entry['checksum']=rand(1,999);
    $entry['timeout']=time()+10;
    $entry['chan'] = $target;
    $entry['text'] = $text;
    $this->cache['who'][]=$entry;
    $this->send("WHO ".$from['nick'].",".$entry['checksum']." \%tuhna,".$entry['checksum']);
   }
  }
 }
 
 function spamserv_kicked($from,$chan,$target,$reason) {
  //TODO: write function!
 }
  
 function install() {
  $this->settings['log_level']['normal'] = true;
  $this->settings['log_level']['ircraw'] = true;
  $this->settings['log_level']['start'] = true;
  $this->settings['log_level']['warning'] = true;
  $this->settings['log_level']['error'] = true;
  $this->debug("no configuration found. starting config helper...\n","warning");
  $fp = fopen("php://stdin", "r");
  if(!$fp) {
   $this->debug("ERROR reading stdin\n","error");
   die();
  }
  shell_color(BLUE,BLACK);
  echo"[";
  shell_color(CYAN,BLACK);
  echo"MySQL";
  shell_color(BLUE,BLACK);
  echo"]\n";
  shell_color(GREEN,BLACK);
  echo"Host: [localhost] ";
  shell_color(NORMAL,BLACK);
  $line = fgets($fp, 4096);
  $line = str_replace("\n","",$line);
  $line = str_replace("\r","",$line);
  if($line == "") $line="localhost";
  $mysql['host']=$line;
  shell_color(GREEN,BLACK);
  echo"User: ";
  shell_color(NORMAL,BLACK);
  $line="";
  while($line == "") {
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
  }
  $mysql['user']=$line;
  shell_color(GREEN,BLACK);
  echo"Password: ";
  shell_color(NORMAL,BLACK);
  $line="";
  while($line == "") {
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
  }
  $mysql['pass']=$line;
  shell_color(GREEN,BLACK);
  echo"Database: ";
  shell_color(NORMAL,BLACK);
  $line="";
  while($line == "") {
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
  }
  $mysql['base']=$line;
  echo"\n";
  shell_color(BLUE,BLACK);
  echo"[";
  shell_color(CYAN,BLACK);
  echo"IRC";
  shell_color(BLUE,BLACK);
  echo"]\n";
  shell_color(GREEN,BLACK);
  echo"Server: [localhost:6667] ";
  shell_color(NORMAL,BLACK);
  $line = fgets($fp, 4096);
  $line = str_replace("\n","",$line);
  $line = str_replace("\r","",$line);
  if($line == "") $line = "localhost:6667";
  $irc['server']=$line;
  shell_color(GREEN,BLACK);
  echo"Server password: [] ";
  shell_color(NORMAL,BLACK);
  $line = fgets($fp, 4096);
  $line = str_replace("\n","",$line);
  $line = str_replace("\r","",$line);
  shell_color(GREEN,BLACK);
  echo"Use SSL? [no] ";
  shell_color(NORMAL,BLACK);
  $line="a";
  while($line != "yes" && $line != "no" && $line != "") {
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
  } 
  if($line == "") $line = "no";
  $irc['ssl']=(strtolower($line) == "yes") ? true : false;
  $irc['pass']=$line;
  shell_color(GREEN,BLACK);
  echo"User Modes: [+i] ";
  shell_color(NORMAL,BLACK);
  $line = fgets($fp, 4096);
  $line = str_replace("\n","",$line);
  $line = str_replace("\r","",$line);
  $irc['umodes']=$line;
  shell_color(GREEN,BLACK);
  echo"Bot Nick: [NeonServ] ";
  shell_color(NORMAL,BLACK);
  $line = fgets($fp, 4096);
  $line = str_replace("\n","",$line);
  $line = str_replace("\r","",$line);
  if($line == "") $line = "i";
  $irc['nick']=$line;
  shell_color(GREEN,BLACK);
  echo"Bot Ident: [NeonServ] ";
  shell_color(NORMAL,BLACK);
  $line = fgets($fp, 4096);
  $line = str_replace("\n","",$line);
  $line = str_replace("\r","",$line);
  if($line == "") $line = "NeonServ";
  $irc['ident']=$line;
  shell_color(GREEN,BLACK);
  echo"Bot Realname: [NeonServ channel service] ";
  shell_color(NORMAL,BLACK);
  $line = fgets($fp, 4096);
  $line = str_replace("\n","",$line);
  $line = str_replace("\r","",$line);
  if($line == "") $line = "NeonServ channel service";
  $irc['realname']=$line;
  shell_color(GREEN,BLACK);
  echo"default trigger: [+] ";
  shell_color(NORMAL,BLACK);
  $line = fgets($fp, 4096);
  $line = str_replace("\n","",$line);
  $line = str_replace("\r","",$line);
  if($line == "") $line = "+";
  $irc['trigger']=$line;
  shell_color(GREEN,BLACK);
  echo"protected bots: [chanserv authserv opserv global helpserv spamserv chip watchdog *chip] (Please add your bots authnick in this list) ";
  shell_color(NORMAL,BLACK);
  $line = fgets($fp, 4096);
  $line = str_replace("\n","",$line);
  $line = str_replace("\r","",$line);
  if($line == "") $line = "chanserv authserv opserv global helpserv spamserv chip watchdog *chip";
  $irc['bots']=$line;
  echo"\n";
  shell_color(BLUE,BLACK);
  echo"[";
  shell_color(CYAN,BLACK);
  echo"modules";
  shell_color(BLUE,BLACK);
  echo"]\n";
  shell_color(GREEN,BLACK);
  echo"activate module `spamserv`? [no] ";
  shell_color(NORMAL,BLACK);
  $line="a";
  while($line != "yes" && $line != "no" && $line != "") {
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
  } 
  if($line == "") $line = "no";
  $ext['mod_spamserv']=(strtolower($line) == "yes") ? true : false;
  if($ext['mod_spamserv']) {
   shell_color(GREEN,BLACK);
   echo" SpamServ Nick: [NeonSpam] ";
   shell_color(NORMAL,BLACK);
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
   if($line == "") $line = "NeonSpam";
   $exp['spamserv_nick']=$line;
   shell_color(GREEN,BLACK);
   echo" SpamServ Ident: [NeonSpam] ";
   shell_color(NORMAL,BLACK);
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
   if($line == "") $line = "NeonSpam";
   $exp['spamserv_ident']=$line;
   shell_color(GREEN,BLACK);
   echo" SpamServ RealName: [Anti Spam Services] ";
   shell_color(NORMAL,BLACK);
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
   if($line == "") $line = "Anti Spam Services";
   $exp['spamserv_realname']=$line;
   shell_color(GREEN,BLACK);
   echo" SpamServ Modes: [+i] ";
   shell_color(NORMAL,BLACK);
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
   if($line == "") $line = "i";
   $exp['spamserv_umodes']=$line;
   shell_color(GREEN,BLACK);
   echo" default SpamServ trigger: [§] ";
   shell_color(NORMAL,BLACK);
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
   if($line == "") $line = "§";
   $exp['spamserv_trigger']=$line;
  }
  echo"\n";
  shell_color(BLUE,BLACK);
  echo"[";
  shell_color(CYAN,BLACK);
  echo"extended settings";
  shell_color(BLUE,BLACK);
  echo"]\n";
  shell_color(YELLOW,BLACK);
  echo"don't change settings you don't know!\n";
  shell_color(GREEN,BLACK);
  echo"Loops (speed): [2000] ";
  shell_color(NORMAL,BLACK);
  $line="a";
  while($line != "" && !is_numeric($line)) {
   $line = fgets($fp, 4096);
   $line = str_replace("\n","",$line);
   $line = str_replace("\r","",$line);
  } 
  if($line == "") $line = "2000";
  $ext['loops']=$line;
  shell_color(GREEN,BLACK);
  echo"bind Socket to IP: [] ";
  shell_color(NORMAL,BLACK);
  $line = fgets($fp, 4096);
  $line = str_replace("\n","",$line);
  $line = str_replace("\r","",$line);
  if($line == "") $line = false;
  $exp['bind']=$line;
  if($ext['mod_spamserv']) {
   shell_color(GREEN,BLACK);
   echo"Loadbalance Bot Uplink (Spam Service Uplink): [no] ";
   shell_color(NORMAL,BLACK);
   $line="a";
   while($line != "yes" && $line != "no" && $line != "") {
    $line = fgets($fp, 4096);
    $line = str_replace("\n","",$line);
    $line = str_replace("\r","",$line);
   } 
   if($line == "") $line = "no";
   $ext['loadbalance']=(strtolower($line) == "yes") ? true : false;
  }
  echo"\n";
  shell_color(BLUE,BLACK);
  echo"setting up database...\n";
  echo"  connecting to MySQL... ";
  $mysql['conn'] = @mysql_connect($mysql['host'], $mysql['user'], $mysql['pass']);
  if($mysql['conn']){$mysql_connection=TRUE;}
  @mysql_select_db($mysql['base'], $mysql['conn']) OR $mysql_connection=FALSE;
  if($mysql_connection) {
   shell_color(GREEN,BLACK);
   echo"done.";
  } else {
   shell_color(RED,BLACK);
   echo"error.";
   echo"\n\nCouldn't connect to MySQL!\n\n";
   shell_color(NORMAL,BLACK);
   $line = fgets($fp, 4096);
   die();
  }
  echo"\n";
  echo"  writing database structure... \n";
  $struct=file_get_contents('database.sql');
  $exp=explode("-- next",$struct);
  for($i=0;$i<count($exp);$i++) {
   if($exp[$i] && @mysql_query($exp[$i],$mysql['conn'])) {
    shell_color(GREEN,BLACK);
    echo"    done.\n";
   } else {
    shell_color(RED,BLACK);
    echo"    error.";
    echo"\n\nCouldn't write database structure!\n\n";
    echo mysql_error()."\n\n";
    shell_color(GREEN,BLACK);
    echo"please import database.sql by your own, now and press enter.";
    shell_color(NORMAL,BLACK);
    $line = fgets($fp, 4096);
    break;
   }
  }
  echo"\n";
  shell_color(GREEN,BLACK);
  echo"  writing config.inc.php... ";
  $config="<"."?php\n";
  $server=$irc['server'];
  $exp=explode(":",$server);
  if(!is_numeric($exp[1])) $exp[1]=6667;
  $config.="\$settings['server']='".$exp[0]."';\n";
  $config.="\$settings['port']=".$exp[1].";\n";
  $config.="\$settings['ssl']=".($irc['ssl'] ? 'true' : 'false').";\n";
  $config.="\$settings['nick']='".str_replace("'","\\'",$irc['nick'])."';\n";
  $config.="\$settings['ident']='".str_replace("'","\\'",$irc['ident'])."';\n";
  $config.="\$settings['realname']='".str_replace("'","\\'",$irc['realname'])."';\n";
  $config.="\$settings['passwd']='".str_replace("'","\\'",$irc['pass'])."';\n";
  $config.="\$settings['umodes']='".str_replace("'","\\'",$irc['umodes'])."';\n";
  $config.="\$settings['trigger']='".str_replace("'","\\'",$irc['trigger'])."';\n";
  $config.="\$settings['bots']='".str_replace("'","\\'",$irc['bots'])."';\n";
  $config.="\$settings['mysql']['host']='".str_replace("'","\\'",$mysql['host'])."';\n";
  $config.="\$settings['mysql']['user']='".str_replace("'","\\'",$mysql['user'])."';\n";
  $config.="\$settings['mysql']['pass']='".str_replace("'","\\'",$mysql['pass'])."';\n";
  $config.="\$settings['mysql']['base']='".str_replace("'","\\'",$mysql['base'])."';\n";
  $config.="\$settings['loops']=".$ext['loops'].";\n";
  $config.="\$settings['log_level']['normal'] = true;\n";
  $config.="\$settings['log_level']['ircraw'] = true;\n";
  $config.="\$settings['log_level']['start'] = true;\n";
  $config.="\$settings['log_level']['warning'] = true;\n";
  $config.="\$settings['log_level']['error'] = true;\n";
  $config.="\$settings['bind']=".($ext['bind'] ? "'".$ext['bind']."'" : "false").";\n";
  $config.="\$settings['mod']['spamserv']=".($ext['mod_spamserv'] ? "true" : "false").";\n";
  if($ext['mod_spamserv']) {
   $config.=" \$settings['spamserv']['nick']='".str_replace("'","\\'",$ext['spamserv_nick'])."';\n";
   $config.=" \$settings['spamserv']['ident']='".str_replace("'","\\'",$ext['spamserv_ident'])."';\n";
   $config.=" \$settings['spamserv']['realname']='".str_replace("'","\\'",$ext['spamserv_realname'])."';\n";
   $config.=" \$settings['spamserv']['passwd']=\$settings['passwd'];\n";
   $config.=" \$settings['spamserv']['umodes']='".str_replace("'","\\'",$ext['spamserv_umodes'])."';\n";
   $config.=" \$settings['spamserv']['trigger']='".str_replace("'","\\'",$ext['spamserv_trigger'])."';\n";
   $config.=" \$settings['spamserv']['networkrules']='http://www.onlinegamesnet.net/networkRules.php';\n";
   $config.="\$settings['registration_timeout']=(60*60*24*7*3);\n";
   $config.="\$settings['loadbalance']=".($ext['loadbalance'] ? "true" : "false").";\n";
  }
  $config.="?".">";
  $fp=fopen("config.inc.php","w");
  if($fp && @fwrite($fp,$config)) {
   shell_color(GREEN,BLACK);
   echo"done.";
  } else {
   shell_color(RED,BLACK);
   echo"error.";
   echo"\n\nCouldn't write to file! (config.inc.php)\n\n";
   shell_color(NORMAL,BLACK);
   $line = fgets($fp, 4096);
   die();
  }
  @fclose($fp);
  echo"\n\n";
  shell_color(NORMAL,BLACK);
 }
 
}

$neonserv=new main();
$neonserv->stats['code']=$code;
$seonserv->stats['size']=$size;
$neonserv->loop();

function rehash() {
 global $neonserv;
 return $neonserv->precompiler->rehash(true);
}

function rehash_module($name) {
 global $neonserv;
 return $neonserv->register_module($name);
}

function save() {
 global $neonserv;
 $time = $neonserv->save(true);
 $neonserv->save_events(false,true);
 $neonserv->debug("Updated all datas in ".$time." seconds!\n");
}

function shutdown() {
 global $neonserv;
 $neonserv->cache['running']=false;
}

?>
