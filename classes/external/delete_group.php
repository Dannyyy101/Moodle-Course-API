<?php

namespace local_courseapi\external;

defined("MOODLE_INTERNAL") || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class delete_group extends external_api
{
    public static function execute_parameters()
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'groupid' => new external_value(PARAM_INT, get_string('param_groupid_delete', 'local_courseapi')),
        ]);
    }

    public static function execute($courseid, $groupid)
    {
        global $CFG, $DB;

        require_once $CFG->dirroot . '/group/lib.php';

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'groupid' => $groupid,
        ]);

        $course = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        require_capability('moodle/course:managegroups', $context);

        $group = $DB->get_record('groups', ['id' => $params['groupid']], '*', MUST_EXIST);

        if ((int) $group->courseid !== (int) $course->id) {
            throw new \invalid_parameter_exception(
                get_string(
                    'error_group_not_in_course',
                    'local_courseapi',
                    (object) ['groupid' => $params['groupid'], 'courseid' => $params['courseid']]
                )
            );
        }

        \groups_delete_group($group->id);

        return [
            'success' => true,
            'message' => get_string('success_group_deleted', 'local_courseapi'),
        ];
    }

    public static function execute_returns()
    {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, get_string('return_success', 'local_courseapi')),
            'message' => new external_value(PARAM_TEXT, get_string('return_message', 'local_courseapi')),
        ]);
    }
}
