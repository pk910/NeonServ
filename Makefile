CFLAGS=-Wall -Wshadow -Werror
LIBS=-I. -I/usr/include/mysql
LINK=-lmysqlclient

all:
	chmod +x version.sh
	./version.sh
	gcc -g -O2 ${LIBS} -c version.c -o version.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c IRCEvents.c -o IRCEvents.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c main.c -o main.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c ChanNode.c -o ChanNode.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c IRCParser.c -o IRCParser.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c ClientSocket.c -o ClientSocket.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c UserNode.c -o UserNode.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c ChanUser.c -o ChanUser.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c ModeNode.c -o ModeNode.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c BanNode.c -o BanNode.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c WHOHandler.c -o WHOHandler.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c modcmd.c -o modcmd.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c mysqlConn.c -o mysqlConn.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c lang.c -o lang.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c HandleInfoHandler.c -o HandleInfoHandler.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c tools.c -o tools.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c timeq.c -o timeq.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c DBHelper.c -o DBHelper.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c EventLogger.c -o EventLogger.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c bots.c -o bots.o ${CFLAGS}
	gcc -g -O2 ${LIBS} -c bot_NeonServ.c -o bot_NeonServ.o ${CFLAGS}

install:
	gcc -g -O0 ${LIBS} -o neonserv *.o ${CFLAGS} ${LINK}

clean:
	rm *.o

binary: