<?php
require_once("irc_channel.class.php");
require_once("irc_user.class.php");
require_once("irc_chanuser.class.php");
require_once("irc_ban.class.php");
require_once("CacheObject.class.php");

/* IDEA
only add new users and channels to the array if they are visible for the bot (onJoin , ... events)
*/

class IRC_Cache {
	private static $users = array();
	private static $channels = array();
	const FLAG_CHECKBOTS = 0x0001;
	const FLAG_GOT_CHANMODE = 0x0002;
	const FLAG_GOT_CHANFLAGS = 0x0004;
	private static $loopflags;
	private static $checkcache;
	private static $chanmodes,$chanflags;
	private static $chanmodetype;
	
	/* public static void loop(void)
	* garbage collector for invisible channels and users
	*/
	public static function loop() {
		$checkCacheTimeout = (time() - self::$checkcache > 10);
		if($checkCacheTimeout) self::$checkcache = time();
		
		foreach(self::$channels as $chanindex => $chan) {
			$keep = false;
			if((self::$loopflags & self::FLAG_CHECKBOTS) > 0) {
				for(list($user,$index) = $chan->getUsers(); $user != null; list($user,$index) = $chan->getUsers($index)) {
					if($user->isBot()) $keep = true;
				}
			} else 
				$keep = ($chan->getUserCount() != 0);
			if(!$keep && !WhoisHandler::channelInUse($chan)) {
				unset(self::$channels[$chanindex]);
				for(list($user,$index) = $chan->getUsers(); $user != null; list($user,$index) = $chan->getUsers($index)) {
					$user->delChannel($chan);
				}
			} else {
				$prevchan = $chan;
				if($checkCacheTimeout) {
					$chan->checkCacheTimeout();
				}
			}
		}
		$prevuser = null;
		foreach(self::$users as $userindex => $user) {
			list($cchan,$index) = $user->getChannels();
			if($cchan == null && !$user->isBot()) {
				unset(self::$users[$index]);
			} else 
				$prevuser = $user;
		}
	}
	
	public static function shutdown() {
		self::$users = array();
		self::$channels = array();
	}
	
	/* private static void addUser(IRC_User $user)
	* adds a new user object to the object list
	*/
	private static function addUser($user) {
		if(!is_a($user,"IRC_User")) return;
		//FIXPOINT: add check if object is already in the array
		self::$users[strtolower($user->getNick())] = $user;
	}
	
	/* private static void delUser(IRC_User $user)
	* removes a user object from the object list
	*/
	private static function delUser($user) {
		if(!is_a($user,"IRC_User")) return;
		if(($id = array_search($user, self::$users)) == true)
			unset(self::$users[$id]);
	}
	
	/* private static void addChannel(IRC_Channel $channel)
	* adds a new channel object to the object list
	*/
	private static function addChannel($channel) {
		if(!is_a($channel,"IRC_Channel")) return;
		//FIXPOINT: add check if object is already in the array
		self::$channels[strtolower($channel->getName())] = $channel;
	}
	
	/* public static void recheckBots(void)
	* tells the garbage collector (function loop(), line 16) to check if there is at least one bot in each channel (otherwise the channel will be removed)
	* this function should be called when a bot gets removed or parted a channel
	*/
	public static function recheckBots() {
		self::$loopflags |= self::FLAG_CHECKBOTS;
	}
	
	/* public static IRC_User getUserByMask(String $hostmask)
	* returns a new or already existing user object based on $hostmask (nick!user@host)
	*/
	public static function getUserByMask($hostmask) {
		if(!is_string($hostmask)) return;
		$nick = null;
		$user = null;
		$host = null;
		$exp1 = explode("!",$hostmask,2);
		if(count($exp1) == 2) {
			$exp2 = explode("@",$exp1[1],2);
			$nick = $exp1[0];
			$user = $exp2[0];
			$host = $exp2[1];
		} else {
			$exp2 = explode("@",$exp1[0],2);
			if(count($exp2) == 2) {
				$user = $exp2[0];
				$host = $exp2[1];
			} else {
				$host = $exp2[0];
			}
		}
		if($nick != null && array_key_exists(strtolower($nick),self::$users)) {
			$irc_user = self::$users[strtolower($nick)];
			if($irc_user->isRegistering()) {
				$irc_user->register($host);
			}
			return $irc_user;
		}
		$newuser = new IRC_User($nick,$user,$host);
		if($nick != null) {
			self::addUser($newuser);
		}
		return $newuser;
	}
	
	/* public static IRC_User getUserByNick(String $nick, boolean $create = true)
	* returns a existing user object (or a new one if $create is true) based on $nick
	*/
	public static function getUserByNick($nick, $create = true) {
		if($nick != null && array_key_exists(strtolower($nick),self::$users)) {
			return self::$users[strtolower($nick)];
		}
		if($create) {
			$newuser = new IRC_User($nick,null,null);
			if($nick != null) {
				self::addUser($newuser);
			}
			return $newuser;
		} else
			return null;
	}
	
	/* public static IRC_User getUserByAuth(String $auth)
	* returns a existing user object based on $auth
	*/
	public static function getUserByAuth($auth) {
		foreach(self::$users as $irc_user) {
			if(strtolower($irc_user->getAuth()) == strtolower($auth)) {
				return $irc_user;
			}
		}
		return null;
	}
	
	/* public static array getUsers(void)
	* returns all User Objects
	*/
	public static function getUsers() {
		return self::$users;
	}
	
	/* public static IRC_User newUser(String $nick, String $ident, String $host)
	* creates a new user object
	* should only be used to create new bot users on raw 001
	*/
	public static function newUser($nick, $ident, $host) {
		$newuser = new IRC_User($nick,$ident,$host);
		if($nick != null) {
			self::addUser($newuser);
		}
		return $newuser;
	}
	
	/* public static void addBot(IRC_User $bot)
	* marks a user passed in $bot as a bot
	* bots are used to prevent channels with users marked as bots on its userlist from getting removed by the garbage collector.
	*/
	public static function addBot($bot) {
		if(!is_a($bot,"IRC_User")) return;
		$bot->setBot(true);
	}
	
	/* public static void delBot(IRC_User $bot)
	* marks a user passed in $bot as a normal user (remove bot flag)
	*/
	public static function delBot($bot) {
		if(!is_a($bot,"IRC_User")) return;
		$bot->setBot(false);
		self::$loopflags |= self::FLAG_CHECKBOTS;
	}
	
	//getBots unused
	
	/* private static IRC_Channel getChannel(String $name, boolean $create = false)
	* returns an existing channel object (or creates a new one if $create is true) based on the channels name passed in $name
	* channels with no users in it gets removed by the garbage collector
	*/
	public static function getChannel($name, $create = false) {
		if(!is_string($name)) return;
		if(array_key_exists(strtolower($name),self::$channels)) return self::$channels[strtolower($name)];
		if($create) {
			$channel = new IRC_Channel($name);
			self::addChannel($channel);
			return $channel;
		} else {
			return null;
		}
	}
	
	/* public static boolean join(IRC_User $user, String $chan)
	*  public static boolean join(IRC_User $user, IRC_ChanUser $chan)
	* adds the channel object to the users channel list and adds the user object to the channels user list
	* should only be called by the CacheMultiplexter!
	*/
	public static function join($user, $chan) {
		if(!is_a($user,"IRC_User") || !(is_string($chan) || is_a($chan,"IRC_Channel"))) return;
		if(is_a($chan,"IRC_Channel"))
			$channel = $chan;
		else
			$channel = self::getChannel($chan,true);
		$chanuser = new IRC_ChanUser($user,$channel);
		if($user->isOnChannel($channel) || $channel->userOnChan($user)) return false;
		$user->addChannel($chanuser);
		$channel->addUser($chanuser);
		return true;
	}
	
	/* public static boolean part(IRC_User $user, String $chan)
	*  public static boolean part(IRC_User $user, IRC_ChanUser $chan)
	* removes the channel object from the users channel list and removes the user object from the channels user list
	* should only be called by the CacheMultiplexter!
	*/
	public static function part($user, $chan) {
		if(!is_a($user,"IRC_User") || !(is_string($chan) || is_a($chan,"IRC_Channel"))) return;
		if(is_a($chan,"IRC_Channel"))
			$channel = $chan;
		else
			$channel = self::getChannel($chan,true);
		if($user->isOnChannel($channel)) {
			$user->delChannel($channel);
			$channel->delUser($user);
			return true;
		}
		return false;
	}
	
	/* public static boolean mode(IRC_User $user, String $chan, String $modes)
	*  public static boolean mode(IRC_User $user, IRC_ChanUser $chan, String $modes)
	* parses the mode string and stores the new channel modes in the channel object
	* should only be called by the CacheMultiplexter!
	*/
	public static function mode($user, $chan, $modes) {
		if(!is_a($user,"IRC_User") || !(is_string($chan) || is_a($chan,"IRC_Channel"))) return;
		if(is_a($chan,"IRC_Channel"))
			$channel = $chan;
		else
			$channel = self::getChannel($chan,true);
		return $channel->setMode($modes);
	}
	public static function mode324($chan, $modes) {
		if(!(is_string($chan) || is_a($chan,"IRC_Channel"))) return;
		if(is_a($chan,"IRC_Channel"))
			$channel = $chan;
		else
			$channel = self::getChannel($chan,true);
		return $channel->setMode($modes);
	}
	
	/* public static boolean nick(IRC_User $user, String $newnick)
	* renames the user
	* should only be called by the CacheMultiplexter!
	*/
	public static function nick($user, $newnick) {
		if(!is_a($user,"IRC_User")) return;
		if($user->getNick() == $newnick) return false;
		$user->setNick($newnick);
		return true;
	}
	
	/*
	* renames the user in the array
	* should only be called by the User object!
	*/
	public static function changenick($oldnick, $newnick) {
		self::$users[strtolower($newnick)] = self::$users[strtolower($oldnick)];
		unset(self::$users[strtolower($oldnick)]);
	}
	
	/* public static boolean quit(IRC_User $user)
	* removes the user object from the user list of all channels the user was on and removes the user
	* should only be called by the CacheMultiplexter!
	*/
	public static function quit($user) {
		if(!is_a($user,"IRC_User")) return;
		list($cchan,$index) = $user->getChannels();
		if($cchan == null) return false;
		for(list($channel,$index) = $user->getChannels(null); $channel != null; list($channel,$index) = $user->getChannels($index)) {
			$channel->delUser($user);
			//user.delChannel(channel); //not needed we'll delete the whole User later (we'll keep the channel entrys in the user object to work with them in later quit functions)
		}
		self::delUser($user);
		return true;
	}
	
	/* public static void recv367(String $mask)
	* adds the ban to the channel ban list
	* should only be called by class Bot!
	*/
	public static function recv367($chan,$mask) {
		$channel = self::getChannel($chan,true);
		$channel->addBan($mask);
	}
	
	public static function getUserCount() {
		return count(self::$users);
	}
	
	public static function setValidChanModes($chanmodes) {
		if((self::$loopflags & self::FLAG_GOT_CHANMODE) > 0) return;
		self::$loopflags |= self::FLAG_GOT_CHANMODE;
		if(!is_array(self::$chanmodes)) self::$chanmodes = array();
		if(!is_array(self::$chanmodetype))self::$chanmodetype = array();
		$flag = 0x0001 << count(self::$chanmodes);
		$typeblocks = explode(",",$chanmodes);
		//b,k,l,cCimMnpstrDdRz
		for($block = 0; $block < 4; $block++) {
			for($i = 0; $i < strlen($typeblocks[$block]); $i++) {
				$mode = $typeblocks[$block][$i];
				self::$chanmodes[$mode] = $flag;
				self::$chanmodetype[$flag] = $block+1;
				$flag = $flag << 1;
			}
		}
	}
	
	public static function setValidChanFlags($chanflags) {
		if((self::$loopflags & self::FLAG_GOT_CHANFLAGS) > 0) return;
		self::$loopflags |= self::FLAG_GOT_CHANFLAGS;
		if(!is_array(self::$chanflags)) self::$chanmodes = array();
		if(!is_array(self::$chanmodes)) self::$chanmodes = array();
		if(!is_array(self::$chanmodetype))self::$chanmodetype = array();
		$flag = 0x0001 << count(self::$chanmodes);
		$typeblocks = explode(")",$chanflags);
		//(ov)@+
		for($i = 1; $i < strlen($typeblocks[0]); $i++) {
			$mode = $typeblocks[0][$i];
			self::$chanmodes[$mode] = $flag;
			self::$chanmodetype[$flag] = 5;
			self::$chanflags[$typeblocks[1][$i-1]] = $flag;
			$flag = $flag << 1;
		}
	}
	
	public static function getModeFlag($mode) {
		if(array_key_exists($mode,self::$chanmodes)) {
			return self::$chanmodes[$mode];
		} else {
			return 0;
		}
	}
	
	public static function getModeType($mode) {
		if(array_key_exists($mode,self::$chanmodes)) {
			return self::$chanmodetype[self::$chanmodes[$mode]];
		} else {
			return 0;
		}
	}
	
	public static function getUserModeFlag($umode) {
		if(array_key_exists($umode,self::$chanflags)) {
			return self::$chanflags[$umode];
		} else {
			return 0;
		}
	}
	
	public static function flagsToChanModes($flags) {
		if(!is_array(self::$chanmodes)) return;
		$modes = "";
		$params = "";
		foreach(self::$chanmodes as $mode => $flag) {
			if(($flags & $flag) > 0) {
				$modes.=$mode;
			}
		}
		return $modes;
	}
	
	public static function flagToChanMode($flags,$usermode = false) {
		$array = ($usermode ? self::$chanflags : self::$chanmodes);
		if(!is_array($array)) return;
		foreach($array as $mode => $flag) {
			if($flags == $flag) {
				return $mode;
			}
		}
		return null;
	}
	
}
