<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class update_label extends external_api
{

    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid'          => new external_value(PARAM_INT,  get_string('param_courseid', 'local_courseapi')),
            'cmid'              => new external_value(PARAM_INT,  get_string('param_cmid_label', 'local_courseapi')),
            'intro'             => new external_value(PARAM_RAW,  get_string('param_label_intro', 'local_courseapi')),
            'name'              => new external_value(PARAM_TEXT, get_string('param_label_name', 'local_courseapi'), VALUE_DEFAULT, ''),
            'section'           => new external_value(PARAM_INT,  get_string('param_section_target', 'local_courseapi'), VALUE_DEFAULT, 0),
            'previousElementId' => new external_value(PARAM_INT,  get_string('param_previouselementid', 'local_courseapi'), VALUE_DEFAULT, 0),
            'visible'           => new external_value(PARAM_INT,  get_string('param_visible', 'local_courseapi'), VALUE_DEFAULT, 1),
        ]);
    }

    public static function execute(
        int $courseid,
        int $cmid,
        string $intro,
        string $name = '',
        int $section = 0,
        int $previousElementId = 0,
        int $visible = 1
    ): array {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/label/lib.php');
        require_once($CFG->dirroot . '/course/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid'          => $courseid,
            'cmid'              => $cmid,
            'intro'             => $intro,
            'name'              => $name,
            'section'           => $section,
            'previousElementId' => $previousElementId,
            'visible'           => $visible,
        ]);

        $course  = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $cm          = get_coursemodule_from_id('label', $params['cmid'], $course->id, false, MUST_EXIST);
        $labelrecord = $DB->get_record('label', ['id' => $cm->instance], '*', MUST_EXIST);

        if ((int) $labelrecord->course !== (int) $course->id) {
            throw new \invalid_parameter_exception(get_string('error_label_not_in_course', 'local_courseapi'));
        }

        // Section / ordering logic (mirrors update_choice).
        $current_section    = $DB->get_record('course_sections', ['id' => $cm->section], 'id, section', MUST_EXIST);
        $target_section_num = $params['section'] > 0 ? $params['section'] : $current_section->section;
        $needs_moving       = false;
        $beforecm           = null;

        if (!empty($params['previousElementId'])) {
            $section_for_seq = $DB->get_record('course_sections', [
                'section' => $target_section_num,
                'course'  => $course->id,
            ], 'sequence', MUST_EXIST);
            $sequence = array_values(array_filter(
                explode(',', $section_for_seq->sequence),
                fn($id) => trim($id) !== '' && (int)$id !== $cm->id
            ));
            $pos      = array_search((string) $params['previousElementId'], $sequence);
            if ($pos !== false && isset($sequence[$pos + 1])) {
                $beforecm = get_coursemodule_from_id('', (int)$sequence[$pos + 1], $course->id, false, MUST_EXIST);
            } else {
                $beforecm = null;
            }
            $needs_moving = true;
        }

        if ($params['section'] > 0 && $params['section'] != $current_section->section) {
            $needs_moving = true;
        }

        if ($needs_moving) {
            $target_section = $DB->get_record('course_sections', [
                'section' => $target_section_num,
                'course'  => $course->id,
            ], '*', MUST_EXIST);
            moveto_module($cm, $target_section, $beforecm);
            $cm->section = $target_section->id;
        }

        // Update label fields.
        $labelrecord->name         = $params['name'];
        $labelrecord->intro        = $params['intro'];
        $labelrecord->introformat  = FORMAT_HTML;
        $labelrecord->instance     = $labelrecord->id;
        $labelrecord->coursemodule = $cm->id;
        \label_update_instance($labelrecord);

        if ($cm->visible != $params['visible']) {
            \set_coursemodule_visible($cm->id, $params['visible']);
        }

        \rebuild_course_cache($course->id, true);

        return [
            'success'   => true,
            'cmid'      => (int) $cm->id,
            'sectionid' => (int) $cm->section,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'success'   => new external_value(PARAM_BOOL, get_string('return_success', 'local_courseapi')),
            'cmid'      => new external_value(PARAM_INT,  get_string('return_cmid', 'local_courseapi')),
            'sectionid' => new external_value(PARAM_INT,  get_string('return_sectionid', 'local_courseapi')),
        ]);
    }
}
