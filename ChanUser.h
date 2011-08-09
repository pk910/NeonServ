#ifndef _ChanUser_h
#define _ChanUser_h

#define CHANUSERFLAG_OPPED  0x01;
#define CHANUSERFLAG_VOICED 0x02;


#define CHANUSERFLAG_OPPED_OR_VOICED (CHANUSERFLAG_OPPED | CHANUSERFLAG_VOICED);

struct ChanNode;
struct UserNode;

struct ChanUser {
    char flags;
    struct ChanNode *channel;
    struct UserNode *user;
    
    struct ChanUser *next_user;
    struct ChanUser *next_chan;
};

#endif