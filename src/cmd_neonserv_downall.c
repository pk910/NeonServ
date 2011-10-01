
#include "cmd_neonserv.h"

/*
* no arguments
*/

CMD_BIND(neonserv_cmd_downall) {
    struct ChanUser *chanuser;
    for(chanuser = getUserChannels(user, NULL); chanuser; chanuser = getUserChannels(user, chanuser)) {
        chan = chanuser->chan;
        loadChannelSettings(chan);
        if(!(chan->flags & CHANFLAG_CHAN_REGISTERED)) continue;
        printf_mysql_query("SELECT `botid` FROM `bot_channels` LEFT JOIN `bots` ON `bot_channels`.`botid` = `bots`.`id` WHERE `chanid` = '%d' AND `botclass` = '%d'", chan->channel_id, client->botid);
        if (mysql_fetch_row(mysql_use()) == NULL) continue;
        int done = 0;
        if((chanuser->flags & CHANUSERFLAG_OPPED)) {
            putsock(client, "MODE %s -o %s", chan->name, user->nick);
            done = 1;
        }
        if((chanuser->flags & CHANUSERFLAG_VOICED)) {
            putsock(client, "MODE %s -v %s", chan->name, user->nick);
            done = 1;
        }
        if(done) {
            //event hack
            event->chan = chan;
            logEvent(event);
        }
    }
}
