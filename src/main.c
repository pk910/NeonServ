/* main.c - NeonServ v5.3
 * Copyright (C) 2011-2012  Philipp Kreil (pk910)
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
#include "ConfigParser.h"
#include "ssl.h"
#include "QServer.h"

time_t start_time;
static int running, hard_restart;
static int statistics_requested_lusers = 0;
int statistics_enabled;
TIMEQ_CALLBACK(main_statistics);
#ifdef HAVE_THREADS
int running_threads;
pthread_mutex_t cache_sync;
pthread_mutex_t whohandler_sync, whohandler_mass_sync;
#endif

void cleanup() {
    free_sockets();
    qserver_free();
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
    char *mysql_host, *mysql_user, *mysql_pass, *mysql_base;
    int mysql_serverport;
    if(loadConfig("neonserv.conf")) {
        mysql_host = get_string_field("MySQL.host");
        if(!mysql_host) {
            perror("invalid neonserv.conf: missing MySQL.host");
            return 0;
        }
        mysql_serverport = get_int_field("MySQL.port");
        if(!mysql_serverport)
            mysql_serverport = 3306;
        mysql_user = get_string_field("MySQL.user");
        if(!mysql_user) {
            perror("invalid neonserv.conf: missing MySQL.user");
            return 0;
        }
        mysql_pass = get_string_field("MySQL.pass");
        if(!mysql_pass) {
            perror("invalid neonserv.conf: missing MySQL.pass");
            return 0;
        }
        mysql_base = get_string_field("MySQL.base");
        if(!mysql_base) {
            perror("invalid neonserv.conf: missing MySQL base");
            return 0;
        }
    } else {
        perror("Unable to load neonserv.conf");
        return 0;
    }
    init_mysql(mysql_host, mysql_serverport, mysql_user, mysql_pass, mysql_base);
    return 1;
}

#ifdef HAVE_THREADS
void * thread_main(void *arg) {
    time_t socket_wait;
    while(running) {
        socket_wait = time(0) + SOCKET_SELECT_TIME;
        do {
            socket_loop(SOCKET_SELECT_TIME);
        } while(time(0) < socket_wait);
        clearTempUsers();
        destroyEvents();
    }
    running_threads--;
    return NULL;
}
#endif

int main(int argc, char *argv[]) {
main:
    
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
    
    statistics_enabled = get_int_field("statistics.enable");
    
    #ifdef HAVE_THREADS
    THREAD_MUTEX_INIT(cache_sync);
    THREAD_MUTEX_INIT(whohandler_sync);
    THREAD_MUTEX_INIT(whohandler_mass_sync);
    #endif
    
    queue_init();
    init_sockets();
    init_timeq();
    init_lang();
    ssl_init();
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
    qserver_init();
    
    load_languages();
    int update_minutes = get_int_field("statistics.frequency");
    if(!update_minutes) update_minutes = 2;
    timeq_add(update_minutes * 60 + 10, main_statistics, NULL);
    
    int worker_threads = get_int_field("General.worker_threads");
    if(!worker_threads) worker_threads = 1;
    
    running = 1;
    #ifdef HAVE_THREADS
    pthread_t tid[worker_threads];
    int tid_id = 0;
    for(tid_id = 0; tid_id < worker_threads; tid_id++) {
        running_threads++;
        pthread_create(&tid[tid_id], NULL, thread_main, NULL);
    }
    int usleep_delay = 1000000 / TICKS_PER_SECOND;
    while(running) {
        timeq_tick();
        loop_bots();
        qserver_loop();
        queue_loop();
        usleep(usleep_delay);
    }
    for(tid_id = 0; tid_id < worker_threads; tid_id++) {
        pthread_join(tid[tid_id], NULL);
    }
    running_threads = 0;
    #else
    time_t socket_wait;
    while(running) {
        socket_wait = time(0) + SOCKET_SELECT_TIME;
        do {
            socket_loop(SOCKET_SELECT_TIME);
        } while(time(0) < socket_wait);
        timeq_tick();
        loop_bots();
        clearTempUsers();
        destroyEvents();
        qserver_loop();
        queue_loop();
    }
    #endif
    cleanup();
    if(hard_restart) {
        /* Append a NULL to the end of argv[]. */
        char **restart_argv = (char **)alloca((argc + 1) * sizeof(char *));
        memcpy(restart_argv, argv, argc * sizeof(char *));
        restart_argv[argc] = NULL;
        
        #ifdef WIN32
        execv(argv[0], (const char * const*)restart_argv);
        #else
        execv(argv[0], restart_argv);
        #endif
    }
    goto main;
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

void restart_bot(int do_hard_restart) {
    hard_restart = do_hard_restart;
    running = 0;
}

void stop_bot() {
    cleanup();
    exit(0);
}

void reload_config() {
    loadConfig("neonserv.conf");
}

TIMEQ_CALLBACK(main_statistics) {
    int update_minutes = get_int_field("statistics.frequency");
    if(!update_minutes) update_minutes = 2;
    timeq_add(update_minutes * 60, main_statistics, NULL);
    if(get_int_field("statistics.enable")) {
        statistics_enabled = 1;
        statistics_requested_lusers = 1;
        if(get_int_field("statistics.include_lusers")) {
            struct ClientSocket *bot, *lusersbot = NULL;
            for(bot = getBots(SOCKET_FLAG_READY, NULL); bot; bot = getBots(SOCKET_FLAG_READY, bot)) {
                if(bot->flags & SOCKET_FLAG_PREFERRED)
                    lusersbot = bot;
            }
            bot = lusersbot;
            if(bot == NULL) bot = getBots(SOCKET_FLAG_READY, NULL);
            putsock(bot, "LUSERS");
        } else {
            statistics_update();
        }
    } else
        statistics_enabled = 0;
}

void statistics_update() {
    if(get_int_field("statistics.enable") && statistics_requested_lusers && get_string_field("statistics.execute")) {
        statistics_requested_lusers = 0;
        char command[MAXLEN];
        /* parameters:
         - visible users
         - visible chanusers
         - visible channels
         - privmsg per minute
         - commands per minute
         - network users
         - network channels
        */
        sprintf(command, "%s %d %d %d %d %d %d %d", get_string_field("statistics.execute"), getUserCount(), getChanUserCount(), getChannelCount(), statistics_privmsg, statistics_commands, statistics_network_users, statistics_network_channels);
        statistics_privmsg = 0;
        statistics_commands = 0;
        system(command);
    }
}
