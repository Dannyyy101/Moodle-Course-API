<?php
namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class add_assignment_to_section extends external_api
{

    /**
     * 1. Definiert die Parameter, die die API erwartet.
     */
    public static function execute_parameters()
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'sectionnum' => new external_value(PARAM_INT, get_string('param_sectionnum', 'local_courseapi')),
            'name' => new external_value(PARAM_TEXT, get_string('param_assign_name', 'local_courseapi')),
            'intro' => new external_value(PARAM_RAW, get_string('param_assign_intro', 'local_courseapi'), VALUE_DEFAULT, ''),
            'duedate' => new external_value(PARAM_INT, get_string('param_assign_duedate', 'local_courseapi'), VALUE_DEFAULT, 0),
            'allowsubmissionsfromdate' => new external_value(PARAM_INT, get_string('param_assign_allowsubmissionsfromdate', 'local_courseapi'), VALUE_DEFAULT, 0),
            'maxbytes' => new external_value(PARAM_INT, get_string('param_assign_maxbytes', 'local_courseapi'), VALUE_DEFAULT, 0),
            'maxfilesubmissions' => new external_value(PARAM_INT, get_string('param_assign_maxfilesubmissions', 'local_courseapi'), VALUE_DEFAULT, 1),
            'submissiontypes' => new external_value(PARAM_TEXT, get_string('param_assign_submissiontypes', 'local_courseapi'), VALUE_DEFAULT, 'onlinetext'),
            'previousElementId' => new external_value(PARAM_INT, get_string('param_previouselementid', 'local_courseapi'), VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * 2. Die eigentliche Logik der Schnittstelle.
     */
    public static function execute($courseid, $sectionnum, $name, $intro, $duedate, $allowsubmissionsfromdate, $maxbytes, $maxfilesubmissions, $submissiontypes, $previousElementId = 0)
    {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/assign/lib.php');

        // A. Eingabeparameter validieren
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'sectionnum' => $sectionnum,
            'name' => $name,
            'intro' => $intro,
            'duedate' => $duedate,
            'allowsubmissionsfromdate' => $allowsubmissionsfromdate,
            'maxbytes' => $maxbytes,
            'maxfilesubmissions' => $maxfilesubmissions,
            'submissiontypes' => $submissiontypes,
            'previousElementId' => $previousElementId,
        ]);

        // B. Kurs laden und Kontext validieren
        $course = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        require_capability('moodle/course:manageactivities', $context);

        // C. Abgabetypen parsen
        $types = array_map('trim', explode(',', $params['submissiontypes']));
        $enableOnlineText = (int) in_array('onlinetext', $types);
        $enableFile = (int) in_array('file', $types);

        // D. Assignment-Instanz-Objekt aufbauen
        $assign = new \stdClass();
        $assign->course = $course->id;
        $assign->name = $params['name'];
        $assign->intro = $params['intro'];
        $assign->introformat = FORMAT_HTML;
        $assign->duedate = $params['duedate'];
        $assign->allowsubmissionsfromdate = $params['allowsubmissionsfromdate'];
        $assign->grade = 100;
        $assign->submissiondrafts = 0;
        $assign->requiresubmissionstatement = 0;
        $assign->sendnotifications = 0;
        $assign->sendlatenotifications = 0;
        $assign->sendstudentnotifications = 1;
        $assign->requireallteammemberssubmit = 0;
        $assign->teamsubmission = 0;
        $assign->blindmarking = 0;
        $assign->hidegrader = 0;
        $assign->attemptreopenmethod = 'none';
        $assign->maxattempts = -1;
        $assign->markingworkflow = 0;
        $assign->markingallocation = 0;
        $assign->cutoffdate = 0;
        $assign->gradingduedate = 0;
        $assign->timemodified = time();

        // Abgabe per Datei
        $assign->assignsubmission_file_enabled = $enableFile;
        $assign->assignsubmission_file_maxfiles = $params['maxfilesubmissions'];
        $assign->assignsubmission_file_maxsizebytes = $params['maxbytes'];

        // Abgabe per Online-Text
        $assign->assignsubmission_onlinetext_enabled = $enableOnlineText;

        // Feedback-Plugins (Standardkonfiguration)
        $assign->assignfeedback_comments_enabled = 1;
        $assign->assignfeedback_file_enabled = 0;

        // E. course_modules-Eintrag zuerst anlegen (instance=0 als Platzhalter),
        //    da assign_add_instance() intern context_module::instance($cmid) aufruft.
        $cm = new \stdClass();
        $cm->course = $course->id;
        $cm->module = $DB->get_field('modules', 'id', ['name' => 'assign'], MUST_EXIST);
        $cm->instance = 0;
        $cm->visible = 1;
        $cm->visibleoncoursepage = 1;
        $cm->groupmode = 0;
        $cm->groupingid = 0;
        $cm->completion = 0;
        $cm->added = time();
        $cmid = $DB->insert_record('course_modules', $cm);

        // F. Assignment-Instanz anlegen — coursemodule muss gesetzt sein
        $assign->coursemodule = $cmid;
        $assignid = \assign_add_instance($assign, null);

        // G. course_modules mit der echten Instanz-ID aktualisieren
        $DB->set_field('course_modules', 'instance', $assignid, ['id' => $cmid]);

        // Explicitly persist file-submission plugin configs because assign_add_instance
        // does not reliably call save_settings when invoked without a form object.
        if ($enableFile) {
            $upsert_plugin_config = function(string $name, $value) use ($DB, $assignid): void {
                $existing = $DB->get_record('assign_plugin_config', [
                    'assignment' => $assignid,
                    'plugin'     => 'file',
                    'subtype'    => 'assignsubmission',
                    'name'       => $name,
                ]);
                if ($existing) {
                    $existing->value = $value;
                    $DB->update_record('assign_plugin_config', $existing);
                } else {
                    $DB->insert_record('assign_plugin_config', (object)[
                        'assignment' => $assignid,
                        'plugin'     => 'file',
                        'subtype'    => 'assignsubmission',
                        'name'       => $name,
                        'value'      => $value,
                    ]);
                }
            };
            $upsert_plugin_config('enabled', 1);
            $upsert_plugin_config('maxfilesubmissions', $params['maxfilesubmissions']);
            $upsert_plugin_config('maxsizebytes', $params['maxbytes']);
        }

        // H. Modul zum Abschnitt hinzufügen und Cache aktualisieren
        \course_add_cm_to_section($course->id, $cmid, $params['sectionnum']);

        // I. Position innerhalb der Sektion bestimmen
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
            'cmid' => (int) $cmid,
            'visible' => true,
        ];
    }

    /**
     * 3. Definiert die exakte Struktur der Rückgabedaten.
     */
    public static function execute_returns()
    {
        return new external_single_structure([
            'cmid' => new external_value(PARAM_INT, get_string('return_cmid', 'local_courseapi')),
            'visible' => new external_value(PARAM_BOOL, get_string('return_visible', 'local_courseapi')),
        ]);
    }
}
