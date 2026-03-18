<?php
namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use core_external\external_single_structure;

class get_courses extends external_api {

    /**
     * 1. Definiert die Parameter, die die API erwartet.
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            // Ein optionaler Parameter. Standardwert ist 0.
            'categoryid' => new external_value(PARAM_INT, 'Kategorie ID zum Filtern (0 für alle)', VALUE_DEFAULT, 0)
        ]);
    }

    /**
     * 2. Die eigentliche Logik der Schnittstelle.
     */
    public static function execute($categoryid) {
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
                'id'        => $course->id,
                'fullname'  => $course->fullname,
                'shortname' => $course->shortname,
            ];
        }

        return $result;
    }

    /**
     * 3. Definiert die exakte Struktur der Rückgabedaten.
     */
    public static function execute_returns() {
        // Wir geben ein Array (multiple_structure) von Objekten (single_structure) zurück
        return new external_multiple_structure(
            new external_single_structure([
                'id'        => new external_value(PARAM_INT, 'Die ID des Kurses'),
                'fullname'  => new external_value(PARAM_TEXT, 'Der volle Name des Kurses'),
                'shortname' => new external_value(PARAM_TEXT, 'Der Kurzname des Kurses'),
            ])
        );
    }
}