<?php

namespace local_courseapi\external;

defined("MOODLE_INTERNAL") || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use core_external\external_single_structure;

class create_choicegroup extends external_api
{
    public static function execute_parameters()
    {
        return new external_function_parameters([
            'courseid'                    => new external_value(PARAM_INT,  get_string('param_courseid', 'local_courseapi')),
            'sectionnum'                  => new external_value(PARAM_INT,  get_string('param_sectionnum', 'local_courseapi'), VALUE_DEFAULT, 0),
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
            'previousElementId'           => new external_value(PARAM_INT,  get_string('param_previouselementid', 'local_courseapi'), VALUE_DEFAULT, 0),
        ]);
    }

    public static function execute(
        int $courseid,
        int $sectionnum,
        string $name,
        string $intro = '',
        array $groupids = [],
        int $multipleenrollmentspossible = 0,
        int $showresults = 0,
        int $allowupdate = 0,
        int $timeopen = 0,
        int $timeclose = 0,
        int $visible = 1,
        int $previousElementId = 0
    ): array {
        global $CFG, $DB;

        require_once $CFG->dirroot . '/mod/choicegroup/lib.php';
        require_once $CFG->dirroot . '/course/lib.php';

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid'                    => $courseid,
            'sectionnum'                  => $sectionnum,
            'name'                        => $name,
            'intro'                       => $intro,
            'groupids'                    => $groupids,
            'multipleenrollmentspossible' => $multipleenrollmentspossible,
            'showresults'                 => $showresults,
            'allowupdate'                 => $allowupdate,
            'timeopen'                    => $timeopen,
            'timeclose'                   => $timeclose,
            'visible'                     => $visible,
            'previousElementId'           => $previousElementId,
        ]);

        if (empty($params['groupids'])) {
            throw new \invalid_parameter_exception(get_string('error_choicegroup_min_groups', 'local_courseapi'));
        }

        $course  = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        require_capability('moodle/course:manageactivities', $context);

        $module = $DB->get_record('modules', ['name' => 'choicegroup'], '*', MUST_EXIST);

        // 1. Create empty course module to obtain a cmid first (required by choicegroup_add_instance).
        $cm           = new \stdClass();
        $cm->course   = $course->id;
        $cm->module   = $module->id;
        $cm->instance = 0;
        $cm->section  = $params['sectionnum'];
        $cm->idnumber = '';
        $cm->added    = time();
        $cm->visible  = $params['visible'];
        $cmid         = \add_course_module($cm);

        // 2. Build the choicegroup data object.
        $cg                              = new \stdClass();
        $cg->course                      = $course->id;
        $cg->coursemodule                = $cmid;
        $cg->name                        = $params['name'];
        $cg->intro                       = $params['intro'];
        $cg->introformat                 = FORMAT_HTML;
        $cg->multipleenrollmentspossible = $params['multipleenrollmentspossible'];
        $cg->showresults                 = $params['showresults'];
        $cg->allowupdate                 = $params['allowupdate'];
        $cg->publish                     = 0;
        $cg->display                     = 0;
        $cg->showunanswered              = 0;
        $cg->limitanswers                = 0;
        $cg->timerestrict                = ($params['timeopen'] || $params['timeclose']) ? 1 : 0;
        $cg->timeopen                    = $params['timeopen'];
        $cg->timeclose                   = $params['timeclose'];
        $cg->serializedselectedgroups    = implode(';', $params['groupids']);

        // 3. Insert choicegroup instance.
        $choicegroupid = \choicegroup_add_instance($cg);

        // 4. Link course module to the new instance.
        $DB->set_field('course_modules', 'instance', $choicegroupid, ['id' => $cmid]);

        // 5. Add module to section and rebuild cache.
        \course_add_cm_to_section($course->id, $cmid, $params['sectionnum']);

        // 6. Handle positioning within the section.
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
            \moveto_module($createdcm, $target_section, $beforecm);
        }

        \rebuild_course_cache($course->id, true);

        return [
            'cmid'          => (int) $cmid,
            'choicegroupid' => (int) $choicegroupid,
            'success'       => true,
            'message'       => get_string('success_choicegroup_created', 'local_courseapi'),
        ];
    }

    public static function execute_returns()
    {
        return new external_single_structure([
            'cmid'          => new external_value(PARAM_INT,  get_string('return_cmid', 'local_courseapi')),
            'choicegroupid' => new external_value(PARAM_INT,  get_string('return_choicegroupid', 'local_courseapi')),
            'success'       => new external_value(PARAM_BOOL, get_string('return_success', 'local_courseapi')),
            'message'       => new external_value(PARAM_TEXT, get_string('return_message', 'local_courseapi')),
        ]);
    }
}
