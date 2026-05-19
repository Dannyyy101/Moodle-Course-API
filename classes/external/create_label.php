<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class create_label extends external_api
{

    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid'        => new external_value(PARAM_INT,  get_string('param_courseid', 'local_courseapi')),
            'sectionnum'      => new external_value(PARAM_INT,  get_string('param_sectionnum', 'local_courseapi')),
            'intro'           => new external_value(PARAM_RAW,  get_string('param_label_intro', 'local_courseapi')),
            'name'            => new external_value(PARAM_TEXT, get_string('param_label_name', 'local_courseapi'), VALUE_DEFAULT, ''),
            'previousElementId' => new external_value(PARAM_INT, get_string('param_previouselementid', 'local_courseapi'), VALUE_DEFAULT, 0),
        ]);
    }

    public static function execute(int $courseid, int $sectionnum, string $intro, string $name = '', int $previousElementId = 0): array
    {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/label/lib.php');
        require_once($CFG->dirroot . '/course/lib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid'          => $courseid,
            'sectionnum'        => $sectionnum,
            'intro'             => $intro,
            'name'              => $name,
            'previousElementId' => $previousElementId,
        ]);

        $course  = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/course:manageactivities', $context);

        // Create a placeholder course_modules record first so label_add_instance()
        // can resolve the module context when deriving the name from intro.
        $cm              = new \stdClass();
        $cm->course      = $course->id;
        $cm->module      = $DB->get_field('modules', 'id', ['name' => 'label'], MUST_EXIST);
        $cm->instance    = 0; // placeholder, updated below
        $cm->visible     = 1;
        $cm->visibleoncoursepage = 1;
        $cm->groupmode   = 0;
        $cm->groupingid  = 0;
        $cm->completion  = 0;
        $cm->added       = time();
        $cmid = $DB->insert_record('course_modules', $cm);

        // Build the label instance object.
        $label               = new \stdClass();
        $label->course       = $course->id;
        $label->name         = $params['name'];
        $label->intro        = $params['intro'];
        $label->introformat  = FORMAT_HTML;
        $label->coursemodule = $cmid; // required by get_label_name()
        $label->timecreated  = time();
        $label->timemodified = time();

        $labelid = \label_add_instance($label);

        // Link the real instance ID back to the course_modules row.
        $DB->set_field('course_modules', 'instance', $labelid, ['id' => $cmid]);

        // Add to the correct section.
        \course_add_cm_to_section($course->id, $cmid, $params['sectionnum']);

        // Position within the section if requested.
        if (!empty($params['previousElementId'])) {
            $createdcm      = get_coursemodule_from_id('', $cmid, $course->id, false, MUST_EXIST);
            $target_section = $DB->get_record('course_sections', [
                'section' => $params['sectionnum'],
                'course'  => $course->id,
            ], '*', MUST_EXIST);
            $sequence = array_values(array_filter(
                explode(',', $target_section->sequence),
                fn($id) => trim($id) !== '' && (int)$id !== $cmid
            ));
            $pos = array_search((string) $params['previousElementId'], $sequence);
            if ($pos !== false && isset($sequence[$pos + 1])) {
                $beforecm = get_coursemodule_from_id('', (int)$sequence[$pos + 1], $course->id, false, MUST_EXIST);
            } else {
                $beforecm = null;
            }
            moveto_module($createdcm, $target_section, $beforecm);
        }

        \rebuild_course_cache($course->id, true);

        return [
            'cmid'    => (int) $cmid,
            'visible' => true,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'cmid'    => new external_value(PARAM_INT,  get_string('return_cmid', 'local_courseapi')),
            'visible' => new external_value(PARAM_BOOL, get_string('return_visible', 'local_courseapi')),
        ]);
    }
}
