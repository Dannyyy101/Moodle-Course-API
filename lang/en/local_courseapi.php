<?php
// English language strings for local_courseapi.
$string['pluginname'] = 'Custom Course API';

// Common parameter descriptions.
$string['param_courseid'] = 'Course ID';
$string['param_sectionnum'] = 'Section number (0-based)';
$string['param_intro_html'] = 'Description (HTML allowed)';
$string['param_visible'] = 'Visibility for participants (1 = visible, 0 = hidden)';
$string['param_section_target'] = 'Target section number (0 = keep current)';
$string['param_previouselementid'] = 'Course module ID to place this element before (0 = end of section)';

// get_courses.
$string['param_categoryid'] = 'Category ID to filter by (0 for all)';
$string['return_course_id'] = 'The course ID';
$string['return_course_fullname'] = 'The full name of the course';
$string['return_course_shortname'] = 'The short name of the course';
$string['service_get_courses'] = 'Returns a list of courses, optionally filtered by category ID.';

// Choice - add / update / delete.
$string['param_choice_name'] = 'Name of the choice activity';
$string['param_choice_option'] = 'A choice option';
$string['param_choice_options'] = 'List of choice options';
$string['param_choice_allowmultiple'] = 'Allow multiple selections';
$string['return_cmid'] = 'Course module ID';
$string['return_visible'] = 'Module visibility';
$string['error_choice_min_options'] = 'A choice activity requires at least two options.';
$string['service_add_choice'] = 'Adds a choice activity to a course section.';
$string['service_update_choice'] = 'Updates a choice activity (content, options, and/or position).';
$string['service_delete_choice'] = 'Deletes a choice activity from a course.';

// Assignment - add / update / delete.
$string['param_assign_name'] = 'Assignment name';
$string['param_assign_intro'] = 'Assignment description (HTML allowed)';
$string['param_assign_duedate'] = 'Due date as Unix timestamp (0 = none)';
$string['param_assign_allowsubmissionsfromdate'] = 'Submissions open from Unix timestamp (0 = immediately)';
$string['param_assign_maxbytes'] = 'Maximum file size in bytes (0 = unlimited)';
$string['param_assign_maxfilesubmissions'] = 'Maximum number of uploadable files';
$string['param_assign_submissiontypes'] = 'Submission types as comma-separated list: onlinetext,file';
$string['service_add_assignment'] = 'Adds an assignment activity to a course section.';
$string['service_update_assignment'] = 'Updates an assignment activity (content, settings, and/or position).';
$string['service_delete_assignment'] = 'Deletes an assignment activity from a course.';

// Quiz - create / update / delete.
$string['param_quiz_name'] = 'Quiz name';
$string['param_quiz_password'] = 'Quiz password';
$string['param_quiz_timeopen'] = 'Start time as Unix timestamp (0 = immediately)';
$string['param_quiz_timeclose'] = 'End time as Unix timestamp (0 = never)';
$string['param_quiz_timelimit'] = 'Time limit in seconds (0 = no limit)';
$string['param_quiz_attempts'] = 'Number of allowed attempts (0 = unlimited)';
$string['param_quiz_grademethod'] = 'Grading method (1 = best attempt, 2 = average, 3 = first, 4 = last)';
$string['param_quiz_questionsperpage'] = 'Number of questions per page';
$string['param_quiz_navmethod'] = "Navigation method ('free' or 'seq' for sequential)";
$string['param_quiz_section'] = 'Course section/topic (section number) where the quiz should be placed';
$string['param_quizid'] = 'Quiz ID';
$string['param_quizid_update'] = 'ID of the quiz to update';
$string['param_quizid_course'] = 'ID of the course containing the quiz';
$string['param_quizid_delete'] = 'ID of the quiz to delete';
$string['return_quizid'] = 'ID of the new quiz';
$string['return_success'] = 'Success status';
$string['return_cmid_value'] = 'The course module ID';
$string['return_sectionid'] = 'The (new) section ID';
$string['return_message'] = 'Status message';
$string['error_quiz_not_in_course'] = 'Quiz (ID {$a->quizid}) does not belong to course (ID {$a->courseid}).';
$string['success_quiz_deleted'] = 'Quiz and associated question bank have been successfully deleted.';
$string['service_create_quiz'] = 'Creates a quiz.';
$string['service_update_quiz'] = 'Updates a quiz (content, settings, and/or position).';
$string['service_delete_quiz'] = 'Deletes a quiz.';

// Question - add / update / delete.
$string['param_questionid'] = 'Question ID';
$string['param_questionid_delete'] = 'ID of the question to delete';
$string['param_questionid_update'] = 'ID of the question to update';
$string['param_question_name'] = 'Question name';
$string['param_question_type'] = 'Question type (e.g. multichoice)';
$string['param_question_choices'] = 'JSON payload with questionText and choices array';
$string['param_question_page'] = 'Page number to insert the question on (0 = append to end)';
$string['param_question_slot'] = 'Target slot position (1-based). 0 = keep current position.';
$string['param_question_page_target'] = 'Target page number (1-based). 0 = keep current page.';
$string['param_question_text'] = 'The HTML text of the question shown to the student';
$string['param_question_choice_answer'] = 'The answer text of a choice (HTML allowed)';
$string['param_question_choice_grade'] = 'The grade fraction of a choice (1.0 = full credit, 0.0 = incorrect)';
$string['param_question_choice_feedback'] = 'The feedback for a choice (HTML allowed)';
$string['param_cmid_assign'] = 'Course module ID of the assignment';
$string['param_cmid_assign_delete'] = 'Course module ID of the assignment to delete';
$string['param_cmid_choice'] = 'Course module ID of the choice activity';
$string['param_cmid_choice_delete'] = 'Course module ID of the choice activity to delete';
$string['return_questionid'] = 'ID of the question';
$string['return_slot'] = 'Slot position of the question in the quiz';
$string['return_page'] = 'Page number of the question';
$string['return_success_bool'] = 'Whether the operation was successful';
$string['return_message_text'] = 'Status message';
$string['error_question_not_in_quiz'] = 'Question (ID {$a->questionid}) is not in quiz (ID {$a->quizid}).';
$string['success_question_deleted'] = 'Question has been successfully removed from the quiz and question bank.';
$string['success_assignment_deleted'] = 'Assignment successfully deleted.';
$string['success_choice_deleted'] = 'Choice activity successfully deleted.';
$string['error_assign_not_in_course'] = 'Assignment does not belong to the given course.';
$string['error_choice_not_in_course'] = 'Choice activity does not belong to the given course.';
$string['service_add_question'] = 'Adds a question to a quiz.';
$string['service_update_question'] = 'Updates a question in a quiz (content and/or position).';
$string['service_delete_question'] = 'Deletes a question from a quiz and the question bank.';

// Group - create / update / delete / members.
$string['param_group_name'] = 'Group name';
$string['param_group_description'] = 'Group description (HTML allowed)';
$string['param_group_enrolmentkey'] = 'Enrolment key for the group (optional)';
$string['param_group_visibility'] = 'Group visibility (0 = all, 1 = members, 2 = own, 3 = none)';
$string['param_group_participation'] = 'Participation mode (1 = enabled, 0 = disabled)';
$string['param_group_idnumber'] = 'ID number for the group (optional)';
$string['param_groupid'] = 'Group ID';
$string['param_groupid_update'] = 'ID of the group to update';
$string['param_groupid_delete'] = 'ID of the group to delete';
$string['param_userid'] = 'User ID';
$string['return_groupid'] = 'ID of the new group';
$string['success_group_created'] = 'Group successfully created.';
$string['success_group_updated'] = 'Group successfully updated.';
$string['success_group_deleted'] = 'Group successfully deleted.';
$string['success_member_added'] = 'User successfully added to the group.';
$string['success_member_removed'] = 'User successfully removed from the group.';
$string['error_group_not_in_course'] = 'Group (ID {$a->groupid}) does not belong to course (ID {$a->courseid}).';
$string['error_user_not_enrolled'] = 'User (ID {$a->userid}) is not enrolled in course (ID {$a->courseid}).';
$string['service_create_group'] = 'Creates a group in a course.';
$string['service_update_group'] = 'Updates a group in a course.';
$string['service_delete_group'] = 'Deletes a group from a course.';
$string['service_add_member_to_group'] = 'Adds a user to a group.';
$string['service_remove_member_from_group'] = 'Removes a user from a group.';

// Choicegroup (group choice) - create / update / delete.
$string['param_choicegroup_name'] = 'Name of the group choice activity';
$string['param_choicegroup_groupid'] = 'A group ID to offer as a choice';
$string['param_choicegroup_groupids'] = 'List of group IDs to offer as choices';
$string['param_choicegroup_multipleenrollments'] = 'Allow enrolling in multiple groups (1 = yes, 0 = no)';
$string['param_choicegroup_showresults'] = 'Show results (0 = never, 1 = after answer, 2 = after close, 3 = always)';
$string['param_choicegroup_allowupdate'] = 'Allow students to change their choice (1 = yes, 0 = no)';
$string['param_choicegroup_timeopen'] = 'Opening time as Unix timestamp (0 = immediately)';
$string['param_choicegroup_timeclose'] = 'Closing time as Unix timestamp (0 = no limit)';
$string['param_cmid_choicegroup'] = 'Course module ID of the group choice activity';
$string['param_cmid_choicegroup_delete'] = 'Course module ID of the group choice activity to delete';
$string['return_choicegroupid'] = 'ID of the new group choice activity';
$string['error_choicegroup_min_groups'] = 'A group choice activity requires at least one group.';
$string['error_choicegroup_not_in_course'] = 'Group choice (CM ID {$a->cmid}) does not belong to course (ID {$a->courseid}).';
$string['success_choicegroup_created'] = 'Group choice activity successfully created.';
$string['success_choicegroup_updated'] = 'Group choice activity successfully updated.';
$string['success_choicegroup_deleted'] = 'Group choice activity successfully deleted.';
$string['service_create_choicegroup'] = 'Creates a choicegroup (group choice) activity in a course section.';
$string['service_update_choicegroup'] = 'Updates a choicegroup (group choice) activity.';
$string['service_delete_choicegroup'] = 'Deletes a choicegroup (group choice) activity from a course.';

// Label (text field) - create / update / delete.
$string['param_label_name'] = 'Label name (optional; derived from content if left empty)';
$string['param_label_intro'] = 'Label content (HTML allowed)';
$string['param_cmid_label'] = 'Course module ID of the label activity';
$string['param_cmid_label_delete'] = 'Course module ID of the label activity to delete';
$string['error_label_not_in_course'] = 'Label activity does not belong to the given course.';
$string['success_label_deleted'] = 'Label activity successfully deleted.';
$string['service_create_label'] = 'Creates a label (text field) in a course section.';
$string['service_update_label'] = 'Updates a label (text field) activity (content and/or position).';
$string['service_delete_label'] = 'Deletes a label (text field) activity from a course.';

// Resource file (single-file resource activity).
$string['param_cmid_resource'] = 'Course module ID of the file resource activity';
$string['param_resource_name'] = 'Display name of the file resource activity';
$string['param_resource_filename'] = 'Name of the stored file';
$string['param_resource_filesize'] = 'Size of the stored file in bytes';
$string['param_resource_contenthash'] = 'SHA-1 content hash of the stored file (Moodle file storage hash)';
$string['return_found'] = 'Whether the activity was found (false if it was deleted)';

// GET endpoints.
$string['service_get_quiz']          = 'Returns quiz details by course ID and quiz instance ID.';
$string['service_get_question']      = 'Returns question details (multichoice) by course ID, quiz ID and question ID.';
$string['service_get_resource_file'] = 'Returns the stored file (name, size, SHA-1 content hash) of a resource activity by course ID and CM ID.';
$string['service_get_assignment']    = 'Returns assignment details by course ID and CM ID.';
$string['service_get_choice']        = 'Returns choice activity details by course ID and CM ID.';
$string['service_get_label']         = 'Returns label details by course ID and CM ID.';
$string['service_get_choicegroup']   = 'Returns group choice details by course ID and CM ID.';
$string['service_get_group']         = 'Returns group details by course ID and group ID.';
$string['service_get_group_members'] = 'Returns user IDs of all members of a group.';

// Universal module delete.
$string['param_cmid_delete'] = 'Course module ID of the activity to delete';
$string['error_cm_not_in_course'] = 'Course module (CM ID {$a->cmid}) does not belong to course (ID {$a->courseid}).';
$string['success_module_deleted'] = 'Activity successfully deleted.';
$string['service_delete_module'] = 'Deletes any course module by course ID and CM ID.';