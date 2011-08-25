
/*
* argv[0]    (optional) nick mask
*/

static CMD_BIND(neonserv_cmd_deopall) {
    int i, issuer_access, user_access, done_users;
    char *nickmask = NULL;
    struct UserNode *cuser;
    struct ChanUser *chanuser;
    struct ModeBuffer *modeBuf;
    check_mysql();
    if(!checkChannelAccess(user, chan, "channel_canop", 1, 0)) {
        reply(getTextBot(), user, "NS_ACCESS_DENIED");
        return;
    }
    if(argc > 0)
        nickmask = argv[0];
    modeBuf = initModeBuffer(client, chan);
    issuer_access = getChannelAccess(user, chan, 0);
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
        if(nickmask && match(nickmask, chanuser->user->nick)) continue;
        victim_access = getChannelAccess(user, chan, 0);
        if(victim_access >= issuer_access) continue;
        if(!(chanuser->flags & CHANUSERFLAG_OPPED)) continue;
        modeBufferDeop(modeBuf, argv[i]);
        done_users++;
    }
    freeModeBuffer(modeBuf);
    reply(getTextBot(), user, "NS_DEOPALL_DONE", done_users, chan->name);
}
