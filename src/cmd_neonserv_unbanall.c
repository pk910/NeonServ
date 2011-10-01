
#include "cmd_neonserv.h"

/*
* argv[0-*]    nothing
*/

CMD_BIND(neonserv_cmd_unbanall) {
    struct ModeBuffer *modeBuf;
    int bans = 0;
    struct BanNode *ban;
    modeBuf = initModeBuffer(client, chan);
    for(ban = chan->bans; ban; ban = ban->next) {
        modeBufferUnban(modeBuf, ban->mask);
        bans++;
    }
    freeModeBuffer(modeBuf);
    if(bans) {
        reply(getTextBot(), user, "NS_UNBANALL_DONE", bans, chan->name);
        logEvent(event);
    } else
        reply(getTextBot(), user, "NS_UNBANALL_FAIL", client->user->nick, chan->name);
}
