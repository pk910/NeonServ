<?php
error_reporting(E_ALL);

declare(ticks = 1);

require_once("cache/irc_cache.class.php");
require_once("cache/CacheMultiplexer.class.php");
require_once("irc/BotHandler.class.php");
require_once("irc/WhoisHandler.class.php");
require_once("database/Database.class.php");
require_once("modcmd/modcmd.class.php");
require_once("cmd/CMDManager.class.php");
require_once("lang/lang.class.php");
require_once("timer/Timer.class.php");
require_once("tools/Tools.class.php");

require_once("config.inc.php");

new CacheMultiplexer();
new modcmd();
new lang();

//check for PCNTL
if(extension_loaded('pcntl')) define("USE_PCNTL",true);
else define("USE_PCNTL",false);

//some definitions
define("VOICEANDOP",true);

//init Database
if(!Database::init()) die("Unable to init Database");

//load Bots
BotHandler::loadBots();

//register signals
if(USE_PCNTL) {
	pcntl_signal(SIGINT, 'shutdown');
	pcntl_signal(SIGTERM, 'shutdown');
}

//Main loooooooooop
while(true) {
	$wait = BotHandler::loop(); //loop through all bots
	Database::cleanup(); //clean up Database (free mysql querys, etc)
	if(USE_PCNTL) pcntl_signal_dispatch();
	if(Timer::loop()) $wait = false; 
	if($wait) usleep(1000000/100);
}

function shutdown($signal = false) {
	BotHandler::shutdown();
	Database::shutdown();
	IRC_Cache::shutdown();
	exit;
}

?>