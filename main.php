<?php
error_reporting(E_ALL);



//check for PCNTL
if(extension_loaded('pcntl')) {
	define("USE_PCNTL",true);
	if(function_exists("pcntl_signal_dispatch")) // >= PHP 5.3.0
		define("PCNTL_DISPATCH",true);
	else {
		declare(ticks = 1);
		define("PCNTL_DISPATCH",false);
	}
} else define("USE_PCNTL",false);

//check for POSIX
if(extension_loaded('posix')) define("USE_POSIX",true);
else define("USE_POSIX",false);

//check for HipHop
if(preg_match("#hiphop#i",phpversion())) define("HIPHOP_BUILD",true);
else define("HIPHOP_BUILD",false);

require_once("config.inc.php");
if(!defined("DEVMODE")) define("DEVMODE",false);

//some definitions
define("CODEVERSION","4.0.3");
define("VERSION",CODEVERSION.(DEVMODE ? "-dev" : ""));
define("STARTUP", time());
define("PIDFILE","phpbot.pid");
define("LOOPS",10);
define("DEBUG_RAW",DEVMODE);
define("DEBUG_MYSQL",DEVMODE);
define("VOICEANDOP",true);

//parse start parameters
$daemon = false;
$foreground = false;
for($i=1;$i<count($argv);$i++) {
	switch (strtolower($argv[$i])) {
		case "--daemon":
			if(USE_PCNTL && USE_PCNTL) {
				$daemon = true;
			} else {
				die("ERROR: --daemon requires PHP Module pcntl and posix.");
			}
			break;
		case "--foreground":
			if($daemon) {
				$foreground = true;
			} else {
				echo "WARNING: --foreground is ignored because --daemon is not set.";
			}
			break;
	}
}
//show startup output
echo"PHP BOT v".VERSION." by pk910\n\n";
if(HIPHOP_BUILD)
	echo"running in HipHop build mode.\n";

//check if started as root
if(USE_POSIX && function_exists("posix_getuid") && posix_getuid() == 0) {
	die("you can't start this script with root privilegies!");
}

//check bot version
if(!defined("SKIP_VERSIONCHECK") || SKIP_VERSIONCHECK == false) {
	$version = file_get_contents("http://git.pk910.de/git/latest_version.php");
	if(CODEVERSION != $version) {
		echo"[UPDATE] There is an version update available on http://git.pk910.de/git";
	}
} 

//daemonize if wanted
if($daemon && USE_PCNTL && USE_POSIX) {
	//PIDFILE
	define("DAEMONIZE",true);
	if(file_exists(PIDFILE)) {
		$fp = fopen(PIDFILE,"r");
		$pid = fgets($fp,1024);
		fclose($fp);
		if(posix_kill($pid,0)) {
			die("Server already running with PID: ".$pid."\n");
		}
		echo "Removing PID file for defunct server process ".$pid."\n";
		if(!unlink(PIDFILE)) {
			die("Cannot unlink PID file.\n");
		}
	}
	if(!$foreground) {
		echo"moving into background...\n";
		$child = pcntl_fork();
		if($child) {
			echo"daemon created - killing parent... \n\n";
			exit; // kill parent
		}
		posix_setsid(); // become session leader
	}
	if($fp = fopen(PIDFILE,"w")) {
		fwrite($fp,posix_getpid());
		fclose($fp);
		define("IS_DAEMON", true);
		//daemonized!
	} else {
		die("Unable to open PID file ".PIDFILE." for writing...\n");
	}
} else {
	define("DAEMONIZE",false);
}

//start output buffer
if(DAEMONIZE) ob_start("output");

// really start up the bot...
//include required classes
require_once("constants.inc.php");
require_once("defaults.inc.php");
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
include_once("errorhandler.inc.php");
if(HIPHOP_BUILD) require_once("hiphop.inc.php"); //HipHop build

//create some objects
new CacheMultiplexer();
new modcmd();
new lang();

//register signals
if(USE_PCNTL) {
	pcntl_signal(SIGINT, 'shutdown');
	pcntl_signal(SIGTERM, 'shutdown');
}

//turn off automatical garbage collecting (i think this is already "disabled" by ticks = 1 on line 1)
if(function_exists("gc_disable")) {  // >= PHP 5.3.0
	define("PHP_GARBAGE_COLLECTOR",true);
	gc_disable();
} else {
	define("PHP_GARBAGE_COLLECTOR",false);
}

//check for some modules
if(!defined("SANDBOX")) define("SANDBOX",false);

while(!defined("HARD_CRASH")) {
	//init Database
	if(!Database::init()) {
		controlled_crash("[CRASH] could not reconnect to mysql server...",mysql_error());
		sleep(10);
		continue;
	}
	//load Bots
	BotHandler::loadBots();
	main();
	BotHandler::shutdown();
	IRC_Cache::shutdown();
	sleep(10);
}

function main() {
	global $running;
	//Main loooooooooop
	$sleep = 1000000/LOOPS;
	$running = true;
	$tick = 0;
	while($running) {
		$tick++;
		$wait = BotHandler::loop(); //loop through all bots
		irc_cache::loop();
		Database::cleanup(); //clean up Database (free mysql querys, etc)
		if(USE_PCNTL && PCNTL_DISPATCH) pcntl_signal_dispatch();
		if(SANDBOX) Sandbox::loop();
		if(Timer::loop()) $wait = false; 
		if($wait) usleep($sleep);
		if(DAEMONIZE) ob_flush();
		if(PHP_GARBAGE_COLLECTOR && ($tick % 100) == 0) gc_collect_cycles();
	}
	//crashed...
}

function output($buffer) {
	if(DAEMONIZE) return; //TODO: Maybe write log files?
}

function controlled_crash($errmsg,$errdesc) {
	global $running;
	//controlled crash -> close everything and restart after 10 seconds
	echo$errmsg."\n  ".$errdesc."\n";
	$running = false;
}

function shutdown($signal = false) {
	BotHandler::shutdown();
	Database::shutdown();
	IRC_Cache::shutdown();
	if(DAEMONIZE) {
		unlink(PIDFILE);
		ob_end_flush();
	}
	exit;
}

?>