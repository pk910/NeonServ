
#include "cmd_neonserv.h"

/*
* argv[0]    target
* argv[1-*]  message
*/

CMD_BIND(neonserv_cmd_notice) {
    char *message = merge_argv(argv, 1, argc);
    putsock(client, "NOTICE %s :%s", argv[0], message);
}