<?php
if(!defined("ERRCHAN")) define("ERRCHAN","#neonserv");
set_error_handler("errorhandler",E_ALL & ~E_STRICT);

function errorhandler($errno, $errstr, $errfile, $errline, $errcontext) {
	switch ($errno) {
		case E_NOTICE:
		case E_USER_NOTICE:
			$errors = "Notice";
			break;
		case E_WARNING:
		case E_USER_WARNING:
			$errors = "Warning";
			break;
		case E_ERROR:
		case E_USER_ERROR:
			$errors = "Fatal Error";
			break;
		default:
			$errors = "Unknown";
			break;
	}
	$err = "".$errors.": ".$errstr." in ".$errfile." on line ".$errline."";
	echo$err."\n";
	$channel = irc_cache::getChannel(ERRCHAN);
	if($channel == null) return;
	if(!preg_match("#\[debug\]#i",$channel->getTopic())) return;
	for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
		if(($user = $bot->getBotUser()) != null && $channel->userOnChan($user)) {
			$bot->send("PRIVMSG ".ERRCHAN." :".$err);
			break;
		}
	}
}

?>