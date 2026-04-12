<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class delete_choice extends external_api
{

    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'cmid' => new external_value(PARAM_INT, get_string('param_cmid_choice_delete', 'local_courseapi')),
        ]);
    }

    public static function execute(int $courseid, int $cmid): array
    {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/choice/lib.php');
        require_once($CFG->dirroot . '/course/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'cmid' => $cmid,
        ]);

        $course = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $cm = get_coursemodule_from_id('choice', $params['cmid'], $course->id, false, MUST_EXIST);
        $choice = $DB->get_record('choice', ['id' => $cm->instance], '*', MUST_EXIST);

        if ((int) $choice->course !== (int) $course->id) {
            throw new \invalid_parameter_exception(get_string('error_choice_not_in_course', 'local_courseapi'));
        }

        \course_delete_module($cm->id);
        \rebuild_course_cache($course->id, true);

        return [
            'success' => true,
            'message' => get_string('success_choice_deleted', 'local_courseapi'),
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, get_string('return_success', 'local_courseapi')),
            'message' => new external_value(PARAM_TEXT, get_string('return_message', 'local_courseapi')),
        ]);
    }
}
