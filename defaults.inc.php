<?php
//defaults

//channel settings
define("DEF_CHANNEL_USERINFO",		1		);
define("DEF_CHANNEL_WIPEINFO",		300		);
define("DEF_CHANNEL_MODES",			"+tn"	);
define("DEF_CHANNEL_GETINVITE",		1		);
define("DEF_CHANNEL_GETVOICE",		100		);
define("DEF_CHANNEL_GETOP",			200		);
define("DEF_CHANNEL_CANOP",			200		);
define("DEF_CHANNEL_CANVOICE",		100		);
define("DEF_CHANNEL_CANKICK",		200		);
define("DEF_CHANNEL_CANBAN",		200		);
define("DEF_CHANNEL_PUBCMD",		0		); 
define("DEF_CHANNEL_ENFMODES",		200		);
define("DEF_CHANNEL_ENFTOPIC",		501		);
define("DEF_CHANNEL_TOPICSNARF",	400		);
define("DEF_CHANNEL_CHANGETOPIC",	200		);
define("DEF_CHANNEL_SETTERS",		400		);
define("DEF_CHANNEL_CANADD",		300		);
define("DEF_CHANNEL_CANDEL",		300		);
define("DEF_CHANNEL_CANCLVL",		300		);
define("DEF_CHANNEL_STATICBAN",		250		);
define("DEF_CHANNEL_CANRESYNC",		200		);
define("DEF_CHANNEL_CANSUSPEND",	300		);
define("DEF_CHANNEL_CTCP",			1		);
define("DEF_CHANNEL_CTCPREACTION",	1		);
define("DEF_CHANNEL_PROTECT",		1		);
define("DEF_CHANNEL_TOYS",			2		);
define("DEF_CHANNEL_DYNLIMIT",		0		);
define("DEF_CHANNEL_NODELETE",		0		);
define("DEF_CHANNEL_PROTECTOP",		null	); //TODO
define("DEF_CHANNEL_PROTECTVOICE",	null	); //TODO
define("DEF_CHANNEL_NOTICE",		1		);
define("DEF_CHANNEL_NOTICEREACTION",1		);
define("DEF_CHANNEL_NOGACCESS",		0		);
define("DEF_CHANNEL_MAXREPEAT",		5		);
define("DEF_CHANNEL_REPEATREACTION",0		);
define("DEF_CHANNEL_MAXFLOOD",		5		);
define("DEF_CHANNEL_FLOODTIME",		2		);
define("DEF_CHANNEL_FLOODREACTION",	0		);
define("DEF_CHANNEL_MAXJOIN",		5		);
define("DEF_CHANNEL_JOINTIME",		20		);
define("DEF_CHANNEL_JOINREACTION",	0		);
define("DEF_CHANNEL_SCANSTATE",		SPAMSERV_SCAN_VOICED | SPAMSERV_SCAN_SPAM | SPAMSERV_SCAN_FLOOD | SPAMSERV_SCAN_JOIN | SPAMSERV_SCAN_BOTNET );
define("DEF_CHANNEL_SCANEXCEPT",	400		);


//check definitions from config file
if(!defined("SET_NODELETE_ACCESS")) {
	define("SET_NODELETE_ACCESS",600);
}
if(!defined("SET_NOGACCESS_ACCESS")) {
	define("SET_NOGACCESS_ACCESS",200);
}
if(!defined("SPAMSERV_LIMIT_TIME")) {
	define("SPAMSERV_LIMIT_TIME",120);
}
if(!defined("SPAMSERV_NETWORKRULES")) {
	define("SPAMSERV_NETWORKRULES","<not set>");
}
if(!defined("PROTECTED_USERS")) {
	define("PROTECTED_USERS","ChanServ OpServ");
}
if(!defined("IPV4LOCATOR")) {
	define("IPV4LOCATOR",false);
}
if(!defined("IPV6LOCATOR")) {
	define("IPV6LOCATOR",false);
}


?>