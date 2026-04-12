<?php
// German language strings for local_courseapi.
$string['pluginname'] = 'Custom Course API';

// Common parameter descriptions.
$string['param_courseid'] = 'ID des Kurses';
$string['param_sectionnum'] = 'Abschnittsnummer (0-basiert)';
$string['param_intro_html'] = 'Beschreibung (HTML erlaubt)';
$string['param_visible'] = 'Sichtbarkeit für Teilnehmer (1 = sichtbar, 0 = verborgen)';
$string['param_section_target'] = 'Ziel-Sektionsnummer (0 = aktuelle beibehalten)';
$string['param_previouselementid'] = 'Course-Module-ID, VOR der dieses Element platziert werden soll (0 = ans Ende der Sektion)';

// get_courses.
$string['param_categoryid'] = 'Kategorie-ID zum Filtern (0 für alle)';
$string['return_course_id'] = 'Die ID des Kurses';
$string['return_course_fullname'] = 'Der volle Name des Kurses';
$string['return_course_shortname'] = 'Der Kurzname des Kurses';
$string['service_get_courses'] = 'Gibt eine Liste von Kursen zurück, optional gefiltert nach Kategorie-ID.';

// Choice - add.
$string['param_choice_name'] = 'Name der Choice-Aktivität';
$string['param_choice_option'] = 'Eine Antwortmöglichkeit';
$string['param_choice_options'] = 'Liste der Antwortmöglichkeiten';
$string['param_choice_allowmultiple'] = 'Mehrfachauswahl erlauben';
$string['return_cmid'] = 'ID des Course-Moduls';
$string['return_visible'] = 'Sichtbarkeit des Moduls';
$string['error_choice_min_options'] = 'Eine Choice-Aktivität benötigt mindestens zwei Antwortmöglichkeiten.';
$string['service_add_choice'] = 'Fügt eine Choice-Aktivität zu einem Kursabschnitt hinzu.';
$string['service_update_choice'] = 'Aktualisiert eine Choice-Aktivität (Inhalt, Optionen und/oder Position).';
$string['service_delete_choice'] = 'Löscht eine Choice-Aktivität aus einem Kurs.';

// Assignment - add.
$string['param_assign_name'] = 'Name der Aufgabe';
$string['param_assign_intro'] = 'Aufgabenbeschreibung (HTML erlaubt)';
$string['param_assign_duedate'] = 'Abgabefrist als Unix-Timestamp (0 = keine)';
$string['param_assign_allowsubmissionsfromdate'] = 'Startdatum für Abgaben als Unix-Timestamp (0 = sofort)';
$string['param_assign_maxbytes'] = 'Maximale Dateigröße in Bytes (0 = unbegrenzt)';
$string['param_assign_maxfilesubmissions'] = 'Maximale Anzahl hochladbarer Dateien';
$string['param_assign_submissiontypes'] = 'Abgabetypen als kommagetrennte Liste: onlinetext,file';
$string['service_add_assignment'] = 'Fügt eine Assignment-Aktivität (Aufgabe) zu einem Kursabschnitt hinzu.';
$string['service_update_assignment'] = 'Aktualisiert eine Assignment-Aktivität (Inhalt, Einstellungen und/oder Position).';
$string['service_delete_assignment'] = 'Löscht eine Assignment-Aktivität aus einem Kurs.';

// Quiz - create / update / delete.
$string['param_quiz_name'] = 'Name des Quizzes';
$string['param_quiz_password'] = 'Passwort des Quizzes';
$string['param_quiz_timeopen'] = 'Startzeit als Unix-Timestamp (0 = sofort)';
$string['param_quiz_timeclose'] = 'Endzeit als Unix-Timestamp (0 = nie)';
$string['param_quiz_timelimit'] = 'Zeitlimit in Sekunden (0 = kein Limit)';
$string['param_quiz_attempts'] = 'Anzahl der erlaubten Versuche (0 = unbegrenzt)';
$string['param_quiz_grademethod'] = 'Bewertungsmethode (1 = bester Versuch, 2 = Durchschnitt, 3 = erster, 4 = letzter)';
$string['param_quiz_questionsperpage'] = 'Anzahl der Fragen pro Seite';
$string['param_quiz_navmethod'] = "Navigationsmethode ('free' für frei, 'seq' für sequenziell)";
$string['param_quiz_section'] = 'Kursabschnitt/Thema (Section-Nummer), in dem das Quiz platziert werden soll';
$string['param_quizid'] = 'ID des Quizzes';
$string['param_quizid_update'] = 'ID des Quizzes, das aktualisiert werden soll';
$string['param_quizid_course'] = 'ID des Kurses, in dem das Quiz liegt';
$string['param_quizid_delete'] = 'ID des Quizzes, das gelöscht werden soll';
$string['return_quizid'] = 'ID des neuen Quizzes';
$string['return_success'] = 'Erfolgsstatus';
$string['return_cmid_value'] = 'Die CM-ID';
$string['return_sectionid'] = 'Die (neue) Sektions-ID';
$string['return_message'] = 'Statusmeldung';
$string['error_quiz_not_in_course'] = 'Das Quiz (ID {$a->quizid}) gehört nicht zum Kurs (ID {$a->courseid}).';
$string['success_quiz_deleted'] = 'Quiz und zugehörige Question Bank wurden erfolgreich gelöscht.';
$string['service_create_quiz'] = 'Erstellt ein Quiz.';
$string['service_update_quiz'] = 'Aktualisiert ein Quiz (Inhalt, Einstellungen und/oder Position).';
$string['service_delete_quiz'] = 'Löscht ein Quiz.';

// Question - add / update / delete.
$string['param_questionid'] = 'ID der Frage';
$string['param_questionid_delete'] = 'ID der Frage, die gelöscht werden soll';
$string['param_questionid_update'] = 'ID der Frage, die aktualisiert werden soll';
$string['param_question_name'] = 'Name der Frage';
$string['param_question_type'] = 'Fragentyp (z.B. multichoice)';
$string['param_question_choices'] = 'JSON-Payload mit questionText und choices-Array';
$string['param_question_page'] = 'Seitennummer, auf der die Frage eingefügt werden soll (0 = ans Ende anhängen)';
$string['param_question_slot'] = 'Ziel-Slot-Position (1-basiert). 0 = aktuelle Position beibehalten.';
$string['param_question_page_target'] = 'Ziel-Seitennummer (1-basiert). 0 = aktuelle Seite beibehalten.';
$string['param_cmid_assign'] = 'Course-Module-ID der Aufgabe';
$string['param_cmid_assign_delete'] = 'Course-Module-ID der zu löschenden Aufgabe';
$string['param_cmid_choice'] = 'Course-Module-ID der Choice-Aktivität';
$string['param_cmid_choice_delete'] = 'Course-Module-ID der zu löschenden Choice-Aktivität';
$string['return_questionid'] = 'ID der Frage';
$string['return_slot'] = 'Slot-Position der Frage im Quiz';
$string['return_page'] = 'Seitennummer der Frage';
$string['return_success_bool'] = 'Ob die Operation erfolgreich war';
$string['return_message_text'] = 'Statusmeldung';
$string['error_question_not_in_quiz'] = 'Die Frage (ID {$a->questionid}) ist nicht im Quiz (ID {$a->quizid}) enthalten.';
$string['success_question_deleted'] = 'Frage wurde erfolgreich aus dem Quiz und der Question Bank entfernt.';
$string['success_assignment_deleted'] = 'Aufgabe wurde erfolgreich gelöscht.';
$string['success_choice_deleted'] = 'Choice-Aktivität wurde erfolgreich gelöscht.';
$string['error_assign_not_in_course'] = 'Die Aufgabe gehört nicht zum angegebenen Kurs.';
$string['error_choice_not_in_course'] = 'Die Choice-Aktivität gehört nicht zum angegebenen Kurs.';
$string['service_add_question'] = 'Fügt eine Frage zu einem Quiz hinzu.';
$string['service_update_question'] = 'Aktualisiert eine Frage in einem Quiz (Inhalt und/oder Position).';
$string['service_delete_question'] = 'Löscht eine Frage aus einem Quiz und der Question Bank.';
