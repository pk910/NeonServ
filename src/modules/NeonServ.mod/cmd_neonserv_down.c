/* cmd_neonserv_down.c - NeonServ v5.4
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
* no arguments
*/

CMD_BIND(neonserv_cmd_down) {
    struct ChanUser *chanuser = getChanUser(user, chan);
    if(!chanuser) {
        reply(getTextBot(), user, "NS_NOT_ON_CHANNEL_YOU", chan->name);
        return;
    }
    if((chanuser->flags & CHANUSERFLAG_OPPED)) {
        putsock(client, "MODE %s -ov %s %s", chan->name, user->nick, user->nick);
        logEvent(event);
    } else if((chanuser->flags & CHANUSERFLAG_VOICED)) {
        putsock(client, "MODE %s -v %s", chan->name, user->nick);
        logEvent(event);
    } else
        reply(getTextBot(), user, "NS_DOWN_ALREADY", chan->name);
}
