#ifndef _UserNode_h
#define _UserNode_h
#include "main.h"

#define USERFLAG_ISBOT     0x01
#define USERFLAG_ISAUTHED  0x02
#define USERFLAG_ISIRCOP   0x04
#define USERFLAG_ISTMPUSER 0x08
#define USERFLAG_ISSERVER  0x10
struct ChanUser;

struct UserNode {
    char nick[NICKLEN+1];
    char ident[USERLEN+1];
    char host[HOSTLEN+1];
    char realname[REALLEN+1];
    char auth[AUTHLEN+1];
    char flags;
    struct ChanUser *channel;
    
    struct UserNode *next;
};

void init_UserNode();
int is_valid_nick(const char *nick);
struct UserNode* getUserByNick(const char *nick);
struct UserNode* getUserByMask(const char *mask);
struct UserNode* searchUserByNick(const char *nick);
struct UserNode* addUser(const char *nick);
struct UserNode* addUserMask(const char *mask);
struct UserNode* createTempUser(const char *mask);
int renameUser(struct UserNode* user, const char *new_nick);
void delUser(struct UserNode* user, int freeUser);

#endif
