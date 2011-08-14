#ifndef _MySQLConn_h
#define _MySQLConn_h

#include "main.h"
#include <mysql.h>

MYSQL *getMySQL();
void check_mysql();
MYSQL_RES *mysql_use();
void mysql_free();
void init_mysql();
void free_mysql();

#endif