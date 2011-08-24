
/*
* argv[0]  target (format: minaccess-maxaccess/users/bans)
* argv[1]  duration
* argv[2]  (optional) "vacation"
*/

static CMD_BIND(neonserv_cmd_trim) {
    check_mysql();
    if(!checkChannelAccess(user, chan, "channel_candel", 1, 0)) {
        reply(getTextBot(), user, "NS_ACCESS_DENIED");
        return;
    }
    int min_access, max_access;
    if(!strcmp(argv[0], "users")) {
        min_access = 1;
        max_access = getChannelAccess(user, chan, 0) - 1;
    } else if(!strcmp(argv[0], "bans")) {
        //TODO: TRIM BANS
        return;
    } else {
        char *seperator = strstr(argv[0], "-");
        if(seperator) {
            seperator = '\0';
            seperator++;
            min_access = atoi(argv[0]);
            max_access = atoi(seperator);
            if(max_access > min_access) {
                reply(getTextBot(), user, "NS_INVALID_ACCESS_RANGE", min_access, max_access);
                return;
            }
        } else {
            min_access = atoi(argv[0]);
            max_access = min_access;
        }
        if(max_access >= getChannelAccess(user, chan, 1)) {
            reply(getTextBot(), user, "NS_NO_ACCESS");
            return;
        }
    }
    //parse duration...
    int duration = strToTime(user, argv[1]);
    char timeBuf[MAXLEN];
    reply(getTextBot(), user, "yea; time: %d  (%s)", duration, timeToStr(user, duration, 3, timeBuf));
}

