<?php
error_reporting(E_ALL);

require_once("cache/irc_cache.class.php");
require_once("cache/CacheMultiplexer.class.php");
require_once("irc/BotHandler.class.php");
require_once("irc/WhoisHandler.class.php");
require_once("database/Database.class.php");
require_once("modcmd/modcmd.class.php");

require_once("config.inc.php");

new CacheMultiplexer();
new modcmd();

if(!Database::init()) die("Unable to init Database");
BotHandler::loadBots();

while(true) {
	$wait = BotHandler::loop();
	Database::cleanup();
	if($wait) usleep(1000000/100);
}

?>