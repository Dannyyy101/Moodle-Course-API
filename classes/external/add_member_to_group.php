<?php

namespace local_courseapi\external;

defined("MOODLE_INTERNAL") || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class add_member_to_group extends external_api
{
    public static function execute_parameters()
    {
        return new external_function_parameters([
            'groupid' => new external_value(PARAM_INT, get_string('param_groupid', 'local_courseapi')),
            'userid' => new external_value(PARAM_INT, get_string('param_userid', 'local_courseapi')),
        ]);
    }

    public static function execute($groupid, $userid)
    {
        global $CFG, $DB;

        require_once $CFG->dirroot . '/group/lib.php';

        $params = self::validate_parameters(self::execute_parameters(), [
            'groupid' => $groupid,
            'userid' => $userid,
        ]);

        $group = $DB->get_record('groups', ['id' => $params['groupid']], '*', MUST_EXIST);
        $context = \context_course::instance($group->courseid);
        self::validate_context($context);

        require_capability('moodle/course:managegroups', $context);

        // Ensure the user is enrolled in the course.
        if (!\is_enrolled($context, $params['userid'])) {
            throw new \invalid_parameter_exception(
                get_string(
                    'error_user_not_enrolled',
                    'local_courseapi',
                    (object) ['userid' => $params['userid'], 'courseid' => $group->courseid]
                )
            );
        }

        \groups_add_member($group->id, $params['userid']);

        return [
            'success' => true,
            'message' => get_string('success_member_added', 'local_courseapi'),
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
