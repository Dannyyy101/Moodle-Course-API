<?php
namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use core_external\external_single_structure;

class add_choice_to_section extends external_api {

    /**
     * 1. Definiert die Parameter, die die API erwartet.
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'courseid'   => new external_value(PARAM_INT,  'ID des Kurses'),
            'sectionnum' => new external_value(PARAM_INT,  'Abschnittsnummer (0-basiert)'),
            'name'       => new external_value(PARAM_TEXT, 'Name der Choice-Aktivität'),
            'intro'      => new external_value(PARAM_RAW,  'Beschreibung (HTML erlaubt)', VALUE_DEFAULT, ''),
            'options'    => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Eine Antwortmöglichkeit'),
                'Liste der Antwortmöglichkeiten'
            ),
            'allowmultiple' => new external_value(PARAM_BOOL, 'Mehrfachauswahl erlauben', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * 2. Die eigentliche Logik der Schnittstelle.
     */
    public static function execute($courseid, $sectionnum, $name, $intro, $options, $allowmultiple) {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/choice/lib.php');

        // A. Eingabeparameter validieren
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid'      => $courseid,
            'sectionnum'    => $sectionnum,
            'name'          => $name,
            'intro'         => $intro,
            'options'       => $options,
            'allowmultiple' => $allowmultiple,
        ]);

        // B. Kurs laden und Kontext validieren
        $course = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        // Berechtigung prüfen: Aktivitäten im Kurs verwalten
        require_capability('moodle/course:manageactivities', $context);

        // C. Mindestens zwei Antwortmöglichkeiten erforderlich
        if (count($params['options']) < 2) {
            throw new \invalid_parameter_exception('Eine Choice-Aktivität benötigt mindestens zwei Antwortmöglichkeiten.');
        }

        // D. Choice-Instanz-Objekt aufbauen
        $choice                = new \stdClass();
        $choice->course        = $course->id;
        $choice->name          = $params['name'];
        $choice->intro         = $params['intro'];
        $choice->introformat   = FORMAT_HTML;
        $choice->option        = $params['options'];
        $choice->allowmultiple = (int) $params['allowmultiple'];
        $choice->showresults   = 1;
        $choice->allowupdate   = 0;
        $choice->showunanswered = 0;
        $choice->limitanswers  = 0;
        $choice->timeopen      = 0;
        $choice->timeclose     = 0;
        $choice->timecreated   = time();
        $choice->timemodified  = time();

        // E. Choice-Instanz in der DB anlegen (direkt über choice_add_instance)
        $choiceid = \choice_add_instance($choice, null);

        // F. course_modules-Eintrag erstellen
        $cm                    = new \stdClass();
        $cm->course            = $course->id;
        $cm->module            = $DB->get_field('modules', 'id', ['name' => 'choice'], MUST_EXIST);
        $cm->instance          = $choiceid;
        $cm->visible           = 1;
        $cm->visibleoncoursepage = 1;
        $cm->groupmode         = 0;
        $cm->groupingid        = 0;
        $cm->completion        = 0;
        $cm->added             = time();
        $cmid = $DB->insert_record('course_modules', $cm);

        // G. Modul zum Abschnitt hinzufügen und Cache aktualisieren
        \course_add_cm_to_section($course->id, $cmid, $params['sectionnum']);
        \rebuild_course_cache($course->id, true);

        return [
            'cmid'    => (int) $cmid,
            'visible' => true,
        ];
    }

    /**
     * 3. Definiert die exakte Struktur der Rückgabedaten.
     */
    public static function execute_returns() {
        return new external_single_structure([
            'cmid'    => new external_value(PARAM_INT,  'ID des neuen Course-Moduls'),
            'visible' => new external_value(PARAM_BOOL, 'Sichtbarkeit des Moduls'),
        ]);
    }
}
