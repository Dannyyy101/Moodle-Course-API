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
$string['param_question_text'] = 'Der HTML-Text der Frage, der dem Teilnehmer angezeigt wird';
$string['param_question_choice_answer'] = 'Der Antworttext einer Auswahlmöglichkeit (HTML erlaubt)';
$string['param_question_choice_grade'] = 'Der Bewertungsanteil einer Auswahlmöglichkeit (1.0 = volle Punktzahl, 0.0 = falsch)';
$string['param_question_choice_feedback'] = 'Das Feedback zu einer Auswahlmöglichkeit (HTML erlaubt)';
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

// Gruppe - erstellen / aktualisieren / löschen / Mitglieder.
$string['param_group_name'] = 'Gruppenname';
$string['param_group_description'] = 'Gruppenbeschreibung (HTML erlaubt)';
$string['param_group_enrolmentkey'] = 'Einschreibeschlüssel für die Gruppe (optional)';
$string['param_group_visibility'] = 'Sichtbarkeit der Gruppe (0 = alle, 1 = Mitglieder, 2 = eigene, 3 = keine)';
$string['param_group_participation'] = 'Teilnahme-Modus (1 = aktiviert, 0 = deaktiviert)';
$string['param_group_idnumber'] = 'ID-Nummer der Gruppe (optional)';
$string['param_groupid'] = 'Gruppen-ID';
$string['param_groupid_update'] = 'ID der zu aktualisierenden Gruppe';
$string['param_groupid_delete'] = 'ID der zu löschenden Gruppe';
$string['param_userid'] = 'Benutzer-ID';
$string['return_groupid'] = 'ID der neu erstellten Gruppe';
$string['success_group_created'] = 'Gruppe erfolgreich erstellt.';
$string['success_group_updated'] = 'Gruppe erfolgreich aktualisiert.';
$string['success_group_deleted'] = 'Gruppe erfolgreich gelöscht.';
$string['success_member_added'] = 'Benutzer erfolgreich zur Gruppe hinzugefügt.';
$string['success_member_removed'] = 'Benutzer erfolgreich aus der Gruppe entfernt.';
$string['error_group_not_in_course'] = 'Die Gruppe (ID {$a->groupid}) gehört nicht zum Kurs (ID {$a->courseid}).';
$string['error_user_not_enrolled'] = 'Der Benutzer (ID {$a->userid}) ist nicht im Kurs (ID {$a->courseid}) eingeschrieben.';
$string['service_create_group'] = 'Erstellt eine Gruppe in einem Kurs.';
$string['service_update_group'] = 'Aktualisiert eine Gruppe in einem Kurs.';
$string['service_delete_group'] = 'Löscht eine Gruppe aus einem Kurs.';
$string['service_add_member_to_group'] = 'Fügt einen Benutzer zu einer Gruppe hinzu.';
$string['service_remove_member_from_group'] = 'Entfernt einen Benutzer aus einer Gruppe.';

// Choicegroup (Gruppenwahl) - erstellen / aktualisieren / löschen.
$string['param_choicegroup_name'] = 'Name der Gruppenwahl-Aktivität';
$string['param_choicegroup_groupid'] = 'Eine Gruppen-ID, die als Auswahlmöglichkeit angeboten wird';
$string['param_choicegroup_groupids'] = 'Liste der Gruppen-IDs, die als Auswahlmöglichkeiten angeboten werden';
$string['param_choicegroup_multipleenrollments'] = 'Einschreibung in mehrere Gruppen erlauben (1 = ja, 0 = nein)';
$string['param_choicegroup_showresults'] = 'Ergebnisse anzeigen (0 = nie, 1 = nach Antwort, 2 = nach Schließung, 3 = immer)';
$string['param_choicegroup_allowupdate'] = 'Auswahl ändern erlauben (1 = ja, 0 = nein)';
$string['param_choicegroup_timeopen'] = 'Öffnungszeit als Unix-Timestamp (0 = sofort)';
$string['param_choicegroup_timeclose'] = 'Schließungszeit als Unix-Timestamp (0 = kein Limit)';
$string['param_cmid_choicegroup'] = 'Course-Module-ID der Gruppenwahl-Aktivität';
$string['param_cmid_choicegroup_delete'] = 'Course-Module-ID der zu löschenden Gruppenwahl-Aktivität';
$string['return_choicegroupid'] = 'ID der neu erstellten Gruppenwahl-Aktivität';
$string['error_choicegroup_min_groups'] = 'Eine Gruppenwahl-Aktivität benötigt mindestens eine Gruppe.';
$string['error_choicegroup_not_in_course'] = 'Die Gruppenwahl (CM-ID {$a->cmid}) gehört nicht zum Kurs (ID {$a->courseid}).';
$string['success_choicegroup_created'] = 'Gruppenwahl-Aktivität erfolgreich erstellt.';
$string['success_choicegroup_updated'] = 'Gruppenwahl-Aktivität erfolgreich aktualisiert.';
$string['success_choicegroup_deleted'] = 'Gruppenwahl-Aktivität erfolgreich gelöscht.';
$string['service_create_choicegroup'] = 'Erstellt eine Gruppenwahl-Aktivität in einem Kursabschnitt.';
$string['service_update_choicegroup'] = 'Aktualisiert eine Gruppenwahl-Aktivität.';
$string['service_delete_choicegroup'] = 'Löscht eine Gruppenwahl-Aktivität aus einem Kurs.';

// Label (Textfeld) - erstellen / aktualisieren / löschen.
$string['param_label_name'] = 'Name des Textfelds (optional; wird aus dem Inhalt abgeleitet, wenn leer)';
$string['param_label_intro'] = 'Inhalt des Textfelds (HTML erlaubt)';
$string['param_cmid_label'] = 'Course-Module-ID des Textfeld-Aktivität';
$string['param_cmid_label_delete'] = 'Course-Module-ID der zu löschenden Textfeld-Aktivität';
$string['error_label_not_in_course'] = 'Die Textfeld-Aktivität gehört nicht zum angegebenen Kurs.';
$string['success_label_deleted'] = 'Textfeld-Aktivität erfolgreich gelöscht.';
$string['service_create_label'] = 'Erstellt ein Textfeld (Label) in einem Kursabschnitt.';
$string['service_update_label'] = 'Aktualisiert ein Textfeld (Inhalt und/oder Position).';
$string['service_delete_label'] = 'Löscht ein Textfeld aus einem Kurs.';

// Datei-Ressource (Einzeldatei-Aktivität "resource").
$string['param_cmid_resource'] = 'Course-Module-ID der Datei-Ressourcen-Aktivität';
$string['param_resource_name'] = 'Anzeigename der Datei-Ressourcen-Aktivität';
$string['param_resource_filename'] = 'Name der gespeicherten Datei';
$string['param_resource_filesize'] = 'Größe der gespeicherten Datei in Bytes';
$string['param_resource_contenthash'] = 'SHA-1-Inhaltshash der gespeicherten Datei (Moodle-File-Storage-Hash)';
$string['return_found'] = 'Ob die Aktivität gefunden wurde (false, wenn sie gelöscht wurde)';

// GET-Endpunkte.
$string['service_get_question'] = 'Gibt Fragendetails (multichoice) anhand von Kurs-ID, Quiz-ID und Fragen-ID zurück.';
$string['service_get_resource_file'] = 'Gibt die gespeicherte Datei (Name, Größe, SHA-1-Inhaltshash) einer Ressourcen-Aktivität anhand von Kurs-ID und CM-ID zurück.';

// Universelles Modul-Löschen.
$string['param_cmid_delete'] = 'Course-Module-ID der zu löschenden Aktivität';
$string['error_cm_not_in_course'] = 'Das Course-Modul (CM-ID {$a->cmid}) gehört nicht zum Kurs (ID {$a->courseid}).';
$string['success_module_deleted'] = 'Aktivität erfolgreich gelöscht.';
$string['service_delete_module'] = 'Löscht ein beliebiges Course-Modul anhand von Kurs-ID und CM-ID.';
