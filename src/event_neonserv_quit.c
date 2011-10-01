
static void neonserv_event_quit(struct UserNode *user, char *reason) {
    MYSQL_RES *res;
    MYSQL_ROW chanuserrow;
    struct ChanUser *chanuser;
    if((user->flags & USERFLAG_ISAUTHED)) {
        for(chanuser = getUserChannels(user, NULL); chanuser; chanuser = getUserChannels(user, chanuser)) {
            printf_mysql_query("SELECT `chanuser_id` FROM `chanusers` LEFT JOIN `users` ON `chanuser_uid` = `user_id` LEFT JOIN `channels` ON `chanuser_cid` = `channel_id` WHERE `channel_name` = '%s' AND `user_user` = '%s'", escape_string(chanuser->chan->name), escape_string(user->auth));
            res = mysql_use();
            if((chanuserrow = mysql_fetch_row(res)) != NULL)
                printf_mysql_query("UPDATE `chanusers` SET `chanuser_seen` = UNIX_TIMESTAMP() WHERE `chanuser_id` = '%s'", chanuserrow[0]);
        }
    }
}
