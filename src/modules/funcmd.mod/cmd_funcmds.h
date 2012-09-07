/* cmd_funcmds.h - NeonServ v5.6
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
#ifndef _cmd_funcmds_h
#define _cmd_funcmds_h
#include "../module.h"
#include "../../main.h"
#include "../../modcmd.h"

void init_funcmds();
void register_commands();

CMD_BIND(funcmd_ping);
CMD_BIND(funcmd_pong);
CMD_BIND(funcmd_dice);
CMD_BIND(funcmd_8ball);
CMD_BIND(funcmd_cookie);
CMD_BIND(funcmd_bomb);
CMD_BIND(funcmd_ship);

#endif