<?php

 $_COMMAND("cs:iplocate","cmd_iplocate","%C %1-","PARAMCOUNT=1 NOQUERY");
 
 function cmd_iplocate($from,$chan,$ip) {
  $pattern['ipv6'] = '/^((([0-9A-Fa-f]{1,4}:){7}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){6}:[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){5}:([0-9A-Fa-f]{1,4}:)?[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){4}:([0-9A-Fa-f]{1,4}:){0,2}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){3}:([0-9A-Fa-f]{1,4}:){0,3}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){2}:([0-9A-Fa-f]{1,4}:){0,4}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){6}((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|(([0-9A-Fa-f]{1,4}:){0,5}:((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|(::([0-9A-Fa-f]{1,4}:){0,5}((\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b)\.){3}(\b((25[0-5])|(1\d{2})|(2[0-4]\d)|(\d{1,2}))\b))|([0-9A-Fa-f]{1,4}::([0-9A-Fa-f]{1,4}:){0,5}[0-9A-Fa-f]{1,4})|(::([0-9A-Fa-f]{1,4}:){0,6}[0-9A-Fa-f]{1,4})|(([0-9A-Fa-f]{1,4}:){1,7}:))(|\/[0-9]{1,3})$/';
  $pattern['ipv4'] = '/^[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}(|\/[0-9]{1,2})$/';
  $chanid = $this->main->channel_name[strtolower($chan)];
  $channel = &$this->main->channel[$chanid];
  if($channel['toys'] == 0) return false;
  if($this->async_cache['iplocate']['inuse']) {
   $this->notice($from,"iplocate is currently in use.");
   return false;
  }
  if(preg_match($pattern['ipv6'],$ip)) {
   if(!IPV6LOCATOR) {
    $this->notice($from,"i can't locate ipv6 addresses, yet.");
    return false;
   }
   $ipv6=true;
  } elseif(!preg_match($pattern['ipv4'],$ip)) {
   $this->notice($from,"invalid ip format.");
   return false;
  } else {
   if(!IPV4LOCATOR) {
    $this->notice($from,"i can't locate ipv4 addresses, yet.");
    return false;
   }
  }
  $php=str_replace("%ip",$ip,($ipv6 ? IPV6LOCATOR : IPV4LOCATOR)); //none free php locating script!  if you want to have a iplocating script, too you have to define it in neonserv.php
  $iplocate=&$this->async_cache['iplocate'];
  $iplocate['from']=$from;
  $iplocate['chan']=$chan;
  $iplocate['ip']=$ip;
  $descriptor = array(0 => array("pipe", "r"),1 => array("pipe", "w"),2 => array("pipe", "w"));
  $iplocate['proc']=proc_open('php', $descriptor, $iplocate['pipes']);
  if(!is_resource($iplocate['proc'])) {
   $this->notice($from,"error while loading iplocator.");
   return false;
  }
  $iplocate['inuse']=true;
  $iplocate['start']=time();
  fwrite($iplocate['pipes'][0], $php);
  fclose($iplocate['pipes'][0]);
  $iplocate['timer']=utimer(250,array(&$this,"cmd_iplocate_b"),array());
 }
 
 function cmd_iplocate_b() {
  $iplocate=&$this->async_cache['iplocate'];
  $data=proc_get_status($iplocate['proc']);
  if(!$data['running']) {
   $out="";
   while(!feof($iplocate['pipes'][1])) { 
    $out .= fgets($iplocate['pipes'][1], 128); 
   }
   $out=str_replace("\n","",$out);
   $out=str_replace("\r","",$out);
   $chanid = $this->main->channel_name[strtolower($iplocate['chan'])];
   $channel = &$this->main->channel[$chanid];
   if($channel['toys'] == 1) $header="NOTICE ".$iplocate['from']['nick']." :";
   if($channel['toys'] == 2) $header="PRIVMSG ".$iplocate['chan']." :";
   $fout=$header.$out;
   $this->main->send($fout."\n");
   fclose($iplocate['pipes'][1]);
   fclose($iplocate['pipes'][2]);
   proc_close($iplocate['proc']);
   $iplocate=false;
  } else {
   if($iplocate['start']+3 > time()) {
    $iplocate['timer']=utimer(500,array(&$this,"cmd_iplocate_b"),array(false));
   } else {
    //TIMEOUT
    fclose($iplocate['pipes'][1]);
    fclose($iplocate['pipes'][2]);
    proc_close($iplocate['proc']);
    $this->notice($iplocate['from'],"iplocate timeout. (maximum of 3 seconds exceeded)");
    $iplocate=false;
   }
  }
 }

?>
