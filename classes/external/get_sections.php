<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use core_external\external_single_structure;

class get_sections extends external_api
{
    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
        ]);
    }

    public static function execute(int $courseid): array
    {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
        ]);

        $course  = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:view', $context);

        $rows = $DB->get_records('course_sections', ['course' => $params['courseid']], 'section ASC');

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'id'      => (int) $row->id,
                'section' => (int) $row->section,
                'name'    => $row->name ?? '',
                'summary' => $row->summary ?? '',
                'visible' => (int) $row->visible,
            ];
        }

        return $result;
    }

    public static function execute_returns(): external_multiple_structure
    {
        return new external_multiple_structure(
            new external_single_structure([
                'id'      => new external_value(PARAM_INT,  'Section database ID'),
                'section' => new external_value(PARAM_INT,  'Section order number (0-based)'),
                'name'    => new external_value(PARAM_TEXT, 'Section name'),
                'summary' => new external_value(PARAM_RAW,  'Section summary HTML'),
                'visible' => new external_value(PARAM_INT,  'Visibility (1=visible, 0=hidden)'),
            ])
        );
    }
}
