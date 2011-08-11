
#include "IRCEvents.h"

int event_join(struct ChanUser *chanuser) {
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

int event_chanmsg(struct UserNode *user, struct ChanNode *chan, char *message) {
    return 1;
}

int event_privmsg(struct UserNode *user, struct UserNode *target, char *message) {
    return 1;
}
