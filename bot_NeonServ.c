
#include "bot_NeonServ.h"
#include "modcmd.h"
#include "IRCEvents.h"
#include "UserNode.h"
#include "ChanNode.h"
#include "ChanUser.h"
#include "ClientSocket.h"
#include "mysqlConn.h"
#include "lang.h"

#define BOTID 1
#define CLASSNAME "NeonServ"

static const struct default_language_entry msgtab[] = {
    {NULL, NULL}
};

static CMD_BIND(neonserv_cmd_users) {
    struct ChanUser *chanuser;
    putsock(client, "PRIVMSG %s :[BOT JOIN] Users on this Channel:", chan->name);
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
        putsock(client, "PRIVMSG %s :  %s!%s@%s [%s]  rights: %d", chan->name, chanuser->user->nick, chanuser->user->ident, chanuser->user->host, ((chanuser->user->flags & USERFLAG_ISAUTHED) ? chanuser->user->auth : "*"), chanuser->flags);
    }
}

static CMD_BIND(neonserv_cmd_modes) {
    char modeBuf[MAXLEN];
    getModeString(chan, modeBuf);
    putsock(client, "PRIVMSG %s :Modes: %s", chan->name, modeBuf);
}

static void neonserv_bot_ready(struct ClientSocket *client) {
    MYSQL_RES *res;
    MYSQL_ROW row;
    
    check_mysql();
    printf_mysql_query("SELECT `channel_name`, `channel_key` FROM `bot_channels` LEFT JOIN `channels` ON `chanid` = `channel_id` WHERE `botid` = '%d'", client->clientid);
    res = mysql_use();
    
    while ((row = mysql_fetch_row(res)) != NULL) {
        putsock(client, "JOIN %s %s", row[0], row[1]);
    }
}

static void neonserv_trigger_callback(struct ChanNode *chan, char *trigger) {
    strcpy(trigger, "!");
}

static void start_bots() {
    struct UserNode *user;
    struct ClientSocket *client;
    MYSQL_RES *res, *res2;
    MYSQL_ROW row;
    
    printf_mysql_query("SELECT `nick`, `ident`, `realname`, `server`, `port`, `pass`, `whoisbot`, `id` FROM `bots` WHERE `botclass` = '%s' AND `active` = '1'", escape_string(CLASSNAME));
    res = mysql_use();
    
    while ((row = mysql_fetch_row(res)) != NULL) {
        
        user = addUser(row[0]);
        strcpy(user->ident, row[1]);
        strcpy(user->realname, row[2]);
        user->flags |= USERFLAG_ISBOT;
        client = create_socket(row[3], atoi(row[4]), row[5], user);
        client->flags |= (strcmp(row[6], "0") ? SOCKET_FLAG_PREFERRED : 0);
        client->botid = BOTID;
        client->clientid = atoi(row[7]);
        connect_socket(client);
        printf_mysql_query("SELECT `command`, `function`, `parameters`, `global_access` FROM `bot_binds` WHERE `botid` = '%d'", client->clientid);
        res2 = mysql_use();
        while ((row = mysql_fetch_row(res2)) != NULL) {
            
        }
    }
}

void init_NeonServ() {
    check_mysql();
    
    register_command(BOTID, "users", neonserv_cmd_users, 1, CMDFLAG_REQUIRE_CHAN | CMDFLAG_REQUIRE_AUTH);
    register_command(BOTID, "modes", neonserv_cmd_modes, 1, CMDFLAG_REQUIRE_CHAN | CMDFLAG_REQUIRE_AUTH | CMDFLAG_CHECK_AUTH);
    
    start_bots();
    bind_bot_ready(neonserv_bot_ready);
    set_trigger_callback(BOTID, neonserv_trigger_callback);
    bind_cmd_to_command(BOTID, "users", "users");
    bind_cmd_to_command(BOTID, "modes", "modes");
    
    register_default_language_table(msgtab);
}

void free_NeonServ() {
    
}

#undef BOTID
#undef CLASSNAME
