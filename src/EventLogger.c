/* EventLogger.c - NeonServ v5.6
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

#include "EventLogger.h"
#include "modcmd.h"
#include "mysqlConn.h"
#include "UserNode.h"
#include "ChanNode.h"
#include "DBHelper.h"
#include "log.h"

static struct Event *first_event = NULL, *last_event = NULL;

struct Event *createEvent(struct ClientSocket *client, struct UserNode *user, struct ChanNode *chan, struct cmd_binding *command, char **args, int argc, int flags) {
    struct Event *event = malloc(sizeof(*event));
    if (!event)
    {
        printf_log("main", LOG_ERROR, "%s:%d malloc() failed", __FILE__, __LINE__);
        return NULL;
    }
    event->client = client;
    event->user = user;
    event->chan = chan;
    event->event_time = time(0);
    event->command = command;
    char arguments[MAXLEN];
    int argpos = 0;
    int i;
    for(i = 0; i < argc; i++)
        argpos += sprintf(arguments + argpos, "%s ", args[i]);
    arguments[(argpos ? argpos-1 : 0)] = '\0';
    event->arguments = strdup(arguments);
    event->flags = flags;
    event->next = NULL;
    if(last_event) {
        last_event->next = event;
        last_event = event;
    } else {
        last_event = event;
        first_event = event;
    }
    return event;
}

void logEvent(struct Event *event) {
    char fullcmd[MAXLEN];
    sprintf(fullcmd, "%s %s", event->command->func->name, event->arguments);
    if((event->flags & CMDFLAG_LOG) && event->chan) {
        char *auth = ((event->user->flags & USERFLAG_ISAUTHED) ? event->user->auth : "*");
        loadChannelSettings(event->chan);
        if((event->chan->flags & CHANFLAG_CHAN_REGISTERED))
            printf_mysql_query("INSERT INTO `events` (`cid`, `nick`, `auth`, `time`, `command`) VALUES ('%d', '%s', '%s', UNIX_TIMESTAMP(), '%s')", event->chan->channel_id, escape_string(event->user->nick), auth, escape_string(fullcmd));
    }
    if((event->flags & CMDFLAG_OPLOG)) {
        MYSQL_RES *res;
        MYSQL_ROW row;
        int userid;
        char *auth = ((event->user->flags & USERFLAG_ISAUTHED) ? event->user->auth : "*");
        printf_mysql_query("SELECT `user_id` FROM `users` WHERE `user_user` = '%s'", escape_string(auth));
        res = mysql_use();
        if ((row = mysql_fetch_row(res)) == NULL) 
            userid = 0;
        else
            userid = atoi(row[0]);
        if(event->chan) {
            loadChannelSettings(event->chan);
            if((event->chan->flags & CHANFLAG_CHAN_REGISTERED))
                printf_mysql_query("INSERT INTO `godlog` (`godlog_cid`, `godlog_uid`, `godlog_time`, `godlog_cmd`) VALUES ('%d', '%d', UNIX_TIMESTAMP(), '%s')", event->chan->channel_id, userid, escape_string(fullcmd));
        }
        printf_log("main", LOG_OVERRIDE, "[%s:%s (%s)] %s", (event->chan ? event->chan->name : "*"), event->user->nick, auth, fullcmd);
    }
}

static void destroyEvent(struct Event *event) {
    if(event == first_event)
        first_event = event->next;
    if(event == last_event) {
        struct Event *last;
        for(last = first_event; last; last = last->next)
            if(last->next == NULL) break;
        last_event = last;
    }
    free(event->arguments);
    free(event);
}

void destroyEvents() {
    time_t now = time(0);
    while(first_event && now - first_event->event_time >= 60) {
        destroyEvent(first_event);
    }
}
