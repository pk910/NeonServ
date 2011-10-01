
#include "mysqlConn.h"

struct used_result {
    MYSQL_RES *result;
    struct used_result *next;
};

struct escaped_string {
    char *string;
    struct escaped_string *next;
};

MYSQL *mysql_conn = NULL;
static struct used_result *used_results;
static struct escaped_string *escaped_strings;

void check_mysql() {
    int errid;
    if((errid = mysql_ping(mysql_conn))) {
        if(mysql_errno(mysql_conn) == CR_SERVER_GONE_ERROR) {
            if(!mysql_real_connect(mysql_conn, MYSQL_HOST, MYSQL_USER, MYSQL_PASS, MYSQL_BASE, MYSQL_PORT, NULL, 0)) {
                show_mysql_error();
            }
        } else {
            //mysql error
            show_mysql_error();
        }
    }
}

MYSQL_RES *mysql_use() {
    MYSQL_RES *res = mysql_store_result(mysql_conn);
    struct used_result *result = malloc(sizeof(*result));
    if (!result) {
        mysql_free_result(res);
        return NULL;
    }
    result->result = res;
    result->next = used_results;
    used_results = result;
    return res;
}

void mysql_free() {
    struct used_result *result, *next_result;
    for(result = used_results; result; result = next_result) {
        next_result = result->next;
        mysql_free_result(result->result);
        free(result);
    }
    used_results = NULL;
    struct escaped_string *escaped, *next_escaped;
    for(escaped = escaped_strings; escaped; escaped = next_escaped) {
        next_escaped = escaped->next;
        free(escaped->string);
        free(escaped);
    }
    escaped_strings = NULL;
}

void init_mysql() {
    mysql_conn = mysql_init(NULL);
    if (!mysql_real_connect(mysql_conn, MYSQL_HOST, MYSQL_USER, MYSQL_PASS, MYSQL_BASE, MYSQL_PORT, NULL, 0)) {
        //error
        show_mysql_error();
    }
}

void free_mysql() {
    mysql_close(mysql_conn);
}

void show_mysql_error() {
    //show mysql_error()
    printf("MySQL Error: %s\n", mysql_error(mysql_conn));
}

void printf_mysql_query(const char *text, ...) {
    va_list arg_list;
    char queryBuf[MYSQLMAXLEN];
    int pos;
    queryBuf[0] = '\0';
    va_start(arg_list, text);
    pos = vsnprintf(queryBuf, MYSQLMAXLEN - 2, text, arg_list);
    va_end(arg_list);
    if (pos < 0 || pos > (MYSQLMAXLEN - 2)) pos = MYSQLMAXLEN - 2;
    queryBuf[pos] = '\0';
    printf("MySQL: %s\n", queryBuf);
    if(mysql_query(mysql_conn, queryBuf)) {
        check_mysql();
        if(mysql_query(mysql_conn, queryBuf)) {
            show_mysql_error();
        }
    }
}

char* escape_string(const char *str) {
    struct escaped_string *escapedstr = malloc(sizeof(*escapedstr));
    if (!escapedstr) {
        return NULL;
    }
    char escaped[strlen(str)*2+1];
    mysql_real_escape_string(mysql_conn, escaped, str, strlen(str));
    escapedstr->string = strdup(escaped);
    escapedstr->next = escaped_strings;
    escaped_strings = escapedstr;
    return escapedstr->string;
}
