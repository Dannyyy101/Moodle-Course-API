<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use core_external\external_single_structure;

class update_choice extends external_api
{

    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'cmid' => new external_value(PARAM_INT, get_string('param_cmid_choice', 'local_courseapi')),
            'name' => new external_value(PARAM_TEXT, get_string('param_choice_name', 'local_courseapi')),
            'intro' => new external_value(PARAM_RAW, get_string('param_intro_html', 'local_courseapi'), VALUE_DEFAULT, ''),
            'options' => new external_multiple_structure(
                new external_value(PARAM_TEXT, get_string('param_choice_option', 'local_courseapi')),
                get_string('param_choice_options', 'local_courseapi')
            ),
            'allowmultiple' => new external_value(PARAM_BOOL, get_string('param_choice_allowmultiple', 'local_courseapi'), VALUE_DEFAULT, false),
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
        array $options = [],
        bool $allowmultiple = false,
        int $section = 0,
        int $previousElementId = 0,
        int $visible = 1
    ): array {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/choice/lib.php');
        require_once($CFG->dirroot . '/course/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'cmid' => $cmid,
            'name' => $name,
            'intro' => $intro,
            'options' => $options,
            'allowmultiple' => $allowmultiple,
            'section' => $section,
            'previousElementId' => $previousElementId,
            'visible' => $visible,
        ]);

        // Load and validate.
        $course = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        $cm = get_coursemodule_from_id('choice', $params['cmid'], $course->id, false, MUST_EXIST);
        $choice = $DB->get_record('choice', ['id' => $cm->instance], '*', MUST_EXIST);

        if ((int) $choice->course !== (int) $course->id) {
            throw new \invalid_parameter_exception(get_string('error_choice_not_in_course', 'local_courseapi'));
        }

        if (count($params['options']) < 2) {
            throw new \invalid_parameter_exception(get_string('error_choice_min_options', 'local_courseapi'));
        }

        // Section / ordering logic.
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

        // Update choice fields.
        // choice_update_instance() internally does $choice->id = $choice->instance,
        // so we must set instance to the real choice record ID before calling it.
        $choice->instance = $choice->id;
        $choice->name = $params['name'];
        $choice->intro = $params['intro'];
        $choice->introformat = FORMAT_HTML;
        $choice->allowmultiple = (int) $params['allowmultiple'];
        $choice->timemodified = time();
        $choice->coursemodule = $cm->id;

        // Update options: delete old ones and insert new ones.
        // choice_update_instance expects an 'option' array on the object.
        $choice->option = $params['options'];

        // We also need to supply optionid for existing options so the update
        // routine can match them. Load current option ids in order.
        $existingoptions = $DB->get_records('choice_options', ['choiceid' => $choice->id], 'id ASC');
        $choice->optionid = [];
        $i = 0;
        foreach ($existingoptions as $opt) {
            $choice->optionid[$i] = $opt->id;
            $i++;
        }

        \choice_update_instance($choice, null);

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
