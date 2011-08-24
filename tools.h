#ifndef _tools_h
#define _tools_h

#include "main.h"

#define TABLE_FLAG_USE_POINTER 0x01
#define TABLE_FLAG_COL_BOLD    0x02

struct UserNode;

struct Table {
    char ***contents;
    int length;
    int width;
    int flags;
    int *col_flags;
    
    int entrys;
    int *maxwidth;
    
    char **table_lines; //we just store this to free it in table_free
};

int match(const char *mask, const char *name);

struct Table *table_init(int width, int length, int flags);
int table_add(struct Table *table, char **entry);
int table_set_bold(struct Table *table, int collum, int bold);
char **table_end(struct Table *table);
void table_free(struct Table *table);

char* timeToStr(struct UserNode *user, int seconds, int items, char *buf);
int strToTime(struct UserNode *user, char *str);

void init_tools();

#endif