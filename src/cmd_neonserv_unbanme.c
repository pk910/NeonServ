
#include "cmd_neonserv.h"

/*
* argv[0-*]    nothing
*/

CMD_BIND(neonserv_cmd_unbanme) {
    struct ModeBuffer *modeBuf;
    int bans = 0;
    struct BanNode *ban;
    modeBuf = initModeBuffer(client, chan);
    char usermask[NICKLEN+USERLEN+HOSTLEN+3];
    sprintf(usermask, "%s!%s@%s", user->nick, user->ident, user->host);
    for(ban = chan->bans; ban; ban = ban->next) {
        if(!match(ban->mask, usermask)) {
            modeBufferUnban(modeBuf, ban->mask);
            bans++;
        }
    }
    freeModeBuffer(modeBuf);
    if(bans) {
        reply(getTextBot(), user, "NS_UNBANME_DONE", bans, chan->name);
        logEvent(event);
    } else
        reply(getTextBot(), user, "NS_UNBANME_FAIL", client->user->nick, usermask);
}
