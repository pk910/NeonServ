#ifndef _BanNode_h
#define _BanNode_h
#include "main.h"

struct ChanNode;

struct BanNode {
    char *mask;
    struct ChanNode *chan;
    
    struct BanNode *next;
};

struct BanNode* addChannelBan(struct ChanNode *chan, char *mask);
struct BanNode* getMatchingChannelBan(struct ChanNode *chan, char *mask);
void removeChannelBanMask(struct ChanNode *chan, char *mask);
void removeChannelBan(struct BanNode *ban);
void removeChannelBans(struct ChanNode *chan);

#endif