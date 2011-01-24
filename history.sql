--v 0.0.1
CREATE TABLE `glines` (
`hostmask` VARCHAR( 256 ) NOT NULL ,
`time` INT( 11 ) NOT NULL ,
`reason` VARCHAR( 512 ) NOT NULL ,
`uid` INT( 11 ) NOT NULL ,
`expires` INT( 11 ) NOT NULL
) ENGINE = MYISAM ;
--next
ALTER TABLE `glines` ADD PRIMARY KEY ( `hostmask` ) 
--next
--v 0.0.2
CREATE TABLE `admin_events` (
`time` INT( 11 ) NOT NULL ,
`uid` INT( 11 ) NOT NULL ,
`nick` VARCHAR( 250 ) NOT NULL ,
`raw` TEXT NOT NULL ,
INDEX ( `time` )
) ENGINE = MYISAM ;
--next
ALTER TABLE `commands` ADD `flags` VARCHAR( 512 ) NOT NULL 
--next
--v 0.0.3
ALTER TABLE `channel` CHANGE `owner` `suspended` BOOL NOT NULL 
--next
ALTER TABLE `channel` CHANGE `disabled` `disabled` BOOL NOT NULL 
--next
ALTER TABLE `channel` CHANGE `allowinvite` `allowinvite` BOOL NOT NULL 
--next
ALTER TABLE `channel` DROP `botonchan` 
--next
ALTER TABLE `channel` ADD `suspended_reason` VARCHAR( 512 ) NOT NULL AFTER `suspended` , ADD `suspended_uid` INT( 11 ) NOT NULL AFTER `suspended_reason` , ADD `suspended_expire` INT( 11 ) NOT NULL AFTER `suspended_uid` 
--next
--v 0.0.4
ALTER TABLE `commands` CHANGE `args` `args` VARCHAR( 200 ) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL 
--next
--v 0.0.5
CREATE TABLE `dnrlist` (
`id` INT NOT NULL ,
`chan` VARCHAR( 300 ) NULL ,
`account` VARCHAR( 300 ) NULL ,
`time` INT( 11 ) NOT NULL ,
`expire` INT( 11 ) NOT NULL ,
`uid` INT( 11 ) NOT NULL ,
`reason` VARCHAR( 512 ) NOT NULL
) ENGINE = MYISAM ;
--next
ALTER TABLE `dnrlist` ADD PRIMARY KEY ( `id` ) 
--next
--v 0.0.6
DROP TABLE `version` 
--next
INSERT INTO `general` (`name` ,`value`) VALUES ('version', '0.0.7');
--next
ALTER TABLE `channel` CHANGE `trigger` `trigger` VARCHAR( 11 ) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL
--next
--v 0.0.7
CREATE TABLE `funcmd` (
`id` INT( 11 ) NOT NULL AUTO_INCREMENT PRIMARY KEY ,
`lang` INT( 11 ) NOT NULL ,
`cmd` VARCHAR( 50 ) NOT NULL ,
`text` TEXT NOT NULL
) ENGINE = MYISAM ;
--next
CREATE TABLE `fundata` (
`id` INT( 11 ) NOT NULL AUTO_INCREMENT PRIMARY KEY ,
`cid` INT( 11 ) NOT NULL ,
`uid` INT( 11 ) NOT NULL ,
`name` VARCHAR( 50 ) NOT NULL ,
`value` TEXT NOT NULL
) ENGINE = MYISAM ;
--next
--v 0.0.8
ALTER TABLE `channel` ADD `present` INT( 1 ) NOT NULL AFTER `disabled` 
--next
--v 0.0.9
UPDATE `general` SET `value` = '0.0.9' WHERE `name` = 'version';
