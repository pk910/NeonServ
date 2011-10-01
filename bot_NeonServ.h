#ifndef _bot_NeonServ_h
#define _bot_NeonServ_h

#include "main.h"
#include "timeq.h"

struct ChanNode;

void init_NeonServ();
void loop_NeonServ();
void free_NeonServ();

TIMEQ_CALLBACK(channel_ban_timeout);
struct ClientSocket *getBotForChannel(struct ChanNode *chan);

#endif