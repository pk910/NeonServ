/* WHOHandler.c - NeonServ v5.3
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

#include "WHOHandler.h"
#include "ChanNode.h"
#include "UserNode.h"
#include "ChanUser.h"
#include "ModeNode.h"
#include "ClientSocket.h"
#include "IPNode.h"

#define WHOQUEUETYPE_ISONQUEUE 0x01
#define WHOQUEUETYPE_USERLIST  0x02
#define WHOQUEUETYPE_USERAUTH  0x04
#define WHOQUEUETYPE_CHECKTYPE 0x07
#define WHOQUEUETYPE_FOUND     0x08

#define MAXCALLBACKS 3

struct WHOQueueEntry {
    char type;
    int whoid;
    struct ChanNode *chan;
    struct UserNode *user;
    struct WHOQueueEntry *next;
    void *callback[MAXCALLBACKS];
    void *data[MAXCALLBACKS];
    #ifdef HAVE_THREADS
    unsigned long lock_tid;
    pthread_mutex_t lock_mutex;
    int lock_count;
    #endif
};

static int checkWHOID(struct ClientSocket *client, int whoid) {
    struct WHOQueueEntry *entry;
    for(entry = client->whoqueue_first; entry; entry = entry->next) {
        if(entry->whoid == whoid)
            return 1;
    }
    return 0;
}

static struct WHOQueueEntry* addWHOQueueEntry(struct ClientSocket *client) {
    SYNCHRONIZE(whohandler_sync);
    int whoid = 0;
    do {
        whoid++;
    } while(checkWHOID(client, whoid) && whoid < 1000);
    if(whoid == 1000) {
        DESYNCHRONIZE(whohandler_sync);
        return NULL;
    }
    struct WHOQueueEntry *entry = malloc(sizeof(*entry));
    if (!entry)
    {
        perror("malloc() failed");
        DESYNCHRONIZE(whohandler_sync);
        return NULL;
    }
    entry->next = NULL;
    entry->whoid = whoid;
    #ifdef HAVE_THREADS
    entry->lock_tid = 0;
    THREAD_MUTEX_INIT(entry->lock_mutex);
    entry->lock_count = 0;
    #endif
    if(client->whoqueue_last) {
        client->whoqueue_last->next = entry;
    } else {
        client->whoqueue_first = entry;
    }
    client->whoqueue_last = entry;
    DESYNCHRONIZE(whohandler_sync);
    return entry;
}

static struct WHOQueueEntry* getNextWHOQueueEntry(struct ClientSocket *client, int whoid, int freeEntry) {
    if(!client->whoqueue_first) return NULL;
    SYNCHRONIZE(whohandler_sync);
    struct WHOQueueEntry *entry;
    for(entry = client->whoqueue_first; entry; entry = entry->next) {
        if(entry->whoid == whoid)
            break;
    }
    if(!entry) {
        DESYNCHRONIZE(whohandler_sync);
        return NULL;
    }
    if(freeEntry) {
        client->whoqueue_first = entry->next;
        if(entry == client->whoqueue_last) {
            client->whoqueue_last = NULL;
        }
        #ifdef HAVE_THREADS
        entry->lock_tid = -1;
        if(entry->lock_count) {
            int i;
            for(i = 0; i < entry->lock_count; i++) {
                DESYNCHRONIZE(entry->lock_mutex); //unlock ALL
            }
        }
        #endif
    }
    DESYNCHRONIZE(whohandler_sync);
    return entry;
}

void clear_whoqueue(struct ClientSocket *client) {
    if(!client->whoqueue_first) return;
    SYNCHRONIZE(whohandler_sync);
    struct WHOQueueEntry *entry, *next;
    for(entry = client->whoqueue_first; entry; entry = next) {
        next = entry->next;
        #ifdef HAVE_THREADS
        entry->lock_tid = -1;
        if(entry->lock_count) {
            int i;
            for(i = 0; i < entry->lock_count; i++) {
                DESYNCHRONIZE(entry->lock_mutex); //unlock ALL
            }
        }
        #endif
        free(entry);
    }
    client->whoqueue_last = NULL;
    client->whoqueue_first = NULL;
    DESYNCHRONIZE(whohandler_sync);
}

#if HAVE_THREADS
void whohandler_end_of_recv(struct ClientSocket *client) {
    SYNCHRONIZE(whohandler_sync);
    unsigned long tid = syscall(SYS_gettid);
    struct WHOQueueEntry *entry;
    for(entry = client->whoqueue_first; entry; entry = entry->next) {
        if(entry->lock_tid == tid) {
            entry->lock_tid = 0;
            DESYNCHRONIZE(entry->lock_mutex);
        }
    }
    DESYNCHRONIZE(whohandler_sync);
}
#endif

void get_userlist(struct ChanNode *chan, userlist_callback_t callback, void *data) {
    struct ClientSocket *bot;
    for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
        if(isUserOnChan(bot->user, chan))
            break;
    }
    if(bot == NULL) return;
    //check if we really need to who the channel
    int do_who = (!(chan->flags & CHANFLAG_RECEIVED_USERLIST));
    if(!do_who) {
        struct ChanUser *chanuser;
        for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
            if(!(chanuser->user->flags & (USERFLAG_ISAUTHED | USERFLAG_ISIRCOP | USERFLAG_ISBOT)) && (time(0) - chanuser->user->last_who) > REWHO_TIMEOUT) {
                do_who = 1;
                break;
            }
        }
    }
    if(do_who) {
        struct WHOQueueEntry* entry = addWHOQueueEntry(bot);
        entry->type = WHOQUEUETYPE_ISONQUEUE | WHOQUEUETYPE_USERLIST;
        entry->chan = chan;
        entry->callback[0] = callback;
        int i;
        for(i = 1; i < MAXCALLBACKS; i++)
            entry->callback[i] = NULL;
        entry->data[0] = data;
        for(i = 1; i < MAXCALLBACKS; i++)
            entry->data[i] = NULL;
        putsock(bot, "WHO %s,%d %%tuihnaf,%d", chan->name, entry->whoid, entry->whoid);
    } else
        callback(bot, chan, data);
}

void _get_userlist_with_invisible(struct ChanNode *chan, userlist_callback_t callback, void *data, int force) {
    struct ClientSocket *bot;
    for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
        if(isUserOnChan(bot->user, chan))
            break;
    }
    if(bot == NULL) return;
    //check if we really need to who the channel
    //invisible users can only be present if chanmode +D or +d is set!
    int do_who = (!(chan->flags & CHANFLAG_RECEIVED_USERLIST))  || (isModeSet(chan->modes, 'd') || isModeSet(chan->modes, 'D'));
    if(!do_who && force) {
        struct ChanUser *chanuser;
        for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
            if(!(chanuser->user->flags & (USERFLAG_ISAUTHED | USERFLAG_ISIRCOP | USERFLAG_ISBOT)) && (time(0) - chanuser->user->last_who) > REWHO_TIMEOUT) {
                do_who = 1;
                break;
            }
        }
    }
    if(do_who) {
        struct WHOQueueEntry* entry = addWHOQueueEntry(bot);
        entry->type = WHOQUEUETYPE_ISONQUEUE | WHOQUEUETYPE_USERLIST;
        entry->chan = chan;
        entry->callback[0] = callback;
        int i;
        for(i = 1; i < MAXCALLBACKS; i++)
            entry->callback[i] = NULL;
        entry->data[0] = data;
        for(i = 1; i < MAXCALLBACKS; i++)
            entry->data[i] = NULL;
        putsock(bot, "WHO %s,%d d%%tuihnaf,%d", chan->name, entry->whoid, entry->whoid);
    } else
        callback(bot, chan, data);
}

void get_userauth(struct UserNode *user, userauth_callback_t callback, void *data) {
    //check if we have already an active WHO for this user
    struct ClientSocket *bot, *whobot = NULL;
    struct WHOQueueEntry *entry;
    for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
        for(entry = bot->whoqueue_first; entry; entry = entry->next) {
            if((entry->type & WHOQUEUETYPE_USERAUTH) && entry->user == user) {
                int i = 0;
                for(i = 1; i < MAXCALLBACKS; i++) {
                    if(!entry->callback[i]) {
                        entry->callback[i] = callback;
                        entry->data[i] = data;
                        return;
                    }
                }
            }
        }
        if(bot->flags & SOCKET_FLAG_PREFERRED)
            whobot = bot;
    }
    bot = whobot;
    if(bot == NULL) bot = getBots(SOCKET_FLAG_READY, NULL);
    //check if we really need to who the user
    if(!is_valid_nick(user->nick)) {
        callback(bot, user->nick, NULL, data);
        return;
    }
    if((user->flags & (USERFLAG_ISAUTHED | USERFLAG_ISIRCOP | USERFLAG_ISBOT | USERFLAG_ISSERVER)) || (time(0) - user->last_who) <= REWHO_TIMEOUT) {
        callback(bot, user->nick, user, data);
        return;
    }
    entry = addWHOQueueEntry(bot);
    entry->type = WHOQUEUETYPE_ISONQUEUE | WHOQUEUETYPE_USERAUTH;
    entry->user = user;
    user->flags |= USERFLAG_IS_ON_WHO_QUEUE;
    entry->callback[0] = callback;
    int i;
    for(i = 1; i < MAXCALLBACKS; i++)
        entry->callback[i] = NULL;
    entry->data[0] = data;
    for(i = 1; i < MAXCALLBACKS; i++)
            entry->data[i] = NULL;
    //WHO ".$user->getNick().",".$id." %tuhna,".$id
    putsock(bot, "WHO %s,%d %%tuhna,%d", user->nick, entry->whoid, entry->whoid);
}

static void _recv_whohandler_354(struct ClientSocket *client, char **argv, unsigned int argc);
void recv_whohandler_354(struct ClientSocket *client, char **argv, unsigned int argc) {
    _recv_whohandler_354(client, argv, argc);
}

static void _recv_whohandler_354(struct ClientSocket *client, char **argv, unsigned int argc) {
    int i;
    if(argc < 2) return;
    int type = atoi(argv[1]);
    if(!type) return;
    struct WHOQueueEntry* entry = getNextWHOQueueEntry(client, type, 0);
    if(entry == NULL) return;
    #ifdef HAVE_THREADS
    unsigned long tid = syscall(SYS_gettid);
    if(entry->lock_tid != tid) {
        entry->lock_count++;
        SYNCHRONIZE(entry->lock_mutex);
        if(entry->lock_tid == -1) {
            return; //entry has been destroyed
        }
        entry->lock_tid = tid;
    }
    #endif
    if(entry->type & WHOQUEUETYPE_USERLIST) {
        if(argc < 7) return;
        //:OGN2.OnlineGamesNet.net 354 skynet 1 pk910 2001:41d0:2:1d3b::babe skynet H@ pk910
        struct ChanNode *chan = entry->chan;
        //add the user toe the channel if he isn't added, yet and update its user data
        //parse flags
        int userflags = 0;
        int chanuserflags = 0;
        for(i = 0; i < strlen(argv[6]); i++) {
            switch (argv[6][i]) {
                case '@':
                    chanuserflags |= CHANUSERFLAG_OPPED;
                    break;
                case '%':
                    chanuserflags |= CHANUSERFLAG_HALFOPPED;
                    break;
                case '+':
                    chanuserflags |= CHANUSERFLAG_VOICED;
                    break;
                case '*':
                    userflags |= USERFLAG_ISIRCOP;
                    break;
                case '<':
                    chanuserflags |= CHANUSERFLAG_INVISIBLE;
                    break;
                default:
                    break;
            }
        }
        
        struct UserNode *user = getUserByNick(argv[5]);
        struct ChanUser *chanuser;
        if((chanuserflags & CHANUSERFLAG_INVISIBLE) && (!user || !isBot(user))) {
            user = createTempUser(argv[5]);
            user->flags |= USERFLAG_ISTMPUSER;
            chan->flags |= CHANFLAG_HAVE_INVISIBLES;
            chanuser = addInvisibleChanUser(chan, user);
            chanuser->flags = (chanuser->flags & ~CHANUSERFLAG_OPPED_OR_VOICED) | chanuserflags;
        } else {
            if(user == NULL) {
                user = addUser(argv[5]);
            }
            if(!(chanuser = getChanUser(user, chan))) {
                chanuser = addChanUser(chan, user);
            }
            chanuser->flags = (chanuser->flags & ~(CHANUSERFLAG_OPPED_OR_VOICED | CHANUSERFLAG_INVISIBLE)) | chanuserflags;
        }
        user->flags = (user->flags & ~USERFLAG_ISIRCOP) | userflags;
        user->last_who = time(0);
        if(!*user->ident)
            strcpy(user->ident, argv[2]);
        if(!user->ip)
            user->ip = createIPNode(argv[3]);
        if(!*user->host)
            strcpy(user->host, argv[4]);
        if(!(user->flags & USERFLAG_ISAUTHED) && strcmp(argv[7], "0")) {
            strcpy(user->auth, argv[7]);
            user->flags |= USERFLAG_ISAUTHED;
        }
    } else if((entry->type & WHOQUEUETYPE_USERAUTH) && !(entry->type & WHOQUEUETYPE_FOUND)) {
        //:OGN2.OnlineGamesNet.net 354 Skynet 1 pk910 2001:41d0:2:1d3b::babe Skynet pk910
        entry->type |= WHOQUEUETYPE_FOUND;
        entry->user->last_who = time(0);
        if(strcmp(argv[5], "0") && !(entry->user->flags & USERFLAG_ISAUTHED)) {
            strcpy(entry->user->auth, argv[5]);
            entry->user->flags |= USERFLAG_ISAUTHED;
        }
        for(i = 0; i < MAXCALLBACKS; i++) {
            userauth_callback_t *callback = entry->callback[i];
            if(!callback) break;
            callback(client, entry->user->nick, entry->user, entry->data[i]);
        }
    }
}

static void _recv_whohandler_315(struct ClientSocket *client, char **argv, unsigned int argc);
void recv_whohandler_315(struct ClientSocket *client, char **argv, unsigned int argc) {
    _recv_whohandler_315(client, argv, argc);
}

static void _recv_whohandler_315(struct ClientSocket *client, char **argv, unsigned int argc) {
    if(argc < 2) return;
    char *typestr = strstr(argv[1], ",");
    if(!typestr) return;
    typestr++;
    int type = atoi(typestr);
    struct WHOQueueEntry* entry = getNextWHOQueueEntry(client, type, 0);
    if(entry == NULL) return;
    #ifdef HAVE_THREADS
    unsigned long tid = syscall(SYS_gettid);
    if(entry->lock_tid != tid) {
        entry->lock_count++;
        SYNCHRONIZE(entry->lock_mutex);
        if(entry->lock_tid == -1) {
            return; //entry has been destroyed
        }
        entry->lock_tid = tid;
    }
    #endif
    getNextWHOQueueEntry(client, type, 1);
    if(entry->type & WHOQUEUETYPE_USERLIST) {
        //:OGN2.OnlineGamesNet.net 315 skynet #pk910,1 :End of /WHO list.
        entry->chan->flags |= CHANFLAG_RECEIVED_USERLIST;
        userlist_callback_t *callback;
        int i;
        for(i = 0; i < MAXCALLBACKS; i++) {
            callback = entry->callback[i];
            if(!callback) break;
            callback(client, entry->chan, entry->data[i]);
        }
        if(entry->chan->flags & CHANFLAG_HAVE_INVISIBLES) {
            //remove all invisible users again
            struct ChanUser *chanuser, *next;
            for(chanuser = getChannelUsers(entry->chan, NULL); chanuser; chanuser = next) {
                next = getChannelUsers(entry->chan, chanuser);
                if((chanuser->flags & CHANUSERFLAG_INVISIBLE) && !isBot(chanuser->user)) {
                    delChanUser(chanuser, 1);
                }
            }
        }
    } else if(entry->type & WHOQUEUETYPE_USERAUTH) {
        if(!(entry->type & WHOQUEUETYPE_FOUND)) {
            userauth_callback_t *callback;
            int i;
            for(i = 0; i < MAXCALLBACKS; i++) {
                callback = entry->callback[i];
                if(!callback) break;
                callback(client, entry->user->nick, NULL, entry->data[i]);
            }
        }
        entry->user->flags &= ~USERFLAG_IS_ON_WHO_QUEUE;
        if(entry->user->flags & USERFLAG_FREE_AFTER_WHO) {
            delUser(entry->user, 1);
        }
    }
    free(entry);
}

void free_whoqueue() {
    
}
