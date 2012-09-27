/* cmd_neonserv_addtimeban.c - NeonServ v5.6
 * Copyright (C) 2011-2012  Philipp Kreil (pk910)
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

#include "cmd_neonserv.h"

/*
* argv[0]    nick|*auth|*!*@mask
* argv[1]    time
* argv[2-*]  reason
*/
static USERLIST_CALLBACK(neonserv_cmd_addtimeban_userlist_lookup);
static void neonserv_cmd_addtimeban_async1(struct ClientSocket *client, struct ClientSocket *textclient, struct UserNode *user, struct ChanNode *chan, struct Event *event, char *mask, int duration, char *reason);

struct neonserv_cmd_addtimeban_cache {
    struct ClientSocket *client, *textclient;
    struct UserNode *user;
    struct Event *event;
    char *mask;
    int duration;
    char *reason;
};

CMD_BIND(neonserv_cmd_addtimeban) {
    int duration = strToTime(user, argv[1]);
    if(duration < 5) {
        reply(textclient, user, "NS_TIMEBAN_DURATION_TOO_SHORT", 5);
        return;
    }
    struct neonserv_cmd_addtimeban_cache *cache = malloc(sizeof(*cache));
    if (!cache) {
        printf_log("neonserv", LOG_ERROR, "%s:%d malloc() failed", __FILE__, __LINE__);
        return;
    }
    cache->client = client;
    cache->textclient = textclient;
    cache->user = user;
    cache->event = event;
    cache->mask = strdup(argv[0]);
    cache->duration = duration;
    if(argc > 2) {
        cache->reason = strdup(merge_argv(argv, 2, argc));
    } else
        cache->reason = NULL;
    get_userlist(chan, module_id, neonserv_cmd_addtimeban_userlist_lookup, cache);
}

static USERLIST_CALLBACK(neonserv_cmd_addtimeban_userlist_lookup) {
    struct neonserv_cmd_addtimeban_cache *cache = data;
    neonserv_cmd_addtimeban_async1(cache->client, cache->textclient, cache->user, chan, cache->event, cache->mask, cache->duration, (cache->reason ? cache->reason : "Bye."));
    free(cache->mask);
    if(cache->reason)
        free(cache->reason);
    free(cache);
}

static void neonserv_cmd_addtimeban_async1(struct ClientSocket *client, struct ClientSocket *textclient, struct UserNode *user, struct ChanNode *chan, struct Event *event, char *mask, int duration, char *reason) {
    int match_count = 0;
    char hostmask_buffer[NICKLEN+USERLEN+HOSTLEN+3];
    char usermask[NICKLEN+USERLEN+HOSTLEN+3];
    struct UserNode *cuser;
    struct ChanUser *chanuser;
    mask = make_banmask(mask, hostmask_buffer);
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
        cuser = chanuser->user;
        sprintf(usermask, "%s!%s@%s", cuser->nick, cuser->ident, cuser->host);
        if(!match(mask, usermask)) {
            if(isNetworkService(chanuser->user)) {
                reply(textclient, user, "NS_SERVICE_IMMUNE", chanuser->user->nick);
                return;
            }
            if(isUserProtected(chan, cuser, user)) {
                reply(textclient, user, "NS_USER_PROTECTED", cuser->nick);
                return;
            }
            match_count++;
            if(match_count > 4 && (match_count * 3) > chan->usercount && !isGodMode(user)) {
                reply(textclient, user, "NS_LAME_MASK", mask);
                return;
            }
        }
    }
    MYSQL_RES *res;
    MYSQL_ROW row;
    //check if the provided mask is already banned by another ban
    char *ban = getBanAffectingMask(chan, mask);
    if(ban != NULL) {
        reply(textclient, user, "NS_BAN_ALREADY_ADDED", mask, chan->name);
        return;
    }
    //check if the provided mask affects any existing bans
    printf_mysql_query("SELECT `ban_mask`, `ban_id` FROM `bans` WHERE `ban_channel` = '%d'", chan->channel_id);
    res = mysql_use();
    while ((row = mysql_fetch_row(res)) != NULL) {
        if(!match(mask, row[0])) {
            //remove the ban
            printf_mysql_query("DELETE FROM `bans` WHERE `ban_id` = '%s'", row[1]);
        }
    }
    printf_mysql_query("SELECT `user_id` FROM `users` WHERE `user_user` = '%s'", escape_string(user->auth));
    int userid;
    res = mysql_use();
    if ((row = mysql_fetch_row(res)) != NULL)
        userid = atoi(row[0]);
    else
        return;
    //add the ban
    printf_mysql_query("INSERT INTO `bans` (`ban_channel`, `ban_mask`, `ban_triggered`, `ban_timeout`, `ban_owner`, `ban_reason`) VALUES ('%d', '%s', UNIX_TIMESTAMP(), '%lu', '%d', '%s')", chan->channel_id, escape_string(mask), (unsigned long) (time(0) + duration), userid, escape_string(reason));
    int banid = (int) mysql_insert_id(get_mysql_conn());
    putsock(client, "MODE %s +b %s", chan->name, mask);
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
        cuser = chanuser->user;
        sprintf(usermask, "%s!%s@%s", cuser->nick, cuser->ident, cuser->host);
        if(!match(mask, usermask)) {
            putsock(client, "KICK %s %s :(%s) %s", chan->name, cuser->nick, user->nick, reason);
        }
    }
    char nameBuf[MAXLEN];
    if(duration < 86400*7) {
        char banidBuf[20];
        sprintf(nameBuf, "ban_%d", banid);
        sprintf(banidBuf, "%d", banid);
        timeq_add_name(nameBuf, duration, module_id, channel_ban_timeout, strdup(banidBuf));
    }
    reply(textclient, user, "NS_TIMEBAN_DONE", mask, chan->name, timeToStr(user, duration, 2, nameBuf), match_count);
    logEvent(event);
}
