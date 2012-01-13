/* ChanNode.h - NeonServ v5.3
 * Copyright (C) 2011-2012  Philipp Kreil (pk910)
 * 
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 * 
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License 
 * along with this program. If not, see <http://www.gnu.org/licenses/>. 
 */
#ifndef _ChanNode_h
#define _ChanNode_h
#include "main.h"

struct ChanUser;
struct trigger_cache;
struct ModeNode;
struct NeonSpamSettings;

#ifdef HAVE_THREADS
extern pthread_mutex_t cache_sync;
#endif

#define CHANFLAG_RECEIVED_USERLIST  0x01
#define CHANFLAG_REQUESTED_CHANINFO 0x02
#define CHANFLAG_CHAN_REGISTERED    0x04
#define CHANFLAG_HAVE_INVISIBLES    0x08
#define CHANFLAG_REJOINING          0x10

struct ChanNode {
    char name[CHANNELLEN+1];
    char topic[TOPICLEN+1];
    struct ChanUser *user;
    unsigned int usercount;
    unsigned char flags;
    struct ModeNode *modes;
    struct BanNode *bans;
    
    struct UserNode *chanbot;
    struct trigger_cache *trigger;
    int channel_id;
    
    struct NeonSpamSettings *spam_settings;
	
    void *rejoin_array;
    
    struct ChanNode *next;
};

void init_ChanNode();
void free_ChanNode();
int is_valid_chan(const char *name);
struct ChanNode* getAllChans(struct ChanNode *last);
struct ChanNode* getChanByName(const char *name);
struct ChanNode* addChannel(const char *chan);
int getChannelCount();
int getChanUserCount();
int getChanBanCount();
void delChannel(struct ChanNode* chan, int freeChan);
void freeChanNode(struct ChanNode* chan);
int checkChannelVisibility(struct ChanNode* chan);

#endif