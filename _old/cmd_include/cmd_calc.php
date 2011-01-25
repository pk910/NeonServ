<?php

 $_COMMAND("cs:calc","cmd_calc","%C %1-","PARAMCOUNT=1 NOQUERY");
 
 function cmd_calc($from,$chan,$text) {
  $chanid = $this->main->channel_name[strtolower($chan)];
  $channel = &$this->main->channel[$chanid];
  if($channel['toys'] == 0) return false;
  if($this->async_cache['calc']['inuse']) {
   $this->notice($from,"calculator is currently in use.");
   return false;
  }
  //$calc=str_replace(array(";","quit"),"",$calc);
  $calc=&$this->async_cache['calc'];
  $calc['from']=$from;
  $calc['chan']=$chan;
  $calc['calc']=$text;
  $descriptor = array(0 => array("pipe", "r"),1 => array("pipe", "w"),2 => array("pipe", "w"));
  $calc['proc']=proc_open('bc -l -q', $descriptor, $calc['pipes']);
  if(!is_resource($calc['proc'])) {
   $this->notice($from,"error while loading calculator.");
   return false;
  }
  $calc['inuse']=true;
  $calc['start']=time();
  fwrite($calc['pipes'][0], $text."\nquit\n");
  $read=array($calc['pipes'][1]);
  $write=NULL; $except=NULL;
  $calc['timer']=utimer(250,array(&$this,"cmd_calc_b"),array());
 }
 
 function cmd_calc_b() {
  $calc=&$this->async_cache['calc'];
  $data=proc_get_status($calc['proc']);
  if(!$data['running']) {
   $out="";
   while(!feof($calc['pipes'][1])) { 
    $out .= fgets($calc['pipes'][1], 128); 
   }
   if($out == "") {
    $out="4";
    while(!feof($calc['pipes'][2])) { 
     $out .= fgets($calc['pipes'][2], 128); 
    }
    $out.="";
   }
   $out=str_replace("\n","",$out);
   $out=str_replace("\r","",$out);
   $out=str_replace("\\","",$out);
   $chanid = $this->main->channel_name[strtolower($calc['chan'])];
   $channel = &$this->main->channel[$chanid];
   if($channel['toys'] == 1) $header="NOTICE ".$calc['from']['nick']." :";
   if($channel['toys'] == 2) $header="PRIVMSG ".$calc['chan']." :";
   if(strlen($calc['calc']) > 20) {
    if(strlen($out) > 500) {
     $this->main->send($header."output too long (".strlen($out).")");
    } else {
     $this->main->send($header."".$calc['calc']."\n");
     $this->main->send($header.$out."\n");
    }
   } else {
    $fout=$header."".$calc['calc']." = ".$out;
    if(strlen($fout) > 500) {
     $this->main->send($header."output too long (".strlen($out).")");
    } else {
     $this->main->send($fout."\n");
    }
   }
   fclose($calc['pipes'][0]);
   fclose($calc['pipes'][1]);
   fclose($calc['pipes'][2]);
   proc_close($calc['proc']);
   $calc=false;
  } else {
   if($calc['start']+2 > time()) {
    $calc['timer']=utimer(500,array(&$this,"cmd_calc_b"),array(false));
   } else {
    //TIMEOUT
    fclose($calc['pipes'][0]);
    fclose($calc['pipes'][1]);
    fclose($calc['pipes'][2]);
    proc_close($calc['proc']);
    $this->notice($calc['from'],"calculator timeout. (maximum of 3 seconds exceeded)");
    $calc=false;
   }
  }
 }

?>
