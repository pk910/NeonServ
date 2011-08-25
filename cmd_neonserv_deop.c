
/*
* argv[0-*]    nicks
*/

static CMD_BIND(neonserv_cmd_deop) {
    int i, done_users = 0;
    struct UserNode *cuser;
    struct ChanUser *chanuser;
    struct ModeBuffer *modeBuf;
    check_mysql();
    if(!checkChannelAccess(user, chan, "channel_canop", 1, 0)) {
        reply(getTextBot(), user, "NS_ACCESS_DENIED");
        return;
    }
    modeBuf = initModeBuffer(client, chan);
    for(i = 0; i < argc; i++) {
        cuser = searchUserByNick(argv[i]);
        if(!cuser) continue;
        chanuser = getChanUser(cuser, chan);
        if(!chanuser) continue;
        if(isNetworkService(cuser)) {
            reply(getTextBot(), user, "NS_SERVICE_IMMUNE", cuser->nick);
            continue;
        }
        if(isUserProtected(chan, cuser, user)) {
            reply(getTextBot(), user, "NS_USER_PROTECTED", cuser->nick);
            continue;
        }
        done_users++;
        if(!(chanuser->flags & CHANUSERFLAG_OPPED)) continue;
        modeBufferDeop(modeBuf, argv[i]);
    }
    freeModeBuffer(modeBuf);
    if(done_users == argc)
        reply(getTextBot(), user, "NS_DEOP_DONE", chan->name);
    else
        reply(getTextBot(), user, "NS_DEOP_FAIL", client->user->nick);
}
