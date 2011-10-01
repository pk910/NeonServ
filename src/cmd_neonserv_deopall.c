
#include "cmd_neonserv.h"

/*
* argv[0]    (optional) nick mask
*/
static USERLIST_CALLBACK(neonserv_cmd_deopall_userlist_lookup);
static void neonserv_cmd_deopall_async1(struct ClientSocket *client, struct ClientSocket *textclient, struct UserNode *user, struct ChanNode *chan, struct Event *event, char **argv, int argc);

struct neonserv_cmd_deopall_cache {
    struct ClientSocket *client, *textclient;
    struct UserNode *user;
    struct Event *event;
    char **argv;
    int argc;
};

CMD_BIND(neonserv_cmd_deopall) {
    struct neonserv_cmd_deopall_cache *cache = malloc(sizeof(*cache));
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
    get_userlist(chan, neonserv_cmd_deopall_userlist_lookup, cache);
}

static USERLIST_CALLBACK(neonserv_cmd_deopall_userlist_lookup) {
    struct neonserv_cmd_deopall_cache *cache = data;
    neonserv_cmd_deopall_async1(cache->client, cache->textclient, cache->user, chan, cache->event, cache->argv, cache->argc);
    int i;
    for(i = 0; i < cache->argc; i++) {
        free(cache->argv[i]);
    }
    free(cache);
}

static void neonserv_cmd_deopall_async1(struct ClientSocket *client, struct ClientSocket *textclient, struct UserNode *user, struct ChanNode *chan, struct Event *event, char **argv, int argc) {
    int issuer_access, victim_access, done_users = 0;
    char *nickmask = NULL;
    struct ChanUser *chanuser;
    struct ModeBuffer *modeBuf;
    if(argc > 0)
        nickmask = argv[0];
    modeBuf = initModeBuffer(client, chan);
    issuer_access = getChannelAccess(user, chan, 0);
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
        if(nickmask && match(nickmask, chanuser->user->nick)) continue;
        victim_access = getChannelAccess(user, chan, 0);
        if(victim_access >= issuer_access) continue;
        if(!(chanuser->flags & CHANUSERFLAG_OPPED)) continue;
        modeBufferDeop(modeBuf, chanuser->user->nick);
        done_users++;
    }
    freeModeBuffer(modeBuf);
    reply(getTextBot(), user, "NS_DEOPALL_DONE", done_users, chan->name);
    if(done_users)
        logEvent(event);
}
