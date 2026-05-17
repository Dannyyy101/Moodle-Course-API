<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;
use core_external\external_multiple_structure;

class get_choicegroup extends external_api
{
    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'cmid'     => new external_value(PARAM_INT, get_string('param_cmid_choicegroup', 'local_courseapi')),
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

        $cm          = get_coursemodule_from_id('choicegroup', $params['cmid'], $course->id, false, MUST_EXIST);
        $choicegroup = $DB->get_record('choicegroup', ['id' => $cm->instance], '*', MUST_EXIST);

        $section_record = $DB->get_record('course_sections', ['id' => $cm->section], 'section', MUST_EXIST);

        $group_records = $DB->get_records('choicegroup_options', ['choicegroupid' => $choicegroup->id], 'id ASC', 'groupid');
        $groupids = array_values(array_map(fn($r) => (int) $r->groupid, $group_records));

        return [
            'cmid'                       => (int) $cm->id,
            'choicegroupid'              => (int) $choicegroup->id,
            'name'                       => $choicegroup->name,
            'intro'                      => $choicegroup->intro ?? '',
            'groupids'                   => $groupids,
            'multipleenrollmentspossible' => (int) $choicegroup->multipleenrollmentspossible,
            'showresults'                => (int) $choicegroup->showresults,
            'allowupdate'                => (int) $choicegroup->allowupdate,
            'timeopen'                   => (int) $choicegroup->timeopen,
            'timeclose'                  => (int) $choicegroup->timeclose,
            'section'                    => (int) $section_record->section,
            'visible'                    => (int) $cm->visible,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'cmid'                       => new external_value(PARAM_INT,  get_string('return_cmid', 'local_courseapi')),
            'choicegroupid'              => new external_value(PARAM_INT,  get_string('return_choicegroupid', 'local_courseapi')),
            'name'                       => new external_value(PARAM_TEXT, get_string('param_choicegroup_name', 'local_courseapi')),
            'intro'                      => new external_value(PARAM_RAW,  get_string('param_intro_html', 'local_courseapi')),
            'groupids'                   => new external_multiple_structure(
                                               new external_value(PARAM_INT, get_string('param_choicegroup_groupid', 'local_courseapi'))
                                           ),
            'multipleenrollmentspossible' => new external_value(PARAM_INT, get_string('param_choicegroup_multipleenrollments', 'local_courseapi')),
            'showresults'                => new external_value(PARAM_INT,  get_string('param_choicegroup_showresults', 'local_courseapi')),
            'allowupdate'                => new external_value(PARAM_INT,  get_string('param_choicegroup_allowupdate', 'local_courseapi')),
            'timeopen'                   => new external_value(PARAM_INT,  get_string('param_choicegroup_timeopen', 'local_courseapi')),
            'timeclose'                  => new external_value(PARAM_INT,  get_string('param_choicegroup_timeclose', 'local_courseapi')),
            'section'                    => new external_value(PARAM_INT,  get_string('param_section_target', 'local_courseapi')),
            'visible'                    => new external_value(PARAM_INT,  get_string('param_visible', 'local_courseapi')),
        ]);
    }
}
