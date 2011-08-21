#include "lang.h"
#include "UserNode.h"
#include "DBHelper.h"

#define DEFAULT_LANG_TAG "EN"
#define DEFAULT_LANG_NAME "English"

static struct language **langdict;
static struct language *lang_c;

void init_lang() {
    langdict = calloc(MAXLANGUAGES, sizeof(*langdict));
}

void free_lang() {
    
}

static struct language* add_language(char *langtag, char *langname) {
    int cindex;
    for(cindex = 0; cindex < MAXLANGUAGES; cindex++) {
        if(langdict[cindex] == NULL) break;
        if(!strcmp(langdict[cindex]->langname, langname) || !strcmp(langdict[cindex]->langtag, langtag))
            return langdict[cindex];
    }
    if(cindex == MAXLANGUAGES) return NULL;
    struct language *lang = malloc(sizeof(*lang));
    if (!lang) {
        perror("malloc() failed");
        return NULL;
    }
    lang->langtag = strdup(langtag);
    lang->langname = strdup(langname);
    struct language_table **entrys = calloc(27, sizeof(*entrys));
    lang->entrys = entrys;
    return lang;
}

static int get_entry_index(const char *ident) {
    const char *underscore = strstr(ident, "_");
    if(!underscore || !(underscore[1] >= 65 && underscore[1] <= 90)) return 26;
    return (underscore[1] - 'A');
}

struct language* get_language_by_tag(char *tag) {
    int cindex;
    for(cindex = 0; cindex < MAXLANGUAGES; cindex++) {
        if(langdict[cindex] == NULL) break;
        if(!strcmp(langdict[cindex]->langtag, tag))
            return langdict[cindex];
    }
    return NULL;
}

struct language* get_language_by_name(char *name) {
    int cindex;
    for(cindex = 0; cindex < MAXLANGUAGES; cindex++) {
        if(langdict[cindex] == NULL) break;
        if(!strcmp(langdict[cindex]->langname, name))
            return langdict[cindex];
    }
    return NULL;
}

struct language* get_default_language() {
    if(lang_c == NULL) 
        lang_c = add_language(DEFAULT_LANG_TAG, DEFAULT_LANG_NAME);
    return lang_c;
}

void register_default_language_table(const struct default_language_entry *msgtab) {
    if(lang_c == NULL) 
        lang_c = add_language(DEFAULT_LANG_TAG, DEFAULT_LANG_NAME);
    struct language_table *lang_entry;
    int cindex;
    while(msgtab->ident) {
        cindex = get_entry_index(msgtab->ident);
        lang_entry = malloc(sizeof(*lang_entry));
        if (!lang_entry) {
            perror("malloc() failed");
            return;
        }
        lang_entry->ident = strdup(msgtab->ident);
        lang_entry->text = strdup(msgtab->text);
        lang_entry->next = lang_c->entrys[cindex];
        lang_c->entrys[cindex] = lang_entry;
        msgtab++;
    }
}

char *get_language_string(struct UserNode *user, const char* msg_ident) {
    struct language* lang;
    if((user->flags & USERFLAG_ISAUTHED)) {
        loadUserSettings(user);
        lang = user->language;
    } else
        lang = lang_c;
    int cindex = get_entry_index(msg_ident);
    struct language_table* entry;
    for(entry = lang->entrys[cindex]; entry; entry = entry->next) {
        if(!strcmp(entry->ident, msg_ident))
            return entry->text;
    }
    return NULL;
}

char *build_language_string(struct UserNode *user, char *buffer, const char *msg_ident, ...) {
    char *formatStr = get_language_string(user, msg_ident);
    if(!formatStr) return NULL;
    if(buffer == NULL) {
        buffer = (char *)malloc((MAXLEN+1) * sizeof(char));
        if (!buffer) {
            perror("malloc() failed");
            return NULL;
        }
    }
    int pos;
    va_list arg_list;
    buffer[0] = '\0';
    va_start(arg_list, msg_ident);
    pos = vsnprintf(buffer, MAXLEN - 2, formatStr, arg_list);
    va_end(arg_list);
    if (pos < 0 || pos > (MAXLEN - 2)) pos = MAXLEN - 2;
    buffer[pos] = '\n';
    buffer[pos+1] = '\0';
    return buffer;
}
