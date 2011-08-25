
/*
* argv[0]    (optional) nick mask
*/

static CMD_BIND(neonserv_cmd_voiceall) {
    int done_users = 0;
    char *nickmask = NULL;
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
        modeBufferVoice(modeBuf, chanuser->user->nick);
        done_users++;
    }
    freeModeBuffer(modeBuf);
    reply(getTextBot(), user, "NS_VOICEALL_DONE", done_users, chan->name);
}
