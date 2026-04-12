<?php

namespace local_courseapi\external;

defined("MOODLE_INTERNAL") || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class delete_question extends external_api
{
    public static function execute_parameters()
    {
        return new external_function_parameters([
            "courseid" => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            "quizid" => new external_value(PARAM_INT, get_string('param_quizid', 'local_courseapi')),
            "questionid" => new external_value(PARAM_INT, get_string('param_questionid_delete', 'local_courseapi')),
        ]);
    }

    public static function execute($courseid, $quizid, $questionid)
    {
        global $CFG, $DB;

        require_once $CFG->dirroot . "/mod/quiz/lib.php";
        require_once $CFG->dirroot . "/mod/quiz/locallib.php";
        require_once $CFG->dirroot . "/course/lib.php";
        require_once $CFG->libdir . "/questionlib.php";

        $params = self::validate_parameters(self::execute_parameters(), [
            "courseid" => $courseid,
            "quizid" => $quizid,
            "questionid" => $questionid,
        ]);

        // Kurs laden und validieren
        $course = \get_course($params["courseid"]);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        require_capability("moodle/course:manageactivities", $context);

        // Quiz prüfen und sicherstellen, dass es zum Kurs gehört
        $quiz = $DB->get_record('quiz', ['id' => $params["quizid"]], '*', MUST_EXIST);
        if ((int) $quiz->course !== (int) $course->id) {
            throw new \invalid_parameter_exception(
                get_string('error_quiz_not_in_course', 'local_courseapi', (object) ['quizid' => $params['quizid'], 'courseid' => $params['courseid']])
            );
        }

        // Frage prüfen
        $question = $DB->get_record('question', ['id' => $params["questionid"]], '*', MUST_EXIST);

        // Course Module laden
        $cm = \get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);

        // Slot finden, der diese Frage im Quiz referenziert
        $sql = "SELECT qs.slot
                  FROM {quiz_slots} qs
                  JOIN {question_references} qr ON qr.itemid = qs.id
                       AND qr.component = 'mod_quiz'
                       AND qr.questionarea = 'slot'
                  JOIN {question_versions} qv ON qv.questionbankentryid = qr.questionbankentryid
                 WHERE qs.quizid = :quizid
                   AND qv.questionid = :questionid";

        $slot = $DB->get_record_sql($sql, [
            'quizid' => $params["quizid"],
            'questionid' => $params["questionid"],
        ]);

        if (!$slot) {
            throw new \invalid_parameter_exception(
                get_string('error_question_not_in_quiz', 'local_courseapi', (object) ['questionid' => $params['questionid'], 'quizid' => $params['quizid']])
            );
        }

        // Quiz-Struktur laden und Slot entfernen
        $quizobj = \mod_quiz\quiz_settings::create($quiz->id);
        $structure = \mod_quiz\structure::create_for_quiz($quizobj);
        $structure->remove_slot($slot->slot);

        // Frage aus der Question Bank löschen
        // (wird nur versteckt, falls sie noch anderweitig referenziert wird)
        \question_delete_question($params["questionid"]);

        // Quiz-Bewertung aktualisieren
        $quizobj->get_grade_calculator()->recompute_quiz_sumgrades();

        return [
            "success" => true,
            "message" => get_string('success_question_deleted', 'local_courseapi'),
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
