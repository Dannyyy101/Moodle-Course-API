<?php

namespace local_courseapi\external;

defined("MOODLE_INTERNAL") || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use core_external\external_single_structure;

class update_choicegroup extends external_api
{
    public static function execute_parameters()
    {
        return new external_function_parameters([
            'courseid'                    => new external_value(PARAM_INT,  get_string('param_courseid', 'local_courseapi')),
            'cmid'                        => new external_value(PARAM_INT,  get_string('param_cmid_choicegroup', 'local_courseapi')),
            'name'                        => new external_value(PARAM_TEXT, get_string('param_choicegroup_name', 'local_courseapi')),
            'intro'                       => new external_value(PARAM_RAW,  get_string('param_intro_html', 'local_courseapi'), VALUE_DEFAULT, ''),
            'groupids'                    => new external_multiple_structure(
                new external_value(PARAM_INT, get_string('param_choicegroup_groupid', 'local_courseapi')),
                get_string('param_choicegroup_groupids', 'local_courseapi')
            ),
            'multipleenrollmentspossible' => new external_value(PARAM_INT, get_string('param_choicegroup_multipleenrollments', 'local_courseapi'), VALUE_DEFAULT, 0),
            'showresults'                 => new external_value(PARAM_INT,  get_string('param_choicegroup_showresults', 'local_courseapi'), VALUE_DEFAULT, 0),
            'allowupdate'                 => new external_value(PARAM_INT,  get_string('param_choicegroup_allowupdate', 'local_courseapi'), VALUE_DEFAULT, 0),
            'timeopen'                    => new external_value(PARAM_INT,  get_string('param_choicegroup_timeopen', 'local_courseapi'), VALUE_DEFAULT, 0),
            'timeclose'                   => new external_value(PARAM_INT,  get_string('param_choicegroup_timeclose', 'local_courseapi'), VALUE_DEFAULT, 0),
            'visible'                     => new external_value(PARAM_INT,  get_string('param_visible', 'local_courseapi'), VALUE_DEFAULT, 1),
            'section'                     => new external_value(PARAM_INT,  get_string('param_section_target', 'local_courseapi'), VALUE_DEFAULT, 0),
            'previousElementId'           => new external_value(PARAM_INT,  get_string('param_previouselementid', 'local_courseapi'), VALUE_DEFAULT, 0),
        ]);
    }

    public static function execute(
        int $courseid,
        int $cmid,
        string $name,
        string $intro = '',
        array $groupids = [],
        int $multipleenrollmentspossible = 0,
        int $showresults = 0,
        int $allowupdate = 0,
        int $timeopen = 0,
        int $timeclose = 0,
        int $visible = 1,
        int $section = 0,
        int $previousElementId = 0
    ): array {
        global $CFG, $DB;

        require_once $CFG->dirroot . '/mod/choicegroup/lib.php';
        require_once $CFG->dirroot . '/course/lib.php';

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid'                    => $courseid,
            'cmid'                        => $cmid,
            'name'                        => $name,
            'intro'                       => $intro,
            'groupids'                    => $groupids,
            'multipleenrollmentspossible' => $multipleenrollmentspossible,
            'showresults'                 => $showresults,
            'allowupdate'                 => $allowupdate,
            'timeopen'                    => $timeopen,
            'timeclose'                   => $timeclose,
            'visible'                     => $visible,
            'section'                     => $section,
            'previousElementId'           => $previousElementId,
        ]);

        if (empty($params['groupids'])) {
            throw new \invalid_parameter_exception(get_string('error_choicegroup_min_groups', 'local_courseapi'));
        }

        $course  = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        require_capability('moodle/course:manageactivities', $context);

        $cm          = get_coursemodule_from_id('choicegroup', $params['cmid'], $course->id, false, MUST_EXIST);
        $choicegroup = $DB->get_record('choicegroup', ['id' => $cm->instance], '*', MUST_EXIST);

        if ((int) $choicegroup->course !== (int) $course->id) {
            throw new \invalid_parameter_exception(
                get_string('error_choicegroup_not_in_course', 'local_courseapi',
                    (object) ['cmid' => $params['cmid'], 'courseid' => $params['courseid']])
            );
        }

        // Build update object.
        $cg                              = new \stdClass();
        $cg->instance                    = $choicegroup->id;
        $cg->course                      = $course->id;
        $cg->coursemodule                = $cm->id;
        $cg->name                        = $params['name'];
        $cg->intro                       = $params['intro'];
        $cg->introformat                 = FORMAT_HTML;
        $cg->multipleenrollmentspossible = $params['multipleenrollmentspossible'];
        $cg->showresults                 = $params['showresults'];
        $cg->allowupdate                 = $params['allowupdate'];
        $cg->publish                     = $choicegroup->publish;
        $cg->display                     = $choicegroup->display;
        $cg->showunanswered              = $choicegroup->showunanswered;
        $cg->limitanswers                = $choicegroup->limitanswers;
        $cg->timerestrict                = ($params['timeopen'] || $params['timeclose']) ? 1 : 0;
        $cg->timeopen                    = $params['timeopen'];
        $cg->timeclose                   = $params['timeclose'];
        $cg->serializedselectedgroups    = implode(';', $params['groupids']);

        \choicegroup_update_instance($cg);

        // Update visibility.
        set_coursemodule_visible($cm->id, $params['visible']);

        // Handle section / position change.
        $current_section    = $DB->get_record('course_sections', ['id' => $cm->section], 'id, section', MUST_EXIST);
        $target_section_num = $params['section'] > 0 ? $params['section'] : $current_section->section;
        $needs_moving       = false;
        $beforecm           = null;

        if (!empty($params['previousElementId'])) {
            // moveto_module places $cm *before* $beforecm, so we need the element
            // that comes after previousElementId in the section sequence.
            $target_section_for_seq = $DB->get_record('course_sections', [
                'section' => $target_section_num,
                'course'  => $course->id,
            ], 'sequence', MUST_EXIST);
            $sequence = array_filter(explode(',', $target_section_for_seq->sequence));
            $pos      = array_search((string) $params['previousElementId'], array_values($sequence));
            if ($pos !== false && isset(array_values($sequence)[$pos + 1])) {
                $next_cmid = (int) array_values($sequence)[$pos + 1];
                $beforecm  = get_coursemodule_from_id('', $next_cmid, $course->id, false, MUST_EXIST);
            } else {
                $beforecm = null; // append at end of section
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
            \moveto_module($cm, $target_section, $beforecm);
        }

        \rebuild_course_cache($course->id, true);

        return [
            'success' => true,
            'message' => get_string('success_choicegroup_updated', 'local_courseapi'),
        ];
    }

    public static function execute_returns()
    {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, get_string('return_success', 'local_courseapi')),
            'message' => new external_value(PARAM_TEXT, get_string('return_message', 'local_courseapi')),
        ]);
    }
}
