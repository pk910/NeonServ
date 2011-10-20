/* bot_NeonSpam.h - NeonServ v5.1
 * Copyright (C) 2011  Philipp Kreil (pk910)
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

#ifndef _bot_NeonSpam_h
#define _bot_NeonSpam_h

#include "main.h"

#define SPAMSETTINGS_SPAMSCAN       0x0001
#define SPAMSETTINGS_FLOODSCAN      0x0002
#define SPAMSETTINGS_JOINSCAN       0x0004
#define SPAMSETTINGS_SCANOPS        0x0008
#define SPAMSETTINGS_SCANVOICE      0x0010
#define SPAMSETTINGS_BOTNETSCAN     0x0020
#define SPAMSETTINGS_KICKEDBOTQUEUE 0x0040

#define MAX_FLOOD_AMOUNT 300
#define MIN_FLOOD_AMOUNT 2
#define MAX_FLOOD_TIME   200

#define MAX_JOIN_AMOUNT 300
#define MIN_JOIN_AMOUNT 2
#define MAX_JOIN_TIME   200

#define BOTNETSCAN_USERS 4
#define BOTNETSCAN_TIME 2

struct NeonSpamSettings {
    unsigned int flags;
    unsigned char spam_amount;
    unsigned char flood_amount;
    unsigned char flood_time;
    unsigned char join_amount;
    unsigned char join_time;
    unsigned int exceptlevel : 10;
    
    //joinflood
    struct NeonSpamJoinNode *join_nodes;
    
    //botnet
    unsigned long lastmsg; //crc32 hash
    time_t lastmsg_time;
    char *botnicks[BOTNETSCAN_USERS];
    
    
};
/* PENALTY SYSTEM
* user gets MAX_FLOOD_TIME points per message
* points get removed each loop
* pounts to be removed each second:
*  MAX_FLOOD_TIME/flood_time
* 
* the floodlimit is reached, if the penalty points 
* are bigger than MAX_FLOOD_TIME * flood_amount
*/

struct NeonSpamNode {
    unsigned long lastmsg; //crc32 hash
    unsigned char spamcount;
    int floodpenalty;
    time_t last_penalty_update;
};

struct NeonSpamJoinNode {
    char *ident;
    char *host;
    int joinpenalty;
    time_t last_penalty_update;
    struct NeonSpamJoinNode *next;
};

void init_NeonSpam();
void loop_NeonSpam();
void free_NeonSpam();

void freeNeonSpamSettings(struct NeonSpamSettings *settings);

#endif