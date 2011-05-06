<?php
require_once("DB_Channel.class.php");
require_once("DB_User.class.php");
require_once("DB_ChanUser.class.php");
require_once("DB_Ban.class.php");


class Database {
	private static $mysql;
	private static $firstchan,$firstuser;
	private static $channeltrigger = array();
	private static $lastcollect;
	
	public static function init() {
		if(defined("CONFIG_LOADED")) {
			global $mysql;
			self::$mysql = $mysql;
			self::$mysql['res'] = array();
			$retn = true;
			self::$mysql['conn'] = mysql_connect(self::$mysql['host'],self::$mysql['user'],self::$mysql['pass'],true) or $retn=false;
			mysql_select_db(self::$mysql['base']) or $retn=false;
			if(USE_PCNTL) {
				//setup autosave timer
				Timer::newTimer(1800,"Database","autosave",array());
			}
			return $retn;
		} else return false;
	}
	
	public static function cleanup() {
		foreach(self::$mysql['res'] as $id => $result) {
			@mysql_free_result($result);
		}
		self::$mysql['res'] = array();
		if(time() - self::$lastcollect >= 60) { //garbage collector ;)
			self::$lastcollect = time();
			self::garbage_collector();
		}
		if(!USE_PCNTL) {
			//save all unsaved datas!
			//this is very cpu inefficient (looping through each channel user chanuser ban every time)
			self::save();
		}
	}
	
	private static function garbage_collector() {
		//check all channels
		$lastchan = null;
		for($chan = self::$firstchan; $chan != null; $chan = $chan->nextchan) {
			if(!$chan->isinuse()) {
				//kick out of the memory
				self::save_class($chan);
				for($chanuser = $chan->getUsers(null,false); $chanuser != null; $chanuser = $chan->getUsers($chanuser,false)) {
					self::save_class($chanuser);
					$chanuser->destroy(); //a chanuser can't exist without its channel AND user object
				}
				for($ban = $chan->getBans(null,false); $ban != null; $ban = $chan->getBans($ban,false)) {
					self::save_class($ban);
				}
				$chan->destroy();
				if($lastchan == null) {
					self::$firstchan = $chan->nextchan;
				} else {
					$lastchan->nextchan = $chan->nextchan;
				}
			} else {
				$lastchan = $chan;
			}
		}
		$lastuser = null;
		for($user = self::$firstuser; $user != null; $user = $user->nextuser) {
			if(!$user->isinuse()) {
				self::save_class($user);
				for($chanuser = $user->getChannels(null,false); $chanuser != null; $chanuser = $user->getChannels($chanuser,false)) {
					self::save_class($chanuser);
					$chanuser->destroy(); //a chanuser can't exist without its channel AND user object
				}
				if($lastuser == null) {
					self::$firstuser = $user->nextuser;
				} else {
					$lastuser->nextuser = $user->nextuser;
				}
			} else {
				$lastuser = $user;
			}
		}
	}
	
	public static function shutdown() {
		//save all unsaved datas!
		self::save();
	}
	
	public static function save_class($class) {
		if($class->isUnsaved()) {
			if(is_a($class,"DB_ChanUser")) { $table = "chanusers"; $idfield = "chanuser_id"; }
			if(is_a($class,"DB_Channel")) { $table = "channels"; $idfield = "channel_id"; }
			if(is_a($class,"DB_User")) { $table = "users"; $idfield = "user_id"; }
			if(is_a($class,"DB_Ban")) { $table = "bans"; $idfield = "ban_id"; }
			$query = "UPDATE `".$table."` SET ";
			$fields = $class->getUnsavedFields();
			$i = 0;
			foreach($fields as $name => $value) {
				if($i > 0) $query.=", ";
				$query .= "`".$name."` = ".(is_null($value) ? "NULL" : "'".mysql_real_escape_string($value)."'");
				$i++;
			}
			$query .= " WHERE `".$idfield."` = '".$class->getID()."'";
			self::query($query);
			$class->saved();
		}
	}
	
	public static function save($class = null) {
		if($class != null) {
			if(USE_PCNTL) self::save_class($class);
			return;
		}
		for($chan = self::$firstchan; $chan != null; $chan = $chan->nextchan) {
			self::save_class($chan);
			for($chanuser = $chan->getUsers(null,false); $chanuser != null; $chanuser = $chan->getUsers($chanuser,false)) {
				self::save_class($chanuser);
			}
			for($ban = $chan->getBans(null,false); $ban != null; $ban = $chan->getBans($ban,false)) {
				self::save_class($ban);
			}
		}
		for($user = self::$firstuser; $user != null; $user = $user->nextuser) {
			self::save_class($user);
			for($chanuser = $user->getChannels(null,false); $chanuser != null; $chanuser = $user->getChannels($chanuser,false)) {
				self::save_class($chanuser);
			}
		}
	}
	
	public static function autosave() {
		self::save();
		Timer::newTimer(1800,"Database","autosave",array());
	}
	
	/*
		PRIVATE!
		external riggered by
			- FunCommands->query
	*/
	public static function query($query) {
		if(!mysql_ping()) {
			self::$mysql['conn'] = mysql_connect(self::$mysql['host'],self::$mysql['user'],self::$mysql['pass'],true);
			if(!self::$mysql['conn'] || !mysql_select_db(self::$mysql['base'])) {
				controlled_crash("[CRASH] could not reconnect to mysql server...",mysql_error());
				return null;
			}
		}
		if(DEBUG_MYSQL) echo$query."\n";
		$result = mysql_query($query) or print(mysql_error());
		if(preg_match("/^SELECT(.*)/i",$query)) {
			self::$mysql['res'][] = $result;
		}
		return $result;
	}
	
	private static function load() {
		
	}
	
	/* public static array getBots(int $owner)
	* returns an array containing a settings (sub)array for each Bot.
	*/
	public static function getBots($owner) {
		$bots=array();
		$result = self::query("SELECT * FROM `bots` WHERE `active` = '1' AND `owner` = '".mysql_real_escape_string($owner)."'");
		while($settings = mysql_fetch_array($result)) {
			$settings['ssl'] = ($settings['ssl'] == "1");
			$settings['whoisbot'] = ($settings['whoisbot'] == "1");
			$bots[] = $settings;
		}
		return $bots;
	}
	
	/* public static void getBotBinds(Bot $bot)
	*/
	public static function loadBotBinds($bot) {
		if(!is_a($bot,"Bot")) return;
		$botid = $bot->getBotBindID();
		$binds = array();
		$result = self::query("SELECT * FROM `bot_binds` WHERE `botid` = '".$botid."'");
		if(mysql_num_rows($result) == 0) return $binds;
		while($bind = mysql_fetch_array($result)) {
			$binds[] = $bind;
		}
		return $binds;
	}
	
	/* public static void addBotBind(Bot $bot, String $command, String $function, String $params)
	*/
	public static function addBotBind($bot,$command,$function,$params) {
		if(!is_a($bot,"Bot")) return;
		$botid = $bot->getBotBindID();
		self::query("INSERT INTO `bot_binds` (`botid`,`command`,`function`,`parameters`) VALUES ('".$botid."','".mysql_real_escape_string($command)."','".mysql_real_escape_string($function)."','".mysql_real_escape_string($params)."')");
	}
	
	/* public static void addBotBind(Bot $bot, String $command, String $function, String $params)
	*/
	public static function delBotBind($bot,$command = null) {
		if(!is_a($bot,"Bot")) return self::_delBotBind($bot);
		$botid = $bot->getBotBindID();
		$result = self::query("SELECT * FROM `bot_binds` WHERE `botid` = '".$botid."' AND `command` = '".mysql_real_escape_string($command)."'");
		if(mysql_num_rows($result) == 0) return;
		$row = mysql_fetch_array($result);
		self::_delBotBind($row['id']);
	}
	private static function _delBotBind($id) {
		self::query("DELETE FROM `bot_binds` WHERE `id` = '".$id."'");
	}
	
	/* public static boolean isNoInvite(DB_User $user, DB_Channel $channel)
	*/
	public static function isNoInvite($user,$channel) {
		if(!is_a($user,"DB_User") || !is_a($channel,"DB_Channel")) return;
		$result = self::query("SELECT * FROM `noinvite` WHERE `uid` = '".$user->getID()."' AND `cid` = '".$channel->getID()."'");
		return (mysql_num_rows($result) > 0);
	}
	
	public static function setNoInvite($user,$channel,$noinvite) {
		if(!is_a($user,"DB_User") || !is_a($channel,"DB_Channel")) return;
		$result = self::query("SELECT * FROM `noinvite` WHERE `uid` = '".$user->getID()."' AND `cid` = '".$channel->getID()."'");
		if(mysql_num_rows($result) == 0 && $noinvite) {
			self::query("INSERT INTO `noinvite` (`cid`,`uid`) VALUES ('".$channel->getID()."','".$user->getID()."')");
		} elseif(mysql_num_rows($result) > 0 && !$noinvite) {
			self::query("DELETE FROM `noinvite` WHERE `cid` = '".$channel->getID()."' AND `uid` = '".$user->getID()."'");
		}
	}
	
	/* public static void changeAuth(String $oldauth, String $newauth)
	* this function gets called if someone renamed his AuthServ account
	*/
	public static function changeAuth($oldauth,$newauth) {
		
	}
	
	/* public static String getAuthIfExisting(String $auth)
	* this function returns the given Username with correct case if it's known
	*/
	public static function getAuthIfExisting($auth) {
		return null;
	}
	
	/* public static array getBotChannels(Bot $bot)
	* returns an array containing all channels the bot has to join
	*/
	public static function getBotChannels($bot) {
		if(!is_a($bot,"Bot")) return;
		$botid = $bot->getBotID();
		$channels = array();
		$result = self::query("SELECT `channels`.`channel_name`, `channels`.`channel_id`, `bot_channels`.`trigger` FROM `bot_channels` LEFT JOIN `channels` ON `bot_channels`.`chanid` = `channels`.`channel_id` WHERE `bot_channels`.`botid` = '".$botid."'");
		if(mysql_num_rows($result) == 0) return array();
		while($chan = mysql_fetch_row($result)) {
			$channels[] = $chan[0];
			self::$channeltrigger[$botid][$chan[1]] = $chan[2]; //TDOD: replace dirty hack to prevent requesting channel trigger each time
		}
		return $channels;
	}
	
	
	public static function addBotChannel($bot,$channel,$trigger = null) {
		if(!is_a($bot,"Bot") || !is_a($channel,"DB_Channel")) return;
		$botid = $bot->getBotID();
		if($trigger == null) {
			$settings = $bot->getBotSettings();
			$trigger = $settings['defaulttrigger'];
		}
		$result = self::query("SELECT `bot_channels`.`id` FROM `bot_channels` WHERE `bot_channels`.`botid` = '".$botid."' AND `bot_channels`.`chanid` = '".$channel->getID()."'");
		if(mysql_num_rows($result) > 0) return;
		self::query("INSERT INTO `bot_channels` (`botid`, `chanid`, `trigger`) VALUES ('".$botid."','".$channel->getID()."','".mysql_real_escape_string($trigger)."')");
		self::$channeltrigger[$botid][$channel->getID()] = $trigger;
	}
	
	public static function delBotChannel($bot,$channel) {
		if(!is_a($bot,"Bot") || !is_a($channel,"DB_Channel")) return;
		$botid = $bot->getBotID();
		$result = self::query("SELECT `bot_channels`.`id` FROM `bot_channels` WHERE `bot_channels`.`botid` = '".$botid."' AND `bot_channels`.`chanid` = '".$channel->getID()."'");
		if(mysql_num_rows($result) == 0) return;
		$row = mysql_fetch_array($result);
		unset(self::$channeltrigger[$botid][$row['id']]);
		self::query("DELETE FROM `bot_channels` WHERE `id` = '".$row['id']."'");
	}
	
	private static function _isBotOnChannel_recrusiv_getTopBotID($lastID) {
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if($bot->getBotID() == $lastID) {
				$row = $bot->getBotSettings();
			}
		}
		if($row['owner'] != 0) {
			return self::_isBotOnChannel_recrusiv_getTopBotID($row['owner']);
		} else {
			return $row['id'];
		}
	}
	
	private static function _isBotOnChannel_recrusiv_isOnChannel($lastID,$channel) {
		$return = array_key_exists($channel->getID(),self::$channeltrigger[$lastID]);
		if(!$return) {
			for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
				$settings = $bot->getBotSettings();
				if($settings['owner'] == $lastID) {
					if(($return = self::_isBotOnChannel_recrusiv_isOnChannel($settings['id'],$channel))) break;
				}
			}
		}
		return $return;
	}
	
	public static function isBotOnChannel($bot,$channel,$anyBot = false) {
		if($bot == null && is_a($channel,"DB_Channel")) return self::isAnyBotOnChannel($channel);
		if(!is_a($bot,"Bot") || !is_a($channel,"DB_Channel")) return;
		$botid = $bot->getBotID();
		$channels = array();
		$return = array_key_exists($channel->getID(),self::$channeltrigger[$botid]);
		if(!$return && $anyBot) {
			$topid = self::_isBotOnChannel_recrusiv_getTopBotID($botid);
			$return = self::_isBotOnChannel_recrusiv_isOnChannel($botid,$channel);
		}
		return $return;
	}
	
	public static function isAnyBotOnChannel($channel) {
		if(!is_a($channel,"DB_Channel")) return;
		for($bot = BotHandler::getBot(); $bot != null; $bot = BotHandler::getBot($bot)) {
			if(array_key_exists($channel->getID(),self::$channeltrigger[$bot->getBotID()])) return true;
		}
		return false;
	}
	
	/* public String getChannelTrigger(Bot $bot, IRC_Channel $channel)
	* returns the trigger the bot has on the channel (or the default trigger)
	*/
	public static function getChannelTrigger($bot,$channel) {
		if(!is_a($bot,"Bot") || !is_a($channel,"IRC_Channel")) return;
		//bot id ($settings['id']) can be requested with $bot->getBotID();
		$botid = $bot->getBotID();
		$trigger = "+";
		if(array_key_exists($botid,self::$channeltrigger) && array_key_exists(strtolower($channel->getName()),self::$channeltrigger[$botid])) {
			$trigger = self::$channeltrigger[$botid][strtolower($channel->getName())];
		} else {
			$db_channel = Database::getChannel($channel);
			$result = self::query("SELECT `trigger` FROM `bot_channels` WHERE `botid` = '".$botid."' AND `chanid` = '".$db_channel->getID()."'");
			if(mysql_num_rows($result) > 0) {
				$row = mysql_fetch_array($result);
				$trigger = $row['trigger'];
			}
			self::$channeltrigger[$botid][strtolower($channel->getName())] = $trigger;
		}
		return $trigger;
	}
	
	/* public String getChannelTrigger(Bot $bot, IRC_Channel $channel)
	* returns the trigger the bot has on the channel (or the default trigger)
	*/
	public static function setChannelTrigger($bot,$channel,$trigger) {
		if(!is_a($bot,"Bot") || !is_a($channel,"IRC_Channel")) return;
		//bot id ($settings['id']) can be requested with $bot->getBotID();
		$botid = $bot->getBotID();
		self::$channeltrigger[$botid][strtolower($channel->getName())] = $trigger;
		$db_channel = Database::getChannel($channel);
		self::query("UPDATE `bot_channels` SET `trigger` = '".mysql_real_escape_string($trigger)."' WHERE `botid` = '".$botid."' AND `chanid` = '".$db_channel->getID()."'");
	}
	
	/* public DB_Channel getChannel(IRC_Channel $channel)
	* returns a instance of DB_Channel for the channel
	*/
	public static function getChannel($channel,$create = true) {
		if(!is_a($channel,"IRC_Channel") && !is_string($channel)) return;
		if(is_a($channel,"IRC_Channel"))
			$channame = $channel->getName();
		else
			$channame = $channel;
		//bot id ($settings['id']) can be requested with $bot->getBotID();
		$lastchan = null;
		for($chan = self::$firstchan; $chan != null; $chan = $chan->nextchan) {
			$lastchan = $chan;
			if(strtolower($chan->getName()) == strtolower($channame)) {
				$chan->triggered();
				return $chan;
			}
		}
		if(!$create) return null;
		$result = self::query("SELECT * FROM `channels` WHERE `channel_name` = '".mysql_real_escape_string($channame)."'");
		if(mysql_num_rows($result) > 0) {
			$newchan = new DB_Channel(mysql_fetch_array($result));
			if($lastchan == null) self::$firstchan = $newchan;
			else $lastchan->nextchan = $newchan;
			return $newchan;
		}
		return null;
	}
	
	/* public DB_Channel newChannel(IRC_Channel $channel)
	* returns a instance of DB_Channel for the channel
	*/
	public static function newChannel($channel) {
		if(!is_a($channel,"IRC_Channel") && !is_string($channel)) return;
		if(is_a($channel,"IRC_Channel"))
			$channame = $channel->getName();
		else
			$channame = $channel;
		$chan = self::getChannel($channel);
		if($chan != null) return $chan;
		self::query("INSERT INTO `channels` (`channel_name`) VALUES ('".mysql_real_escape_string($channame)."')");
		$chanid = mysql_insert_id();
		$result = self::query("SELECT * FROM `channels` WHERE `channel_id` = '".$chanid."'");
		$newchan = new DB_Channel(mysql_fetch_array($result));
		if(self::$firstchan == null) {
			self::$firstchan = $newchan;
		} else {
			for($chan = self::$firstchan; $chan != null; $chan = $chan->nextchan) {
				if($chan->nextchan == null) {
					$chan->nextchan = $newchan;
					break;
				}
			}
		}
		return $newchan;
	}
	
	/* public String getUser(IRC_User $user)
	* returns a instance of DB_User for the user
	*/
	public static function getUser($user,$create = true) {
		if(!is_a($user,"IRC_User") && !is_string($user)) return;
		if(is_a($user,"IRC_User"))
			$username = $user->getAuth();
		else
			$username = $user;
		if($username == null) return null;
		//bot id ($settings['id']) can be requested with $bot->getBotID();
		$lastuser = null;
		for($user = self::$firstuser; $user != null; $user = $user->nextuser) {
			$lastuser = $user;
			if(strtolower($user->getUsername()) == strtolower($username)) {
				$user->triggered();
				return $user;
			}
		}
		if(!$create) return null;
		$result = self::query("SELECT * FROM `users` WHERE `user_user` = '".mysql_real_escape_string($username)."'");
		if(mysql_num_rows($result) > 0) {
			$newuser = new DB_User(mysql_fetch_array($result));
			if($lastuser == null) self::$firstuser = $newuser;
			else $lastuser->nextuser = $newuser;
			return $newuser;
		}
		return null;
	}
	
	/* public String getUserByID(int $id)
	* returns a instance of DB_User for the user
	*/
	public static function getUserByID($id,$create = true) {
		$lastuser = null;
		for($user = self::$firstuser; $user != null; $user = $user->nextuser) {
			$lastuser = $user;
			if($user->getID() == $id) {
				$user->triggered();
				return $user;
			}
		}
		if(!$create) return null;
		$result = self::query("SELECT * FROM `users` WHERE `user_id` = '".$id."'");
		if(mysql_num_rows($result) > 0) {
			$newuser = new DB_User(mysql_fetch_array($result));
			if($lastuser == null) self::$firstuser = $newuser;
			else $lastuser->nextuser = $newuser;
			return $newuser;
		}
		return null;
	}
	
	/* public DB_User newUser(IRC_User $user)
	* returns a new instance of DB_Channel for the channel
	*/
	public static function newUser($user) {
		if(!is_a($user,"IRC_User") && !is_string($user)) return;
		if(is_a($user,"IRC_User"))
			$username = $user->getAuth();
		else
			$username = $user;
		$db_user = self::getUser($user);
		if($db_user == null) {
			//just add a new entry in the databse
			self::query("INSERT INTO `users` (`user_user`) VALUES ('".mysql_real_escape_string($username)."');");
			$userid = mysql_insert_id();
			$result = self::query("SELECT * FROM `users` WHERE `user_id` = '".$userid."'");
			$db_user = new DB_User(mysql_fetch_array($result));
			if(self::$firstuser == null) self::$firstuser = $db_user;
			else {
				for($user = self::$firstuser; $user != null; $user = $user->nextuser) {
					if($user->nextuser == null) {
						$user->nextuser = $db_user;
						break;
					}
				}
			}
		}
		return $db_user;
	}
	
	/* public DB_ChanUser newChanUser(DB_Channel $chan, DB_User $user)
	* returns a new instance of DB_ChanUser
	*/
	public static function newChanUser($chan,$user,$access = 1) {
		if(!is_a($chan,"DB_Channel") || !is_a($user,"DB_User")) return;
		$db_chanuser = $user->getChannel($chan);
		if($db_chanuser != null) return $db_chanuser;
		self::query("INSERT INTO `chanusers` (`chanuser_cid`,`chanuser_uid`,`chanuser_access`) VALUES ('".$chan->getID()."','".$user->getID()."','".mysql_real_escape_string($access)."');");
		$chanuserid = mysql_insert_id();
		$result = self::query("SELECT * FROM `chanusers` WHERE `chanuser_id` = '".$chanuserid."'");
		$db_chanuser = new DB_ChanUser($user,$chan,mysql_fetch_array($result));
		return $db_chanuser;
	}
	
	public static function delChanUser($chanuser) {
		if(!is_a($chanuser,"DB_ChanUser")) return;
		$db_channel = $chanuser->getChannel();
		$db_user = $chanuser->getUser();
		self::query("DELETE FROM `chanusers` WHERE `chanuser_id` = '".$chanuser->getID()."';");
		$db_channel->delUser($db_user);
		$db_user->delChan($db_channel);
	}
	
	public static function loadUsers($chan) {
		$result = self::query("SELECT * FROM `chanusers` LEFT JOIN `users` ON `user_id` = `chanuser_uid` WHERE `chanuser_cid` = '".$chan->getID()."'");
		if(mysql_num_rows($result) > 0) {
			while($chanuser = mysql_fetch_array($result)) {
				$user = self::getUser($chanuser['user_user'],false);
				if($user)
					$user->pass_core_data($chanuser);
				else {
					$user = new DB_User($chanuser);
					if(self::$firstuser == null)
						self::$firstuser = $user;
					else {
						for($cuser = self::$firstuser; $cuser != null; $cuser = $cuser->nextuser) {
							if($cuser->nextuser == null) {
								$cuser->nextuser = $user;
								break;
							}
						}
					}
				}
				new DB_ChanUser($user,$chan,$chanuser);
			}
		}
	}
	
	public static function loadChannels($user) {
		$result = self::query("SELECT * FROM `chanusers` LEFT JOIN `channels` ON `channel_id` = `chanuser_cid` WHERE `chanuser_uid` = '".$user->getID()."'");
		if(mysql_num_rows($result) > 0) {
			while($chanuser = mysql_fetch_array($result)) {
				$chan = self::getChannel($chanuser['channel_name'],false);
				if($chan)
					$chan->pass_core_data($chanuser);
				else {
					$chan = new DB_Channel($chanuser);
					if(self::$firstchan == null)
						self::$firstchan = $chan;
					else {
						for($cchan = self::$firstchan; $cchan != null; $cchan = $cchan->nextchan) {
							if($cchan->nextchan == null) {
								$cchan->nextchan = $chan;
								break;
							}
						}
					}
				}
				new DB_ChanUser($user,$chan,$chanuser);
			}
		}
	}
	
	public static function loadBans($chan) {
		$result = self::query("SELECT * FROM `bans` WHERE `ban_channel` = '".$chan->getID()."'");
		if(mysql_num_rows($result) > 0) {
			while($ban = mysql_fetch_array($result)) {
				new DB_Ban($chan,$ban);
			}
		}
	}
	
	public static function loadChannel($channel) {
		$result = self::query("SELECT * FROM `channels` WHERE `channel_name` = '".$channel->getName()."'");
		if(mysql_num_rows($result) > 0) {
			$channel->pass_core_data(mysql_fetch_array($result));
		}
	}
	
	public static function loadUser($user) {
		$result = self::query("SELECT * FROM `users` WHERE `user_user` = '".$channel->getUsername()."'");
		if(mysql_num_rows($result) > 0) {
			$user->pass_core_data(mysql_fetch_array($result));
		}
	}
	
	public static function delBanByID($id) {
		self::query("DELETE FROM `bans` WHERE `ban_id` = '".$id."'");
	}
	
	public static function addBan($chan,$ban) {
		self::query("INSERT INTO `bans` (`ban_channel`,`ban_mask`,`ban_triggered`,`ban_timeout`,`ban_owner`) VALUES ('".$chan->getID()."','".mysql_real_escape_string($ban->getMask())."','".time()."','".$ban->getTimeout()."','".mysql_real_escape_string($ban->getOwner())."')");
		return mysql_insert_id();
	}
	
	public static function getTableStats() {
		$stats = array();
		$result = self::query("SELECT COUNT(*) FROM `channels` WHERE `channel_disabled` = '0'");
		$row = mysql_fetch_row($result);
		$stats['channels'] = $row[0];
		$result = self::query("SELECT COUNT(*) FROM `users`");
		$row = mysql_fetch_row($result);
		$stats['users'] = $row[0];
		$result = self::query("SELECT COUNT(*) FROM `chanusers`");
		$row = mysql_fetch_row($result);
		$stats['chanusers'] = $row[0];
		$result = self::query("SELECT COUNT(*) FROM `bans`");
		$row = mysql_fetch_row($result);
		$stats['bans'] = $row[0];
		return $stats;
	}
	
	public static function getCacheStats() {
		$stats = array("channels" => 0, "users" => 0, "chanusers" => 0, "bans" => 0);
		for($chan = self::$firstchan; $chan != null; $chan = $chan->nextchan) {
			$stats['channels']++;
			for($chanuser = $chan->getUsers(null,false); $chanuser != null; $chanuser = $chan->getUsers($chanuser,false)) {
				$stats['chanusers']++;
			}
			for($ban = $chan->getBans(null,false); $ban != null; $ban = $chan->getBans($ban,false)) {
				$stats['bans']++;
			}
		}
		for($cuser = self::$firstuser; $cuser != null; $cuser = $cuser->nextuser) {
			$stats['users']++;
		}
		return $stats;
	}
	
	public static function getBanCount($id) {
		$result = self::query("SELECT COUNT(*) FROM `bans` WHERE `ban_channel` = '".$id."'");
		$row = mysql_fetch_row($result);
		return $row[0];
	}
	
	public static function storeEvent($channel,$nick,$auth,$command) {
		if(!is_a($channel,"DB_Channel")) return;
		self::query("INSERT INTO `events` (`cid`, `nick`, `auth`, `time`, `command`) VALUES ('".$channel->getID()."','".mysql_real_escape_string($nick)."','".mysql_real_escape_string($auth)."','".time()."','".mysql_real_escape_string($command)."')");
	}
	
	public static function getEvents($channel,$time,$match = "*") {
		if(!is_a($channel,"DB_Channel")) return;
		$match = str_replace("*","%",$match);
		$result = self::query("SELECT * FROM `events` WHERE `cid` = '".$channel->getID()."' AND `time` >= '".(time()-$time)."' AND `command` LIKE '".mysql_real_escape_string($match)."' ORDER BY `time` ASC");
		$return = array();
		while($event = mysql_fetch_array($result)) {
			$return[] = $event;
		}
		return $return;
	}
	
}

?>