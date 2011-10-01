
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
