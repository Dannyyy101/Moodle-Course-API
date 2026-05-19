<?php

namespace local_courseapi\external;

defined("MOODLE_INTERNAL") || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class update_quiz extends external_api
{
    public static function execute_parameters()
    {
        return new external_function_parameters([
            "quizid" => new external_value(PARAM_INT, get_string('param_quizid_update', 'local_courseapi')),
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
            "section" => new external_value(PARAM_INT, get_string('param_section_target', 'local_courseapi'), VALUE_DEFAULT, 0),
            "previousElementId" => new external_value(PARAM_INT, get_string('param_previouselementid', 'local_courseapi'), VALUE_DEFAULT, 0),
            "visible" => new external_value(PARAM_INT, get_string('param_visible', 'local_courseapi'), VALUE_DEFAULT, 1),
        ]);
    }

    public static function execute($quizid, $name, $intro = "", $password = "", $timeopen = 0, $timeclose = 0, $timelimit = 0, $attempts = 0, $grademethod = 1, $questionsperpage = 1, $navmethod = 'free', $section = 0, $previousElementId = 0, $visible = 1)
    {
        global $CFG, $DB;

        require_once $CFG->dirroot . "/mod/quiz/lib.php";
        require_once $CFG->dirroot . "/course/lib.php";

        $params = self::validate_parameters(self::execute_parameters(), [
            "quizid" => $quizid,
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

        // 1. Quiz und Course Module laden
        $quiz = $DB->get_record('quiz', ['id' => $params['quizid']], '*', MUST_EXIST);
        $course = \get_course($quiz->course);
        $cm = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);

        // Kontextprüfung
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability("moodle/course:manageactivities", $context);

        // 2. Sektions-Wechsel Logik
        $current_section = $DB->get_record('course_sections', ['id' => $cm->section], 'id, section', MUST_EXIST);

        $target_section_num = $params['section'] ?? $current_section->section;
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

        // Prüfen, ob die Sektion gewechselt werden soll
        if (isset($params['section']) && $params['section'] != $current_section->section) {
            $needs_moving = true;
        }

        // Wenn entweder die Sektion oder die Reihenfolge geändert wurde, verschieben wir das Modul
        if ($needs_moving) {
            // Ziel-Sektion aus der DB laden (anhand der Sektions-Nummer)
            $target_section = $DB->get_record('course_sections', [
                'section' => $target_section_num,
                'course' => $course->id
            ], '*', MUST_EXIST);

            // Moodle übernimmt hier die Magie: Aktualisiert die 'sequence' Listen in der DB
            moveto_module($cm, $target_section, $beforecm);

            // Wichtig: CM-Objekt im Speicher aktualisieren
            $cm->section = $target_section->id;
        }

        // 3. Quiz-Objekt für das Update vorbereiten
        $updatequiz = $quiz;
        $updatequiz->name = $params["name"];
        $updatequiz->intro = $params["intro"];
        $updatequiz->quizpassword = $params["password"];
        $updatequiz->timeopen = $params["timeopen"];
        $updatequiz->timeclose = $params["timeclose"];
        $updatequiz->timelimit = $params["timelimit"];
        $updatequiz->attempts = $params["attempts"];
        $updatequiz->grademethod = $params["grademethod"];
        $updatequiz->questionsperpage = $params["questionsperpage"];
        $updatequiz->navmethod = $params["navmethod"];
        $updatequiz->timemodified = time();

        $updatequiz->coursemodule = $cm->id;
        $updatequiz->instance = $quiz->id;

        // 4. Moodle Core Update (null als Platzhalter für das fehlende Formular-Objekt)
        \quiz_update_instance($updatequiz, null);

        // 5. Sichtbarkeit und Titel am CM aktualisieren
        if ($cm->visible != $params['visible']) {
            \set_coursemodule_visible($cm->id, $params['visible']);
        }

        // 6. Cache leeren
        \rebuild_course_cache($course->id, true);

        return [
            "success" => true,
            "cmid" => (int) $cm->id,
            "sectionid" => (int) $cm->section
        ];
    }

    public static function execute_returns()
    {
        return new external_single_structure([
            "success" => new external_value(PARAM_BOOL, get_string('return_success', 'local_courseapi')),
            "cmid" => new external_value(PARAM_INT, get_string('return_cmid_value', 'local_courseapi')),
            "sectionid" => new external_value(PARAM_INT, get_string('return_sectionid', 'local_courseapi')),
        ]);
    }
}