/* bot_NeonServ.h - NeonServ v5.1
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