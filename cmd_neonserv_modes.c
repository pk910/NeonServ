
static CMD_BIND(neonserv_cmd_modes) {
    char modeBuf[MAXLEN];
    getModeString(chan->modes, modeBuf);
    putsock(client, "PRIVMSG %s :Modes: %s", chan->name, modeBuf);
}
