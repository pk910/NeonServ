/* main.c - NeonServ v5.2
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

#include "main.h"
#include "ClientSocket.h"
#include "UserNode.h"
#include "ChanNode.h"
#include "IRCEvents.h"
#include "IRCParser.h"
#include "modcmd.h"
#include "WHOHandler.h"
#include "bots.h"
#include "mysqlConn.h"
#include "HandleInfoHandler.h"
#include "lang.h"
#include "tools.h"
#include "timeq.h"
#include "EventLogger.h"
#include "ModeNode.h"
#include "IRCQueue.h"
#include "DBHelper.h"
#include "commands.h"
#include "lib/ini.h"

time_t start_time;

void cleanup() {
    free_sockets();
    free_parser();
    free_UserNode();
    free_ChanNode();
    free_bind();
    free_modcmd();
    free_whoqueue();
    free_bots();
    free_mysql();
    free_handleinfohandler();
    free_lang();
}

static int load_mysql_config() {
    char mysql_host[MAXLEN], mysql_port_str[MAXLEN], mysql_user[MAXLEN], mysql_pass[MAXLEN], mysql_base[MAXLEN];
    int mysql_serverport;
    if(loadINI("neonserv.ini") == FILE_SUCCESS) {
        mysql_host[0] = '\0';
        ReadString("MySQL", "host", mysql_host);
        if(!*mysql_host) {
            perror("invalid neonserv.ini: missing MySQL host");
            return 0;
        }
        mysql_port_str[0] = '\0';
        ReadString("MySQL", "port", mysql_port_str);
        mysql_serverport = atoi(mysql_port_str);
        if(!mysql_serverport)
            mysql_serverport = 3306;
        mysql_user[0] = '\0';
        ReadString("MySQL", "user", mysql_user);
        if(!*mysql_user) {
            perror("invalid neonserv.ini: missing MySQL user");
            return 0;
        }
        mysql_pass[0] = '\0';
        ReadString("MySQL", "pass", mysql_pass);
        if(!*mysql_pass) {
            perror("invalid neonserv.ini: missing MySQL pass");
            return 0;
        }
        mysql_base[0] = '\0';
        ReadString("MySQL", "base", mysql_base);
        if(!*mysql_base) {
            perror("invalid neonserv.ini: missing MySQL base");
            return 0;
        }
    } else {
        perror("Unable to load neonserv.ini");
        return 0;
    }
    init_mysql(mysql_host, mysql_serverport, mysql_user, mysql_pass, mysql_base);
    return 1;
}

int main(void)
{
    
    start_time = time(0);
    
    #ifdef WIN32
    int res;
    WSADATA wsadata;
    // Start Windows Sockets.
    res = WSAStartup(MAKEWORD(2, 0), &wsadata);
    if (res)
    {
        perror("Unable to start Windows Sockets");
        return 0;
    }
    #endif
    
    if(!load_mysql_config()) return 0;
    
    queue_init();
    init_lang();
    init_parser();
    init_UserNode();
    init_ChanNode();
    init_ModeNode();
    init_bind();
	init_modcmd();
    init_handleinfohandler();
    init_tools();
    register_commands();
    init_bots();
    init_DBHelper();
    
    load_languages();
    
    time_t socket_wait;
    while(1) {
        socket_wait = time(0) + SOCKET_SELECT_TIME;
        do {
            socket_loop(SOCKET_SELECT_TIME);
        } while(time(0) < socket_wait);
        timeq_tick();
        loop_bots();
        clearTempUsers();
        destroyEvents();
        queue_loop();
    }
}

int stricmp (const char *s1, const char *s2)
{
   if (s1 == NULL) return s2 == NULL ? 0 : -(*s2);
   if (s2 == NULL) return *s1;
   char c1, c2;
   while ((c1 = tolower (*s1)) == (c2 = tolower (*s2)))
   {
     if (*s1 == '\0') break;
     ++s1; ++s2;
   }
   return c1 - c2;
}

int stricmplen (const char *s1, const char *s2, int len)
{
   if (s1 == NULL) return s2 == NULL ? 0 : -(*s2);
   if (s2 == NULL) return *s1;
   char c1, c2;
   int i = 0;
   while ((c1 = tolower (*s1)) == (c2 = tolower (*s2)))
   {
     i++;
     if (*s1 == '\0') break;
     ++s1; ++s2;
     if(i == len) break;
   }
   return c1 - c2;
}

