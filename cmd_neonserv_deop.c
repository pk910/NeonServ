
#include "cmd_neonserv.h"

/*
* argv[0-*]    nicks
*/
static USERLIST_CALLBACK(neonserv_cmd_deop_userlist_lookup);
static void neonserv_cmd_deop_async1(struct ClientSocket *client, struct ClientSocket *textclient, struct UserNode *user, struct ChanNode *chan, struct Event *event, char **argv, int argc);

struct neonserv_cmd_deop_cache {
    struct ClientSocket *client, *textclient;
    struct UserNode *user;
    struct Event *event;
    char **argv;
    int argc;
};

CMD_BIND(neonserv_cmd_deop) {
    struct neonserv_cmd_deop_cache *cache = malloc(sizeof(*cache));
    if (!cache) {
        perror("malloc() failed");
        return;
    }
    cache->client = client;
    cache->textclient = getTextBot();
    cache->user = user;
    cache->event = event;
    cache->argv = calloc(argc, sizeof(char*));
    int i;
    for(i = 0; i < argc; i++) {
        cache->argv[i] = strdup(argv[i]);
    }
    cache->argc = argc;
    get_userlist(chan, neonserv_cmd_deop_userlist_lookup, cache);
}

static USERLIST_CALLBACK(neonserv_cmd_deop_userlist_lookup) {
    struct neonserv_cmd_deop_cache *cache = data;
    neonserv_cmd_deop_async1(cache->client, cache->textclient, cache->user, chan, cache->event, cache->argv, cache->argc);
    int i;
    for(i = 0; i < cache->argc; i++) {
        free(cache->argv[i]);
    }
    free(cache);
}

static void neonserv_cmd_deop_async1(struct ClientSocket *client, struct ClientSocket *textclient, struct UserNode *user, struct ChanNode *chan, struct Event *event, char **argv, int argc) {
    int i, done_users = 0;
    struct UserNode *cuser;
    struct ChanUser *chanuser;
    struct ModeBuffer *modeBuf;
    modeBuf = initModeBuffer(client, chan);
    for(i = 0; i < argc; i++) {
        cuser = searchUserByNick(argv[i]);
        if(!cuser) continue;
        chanuser = getChanUser(cuser, chan);
        if(!chanuser) continue;
        if(isNetworkService(cuser)) {
            reply(textclient, user, "NS_SERVICE_IMMUNE", cuser->nick);
            continue;
        }
        if(isUserProtected(chan, cuser, user)) {
            reply(textclient, user, "NS_USER_PROTECTED", cuser->nick);
            continue;
        }
        done_users++;
        if(!(chanuser->flags & CHANUSERFLAG_OPPED)) continue;
        modeBufferDeop(modeBuf, argv[i]);
    }
    freeModeBuffer(modeBuf);
    if(done_users == argc)
        reply(textclient, user, "NS_DEOP_DONE", chan->name);
    else
        reply(textclient, user, "NS_DEOP_FAIL", client->user->nick);
    if(done_users)
        logEvent(event);
}
