<?php

namespace local_courseapi\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

class get_resource_file extends external_api
{
    public static function execute_parameters(): external_function_parameters
    {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, get_string('param_courseid', 'local_courseapi')),
            'cmid'     => new external_value(PARAM_INT, get_string('param_cmid_resource', 'local_courseapi')),
        ]);
    }

    public static function execute(int $courseid, int $cmid): array
    {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'cmid'     => $cmid,
        ]);

        // Validate access at course level first, so a missing module can be
        // reported gracefully (found = false) instead of throwing.
        $course        = \get_course($params['courseid']);
        $coursecontext = \context_course::instance($course->id);
        self::validate_context($coursecontext);
        require_capability('moodle/course:manageactivities', $coursecontext);

        $cm = get_coursemodule_from_id('resource', $params['cmid'], $course->id, false, IGNORE_MISSING);
        if (!$cm) {
            return [
                'found'       => false,
                'cmid'        => 0,
                'name'        => '',
                'visible'     => 0,
                'filename'    => '',
                'filesize'    => 0,
                'contenthash' => '',
            ];
        }

        $context = \context_module::instance($cm->id);

        $sql = "SELECT f.id, f.contenthash, f.filesize, f.filename
                  FROM {files} f
                 WHERE f.contextid = :contextid
                   AND f.component = 'mod_resource'
                   AND f.filearea  = 'content'
                   AND f.filename <> '.'
              ORDER BY f.sortorder DESC, f.id ASC";
        $filerecords = $DB->get_records_sql($sql, ['contextid' => $context->id]);

        $contenthash = '';
        $filesize    = 0;
        $filename    = '';
        if ($filerecords) {
            $file        = reset($filerecords);
            $contenthash = $file->contenthash;
            $filesize    = (int) $file->filesize;
            $filename    = $file->filename;
        }

        return [
            'found'       => true,
            'cmid'        => (int) $cm->id,
            'name'        => $cm->name,
            'visible'     => (int) $cm->visible,
            'filename'    => $filename,
            'filesize'    => $filesize,
            'contenthash' => $contenthash,
        ];
    }

    public static function execute_returns(): external_single_structure
    {
        return new external_single_structure([
            'found'       => new external_value(PARAM_BOOL,     get_string('return_found', 'local_courseapi')),
            'cmid'        => new external_value(PARAM_INT,      get_string('return_cmid', 'local_courseapi')),
            'name'        => new external_value(PARAM_TEXT,     get_string('param_resource_name', 'local_courseapi')),
            'visible'     => new external_value(PARAM_INT,      get_string('param_visible', 'local_courseapi')),
            'filename'    => new external_value(PARAM_FILE,     get_string('param_resource_filename', 'local_courseapi')),
            'filesize'    => new external_value(PARAM_INT,      get_string('param_resource_filesize', 'local_courseapi')),
            'contenthash' => new external_value(PARAM_ALPHANUM, get_string('param_resource_contenthash', 'local_courseapi')),
        ]);
    }
}
