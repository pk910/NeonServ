CFLAGS=-Wall -Wshadow -Werror

all:
	gcc -g -O2 -I. -c IRCEvents.c -o IRCEvents.o ${CFLAGS}
	gcc -g -O2 -I. -c main.c -o main.o ${CFLAGS}
	gcc -g -O2 -I. -c ChanNode.c -o ChanNode.o ${CFLAGS}
	gcc -g -O2 -I. -c IRCParser.c -o IRCParser.o ${CFLAGS}
	gcc -g -O2 -I. -c ClientSocket.c -o ClientSocket.o ${CFLAGS}
	gcc -g -O2 -I. -c UserNode.c -o UserNode.o ${CFLAGS}
	gcc -g -O2 -I. -c ChanUser.c -o ChanUser.o ${CFLAGS}
	gcc -g -O2 -I. -c WHOHandler.c -o WHOHandler.o ${CFLAGS}
	gcc -g -O2 -I. -c modcmd.c -o modcmd.o ${CFLAGS}
	gcc -g -O2 -I. -c bots.c -o bots.o ${CFLAGS}
	gcc -g -O2 -I. -c bot_NeonServ.c -o bot_NeonServ.o ${CFLAGS}

install:
	gcc -g -O0 -I. -o neonserv *.o ${CFLAGS}

clean:
	rm *.o

binary: