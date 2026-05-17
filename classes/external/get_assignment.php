<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class get_assignment extends external_api
{
    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'cmid'     => new external_value(PARAM_INT, get_string('param_cmid_assign', 'local_courseapi')),
        ]);
    }

    public static function execute(int $courseid, int $cmid): array
    {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/assign/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'cmid'     => $cmid,
        ]);

        $course  = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $cm     = get_coursemodule_from_id('assign', $params['cmid'], $course->id, false, MUST_EXIST);
        $assign = $DB->get_record('assign', ['id' => $cm->instance], '*', MUST_EXIST);

        $section_record = $DB->get_record('course_sections', ['id' => $cm->section], 'section', MUST_EXIST);

        // Retrieve submission plugin settings.
        $get_plugin_val = function (string $plugin, string $name) use ($DB, $assign) {
            return $DB->get_field('assign_plugin_config', 'value', [
                'assignment' => $assign->id,
                'plugin'     => $plugin,
                'subtype'    => 'assignsubmission',
                'name'       => $name,
            ]);
        };

        $file_enabled       = (bool) $get_plugin_val('file', 'enabled');
        $onlinetext_enabled = (bool) $get_plugin_val('onlinetext', 'enabled');

        $types = [];
        if ($onlinetext_enabled) {
            $types[] = 'onlinetext';
        }
        if ($file_enabled) {
            $types[] = 'file';
        }
        if (empty($types)) {
            $types[] = 'onlinetext';
        }

        $maxfiles = (int) ($get_plugin_val('file', 'maxfilesubmissions') ?: 1);
        $maxbytes = (int) ($get_plugin_val('file', 'maxsizebytes') ?: 0);

        return [
            'cmid'                     => (int) $cm->id,
            'name'                     => $assign->name,
            'intro'                    => $assign->intro ?? '',
            'duedate'                  => (int) $assign->duedate,
            'allowsubmissionsfromdate' => (int) $assign->allowsubmissionsfromdate,
            'maxbytes'                 => $maxbytes,
            'maxfilesubmissions'       => $maxfiles,
            'submissiontypes'          => implode(',', $types),
            'section'                  => (int) $section_record->section,
            'visible'                  => (int) $cm->visible,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'cmid'                     => new external_value(PARAM_INT,  get_string('return_cmid', 'local_courseapi')),
            'name'                     => new external_value(PARAM_TEXT, get_string('param_assign_name', 'local_courseapi')),
            'intro'                    => new external_value(PARAM_RAW,  get_string('param_assign_intro', 'local_courseapi')),
            'duedate'                  => new external_value(PARAM_INT,  get_string('param_assign_duedate', 'local_courseapi')),
            'allowsubmissionsfromdate' => new external_value(PARAM_INT,  get_string('param_assign_allowsubmissionsfromdate', 'local_courseapi')),
            'maxbytes'                 => new external_value(PARAM_INT,  get_string('param_assign_maxbytes', 'local_courseapi')),
            'maxfilesubmissions'       => new external_value(PARAM_INT,  get_string('param_assign_maxfilesubmissions', 'local_courseapi')),
            'submissiontypes'          => new external_value(PARAM_TEXT, get_string('param_assign_submissiontypes', 'local_courseapi')),
            'section'                  => new external_value(PARAM_INT,  get_string('param_section_target', 'local_courseapi')),
            'visible'                  => new external_value(PARAM_INT,  get_string('param_visible', 'local_courseapi')),
        ]);
    }
}
