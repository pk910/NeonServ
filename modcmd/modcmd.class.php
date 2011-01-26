<?php
//         TYPE                PARAMETERS
define("BIND_JOIN",0x0001);  //Bot $bot, IRC_User $user, IRC_Channel $channel											a user joined a channel
define("BIND_PART",0x0002);  //Bot $bot, IRC_User $user, IRC_Channel $channel, String $reason							a user left a channel
define("BIND_KICK",0x0003);  //Bot $bot, IRC_User $user, IRC_Channel $channel, IRC_User $target, String $reason			a user ($user) kicked another user ($target) from a channel
define("BIND_QUIT",0x0004);  //Bot $bot, IRC_User $user, String $reason													a user disconnected from the network
define("BIND_MODE",0x0005);  //Bot $bot, IRC_User $user, String $modes													a user set a channel mode
define("BIND_TOPIC",0x0006); //Bot $bot, IRC_User $user, String $oldtopic, String $newtopic								a user changed the channel topic
define("BIND_PUB",0x0007);   //Bot $bot, IRC_User $user, IRC_Channel $channel, String $command, String[] $parameters	a user sent something to a channel beginning with $command ($typematch used)
define("BIND_PUBM",0x0008);  //Bot $bot, IRC_User $user, IRC_Channel $channel, String $text								a user sent something to a channel (no other BIND_PUB or BIND_CMD matching)
define("BIND_MSG",0x0009);   //Bot $bot, IRC_User $user, IRC_Channel $channel, String $command, String[] $parameters	a user sent something to the bot beginning with $command ($typematch used)
define("BIND_MSGM",0x000A);  //Bot $bot, IRC_User $user, IRC_Channel $channel, String $text								a user sent something to the bot (no other BIND_PUB or BIND_CMD matching)

//Special bind type for commands (channel trigger and combinations like +#channel or +command #channel gets parsed)
//Note: $channel can be NULL if the command gets passed as an query without a channel name in the command
define("BIND_CMD",0x000B);   //Bot $bot, IRC_User $user, IRC_Channel $channel, String $command, String[] $parameters 	a user sent a command $command beginning with the bots channel trigger ($typematch used)

class modcmd {
	
	public static function bind($bot,$type,$typematch,$class,$function) {
	
	}

}

?>