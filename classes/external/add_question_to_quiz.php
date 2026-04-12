<?php

namespace local_courseapi\external;

use stdClass;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;
use moodle_exception;

class add_question_to_quiz extends external_api
{

    /** @var string[] Supported question types. */
    private const SUPPORTED_TYPES = ['multichoice'];

    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'name' => new external_value(PARAM_TEXT, get_string('param_question_name', 'local_courseapi')),
            'quizid' => new external_value(PARAM_INT, get_string('param_quizid', 'local_courseapi')),
            'type' => new external_value(PARAM_TEXT, get_string('param_question_type', 'local_courseapi')),
            'choices' => new external_value(PARAM_RAW, get_string('param_question_choices', 'local_courseapi')),
            'page' => new external_value(PARAM_INT, get_string('param_question_page', 'local_courseapi'), VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Build the base question object used by the question-type save routine.
     */
    private static function generate_default_question(
        stdClass $data,
        stdClass $category,
        \context $context,
        stdClass $form
    ): stdClass {
        global $USER;

        $question = new stdClass();
        $question->id = 0;
        $question->category = $category->id;
        $question->contextid = $context->id;
        $question->qtype = $form->qtype;
        $question->createdby = $USER->id;

        return $question;
    }

    /**
     * Build the form object that every question type expects.
     */
    private static function generate_default_form(
        string $name,
        stdClass $data,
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

    public static function execute(
        int $courseid,
        string $name,
        int $quizid,
        string $type,
        string $choices,
        int $page = 0
    ): array {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/question/engine/lib.php');
        require_once($CFG->libdir . '/questionlib.php');
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'name' => $name,
            'quizid' => $quizid,
            'type' => $type,
            'choices' => $choices,
            'page' => $page,
        ]);

        // Validate course module and context.
        $cm = get_coursemodule_from_instance('quiz', $params['quizid'], $params['courseid']);
        if (!$cm) {
            throw new moodle_exception('invalidquizid', 'local_courseapi', '', 'Quiz not found in the given course.');
        }
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('moodle/question:add', $context);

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

        $form = self::generate_default_form($params['name'], $questiondata, $category, $context, $qtype);
        $question = self::generate_default_question($questiondata, $category, $context, $form);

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

        $quiz = $DB->get_record('quiz', ['id' => $params['quizid']], '*', MUST_EXIST);
        $quiz->cmid = $cm->id;
        quiz_add_quiz_question($savedquestion->id, $quiz, $params['page']);

        // Determine the final slot position of the newly added question.
        $sql = "SELECT qs.slot, qs.page
                  FROM {quiz_slots} qs
                  JOIN {question_references} qr ON qr.itemid = qs.id
                       AND qr.component = 'mod_quiz'
                       AND qr.questionarea = 'slot'
                  JOIN {question_versions} qv ON qv.questionbankentryid = qr.questionbankentryid
                 WHERE qs.quizid = :quizid
                   AND qv.questionid = :questionid";
        $slotrecord = $DB->get_record_sql($sql, [
            'quizid' => $params['quizid'],
            'questionid' => $savedquestion->id,
        ]);

        return [
            'questionid' => (int) $savedquestion->id,
            'slot' => $slotrecord ? (int) $slotrecord->slot : 0,
            'page' => $slotrecord ? (int) $slotrecord->page : 0,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'questionid' => new external_value(PARAM_INT, get_string('return_questionid', 'local_courseapi')),
            'slot' => new external_value(PARAM_INT, get_string('return_slot', 'local_courseapi')),
            'page' => new external_value(PARAM_INT, get_string('return_page', 'local_courseapi')),
        ]);
    }
}