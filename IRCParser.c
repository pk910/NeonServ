
#include "IRCParser.h"
#include "ClientSocket.h"

struct irc_cmd *irc_commands = NULL;

static void parse_line(struct ClientSocket *client, char *line);
static void register_irc_function(char *command, irc_cmd_t *func);
static void parse_raw(struct ClientSocket *client, char *from, char *cmd, char **argv, int argc);

int parse_lines(struct ClientSocket *client, char *lines, int len) {
    int i, startpos = 0;
    printf("PARSE: %s %d\n", lines, len);
    for(i = 0; i < len; i++) {
        if(lines[i] == '\r') //just zero it out :D
            lines[i] = 0;
        if(lines[i] == '\n') {
            lines[i] = 0;
            startpos = strlen(lines); //save length of the current line
            parse_line(client, lines);
            lines += startpos+1;
            printf("SKIP %d: %s\n", startpos+1, lines);
            startpos = i+1;
        }
    }
    return startpos;
}

static void parse_line(struct ClientSocket *client, char *line) {
    int i = 0, argc = 0;
    char *argv[MAXNUMPARAMS];
    printf("[recv %lu] %s\n", (unsigned long) strlen(line), line);
    if(line[0] == ':')
        i = 1;
    else
        argv[argc++] = NULL;
    while(*line) {
        //skip leading spaces
        while (*line == ' ')
            *line++ = 0;
        if (*line == ':') {
           //the rest is a single parameter
           argv[argc++] = line + 1;
        }
        argv[argc++] = line;
        if (argc >= MAXNUMPARAMS)
            break;
        while (*line != ' ' && *line)
            line++;
    }
    if(argc >= 2) {
        parse_raw(client, argv[0], argv[1], argv+2, argc-2);
    }
}

static void register_irc_function(char *command, irc_cmd_t *func) {
    struct irc_cmd *irc_cmd = malloc(sizeof(*irc_cmd));
    if (!irc_cmd)
    {
        perror("malloc() failed");
        return;
    }
    irc_cmd->cmd = command;
    irc_cmd->func = func;
    irc_cmd->next = irc_commands;
    irc_commands = irc_cmd;
}

static void parse_raw(struct ClientSocket *client, char *from, char *cmd, char **argv, int argc) {
    struct irc_cmd *irc_cmd;
    for(irc_cmd = irc_commands; irc_cmd; irc_cmd = irc_cmd->next) {
        if(!stricmp(irc_cmd->cmd, cmd)) {
            irc_cmd->func(client, from, argv, argc);
            break;
        }
    }
}

static IRC_CMD(raw_001) {
    client->flags |= SOCKET_FLAG_READY;
    putsock(client, "PRIVMSG Watchcat :hi");
    return 1;
}

static IRC_CMD(raw_ping) {
    if(argc == 0) return 0;
    putsock(client, "PONG :%s", argv[0]);
    return 1;
}

void parser_init() {
    //all the raws we receive...
    register_irc_function("001", raw_001);
    register_irc_function("PING", raw_ping);
}
