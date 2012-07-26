/* cmd_neonhelp.h - NeonServ v5.4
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
#ifndef _cmd_neonhelp_h
#define _cmd_neonhelp_h
#include "../module.h"
#include "../../main.h"
#include "../../modcmd.h"
#include "../../mysqlConn.h"
#include "../../ClientSocket.h"
#include "../../UserNode.h"
#include "../../ChanNode.h"
#include "../../ChanUser.h"
#include "../../DBHelper.h"
#include "../../IRCParser.h"
#include "bot_NeonHelp.h"
#include "../../lang.h"
#include "../../tools.h"

void register_commands();

CMD_BIND(neonhelp_cmd_delete);
CMD_BIND(neonhelp_cmd_history);
CMD_BIND(neonhelp_cmd_next);
CMD_BIND(neonhelp_cmd_requests);
CMD_BIND(neonhelp_cmd_stats);

#endif