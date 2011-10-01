
#include "cmd_neonserv.h"

/*
* argv[0-*]    raw
*/

CMD_BIND(neonserv_cmd_raw) {
    char *raw = merge_argv(argv, 0, argc);
    putsock(client, "%s", raw);
}