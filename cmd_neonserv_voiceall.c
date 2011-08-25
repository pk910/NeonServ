
/*
* argv[0]    (optional) nick mask
*/

static CMD_BIND(neonserv_cmd_voiceall) {
    int i, done_users;
    char *nickmask = NULL;
    struct UserNode *cuser;
    struct ChanUser *chanuser;
    struct ModeBuffer *modeBuf;
    check_mysql();
    if(!checkChannelAccess(user, chan, "channel_canvoice", 1, 0)) {
        reply(getTextBot(), user, "NS_ACCESS_DENIED");
        return;
    }
    if(argc > 0)
        nickmask = argv[0];
    modeBuf = initModeBuffer(client, chan);
    for(chanuser = getChannelUsers(chan, NULL); chanuser; chanuser = getChannelUsers(chan, chanuser)) {
        if(nickmask && match(nickmask, chanuser->user->nick)) continue;
        if(chanuser->flags & CHANUSERFLAG_VOICED) continue;
        modeBufferVoice(modeBuf, argv[i]);
        done_users++;
    }
    freeModeBuffer(modeBuf);
    reply(getTextBot(), user, "NS_VOICEALL_DONE", done_users, chan->name);
}
