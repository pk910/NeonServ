<?php
//copy tool:  neonserv v3 => v4

//yea i've commited the password :D
//hum   already changed in the mysql server :P
require_once("copy_settings.inc.php");

define("MAINBOT_ID",1);
define("SPAMBOT_ID",2);



define("SPAMSERV_SCAN_CHANOPS",0x0001);
define("SPAMSERV_SCAN_VOICED",0x0002);

define("SPAMSERV_SCAN_SPAM",0x0010);
define("SPAMSERV_SCAN_FLOOD",0x0020);
define("SPAMSERV_SCAN_JOIN",0x0040);
define("SPAMSERV_SCAN_BOTNET",0x0080);

define("FLAG_SUSPENDED",0x0001);
define("FLAG_AUTOINVITE",0x0002);
define("FLAG_NOAUTOOP",0x0004);

$mysql1['conn'] = mysql_connect($mysql1['host'], $mysql1['user'], $mysql1['pass']);
mysql_select_db($mysql1['base'], $mysql1['conn']);

$mysql2['conn'] = mysql_connect($mysql2['host'], $mysql2['user'], $mysql2['pass']);
mysql_select_db($mysql2['base'], $mysql2['conn']);

function escape($str) {
	return mysql_real_escape_string($str);
}

//users
$users = mysql_query("SELECT * FROM `user`",$mysql1['conn']);
while($user = mysql_fetch_array($users)) {
	$query = "INSERT INTO `users` VALUES (";
	$query .= "NULL, "; //user_id
	$query .= "'".escape($user['user'])."', "; //user_user
	$query .= "'".$user['access']."', "; //user_access
	$query .= "'".$user['god']."', "; //user_god
	$query .= "'".$user['lang']."');"; //user_lang
	
	mysql_query($query,$mysql2['conn']) or die(mysql_error());
}

$channels = mysql_query("SELECT * FROM `channel`",$mysql1['conn']);
while($channel = mysql_fetch_array($channels)) {
	$query = "INSERT INTO `channels` VALUES (";
	$query .= "NULL, "; //channel_id
	$query .= "'".escape($channel['name'])."', "; //channel_name
	$query .= "'".$channel['disabled']."', "; //channel_disabled
	$query .= "'".$channel['maxusers']."', "; //channel_maxusers
	$query .= "'".$channel['lastvisit']."', "; //channel_lastvisit
	$query .= "'".$channel['pubcmd']."', "; //channel_pubcmd
	$query .= "'".$channel['nodelete']."', "; //channel_nodelete
	$query .= "'".$channel['nogaccess']."', "; //channel_nogaccess
	$query .= "'".$channel['canadd']."', "; //channel_canadd
	$query .= "'".$channel['candel']."', "; //channel_candel
	$query .= "'".$channel['canclvl']."', "; //channel_canclvl
	$query .= "'".$channel['cankick']."', "; //channel_cankick
	$query .= "'".$channel['canban']."', "; //channel_canban
	$query .= "'".$channel['canstaticban']."', "; //channel_staticban
	$query .= "'".$channel['protect']."', "; //channel_protect
	$query .= "'".$channel['canop']."', "; //channel_canop
	$query .= "'".$channel['canvoice']."', "; //channel_canvoice
	$query .= "'".$channel['getop']."', "; //channel_getop
	$query .= "'".$channel['getvoice']."', "; //channel_getvoice
	$query .= "'".escape(urldecode($channel['text1']))."', "; //channel_greeting
	$query .= "'".escape(urldecode($channel['text2']))."', "; //channel_usergreeting
	$query .= "'".$channel['infoline']."', "; //channel_userinfo
	$scanstate = 0;
	if($channel['scanops'] == "1") $scanstate |= SPAMSERV_SCAN_CHANOPS;
	if($channel['scanvoice'] == "1") $scanstate |= SPAMSERV_SCAN_VOICED;
	if($channel['scanspam'] == "1") $scanstate |= SPAMSERV_SCAN_SPAM;
	if($channel['scanflood'] == "1") $scanstate |= SPAMSERV_SCAN_FLOOD;
	if($channel['scanjoin'] == "1") $scanstate |= SPAMSERV_SCAN_JOIN;
	if($channel['botnet'] == "1") $scanstate |= SPAMSERV_SCAN_BOTNET;
	$query .= "'".$scanstate."', "; //channel_scanstate
	$query .= "'".$channel['exceptlevel']."', "; //channel_scanexcept
	$query .= "'".$channel['spam_retype']."', "; //channel_maxrepeat
	$query .= "NULL, "; //channel_repeatreaction
	$exp = explode(":",$channel['floodsensitive']);
	$query .= "'".$exp[0]."', "; //channel_maxflood
	$query .= "'".$exp[1]."', "; //channel_floodtime
	$query .= "'".$channel['floodreaction']."', "; //channel_floodreaction
	$exp = explode(":",$channel['joinsensitive']);
	$query .= "'".$exp[0]."', "; //channel_maxjoin
	$query .= "'".$exp[1]."', "; //channel_jointime
	$query .= "'".$channel['joinreaction']."', "; //channel_joinreaction
	$query .= "'".$channel['dynlimit']."', "; //channel_dynlimit
	$query .= "'".$channel['getinvite']."', "; //channel_getinvite
	$query .= "'".escape(urldecode($channel['text3']))."', "; //channel_topicmask
	$query .= "'".escape(urldecode($channel['text4']))."', "; //channel_defaulttopic
	$query .= "'".$channel['deluinfo']."', "; //channel_wipeinfo
	$query .= "'".escape($channel['modes'])."', "; //channel_modes
	$query .= "'".$channel['enfmodes']."', "; //channel_enfmodes
	$query .= "'".$channel['enftopic']."', "; //channel_enftopic
	$query .= "'".$channel['topicsnarf']."', "; //channel_topicsnarf
	$query .= "'".$channel['changetopic']."', "; //channel_changetopic
	$query .= "'".$channel['setters']."', "; //channel_setters
	$query .= "'".$channel['canresync']."', "; //channel_canresync
	$query .= "'".$channel['cansuspend']."', "; //channel_cansuspend
	$query .= "'".$channel['notice']."', "; //channel_notice
	$query .= "'".$channel['noticeresult']."', "; //channel_noticereaction
	$query .= "'".$channel['ctcp']."', "; //channel_ctcp
	$query .= "'".$channel['ctcpresult']."', "; //channel_ctcpreaction
	$query .= "'".$channel['']."', "; //channel_registered
	$res = mysql_query("SELECT `user` FROM `user` WHERE `id` = '".$channel['reguser']."'",$mysql1['conn']);
	$row = mysql_fetch_array($res);
	$res = mysql_query("SELECT `user_id` FROM `users` WHERE `user_user` = '".escape($row['user'])."'",$mysql2['conn']);
	$row = mysql_fetch_array($res);
	$query .= "'".$row['user_id']."',"; //channel_registrator
	$query .= "'".$channel['toys']."'"; //channel_toys
	$query.=" );";
	
	mysql_query($query,$mysql2['conn']) or die(mysql_error());
	$cid = mysql_insert_id();
	
	//chanuser
	$chanusers = mysql_query("SELECT * FROM `chanuser` WHERE `cid` = '".$channel['id']."'",$mysql1['conn']);
	while($chanuser = mysql_fetch_array($chanusers)) {
		$res = mysql_query("SELECT `user_id` FROM `users` WHERE `user_user` = '".escape($chanuser['uname'])."'",$mysql2['conn']);
		$row = mysql_fetch_array($res);
		
		$query = "INSERT INTO `chanusers` VALUES (";
		$query .= "NULL, "; //chanuser_id
		$query .= "'".$cid."', "; //chanuser_cid
		$query .= "'".$row['user_id']."', "; //chanuser_uid
		$query .= "'".$chanuser['access']."', "; //chanuser_access
		$flags = 0;
		if($chanuser['suspended'] == "1") $flags |= FLAG_SUSPENDED;
		if($chanuser['noautoop'] == "1") $flags |= FLAG_NOAUTOOP;
		if($chanuser['invite'] == "1") $flags |= FLAG_AUTOINVITE;
		$query .= "'".$flags."', "; //chanuser_flags
		$query .= "'".$chanuser['seen']."', "; //chanuser_seen
		$query .= "'".escape(urldecode($chanuser['text']))."');"; //chanuser_infoline
		
		mysql_query($query,$mysql2['conn']);
	}
	
	//bans
	$bans = mysql_query("SELECT * FROM `bans` WHERE `chan` = '".escape($channel['name'])."'",$mysql1['conn']);
	while($ban = mysql_fetch_array($bans)) {
		$query = "INSERT INTO `bans` VALUES (";
		$query .= "NULL, "; //ban_id
		$query .= "'".$cid."', "; //ban_channel
		$query .= "'".escape($ban['mask'])."', "; //ban_mask
		$query .= "'".$ban['time']."', "; //ban_triggered
		$query .= "'".$ban['remove']."', "; //ban_timeout
		$query .= "'".escape($ban['uname'])."', "; //ban_owner
		$query .= "'".escape($ban['reason'])."');"; //ban_reason
		
		mysql_query($query,$mysql2['conn']);
	}
	
	//join bots
	if($channel['disabled'] == "0") {
		//join mainbot
		mysql_query("INSERT INTO `bot_channels` VALUES (NULL, ".MAINBOT_ID.",'".$cid."','".escape($channel['trigger'])."');",$mysql2['conn']);
	}
	if($channel['spamserv'] == "1") {
		//join spambot
		mysql_query("INSERT INTO `bot_channels` VALUES (NULL, ".SPAMBOT_ID.",'".$cid."','".escape($channel['spamservtrigger'])."');",$mysql2['conn']);
	}
	
}

//fix missing triggers
mysql_query("UPDATE `bot_channels` SET `trigger` = '+' WHERE `trigger` = '' AND `botid` = '".MAINBOT_ID."'",$mysql2['conn']);
mysql_query("UPDATE `bot_channels` SET `trigger` = '§' WHERE `trigger` = '' AND `botid` = '".SPAMBOT_ID."'",$mysql2['conn']);

?>
