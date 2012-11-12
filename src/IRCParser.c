/* IRCParser.c - NeonServ v5.6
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
#include "timeq.h"
#include "ConfigParser.h"
#include "statistics.h"
#include "log.h"

struct irc_cmd *irc_commands = NULL;
//static struct UserNode *registering_users = NULL;
int statistics_privmsg = 0;
int statistics_network_users = 0;
int statistics_network_channels = 0;

static void register_irc_function(char *command, irc_cmd_t *func);
static void parse_raw(struct ClientSocket *client, char *from, char *cmd, char **argv, int argc);

struct OplessRejoinUserbot {
    char *nick;
    char *auth;
};

struct OplessRejoinBot {
    unsigned char is_client;
    union {
        struct ClientSocket *client;
        struct OplessRejoinUserbot *userbot;
    } bot;
    struct OplessRejoinBot *next;
};

void parse_line(struct ClientSocket *client, char *line) {
    int argc = 0;
    char *argv[MAXNUMPARAMS];
    #ifdef HAVE_THREADS
    printf_log("main", LOG_IRCRAW, "[%d recv %lu] %s\n", getCurrentThreadID(), (unsigned long) strlen(line), line);
    #else
    printf_log("main", LOG_IRCRAW, "[recv %lu] %s\n", (unsigned long) strlen(line), line);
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
        printf_log("main", LOG_ERROR, "%s:%d malloc() failed", __FILE__, __LINE__);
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
        printf_log("main", LOG_WARNING | LOG_IRCRAW, "PARSE ERROR: %s %s %s\n", (from ? from : "*"), cmd, merge_argv(argv, 0, argc));
    }
}

static void increase_viscount_butone(struct ChanNode *chan, struct ChanUser *ignore) {
    struct ChanUser *chanuser;
    
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
        if(chanuser == ignore)
            continue;
        chanuser->visCount++;
    }
}

static void decrease_viscount_butone(struct ChanNode *chan, struct ChanUser *ignore) {
    struct ChanUser *chanuser, *next_chanuser;
    
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = next_chanuser) {
        next_chanuser = getChannelUsers(chan, chanuser);
        if(chanuser == ignore)
            continue;
        chanuser->visCount--;
        if(chanuser->visCount <= 0)
            delChanUser(chanuser, 1);
    }
}

static USERLIST_CALLBACK(got_channel_userlist) {
    struct ChanUser *chanuser = data;
    
    increase_viscount_butone(chanuser->chan, chanuser);
    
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

static int check_userbot_rejoin(struct UserNode *user) {
    if(!(user->flags & USERFLAG_ISAUTHED)) return 0;
    char tmp[MAXLEN];
    sprintf(tmp, "General.UserBots.%s.enabled", user->auth);
    if(!get_int_field(tmp))
        return 0;
    sprintf(tmp, "General.UserBots.%s.nicks", user->auth);
    char *nicks = get_string_field(tmp);
    if(nicks) {
        char *cnick = nicks;
        int matching_nick = 0;
        do {
            nicks = strchr(cnick, ',');
            if(nicks) 
                *nicks = '\0';
            if(!match(cnick, user->nick))
                matching_nick = 1;
            if(nicks) {
                *nicks = ',';
                nicks++;
            }
        } while((cnick = nicks) && !matching_nick);
        if(!matching_nick)
            return 0;
    }
    sprintf(tmp, "General.UserBots.%s.opless_part", user->auth);
    if(!get_string_field(tmp))
        return 0;
    return 1;
}

static void free_rejoin_clients(struct ChanNode *chan, int rejoin) {
    struct OplessRejoinBot *rejoin_bot, *next_rejoin_bot;
    char tmp[MAXLEN];
    int sourceid;
    struct ClientSocket *bot;
    for(rejoin_bot = chan->rejoin_bots; rejoin_bot; rejoin_bot = next_rejoin_bot) {
        next_rejoin_bot = rejoin_bot->next;
        if(rejoin) {
            if(rejoin_bot->is_client) {
                putsock(rejoin_bot->bot.client, "JOIN %s", chan->name);
            } else {
                sprintf(tmp, "General.UserBots.%s.sourcebot", rejoin_bot->bot.userbot->auth);
                if(get_string_field(tmp)) {
                    sourceid = resolve_botalias(get_string_field(tmp));
                    if(sourceid == -1)
                        sourceid = 0;
                } else 
                    sourceid = 0;
                bot = getChannelBot(NULL, sourceid);
                if(!bot)
                    bot = getChannelBot(NULL, 0);
                sprintf(tmp, "General.UserBots.%s.opless_join", rejoin_bot->bot.userbot->auth);
                if(get_string_field(tmp))
                    putsock(bot, get_string_field(tmp), rejoin_bot->bot.userbot->nick, chan->name);
            }
        }
        if(!rejoin_bot->is_client) {
            free(rejoin_bot->bot.userbot->nick);
            free(rejoin_bot->bot.userbot->auth);
            free(rejoin_bot->bot.userbot);
        }
        free(rejoin_bot);
    }
    if(chan->rejoin_timeout)
        timeq_del(chan->rejoin_timeout);
}

static TIMEQ_CALLBACK(full_rejoin_timeout) {
    struct ChanNode *chan = data;
    chan->rejoin_timeout = NULL;
    free_rejoin_clients(chan, 1);
    chan->flags &= ~CHANFLAG_REJOINING;
}

static void check_full_rejoin(struct ChanNode *chan) {
    struct ChanUser *chanuser;
    char do_rejoin = 1;
    int botcount = 0;
    int userbots = 0;
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
        if((chanuser->flags & CHANUSERFLAG_OPPED) || !(isBot(chanuser->user) || check_userbot_rejoin(chanuser->user))) {
            do_rejoin = 0;
            break;
        }
        botcount++;
        if(!isBot(chanuser->user))
            userbots++;
    }
    if(do_rejoin) {
        struct OplessRejoinBot *rejoin_bot;
        struct ClientSocket *bot, *chanbot = NULL;
        chan->rejoin_bots = NULL;
        for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
            if(!isUserOnChan(bot->user, chan))
                continue;
            if(!chanbot && ((bot->flags & SOCKET_FLAG_PREFERRED) || !getBots(SOCKET_FLAG_READY, bot)))
                chanbot = bot;
            else {
                rejoin_bot = malloc(sizeof(*rejoin_bot));
                rejoin_bot->is_client = 1;
                rejoin_bot->bot.client = bot;
                rejoin_bot->next = chan->rejoin_bots;
                chan->rejoin_bots = rejoin_bot;
                putsock(bot, "PART %s :rejoining", chan->name);
            }
        }
        if(userbots) {
            char tmp[MAXLEN];
            int sourceid;
            for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
                if(check_userbot_rejoin(chanuser->user)) {
                    rejoin_bot = malloc(sizeof(*rejoin_bot));
                    rejoin_bot->is_client = 0;
                    rejoin_bot->bot.userbot = malloc(sizeof(struct OplessRejoinUserbot));
                    rejoin_bot->bot.userbot->nick = strdup(chanuser->user->nick);
                    rejoin_bot->bot.userbot->auth = strdup(chanuser->user->auth);
                    rejoin_bot->next = chan->rejoin_bots;
                    chan->rejoin_bots = rejoin_bot;
                    sprintf(tmp, "General.UserBots.%s.sourcebot", chanuser->user->auth);
                    if(get_string_field(tmp)) {
                        sourceid = resolve_botalias(get_string_field(tmp));
                        if(sourceid == -1)
                            sourceid = 0;
                    } else 
                        sourceid = 0;
                    bot = getChannelBot(NULL, sourceid);
                    if(!bot)
                        bot = getChannelBot(NULL, 0);
                    sprintf(tmp, "General.UserBots.%s.opless_part", chanuser->user->auth);
                    putsock(bot, get_string_field(tmp), chanuser->user->nick, chan->name);
                }
            }
        }
        
        if(botcount == 1) {
            //we're alone
            free(chan->rejoin_bots);
            putsock(chanbot, "PART %s :magic hop", chan->name);
            putsock(chanbot, "JOIN %s", chan->name);
        } else {
            chan->flags |= CHANFLAG_REJOINING;
            chan->rejoin_timeout = timeq_add(10, 0, full_rejoin_timeout, chan);
        }
    }
}

static IRC_CMD(raw_join) {
    if(from == NULL || argc < 1) return 0;
    SYNCHRONIZE(cache_sync);
    struct UserNode *user = getUserByMask(from);
    struct ChanNode *chan = getChanByName(argv[0]);
    struct ChanUser *chanuser;
    if(!chan && (!user || !(user->flags & USERFLAG_ISBOT))) {
        //parse error if the channel is not known, yet and it's not a bot joining
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    if(user == NULL)
        user = addUserMask(from);
    if(chan == NULL) {
        //new channel
        chan = addChannel(argv[0]);
        chanuser = addChanUser(chan, user);
        chanuser->visCount = 1;
        chan->botcount = 1;
        get_userlist_with_invisible(chan, 0, got_channel_userlist, chanuser);
        putsock(client, "MODE %s", chan->name);
        putsock(client, "MODE %s +b", chan->name);
    } else if((user->flags & USERFLAG_WAS_REGISTERING)) {
        //user rejoined after registering (should still be present in the channel)
        if(!(chanuser = getChanUser(user, chan)))
            chanuser = addChanUser(chan, user);
        chanuser->visCount++;
        
        event_registered(user, from);
        user->flags &= ~USERFLAG_WAS_REGISTERING;
        if(user->last_who > REWHO_TIMEOUT)
            user->last_who -= REWHO_TIMEOUT;
        
        event_join(chanuser);
    } else if(!(chan->flags & CHANFLAG_RECEIVED_USERLIST)) {
        if(client->user != user) { //bots are allowed to add themselves
            DESYNCHRONIZE(cache_sync);
            return 1; //ignore join
        }
        
        if(!(chanuser = getChanUser(user, chan))) {
            chanuser = addChanUser(chan, user);
        }
        chanuser->visCount++;
        chan->botcount++;
        
        if(isModeSet(chan->modes, 'D')) //if the bot joins a channel it could also be invisible
            chanuser->flags |= CHANUSERFLAG_INVISIBLE;
        
        get_userlist_with_invisible(chan, 0, got_channel_userlist, chanuser);
    } else if(!isUserOnChan(user, chan)) {
        //join user to an existing channel
        chanuser = addChanUser(chan, user);
        chanuser->visCount = 1;
        if(isBot(user) && client->user == user) {
            if(isModeSet(chan->modes, 'D')) //if the bot joins a channel it could also be invisible
                chanuser->flags |= CHANUSERFLAG_INVISIBLE;
            increase_viscount_butone(chan, chanuser);
            chan->botcount++;
        }
        
        event_join(chanuser);
        
        if(!(user->flags & USERFLAG_ISBOT) && (chan->flags & CHANFLAG_REJOINING)) {
            //ABORT AUTOMATIC REJOIN (security break)
            free_rejoin_clients(chan, 1);
            chan->flags &= ~CHANFLAG_REJOINING;
        }
    } else { 
        //user is already in the channel
        chanuser = getChanUser(user, chan);
        chanuser->visCount++;
        
        if(isBot(user) && client->user == user) {
            increase_viscount_butone(chan, chanuser);
            chan->botcount++;
        }
        
        if(chanuser->visCount > chan->botcount) {
            printf_log("main", LOG_WARNING, "visCount (%d) bigger than botcount (%d) on channel %s (user %s).", chanuser->visCount, chan->botcount, chan->name, user->nick);
            chanuser->visCount = chan->botcount;
        }
        
        //if multiple bots see the user, it can't be invisible
        chanuser->flags &= ~CHANUSERFLAG_INVISIBLE;
    }
    DESYNCHRONIZE(cache_sync);
    return 1;
}

static IRC_CMD(raw_part) {
    if(from == NULL || argc < 1) return 0;
    SYNCHRONIZE(cache_sync);
    struct UserNode *user = getUserByMask(from);
    struct ChanNode *chan = getChanByName(argv[0]);
    struct ChanUser *chanuser;
    if(user == NULL || chan == NULL || !(chanuser = getChanUser(user, chan))) {
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    if(isBot(user) && user == client->user) {
        decrease_viscount_butone(chan, chanuser);
        chan->botcount--;
    }
    if(chanuser->flags & CHANUSERFLAG_PARTING)
        chanuser->old_visCount--;
    chanuser->visCount--;
    if(chanuser->visCount == 0) {
        delChanUser(chanuser, 0); //not free, yet!
        event_part(chanuser, 0, (argc > 1 ? argv[1] : NULL));
        freeChanUser(chanuser);
    } else if(!(chanuser->flags & CHANUSERFLAG_PARTING)) {
        chanuser->flags |= CHANUSERFLAG_PARTING;
        chanuser->old_visCount = chanuser->visCount;
    } else if(chanuser->old_visCount == 0) {
        int visCount = chanuser->visCount;
        delChanUser(chanuser, 0); //not free, yet!
        event_part(chanuser, 0, (argc > 1 ? argv[1] : NULL));
        freeChanUser(chanuser);
        chanuser = addChanUser(chan, user);
        chanuser->visCount = visCount;
        event_join(chanuser);
    }
    
    //check if channel is still present
    int keep_channel = 1;
    if(chan->usercount == 0) {
        if((chan->flags & CHANFLAG_REJOINING)) {
            free_rejoin_clients(chan, 1);
            chan->flags &= ~CHANFLAG_REJOINING;
        }
        delChannel(chan, 1);
        keep_channel = 0;
    } else if(isBot(user)) //bot parted - check if theres another bot in the channel
        keep_channel = checkChannelVisibility(chan);
    
    // free user if he/she is in no other channel
    if(user->channel == NULL && !(user->flags & USERFLAG_ISBOT))
        delUser(user, 1);

    if(keep_channel && (chan->flags & CHANFLAG_RECEIVED_USERLIST) && !(chan->flags & CHANFLAG_REJOINING))
        check_full_rejoin(chan);
    else if(keep_channel && (chan->flags & CHANFLAG_REJOINING) && chan->usercount == 1) {
        //bot is alone... rejoin!
        struct ClientSocket *bot;
        //find the last bot in the channel
        for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
            if(isUserOnChan(bot->user, chan)) {
                putsock(bot, "PART %s :magic hop", chan->name);
                putsock(bot, "JOIN %s", chan->name);
            }
        }
    }
    DESYNCHRONIZE(cache_sync);
    return 1;
}

static IRC_CMD(raw_kick) {
    if(from == NULL || argc < 3) return 0;
    SYNCHRONIZE(cache_sync);
    struct UserNode *user = getUserByMask(from);
    struct UserNode *target = getUserByNick(argv[1]);
    struct ChanNode *chan = getChanByName(argv[0]);
    struct ChanUser *chanuser;
    if(chan == NULL || target == NULL || !(chanuser = getChanUser(target, chan))) {
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    if(isBot(target) && target == client->user) {
        decrease_viscount_butone(chan, chanuser);
        chan->botcount--;
    }
    chanuser->visCount--;
    if(chanuser->visCount == 0) {
        delChanUser(chanuser, 0); //not free, yet!
        if(user)
            event_kick(user, chanuser, argv[2]);
        freeChanUser(chanuser);
    }
    
    //check if channel is still present
    int keep_channel = 1;
    if(chan->usercount == 0) {
        if((chan->flags & CHANFLAG_REJOINING)) {
            free_rejoin_clients(chan, 1);
            chan->flags &= ~CHANFLAG_REJOINING;
        }
        delChannel(chan, 1);
        keep_channel = 0;
    } else if(isBot(target)) //bot parted - check if theres another bot in the channel
        keep_channel = checkChannelVisibility(chan);
    
    // free user if he/she is in no other channel
    if(target->channel == NULL && !(target->flags & USERFLAG_ISBOT))
        delUser(target, 1);

    if(keep_channel && (chan->flags & CHANFLAG_RECEIVED_USERLIST) && !(chan->flags & CHANFLAG_REJOINING))
        check_full_rejoin(chan);
    else if(keep_channel && (chan->flags & CHANFLAG_REJOINING) && chan->usercount == 1) {
        //bot is alone... rejoin!
        struct ClientSocket *bot;
        //find the last bot in the channel
        for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
            if(isUserOnChan(bot->user, chan)) {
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
    
    if(client->user == user) {
        DESYNCHRONIZE(cache_sync);
        return 0;
    }
    
    //check if user is just registering
    if(!stricmp(argv[0], "Registered"))
        user->flags |= USERFLAG_WAS_REGISTERING;
    
    //decrease visCount counter
    struct ChanUser *chanuser, *next_chanuser;
    for(chanuser = getUserChannels(user, NULL); chanuser; chanuser = next_chanuser) {
        next_chanuser = getUserChannels(user, chanuser);
        //decrease visCount counter only if client is in the channel
        if(isUserOnChan(client->user, chanuser->chan)) {
            chanuser->visCount--;
            if(chanuser->visCount <= 0 && !(user->flags & USERFLAG_WAS_REGISTERING)) {
                delChanUser(chanuser, 0); //not free, yet!
                event_part(chanuser, 1, argv[0]);
                if((chanuser->chan->flags & CHANFLAG_RECEIVED_USERLIST) && !(chanuser->chan->flags & CHANFLAG_REJOINING))
                    check_full_rejoin(chanuser->chan);
                freeChanUser(chanuser);
            }
        }
    }
    
    if(user->channel == NULL) {
        if(isBot(user)) {
            //ASSERT
            return 0;
        }
        if((user->flags & USERFLAG_WAS_REGISTERING)) {
            //TODO: set a timeout or sth like that?
        } else
            delUser(user, 1);
    }
    
    DESYNCHRONIZE(cache_sync);
    return 1;
}

void bot_disconnect(struct ClientSocket *client) {
    struct UserNode *user = client->user;
    if(user) {
        //just remove the bot mark from the user and handle a normal quit :)
        user->flags &= ~USERFLAG_ISBOT;
        client->user = NULL;
        client->flags &= ~SOCKET_FLAG_READY;
        
        //decrease visCount counter
        struct ChanUser *chanuser, *next_chanuser;
        for(chanuser = getUserChannels(user, NULL); chanuser; chanuser = next_chanuser) {
            next_chanuser = getUserChannels(user, chanuser);
            decrease_viscount_butone(chanuser->chan, chanuser);
            chanuser->chan->botcount--;
            chanuser->visCount--;
            if(chanuser->visCount <= 0) {
                delChanUser(chanuser, 0); //not free, yet!
                event_part(chanuser, 1, "QUIT");
                if(chanuser->chan->flags & CHANFLAG_RECEIVED_USERLIST)
                    checkChannelVisibility(chanuser->chan);
                freeChanUser(chanuser);
            }
        }
        
        if(user->channel == NULL)
            delUser(user, 1);
    }
}

static struct ClientSocket *get_first_prefered_bot_in_channel(struct ChanNode *chan) {
    struct ClientSocket *bot, *chanbot = NULL;
    for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
        if(!isUserOnChan(bot->user, chan))
            continue;
        if(bot->flags & SOCKET_FLAG_PREFERRED)
            return bot;
        chanbot = bot;
    }
    return chanbot;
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
    if(client != get_first_prefered_bot_in_channel(chan)) {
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
    struct UserNode *user = getUserByMask(from);
    if(user == NULL) {
        if(stricmplen(from, "***!", 4) == 0) return 1; /* ZNC Playback */
        user = createTempUserMask(from);
		if(!user) return 0;
        user->flags |= USERFLAG_ISTMPUSER;
    }
    if(argv[0][0] == '#') { //Channel message
        struct ChanNode *chan = getChanByName(argv[0]);
        if(chan && client == get_first_prefered_bot_in_channel(chan)) {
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
    if(from == NULL && argc && !stricmp(argv[0], "AUTH")) return 1; //NOTICE AUTH is NOT a parse error ;)
    if(from == NULL || argc < 2) return 0;
    struct UserNode *user = getUserByMask(from);
    if(user == NULL) {
        user = createTempUserMask(from);
		if(!user) return 0;
        user->flags |= USERFLAG_ISTMPUSER;
    }
    if(argv[0][0] == '#') { //Channel notice
        struct ChanNode *chan = getChanByName(argv[0]);
        if(chan && client == get_first_prefered_bot_in_channel(chan))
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
        return 1; //maybe already renamed - no parse error
    }
    if(isBot(user)) {
        if(client->user != user) {
            DESYNCHRONIZE(cache_sync);
            return 1;
        }
        client_renamed(client);
    }
    else if(!strcmp(user->nick, argv[0])) {
        DESYNCHRONIZE(cache_sync);
        return 1; //user has already this nick (case sensitive)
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
        if(client != get_first_prefered_bot_in_channel(chan)) {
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
            printf_log("main", LOG_ERROR, "WARNING: Network name '%s' (%s) differs from '%s' (%s)! Connecting to multiple IRC-Networks with one instance is NOT supported!\n", client->network_name, client->nick, bot->network_name, bot->nick);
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
