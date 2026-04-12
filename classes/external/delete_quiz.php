<?php

namespace local_courseapi\external;

defined("MOODLE_INTERNAL") || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class delete_quiz extends external_api
{
    public static function execute_parameters()
    {
        return new external_function_parameters([
            "courseid" => new external_value(PARAM_INT, get_string('param_quizid_course', 'local_courseapi')),
            "quizid" => new external_value(PARAM_INT, get_string('param_quizid_delete', 'local_courseapi')),
        ]);
    }

    public static function execute($courseid, $quizid)
    {
        global $CFG, $DB;

        require_once $CFG->dirroot . "/mod/quiz/lib.php";
        require_once $CFG->dirroot . "/course/lib.php";

        $params = self::validate_parameters(self::execute_parameters(), [
            "courseid" => $courseid,
            "quizid" => $quizid,
        ]);

        // Kurs laden und validieren
        $course = \get_course($params["courseid"]);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        require_capability("moodle/course:manageactivities", $context);

        // Quiz-Instanz prüfen
        $quiz = $DB->get_record('quiz', ['id' => $params["quizid"]], '*', MUST_EXIST);

        // Sicherstellen, dass das Quiz zum angegebenen Kurs gehört
        if ((int) $quiz->course !== (int) $course->id) {
            throw new \invalid_parameter_exception(
                get_string('error_quiz_not_in_course', 'local_courseapi', (object) ['quizid' => $params['quizid'], 'courseid' => $params['courseid']])
            );
        }

        // Course Module (cm) des Quizes finden
        $cm = \get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);

        // Quiz komplett löschen:
        // - quiz_delete_instance() löscht Versuche, Bewertungen, Slots, Referenzen
        // - question_delete_activity() löscht die Question Bank (Kategorien + Fragen im Modulkontext)
        // - Course Module und Sektionszuordnung werden entfernt
        \course_delete_module($cm->id);

        // Kurs-Cache neu aufbauen
        \rebuild_course_cache($course->id, true);

        return [
            "success" => true,
            "message" => get_string('success_quiz_deleted', 'local_courseapi'),
        ];
    }

    public static function execute_returns()
    {
        return new external_single_structure([
            "success" => new external_value(PARAM_BOOL, get_string('return_success', 'local_courseapi')),
            "message" => new external_value(PARAM_TEXT, get_string('return_message', 'local_courseapi')),
        ]);
    }
}
