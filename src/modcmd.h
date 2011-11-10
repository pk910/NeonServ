/* modcmd.h - NeonServ v5.2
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
#ifndef _modcmd_h
#define _modcmd_h
#include "main.h"

#define MAXPARAMETERS 50

#define CMDFLAG_REQUIRE_CHAN            0x0001
#define CMDFLAG_REQUIRE_AUTH            0x0002
#define CMDFLAG_REQUIRE_GOD             0x0004
#define CMDFLAG_CHECK_AUTH              0x0008
#define CMDFLAG_REGISTERED_CHAN         0x0010
#define CMDFLAG_OVERRIDE_GLOBAL_ACCESS  0x0020
#define CMDFLAG_OVERRIDE_CHANNEL_ACCESS 0x0040
#define CMDFLAG_CHAN_PARAM              0x0080
#define CMDFLAG_LOG                     0x0100
#define CMDFLAG_OPLOG                   0x0200
#define CMDFLAG_EMPTY_ARGS              0x0400
#define CMDFLAG_REQUIRED                0x0800
#define CMDFLAG_TEMPONARY_BIND          0x1000
#define CMDFLAG_FUNCMD                  0x2000
#define CMDFLAG_ESCAPE_ARGS             0x4000

struct ClientSocket;
struct UserNode;
struct ChanNode;
struct Event;

#define CMD_BIND(NAME) void NAME(UNUSED_ARG(struct ClientSocket *client), UNUSED_ARG(struct UserNode *user), UNUSED_ARG(struct ChanNode *chan), UNUSED_ARG(char **argv), UNUSED_ARG(char argc), UNUSED_ARG(struct Event *event))
typedef void cmd_bind_t(struct ClientSocket *client, struct UserNode *user, struct ChanNode *chan, char **argv, char argc, struct Event *event);
typedef void trigger_callback_t(struct ChanNode *chan, char *trigger);

struct cmd_function {
    char *name;
    int botid;
    cmd_bind_t *func;
    unsigned int flags;
    int paramcount;
    int global_access;
    char *channel_access;
    
    struct cmd_function *next;
};

struct cmd_binding {
    char *cmd;
    int botid;
    struct cmd_function *func;
    unsigned int flags;
    char *parameters[MAXPARAMETERS];
    int paramcount;
    int global_access;
    char *channel_access;
    int triggered;
    
    struct cmd_binding *next;
};

struct trigger_cache {
    int botid;
    char *trigger;
    
    struct trigger_cache *next;
};

extern int statistics_commands;

void init_modcmd();
void free_modcmd();
struct ClientSocket* get_prefered_bot(int botid);
int register_command(int botid, char *name, cmd_bind_t *func, int paramcount, char *channel_access, int global_access, unsigned int flags);
int set_trigger_callback(int botid, trigger_callback_t *func);
int changeChannelTrigger(int botid, struct ChanNode *chan, char *new_trigger);
int bind_cmd_to_function(int botid, char *cmd, struct cmd_function *func);
int bind_cmd_to_command(int botid, char *cmd, char *func);
int unbind_cmd(int botid, char *cmd);
struct cmd_function *find_cmd_function(int botid, char *name);
struct ClientSocket *getTextBot();
void bind_set_parameters(int botid, char *cmd, char *parameters);
void bind_set_global_access(int botid, char *cmd, int gaccess);
void bind_set_channel_access(int botid, char *cmd, char *chanaccess);
struct cmd_binding *find_cmd_binding(int botid, char *cmd);
void bind_unbound_required_functions(int botid);

void register_command_alias(int botid, char *alias);
struct cmd_binding *getAllBinds(struct cmd_binding *last);

#endif