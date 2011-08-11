#ifndef _ChanNode_h
#define _ChanNode_h
#include "main.h"

struct ChanUser;

#define CHANFLAG_RECEIVED_USERLIST  0x01

struct ChanNode {
    char name[CHANNELLEN+1];
    char topic[TOPICLEN+1];
    struct ChanUser *user;
    char flags;
    struct UserNode *chanbot;
    struct ChanNode *next;
};

void init_ChanNode();
int is_valid_chan(const char *name);
struct ChanNode* getChanByName(const char *name);
struct ChanNode* addChannel(const char *chan);
void delChannel(struct ChanNode* chan, int freeChan);
void checkChannelVisibility(struct ChanNode* chan);

#endif