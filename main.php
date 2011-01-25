<?php
error_reporting(E_ALL);

require_once("cache/irc_cache.class.php");
require_once("cache/CacheMultiplexer.class.php");
require_once("irc/BotHandler.class.php");
require_once("irc/WhoisHandler.class.php"); //TODO!


new CacheMultiplexer();


$settings = array();
$settings['server'] = "94.23.28.59";
$settings['port'] = 6667;
$settings['ssl'] = false;
$settings['bind'] = false;

$settings['nick'] = "TestServ";
$settings['ident'] = "test";
$settings['realname'] = "TestServ Name";

$settings['whoisHost'] = true;


BotHandler::addBot($settings);

while(true) {
	$wait = BotHandler::loop();
	if($wait) usleep(1000000/100);
}

?>