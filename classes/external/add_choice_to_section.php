<?php
namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use core_external\external_single_structure;

class add_choice_to_section extends external_api
{

    /**
     * 1. Definiert die Parameter, die die API erwartet.
     */
    public static function execute_parameters()
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'sectionnum' => new external_value(PARAM_INT, get_string('param_sectionnum', 'local_courseapi')),
            'name' => new external_value(PARAM_TEXT, get_string('param_choice_name', 'local_courseapi')),
            'intro' => new external_value(PARAM_RAW, get_string('param_intro_html', 'local_courseapi'), VALUE_DEFAULT, ''),
            'options' => new external_multiple_structure(
                new external_value(PARAM_TEXT, get_string('param_choice_option', 'local_courseapi')),
                get_string('param_choice_options', 'local_courseapi')
            ),
            'allowmultiple' => new external_value(PARAM_BOOL, get_string('param_choice_allowmultiple', 'local_courseapi'), VALUE_DEFAULT, false),
            'previousElementId' => new external_value(PARAM_INT, get_string('param_previouselementid', 'local_courseapi'), VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * 2. Die eigentliche Logik der Schnittstelle.
     */
    public static function execute($courseid, $sectionnum, $name, $intro, $options, $allowmultiple, $previousElementId = 0)
    {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/mod/choice/lib.php');

        // A. Eingabeparameter validieren
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'sectionnum' => $sectionnum,
            'name' => $name,
            'intro' => $intro,
            'options' => $options,
            'allowmultiple' => $allowmultiple,
            'previousElementId' => $previousElementId,
        ]);

        // B. Kurs laden und Kontext validieren
        $course = \get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        // Berechtigung prüfen: Aktivitäten im Kurs verwalten
        require_capability('moodle/course:manageactivities', $context);

        // C. Mindestens zwei Antwortmöglichkeiten erforderlich
        if (count($params['options']) < 2) {
            throw new \invalid_parameter_exception(get_string('error_choice_min_options', 'local_courseapi'));
        }

        // D. Choice-Instanz-Objekt aufbauen
        $choice = new \stdClass();
        $choice->course = $course->id;
        $choice->name = $params['name'];
        $choice->intro = $params['intro'];
        $choice->introformat = FORMAT_HTML;
        $choice->option = $params['options'];
        $choice->allowmultiple = (int) $params['allowmultiple'];
        $choice->showresults = 1;
        $choice->allowupdate = 0;
        $choice->showunanswered = 0;
        $choice->limitanswers = 0;
        $choice->timeopen = 0;
        $choice->timeclose = 0;
        $choice->timecreated = time();
        $choice->timemodified = time();

        // E. Choice-Instanz in der DB anlegen (direkt über choice_add_instance)
        $choiceid = \choice_add_instance($choice, null);

        // F. course_modules-Eintrag erstellen
        $cm = new \stdClass();
        $cm->course = $course->id;
        $cm->module = $DB->get_field('modules', 'id', ['name' => 'choice'], MUST_EXIST);
        $cm->instance = $choiceid;
        $cm->visible = 1;
        $cm->visibleoncoursepage = 1;
        $cm->groupmode = 0;
        $cm->groupingid = 0;
        $cm->completion = 0;
        $cm->added = time();
        $cmid = $DB->insert_record('course_modules', $cm);

        // G. Modul zum Abschnitt hinzufügen und Cache aktualisieren
        \course_add_cm_to_section($course->id, $cmid, $params['sectionnum']);

        // H. Position innerhalb der Sektion bestimmen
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
