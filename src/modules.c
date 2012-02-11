/* modules.c - NeonServ v5.3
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
#include "modules.h"

/* 000-011 */ #include "main.h"
/* 012     */ #include "BanNode.h"
/* 013-019 */ #include "bots.h"
/* 020-025 */ #include "ChanNode.h"
/* 026-029 */ #include "ChanUser.h"
/* 030-036 */ #include "ClientSocket.h"
/* 037-038 */ #include "ConfigParser.h"
/* 039-048 */ #include "DBHelper.h"
/* 049     */ #include "EventLogger.h"
/* 050     */ #include "HandleInfoHandler.h"
/* 051-088 */ #include "IRCEvents.h"
/* 089-091 */ #include "IRCParser.h"
/* 092-098 */ #include "lang.h"
#ifdef ENABLE_MEMORY_DEBUG
/* 099-102 */ #include "memoryDebug.h"
#endif
/* 103-106 */ #include "memoryInfo.h"
/* 107-125 */ #include "modcmd.h"
/* 126-136 */ #include "ModeNode.h"
/* 137-142 */ #include "mysqlConn.h"
/* 143-149 */ #include "timeq.h"
/* 150-169 */ #include "tools.h"
/* 170-178 */ #include "UserNode.h"
/* 179     */ #include "version.h"
/* 180-182 */ #include "WHOHandler.h"

void **global_functions = {
/* 000 */ getStartTime,
/* 001 */ getRunningThreads,
/* 002 */ exit_daemon,
/* 003 */ stricmp,
/* 004 */ stricmplen,
/* 005 */ restart_process,
/* 006 */ cleanup,
/* 007 */ restart_bot,
/* 008 */ stop_bot,
/* 009 */ reload_config,
/* 010 */ putlog,
#ifdef HAVE_THREADS
/* 011 */ getCurrentThreadID,
#else
/* 011 */ NULL,
#endif
/* 012 */ getMatchingChannelBan,
/* 013 */ getChannelBot,
/* 014 */ requestOp,
/* 015 */ channel_ban_timeout,
/* 016 */ general_event_privctcp,
/* 017 */ set_bot_alias,
/* 018 */ resolve_botid,
/* 019 */ resolve_botalias,
/* 020 */ is_valid_chan,
/* 021 */ getAllChans,
/* 022 */ getChanByName,
/* 023 */ getChannelCount,
/* 024 */ getChanUserCount,
/* 025 */ getChanBanCount,
/* 026 */ isUserOnChan,
/* 027 */ getChanUser,
/* 028 */ getChannelUsers,
/* 029 */ getUserChannels,
/* 030 */ create_socket,
/* 031 */ connect_socket,
/* 032 */ close_socket,
/* 033 */ disconnect_socket,
/* 034 */ write_socket,
/* 035 */ putsock,
/* 036 */ getBots,
/* 037 */ get_int_field,
/* 038 */ get_string_field,
/* 039 */ _loadUserSettings,
/* 040 */ isGodMode,
/* 041 */ getChanDefault,
/* 042 */ getChannelAccess,
/* 043 */ checkChannelAccess,
/* 044 */ _loadChannelSettings,
/* 045 */ isUserProtected,
/* 046 */ getBanAffectingMask,
/* 047 */ renameAccount,
/* 048 */ deleteUser,
/* 049 */ logEvent,
/* 050 */ lookup_authname,
/* 051 */ bind_join,
/* 052 */ unbind_join,
/* 053 */ bind_nick,
/* 054 */ unbind_nick,
/* 055 */ bind_part,
/* 056 */ unbind_part,
/* 057 */ bind_quit,
/* 058 */ unbind_quit,
/* 059 */ bind_kick,
/* 060 */ unbind_kick,
/* 061 */ bind_topic,
/* 062 */ unbind_topic,
/* 063 */ bind_mode,
/* 064 */ unbind_mode,
/* 065 */ bind_chanmsg,
/* 066 */ unbind_chanmsg,
/* 067 */ bind_privmsg,
/* 068 */ unbind_privmsg,
/* 069 */ bind_channotice,
/* 070 */ unbind_channotice,
/* 071 */ bind_privnotice,
/* 072 */ unbind_privnotice,
/* 073 */ bind_chanctcp,
/* 074 */ unbind_chanctcp,
/* 075 */ bind_privctcp,
/* 076 */ unbind_privctcp,
/* 077 */ bind_invite,
/* 078 */ unbind_invite,
/* 079 */ bind_raw,
/* 080 */ unbind_raw,
/* 081 */ bind_bot_ready,
/* 082 */ unbind_bot_ready,
/* 083 */ bind_registered,
/* 084 */ unbind_registered,
/* 085 */ bind_freeuser,
/* 086 */ unbind_freeuser,
/* 087 */ bind_freechan,
/* 088 */ unbind_freechan,
/* 089 */ reply,
/* 090 */ merge_argv,
/* 091 */ merge_argv_char,
/* 092 */ get_language_by_tag,
/* 093 */ get_language_by_name,
/* 094 */ get_default_language,
/* 095 */ load_language,
/* 096 */ register_default_language_table,
/* 097 */ get_language_string,
/* 098 */ build_language_string,
#ifdef ENABLE_MEMORY_DEBUG
/* 099 */ xmalloc,
/* 100 */ xcalloc,
/* 101 */ xstrdup,
/* 102 */ xfree,
#else
/* 099 */ NULL,
/* 100 */ NULL,
/* 101 */ NULL,
/* 102 */ NULL,
#endif
/* 103 */ getMemoryInfoFiles,
/* 104 */ freeMemoryInfoFiles,
/* 105 */ getMemoryInfoLines,
/* 106 */ freeMemoryInfoLines,
/* 107 */ get_botwise_prefered_bot,
/* 108 */ register_command,
/* 109 */ set_trigger_callback,
/* 110 */ flush_trigger_cache,
/* 111 */ changeBotwiseChannelTrigger,
/* 112 */ bind_botwise_cmd_to_function,
/* 113 */ bind_botwise_cmd_to_command,
/* 114 */ unbind_botwise_cmd,
/* 115 */ unbind_botwise_allcmd,
/* 116 */ bind_botwise_set_parameters,
/* 117 */ bind_botwise_set_global_access,
/* 118 */ bind_botwise_set_channel_access,
/* 119 */ bind_botwise_set_bind_flags,
/* 120 */ find_botwise_cmd_binding,
/* 121 */ bind_botwise_unbound_required_functions,
/* 122 */ find_cmd_function,
/* 123 */ getTextBot,
/* 124 */ register_command_alias,
/* 125 */ getAllBinds,
/* 126 */ createModeNode,
/* 127 */ freeModeNode,
/* 128 */ isModeSet,
/* 129 */ isModeAffected,
/* 130 */ getModeValue,
/* 131 */ getModeType,
/* 132 */ parseModes,
/* 133 */ parseModeString,
/* 134 */ parseMode,
/* 135 */ getModeString,
/* 136 */ getFullModeString,
/* 137 */ mysql_use,
/* 138 */ mysql_free,
/* 139 */ printf_mysql_query,
/* 140 */ printf_long_mysql_query,
/* 141 */ escape_string,
/* 142 */ get_mysql_conn,
/* 143 */ timeq_add,
/* 144 */ timeq_uadd,
/* 145 */ timeq_add_name,
/* 146 */ timeq_uadd_name,
/* 147 */ timeq_del,
/* 148 */ timeq_del_name,
/* 149 */ timeq_name_exists,
/* 150 */ match,
/* 151 */ table_init,
/* 152 */ table_add,
/* 153 */ table_change,
/* 154 */ table_change_field,
/* 155 */ table_set_bold,
/* 156 */ table_end,
/* 157 */ table_free,
/* 158 */ timeToStr,
/* 159 */ strToTime,
/* 160 */ initModeBuffer,
/* 161 */ modeBufferSet,
/* 162 */ flushModeBuffer,
/* 163 */ freeModeBuffer,
/* 164 */ is_ircmask,
/* 165 */ generate_banmask,
/* 166 */ make_banmask,
/* 167 */ isFakeHost,
/* 168 */ mask_match,
/* 169 */ crc32,
/* 170 */ is_valid_nick,
/* 171 */ getUserByNick,
/* 172 */ getUserByMask,
/* 173 */ countUsersWithHost,
/* 174 */ getAuthFakehost,
/* 175 */ searchUserByNick,
/* 176 */ getAllUsers,
/* 177 */ getUsersWithAuth,
/* 178 */ getUserCount,
/* 179 */ get_userlist,
/* 180 */ _get_userlist_with_invisible,
/* 181 */ get_userauth,
/* 182 */ &compilation,
/* 183 */ &creation,
/* 184 */ &revision,
/* 185 */ &codelines,
/* 186 */ &patchlevel
};

#define MODINFO_STATE_STARTED 0x01

struct ModuleInfo {
    char *name;
    int module_id;
    #ifndef WIN32
    void *module;
    #else
    HMODULE module;
    #endif
    int state;
    void *startfunc;
    void *loopfunc;
    void *stopfunc;
    struct ModuleInfo *next;
}

static int module_id_counter = 1;
static struct ModuleInfo *modules = NULL;

static void unregister_module_hooks(int module_id);

int loadModule(char *name) {
    char fname[256];
    #ifndef WIN32
    sprintf(fname, "%s.so", name);
    void* module = dlopen(fname, RTLD_LAZY);
    if(!module) {
        putlog(LOGLEVEL_ERROR, "Error loading module '%s': %s not found.", name, fname);
        return 0;
    }
    void* initfunc = dlsym(module, "init_module");
    void* startfunc = dlsym(module, "start_module");
    void* loopfunc = dlsym(module, "loop_module");
    void* stopfunc = dlsym(module, "stop_module");
    void* modversion = dlsym(module, "modversion");
    #else
    sprintf(fname, "%s.dll", name);
    HMODULE module = LoadLibrary(fname);
    if(!module) {
        putlog(LOGLEVEL_ERROR, "Error loading module '%s': %s not found.", name, fname);
        return 0;
    }
    FARPROC initfunc = GetProcAddress(module, "init_module");
    FARPROC startfunc = GetProcAddress(module, "start_module");
    FARPROC loopfunc = GetProcAddress(module, "loop_module");
    FARPROC stopfunc = GetProcAddress(module, "stop_module");
    FARPROC modversion = GetProcAddress(module, "modversion");
    #endif
    if(!startfunc || !loopfunc || !stopfunc || !modversion) {
        putlog(LOGLEVEL_ERROR, "Error loading module '%s': required symbols not found.", name);
        return 0;
    }
    int version = ((int (*)(void)) modversion)();
    if(version != MODULE_VERSION) {
        putlog(LOGLEVEL_ERROR, "Error loading module '%s': version mismatch ('%d' main code, '%d' module)", name, MODULE_VERSION, version);
        return 0;
    }
    //start module
    int errid;
    int module_id = module_id_counter++;
    if((errid = ((int (*)(void **, int)) initfunc)(global_functions, module_id))) {
        putlog(LOGLEVEL_ERROR, "Error loading module '%s': module reported error (errid: %d)", name, errid);
        return 0;
    }
    struct ModuleInfo *modinfo = malloc(sizeof(*modinfo));
    if(!modinfo) {
        unregister_module_hooks(module_id);
        return 0;
    }
    modinfo->name = strdup(name);
    modinfo->module_id = module_id;
    modinfo->module = module;
    modinfo->startfunc = startfunc;
    modinfo->loopfunc = loopfunc;
    modinfo->stopfunc = stopfunc;
    modinfo->next = modules;
    modules = modinfo;
    return 1;
}

#ifndef WIN32
static void closemodule(void *module) {
    dlclose(module);
}
#else
static void closemodule(HMODULE module) {
    FreeLibrary(module);
}
#endif

int reload_module(char *name) {
    struct ModuleInfo *old_modinfo, *old_prev = NULL;
    for(old_modinfo = modules; old_modinfo; old_modinfo = old_modinfo->next) {
        if(old_prev)
            old_prev->next = old_modinfo->next;
        else
            modules = old_modinfo->next;
        unregister_module_hooks(old_modinfo->module_id);
        ((void (*)(void)) old_modinfo->stopfunc)(MODSTATE_RELOAD);
        closemodule(old_modinfo->module);
        free(old_modinfo->name);
        free(old_modinfo);
        break;
    } else
        old_prev = old_modinfo;
    if(!loadModule(name)) return 0;
    struct ModuleInfo *modinfo;
    for(modinfo = modules; modinfo; modinfo = modinfo->next) {
        if(!(modinfo->state & MODINFO_STATE_STARTED)) {
            modinfo->state |= MODINFO_STATE_STARTED;
            ((void (*)(void)) modinfo->startfunc)(MODSTATE_STARTSTOP);
        } else
            ((void (*)(void)) modinfo->startfunc)(MODSTATE_REBIND);
    }
}

void start_modules() {
    struct ModuleInfo *modinfo;
    for(modinfo = modules; modinfo; modinfo = modinfo->next) {
        if(!(modinfo->state & MODINFO_STATE_STARTED)) {
            modinfo->state |= MODINFO_STATE_STARTED;
            ((void (*)(void)) modinfo->startfunc)(MODSTATE_STARTSTOP);
        }
    }
}

void loop_modules() {
    struct ModuleInfo *modinfo;
    for(modinfo = modules; modinfo; modinfo = modinfo->next) {
        ((void (*)(void)) modinfo->loopfunc)();
    }
}

void stop_modules() {
    struct ModuleInfo *modinfo, *next;
    for(modinfo = modules; modinfo; modinfo = next) {
        next = modinfo->next;
        unregister_module_hooks(modinfo->module_id);
        ((void (*)(int)) modinfo->stopfunc)(MODSTATE_STARTSTOP);
        closemodule(modinfo->module);
        free(modinfo->name);
        free(modinfo);
    }
    modules = NULL;
}

static void unregister_module_hooks(int module_id) {
    unregister_module_commands(module_id);
    unregister_module_events(module_id);
    unregister_module_timers(module_id);
}

int module_loaded(int module_id) {
    if(!module_id) return 1;
    struct ModuleInfo *modinfo;
    for(modinfo = modules; modinfo; modinfo = modinfo->next) {
        if(modinfo->module_id == module_id)
            return 1;
    }
    return 0;
}
