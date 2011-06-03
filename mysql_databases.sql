-- phpMyAdmin SQL Dump
-- version 3.3.10
-- http://www.phpmyadmin.net
--
-- Host: 127.0.0.1
-- Erstellungszeit: 04. Juni 2011 um 00:23
-- Server Version: 5.1.49
-- PHP-Version: 5.3.6

SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";

--
-- Datenbank: `neonserv_v4`
--

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `bans`
--

CREATE TABLE IF NOT EXISTS `bans` (
  `ban_id` int(11) NOT NULL AUTO_INCREMENT,
  `ban_channel` int(11) NOT NULL,
  `ban_mask` varchar(250) NOT NULL,
  `ban_triggered` int(11) NOT NULL,
  `ban_timeout` int(11) NOT NULL,
  `ban_owner` varchar(250) NOT NULL,
  `ban_reason` varchar(512) NOT NULL,
  PRIMARY KEY (`ban_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

--
-- Daten für Tabelle `bans`
--


-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `bots`
--

CREATE TABLE IF NOT EXISTS `bots` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `active` tinyint(1) NOT NULL,
  `owner` int(11) NOT NULL,
  `nick` varchar(255) NOT NULL,
  `server` varchar(255) NOT NULL,
  `port` int(5) NOT NULL,
  `pass` varchar(255) NOT NULL,
  `ssl` tinyint(1) NOT NULL,
  `bind` varchar(255) DEFAULT NULL,
  `ident` varchar(12) NOT NULL,
  `realname` varchar(255) NOT NULL,
  `automodes` varchar(20) NOT NULL,
  `whoisbot` tinyint(1) NOT NULL,
  `botclass` varchar(50) NOT NULL,
  `bindFrom` int(11) DEFAULT NULL COMMENT 'use same binds like this bot',
  `textbot` tinyint(1) NOT NULL,
  `defaulttrigger` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nick` (`nick`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=5 ;

--
-- Daten für Tabelle `bots`
--

INSERT INTO `bots` (`id`, `active`, `owner`, `nick`, `server`, `port`, `pass`, `ssl`, `bind`, `ident`, `realname`, `automodes`, `whoisbot`, `botclass`, `bindFrom`, `textbot`, `defaulttrigger`) VALUES
(1, 1, 0, 'NeonServ', 'irc.onlinegamesnet.net', 6667, '', 0, NULL, 'neonserv', 'NeonServ', 'iIncx', 1, 'NeonServ', NULL, 1, '+'),
(4, 1, 1, 'NeonServ2', 'irc.onlinegamesnet.net', 6667, '', 0, NULL, 'neonserv', 'NeonServ', 'ix', 0, '', 1, 0, '+'),
(2, 1, 0, 'NeonSpam', 'irc.onlinegamesnet.net', 6667, '', 0, NULL, 'neonserv', 'NeonSpam', '+iIncx', 1, 'NeonSpam', NULL, 1, '-');

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `bot_binds`
--

CREATE TABLE IF NOT EXISTS `bot_binds` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `botid` int(11) NOT NULL,
  `command` varchar(60) NOT NULL,
  `function` varchar(60) NOT NULL,
  `parameters` varchar(100) NOT NULL,
  `global_access` int(3) NOT NULL,
  `flags` tinyint(4) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 AUTO_INCREMENT=103 ;

--
-- Daten für Tabelle `bot_binds`
--

INSERT INTO `bot_binds` (`id`, `botid`, `command`, `function`, `parameters`, `global_access`, `flags`) VALUES
(6, 1, 'clvl', 'clvl', '', 0, 0),
(2, 1, 'users', 'users', '', 0, 0),
(3, 1, 'a', 'a', '', 0, 0),
(4, 1, 'adduser', 'adduser', '', 0, 0),
(5, 1, 'deluser', 'deluser', '', 0, 0),
(7, 1, 'addban', 'addban', '', 0, 0),
(8, 1, 'showban', 'showban', '', 0, 0),
(9, 1, 'delban', 'delban', '', 0, 0),
(10, 1, 'showcommands', 'showcommands', '', 0, 0),
(11, 1, 'delme', 'delme', '', 0, 0),
(12, 1, 'op', 'op', '', 0, 0),
(13, 1, 'voice', 'voice', '', 0, 0),
(14, 1, 'deop', 'deop', '', 0, 0),
(15, 1, 'devoice', 'devoice', '', 0, 0),
(16, 1, 'up', 'up', '', 0, 0),
(17, 1, 'down', 'down', '', 0, 0),
(18, 1, 'help', 'help', '', 0, 0),
(19, 1, 'addvoice', 'adduser', '%1 100', 0, 0),
(20, 1, 'addop', 'adduser', '%1 200', 0, 0),
(21, 1, 'addmaster', 'adduser', '%1 300', 0, 0),
(22, 1, 'addco', 'adduser', '%1 400', 0, 0),
(23, 1, 'addcoowner', 'adduser', '%1 400', 0, 0),
(24, 1, 'addowner', 'adduser', '%1 500', 0, 0),
(25, 1, 'commands', 'showcommands', '', 0, 0),
(26, 1, 'command', 'command', '', 0, 0),
(27, 1, 'upall', 'upall', '', 0, 0),
(28, 1, 'downall', 'downall', '', 0, 0),
(29, 1, 'invite', 'invite', '', 0, 0),
(30, 1, 'ban', 'ban', '', 0, 0),
(31, 1, 'unban', 'unban', '', 0, 0),
(32, 1, 'unbanall', 'unbanall', '', 0, 0),
(33, 1, 'unbanme', 'unbanme', '', 0, 0),
(34, 1, 'giveowner', 'giveowner', '', 0, 0),
(35, 1, 'set', 'set', '', 0, 0),
(36, 1, 'xchronosx', 'xChronoSx', '', 0, 0),
(37, 1, 'resync', 'resync', '', 0, 0),
(38, 1, 'opresync', 'resync', '%1 @', 0, 0),
(39, 1, 'register', 'register', '', 1, 0),
(40, 1, 'seen', 'seen', '', 0, 0),
(41, 1, 'bind', 'bind', '', 1, 0),
(42, 1, 'unbind', 'unbind', '', 1, 0),
(43, 1, 'peek', 'peek', '', 0, 0),
(44, 1, 'myaccess', 'myaccess', '', 0, 0),
(45, 1, 'mya', 'myaccess', '', 0, 0),
(46, 1, 'version', 'version', '', 0, 0),
(47, 1, 'suspend', 'suspend', '', 0, 0),
(48, 1, 'unsuspend', 'unsuspend', '', 0, 0),
(49, 1, 'netinfo', 'netinfo', '', 0, 0),
(50, 1, 'info', 'info', '', 0, 0),
(51, 1, 'mode', 'mode', '', 0, 0),
(52, 1, 'god', 'god', '', 1, 0),
(53, 1, 'events', 'events', '', 0, 0),
(54, 1, 'uset', 'uset', '', 0, 0),
(55, 1, 'setinfo', 'uset', 'info %1-', 0, 0),
(56, 1, 'timeban', 'timeban', '', 0, 0),
(57, 1, 'unregister', 'unregister', '', 0, 0),
(58, 1, 'setaccess', 'setaccess', '', 0, 0),
(59, 1, 'k', 'kick', '', 0, 0),
(60, 1, 'b', 'ban', '', 0, 0),
(61, 1, 'kickban', 'kickban', '', 0, 0),
(62, 1, 'kb', 'kickban', '', 0, 0),
(63, 1, 'access', 'a', '', 0, 0),
(64, 1, 'deleteme', 'delme', '', 0, 0),
(65, 1, 'm', 'mode', '', 0, 0),
(66, 1, 'mlist', 'users', '%1 300 399', 0, 0),
(67, 1, 'olist', 'users', '%1 200 299', 0, 0),
(68, 1, 'vlist', 'users', '%1 100 199', 0, 0),
(69, 1, 'clist', 'users', '%1 400 499', 0, 0),
(70, 1, 'tb', 'timeban', '', 0, 0),
(71, 1, 'ub', 'unban', '', 0, 0),
(72, 1, 'ubm', 'unbanme', '', 0, 0),
(73, 1, 'uba', 'unbanall', '', 0, 0),
(74, 1, 'uban', 'unban', '', 0, 0),
(75, 1, 'trim', 'trim', '', 0, 0),
(76, 1, 'mdeluser', 'mdeluser', '', 0, 0),
(77, 1, 'mdelpeon', 'mdeluser', '%1 100 100', 0, 0),
(78, 1, 'mdelop', 'mdeluser', '%1 200 200', 0, 0),
(79, 1, 'mdelmaster', 'mdeluser', '%1 300 300', 0, 0),
(80, 1, 'mdelcoowner', 'mdeluser', '%1 400 400', 0, 0),
(81, 1, 'mdelco', 'mdeluser', '%1 400 400', 0, 0),
(82, 1, 'voiceall', 'voiceall', '', 0, 0),
(83, 1, 'wipeinfo', 'wipeinfo', '', 0, 0),
(84, 1, 'bans', 'showban', '', 0, 0),
(85, 1, 'showbans', 'showban', '', 0, 0),
(86, 3, 'set', 'ss_set', '', 0, 0),
(87, 1, 'ma', 'myaccess', '', 0, 0),
(88, 1, 'va', 'voiceall', '', 0, 0),
(89, 1, 'iplocate', 'iplocate', '', 0, 0),
(90, 1, 'topic', 'topic', '', 0, 0),
(91, 1, 'raw', 'raw', '', 900, 0),
(92, 2, 'register', 'register', '', 0, 0),
(93, 2, 'unregister', 'unregister', '', 0, 0),
(94, 2, 'set', 'ss_set', '', 0, 0),
(96, 2, 'opbot', 'op', '*NeonServ', 0, 0),
(97, 2, 'raw', 'raw', '', 0, 0),
(98, 2, 'command', 'command', '', 0, 0),
(99, 2, 'version', 'version', '', 0, 0),
(100, 2, 'netinfo', 'netinfo', '', 0, 0),
(101, 1, 'unreg', 'unregister', '', 0, 0),
(102, 1, 'inviteme', 'invite', '', 0, 0);

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `bot_channels`
--

CREATE TABLE IF NOT EXISTS `bot_channels` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `botid` int(11) NOT NULL,
  `chanid` int(11) NOT NULL,
  `trigger` varchar(50) NOT NULL DEFAULT '+',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

--
-- Daten für Tabelle `bot_channels`
--


-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `channels`
--

CREATE TABLE IF NOT EXISTS `channels` (
  `channel_id` int(11) NOT NULL AUTO_INCREMENT,
  `channel_name` varchar(250) NOT NULL,
  `channel_key` varchar(50) NOT NULL,
  `channel_maxusers` int(5) NOT NULL,
  `channel_lastvisit` int(11) NOT NULL,
  `channel_pubcmd` smallint(3) DEFAULT NULL,
  `channel_nodelete` tinyint(1) NOT NULL,
  `channel_nogaccess` tinyint(1) DEFAULT NULL,
  `channel_canadd` smallint(3) DEFAULT NULL,
  `channel_candel` smallint(3) DEFAULT NULL,
  `channel_canclvl` smallint(3) DEFAULT NULL,
  `channel_cankick` smallint(3) DEFAULT NULL,
  `channel_canban` smallint(3) DEFAULT NULL,
  `channel_staticban` smallint(3) DEFAULT NULL,
  `channel_protect` tinyint(1) DEFAULT NULL,
  `channel_canop` smallint(3) DEFAULT NULL,
  `channel_canvoice` smallint(3) DEFAULT NULL,
  `channel_getop` smallint(3) DEFAULT NULL,
  `channel_getvoice` smallint(3) DEFAULT NULL,
  `channel_greeting` varchar(512) NOT NULL,
  `channel_usergreeting` varchar(512) NOT NULL,
  `channel_userinfo` smallint(3) DEFAULT NULL,
  `channel_scanstate` int(11) DEFAULT NULL,
  `channel_scanexcept` smallint(3) DEFAULT NULL,
  `channel_maxrepeat` smallint(5) DEFAULT NULL,
  `channel_repeatreaction` tinyint(1) DEFAULT NULL,
  `channel_maxflood` smallint(5) DEFAULT NULL,
  `channel_floodtime` smallint(5) DEFAULT NULL,
  `channel_floodreaction` tinyint(1) DEFAULT NULL,
  `channel_maxjoin` smallint(5) DEFAULT NULL,
  `channel_jointime` smallint(5) DEFAULT NULL,
  `channel_joinreaction` tinyint(1) DEFAULT NULL,
  `channel_dynlimit` smallint(5) DEFAULT NULL,
  `channel_getinvite` smallint(3) DEFAULT NULL,
  `channel_topicmask` varchar(512) NOT NULL,
  `channel_defaulttopic` varchar(512) NOT NULL,
  `channel_wipeinfo` smallint(3) DEFAULT NULL,
  `channel_modes` varchar(500) DEFAULT NULL,
  `channel_enfmodes` smallint(3) DEFAULT NULL,
  `channel_enftopic` smallint(3) DEFAULT NULL,
  `channel_topicsnarf` smallint(3) DEFAULT NULL,
  `channel_changetopic` smallint(3) DEFAULT NULL,
  `channel_setters` smallint(3) DEFAULT NULL,
  `channel_canresync` smallint(3) DEFAULT NULL,
  `channel_cansuspend` smallint(3) DEFAULT NULL,
  `channel_notice` smallint(3) DEFAULT NULL,
  `channel_noticereaction` tinyint(1) DEFAULT NULL,
  `channel_ctcp` smallint(3) DEFAULT NULL,
  `channel_ctcpreaction` tinyint(1) DEFAULT NULL,
  `channel_registered` int(11) NOT NULL,
  `channel_registrator` int(11) NOT NULL,
  `channel_toys` tinyint(1) NOT NULL,
  PRIMARY KEY (`channel_id`),
  UNIQUE KEY `channel_name` (`channel_name`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

--
-- Daten für Tabelle `channels`
--


-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `chanusers`
--

CREATE TABLE IF NOT EXISTS `chanusers` (
  `chanuser_id` int(11) NOT NULL AUTO_INCREMENT,
  `chanuser_cid` int(11) NOT NULL,
  `chanuser_uid` int(11) NOT NULL,
  `chanuser_access` int(3) NOT NULL,
  `chanuser_flags` int(11) NOT NULL,
  `chanuser_seen` int(11) NOT NULL,
  `chanuser_infoline` varchar(512) NOT NULL,
  PRIMARY KEY (`chanuser_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

--
-- Daten für Tabelle `chanusers`
--


-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `events`
--

CREATE TABLE IF NOT EXISTS `events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cid` int(11) NOT NULL,
  `nick` varchar(50) NOT NULL,
  `auth` varchar(50) NOT NULL,
  `time` int(11) NOT NULL,
  `command` varchar(512) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cid` (`cid`),
  KEY `time` (`time`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

--
-- Daten für Tabelle `events`
--


-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `funcmd`
--

CREATE TABLE IF NOT EXISTS `funcmd` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `lang` int(11) NOT NULL,
  `cmd` varchar(50) NOT NULL,
  `text` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=latin1 COMMENT='neonserv v3' AUTO_INCREMENT=358 ;

--
-- Daten für Tabelle `funcmd`
--

INSERT INTO `funcmd` (`id`, `lang`, `cmd`, `text`) VALUES
(7, 2, 'keks', 'ACTION gibt %1|n einen schönen großen Keks! Dein {counter 0 {getauth %1|n} kekse 1}. Keks (%1|n hat schon {evil "return (0.02*{get 0 {getauth %1|n} kekse});"}kg Kekse verputzt)'),
(8, 2, 'ankuschel', 'ACTION kuschelt sich mal an %1|n !!! Ich glaub %1|n fehlt die kÃ¶rperliche NÃ¤he ;-)'),
(9, 2, 'apfel', 'ACTION gibt %1|n einen großen roten Apfel - naja wenns sein muss'),
(12, 2, 'bacardi', 'ACTION holt eine Flasche Bacardi aus der Bar und reicht sie %1|n. Dies ist deine {counter 0 {getauth %1|n} bacardi 1}. Flasche Bacardi.'),
(15, 2, 'aufgabe', 'hey %1|n, {random_str läft trink reparier bau putz vernicht ess fick benutz beschreib benutz töte erschieß versteck koch} mal {random_str "das klo" "den Neon" "ne Banane" "den Fernseher" "die Mülltonne" "die Kuh" "den Stall" "den IRC-vernichtungs-Bot" "das Auto" "das Internet" "alle in %c" "deine Tastatur" "dein Geschlecht"}'),
(16, 2, 'spam', 'Nein, %n ich werde nicht spamen! 4*spam* 12*spam* 7*spam*'),
(17, 1, 'spam', 'No, i won''t spam for you, %n! 4*spam* 12*spam* 7*spam*'),
(54, 2, '-nett', 'ACTION 3 sets mode: -Nett %1|n'),
(20, 3, 'spam', 'Ne. Nebudu pro tebe spamovat %n! 4*spam* 12*spam* 7*spam*'),
(208, 1, '8ball', '%n : {random_str_hash "{hash %1-}" "In your dreams." "Not a chance." "hmmm ask me again later" "Could be, could be." "pfff you say that but not i" "Yes Yes why not" "I don''t know"}'),
(23, 3, 'sex', '%n : Nechci byt soucasti tvych nechutnych fantazii'),
(24, 1, 'sex', '%n : I don''t want to be part of your sick fantasies!'),
(26, 2, 'cola', 'ACTION holt eine Flasche Cola aus der Bar und reicht sie %1|n. Dies ist deine {counter 0 {getauth %1|n} Cola 1}. Cola. (Insagesamt hat %1|n schon {evil "return (1.32*{get 0 {getauth %1|n} cola});"}l Cola getrunken)'),
(28, 3, 'cola', 'ACTION vzal lahev Coca-Coly z baru a podal ji %1|n. To je vase {counter 0 {getauth %1|n} Cola 1}. Coca-Cola. ( %1|n uz vypil {evil "return (1.32*{get 0 {getauth %1|n} cola});"}l Coca-Cola)'),
(34, 3, 'voda', 'ACTION prinasi sklenici vody z kuchyne a dava ji %1|n. Toto je vase {counter 0 {getauth %1|n} wasser 1}. sklenice vody'),
(35, 1, 'watter', 'ACTION brings a glass of water from the kitchen and gives it to %1|n. This is your {counter 0 {getauth %1|n} wasser 1}. glass of water'),
(30, 2, 'fanta', 'ACTION holt eine Fanta aus der Bar und reicht sie %1|n .Dies ist deine {counter 0 {getauth %1|n} Fanta 1}. Fanta . (Insagesamt hat %1|n schon {evil "return (0.5*{get 0 {getauth %1|n} Fanta});"}l Fanta getrunken)'),
(31, 3, 'fanta', 'ACTION vzal lahev Fanty z baru a podal ji %1|n .To je vase {counter 0 {getauth %1|n} Fanta 1}. Fanta . ( %1|n uz vypil {evil "return (0.5*{get 0 {getauth %1|n} Fanta});"}l Fanty)'),
(32, 1, 'fanta', 'ACTION bring a Fanta bottle from the bar and handed it to %1|n. This is your {counter 0 {getauth %1|n} Fanta 1}. Fanta . ( %1|n had drank {evil "return (0.5*{get 0 {getauth %1|n} Fanta});"}liters of Fanta)'),
(33, 2, 'wasser', 'ACTION holt ein Glas Wasser aus der Kueche und reicht es %1|n. Dies ist dein {counter 0 {getauth %1|n} wasser 1}. Glas Wasser'),
(36, 2, 'orangensaft', 'ACTION holt einen Orangensaft (natürlich frisch gepresst) aus der Bar und reicht ihn %1|n. Dies ist dein {counter 0 {getauth %1|n} orangensaft 1}. Glas Orangensaft'),
(37, 3, 'pomerancovy_dzus', 'ACTION bere pomerancovy dzus z baru (cerstve vymackany samozrejme) a dava ji %1|n.Je to vase {counter 0 {getauth %1|n} orangensaft 1}. sklenice Pomeracoveho dzusu'),
(38, 1, 'orange_juice', 'ACTION fetches an orange juice (freshly squeezed of course) from the bar and hands it to %1|n.This is your {counter 0 {getauth %1|n} orangensaft 1}. Glass of orange juice'),
(39, 2, 'vitaminsaft', 'ACTION holt eine Flasche Vitaminsaft aus der Bar und reicht sie %1|n. Dies ist deine {counter 0 {getauth %1|n} Vitaminsaft 1}. Flasche Vitaminsaft'),
(40, 3, 'ovocny_dzus', 'ACTION prinasi lahev ovocneho dzusu z baru a podava ji k %1|n. Je to vase {counter 0 {getauth %1|n} Vitaminsaft 1}. lahev ovocneho dzusu'),
(41, 1, 'cola', 'ACTION brings a bottle of Coke from the bar and hands it to %1|n. This is your {counter 0 {getauth %1|n} Cola 1}. Cola . ( %1|n had drank {evil "return (1.32*{get 0 {getauth %1|n} cola});"}liters of Coca-Cola)'),
(42, 1, 'fruit_juice', 'ACTION brings a bottle of fruit juice from the bar and handed it to %1|n. This is your {counter 0 {getauth %1|n} Vitaminsaft 1}. Bottle fruit juice'),
(43, 2, 'eiskaffee', 'ACTION holt ein Glas Eiskaffee aus der Bar und reicht es %1|n. Dies ist dein {counter 0 {getauth %1|n} Eiskaffee 1}. Eiskaffee'),
(44, 3, 'ledova_kava', 'ACTION bere sklenici ledove kavy a dava ji %1|n. Je to vase {counter 0 {getauth %1|n} Eiskaffee 1}. sklenice ledove kavy'),
(45, 1, 'ice_coffee', 'ACTION brings a glass of iced coffee from the bar and hands it to %1|n. This is your {counter 0 {getauth %1|n} Eiskaffee 1}. Iced coffee'),
(46, 2, 'bier', 'ACTION holt eine Flasche Bier aus der Bar und reicht sie %1|n. Dies ist deine {counter 0 {getauth %1|n} Bier 1}. Flasche Bier'),
(47, 3, 'pivo', 'ACTION prinasi z baru lahev piva a podava ji k %1|n. Je to vase {counter 0 {getauth %1|n} Bier 1}. lahev piva'),
(48, 1, 'bier', 'ACTION brings a bottle of beer from the bar and handed it to %1|n. This is your {counter 0 {getauth %1|n} Bier 1}. Bottle of beer'),
(55, 2, 'nett', 'ACTION 3 sets mode: +Nett %1|n'),
(56, 2, 'rothaus', 'ACTION holt ein Rothaus aus der Bar und reicht es %1|n. Dies ist deine {counter 0 {getauth %1|n} Rothaus 1} Flasche Rothaus ;)'),
(72, 1, 'rothaus', 'ACTION brings a bottle of Rothaus from the bar and handed it to %1|n. This is your {counter 0 {getauth %1|n} Rothaus 1}. Bottle of Rothaus'),
(59, 3, 'gambrinus', 'ACTION sebral z baru flasku Gambrinusu a dava ji k %1|n. To je vase {counter 0 {getauth %1|n} Rothaus 1}. flaska Gambrinusu'),
(60, 2, 'becks', 'ACTION holt eine Flasche kÃ¼hles Becks aus der Bar und reicht es %1|n. Dies ist deine {counter 0 {getauth %1|n} Becks 1} Flasche Becks'),
(263, 3, 'zlatopramen', 'ACTION sebral z baru flasku Zlatopramenu a dava ji k %1|n. To je vase {counter 0 {getauth %1|n} Becks 1}. flaska ZlatoPramenu'),
(63, 1, 'becks', 'ACTION brings a bottle of Becks from the bar and handed it to %1|n. This is your {counter 0 {getauth %1|n} Becks 1}. Bottle of Becks'),
(64, 2, 'wodka', 'ACTION holt eine Flasche Wodka aus der Bar und reicht sie %1|n. Dies ist deine {counter 0 {getauth %1|n} Wodka 1} Flasche Wodka'),
(67, 1, 'vodka', 'ACTION brings a bottle of vodka from the bar and handed it to %1|n. This is your {counter 0 {getauth %1|n} Wodka 1}. Bottle of Vodka'),
(66, 3, 'vodka', 'ACTION prinasi z baru lahev Vodky a podava ji k %1|n. Je to vase {counter 0 {getauth %1|n} Wodka 1}. lahev vodky'),
(231, 1, 'corn', 'ACTION brings a corn from the bar and handed it to %1|n. This is your {counter 0 {getauth %1|n} korn 1}. corn'),
(232, 2, 'korn', 'ACTION holt einen Korn aus der Bar und reicht ihn %1|n. {counter 0 {getauth %1|n} korn 1} Korn'),
(70, 3, 'kukurice', 'ACTION prinasi z baru kukurici a dava ji %1|n. Toto je vase {counter 0 {getauth %1|n} korn 1} kukurice'),
(71, 2, 'whiskey', 'ACTION holt nen Whiskey aus der Bar und reicht ihn %1|n. Dies ist dein {counter 0 {getauth %1|n} Whiskey 1} Whiskey'),
(73, 3, 'whiskey', 'ACTION sundava flasku Whiskey z baru a podava ji %1|n . Toto je vase {counter 0 {getauth %1|n} Whiskey 1} Whiskey'),
(74, 1, 'whiskey', 'ACTION brings a whiskey from the bar and hands it to %1|n . This is your {counter 0 {getauth %1|n} Whiskey 1} Whiskey'),
(76, 2, 'smirnoff_ice', 'ACTION holt eine Flasche Smirnoff Ice aus der Bar und reicht sie %1|n. Dies ist deine {counter 0 {getauth %1|n} Smirnoff 1} Flasche Smirnoff Ice'),
(77, 3, 'smirnoff_ice', 'ACTION bere z baru flasku Smirnoffu samozrejme dobre chlazeneho a podava ho %1|n. Toto je vase {counter 0 {getauth %1|n} Smirnoff 1} flaska Smirnoffu'),
(78, 1, 'smirnoff_ice', 'ACTION brings a bottle of Smirnoff Ice from the bar and handed it to %1|n. This is your {counter 0 {getauth %1|n} Smirnoff 1} Bottle of Smirnoff Ice'),
(262, 3, 'bacardi', 'ACTION Prinasi z baru flasku Bacardi a podava ji %1|n. Toto je vase {counter 0 {getauth %1|n} Bacardi 1} Flaska Bacardi'),
(81, 1, 'bacardi', 'ACTION brings a bottle of Bacardi from the bar and handed it to %1|n. This is your {counter 0 {getauth %1|n} Bacardi 1} Bottle of Bacardi'),
(83, 2, 'rotwein', 'ACTION holt einen Rotwein aus der Bar und reicht ihn %1|n. Dies ist dein {counter 0 {getauth %1|n} Rotwein 1} Rotwein'),
(84, 3, 'cervene_vino', 'ACTION bere z baru flasku cerveneho vina a podava ji %1|n. Toto je vase {counter 0 {getauth %1|n} Rotwein 1} Cerveneho vina'),
(87, 2, 'weisswein', 'ACTION holt einen Weisswein aus der Bar und reicht ihn %1|n. Dies ist dein {counter 0 {getauth %1|n} Weisswein 1} Weisswein'),
(96, 1, 'red_wine', 'ACTION brings a bottle of red wine from the bar and hands it to %1|n. This is your {counter 0 {getauth %1|n} Rotwein 1} Red wine'),
(88, 3, 'bile_vino', 'ACTION bere z baru flasku bileho vina a podava ji %1|n. Toto je vase {counter 0 {getauth %1|n} Weisswein 1} Bileho vina'),
(95, 1, 'white_wine', 'ACTION brings a bottle of White wine from the bar and hands it to %1|n. This is your {counter 0 {getauth %1|n} Weisswein 1} White wine'),
(92, 2, 'weinbrand', 'ACTION holt eine Flasche Weinbrand aus der Bar und reicht sie %1|n. Dies ist deine {counter 0 {getauth %1|n} Weinbrand 1} Flasche Weinbrand'),
(93, 3, 'brandy', 'ACTION sundava z baru flasku Brandy a podava ji k %1|n. Toto je vase {counter 0 {getauth %1|n} Weinbrand 1} flaska brandy'),
(94, 1, 'brandy', 'ACTION brings a bottle of Brandy from the bar and hands it to %1|n. This is your {counter 0 {getauth %1|n} Weinbrand 1} bottle of Brandy'),
(97, 2, 'pina_colada', 'ACTION holt einen Pina Colada aus der Bar und reicht ihn %1|n. Dies ist deine {counter 0 {getauth %1|n} Pina_colada 1} Pina Colada'),
(98, 3, 'pina_colada', 'ACTION sundava z baru Pina Coladu a podava ji %1|n . Toto je vase {counter 0 {getauth %1|n} Pina_colada 1} Pina Colada'),
(99, 1, 'pina_colada', 'ACTION brings a Pina Colada from the bar and hands it to %1|n . This is your {counter 0 {getauth %1|n} Pina_colada 1} Pina Colada'),
(100, 2, 'pernod', 'ACTION holt eine Flasche Pernod aus der Bar und reicht sie %1|n. Dies ist deine {counter 0 {getauth %1|n} Pernod 1} Flasche Pernod'),
(101, 3, 'burcak', 'ACTION sundava z baru flasku Burcaku a podava ji k %1|n. Toto je vase {counter 0 {getauth %1|n} Pernod 1} flaska burcaku'),
(102, 1, 'pernod', 'ACTION brings a bottle of Pernod from the bar and hands it to %1|n. This is your {counter 0 {getauth %1|n} Pernod 1} bottle of Pernod'),
(103, 1, 'ping', '%n : Pong'),
(104, 1, 'pong', '%n : Ping'),
(105, 2, 'jaegermeister', 'ACTION holt einen JÃ¤germeister aus der Bar und reicht ihn %1|n. Dein {counter 0 {getauth %1|n} Jaegermeister 1} Jaegermeister! (Neuuuuun kleine JÃ¤germeister... *trÃ¤ller*)'),
(107, 2, 'kuestennebel', 'ACTION holt einen kuestennebel aus der Bar und reicht ihn %1|n. Dies ist dein {counter 0 {getauth %1|n} kuestennebel 1}. KÃ¼stennebel'),
(108, 3, 'prazska_vodka', 'ACTION sundava z baru Prazskou vodku a podava ji %1|n. To je vase {counter 0 {getauth %1|n} kuestennebel 1}. Prazska vodka'),
(109, 1, 'kuestennebel', 'brings a kuestennebel from the bar and hands it to %1|n. This is your {counter 0 {getauth %1|n} kuestennebel 1} Kustennebel'),
(110, 2, 'kleiner_feigling', 'ACTION holt einen Kleinen Feigling aus der Bar und reicht ihn %1|n. Dies ist dein {counter 0 {getauth %1|n} Kleiner_Feigling 1} Kleiner Feigling'),
(111, 3, 'kleiner_feigling', 'ACTION sundava z baru jednu Kleiner Feigling a podava ji %1|n. Toto je vase {counter 0 {getauth %1|n} Kleiner_Feigling 1} Kleiner Feigling'),
(112, 1, 'kleiner_feigling', 'ACTION brings a Kleiner Feigling from the bar and hands it to %1|n. This is your {counter 0 {getauth %1|n} Kleiner_Feigling 1} Kleiner Feigling'),
(113, 2, 'friesenwatt', 'ACTION holt einen Friesenwatt aus der Bar und reicht ihn %1|n. Dies ist dein {counter 0 {getauth %1|n} Friesenwatt 1} Friesenwatt'),
(114, 3, 'friesenwatt', 'ACTION sundava z baru flasku Friesenwatt a podava ji %1|n. Toto je vase {counter 0 {getauth %1|n} Friesenwatt 1} flaska Friesenwatt'),
(116, 1, 'friesenwatt', 'ACTION brings a Friesenwatt from the bar and hands it to %1|n. This is your {counter 0 {getauth %1|n} Friesenwatt 1} Friesenwatt'),
(117, 2, 'champagner', 'ACTION holt eine Flasche edlen Champagner aus der Bar und reicht sie %1|n. Dies ist deine {counter 0 {getauth %1|n} Champagner 1} Flasche Champagner'),
(118, 3, 'sampanske', 'ACTION sundava z baru flasku kvalitniho sampanskeho a podava ji %1|n. Toto je vase {counter 0 {getauth %1|n} Champagner 1} Flaska sampanskeho'),
(119, 1, 'champagne', 'ACTION brings a bottle of fine champagne from the bar and handed it to %1|n . This is your {counter 0 {getauth %1|n} Champagner 1} Bottle of champagne'),
(121, 3, 'janx_geist', 'ACTION bere flasku stareho Janx Geist z baru a podava ji %1|n. To je vase {counter 0 {getauth %1|n} Janx_Geist 1}. flaska Janx Geist'),
(122, 2, 'janx_geist', 'ACTION holt eine Flasche alten Janx-Geist aus der Bar und reicht sie %1|n. Dies ist deine {counter 0 {getauth %1|n} Janx_Geist 1}. Janx Geist'),
(123, 1, 'janx_geist', 'ACTION bere!addfun cz Janx_Geist ACTION brings a bottle of old Janx Geist from the bar and handed it to %1|n. This is your {counter 0 {getauth %1|n} Janx_Geist 1}. bottle of Janx Geist flasku stareho Janx Geist z baru a podava ji %1|n. To je vase {counter 0 {getauth %1|n} Janx_Geist 1}. flaska Janx Geist'),
(124, 2, 'donnergurgler', 'ACTION holt einen pangalaktischen Donnergurgler aus der Bar und reicht ihn %1|n. Dies ist dein {counter 0 {getauth %1|n} Donnergurgler 1}. Donnergurgler'),
(125, 1, 'donnergurgler', 'ACTION brings a Donnergurgler from the bar and hands it to %1|n. This is your {counter 0 {getauth %1|n} Donnergurgler 1}. Donnergurgler'),
(126, 3, 'donnergurgler', 'ACTION Prinasi z baru flasku Donnergurglera a dava ho %1|n. Toto je vas {counter 0 {getauth %1|n} Donnergurgler 1}. Donnergurgler'),
(127, 3, 'keks', 'ACTION dava %1|n jeden velky a dobry keks! Toto je vas {counter 0 {getauth %1|n} keks 1}. keks (%1|n snedl uz {evil "return (0.02*{get 0 {getauth %1|n} keks});"}kg keksu)'),
(129, 3, 'kekse', 'ACTION pocita se pocet snedenych keksu od %1|n .... Nalezeno {counter 0 {getauth %1|n} keks }. keksu'),
(311, 2, 'kekse', 'ACTION zahlt %1|n´s kekse.... Du hast {counter 0 {getauth %1|n} keks }. kekse'),
(136, 2, 'cordonbleu', 'ACTION geht in die KÃ¼che und macht %1|n ein heiÃŸes saftiges cordon bleu. Dies ist dein {counter 0 {getauth %1|n} cordonbleu 1} cordon bleu'),
(135, 1, 'copyright', 'NeonServ Copyright (c) 2010 pk910'),
(137, 3, 'cordonbleu', 'ACTION jde a dela cordonbleu pro %1|n , samozrejme dobre a stavnate cordon bleu. toto je vase {counter 0 {getauth %1|n} cordonbleu 1} cordon bleu'),
(138, 1, 'cordonbleu', 'ACTION goes and make cordonbleu for %1|n , ofcourse good cordon bleu. This is your {counter 0 {getauth %1|n} cordonbleu 1} cordon bleu'),
(139, 2, 'bett', 'ACTION stellt %1|n ein Bett hin :)'),
(140, 3, 'bett', 'ACTION bere %1|n z postele :)'),
(141, 1, 'bett', 'ACTION get %1|n from bed :)'),
(226, 2, 'gmilch', 'ACTION gibt %1|n ein großes volles Glas mit Milch. Dein {counter 0 {getauth %1|n} gmilch 1}. großes Glas Milch (Insgesamt hat %1|n schon {evil "return (0.5*{get 0 {getauth %1|n} gmilch});"}L Milch getrunken)'),
(225, 3, 'gmleko', 'ACTION podava %1|n velkou sklenici mleka. Toto je vase {counter 0 {getauth %1|n} gmilch 1}. velka sklenice mleka (celkem uz %1|n vypil {evil "return (0.5*{get 0 {getauth %1|n} gmilch});"}L mleka)'),
(224, 1, 'gmilk', 'ACTION brings %1|n a large full glass of milk. This is your {counter 0 {getauth %1|n} gmilch 1}. glass of milk (total %1|n drunk {evil "return (0.5*{get 0 {getauth %1|n} gmilch});"}L of milk)'),
(147, 2, 'gn8', '%n wÃ¼nscht allen eine gute, erholsame Nacht! gn8!!'),
(148, 3, 'gn8', 'preje %n hezke sny ! Dobrou noc !!'),
(149, 1, 'wishes', '%n sweet dreams ! Good Night !!'),
(150, 2, 'xd', '4x3D'),
(151, 2, '^^', '4^3^'),
(152, 2, 'spanisch', 'http://board.free-bnc.de/thread.php?threadid=191'),
(197, 3, 'slap', 'ACTION prastil %1|n {random_str "malym Neonem" "velkou myckou na nadobi" "hodne tezkou basseballkou" "velkou popelnici" }. %1|n dostal jiz {counter 0 {getauth %1|n} slap 1} ran . {counter %c {getauth %1|n} slap 1} bylo na tomto kanale.'),
(198, 2, 'invisible', 'ACTION wird unsichtbar ¬_¬'),
(159, 3, 'neonmist', 'buschman^^'),
(160, 2, 'myauth', '{getauth %n}'),
(264, 3, 'mazleni', 'ACTION se mazli s %1|n az k padu *BUUM* a pak jeste dal'),
(188, 1, 'cow', '0 Â Â Â Â Â Â Â Â 1(__)$0 Â Â Â Â Â Â Â Â 1(oo)$0 1 /------\\/$ 0Â 1/0Â 1|0 Â Â Â Â 1||$* Â /\\----/\\$0Â Â Â 1~~0 Â Â Â 1~~$ $ ...."Have you mooed today?"...'),
(189, 3, 'cow', '0 Â Â Â Â Â Â Â Â 1(__)$0 Â Â Â Â Â Â Â Â 1(oo)$0 1 /------\\/$ 0Â 1/0Â 1|0 Â Â Â Â 1||$* Â /\\----/\\$0Â Â Â 1~~0 Â Â Â 1~~$ $ ...."Uz jste dnes dojili?"...'),
(190, 2, 'cow', '0 Â Â Â Â Â Â Â Â 1(__)$0 Â Â Â Â Â Â Â Â 1(oo)$0 1 /------\\/$ 0Â 1/0Â 1|0 Â Â Â Â 1||$* Â /\\----/\\$0Â Â Â 1~~0 Â Â Â 1~~$ $ ...."Haben Sie muhte heute?"...'),
(192, 2, 'teufelchen', '%1|n ist ein phieses kleines teufelchen'),
(193, 2, 'umarm', 'umarmt %1|n liebevoll.'),
(196, 2, 'slap', 'ACTION slaps %1|n around a bit with a {random_str "small Neon." "big Waschmaschine." "very heavy BaseballschlÃ¤ger." "big MÃ¼lltonne." } %1|n wurde schon {counter 0 {getauth %1|n} slap 1} mal geslappt. {counter %c {getauth %1|n} slap 1} mal davon in diesem channel.'),
(199, 1, 'invisible', 'ACTION is invisible ¬_¬'),
(200, 3, 'neviditelny', 'ACTION je neviditelny ¬_¬'),
(201, 2, 'kaffee', 'ACTION geht in die KÃ¼che und macht %1|n einen frischen Kaffee. Dein {counter 0 {getauth %1|n} kaffee 1}. Kaffee'),
(202, 2, 'coffee', 'ACTION goes to make %1|n a fresh coffee. This is your {counter 0 {getauth %1|n} kaffee 1}. Coffee'),
(203, 3, 'kafe', 'ACTION sel udelat pro %1|n svezi kafe . Toto je vase {counter 0 {getauth %1|n} kaffee 1}. Kafe'),
(204, 2, 'batsch', 'ACTION zieht %1|n eins mit der Kaffeekanne Ã¼ber.'),
(205, 2, 'action', 'ACTION (%n) %1-'),
(207, 3, '8ball', '%n : {random_str_hash "{hash %1-}" "In your dreams." "Not a chance." "hmmm ask me again later" "Could be, could be." "pfff you say that but not i" "Yes Yes why not" "I don''t know"}'),
(209, 1, '8', '%n : {random_str_hash "{hash %1-}" "In your dreams." "Not a chance." "hmmm ask me again later" "Could be, could be." "pfff you say that but not i" "Yes Yes why not" "I don''t know"}'),
(210, 2, 'hallo', 'ACTION gibt %1|n die Hand... 1 Hallo'),
(211, 2, 'haar', 'ACTION sagt zu %1|n dein Haar ist das schönste was ich jemals gesehen habe.'),
(212, 2, 'gott', '%1|n ist ein gott! wer das nicht glaubt kann sich gerne mit mir anlegen.. ich verteidige den glauben an %1|n mit PRIVMSGs!'),
(330, 2, 'fressen', 'ACTION frisst %1|n einfach auf *mampf*  NeonServ hat schon {counter 0 0 fressen 1}. Leute gefressen. Davon {counter %c 0 fressen 1} in diesem channel.'),
(214, 2, 'freu', 'ACTION freut sich fuer %1|n , die dumme sau ;) 1 *hypf*'),
(215, 2, 'erknuddel', 'ACTION knuddelt %1|n bis zum umfallen *plumps* und noch weiter'),
(216, 2, 'hunger', '%1|n hat HUNGER!!!'),
(217, 1, 'hunger', '%1|n has HUNGER!!!'),
(218, 3, 'hlad', '%1|n ma HLAD!!!'),
(219, 2, 'zig', 'ACTION Holt eine Zigarette aus der Packung, zuendet sie an und gibt sie %1|n - better smoke more ganja :-) 1 Dies ist deine {counter 0 {getauth %1|n} zig 1}. Zigarette...'),
(220, 2, 'medizin', 'ACTION gibt %1|n alles was er im Medikamentenschrank findet.'),
(221, 2, 'schoki', 'ACTION gibt %1|n ein stÃ¼ck Schokolade... 1 Lasses dir schmecken (Dein {counter 0 {getauth %1|n} schoki 1} StÃ¼ck)'),
(222, 2, 'milch', 'ACTION gibt %1|n ein volles Glas mit Milch. Dein {counter 0 {getauth %1|n} milch 1}. (Insgesamt hat %1|n schon (total %1|n drunk {evil "return (0.3*{get 0 {getauth %1|n} gmilch});"}L milk getrunken)'),
(227, 2, 'lauter', 'WOoooooAaaaaaahhhh... %1|n braucht dat LAUDER !!! *aufdreh* ... nein ... NOCH VIIIIIIEL, VIIIIIIIIEL LAAAAAUUUUUUTEEER... *voll aufdreh*'),
(228, 2, 'arbeit', 'was? Arbeit? *gÃ¤hn* *rÃ¤kel*$ och ne, heute nicht... $ACTION dreht sich nochmal rum...'),
(229, 3, 'prace', 'Co ? Prace ? *Ziiv* $ ah ne , dneska ne $ACTION se toci kolem znova...'),
(230, 1, 'work', 'What ? Work ? *squeegee* $ och no, no today ... $ACTION revolves around again ...'),
(233, 2, 'bücken', 'ACTION bückt sich für %1|n'),
(234, 2, 'bucken', 'ACTION bückt sich für %1|n'),
(235, 3, 'zvednout', 'ACTION se sehnal aby zvednul %1|n'),
(236, 2, 'codernahrung', 'ACTION reicht %1|n die {counter 0 {getauth %1|n} zig 1}. Zigarette und den {counter 0 {getauth %1|n} kaffee 1}. frischen Kaffee...'),
(238, 3, 'pcjidlo', 'ACTION dava %1|n {counter 0 {getauth %1|n} zig 1}. cigeretu a {counter 0 {getauth %1|n} kaffee 1}. svezi kafe .....'),
(239, 2, 'engelchen', '%1|n ist der schÃ¶nste Engel auf Erden'),
(240, 3, 'andel', '%1|n je ten nejkrasnejsi andel na zemi'),
(241, 1, 'angel', '%1|n is the most beautiful angel on earth'),
(242, 2, 'ficken', 'ACTION mag nicht mit dir ficken'),
(243, 3, 'soulozit', 'ACTION nechce soulozit s tebou'),
(244, 2, 'frauen_am_steuer', 'Frauen am Steuer - ungeheuer!!! http://pk910.de/autos.flv ( http://de.rofl.to/frauen-fahren-auto-compilation )'),
(245, 3, 'zeny_za_volantem', 'Zeny za volantem - nesmiritelne!!! http://pk910.de/autos.flv ( http://de.rofl.to/frauen-fahren-auto-compilation )'),
(246, 1, 'woman_at_the_wheel', 'Women at the wheel - immensely!!! http://pk910.de/autos.flv ( http://de.rofl.to/frauen-fahren-auto-compilation )'),
(247, 2, 'maulwurf', 'ACTION wirft mit einem groÃŸen Maulwurf nach %1|n... vorbei =('),
(248, 2, 'pizza', 'ACTION backt %1|n riesige 2 Familien Pizza!!! Hau rein %1|n 1 %1|n hat schon {counter 0 {getauth %1|n} pizza 1} riesen Pizzas verdrückt'),
(252, 2, 'knuddel', 'ACTION knuddelt %1|n von oben bis unten durch *knuddel* und nochmal *knuddel* *knuddel* *knuddel* *knuddel* *knuddel* *knuddel* *knuddel* *knuddel* *knuddel* *knuddel* *knuddel* *knuddel*'),
(253, 2, 'shisha', 'ACTION mag shisha oO'),
(254, 1, 'shisha', 'ACTION like shisha oO'),
(255, 3, 'shisha', 'ACTION je jako shisha oO'),
(258, 3, 'kamen', 'ACTION hodil velky kamen po %1|n {random_str "a... Netrefil se jen o kousek." "a... netrefil se =(" "a TREFFA!" }'),
(259, 2, 'zipdist', 'Von %1|n zu : ZIP1 not foundkm'),
(260, 3, 'objeti', 'ACTION objal %1|n . Protoze si Neonserv mysli ze %1|n chybi subjekty pobliz ;-)'),
(261, 3, 'jablko', 'ACTION dava %1|n velke cervebe jablko - k jeho potrebam'),
(265, 2, 'stille', 'HEY IHR IDLER! *brÃ¼ll* SACHT WAS!'),
(285, 3, 'ukol', 'hej %1|n je cas na ukol a ten zni : {random_str vypit unufat pohladit vykopnout koupit vycistit opravit polibit sezrat vyrobit postavit vyzdobit znicit soulozit pouzit zabit strilet schovat uvarit } {random_str "zachod" "Neona" "banan" "televizi" "popelnici" "kravu" "IRC-bota" "Auto" "Internet" "Pratele v %c" "Klavesnici" "Pocitac" "Vase zvire" "tricko" "mikrovlku" "dvere" "postel" "knihu" "vase pohlavi" "Facebook"}'),
(269, 3, 'meloun', 'ACTION dava %1|n jeden velky cerveny a stavnaty meloun! Toto je vas {counter 0 {getauth %1|n} meloun 1}. Meloun'),
(270, 1, 'watermelon', 'ACTION gives %1|n one large and red watermelon! This is your {counter 0 {getauth %1|n} meloun 1}. Watermelon'),
(272, 2, 'melone', 'ACTION gibt %1|n eins große, rot und saftig Melone.Das ist deine {counter 0 {getauth %1|n} meloun 1}. Melone'),
(273, 3, 'cigareta', 'ACTION vyndava z krabicky jednu cigeretu , zapaluje ji a podava ji %1|n - ale je lepsi kourit vice travy :-) 1 Toto je vase {counter 0 {getauth %1|n} zig 1}. Cigareta'),
(286, 2, 'weißwein', 'ACTION holt einen Weißwein aus der Bar und reicht ihn %1|n. Dies ist dein {counter 0 {getauth %1|n} Weißwein 1}. Weißwein'),
(287, 3, 'sehnout', 'ACTION se sehnul pro %1|n.'),
(288, 1, 'coderfood', 'ACTION gives %1|n {counter 0 {getauth %1|n} zig 1}. Cigarette and the {counter 0 {getauth %1|n} kaffee 1}. fresh coffee...'),
(289, 1, 'hug', 'ACTION hugged %1|n. Because Neonserv mind %1|n missing bodies close to him . ;-)'),
(290, 1, 'fuck', 'ACTION not like fucking with you'),
(292, 3, 'pozvat', 'ACTION zve %1|n na hrnek kavy'),
(293, 3, 'buh', '%1|n je buh !! kdo taky veri at je stastny se mnou ... myslim ze je na case branit %1|n pred tim velkym mnozstvim Osob. zprav'),
(294, 3, 'vlasy', 'ACTION rika ze vlasy co ma %1|n je ta nejkrasnejsi vec co kdy na svete videl'),
(295, 3, 'pozdrav', 'ACTION podal %1|n ruku .... 1 Ahoj'),
(296, 3, 'mazlit', 'ACTION se mazli s %1|n od shora dolu *mazlit* a unovu *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit* *mazlit*'),
(298, 3, 'lekarna', 'ACTION dava %1|n vse co nasel v lekarne'),
(300, 3, 'mleko', 'ACTION podava %1|n sklenici mleka. Toto je vase {counter 0 {getauth %1|n} milch 1}. sklenice mleka (celkem uz %1|n vypil {evil "return (0.3*{get 0 {getauth %1|n} milch});"}L mleka)'),
(301, 1, 'milk', 'ACTION brings %1|n a glass of milk. This is your {counter 0 {getauth %1|n} milch 1}. glass of milk (total %1|n drunk {evil "return (0.3*{get 0 {getauth %1|n} gmilch});"}L of milk)'),
(302, 3, 'pizza', 'ACTION prinesl %1|n cele 2 velke rodinne Pizzy !!! Pouze pro %1|n 1 uz si nechal objednat {counter 0 {getauth %1|n} pizza 1}. rodinnych pizz'),
(303, 3, 'cokolada', 'ACTION dava %1|n kousek cokolady ... 1 je vidno ze chutna (Uz {counter 0 {getauth %1|n} schoki 1}. kousek)'),
(304, 3, 'laska', 'ACTION silne a laskyplne objal %1|n'),
(305, 3, 'zipdist', 'pro %1|n : ZIP1 neni nalezen'),
(306, 1, 'zipdist', 'for %1|n : ZIP1 not found'),
(307, 1, 'cigarette', 'ACTION Get a cigarette from his pack, lights it and passes it to %1|n . This is your {counter 0 {getauth %1|n} zig 1}. Cigarette'),
(308, 1, 'embrace', 'ACTION hugs %1|n with love.'),
(309, 1, 'cuddle', 'cuddles %1|n from top to bottom *cuddle* and again *cuddle* *cuddle* *cuddle* *cuddle* *cuddle* *cuddle* *cuddle* *cuddle* *cuddle* *cuddle* *cuddle* *cuddle*'),
(312, 1, 'kekse', 'ACTION counts the number of keks eaten by %1|n .... Found {counter 0 {getauth %1|n} keks }. keks'),
(314, 1, 'keks', 'ACTION gives %1|n one big and good keks ! This is your {counter 0 {getauth %1|n} keks 1}. Keks (%1|n ate {evil "return (0.02*{get 0 {getauth %1|n} keks});"}kg Keks)'),
(316, 3, 'krtek', 'ACTION pozuje jenom jako krtek pro %1|n ... skoda =('),
(317, 1, 'mole', 'ACTION poses only as mole for %1|m ... too bad =('),
(318, 1, 'chocolate', '%1|n gives %1|n a piece of chocolate ... 1 seems to be tasty ({counter 0 {getauth %1|n} schoki 1}. piece)'),
(338, 1, 'hello', 'ACTION shake hands with %1|n  ... Hello'),
(321, 1, 'hair', 'tells %1|n your hair is the most beautiful thing what I ever seen.'),
(322, 1, 'stone', 'ACTION throw a great stone to %1|n ... {random_str "and...Missed only a little." "a... MISS =(" "and HIIT!" }'),
(323, 1, 'medicine', 'ACTION gives %1|n everything what he finds in the medicine box.'),
(324, 1, 'apple', 'ACTION gives %1|n a big red apple - well... if he needs it'),
(326, 1, 'cup', 'ACTION invites %1|n to a cup of coffee'),
(327, 1, 'pizza', 'ACTION bakes for %1|n 2 family pizza! Only for %1|n 1 %1|n already has {counter 0 {getauth %1|n} pizza 1} giant pizzas'),
(332, 3, 'jidlo', 'ACTION jendoduse snedl %1|n *mnam* . NeonServ uz snedl {counter 0 0 fressen 1}. lidi . A {counter %c 0 fressen 1}. v tomto kanale.'),
(335, 1, 'job', 'hey %1|n, {random_str decorate drink repair contruct make destroy wash fuck use write kill shoot hide cook} {random_str "toilet" "Neon" "Banane" "TV" "ash" "cow" "stable" "IRC-bot destruction" "Auto" "Internet" "friends in %c" "your keyboard" "your sex"}'),
(337, 2, 'stein', 'ACTION wirft einen großen Stein zu %1|n ... {random_str TREFFER!!! "vorbei :(" "knapp daneben..."}');

-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `fundata`
--

CREATE TABLE IF NOT EXISTS `fundata` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cid` int(11) NOT NULL,
  `uid` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `value` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COMMENT='neonserv v3' AUTO_INCREMENT=1 ;

--
-- Daten für Tabelle `fundata`
--


-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `noinvite`
--

CREATE TABLE IF NOT EXISTS `noinvite` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cid` int(11) NOT NULL,
  `uid` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

--
-- Daten für Tabelle `noinvite`
--


-- --------------------------------------------------------

--
-- Tabellenstruktur für Tabelle `users`
--

CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_user` varchar(250) NOT NULL,
  `user_access` int(4) NOT NULL,
  `user_god` tinyint(1) NOT NULL,
  `user_lang` smallint(5) NOT NULL,
  PRIMARY KEY (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 AUTO_INCREMENT=1 ;

--
-- Daten für Tabelle `users`
--

