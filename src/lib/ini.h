/*
 * modified port of Cini project
 *  original by:
 *   liukui,liukee2009@foxmail.com
*/
#ifndef _INI_INCLUDE
#define _INI_INCLUDE

#ifdef  __cplusplus
extern "C" {
#endif

#define SECTION_LEN		256
#define FIELDNAME_LEN	256
#define FIELDVALUE_LEN	256

#define FILE_SUCCESS		0
#define FILE_NO_FILE		1

int loadINI(char *filename); /* load the ini file */
int saveINI(char *filename); /* save to ini file */

void ReadString(char *SectionName,char *FieldName,char *FieldValue); /* read FieldValue of the FieldName */
void WriteString(char *SectionName,char *FieldName,char *FieldValue); /* write FieldValue to the FieldName */

#ifdef  __cplusplus
}
#endif


#endif  /* _INI_INCLUDE */
