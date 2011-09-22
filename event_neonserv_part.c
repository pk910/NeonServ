
static void neonserv_event_part(struct ChanUser *chanuser, char *reason) {
    struct ChanNode *chan = chanuser->chan;
    struct UserNode *user = chanuser->user;
    MYSQL_RES *res;
    MYSQL_ROW chanuserrow;
    loadChannelSettings(chan);
    if(!(chan->flags & CHANFLAG_CHAN_REGISTERED)) return;
    if((user->flags & USERFLAG_ISAUTHED)) {
        printf_mysql_query("SELECT `chanuser_id` FROM `chanusers` LEFT JOIN `users` ON `chanuser_uid` = `user_id` WHERE `chanuser_cid` = '%d' AND `user_user` = '%s'", chan->channel_id, escape_string(user->auth));
        res = mysql_use();
        if((chanuserrow = mysql_fetch_row(res)) != NULL)
            printf_mysql_query("UPDATE `chanusers` SET `chanuser_seen` = UNIX_TIMESTAMP() WHERE `chanuser_id` = '%s'", chanuserrow[0]);
    }
}
