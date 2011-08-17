
static CMD_BIND(neonserv_cmd_modes) {
    char modeBuf[MAXLEN];
    getModeString(chan, modeBuf);
    putsock(client, "PRIVMSG %s :Modes: %s", chan->name, modeBuf);
}
