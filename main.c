
#include "main.h"
#include "ClientSocket.h"
#include "UserNode.h"

//all c files - so we don't need a big Makefile right now :D
#include "ClientSocket.c"
#include "IRCParser.c"
#include "UserNode.c"
#include "ChanNode.c"
#include "ChanUser.c"
#include "IRCEvents.c"
#include "WHOHandler.c"

void just_test_it() {
    struct UserNode *user = addUser("TestBot");
    strcpy(user->ident, "test");
    strcpy(user->realname, "testUser!");
    user->flags |= USERFLAG_ISBOT;
    struct ClientSocket *client = create_socket("127.0.0.1", 6667, NULL, user);
    connect_socket(client);
}

int main(void)
{
    parser_init();
    init_UserNode();
    init_ChanNode();
    just_test_it();
    while(1) {
        socket_loop(1);
    }
}
