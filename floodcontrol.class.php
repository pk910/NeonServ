<?php
define("AVAILABLE_FLOODCONTROL",true);
define("MAXPENALTY",5); 
define("MSGRATE",2); //one message per defined number of seconds
 
class floodcontrol {
 var $main,$penalty,$queue;
 
 function floodcontrol($main) {
  $this->main=&$main;
  timer(MSGRATE,array(&$this,"tick"),array());
 }
 
 function tick() {
  timer(MSGRATE,array(&$this,"tick"),array());
  foreach($this->penalty as &$penalty) {
   $penalty--;
  }
  $this->sendqueue();
 }
 
 function sendqueue() {
  foreach($this->queue as $socket => &$queue) {
   $penalty=&$this->penalty[$socket];
   $stop=false;
   $anything=false;
   for($i=0;$i<5;$i++) { //We have 5 prioritys (0-4)
    if($stop) break;
    if(count($queue[$i]) > 0) {
     $anything=true;
     foreach($queue[$i] as $id => $cmd) {
      if($penalty + $cmd['penalty'] <= MAXPENALTY) {
       $penalty+=$cmd['penalty'];
       $this->main->sendserv($socket,$cmd['line']."\r\n");
       unset($queue[$i][$id]);
      } else {
       $stop = true;
      }
     }
    }
   }
   if($penalty == 0 && !$anything) {
    unset($this->penalty[$socket],$this->queue[$socket]);
   }
   unset($penalty);
  }
 }
 
 function send($socket,$line) { //send function replacement
  $queue=&$this->queue[$socket];
  $line=str_replace("\r","",$line);
  $lines=explode("\n",$line);
  foreach($lines as $line) {
   if($line == "") continue;
   $prio=4;
   $penalty=2;
   $exp=explode(" ",$line,2);
   switch (strtoupper($exp[0])) {
    case "KICK":
     $prio=3;
     break;
    case "MODE":
     $prio=2;
     break;
    case "PONG":
     $prio=0;
     $penalty=0;
     break;
    case "QUIT":
     $prio=0;
     $penalty=0;
     break;
    case "WHO":
     $prio=4;
     $penalty=1;
     break;
    case "PRIVMSG":
     $prio=4;
     $penalty=1;
     break;
    case "NOTICE":
     $prio=4;
     $penalty=1;
     break;
   }
   $queue[$prio][]=array("penalty" => $penalty, "line" => $line);
  }
  $this->sendqueue();
 }
 
 
}

?>
