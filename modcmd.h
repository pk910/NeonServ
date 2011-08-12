#ifndef _modcmd_h
#define _modcmd_h
#include "main.h"

struct ClientSocket;
struct UserNode;
struct ChanNode;

typedef void cmd_bind_t(struct ClientSocket *client, struct UserNode *user, struct ChanNode *chan, char **argv, char argc);
typedef void trigger_callback_t(struct ChanNode *chan, char *trigger);

struct cmd_function {
    char *name;
    int botid;
    cmd_bind_t *func;
    
    struct cmd_function *next;
};

struct cmd_binding {
    char *cmd;
    int botid;
    struct cmd_function *func;
    
    struct cmd_binding *next;
};

struct trigger_cache {
    int botid;
    char *trigger;
    
    struct trigger_cache *next;
};

void init_modcmd();
void free_modcmd();
struct ClientSocket* get_prefered_bot(int botid);
int register_command(int botid, char *name, cmd_bind_t *func);
int set_trigger_callback(int botid, trigger_callback_t *func);
int changeChannelTrigger(int botid, struct ChanNode *chan, char *new_trigger);
int bind_cmd_to_function(int botid, char *cmd, struct cmd_function *func);
int bind_cmd_to_command(int botid, char *cmd, char *func);
int unbind_cmd(int botid, char *cmd);

#endif