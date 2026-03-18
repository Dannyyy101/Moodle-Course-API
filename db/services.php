<?php
defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_courseapi_get_courses' => [
        'classname'   => 'local_courseapi\external\get_courses',
        'methodname'  => 'execute',
        'description' => 'Gibt eine Liste von Kursen zurück, optional gefiltert nach Kategorie-ID.',
        'type'        => 'read',
        'ajax'        => true,
    ],
    'local_courseapi_add_choice_to_section' => [
        'classname'   => 'local_courseapi\external\add_choice_to_section',
        'methodname'  => 'execute',
        'description' => 'Fügt eine Choice-Aktivität zu einem Kursabschnitt hinzu.',
        'type'        => 'write',
        'ajax'        => true,
    ],
    'local_courseapi_add_assignment_to_section' => [
        'classname'   => 'local_courseapi\external\add_assignment_to_section',
        'methodname'  => 'execute',
        'description' => 'Fügt eine Assignment-Aktivität (Aufgabe) zu einem Kursabschnitt hinzu.',
        'type'        => 'write',
        'ajax'        => true,
    ],
];