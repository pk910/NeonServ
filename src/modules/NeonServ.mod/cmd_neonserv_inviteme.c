/* cmd_neonserv_inviteme.c - NeonServ v5.4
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

CMD_BIND(neonserv_cmd_inviteme) {
    if(getChanUser(user, chan)) {
        reply(getTextBot(), user, "NS_INVITEME_ON_CHAN", chan->name);
        /* BUG
         This check does not work if the user is invisible (CHMODE +D/+d)
         to fix this we'd need to request the full userlist...
         this is really senseless to invite a simple user so we simply mark this bug as unsolvable.
        */
        return;
    }
    putsock(client, "INVITE %s %s", user->nick, chan->name);
    reply(getTextBot(), user, "NS_INVITEME_DONE", chan->name);
}
