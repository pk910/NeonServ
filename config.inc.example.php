<?php
define("CONFIG_LOADED",1);

$mysql['host']="";
$mysql['user']="";
$mysql['pass']="";
$mysql['base']="";

define("ERRCHAN","#neonserv"); //channel for error outputs
define("SET_NOGACCESS_ACCESS",600); //global access you need to set nogaccess
define("SET_NODELETE_ACCESS",200); //global access you need to set nodelete
define("SPAMSERV_LIMIT_TIME",120); //limit of SpamServ time setting (ram)
define("SPAMSERV_NETWORKRULES","http://.../..."); //link to the network rules
define("PROTECTED_USERS","ChanServ OpServ *chip"); //protected users (deop kick etc)  nick or *auth
define("IPV4LOCATOR",false); //IPv4 locator script (%ip gets replaced by the IP)  eg. <?php echo'%ip'; ?\>
define("IPV6LOCATOR",false); //IPv6 locator script (%ip gets replaced by the IP)  eg. <?php echo'%ip'; ?\>

?>