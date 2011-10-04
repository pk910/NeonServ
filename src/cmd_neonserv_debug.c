/* cmd_neonserv_debug.c - NeonServ v5.0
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

#include "cmd_neonserv.h"

CMD_BIND(neonserv_cmd_debug) {
    //heavy debug
    reply(getTextBot(), user, "HEAVY DEBUG!");
    struct ChanNode *dbg_chan;
    struct ChanUser *dbg_chanuser, *dbg_chanuser2;
    struct UserNode *dbg_user;
    char *dbg_string;
    reply(getTextBot(), user, "CHANNEL TRACE:");
    for(dbg_chan = getAllChans(NULL); dbg_chan; dbg_chan = getAllChans(dbg_chan)) {
        reply(getTextBot(), user, "  \0037%s\003 [0x%08x]  (ChanUsers: %d)", dbg_chan->name, dbg_chan, dbg_chan->usercount);
        for(dbg_chanuser = dbg_chan->user; dbg_chanuser; dbg_chanuser = dbg_chanuser->next_user) {
            reply(getTextBot(), user, "    \0032%s@%s\003 [0x%08x]   [UserNode: %08x] [ChanNode: %08x]", dbg_chanuser->user->nick, dbg_chanuser->chan->name, dbg_chanuser, dbg_chanuser->user, dbg_chanuser->chan);
            dbg_user = dbg_chanuser->user;
            dbg_string = "\0034fail\003";
            for(dbg_chanuser2 = dbg_user->channel; dbg_chanuser2; dbg_chanuser2 = dbg_chanuser2->next_chan) {
                if(dbg_chanuser2->chan == dbg_chan) {
                    dbg_string = "\0033OK\003";
                    break;
                }
            }
            reply(getTextBot(), user, "      check for user->channel entry: %s", dbg_string);
        }
    }
    reply(getTextBot(), user, "USER TRACE:");
    for(dbg_user = getAllUsers(NULL); dbg_user; dbg_user = getAllUsers(dbg_user)) {
        reply(getTextBot(), user, "  \0037%s\003 [0x%08x]  (Host: %s@%s  Auth: %s)", dbg_user->nick, dbg_user, dbg_user->ident, dbg_user->host, ((dbg_user->flags & USERFLAG_ISAUTHED) ? dbg_user->auth : "*"));
        for(dbg_chanuser = dbg_user->channel; dbg_chanuser; dbg_chanuser = dbg_chanuser->next_chan) {
            reply(getTextBot(), user, "    \0032%s@%s\003 [0x%08x]   [UserNode: %08x] [ChanNode: %08x]", dbg_chanuser->user->nick, dbg_chanuser->chan->name, dbg_chanuser, dbg_chanuser->user, dbg_chanuser->chan);
            dbg_chan = dbg_chanuser->chan;
            dbg_string = "\0034fail\003";
            for(dbg_chanuser2 = dbg_chan->user; dbg_chanuser2; dbg_chanuser2 = dbg_chanuser2->next_user) {
                if(dbg_chanuser2->user == dbg_user) {
                    dbg_string = "\0033OK\003";
                    break;
                }
            }
            reply(getTextBot(), user, "      check for channel->user entry: %s", dbg_string);
        }
    }
}
