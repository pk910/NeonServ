#ifndef _ChanNode_h
#define _ChanNode_h
#include "main.h"

struct ChanUser;

struct ChanNode {
    char name[CHANNELLEN+1];
    char topic[TOPICLEN+1];
    struct ChanUser *user;
    
    struct ChanNode *next;
};

/*
void init_UserNode();
int is_valid_nick(const char *nick);
struct UserNode* getUserByNick(const char *nick);
struct UserNode* addUser(const char *nick);
int renameUser(struct UserNode* user, const char *new_nick);
void delUser(struct UserNode* user, int freeUser);
*/

#endif