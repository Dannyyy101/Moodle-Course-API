<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;
use core_external\external_multiple_structure;

class get_choice extends external_api
{
    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'cmid'     => new external_value(PARAM_INT, get_string('param_cmid_choice', 'local_courseapi')),
        ]);
    }

    public static function execute(int $courseid, int $cmid): array
    {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'cmid'     => $cmid,
        ]);

        $course  = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $cm     = get_coursemodule_from_id('choice', $params['cmid'], $course->id, false, MUST_EXIST);
        $choice = $DB->get_record('choice', ['id' => $cm->instance], '*', MUST_EXIST);

        $section_record = $DB->get_record('course_sections', ['id' => $cm->section], 'section', MUST_EXIST);

        $option_records = $DB->get_records('choice_options', ['choiceid' => $choice->id], 'id ASC', 'text');
        $options = array_values(array_map(fn($r) => $r->text, $option_records));

        return [
            'cmid'          => (int) $cm->id,
            'name'          => $choice->name,
            'intro'         => $choice->intro ?? '',
            'options'       => $options,
            'allowmultiple' => (int) $choice->allowmultiple,
            'section'       => (int) $section_record->section,
            'visible'       => (int) $cm->visible,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'cmid'          => new external_value(PARAM_INT,  get_string('return_cmid', 'local_courseapi')),
            'name'          => new external_value(PARAM_TEXT, get_string('param_choice_name', 'local_courseapi')),
            'intro'         => new external_value(PARAM_RAW,  get_string('param_intro_html', 'local_courseapi')),
            'options'       => new external_multiple_structure(
                                   new external_value(PARAM_TEXT, get_string('param_choice_option', 'local_courseapi'))
                               ),
            'allowmultiple' => new external_value(PARAM_INT,  get_string('param_choice_allowmultiple', 'local_courseapi')),
            'section'       => new external_value(PARAM_INT,  get_string('param_section_target', 'local_courseapi')),
            'visible'       => new external_value(PARAM_INT,  get_string('param_visible', 'local_courseapi')),
        ]);
    }
}
