
#include "mysqlConn.h"

struct used_result {
    MYSQL_RES *result;
    struct used_result *next;
};

static MYSQL *mysql_conn = NULL;
static struct used_result *used_results;

MYSQL *getMySQL() {
    return mysql_conn;
}

void check_mysql() {
    if(mysql_ping(mysql_conn)) {
        //mysql error
    }
}

MYSQL_RES *mysql_use() {
    MYSQL_RES *res = mysql_use_result(mysql_conn);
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
    struct used_result *result, *next;
    for(result = used_results; result; result = next) {
        next = result->next;
        mysql_free_result(result->result);
        free(result);
    }
}

void init_mysql() {
    mysql_conn = mysql_init(NULL);
    if (!mysql_real_connect(mysql_conn, MYSQL_HOST, MYSQL_USER, MYSQL_PASS, MYSQL_BASE, MYSQL_PORT, NULL, 0)) {
        //error
    }
}

void free_mysql() {
    mysql_close(mysql_conn);
}

