
#include "main.h"
#include "ClientSocket.h"
#include "UserNode.h"
#include "IRCEvents.h"

//all c files - so we don't need a big Makefile right now :D
#include "ClientSocket.c"
#include "IRCParser.c"
#include "UserNode.c"
#include "ChanNode.c"
#include "ChanUser.c"
#include "IRCEvents.c"
#include "WHOHandler.c"

void just_test_it() {
    struct UserNode *user;
    struct ClientSocket *client;
    
    user = addUser("TestBot");
    strcpy(user->ident, "test");
    strcpy(user->realname, "testUser!");
    user->flags |= USERFLAG_ISBOT;
    client = create_socket("127.0.0.1", 6667, "pktest:pktest123", user); //pktest Hostmask(s): *@127.0.0.1
    connect_socket(client);
    
    user = addUser("TestBot2");
    strcpy(user->ident, "test");
    strcpy(user->realname, "testUser!");
    user->flags |= USERFLAG_ISBOT;
    client = create_socket("127.0.0.1", 6667, "pktest:pktest123", user); //pktest Hostmask(s): *@127.0.0.1
    connect_socket(client);
}

int main(void)
{
    parser_init();
    init_UserNode();
    init_ChanNode();
    init_bind();
    just_test_it();
    
    time_t socket_wait;
    while(1) {
        socket_wait = time(0) + SOCKET_SELECT_TIME;
        do {
            socket_loop(SOCKET_SELECT_TIME);
        } while(time(0) > socket_wait);
        clearTempUsers();
    }
}
