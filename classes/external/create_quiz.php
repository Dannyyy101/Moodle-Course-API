<?php

namespace local_courseapi\external;

defined("MOODLE_INTERNAL") || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class create_quiz extends external_api
{
    public static function execute_parameters()
    {
        return new external_function_parameters([
            "courseid" => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            "name" => new external_value(PARAM_TEXT, get_string('param_quiz_name', 'local_courseapi')),
            "intro" => new external_value(PARAM_RAW, get_string('param_intro_html', 'local_courseapi'), VALUE_DEFAULT, ""),
            "password" => new external_value(PARAM_TEXT, get_string('param_quiz_password', 'local_courseapi'), VALUE_DEFAULT, ""),

            // Timing
            "timeopen" => new external_value(PARAM_INT, get_string('param_quiz_timeopen', 'local_courseapi'), VALUE_DEFAULT, 0),
            "timeclose" => new external_value(PARAM_INT, get_string('param_quiz_timeclose', 'local_courseapi'), VALUE_DEFAULT, 0),
            "timelimit" => new external_value(PARAM_INT, get_string('param_quiz_timelimit', 'local_courseapi'), VALUE_DEFAULT, 0),

            // Grading & Attempts
            "attempts" => new external_value(PARAM_INT, get_string('param_quiz_attempts', 'local_courseapi'), VALUE_DEFAULT, 0),
            "grademethod" => new external_value(PARAM_INT, get_string('param_quiz_grademethod', 'local_courseapi'), VALUE_DEFAULT, 1),

            // Layout & Behavior
            "questionsperpage" => new external_value(PARAM_INT, get_string('param_quiz_questionsperpage', 'local_courseapi'), VALUE_DEFAULT, 1),
            "navmethod" => new external_value(PARAM_ALPHA, get_string('param_quiz_navmethod', 'local_courseapi'), VALUE_DEFAULT, 'free'),

            // Course Placement
            "section" => new external_value(PARAM_INT, get_string('param_quiz_section', 'local_courseapi'), VALUE_DEFAULT, 0),
            "previousElementId" => new external_value(PARAM_INT, get_string('param_previouselementid', 'local_courseapi'), VALUE_DEFAULT, 0),
            "visible" => new external_value(PARAM_INT, get_string('param_visible', 'local_courseapi'), VALUE_DEFAULT, 1),
        ]);
    }

    public static function execute($courseid, $name, $intro = "", $password = "", $timeopen = 0, $timeclose = 0, $timelimit = 0, $attempts = 0, $grademethod = 1, $questionsperpage = 1, $navmethod = 'free', $section = 0, $previousElementId = 0, $visible = 1)
    {
        global $CFG, $DB;

        require_once $CFG->dirroot . "/mod/quiz/lib.php";
        require_once $CFG->dirroot . "/course/lib.php";

        $params = self::validate_parameters(self::execute_parameters(), [
            "courseid" => $courseid,
            "name" => $name,
            "intro" => $intro,
            "password" => $password,
            "timeopen" => $timeopen,
            "timeclose" => $timeclose,
            "timelimit" => $timelimit,
            "attempts" => $attempts,
            "grademethod" => $grademethod,
            "questionsperpage" => $questionsperpage,
            "navmethod" => $navmethod,
            "section" => $section,
            "previousElementId" => $previousElementId,
            "visible" => $visible,
        ]);

        // load course and validate
        $course = \get_course($params["courseid"]);
        $context = \context_course::instance($course->id);
        self::validate_context($context);

        require_capability("moodle/course:manageactivities", $context);

        $module = $DB->get_record('modules', ['name' => 'quiz'], '*', MUST_EXIST);

        // 2. Wir erstellen ZUERST das Course Module (cm), um eine ID zu bekommen
        $cm = new \stdClass();
        $cm->course = $course->id;
        $cm->module = $module->id;
        $cm->instance = 0; // quiz id
        $cm->section = $params["section"];
        $cm->idnumber = '';
        $cm->added = time();
        $cm->visible = $params['visible'];

        // Leeres Course Module in die DB schreiben
        $cmid = \add_course_module($cm);

        // 3. Quiz-Instanz-Objekt aufbauen
        $quiz = new \stdClass();
        $quiz->course = $course->id;
        $quiz->name = $params["name"];
        $quiz->intro = $params["intro"] ?? "";
        $quiz->quizpassword = $params["password"] ?? "";

        $quiz->timeopen = $params["timeopen"];
        $quiz->timeclose = $params["timeclose"];
        $quiz->timelimit = $params["timelimit"];
        $quiz->attempts = $params["attempts"];
        $quiz->grademethod = $params["grademethod"];
        $quiz->questionsperpage = $params["questionsperpage"];
        $quiz->navmethod = $params["navmethod"];
        $quiz->timecreated = time();
        $quiz->timemodified = time();

        // WICHTIG: Jetzt übergeben wir Moodle die frische Course Module ID!
        $quiz->coursemodule = $cmid;

        // 4. Quiz in der DB anlegen (mdl_quiz)
        $quizId = \quiz_add_instance($quiz);

        // 5. Jetzt verknüpfen wir das Course Module mit dem fertig erstellten Quiz
        $DB->set_field('course_modules', 'instance', $quizId, ['id' => $cmid]);

        // 6. Zum Schluss: Das Modul sichtbar in den Themen-Abschnitt einhängen
        \course_add_cm_to_section($course->id, $cmid, $params["section"]);

        if (!empty($params['previousElementId'])) {
            $createdcm      = get_coursemodule_from_id('', $cmid, $course->id, false, MUST_EXIST);
            $target_section = $DB->get_record('course_sections', [
                'section' => $params['section'],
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

        return [
            "quizId" => (int) $quizId,
        ];
    }

    public static function execute_returns()
    {
        return new external_single_structure([
            "quizId" => new external_value(PARAM_INT, get_string('return_quizid', 'local_courseapi')),
        ]);
    }
}