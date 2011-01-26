<?php
error_reporting(E_ALL);

require_once("cache/irc_cache.class.php");
require_once("cache/CacheMultiplexer.class.php");
require_once("irc/BotHandler.class.php");
require_once("irc/WhoisHandler.class.php");
require_once("database/Database.class.php");
require_once("modcmd/modcmd.class.php");

new CacheMultiplexer();

function __autoload($classname) {
	if(file_exists("bots/".$classname.".class.php")) {
		require_once("bots/".$classname.".class.php");
	}
}

BotHandler::loadBots();

while(true) {
	$wait = BotHandler::loop();
	if($wait) usleep(1000000/100);
}

?>