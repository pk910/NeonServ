
struct neonserv_event_join_cache {
    struct ClientSocket *client;
    struct ChanUser *chanuser;
};

static USERAUTH_CALLBACK(neonserv_event_join_nick_lookup);
static void neonserv_event_join_async1(struct ClientSocket *client, struct ChanUser *chanuser);

static void neonserv_event_join(struct ChanUser *chanuser) {
    struct UserNode *user = chanuser->user;
    struct ClientSocket *client = getBotForChannel(chanuser->chan);
    if(!client) return; //we can't "see" this event
    if(user->flags & USERFLAG_ISBOT) {
        putsock(client, "MODE %s +o %s", chanuser->chan->name, chanuser->user->nick);
        return;
    }
    loadChannelSettings(chanuser->chan);
    if(!(chanuser->chan->flags & CHANFLAG_CHAN_REGISTERED)) return;
    char *ban;
    char usermask[NICKLEN+USERLEN+HOSTLEN+3];
    sprintf(usermask, "%s!%s@%s", user->nick, user->ident, user->host);
    if((ban = getBanAffectingMask(chanuser->chan, usermask)) != NULL && !(user->flags & (USERFLAG_ISBOT | USERFLAG_ISIRCOP))) {
        MYSQL_RES *res;
        MYSQL_ROW row;
        printf_mysql_query("SELECT `ban_reason`, `user_user` FROM `bans` LEFT JOIN `users` ON `ban_owner` = `user_id` WHERE `ban_channel` = '%d' AND `ban_mask` = '%s'", chanuser->chan->channel_id, escape_string(ban));
        res = mysql_use();
        if ((row = mysql_fetch_row(res)) != NULL) {
            putsock(client, "MODE %s +b %s", chanuser->chan->name, ban);
            putsock(client, "KICK %s %s :(%s) %s", chanuser->chan->name, chanuser->user->nick, row[1], row[0]);
            return;
        }
    }
    if(!(user->flags & USERFLAG_ISAUTHED)) {
        struct neonserv_event_join_cache *cache = malloc(sizeof(*cache));
        if (!cache) {
            perror("malloc() failed");
            return;
        }
        cache->client = client;
        cache->chanuser = chanuser;
        get_userauth(user, neonserv_event_join_nick_lookup, cache);
    } else
        neonserv_event_join_async1(client, chanuser);
}

static USERAUTH_CALLBACK(neonserv_event_join_nick_lookup) {
    struct neonserv_event_join_cache *cache = data;
    if(user) {
        neonserv_event_join_async1(cache->client, cache->chanuser);
    }
    free(cache);
}

static void neonserv_event_join_async1(struct ClientSocket *client, struct ChanUser *chanuser) {
    struct ClientSocket *textclient = ((client->flags & SOCKET_FLAG_PREFERRED) ? client : get_prefered_bot(client->botid));
    struct ChanNode *chan = chanuser->chan;
    struct UserNode *user = chanuser->user;
    MYSQL_RES *res;
    MYSQL_ROW row, chanuserrow;
    printf_mysql_query("SELECT `channel_maxusers`, `channel_greeting`, `channel_usergreeting` FROM `channels` WHERE `channel_id` = '%d'", chan->channel_id);
    res = mysql_use();
    if ((row = mysql_fetch_row(res)) == NULL) return;
    if(chan->usercount > atoi(row[0])) {
        //update maxusers
        printf_mysql_query("UPDATE `channels` SET `channel_maxusers` = '%d' WHERE `channel_id` = '%d'", chan->usercount, chan->channel_id);
    }
    printf_mysql_query("SELECT `chanuser_access`, `chanuser_flags`, `chanuser_info` FROM `channels` WHERE `channel_id` = '%d'", chan->channel_id);
    res = mysql_use();
    chanuserrow = mysql_fetch_row(res);
    int userflags = (chanuserrow ? atoi(chanuserrow[1]) : 0);
    int uaccess = ((chanuserrow && !(userflags & DB_CHANUSER_SUSPENDED)) ? atoi(chanuserrow[0]) : 0);
    //GREETING
    char greeting[MAXLEN];
    int greetingPos = 0;
    char *a, *b = (chanuserrow && row[2] ? row[2] : row[1]);
    do {
        if(!b) break;
        a = strstr(b, "$");
        if(a) *a = '\0';
        greetingPos += sprintf(greeting + greetingPos, "%s", b);
        if(!a) break;
        switch(a[1]) {
            case '\0':
                a = NULL;
                break;
            case 'A':
                greetingPos += sprintf(greeting + greetingPos, "%d", uaccess);
                break;
            case 'B':
                greetingPos += sprintf(greeting + greetingPos, "%s", client->user->nick);
                break;
            case 'N':
                greetingPos += sprintf(greeting + greetingPos, "%s", user->nick);
                break;
            case 'H':
                greetingPos += sprintf(greeting + greetingPos, "%s@%s", user->ident, user->host);
                break;
            case 'U':
                greetingPos += sprintf(greeting + greetingPos, "%s", ((user->flags & USERFLAG_ISAUTHED) ? user->auth : "*"));
                break;
            default:
                greeting[greetingPos++] = '$';
                greeting[greetingPos++] = a[1];
                break;
        }
        if(a)
            b = a+2;
    } while(a);
    if(greetingPos)
        reply(textclient, user, "[%s] %s", chan->name, greeting);
    //USER RIGHTS
    //INFOLINE / SEEN
    //DYNLIMIT
    //AUTOINVITE
}
