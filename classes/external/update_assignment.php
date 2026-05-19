<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class update_assignment extends external_api
{

    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'cmid' => new external_value(PARAM_INT, get_string('param_cmid_assign', 'local_courseapi')),
            'name' => new external_value(PARAM_TEXT, get_string('param_assign_name', 'local_courseapi')),
            'intro' => new external_value(PARAM_RAW, get_string('param_assign_intro', 'local_courseapi'), VALUE_DEFAULT, ''),
            'duedate' => new external_value(PARAM_INT, get_string('param_assign_duedate', 'local_courseapi'), VALUE_DEFAULT, 0),
            'allowsubmissionsfromdate' => new external_value(PARAM_INT, get_string('param_assign_allowsubmissionsfromdate', 'local_courseapi'), VALUE_DEFAULT, 0),
            'maxbytes' => new external_value(PARAM_INT, get_string('param_assign_maxbytes', 'local_courseapi'), VALUE_DEFAULT, 0),
            'maxfilesubmissions' => new external_value(PARAM_INT, get_string('param_assign_maxfilesubmissions', 'local_courseapi'), VALUE_DEFAULT, 1),
            'submissiontypes' => new external_value(PARAM_TEXT, get_string('param_assign_submissiontypes', 'local_courseapi'), VALUE_DEFAULT, 'onlinetext'),
            // Ordering.
            'section' => new external_value(PARAM_INT, get_string('param_section_target', 'local_courseapi'), VALUE_DEFAULT, 0),
            'previousElementId' => new external_value(PARAM_INT, get_string('param_previouselementid', 'local_courseapi'), VALUE_DEFAULT, 0),
            'visible' => new external_value(PARAM_INT, get_string('param_visible', 'local_courseapi'), VALUE_DEFAULT, 1),
        ]);
    }

    public static function execute(
        int $courseid,
        int $cmid,
        string $name,
        string $intro = '',
        int $duedate = 0,
        int $allowsubmissionsfromdate = 0,
        int $maxbytes = 0,
        int $maxfilesubmissions = 1,
        string $submissiontypes = 'onlinetext',
        int $section = 0,
        int $previousElementId = 0,
        int $visible = 1
    ): array {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/assign/lib.php');
        require_once($CFG->dirroot . '/course/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'cmid' => $cmid,
            'name' => $name,
            'intro' => $intro,
            'duedate' => $duedate,
            'allowsubmissionsfromdate' => $allowsubmissionsfromdate,
            'maxbytes' => $maxbytes,
            'maxfilesubmissions' => $maxfilesubmissions,
            'submissiontypes' => $submissiontypes,
            'section' => $section,
            'previousElementId' => $previousElementId,
            'visible' => $visible,
        ]);

        // Load and validate.
        $course = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $cm = get_coursemodule_from_id('assign', $params['cmid'], $course->id, false, MUST_EXIST);
        $assign = $DB->get_record('assign', ['id' => $cm->instance], '*', MUST_EXIST);

        if ((int) $assign->course !== (int) $course->id) {
            throw new \invalid_parameter_exception(get_string('error_assign_not_in_course', 'local_courseapi'));
        }

        // Section / ordering logic (same pattern as update_quiz).
        $current_section = $DB->get_record('course_sections', ['id' => $cm->section], 'id, section', MUST_EXIST);
        $target_section_num = $params['section'] > 0 ? $params['section'] : $current_section->section;
        $needs_moving = false;
        $beforecm = null;

        if (!empty($params['previousElementId'])) {
            $section_for_seq = $DB->get_record('course_sections', [
                'section' => $target_section_num,
                'course'  => $course->id,
            ], 'sequence', MUST_EXIST);
            $sequence = array_values(array_filter(
                explode(',', $section_for_seq->sequence),
                fn($id) => trim($id) !== '' && (int)$id !== $cm->id
            ));
            $pos = array_search((string) $params['previousElementId'], $sequence);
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
                'course' => $course->id,
            ], '*', MUST_EXIST);

            moveto_module($cm, $target_section, $beforecm);
            $cm->section = $target_section->id;
        }

        // Parse submission types.
        $types = array_map('trim', explode(',', $params['submissiontypes']));
        $enableOnlineText = (int) in_array('onlinetext', $types);
        $enableFile = (int) in_array('file', $types);

        // Update assignment fields.
        // assign_update_instance() internally does $data->id = $data->instance,
        // so we must set instance to the real record ID before calling it.
        $assign->instance = $assign->id;
        $assign->name = $params['name'];
        $assign->intro = $params['intro'];
        $assign->introformat = FORMAT_HTML;
        $assign->duedate = $params['duedate'];
        $assign->allowsubmissionsfromdate = $params['allowsubmissionsfromdate'];
        $assign->timemodified = time();
        $assign->coursemodule = $cm->id;

        $assign->assignsubmission_file_enabled = $enableFile;
        $assign->assignsubmission_file_maxfiles = $params['maxfilesubmissions'];
        $assign->assignsubmission_file_maxsizebytes = $params['maxbytes'];
        $assign->assignsubmission_onlinetext_enabled = $enableOnlineText;

        \assign_update_instance($assign, null);

        // Visibility.
        if ($cm->visible != $params['visible']) {
            \set_coursemodule_visible($cm->id, $params['visible']);
        }

        \rebuild_course_cache($course->id, true);

        return [
            'success' => true,
            'cmid' => (int) $cm->id,
            'sectionid' => (int) $cm->section,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, get_string('return_success', 'local_courseapi')),
            'cmid' => new external_value(PARAM_INT, get_string('return_cmid', 'local_courseapi')),
            'sectionid' => new external_value(PARAM_INT, get_string('return_sectionid', 'local_courseapi')),
        ]);
    }
}
