<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class get_group extends external_api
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

        $group = $DB->get_record('groups', ['id' => $params['groupid'], 'courseid' => $params['courseid']], '*', MUST_EXIST);

        return [
            'groupid'      => (int) $group->id,
            'courseid'     => (int) $group->courseid,
            'name'         => $group->name,
            'description'  => $group->description ?? '',
            'enrolmentkey' => $group->enrolmentkey ?? '',
            'visibility'   => (int) $group->visibility,
            'participation' => (int) $group->participation,
            'idnumber'     => $group->idnumber ?? '',
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'groupid'      => new external_value(PARAM_INT,  get_string('return_groupid', 'local_courseapi')),
            'courseid'     => new external_value(PARAM_INT,  get_string('param_courseid', 'local_courseapi')),
            'name'         => new external_value(PARAM_TEXT, get_string('param_group_name', 'local_courseapi')),
            'description'  => new external_value(PARAM_RAW,  get_string('param_group_description', 'local_courseapi')),
            'enrolmentkey' => new external_value(PARAM_TEXT, get_string('param_group_enrolmentkey', 'local_courseapi')),
            'visibility'   => new external_value(PARAM_INT,  get_string('param_group_visibility', 'local_courseapi')),
            'participation' => new external_value(PARAM_INT, get_string('param_group_participation', 'local_courseapi')),
            'idnumber'     => new external_value(PARAM_TEXT, get_string('param_group_idnumber', 'local_courseapi')),
        ]);
    }
}
