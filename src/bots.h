/* bots.h - NeonServ v5.3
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
#ifndef _bots_h
#define _bots_h

#include "main.h"
#include "timeq.h"

struct UserNode;
struct ChanNode;
struct ClientSocket;

void init_bots();
void loop_bots();
void free_bots();

struct ClientSocket *getChannelBot(struct ChanNode *chan, int botid);
void requestOp(struct UserNode *user, struct ChanNode *chan);
TIMEQ_CALLBACK(channel_ban_timeout);
void general_event_privctcp(struct UserNode *user, struct UserNode *target, char *command, char *text);
void set_bot_alias(int botid, char *alias);
const char *resolve_botid(int botid);
int resolve_botalias(const char *alias);

#endif