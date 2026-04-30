<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class delete_module extends external_api
{
    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'cmid'     => new external_value(PARAM_INT, get_string('param_cmid_delete', 'local_courseapi')),
        ]);
    }

    public static function execute(int $courseid, int $cmid): array
    {
        global $CFG, $DB;

        require_once $CFG->dirroot . '/course/lib.php';

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'cmid'     => $cmid,
        ]);

        $course  = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        require_capability('moodle/course:manageactivities', $context);

        // Load the course module without restricting to a specific module type.
        $cm = get_coursemodule_from_id('', $params['cmid'], $course->id, false, MUST_EXIST);

        // Verify the course module actually belongs to the given course.
        if ((int) $cm->course !== (int) $course->id) {
            throw new \invalid_parameter_exception(
                get_string('error_cm_not_in_course', 'local_courseapi',
                    (object) ['cmid' => $params['cmid'], 'courseid' => $params['courseid']])
            );
        }

        \course_delete_module($cm->id);
        \rebuild_course_cache($course->id, true);

        return [
            'success' => true,
            'message' => get_string('success_module_deleted', 'local_courseapi'),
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
