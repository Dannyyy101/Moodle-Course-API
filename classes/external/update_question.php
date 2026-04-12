<?php

namespace local_courseapi\external;

use stdClass;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;
use moodle_exception;

class update_question extends external_api
{

    /** @var string[] Supported question types. */
    private const SUPPORTED_TYPES = ['multichoice'];

    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'quizid' => new external_value(PARAM_INT, get_string('param_quizid', 'local_courseapi')),
            'questionid' => new external_value(PARAM_INT, get_string('param_questionid_update', 'local_courseapi')),
            'name' => new external_value(PARAM_TEXT, get_string('param_question_name', 'local_courseapi')),
            'type' => new external_value(PARAM_TEXT, get_string('param_question_type', 'local_courseapi')),
            'choices' => new external_value(PARAM_RAW, get_string('param_question_choices', 'local_courseapi')),
            'slot' => new external_value(PARAM_INT, get_string('param_question_slot', 'local_courseapi'), VALUE_DEFAULT, 0),
            'page' => new external_value(PARAM_INT, get_string('param_question_page_target', 'local_courseapi'), VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Build the form object that every question type expects (pre-filled with existing data).
     */
    private static function build_form(
        string $name,
        stdClass $data,
        stdClass $existing,
        stdClass $category,
        \context $context,
        string $type
    ): stdClass {
        if (empty($data->questionText)) {
            throw new moodle_exception('missingquestiontext', 'local_courseapi', '', 'questionText is required.');
        }

        $form = new stdClass();
        $form->name = $name;
        $form->questiontext = ['text' => $data->questionText, 'format' => FORMAT_HTML];
        $form->defaultmark = 1.0;
        $form->qtype = $type;
        $form->category = $category->id . ',' . $context->id;
        $form->contextid = $context->id;

        return $form;
    }

    /**
     * Populate multichoice-specific fields on the form object.
     */
    private static function apply_multichoice_fields(stdClass $data, stdClass $form): void
    {
        $form->single = 1;
        $form->shuffleanswers = 1;
        $form->answernumbering = 'abc';

        $form->correctfeedback = ['text' => '', 'format' => FORMAT_HTML];
        $form->partiallycorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
        $form->incorrectfeedback = ['text' => '', 'format' => FORMAT_HTML];
        $form->shownumcorrect = 0;

        $form->answer = [];
        $form->fraction = [];
        $form->feedback = [];

        foreach ($data->choices as $choice) {
            if (!isset($choice->answer, $choice->grade, $choice->feedback)) {
                throw new moodle_exception(
                    'invalidchoice',
                    'local_courseapi',
                    '',
                    'Each choice must contain answer, grade, and feedback.'
                );
            }
            $form->answer[] = ['text' => $choice->answer, 'format' => FORMAT_HTML];
            $form->fraction[] = (float) $choice->grade;
            $form->feedback[] = ['text' => $choice->feedback, 'format' => FORMAT_HTML];
        }
    }

    /**
     * Find the quiz_slots record for a given question in a quiz.
     */
    private static function get_slot_for_question(\moodle_database $DB, int $quizid, int $questionid): stdClass
    {
        $sql = "SELECT qs.*
                  FROM {quiz_slots} qs
                  JOIN {question_references} qr ON qr.itemid = qs.id
                       AND qr.component = 'mod_quiz'
                       AND qr.questionarea = 'slot'
                  JOIN {question_versions} qv ON qv.questionbankentryid = qr.questionbankentryid
                 WHERE qs.quizid = :quizid
                   AND qv.questionid = :questionid";

        $slot = $DB->get_record_sql($sql, [
            'quizid' => $quizid,
            'questionid' => $questionid,
        ]);

        if (!$slot) {
            throw new moodle_exception(
                'questionnotinquiz',
                'local_courseapi',
                '',
                "Question (ID {$questionid}) is not in quiz (ID {$quizid})."
            );
        }

        return $slot;
    }

    public static function execute(
        int $courseid,
        int $quizid,
        int $questionid,
        string $name,
        string $type,
        string $choices,
        int $slot = 0,
        int $page = 0
    ): array {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/question/engine/lib.php');
        require_once($CFG->libdir . '/questionlib.php');
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'quizid' => $quizid,
            'questionid' => $questionid,
            'name' => $name,
            'type' => $type,
            'choices' => $choices,
            'slot' => $slot,
            'page' => $page,
        ]);

        // Validate course module and context.
        $cm = get_coursemodule_from_instance('quiz', $params['quizid'], $params['courseid']);
        if (!$cm) {
            throw new moodle_exception('invalidquizid', 'local_courseapi', '', 'Quiz not found in the given course.');
        }
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('moodle/question:editall', $context);

        // Load existing question.
        $existing = $DB->get_record('question', ['id' => $params['questionid']], '*', MUST_EXIST);

        $category = question_get_default_category($context->id, true);

        // Decode and validate JSON payload.
        $questiondata = json_decode($params['choices']);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new moodle_exception('invalid_json', 'local_courseapi', '', json_last_error_msg());
        }

        if (!isset($questiondata->choices) || !is_array($questiondata->choices) || count($questiondata->choices) < 2) {
            throw new moodle_exception(
                'not_enough_choices',
                'local_courseapi',
                '',
                'Payload must contain a choices array with at least 2 items.'
            );
        }

        // Validate question type.
        $qtype = $params['type'];
        if (!in_array($qtype, self::SUPPORTED_TYPES, true)) {
            throw new moodle_exception(
                'unsupportedqtype',
                'local_courseapi',
                '',
                "Question type '{$qtype}' is not supported. Supported types: " . implode(', ', self::SUPPORTED_TYPES)
            );
        }

        // Build and save the updated question.
        $form = self::build_form($params['name'], $questiondata, $existing, $category, $context, $qtype);

        $question = new stdClass();
        $question->id = (int) $existing->id;
        $question->category = $category->id;
        $question->contextid = $context->id;
        $question->qtype = $qtype;

        switch ($qtype) {
            case 'multichoice':
                self::apply_multichoice_fields($questiondata, $form);
                break;
        }

        $qtypeobj = \question_bank::get_qtype($form->qtype);
        $savedquestion = $qtypeobj->save_question($question, $form);

        if (empty($savedquestion->id)) {
            throw new moodle_exception('questionsavefailed', 'local_courseapi', '', 'Failed to save the question.');
        }

        // Handle slot reordering if requested.
        $currentslot = self::get_slot_for_question($DB, $params['quizid'], $params['questionid']);
        $finalslot = (int) $currentslot->slot;
        $finalpage = (int) $currentslot->page;

        $targetslot = $params['slot'];
        $targetpage = $params['page'];

        if ($targetslot > 0 || $targetpage > 0) {
            $quizobj = \mod_quiz\quiz_settings::create($params['quizid']);
            $structure = \mod_quiz\structure::create_for_quiz($quizobj);

            // Determine the slot id to place after.
            // If targetslot is provided, find the slot record for the position just before it.
            if ($targetslot > 0 && $targetslot != (int) $currentslot->slot) {
                $moveafterslotnum = $targetslot - 1;

                // Find the slot id for $moveafterslotnum (0 means move to first position).
                $idmoveafter = 0;
                if ($moveafterslotnum > 0) {
                    $afterrecord = $DB->get_record('quiz_slots', [
                        'quizid' => $params['quizid'],
                        'slot' => $moveafterslotnum,
                    ]);
                    if ($afterrecord) {
                        $idmoveafter = (int) $afterrecord->id;
                    }
                }

                // Determine the target page.
                $movepage = $targetpage > 0 ? $targetpage : (int) $currentslot->page;

                $structure->move_slot($currentslot->id, $idmoveafter, $movepage);

                $finalslot = $targetslot;
                $finalpage = $movepage;
            } else if ($targetpage > 0 && $targetpage != (int) $currentslot->page) {
                // Only page change, keep same relative position.
                // move_slot with same position but different page.
                $moveafterslotnum = (int) $currentslot->slot - 1;
                $idmoveafter = 0;
                if ($moveafterslotnum > 0) {
                    $afterrecord = $DB->get_record('quiz_slots', [
                        'quizid' => $params['quizid'],
                        'slot' => $moveafterslotnum,
                    ]);
                    if ($afterrecord) {
                        $idmoveafter = (int) $afterrecord->id;
                    }
                }
                $structure->move_slot($currentslot->id, $idmoveafter, $targetpage);

                $finalslot = (int) $currentslot->slot;
                $finalpage = $targetpage;
            }

            // Recompute grades after reordering.
            $quizobj->get_grade_calculator()->recompute_quiz_sumgrades();
        }

        return [
            'questionid' => (int) $savedquestion->id,
            'slot' => $finalslot,
            'page' => $finalpage,
            'success' => true,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'questionid' => new external_value(PARAM_INT, get_string('return_questionid', 'local_courseapi')),
            'slot' => new external_value(PARAM_INT, get_string('return_slot', 'local_courseapi')),
            'page' => new external_value(PARAM_INT, get_string('return_page', 'local_courseapi')),
            'success' => new external_value(PARAM_BOOL, get_string('return_success', 'local_courseapi')),
        ]);
    }
}
