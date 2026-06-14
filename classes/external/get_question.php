<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;
use core_external\external_multiple_structure;
use moodle_exception;

class get_question extends external_api
{
    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid'   => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'quizid'     => new external_value(PARAM_INT, get_string('param_quizid', 'local_courseapi')),
            'questionid' => new external_value(PARAM_INT, get_string('param_questionid', 'local_courseapi')),
        ]);
    }

    public static function execute(int $courseid, int $quizid, int $questionid): array
    {
        global $CFG, $DB;

        require_once($CFG->libdir . '/questionlib.php');

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid'   => $courseid,
            'quizid'     => $quizid,
            'questionid' => $questionid,
        ]);

        // Validate course module and context.
        $cm = get_coursemodule_from_instance('quiz', $params['quizid'], $params['courseid']);
        if (!$cm) {
            throw new moodle_exception('invalidquizid', 'local_courseapi', '', 'Quiz not found in the given course.');
        }
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('moodle/question:viewall', $context);

        // Find the slot referencing this question within the quiz. The join on the
        // shared question bank entry tolerates being given any version of the question.
        $sql = "SELECT qs.slot, qs.page, qr.questionbankentryid, qr.version
                  FROM {quiz_slots} qs
                  JOIN {question_references} qr ON qr.itemid = qs.id
                       AND qr.component = 'mod_quiz'
                       AND qr.questionarea = 'slot'
                  JOIN {question_versions} qv ON qv.questionbankentryid = qr.questionbankentryid
                 WHERE qs.quizid = :quizid
                   AND qv.questionid = :questionid";
        $slotrecord = $DB->get_record_sql($sql, [
            'quizid'     => $params['quizid'],
            'questionid' => $params['questionid'],
        ]);

        if (!$slotrecord) {
            throw new moodle_exception('error_question_not_in_quiz', 'local_courseapi', '', (object) [
                'questionid' => $params['questionid'],
                'quizid'     => $params['quizid'],
            ]);
        }

        // Resolve the effective question version: the pinned version if the slot
        // references one, otherwise the latest version of the question bank entry.
        if (!empty($slotrecord->version)) {
            $currentquestionid = (int) $DB->get_field('question_versions', 'questionid', [
                'questionbankentryid' => $slotrecord->questionbankentryid,
                'version'             => $slotrecord->version,
            ], MUST_EXIST);
        } else {
            $latest = $DB->get_records(
                'question_versions',
                ['questionbankentryid' => $slotrecord->questionbankentryid],
                'version DESC',
                'id, questionid',
                0,
                1
            );
            $currentquestionid = (int) reset($latest)->questionid;
        }

        $question = $DB->get_record('question', ['id' => $currentquestionid], '*', MUST_EXIST);

        // Load the answer choices in their stored order.
        $answer_records = $DB->get_records('question_answers', ['question' => $question->id], 'id ASC');
        $choices = [];
        foreach ($answer_records as $answer) {
            $choices[] = [
                'answer'   => $answer->answer,
                'grade'    => (float) $answer->fraction,
                'feedback' => $answer->feedback ?? '',
            ];
        }

        return [
            'questionid'   => (int) $question->id,
            'quizid'       => (int) $params['quizid'],
            'name'         => $question->name,
            'type'         => $question->qtype,
            'questiontext' => $question->questiontext ?? '',
            'choices'      => $choices,
            'slot'         => (int) $slotrecord->slot,
            'page'         => (int) $slotrecord->page,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'questionid'   => new external_value(PARAM_INT,  get_string('return_questionid', 'local_courseapi')),
            'quizid'       => new external_value(PARAM_INT,  get_string('param_quizid', 'local_courseapi')),
            'name'         => new external_value(PARAM_TEXT, get_string('param_question_name', 'local_courseapi')),
            'type'         => new external_value(PARAM_TEXT, get_string('param_question_type', 'local_courseapi')),
            'questiontext' => new external_value(PARAM_RAW,  get_string('param_question_text', 'local_courseapi')),
            'choices'      => new external_multiple_structure(
                new external_single_structure([
                    'answer'   => new external_value(PARAM_RAW,   get_string('param_question_choice_answer', 'local_courseapi')),
                    'grade'    => new external_value(PARAM_FLOAT, get_string('param_question_choice_grade', 'local_courseapi')),
                    'feedback' => new external_value(PARAM_RAW,   get_string('param_question_choice_feedback', 'local_courseapi')),
                ])
            ),
            'slot'         => new external_value(PARAM_INT,  get_string('return_slot', 'local_courseapi')),
            'page'         => new external_value(PARAM_INT,  get_string('return_page', 'local_courseapi')),
        ]);
    }
}
