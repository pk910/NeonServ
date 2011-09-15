#ifndef _ModeNode_h
#define _ModeNode_h
#include "main.h"

struct ChanNode;

struct ModeNode {
    struct ChanNode *chan;
    unsigned int modes;
    char **mode_str_args;
    int *mode_int_args;
};

void init_ModeNode();
struct ModeNode *createModeNode(struct ChanNode *chan);
void freeModeNode(struct ModeNode *modes);
int isModeSet(struct ModeNode* modes, char modeChar);
void* getModeValue(struct ModeNode* modes, char modeChar);
void parseModes(struct ModeNode* modes, char *modeStr, char **argv, int argc);
void getModeString(struct ModeNode* modes, char *modesStr);

#endif