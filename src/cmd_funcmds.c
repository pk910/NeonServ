/* cmd_funcmds.c - NeonServ v5.2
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

#include "cmd_funcmds.h"
#include "modcmd.h"
#include "mysqlConn.h"
#include "IRCParser.h"
#include "ClientSocket.h"
#include "UserNode.h"
#include "ChanNode.h"
#include "lang.h"
#include "tools.h"

static const struct default_language_entry msgtab[] = {
    {"FUN_DICE", "$b%s$b: A $b%d$b shows on the %d-sided die."}, /* {ARGS: "TestUser", 5, 6} */
    {"FUN_DICE_NUM", "I do not understand $b%s$b. Please use a single number above 1."}, /* {ARGS: "bla"} */
    {"FUN_8BALL", "$b%s$b: %s"}, /* {ARGS: "TestUser", "Not a chance."} */
    {"FUN_8BALL_REPLIES", "Not a chance.|In your dreams.|Absolutely!|Could be, could be.|No!"},
    {NULL, NULL}
};

void init_funcmds() {
    register_default_language_table(msgtab);
    srand(time(NULL));
}

struct current_funcmd_header {
    struct ClientSocket *client;
    struct UserNode *user;
    struct ChanNode *chan;
    char send_notice;
};

static struct current_funcmd_header current_funcmd;

#define FUNCMD_HEADER \
current_funcmd.client = getTextBot(); \
current_funcmd.user = user; \
current_funcmd.chan = chan; \
{\
    MYSQL_RES *res; \
    MYSQL_ROW row; \
    printf_mysql_query("SELECT `channel_toys` FROM `channels` WHERE `channel_name` = '%s'", escape_string(chan->name)); \
    res = mysql_use(); \
    row = mysql_fetch_row(res); \
    if(!row || !strcmp(row[0], "0")) { \
        reply(getTextBot(), user, "NS_FUN_DISABLED", chan->name); \
        return; \
    } else if(!strcmp(row[0], "1")) \
        current_funcmd.send_notice = 1; \
    else \
        current_funcmd.send_notice = 0; \
}

static void funcmd_reply(const char *text, ...) {
    const char *reply_format = get_language_string(current_funcmd.user, text);
    if(reply_format)
        text = reply_format;
    char formatBuf[MAXLEN];
    if(current_funcmd.send_notice)
        sprintf(formatBuf, "NOTICE %s :%s", current_funcmd.user->nick, text);
    else
        sprintf(formatBuf, "PRIVMSG %s :%s", current_funcmd.chan->name, text);
    va_list arg_list;
    char sendBuf[MAXLEN];
    int pos;
    if (!(current_funcmd.client->flags & SOCKET_FLAG_CONNECTED)) return;
    sendBuf[0] = '\0';
    va_start(arg_list, text);
    pos = vsnprintf(sendBuf, MAXLEN - 2, formatBuf, arg_list);
    va_end(arg_list);
    if (pos < 0 || pos > (MAXLEN - 2)) pos = MAXLEN - 2;
    sendBuf[pos] = '\n';
    sendBuf[pos+1] = '\0';
    write_socket(current_funcmd.client, sendBuf, pos+1);
}

CMD_BIND(funcmd_ping) {
    FUNCMD_HEADER;
    funcmd_reply("\002%s\002: Pong!", user->nick);
}

CMD_BIND(funcmd_pong) {
    FUNCMD_HEADER;
    funcmd_reply("\002%s\002: Ping!", user->nick);
}

CMD_BIND(funcmd_dice) {
    FUNCMD_HEADER;
    int max = atoi(argv[0]);
    if(max > 1) {
        int val = (rand() % max) + 1;
        funcmd_reply("FUN_DICE", user->nick, val, max);
    } else
        funcmd_reply("FUN_DICE_NUM", argv[0]);
}

CMD_BIND(funcmd_8ball) {
    FUNCMD_HEADER;
    char *message = merge_argv(argv, 0, argc);
    const char *const_replies = get_language_string(current_funcmd.user, "FUN_8BALL_REPLIES");
    char replies[MAXLEN];
    int i, reply_count = 1;
    for(i = 0; const_replies[i]; i++) {
        if(const_replies[i] == '|')
            reply_count++;
        replies[i] = const_replies[i];
    }
    replies[i] = '\0';
    unsigned int crc32_val = (crc32(message)) % reply_count;
    char *creply = (crc32_val == 0 ? replies : NULL);
    reply_count = 0;
    for(i = 0; replies[i]; i++) {
        if(replies[i] == '|') {
            if(creply) {
                replies[i] = '\0';
                break;
            } else {
                reply_count++;
                if(reply_count == crc32_val) {
                    creply = &replies[i+1];
                }
            }
        }
    }
    if(creply) {
        funcmd_reply("FUN_8BALL", user->nick, creply);
    }
}
