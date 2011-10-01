
#include "cmd_neonserv.h"

/*
* argv[0]    language tag
*/

CMD_BIND(neonserv_cmd_reloadlang) {
    MYSQL_RES *res;
    MYSQL_ROW row;
    printf_mysql_query("SELECT `text`, `lang` FROM `language` WHERE `ident` = 'name' AND `lang` = '%s'", escape_string(argv[0]));
    res = mysql_use();
    if((row = mysql_fetch_row(res)) != NULL) {
        load_language(row[1], row[0]);
        reply(getTextBot(), user, "NS_RELOADLANG_DONE", row[0], row[1]);
    } else {
        reply(getTextBot(), user, "NS_RELOADLANG_UNKNOWN", argv[0]);
    }
}