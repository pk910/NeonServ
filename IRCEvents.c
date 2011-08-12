
#include "IRCEvents.h"
#include "UserNode.h"
#include "ChanNode.h"
#include "ChanUser.h"
#include "ClientSocket.h"

int event_join(struct ChanUser *chanuser) {
    return 1;
}

int event_nick(struct UserNode *user, char *new_nick) {
    return 1;
}

int event_part(struct ChanUser *chanuser, char *reason) {
    return 1;
}

int event_quit(struct UserNode *user, char *reason) {
    return 1;
}

int event_kick(struct UserNode *user, struct ChanUser *target, char *reason) {
    return 1;
}

int event_topic(struct UserNode *user, struct ChanNode *chan, const char *new_topic) {
    return 1;
}

int event_mode(struct UserNode *user, struct ChanNode *chan, char *modes, char **args, int argc) {
    return 1;
}

int event_chanmsg(struct UserNode *user, struct ChanNode *chan, char *message) {
    struct ClientSocket *client = getBots(SOCKET_FLAG_READY, NULL);
    if(!strcmp(message, "users")) {
        struct ChanUser *chanuser;
        putsock(client, "PRIVMSG %s :[BOT JOIN] Users on this Channel:", chan->name);
        for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
            putsock(client, "PRIVMSG %s :  %s!%s@%s [%s]  rights: %d", chan->name, chanuser->user->nick, chanuser->user->ident, chanuser->user->host, ((chanuser->user->flags & USERFLAG_ISAUTHED) ? chanuser->user->auth : "*"), chanuser->flags);
        }
    }
    if(!strcmp(message, "modes")) {
        char modeBuf[MAXLEN];
        getModeString(chan, modeBuf);
        putsock(client, "PRIVMSG %s :Modes: %s", chan->name, modeBuf);
    }
    return 1;
}

int event_privmsg(struct UserNode *user, struct UserNode *target, char *message) {
    return 1;
}

int event_channotice(struct UserNode *user, struct ChanNode *chan, char *message) {
    return 1;
}

int event_privnotice(struct UserNode *user, struct UserNode *target, char *message) {
    return 1;
}

int event_chanctcp(struct UserNode *user, struct ChanNode *chan, char *command, char *text) {
    return 1;
}

int event_privctcp(struct UserNode *user, struct UserNode *target, char *command, char *text) {
    return 1;
}

int event_invite(struct UserNode *user, char *channel) {
    return 1;
}

int event_raw(struct ClientSocket *client, char *from, char *cmd, char **argv, int argc) {
    return 1;
}
