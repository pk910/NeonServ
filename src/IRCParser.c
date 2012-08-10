/* IRCParser.c - NeonServ v5.4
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

#include "IRCParser.h"
#include "UserNode.h"
#include "ChanNode.h"
#include "ChanUser.h"
#include "IRCEvents.h"
#include "ClientSocket.h"
#include "WHOHandler.h"
#include "lang.h"
#include "DBHelper.h"
#include "BanNode.h"
#include "ModeNode.h"
#include "tools.h"
#include "bots.h"

struct irc_cmd *irc_commands = NULL;
static struct UserNode *registering_users = NULL;
int statistics_privmsg = 0;
int statistics_network_users = 0;
int statistics_network_channels = 0;

static void parse_line(struct ClientSocket *client, char *line);
static void register_irc_function(char *command, irc_cmd_t *func);
static void parse_raw(struct ClientSocket *client, char *from, char *cmd, char **argv, int argc);

int parse_lines(struct ClientSocket *client, char *lines, int len) {
    int i, used = 0;
    char *line = lines;
    for(i = 0; i < len; i++) {
        if(lines[i] == '\r') //just zero it out :D
            lines[i] = 0;
        if(lines[i] == '\n') {
            lines[i] = 0;
            parse_line(client, line);
            line = lines+(i+1);
            used = i+1;
        }
    }
    return used;
}

static void parse_line(struct ClientSocket *client, char *line) {
    int argc = 0;
    char *argv[MAXNUMPARAMS];
    #ifdef HAVE_THREADS
    putlog(LOGLEVEL_RAW, "[%d recv %lu] %s\n", getCurrentThreadID(), (unsigned long) strlen(line), line);
    #else
    putlog(LOGLEVEL_RAW, "[recv %lu] %s\n", (unsigned long) strlen(line), line);
    #endif
    if(line[0] == ':')
        line++;
    else
        argv[argc++] = NULL;
    while(*line) {
        //skip leading spaces
        while (*line == ' ')
            *line++ = 0;
        if (*line == ':') {
           //the rest is a single parameter
           argv[argc++] = line + 1;
           break;
        }
        argv[argc++] = line;
        if (argc >= MAXNUMPARAMS)
            break;
        while (*line != ' ' && *line)
            line++;
    }
    if(argc >= 2) {
        parse_raw(client, argv[0], argv[1], argv+2, argc-2);
    }
}

static void register_irc_function(char *command, irc_cmd_t *func) {
    struct irc_cmd *irc_cmd = malloc(sizeof(*irc_cmd));
    if (!irc_cmd)
    {
        perror("malloc() failed");
        return;
    }
    irc_cmd->cmd = command;
    irc_cmd->func = func;
    irc_cmd->next = irc_commands;
    irc_commands = irc_cmd;
}

static void parse_raw(struct ClientSocket *client, char *from, char *cmd, char **argv, int argc) {
    struct irc_cmd *irc_cmd;
    int ret = 0;
    for(irc_cmd = irc_commands; irc_cmd; irc_cmd = irc_cmd->next) {
        if(!stricmp(irc_cmd->cmd, cmd)) {
            ret = irc_cmd->func(client, from, argv, argc);
            break;
        }
    }
    if(!irc_cmd) {
        event_raw(client, from, cmd, argv, argc);
    } else if(!ret) {
        fprintf(stderr,"PARSE ERROR: %s\n", cmd);
    }
}

static USERLIST_CALLBACK(got_channel_userlist) {
    struct ChanUser *chanuser = data;
    event_join(chanuser);
}

static IRC_CMD(raw_002) { //fixed: ZNC fakes a 001 raw even if we're not connected!
    struct UserNode *user = getUserByNick(argv[0]);
    if(!user)
        user = addUser(argv[0]);
    client->user = user;
    client->user->flags |= USERFLAG_ISBOT;
    client->flags |= SOCKET_FLAG_READY;
    event_bot_ready(client);
    return 1;
}

static int is_firstBotSeeUser(struct ClientSocket *client, struct UserNode *user) {
    struct ClientSocket *bot, *pref_bot = NULL, *unpref_bot = NULL;
    struct ChanUser *chanuser;
    int found;
    for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
        found = 0;
        for(chanuser = getUserChannels(bot->user, NULL); chanuser; chanuser = getUserChannels(bot->user, chanuser)) {
            if(isUserOnChan(user, chanuser->chan)) {
                found = 1;
                break;
            }
        }
        if(!found) continue;
        if(bot->flags & SOCKET_FLAG_PREFERRED) {
            pref_bot = bot;
            break;
        } else
            unpref_bot = bot;
    }
    bot = (pref_bot ? pref_bot : unpref_bot);
    if(client == bot)
        return 1;
    else
        return 0;
}

static int is_onlyBotSeeUser(struct ClientSocket *client, struct UserNode *user) {
    struct ClientSocket *bot;
    struct ChanUser *chanuser;
    for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
        if(bot == client) continue;
        for(chanuser = getUserChannels(bot->user, NULL); chanuser; chanuser = getUserChannels(bot->user, chanuser)) {
            if(isUserOnChan(user, chanuser->chan)) {
                return 0;
            }
        }
    }
    return 1;
}

static IRC_CMD(raw_join) {
    if(from == NULL || argc < 1) return 0;
    SYNCHRONIZE(cache_sync);
    struct UserNode *user = getUserByMask(from);
    struct ChanNode *chan = getChanByName(argv[0]);
    if(!chan && (!user || !(user->flags & USERFLAG_ISBOT))) {
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    if(chan && (((!user || !isBot(user)) && chan->chanbot != client->user) || ((user && isBot(user)) && client->user != user))) {
        DESYNCHRONIZE(cache_sync);
        return 1; //we ignore it - but it's not a parse error
    }
    //let Bots always add themselves! (maybe they join invisible)
    if(user == NULL) {
        user = addUserMask(from);
    }
    struct UserNode *registering, *last_registering = NULL, *next_registering;
    int noEvent = 0, wasRegistering = 0;
    for(registering = registering_users; registering; registering = next_registering) {
        next_registering = registering->next;
        if(!strcmp(registering->nick, user->nick)) {
            noEvent = event_registered(registering, user);
            wasRegistering = 1;
            if(last_registering)
                last_registering->next = registering->next;
            else
                registering_users = registering->next;
            delUser(registering, 1);
        } else if(time(0) - registering->created > 2) {
            if(last_registering)
                last_registering->next = registering->next;
            else
                registering_users = registering->next;
            delUser(registering, 1);
        } else
            last_registering = registering;
    }
    if(chan == NULL) {
        chan = addChannel(argv[0]);
        //request member list
        chan->chanbot = user;
        struct ChanUser *chanuser = addChanUser(chan, user); //it must be a bot
        get_userlist_with_invisible(chan, 0, got_channel_userlist, chanuser);
        putsock(client, "MODE %s", chan->name);
        putsock(client, "MODE %s +b", chan->name);
    } else if(!isUserOnChan(user, chan) && ((chan->flags & CHANFLAG_RECEIVED_USERLIST) || isBot(user))) {
        struct ChanUser *chanuser = addChanUser(chan, user);
        if(isBot(user) && isModeSet(chan->modes, 'D')) //if the bot joins a channel it could also be invisible
            chanuser->flags |= CHANUSERFLAG_INVISIBLE;
        if(!noEvent) {
            if(wasRegistering)
                user->flags |= USERFLAG_WAS_REGISTRING;
            event_join(chanuser);
            if(wasRegistering)
                user->flags &= ~USERFLAG_WAS_REGISTRING;
        }
        if(!(user->flags & USERFLAG_ISBOT) && (chan->flags & CHANFLAG_REJOINING)) {
            //ABORT REJOIN (security break)
            struct ClientSocket **clients = chan->rejoin_array;
            while(*clients) {
                putsock(*clients, "JOIN %s", chan->name);
                clients++;
            }
            free(chan->rejoin_array);
            chan->flags &= ~CHANFLAG_REJOINING;
        }
    } else if(isUserOnChan(user, chan)) { //user is already in the channel? ^^
        //first bot rejoined
        chan->flags &= ~CHANFLAG_RECEIVED_USERLIST;
        struct ChanUser *chanuser = getChanUser(user, chan);
        get_userlist_with_invisible(chan, 0, got_channel_userlist, chanuser);
    }
    DESYNCHRONIZE(cache_sync);
    return 1;
}

static void check_full_rejoin(struct ChanNode *chan) {
    struct ChanUser *chanuser;
    char do_rejoin = 1;
    int botcount = 0;
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
        if((chanuser->flags & CHANUSERFLAG_OPPED) || !(chanuser->user->flags & USERFLAG_ISBOT)) {
            do_rejoin = 0;
            break;
        }
        if((chanuser->user->flags & USERFLAG_ISBOT))
            botcount++;
    }
    if(do_rejoin) {
        struct ClientSocket **clients = calloc(botcount, sizeof(*clients));
        struct ClientSocket *bot, *chanbot;
        int i = 0;
        for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
            if(bot->user != chan->chanbot && isUserOnChan(bot->user, chan)) {
                clients[i++] = bot;
                putsock(bot, "PART %s :rejoining", chan->name);
            } else if(bot->user == chan->chanbot)
                chanbot = bot;
        }
        chan->flags |= CHANFLAG_REJOINING;
        chan->rejoin_array = clients;
        if(botcount == 1) {
            //we're alone
            putsock(chanbot, "PART %s :magic hop", chan->name);
            putsock(chanbot, "JOIN %s", chan->name);
        }
    }
}

static IRC_CMD(raw_part) {
    if(from == NULL || argc < 1) return 0;
    SYNCHRONIZE(cache_sync);
    struct UserNode *user = getUserByMask(from);
    if(user == NULL) {
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    struct ChanNode *chan = getChanByName(argv[0]);
    if(chan == NULL) {
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    if((!isBot(user) && chan->chanbot != client->user) || (isBot(user) && client->user != user)) {
        DESYNCHRONIZE(cache_sync);
        return 1; //we ignore it - but it's not a parse error
    }
    int keep_channel = 1;
    if(chan->chanbot == user && (chan->flags & CHANFLAG_REJOINING)) {
        struct ClientSocket **clients = chan->rejoin_array;
        while(*clients) {
            putsock(*clients, "JOIN %s", chan->name);
            clients++;
        }
        free(chan->rejoin_array);
        chan->flags &= ~CHANFLAG_REJOINING;
        DESYNCHRONIZE(cache_sync);
        return 0;
    } else if(isUserOnChan(user, chan) && (chan->flags & CHANFLAG_RECEIVED_USERLIST)) {
        struct ChanUser *chanuser = getChanUser(user, chan);
        delChanUser(chanuser, 0); //we need to free the chanuser manually!
        event_part(chanuser, (argc > 1 ? argv[1] : NULL));
        freeChanUser(chanuser);
        if(chan->chanbot == user) {
            //check if theres another bot in the channel - otherwise free it
            keep_channel = checkChannelVisibility(chan);
        }
    }
    if(user->channel == NULL && !(user->flags & USERFLAG_ISBOT)) {
        //remove the user
        delUser(user, 1);
    }
    if(keep_channel && (chan->flags & CHANFLAG_RECEIVED_USERLIST) && !(chan->flags & CHANFLAG_REJOINING)) {
        check_full_rejoin(chan);
    }
    else if(keep_channel && (chan->flags & CHANFLAG_REJOINING) && chan->usercount == 1) {
        //bot is alone... rejoin!
        struct ClientSocket *bot;
        //find the last bot in the channel
        for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
            if(bot->user == chan->chanbot) {
                putsock(bot, "PART %s :magic hop", chan->name);
                putsock(bot, "JOIN %s", chan->name);
            }
        }
    }
    DESYNCHRONIZE(cache_sync);
    return 1;
}

static IRC_CMD(raw_quit) {
    if(from == NULL || argc < 1) return 0;
    SYNCHRONIZE(cache_sync);
    struct UserNode *user = getUserByMask(from);
    if(user == NULL) {
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    if(!is_firstBotSeeUser(client, user)) {
        DESYNCHRONIZE(cache_sync);
        return 1; //we ignore it - but it's not a parse error
    }
    int registering = !stricmp(argv[0], "Registered");
    if((registering && (user->flags & USERFLAG_ISBOT))) {
        DESYNCHRONIZE(cache_sync);
        return 1; //bot is registering - just ignore it
    }
    delUser(user, 0); //a little bit crazy, but we want to delete the user on the channel's userlists - but not the users channel list
    event_quit(user, argv[0]);
    if(user->flags & USERFLAG_ISBOT) {
        //check if there are other bots in the users channel - otherwise free them
        struct ChanUser *chanuser, *next;
        for(chanuser = getUserChannels(user, NULL); chanuser; chanuser = next) {
            next = getUserChannels(user, chanuser);
            if(chanuser->chan->chanbot == user)
                checkChannelVisibility(chanuser->chan);
        }
        //search the user representing the bot in the world of IRC
        struct ClientSocket *bot;
        for(bot = getBots(0, NULL); bot; bot = getBots(0, bot)) {
            if(bot->user == user) {
                bot->flags &= ~SOCKET_FLAG_READY;
                bot->user = NULL;
                break;
            }
        }
    } else if(!registering) {
        struct ChanUser *chanuser;
        struct ChanNode *chan;
        for(chanuser = user->channel; chanuser; chanuser = chanuser->next_chan) {
            chan = chanuser->chan;
            if((chan->flags & CHANFLAG_RECEIVED_USERLIST) && !(chan->flags & CHANFLAG_REJOINING))
                check_full_rejoin(chan);
        }
    }
    if(registering && !(user->flags & USERFLAG_ISBOT)) {
        user->next = registering_users;
        user->created = time(0);
        registering_users = user;
    } else
        delUser(user, 1); //now we fully free the user
    DESYNCHRONIZE(cache_sync);
    return 1;
}

void bot_disconnect(struct ClientSocket *client) {
    struct UserNode *user = client->user;
    struct ChanUser *chanuser, *next;
    if(user) {
        if(is_onlyBotSeeUser(client, user)) {
            //ok  the bot-user is not seen by any other bots so we can simply free it.
            delUser(user, 0);
            event_quit(user, "disconnected");
            for(chanuser = getUserChannels(user, NULL); chanuser; chanuser = next) {
                next = getUserChannels(user, chanuser);
                if(chanuser->chan->chanbot == user)
                    checkChannelVisibility(chanuser->chan);
                freeChanUser(chanuser);
            }
            user->channel = NULL;
            delUser(user, 1); //now we fully free the user
        } else {
            //we need to transform the bot-user back to a normal user (BNC FIX)
            user->flags &= ~USERFLAG_ISBOT;
            for(chanuser = getUserChannels(user, NULL); chanuser; chanuser = next) {
                next = getUserChannels(user, chanuser);
                if(chanuser->chan->chanbot == user)
                    checkChannelVisibility(chanuser->chan);
            }
        }
        client->user = NULL;
        client->flags &= ~SOCKET_FLAG_READY;
    }
}

static IRC_CMD(raw_kick) {
    if(from == NULL || argc < 3) return 0;
    SYNCHRONIZE(cache_sync);
    struct UserNode *user = getUserByMask(from);
    struct UserNode *target = getUserByNick(argv[1]);
    struct ChanNode *chan = getChanByName(argv[0]);
    if(chan == NULL || target == NULL) {
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    if(((!isBot(target) && chan->chanbot != client->user) || (isBot(target) && client->user != target))) {
        DESYNCHRONIZE(cache_sync);
        return 1; //we ignore it - but it's not a parse error
    }
    int keep_channel = 1;
    if(isUserOnChan(target, chan) && (chan->flags & CHANFLAG_RECEIVED_USERLIST)) {
        if(user == NULL) {
            user = createTempUserMask(from);
			if(!user) {
                DESYNCHRONIZE(cache_sync);
                return 0;
            }
            user->flags |= USERFLAG_ISTMPUSER;
        }
        struct ChanUser *chanuser = getChanUser(target, chan);
        delChanUser(chanuser, 0); //we need to free the chanuser manually!
        event_kick(user, chanuser, argv[1]);
        if(chanuser->chan->chanbot == user) {
            //check if theres another bot in the channel - otherwise free it
            keep_channel = checkChannelVisibility(chan);
        }
        freeChanUser(chanuser);
    }
    if(target->channel == NULL && !(target->flags & USERFLAG_ISBOT)) {
        //remove the user
        delUser(target, 1);
    }
    if(keep_channel && (chan->flags & CHANFLAG_RECEIVED_USERLIST) && !(chan->flags & CHANFLAG_REJOINING)) {
        check_full_rejoin(chan);
    }
    DESYNCHRONIZE(cache_sync);
    return 1;
}

static IRC_CMD(raw_topic) {
    if(from == NULL || argc < 2) return 0;
    SYNCHRONIZE(cache_sync);
    struct UserNode *user = getUserByMask(from);
    struct ChanNode *chan = getChanByName(argv[0]);
    if(chan == NULL) {
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    if(chan->chanbot != client->user) {
        DESYNCHRONIZE(cache_sync);
        return 1; //just ignore it to prevent event duplicates
    }
    if(user == NULL) {
        user = createTempUserMask(from);
		if(!user) {
            DESYNCHRONIZE(cache_sync);
            return 0;
        }
        user->flags |= USERFLAG_ISTMPUSER;
    }
    event_topic(user, chan, argv[1]);
    strcpy(chan->topic, argv[1]);
    DESYNCHRONIZE(cache_sync);
    return 1;
}

static IRC_CMD(raw_privmsg) {
    if(from == NULL || argc < 2) return 0;
    if(!stricmplen(from, "*status", 7) || !stricmplen(from, "-sBNC", 5)) {
        #ifdef HAVE_THREADS
        unsigned int tid = (unsigned int) pthread_self_tid();
        while(!clientsocket_parseorder_top(tid)) {
            usleep(1000); //1ms
        }
        #endif
        if(!match("Disconnected from IRC.*", argv[1])) {
            //ZNC DISCONNECT
            bot_disconnect(client);
            return 1;
        }
        if(!match("* disconnected from the server.", argv[1])) {
            //sBNC DISCONNECT
            bot_disconnect(client);
            return 1;
        }
    }
    struct UserNode *user = getUserByMask(from);
    if(user == NULL) {
        user = createTempUserMask(from);
		if(!user) return 0;
        user->flags |= USERFLAG_ISTMPUSER;
    }
    if(argv[0][0] == '#') { //Channel message
        struct ChanNode *chan = getChanByName(argv[0]);
        if(chan && chan->chanbot == client->user) {
            if(statistics_enabled)
                statistics_privmsg++;
            if(argv[1][0] == '\001') {
                char *cmd = &argv[1][1];
                char *text = strstr(cmd, " ");
                if(text) {
                    *text = '\0';
                    text++;
                    if(strlen(text) && text[strlen(text)-1] == '\001')
                        text[strlen(text)-1] = '\0';
                } else if(strlen(cmd) && cmd[strlen(cmd)-1] == '\001')
                    cmd[strlen(cmd)-1] = '\0';
                event_chanctcp(user, chan, cmd, text);
            } else
                event_chanmsg(user, chan, argv[1]);
        }
    } else {
        struct UserNode *target = getUserByNick(argv[0]);
        if(target) {
            if(argv[1][0] == '\001') {
                char *cmd = &argv[1][1];
                char *text = strstr(cmd, " ");
                if(text) {
                    *text = '\0';
                    text++;
                    if(strlen(text) && text[strlen(text)-1] == '\001')
                        text[strlen(text)-1] = '\0';
                } else if(strlen(cmd) && cmd[strlen(cmd)-1] == '\001')
                    cmd[strlen(cmd)-1] = '\0';
                event_privctcp(user, target, cmd, text);
            } else
                event_privmsg(user, target, argv[1]);
        }
    }
    return 1;
}

static IRC_CMD(raw_notice) {
    if(from == NULL || argc < 2) return 0;
    struct UserNode *user = getUserByMask(from);
    if(user == NULL) {
        user = createTempUserMask(from);
		if(!user) return 0;
        user->flags |= USERFLAG_ISTMPUSER;
    }
    if(argv[0][0] == '#') { //Channel notice
        struct ChanNode *chan = getChanByName(argv[0]);
        if(chan && chan->chanbot == client->user)
            event_channotice(user, chan, argv[1]);
    } else {
        struct UserNode *target = getUserByNick(argv[0]);
        if(target)
            event_privnotice(user, target, argv[1]);
    }
    return 1;
}

static void client_renamed(struct ClientSocket *client);

static IRC_CMD(raw_nick) {
    if(from == NULL || argc == 0) return 0;
    SYNCHRONIZE(cache_sync);
    struct UserNode *user = getUserByMask(from);
    if(user == NULL) {
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    if(isBot(user)) {
        if(client->user != user) {
            DESYNCHRONIZE(cache_sync);
            return 1;
        }
        client_renamed(client);
    }
    else if(!is_firstBotSeeUser(client, user)) {
        DESYNCHRONIZE(cache_sync);
        return 1; //we ignore it - but it's not a parse error
    }
    event_nick(user, argv[0]);
    renameUser(user, argv[0]);
    DESYNCHRONIZE(cache_sync);
    return 1;
}

static IRC_CMD(raw_ping) {
    if(argc == 0) return 0;
    putsock(client, "PONG :%s", argv[0]);
    return 1;
}

static IRC_CMD(raw_354) {
    recv_whohandler_354(client, argv, argc);
    return 1;
}

static IRC_CMD(raw_315) {
    recv_whohandler_315(client, argv, argc);
    return 1;
}

static IRC_CMD(raw_324) { //MODE LIST
    //Watchcat #pktest +stnzN
    if(from == NULL || argc < 3) return 0;
    struct ChanNode *chan = getChanByName(argv[1]);
    if(chan == NULL) return 0;
    parseModes(chan->modes, argv[2], argv+3, argc-3);
    return 1;
}

static IRC_CMD(raw_invite) {
    if(from == NULL || argc < 2) return 0;
    struct UserNode *user = getUserByMask(from);
    if(user == NULL) {
        user = createTempUserMask(from);
		if(!user) return 0;
        user->flags |= USERFLAG_ISTMPUSER;
    }
    event_invite(client, user, argv[1]);
    return 1;
}

static IRC_CMD(raw_mode) {
    if(from == NULL || argc < 2) return 0;
    SYNCHRONIZE(cache_sync);
    struct UserNode *user = getUserByMask(from);
    if(user == NULL) {
        user = createTempUserMask(from);
		if(!user) {
            DESYNCHRONIZE(cache_sync);
            return 0;
        }
        user->flags |= USERFLAG_ISTMPUSER;
    }
    if(argv[0][0] == '#') {
        //ChannelMode
        struct ChanNode *chan = getChanByName(argv[0]);
        if(!chan) {
            DESYNCHRONIZE(cache_sync);
            return 0;
        }
        if(chan->chanbot != client->user) {
            DESYNCHRONIZE(cache_sync);
            return 1;
        }
        parseModes(chan->modes, argv[1], argv+2, argc-2);
        event_mode(user, chan, argv[1], argv+2, argc-2);
    } else {
        //UserMode
        if(stricmp(client->user->nick, argv[0])) {
            DESYNCHRONIZE(cache_sync);
            return 0;
        }
        parseUserModes(client->user, argv[1]);
    }
    DESYNCHRONIZE(cache_sync);
    return 1;
}

static IRC_CMD(raw_367) {
    //Watchcat #pktest pk911!*@* TestBot!~bot@pktest.user.WebGamesNet 1315863279
    struct ChanNode *chan = getChanByName(argv[1]);
    if(!chan) return 0;
    struct BanNode *ban;
    while((ban = getMatchingChannelBan(chan, argv[2]))) {
        removeChannelBan(ban);
    }
    addChannelBan(chan, argv[2]);
    return 1;
}

static IRC_CMD(raw_251) {
    if(argc < 2) return 0;
    char *total_user_str = argv[1];
    char total_visible[20], total_invisible[20];
    int i = 0, total_visible_pos = 0, total_invisible_pos = 0;
    while(*total_user_str) {
        if(*total_user_str == ' ') {
            i++;
        } else if(i == 2) {
            if(total_visible_pos < 20)
                total_visible[total_visible_pos++] = *total_user_str;
        } else if(i == 5) {
            if(total_invisible_pos < 20)
                total_invisible[total_invisible_pos++] = *total_user_str;
        }
        total_user_str++;
    }
    total_visible[total_visible_pos] = '\0';
    total_invisible[total_invisible_pos] = '\0';
    statistics_network_users = atoi(total_visible) + atoi(total_invisible);
    return 1;
}

static IRC_CMD(raw_254) {
    if(argc < 3) return 0;
    statistics_network_channels = atoi(argv[1]);
    statistics_update();
    return 1;
}

static IRC_CMD(raw_332) {
    //Skynet #neonserv :topic
    struct ChanNode *chan = getChanByName(argv[1]);
    if(!chan) return 0;
    strcpy(chan->topic, argv[2]);
    return 1;
}

struct ClientRenamePartedChannel {
    char channel[CHANNELLEN+1];
    struct ClientRenamePartedChannel *next;
};

static IRC_CMD(raw_437) { //can NOT change nick
    struct ClientRenamePartedChannel *partedchan = malloc(sizeof(*partedchan));
    strcpy(partedchan->channel, argv[1]);
    if((client->flags & SOCKET_FLAG_CHANGENICK))
        partedchan->next = client->changenick_channels;
    else
        partedchan->next = NULL;
    client->changenick_channels = partedchan;
    client->flags |= SOCKET_FLAG_CHANGENICK;
    putsock(client, "PART %s", argv[1]);
    putsock(client, "NICK %s", client->nick);
    return 1;
}

static void client_renamed(struct ClientSocket *client) {
    if((client->flags & SOCKET_FLAG_CHANGENICK)) {
        struct ClientRenamePartedChannel *partedchan, *nextchan;
        for(partedchan = client->changenick_channels; partedchan; partedchan = nextchan) {
            nextchan = partedchan->next;
            putsock(client, "JOIN %s", partedchan->channel);
            free(partedchan);
        }
        client->flags &= ~SOCKET_FLAG_CHANGENICK;
    }
}

static void raw_005_network(struct ClientSocket *client, char *value) {
    if(!value) return;
    //check all other networknames
    //if they are NOT simular to value throw a warning
    SYNCHRONIZE(cache_sync); //all bots connect to the same time so there is a higher chance that this code is running on multiple threads at the same time
    if(client->network_name)
        free(client->network_name);
    client->network_name = strdup(value);
    struct ClientSocket *bot;
    for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
        if(bot == client) continue;
        if(!bot->network_name) continue;
        if(stricmp(bot->network_name, value)) {
            putlog(LOGLEVEL_ERROR, "WARNING: Network name '%s' (%s) differs from '%s' (%s)! Connecting to multiple IRC-Networks with one instance is NOT supported!\n", client->network_name, client->nick, bot->network_name, bot->nick);
            break;
        }
    }
    DESYNCHRONIZE(cache_sync);
}

static IRC_CMD(raw_005) {
    char *ptr1 = merge_argv(argv, 1, argc);
    char *ptr2, *name, *value;
    do {
        ptr2 = strchr(ptr1, ' ');
        if(ptr2)
            *ptr2 = '\0';
        name = ptr1;
        if((value = strchr(ptr1, '='))) {
            *value = '\0';
            value++;
        }
        if(!stricmp(name, "NETWORK")) raw_005_network(client, value);
        if(ptr2)
            ptr1 = ptr2 + 1;
    } while(ptr2);
    return 1;
}

static IRC_CMD(raw_nojoin) {
    if(from == NULL || argc < 3) return 0;
    struct ChanNode *chan = getChanByName(argv[1]);
    if(chan == NULL) return 0;
    if(client->flags & SOCKET_FLAG_REQUEST_INVITE)
        requestInvite(client->user, chan);
    return 1;
}

void init_parser() {
    //all the raws we receive...
    register_irc_function("437", raw_437);
    register_irc_function("002", raw_002);
    register_irc_function("005", raw_005);
    register_irc_function("251", raw_251);
    register_irc_function("254", raw_254);
    register_irc_function("324", raw_324);
    register_irc_function("332", raw_332);
    register_irc_function("367", raw_367);
    register_irc_function("471", raw_nojoin);
    register_irc_function("473", raw_nojoin);
    register_irc_function("474", raw_nojoin);
    register_irc_function("475", raw_nojoin);
    register_irc_function("INVITE", raw_invite);
    register_irc_function("NOTICE", raw_notice);
    register_irc_function("TOPIC", raw_topic);
    register_irc_function("KICK", raw_kick);
    register_irc_function("PART", raw_part);
    register_irc_function("QUIT", raw_quit);
    register_irc_function("JOIN", raw_join);
    register_irc_function("MODE", raw_mode);
    register_irc_function("NICK", raw_nick);
    register_irc_function("354", raw_354);
    register_irc_function("315", raw_315);
    register_irc_function("PING", raw_ping);
    register_irc_function("PRIVMSG", raw_privmsg);
}

void free_parser() {
    struct irc_cmd *cmd, *next;
    for(cmd = irc_commands; cmd; cmd = next) {
        next = cmd->next;
        free(cmd);
    }
}

void reply(struct ClientSocket *client, struct UserNode *user, const char *text, ...) {
    const char *reply_format = get_language_string(user, text);
    if(reply_format == NULL)
        reply_format = text;
    loadUserSettings(user);
    char formatBuf[MAXLEN];
    sprintf(formatBuf, "%s %s :%s", ((user->flags & USERFLAG_REPLY_PRIVMSG) ? "PRIVMSG" : "NOTICE"), user->nick, reply_format);
    va_list arg_list;
    char sendBuf[MAXLEN];
    int pos;
    if (!(client->flags & SOCKET_FLAG_CONNECTED)) return;
    sendBuf[0] = '\0';
    va_start(arg_list, text);
    pos = vsnprintf(sendBuf, MAXLEN - 2, formatBuf, arg_list);
    va_end(arg_list);
    if (pos < 0 || pos > (MAXLEN - 2)) pos = MAXLEN - 2;
    sendBuf[pos] = '\n';
    sendBuf[pos+1] = '\0';
    write_socket(client, sendBuf, pos+1);
}

char* merge_argv(char **argv, int start, int end) {
    return merge_argv_char(argv, start, end, ' ');
}

char* merge_argv_char(char **argv, int start, int end, char seperator) {
    int i;
    char *p = NULL;
    for(i = start; i < end; i++) {
        p = argv[i];
        while(*p) p++;
        if(i < end-1) {
            while(p != argv[i+1]) {
                *p++ = seperator;
            }
        } else
            *p = seperator;
    }
    if(p) *p = '\0';
    return argv[start];
}
