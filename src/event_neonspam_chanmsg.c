/* event_neonspam_chanmsg.c - NeonServ v5.1
 * Copyright (C) 2011  Philipp Kreil (pk910)
 * 
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 * 
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License 
 * along with this program. If not, see <http://www.gnu.org/licenses/>. 
 */

static int neonspam_spamscan(struct NeonSpamSettings *settings, struct ChanUser *chanuser, char *message);
static int neonspam_floodscan(struct NeonSpamSettings *settings, struct ChanUser *chanuser);
static int neonspam_botnetscan(struct ClientSocket *client, struct NeonSpamSettings *settings, struct ChanUser *chanuser, char *message);

static USERAUTH_CALLBACK(neonspam_event_chanmsg_nick_lookup);
static void neonspam_event_chanmsg_punish(struct ClientSocket *client, struct ChanUser *chanuser, struct NeonSpamSettings *settings, int action, char *reason, char *reaction);

struct neonspam_event_chanmsg_cache {
    struct ClientSocket *client;
    struct ChanUser *chanuser;
    struct NeonSpamSettings *settings;
    int action;
    char *reason;
    char *reaction;
};

static void neonspam_event_chanmsg(struct UserNode *user, struct ChanNode *chan, char *message) {
    struct ClientSocket *client = getChannelBot(chan, BOTID);
    if(!client) return; //we can't "see" this event
    loadNeonSpamSettings(chan);
    struct NeonSpamSettings *settings = chan->spam_settings;
    struct ChanUser *chanuser = getChanUser(user, chan);
    if(!settings || !chanuser) return;
    
    //ignore messages from ops/voices if we ignore them
    if(!(settings->flags & SPAMSETTINGS_SCANOPS) && (chanuser->flags & CHANUSERFLAG_OPPED)) return;
    if(!(settings->flags & SPAMSETTINGS_SCANVOICE) && (chanuser->flags & CHANUSERFLAG_VOICED)) return;
    if(settings->exceptlevel == 0) return;
    //scan the message
    int result = 0;
    int action = SPAMSERV_CHECK_IGNORE;
    char reason[MAXLEN];
    char *reaction = NULL;
    if(action != SPAMSERV_CHECK_PUNISH && (settings->flags & SPAMSETTINGS_SPAMSCAN)) {
        result = neonspam_spamscan(settings, chanuser, message);
        switch(result) {
            case SPAMSERV_CHECK_IGNORE:
                break;
            case SPAMSERV_CHECK_WARN:
                if(action == SPAMSERV_CHECK_IGNORE) {
                    action = result;
                    sprintf(reason, SPAMSERV_MSG_WARNING, SPAMSERV_MSG_SPAM);
                }
                break;
            case SPAMSERV_CHECK_PUNISH:
                if(action != SPAMSERV_CHECK_PUNISH) {
                    action = result;
                    sprintf(reason, SPAMSERV_MSG_WARNING, SPAMSERV_MSG_SPAM);
                    reaction = "channel_repeatreaction";
                }
                break;
        }
    }
    if(action != SPAMSERV_CHECK_PUNISH && (settings->flags & SPAMSETTINGS_FLOODSCAN)) {
        result = neonspam_floodscan(settings, chanuser);
        switch(result) {
            case SPAMSERV_CHECK_IGNORE:
                break;
            case SPAMSERV_CHECK_WARN:
                if(action == SPAMSERV_CHECK_IGNORE) {
                    action = result;
                    sprintf(reason, SPAMSERV_MSG_WARNING, SPAMSERV_MSG_FLOOD);
                }
                break;
            case SPAMSERV_CHECK_PUNISH:
                if(action != SPAMSERV_CHECK_PUNISH) {
                    action = result;
                    sprintf(reason, SPAMSERV_MSG_WARNING, SPAMSERV_MSG_FLOOD);
                    reaction = "channel_floodreaction";
                }
                break;
        }
    }
    if(action != SPAMSERV_CHECK_PUNISH && (settings->flags & SPAMSETTINGS_BOTNETSCAN)) {
        result = neonspam_botnetscan(client, settings, chanuser, message);
        switch(result) {
            case SPAMSERV_CHECK_DEAD:
                return;
            case SPAMSERV_CHECK_IGNORE:
                break;
        }
    }
    //some other checks?
    
    if(action != SPAMSERV_CHECK_IGNORE) {
        //whois the user to check against exceptlevel
        if((user->flags & USERFLAG_ISAUTHED) || settings->exceptlevel == 501) {
            neonspam_event_chanmsg_punish(client, chanuser, settings, action, reason, reaction);
        } else {
            struct neonspam_event_chanmsg_cache *cache = malloc(sizeof(*cache));
            if (!cache) {
                perror("malloc() failed");
                return;
            }
            cache->client = client;
            cache->chanuser = chanuser;
            cache->settings = settings;
            cache->action = action;
            cache->reason = strdup(reason);
            cache->reaction = reaction;
            get_userauth(user, neonspam_event_chanmsg_nick_lookup, cache);
        }
        
    }
}

static USERAUTH_CALLBACK(neonspam_event_chanmsg_nick_lookup) {
    struct neonspam_event_chanmsg_cache *cache = data;
    neonspam_event_chanmsg_punish(cache->client, cache->chanuser, cache->settings, cache->action, cache->reason, cache->reaction);
    free(cache->reason);
    free(cache);
}

static void neonspam_event_chanmsg_punish(struct ClientSocket *client, struct ChanUser *chanuser, struct NeonSpamSettings *settings, int action, char *reason, char *reaction) {
    int uaccess = 0;
    if(chanuser->user->flags & USERFLAG_ISAUTHED)
        uaccess = getChannelAccess(chanuser->user, chanuser->chan, 0);
    if(uaccess >= settings->exceptlevel) return;
    if(action == SPAMSERV_CHECK_WARN) {
        reply(client, chanuser->user, "%s", reason);
    } else if(action == SPAMSERV_CHECK_PUNISH) {
        loadChannelSettings(chanuser->chan);
        int reactionid;
        if(!(reactionid = atoi(reaction))) {
            MYSQL_RES *res;
            MYSQL_ROW row;
            printf_mysql_query("SELECT `%s` FROM `channels` WHERE `channel_id` = '%d'", reaction, chanuser->chan->channel_id);
            res = mysql_use();
            row = mysql_fetch_row(res);
            if(!row[0]) {
                printf_mysql_query("SELECT `%s` FROM `channels` WHERE `channel_name` = 'defaults'", reaction);
                res = mysql_use();
                row = mysql_fetch_row(res);
            }
            reactionid = atoi(row[0]);
        }
            
        int duration = 0;
        char banmaskBuf[NICKLEN+USERLEN+HOSTLEN+3];
        char *banmask = NULL;
        switch (reactionid) {
            case 2: //TIMEBAN: 3min
                duration = 180;
            case 3: //TIMEBAN: 1h
                if(!duration)
                    duration = 3600;
                banmask = generate_banmask(chanuser->user, banmaskBuf);
                printf_mysql_query("INSERT INTO `bans` (`ban_channel`, `ban_mask`, `ban_triggered`, `ban_timeout`, `ban_owner`, `ban_reason`) VALUES ('%d', '%s', UNIX_TIMESTAMP(), '%lu', '%d', '%s')", chanuser->chan->channel_id, escape_string(banmask), (unsigned long) (time(0) + duration), 0, escape_string(reason));
                int banid = (int) mysql_insert_id(mysql_conn);
                char nameBuf[MAXLEN];
                char banidBuf[20];
                sprintf(nameBuf, "ban_%d", banid);
                sprintf(banidBuf, "%d", banid);
                timeq_add_name(nameBuf, duration, channel_ban_timeout, strdup(banidBuf));
            case 1: //KICKBAN
                if(!banmask)
                    banmask = generate_banmask(chanuser->user, banmaskBuf);
                putsock(client, "MODE %s +b %s", chanuser->chan->name, banmask);
            case 0: //KICK
                putsock(client, "KICK %s %s :%s", chanuser->chan->name, chanuser->user->nick, reason);
                break;
        }
    }
}

static int neonspam_spamscan(struct NeonSpamSettings *settings, struct ChanUser *chanuser, char *message) {
    //crc32 hash of the message
    unsigned long msghash = crc32(message);
    if(chanuser->spamnode) {
        if(chanuser->spamnode->lastmsg == msghash) {
            chanuser->spamnode->spamcount++;
            if(chanuser->spamnode->spamcount == settings->spam_amount)
                return SPAMSERV_CHECK_WARN;
            else if(chanuser->spamnode->spamcount > settings->spam_amount)
                return SPAMSERV_CHECK_PUNISH;
            else
                return SPAMSERV_CHECK_IGNORE;
        }
    } else
        createSpamNode(chanuser);
    chanuser->spamnode->lastmsg = msghash;
    chanuser->spamnode->spamcount = 1;
    return SPAMSERV_CHECK_IGNORE;
}

static int neonspam_update_penalty(struct NeonSpamSettings *settings, struct ChanUser *chanuser, int addmsg) {
    int last_update = time(0) - chanuser->spamnode->last_penalty_update;
    if(last_update) {
        if(last_update < MAX_FLOOD_TIME && chanuser->spamnode->floodpenalty) {
            chanuser->spamnode->floodpenalty -= last_update * (MAX_FLOOD_TIME / settings->flood_time);
            if(chanuser->spamnode->floodpenalty < 0)
                chanuser->spamnode->floodpenalty = 0;
        } else
            chanuser->spamnode->floodpenalty = 0;
        chanuser->spamnode->last_penalty_update = time(0);
    }
    chanuser->spamnode->floodpenalty += MAX_FLOOD_TIME * addmsg;
    return chanuser->spamnode->floodpenalty / MAX_FLOOD_TIME + ((chanuser->spamnode->floodpenalty % MAX_FLOOD_TIME) ? 1 : 0);
}

static int neonspam_floodscan(struct NeonSpamSettings *settings, struct ChanUser *chanuser) {
    if(!chanuser->spamnode)
        createSpamNode(chanuser);
    int messages_pending = neonspam_update_penalty(settings, chanuser, 1);
    if(messages_pending == settings->flood_amount)
        return SPAMSERV_CHECK_WARN;
    else if(messages_pending > settings->flood_amount)
        return SPAMSERV_CHECK_PUNISH;
    else
        return SPAMSERV_CHECK_IGNORE;
}

static int neonspam_botnetscan(struct ClientSocket *client, struct NeonSpamSettings *settings, struct ChanUser *chanuser, char *message) {
    //crc32 hash of the message
    unsigned long msghash = crc32(message);
    if((time(0) - settings->lastmsg_time) > BOTNETSCAN_TIME || settings->lastmsg != msghash) {
        int i;
        for(i = 0; i < BOTNETSCAN_USERS; i++) {
            if(settings->botnicks[i]) {
                free(settings->botnicks[i]);
                settings->botnicks[i] = NULL;
            }
        }
        settings->flags &= ~SPAMSETTINGS_KICKEDBOTQUEUE;
        settings->lastmsg = msghash;
    } else if(settings->lastmsg == msghash) {
        int i;
        for(i = 0; i < BOTNETSCAN_USERS; i++) {
            if(!settings->botnicks[i]) {
                settings->botnicks[i] = strdup(chanuser->user->nick);
                break;
            } else if(!stricmp(chanuser->user->nick, settings->botnicks[i])) {
                return SPAMSERV_CHECK_IGNORE;
            }
        }
        if(i == BOTNETSCAN_USERS) {
            //BOTNETSCAN_USERS exceeded
            if(!(settings->flags & SPAMSETTINGS_KICKEDBOTQUEUE)) {
                for(i = 0; i < BOTNETSCAN_USERS; i++) {
                    putsock(client, "KICK %s %s :%s", chanuser->chan->name, settings->botnicks[i], SPAMSERV_MSG_BOTNET);
                }
                settings->flags |= SPAMSETTINGS_KICKEDBOTQUEUE;
            }
            putsock(client, "KICK %s %s :%s", chanuser->chan->name, chanuser->user->nick, SPAMSERV_MSG_BOTNET);
            return SPAMSERV_CHECK_DEAD;
        }
    }
    settings->lastmsg_time = time(0);
    return SPAMSERV_CHECK_IGNORE;
}
