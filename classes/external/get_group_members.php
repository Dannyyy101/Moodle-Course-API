<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;

class get_group_members extends external_api
{
    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'groupid'  => new external_value(PARAM_INT, get_string('param_groupid', 'local_courseapi')),
        ]);
    }

    public static function execute(int $courseid, int $groupid): array
    {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'groupid'  => $groupid,
        ]);

        $course  = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:managegroups', $context);

        // Verify group belongs to this course.
        $group = $DB->get_record('groups', ['id' => $params['groupid'], 'courseid' => $params['courseid']], 'id', MUST_EXIST);

        $member_records = $DB->get_records('groups_members', ['groupid' => $group->id], '', 'userid');
        $userids = array_values(array_map(fn($r) => (int) $r->userid, $member_records));

        return $userids;
    }

    public static function execute_returns(): external_multiple_structure
    {
        return new external_multiple_structure(
            new external_value(PARAM_INT, get_string('param_userid', 'local_courseapi'))
        );
    }
}
