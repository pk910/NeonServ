
#include "cmd_neonserv.h"

/*
* argv[0]    target
* argv[1-*]  message
*/

CMD_BIND(neonserv_cmd_emote) {
    char *message = merge_argv(argv, 1, argc);
    putsock(client, "PRIVMSG %s :\001ACTION %s\001", argv[0], message);
}