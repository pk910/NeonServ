
#include "cmd_neonserv.h"

/*
* argv[0] - channel
*/
CMD_BIND(neonserv_cmd_csuspend) {
    MYSQL_RES *res;
    MYSQL_ROW row;
    char *channel = argv[0];
    if(!is_valid_chan(channel)) {
        reply(getTextBot(), user, "NS_INVALID_CHANNEL_NAME", argv[0]);
        return;
    }
    int chanid;
    printf_mysql_query("SELECT `channel_id` FROM `channels` WHERE `channel_name` = '%s'", escape_string(channel));
    res = mysql_use();
    if ((row = mysql_fetch_row(res)) != NULL) {
        chanid = atoi(row[0]);
    } else {
        reply(getTextBot(), user, "NS_UNREGISTER_NOT_REGISTERED", argv[0], client->user->nick);
        return;
    }
    printf_mysql_query("SELECT `botid`, `bot_channels`.`id`, `suspended` FROM `bot_channels` LEFT JOIN `bots` ON `bot_channels`.`botid` = `bots`.`id` WHERE `chanid` = '%d' AND `botclass` = '%d'", chanid, client->botid);
    res = mysql_use();
    if ((row = mysql_fetch_row(res)) == NULL) {
        reply(getTextBot(), user, "NS_UNREGISTER_NOT_REGISTERED", argv[0], client->user->nick);
        return;
    }
    if(!strcmp(row[2], "1")) {
        reply(getTextBot(), user, "NS_CSUSPEND_ALREADY", channel);
        return;
    }
    int botid = atoi(row[0]);
    struct ClientSocket *bot;
    for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
        if(bot->clientid == botid)
            break;
    }
    if(bot) {
        putsock(bot, "PART %s :Channel suspended.", channel);
    }
    printf_mysql_query("UPDATE `bot_channels` SET `suspended` = '1' WHERE `id` = '%s'", row[1]);
    reply(getTextBot(), user, "NS_CSUSPEND_DONE", channel);
    logEvent(event);
}
