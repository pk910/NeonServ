
#include "timeq.h"

static struct timeq_entry *timeq_events;

void timeq_tick() {
    struct timeq_entry *entry, *next;
    time_t now = time(0);
    for(entry = timeq_events; entry; entry = next) {
        if(entry->execute <= now) {
            entry->callback(entry->data);
            next = entry->next;
            free(entry);
        } else
            break;
    }
}

struct timeq_entry* timeq_add(int seconds, timeq_callback_t *callback, void *data) {
    time_t now = time(0);
    struct timeq_entry *entry = malloc(sizeof(*entry));
    if (!entry)
    {
        perror("malloc() failed");
        return NULL;
    }
    entry->execute = now + seconds;
    entry->callback = callback;
    entry->data = data;
    struct timeq_entry *next, *prev = NULL;
    for(next = timeq_events; next; next = next->next) {
        if(next->execute >= entry->execute)
            break;
        else
            prev = next;
    }
    if(prev == NULL) {
        entry->next = timeq_events;
        timeq_events = entry;
    } else {
        entry->next = next;
        prev->next = entry;
    }
    return entry;
}

int timeq_del(struct timeq_entry* entry) {
    struct timeq_entry *centry, *last = NULL;
    for(centry = timeq_events; centry; centry = centry->next) {
        if(centry == entry) {
            if(last)
                last->next = centry->next;
            else
                timeq_events = centry->next;
            free(centry);
            return 1;
        } else {
            last = centry;
        }
    }
    return 0;
}
