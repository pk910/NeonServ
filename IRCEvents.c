
#include "IRCEvents.h"
#include "UserNode.h"
#include "ChanNode.h"
#include "ChanUser.h"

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

int event_privctcp(struct UserNode *user, struct ChanNode *chan, char *command, char *text) {
    return 1;
}

int event_invite(struct UserNode *user, struct ChanUser *target, char *channel) {
    return 1;
}

int event_raw(struct ClientSocket *client, char *from, char *cmd, char **argv, int argc) {
    return 1;
}
