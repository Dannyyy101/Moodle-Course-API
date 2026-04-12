<?php
namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use core_external\external_single_structure;

class get_courses extends external_api
{

    /**
     * 1. Definiert die Parameter, die die API erwartet.
     */
    public static function execute_parameters()
    {
        return new external_function_parameters([
            'categoryid' => new external_value(PARAM_INT, get_string('param_categoryid', 'local_courseapi'), VALUE_DEFAULT, 0)
        ]);
    }

    /**
     * 2. Die eigentliche Logik der Schnittstelle.
     */
    public static function execute($categoryid)
    {
        global $DB;

        // A. Eingabeparameter mit der Definition aus execute_parameters() abgleichen
        $params = self::validate_parameters(self::execute_parameters(), [
            'categoryid' => $categoryid
        ]);

        // B. Sicherheitscheck: Kontext validieren (hier das gesamte System)
        $context = \context_system::instance();
        self::validate_context($context);

        // Optional: Prüfen, ob der User das Recht hat, Kurslisten zu sehen
        require_capability('moodle/category:viewcourselist', $context);

        // C. Datenbankabfrage aufbauen
        $conditions = [];
        if ($params['categoryid'] > 0) {
            $conditions['category'] = $params['categoryid'];
        }

        // Nur sichtbare Kurse abrufen
        $conditions['visible'] = 1;

        // $DB->get_records() holt die Daten (Tabelle 'course')
        $courses = $DB->get_records('course', $conditions, 'fullname ASC', 'id, fullname, shortname');

        // D. Daten für die Rückgabe formatieren
        $result = [];
        foreach ($courses as $course) {
            $result[] = [
                'id' => $course->id,
                'fullname' => $course->fullname,
                'shortname' => $course->shortname,
            ];
        }

        return $result;
    }

    /**
     * 3. Definiert die exakte Struktur der Rückgabedaten.
     */
    public static function execute_returns()
    {
        // Wir geben ein Array (multiple_structure) von Objekten (single_structure) zurück
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, get_string('return_course_id', 'local_courseapi')),
                'fullname' => new external_value(PARAM_TEXT, get_string('return_course_fullname', 'local_courseapi')),
                'shortname' => new external_value(PARAM_TEXT, get_string('return_course_shortname', 'local_courseapi')),
            ])
        );
    }
}