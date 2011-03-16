--
-- Datenbank: `neonserv`
--

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `bans`
--

CREATE TABLE IF NOT EXISTS `bans` (
  `ban_id` int(11) NOT NULL auto_increment,
  `ban_channel` int(11) NOT NULL,
  `ban_mask` varchar(250) NOT NULL,
  `ban_triggered` int(11) NOT NULL,
  `ban_timeout` int(11) NOT NULL,
  `ban_owner` varchar(250) NOT NULL,
  `ban_reason` varchar(512) NOT NULL,
  PRIMARY KEY  (`ban_id`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=9 ;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `bots`
--

CREATE TABLE IF NOT EXISTS `bots` (
  `id` int(11) NOT NULL auto_increment,
  `active` tinyint(1) NOT NULL,
  `owner` int(11) NOT NULL,
  `nick` varchar(255) NOT NULL,
  `server` varchar(255) NOT NULL,
  `port` int(5) NOT NULL,
  `pass` varchar(255) NOT NULL,
  `ssl` tinyint(1) NOT NULL,
  `bind` varchar(255) default NULL,
  `ident` varchar(12) NOT NULL,
  `realname` varchar(255) NOT NULL,
  `automodes` varchar(20) NOT NULL,
  `whoisbot` tinyint(1) NOT NULL,
  `botclass` varchar(50) NOT NULL,
  `bindFrom` int(11) default NULL COMMENT 'use same binds like this bot',
  PRIMARY KEY  (`id`),
  UNIQUE KEY `nick` (`nick`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=4 ;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `bot_binds`
--

CREATE TABLE IF NOT EXISTS `bot_binds` (
  `id` int(11) NOT NULL auto_increment,
  `botid` int(11) NOT NULL,
  `command` varchar(60) NOT NULL,
  `function` varchar(60) NOT NULL,
  `parameters` varchar(100) NOT NULL,
  `global_access` int(3) NOT NULL,
  `flags` tinyint(4) NOT NULL,
  PRIMARY KEY  (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=29 ;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `bot_channels`
--

CREATE TABLE IF NOT EXISTS `bot_channels` (
  `id` int(11) NOT NULL auto_increment,
  `botid` int(11) NOT NULL,
  `chanid` int(11) NOT NULL,
  `trigger` varchar(50) NOT NULL,
  PRIMARY KEY  (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=6 ;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `channels`
--

CREATE TABLE IF NOT EXISTS `channels` (
  `channel_id` int(11) NOT NULL auto_increment,
  `channel_name` varchar(250) NOT NULL,
  `channel_maxusers` int(5) NOT NULL,
  `channel_lastvisit` int(11) NOT NULL,
  `channel_pubcmd` tinyint(3) NOT NULL,
  `channel_nogaccess` tinyint(1) NOT NULL,
  `channel_canadd` tinyint(3) NOT NULL,
  `channel_candel` tinyint(3) NOT NULL,
  `channel_canclvl` tinyint(3) NOT NULL,
  `channel_staticban` tinyint(3) NOT NULL,
  `channel_protect` tinyint(1) NOT NULL,
  `channel_canop` tinyint(3) NOT NULL,
  `channel_canvoice` tinyint(3) NOT NULL,
  `channel_getop` tinyint(3) NOT NULL,
  `channel_getvoice` tinyint(3) NOT NULL,
  `channel_greeting` varchar(512) NOT NULL,
  `channel_usergreeting` varchar(512) NOT NULL,
  `channel_userinfo` tinyint(3) NOT NULL,
  `channel_maxrepeat` smallint(5) NOT NULL,
  `channel_maxflood` smallint(5) NOT NULL,
  `channel_floodtime` smallint(5) NOT NULL,
  `channel_dynlimit` smallint(5) NOT NULL,
  PRIMARY KEY  (`channel_id`),
  UNIQUE KEY `channel_name` (`channel_name`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=5 ;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `chanusers`
--

CREATE TABLE IF NOT EXISTS `chanusers` (
  `chanuser_id` int(11) NOT NULL auto_increment,
  `chanuser_cid` int(11) NOT NULL,
  `chanuser_uid` int(11) NOT NULL,
  `chanuser_access` int(3) NOT NULL,
  `chanuser_flags` int(11) NOT NULL,
  `chanuser_seen` int(11) NOT NULL,
  `chanuser_info` varchar(512) NOT NULL,
  PRIMARY KEY  (`chanuser_id`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=15 ;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `noinvite`
--

CREATE TABLE IF NOT EXISTS `noinvite` (
  `id` int(11) NOT NULL auto_increment,
  `cid` int(11) NOT NULL,
  `uid` int(11) NOT NULL,
  PRIMARY KEY  (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `users`
--

CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int(11) NOT NULL auto_increment,
  `user_user` varchar(250) NOT NULL,
  `user_access` int(4) NOT NULL,
  `user_flags` int(11) NOT NULL,
  PRIMARY KEY  (`user_id`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=7 ;
