
static CMD_BIND(neonserv_cmd_users) {
    struct ChanUser *chanuser;
    putsock(client, "PRIVMSG %s :[BOT JOIN] Users on this Channel:", chan->name);
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
        putsock(client, "PRIVMSG %s :  %s!%s@%s [%s]  rights: %d", chan->name, chanuser->user->nick, chanuser->user->ident, chanuser->user->host, ((chanuser->user->flags & USERFLAG_ISAUTHED) ? chanuser->user->auth : "*"), chanuser->flags);
    }
}
