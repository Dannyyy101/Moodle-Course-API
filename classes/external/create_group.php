<?php

namespace local_courseapi\external;

defined("MOODLE_INTERNAL") || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class create_group extends external_api
{
    public static function execute_parameters()
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'name' => new external_value(PARAM_TEXT, get_string('param_group_name', 'local_courseapi')),
            'description' => new external_value(PARAM_RAW, get_string('param_group_description', 'local_courseapi'), VALUE_DEFAULT, ''),
            'enrolmentkey' => new external_value(PARAM_RAW, get_string('param_group_enrolmentkey', 'local_courseapi'), VALUE_DEFAULT, ''),
            'visibility' => new external_value(PARAM_INT, get_string('param_group_visibility', 'local_courseapi'), VALUE_DEFAULT, 0),
            'participation' => new external_value(PARAM_INT, get_string('param_group_participation', 'local_courseapi'), VALUE_DEFAULT, 1),
            'idnumber' => new external_value(PARAM_RAW, get_string('param_group_idnumber', 'local_courseapi'), VALUE_DEFAULT, ''),
        ]);
    }

    public static function execute($courseid, $name, $description = '', $enrolmentkey = '', $visibility = 0, $participation = 1, $idnumber = '')
    {
        global $CFG;

        require_once $CFG->dirroot . '/group/lib.php';

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'name' => $name,
            'description' => $description,
            'enrolmentkey' => $enrolmentkey,
            'visibility' => $visibility,
            'participation' => $participation,
            'idnumber' => $idnumber,
        ]);

        $course = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        require_capability('moodle/course:managegroups', $context);

        $data = new \stdClass();
        $data->courseid = $course->id;
        $data->name = $params['name'];
        $data->description = $params['description'];
        $data->descriptionformat = FORMAT_HTML;
        $data->enrolmentkey = $params['enrolmentkey'];
        $data->visibility = $params['visibility'];
        $data->participation = $params['participation'];
        $data->idnumber = $params['idnumber'];

        $groupid = \groups_create_group($data);

        return [
            'groupid' => $groupid,
            'success' => true,
            'message' => get_string('success_group_created', 'local_courseapi'),
        ];
    }

    public static function execute_returns()
    {
        return new external_single_structure([
            'groupid' => new external_value(PARAM_INT, get_string('return_groupid', 'local_courseapi')),
            'success' => new external_value(PARAM_BOOL, get_string('return_success', 'local_courseapi')),
            'message' => new external_value(PARAM_TEXT, get_string('return_message', 'local_courseapi')),
        ]);
    }
}
