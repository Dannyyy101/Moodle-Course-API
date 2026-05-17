<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class get_quiz extends external_api
{
    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'quizid'   => new external_value(PARAM_INT, get_string('param_quizid', 'local_courseapi')),
        ]);
    }

    public static function execute(int $courseid, int $quizid): array
    {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/quiz/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'quizid'   => $quizid,
        ]);

        $course  = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $quiz = $DB->get_record('quiz', ['id' => $params['quizid'], 'course' => $params['courseid']], '*', MUST_EXIST);
        $cm   = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);

        $section_record = $DB->get_record('course_sections', ['id' => $cm->section], 'section', MUST_EXIST);

        return [
            'quizid'           => (int) $quiz->id,
            'cmid'             => (int) $cm->id,
            'name'             => $quiz->name,
            'intro'            => $quiz->intro ?? '',
            'quizpassword'     => $quiz->quizpassword ?? '',
            'timeopen'         => (int) $quiz->timeopen,
            'timeclose'        => (int) $quiz->timeclose,
            'timelimit'        => (int) $quiz->timelimit,
            'attempts'         => (int) $quiz->attempts,
            'grademethod'      => (int) $quiz->grademethod,
            'questionsperpage' => (int) $quiz->questionsperpage,
            'navmethod'        => $quiz->navmethod ?? 'free',
            'section'          => (int) $section_record->section,
            'visible'          => (int) $cm->visible,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'quizid'           => new external_value(PARAM_INT,  get_string('param_quizid', 'local_courseapi')),
            'cmid'             => new external_value(PARAM_INT,  get_string('return_cmid', 'local_courseapi')),
            'name'             => new external_value(PARAM_TEXT, get_string('param_quiz_name', 'local_courseapi')),
            'intro'            => new external_value(PARAM_RAW,  get_string('param_intro_html', 'local_courseapi')),
            'quizpassword'     => new external_value(PARAM_TEXT, get_string('param_quiz_password', 'local_courseapi')),
            'timeopen'         => new external_value(PARAM_INT,  get_string('param_quiz_timeopen', 'local_courseapi')),
            'timeclose'        => new external_value(PARAM_INT,  get_string('param_quiz_timeclose', 'local_courseapi')),
            'timelimit'        => new external_value(PARAM_INT,  get_string('param_quiz_timelimit', 'local_courseapi')),
            'attempts'         => new external_value(PARAM_INT,  get_string('param_quiz_attempts', 'local_courseapi')),
            'grademethod'      => new external_value(PARAM_INT,  get_string('param_quiz_grademethod', 'local_courseapi')),
            'questionsperpage' => new external_value(PARAM_INT,  get_string('param_quiz_questionsperpage', 'local_courseapi')),
            'navmethod'        => new external_value(PARAM_ALPHA, get_string('param_quiz_navmethod', 'local_courseapi')),
            'section'          => new external_value(PARAM_INT,  get_string('param_quiz_section', 'local_courseapi')),
            'visible'          => new external_value(PARAM_INT,  get_string('param_visible', 'local_courseapi')),
        ]);
    }
}
