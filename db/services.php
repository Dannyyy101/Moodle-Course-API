<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_courseapi_get_courses' => [
        'classname' => 'local_courseapi\external\get_courses',
        'methodname' => 'execute',
        'description' => 'Returns a list of courses, optionally filtered by category ID.',
        'type' => 'read',
        'ajax' => true,
    ],
    'local_courseapi_add_choice_to_section' => [
        'classname' => 'local_courseapi\external\add_choice_to_section',
        'methodname' => 'execute',
        'description' => 'Adds a choice activity to a course section.',
        'type' => 'write',
        'ajax' => true,
    ],
    'local_courseapi_add_assignment_to_section' => [
        'classname' => 'local_courseapi\external\add_assignment_to_section',
        'methodname' => 'execute',
        'description' => 'Adds an assignment activity to a course section.',
        'type' => 'write',
        'ajax' => true,
    ],
    "local_course_api_create_quiz" => [
        "classname" => 'local_courseapi\external\create_quiz',
        "methodname" => "execute",
        "description" => "Creates a quiz.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_add_question_to_quiz" => [
        "classname" => 'local_courseapi\external\add_question_to_quiz',
        "methodname" => "execute",
        "description" => "Adds a question to a quiz.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_update_quiz" => [
        "classname" => 'local_courseapi\external\update_quiz',
        "methodname" => "execute",
        "description" => "Updates a quiz (content, settings, and/or position).",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_delete_quiz" => [
        "classname" => 'local_courseapi\external\delete_quiz',
        "methodname" => "execute",
        "description" => "Deletes a quiz.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_delete_question" => [
        "classname" => 'local_courseapi\external\delete_question',
        "methodname" => "execute",
        "description" => "Deletes a question from a quiz and the question bank.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_update_question" => [
        "classname" => 'local_courseapi\external\update_question',
        "methodname" => "execute",
        "description" => "Updates a question in a quiz (content and/or position).",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_update_assignment" => [
        "classname" => 'local_courseapi\external\update_assignment',
        "methodname" => "execute",
        "description" => "Updates an assignment activity (content, settings, and/or position).",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_delete_assignment" => [
        "classname" => 'local_courseapi\external\delete_assignment',
        "methodname" => "execute",
        "description" => "Deletes an assignment activity from a course.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_update_choice" => [
        "classname" => 'local_courseapi\external\update_choice',
        "methodname" => "execute",
        "description" => "Updates a choice activity (content, options, and/or position).",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_delete_choice" => [
        "classname" => 'local_courseapi\external\delete_choice',
        "methodname" => "execute",
        "description" => "Deletes a choice activity from a course.",
        "type" => "write",
        "ajax" => true,
    ],

    // Group management.
    "local_course_api_create_group" => [
        "classname" => 'local_courseapi\external\create_group',
        "methodname" => "execute",
        "description" => "Creates a group in a course.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_update_group" => [
        "classname" => 'local_courseapi\external\update_group',
        "methodname" => "execute",
        "description" => "Updates a group in a course.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_delete_group" => [
        "classname" => 'local_courseapi\external\delete_group',
        "methodname" => "execute",
        "description" => "Deletes a group from a course.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_add_member_to_group" => [
        "classname" => 'local_courseapi\external\add_member_to_group',
        "methodname" => "execute",
        "description" => "Adds a user to a group.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_remove_member_from_group" => [
        "classname" => 'local_courseapi\external\remove_member_from_group',
        "methodname" => "execute",
        "description" => "Removes a user from a group.",
        "type" => "write",
        "ajax" => true,
    ],

    // Choicegroup (Gruppenwahl) management.
    "local_course_api_create_choicegroup" => [
        "classname" => 'local_courseapi\external\create_choicegroup',
        "methodname" => "execute",
        "description" => "Creates a choicegroup (group choice) activity in a course section.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_update_choicegroup" => [
        "classname" => 'local_courseapi\external\update_choicegroup',
        "methodname" => "execute",
        "description" => "Updates a choicegroup (group choice) activity.",
        "type" => "write",
        "ajax" => true,
    ],
    "local_course_api_delete_choicegroup" => [
        "classname" => 'local_courseapi\external\delete_choicegroup',
        "methodname" => "execute",
        "description" => "Deletes a choicegroup (group choice) activity from a course.",
        "type" => "write",
        "ajax" => true,
    ],

    // Label (Textfeld) - create / update / delete.
    "local_course_api_create_label" => [
        "classname"   => 'local_courseapi\external\create_label',
        "methodname"  => "execute",
        "description" => "Creates a label (text field) in a course section.",
        "type"        => "write",
        "ajax"        => true,
    ],
    "local_course_api_update_label" => [
        "classname"   => 'local_courseapi\external\update_label',
        "methodname"  => "execute",
        "description" => "Updates a label (text field) activity (content and/or position).",
        "type"        => "write",
        "ajax"        => true,
    ],
    "local_course_api_delete_label" => [
        "classname"   => 'local_courseapi\external\delete_label',
        "methodname"  => "execute",
        "description" => "Deletes a label (text field) activity from a course.",
        "type"        => "write",
        "ajax"        => true,
    ],

    // Universal module delete.
    "local_course_api_delete_module" => [
        "classname" => 'local_courseapi\external\delete_module',
        "methodname" => "execute",
        "description" => "Deletes any course module by course ID and CM ID.",
        "type" => "write",
        "ajax" => true,
    ],
];