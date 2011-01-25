<?php
$settings['server']='localhost';
$settings['port']=6667;
$settings['bind']="2001:41d0:1:e485::A:BAD:C0DE";
$settings['ssl']=false;
$settings['nick']="NeonServ";
$settings['ident']="NeonServ";
$settings['realname']="NeonServ Services";
$settings['passwd']="neonserv:*";
$settings['umodes'] = "+i";
$settings['trigger']="+";
$settings['mysql']['host'] = "localhost";
$settings['mysql']['user'] = "*";
$settings['mysql']['pass'] = "*";
$settings['mysql']['base'] = "neonserv";
$settings['loops'] = 2000; //CPU Usage ... (per second)
//If you want to use timers with 1 millisecond you need at least 1000 loops per second! (or higher to have a more exactly result... ;))
$settings['log_level']['normal'] = true;
$settings['log_level']['ircraw'] = true;
$settings['log_level']['spamserv_ircraw'] = true;
$settings['log_level']['start'] = true;
$settings['log_level']['warning'] = true;
$settings['log_level']['error'] = true;

//Aditional Settings
$settings['botwar_alert']="#krypton.intern";
$settings['bots']="chanserv authserv opserv global helpserv spamserv chip watchdog *chip *neonserv"; // Protected Bots (auths: *auth)  ADD THE BOT's NICK OR AUTHNAME HERE!
$settings['registration_timeout']=(60*60*24*7*3); //3 weeks

//STATIC MODULES
$settings['mod']['spamserv']=true;
$settings['spamserv']['nick']="NeonSpam";
$settings['spamserv']['ident']="NeonSpam";
$settings['spamserv']['realname']="Anti Spam Services";
$settings['spamserv']['passwd']=$settings['passwd'];
$settings['spamserv']['umodes'] = "+i";
$settings['spamserv']['trigger']="+";
$settings['spamserv']['networkrules']="http://www.onlinegamesnet.net/networkRules.php";
$settings['loadbalance']=true; //Only enable this, if the second bot is also connected with FLOOD privs

?>
