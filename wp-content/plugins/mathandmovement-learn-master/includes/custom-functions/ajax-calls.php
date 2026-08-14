<?php 
defined('ABSPATH') || exit; 
  
add_action( 'wp_ajax_nopriv_custom_create_categories_h5p','custom_create_categories_h5p' );
add_action( 'wp_ajax_custom_create_categories_h5p','custom_create_categories_h5p' );

add_action( 'wp_ajax_nopriv_display_categories','display_categories' ); 
add_action( 'wp_ajax_display_categories','display_categories' );

add_action( 'wp_ajax_nopriv_assign_assessment_ajax','assign_assessment_ajax' );
add_action( 'wp_ajax_assign_assessment_ajax','assign_assessment_ajax' );

add_action( 'wp_ajax_current_user_data','current_user_data' ); 
add_action( 'wp_ajax_nopriv_current_user_data','current_user_data' );

add_action( 'wp_ajax_create_classroom','create_classroom' ); 
add_action( 'wp_ajax_nopriv_create_classroom','create_classroom' );

add_action( 'wp_ajax_get_class_students','get_class_students' );
add_action( 'wp_ajax_nopriv_get_class_students','get_class_students' );

add_action( 'wp_ajax_update_classroom','update_classroom' );
add_action( 'wp_ajax_nopriv_update_classroom','update_classroom' );

add_action( 'wp_ajax_mutplie_classes_single_students','mutplie_classes_single_students' );
add_action( 'wp_ajax_nopriv_mutplie_classes_single_students','mutplie_classes_single_students' );

add_action( 'wp_ajax_educator_add_student','educator_add_student' );
add_action( 'wp_ajax_nopriv_educator_add_student','educator_add_student' );


add_action( 'wp_ajax_student_change_classroom_to_usermeta','student_change_classroom_to_usermeta' );
add_action( 'wp_ajax_nopriv_student_change_classroom_to_usermeta','student_change_classroom_to_usermeta' );

add_action( 'wp_ajax_add_student_classroom','add_student_classroom' );
add_action( 'wp_ajax_nopriv_add_student_classroom','add_student_classroom' );

add_action( 'wp_ajax_update_student','update_student' );
add_action( 'wp_ajax_nopriv_update_student','update_student' );

add_action( 'wp_ajax_archive_class','archive_class' );
add_action( 'wp_ajax_nopriv_archive_class','archive_class' );

add_action( 'wp_ajax_unarchive_class','unarchive_class' );
add_action( 'wp_ajax_nopriv_unarchive_class','unarchive_class' );

add_action( 'wp_ajax_view_single_student','view_single_student' );
add_action( 'wp_ajax_nopriv_view_single_student','view_single_student' );

add_action( 'wp_ajax_find_activities_search','find_activities_search' );
add_action( 'wp_ajax_nopriv_find_activities_search','find_activities_search' );

add_action( 'wp_ajax_add_course_toMyTeachingPlan','add_course_toMyTeachingPlan' );
add_action( 'wp_ajax_nopriv_add_course_toMyTeachingPlan','add_course_toMyTeachingPlan' );

add_action( 'wp_ajax_view_single_classroom','view_single_classroom' );
add_action( 'wp_ajax_nopriv_view_single_classroom','view_single_classroom' );

add_action( 'wp_ajax_find_activities_content','find_activities_content' );
add_action( 'wp_ajax_nopriv_find_activities_content','find_activities_content' );

add_action( 'wp_ajax_view_single_assessment','view_single_assessment' );
add_action( 'wp_ajax_nopriv_view_single_assessment','view_single_assessment' );

add_action( 'wp_ajax_assign_assessment','assign_assessment' );
add_action( 'wp_ajax_nopriv_assign_assessment','assign_assessment' );

add_action( 'wp_ajax_select_course_materials','select_course_materials' );
add_action( 'wp_ajax_nopriv_select_course_materials','select_course_materials' );

add_action( 'wp_ajax_edit_educator_profile','edit_educator_profile' );
add_action( 'wp_ajax_nopriv_edit_educator_profile','edit_educator_profile' );

add_action( 'wp_ajax_last_viewed_classroom','last_viewed_classroom' );
add_action( 'wp_ajax_nopriv_last_viewed_classroom','last_viewed_classroom' );

add_action( 'wp_ajax_update_profile_image','update_profile_image' );
add_action( 'wp_ajax_nopriv_update_profile_image','update_profile_image' );

add_action( 'wp_ajax_delete_category','DeleteCategory' );
add_action( 'wp_ajax_nopriv_delete_category','DeleteCategory' );

add_action( 'wp_ajax_educator_quesDay','educator_quesDay' );
add_action( 'wp_ajax_nopriv_educator_quesDayy','educator_quesDay' );
    
add_action( 'wp_ajax_educator_quesDay','educator_quesDay' );
add_action( 'wp_ajax_nopriv_educator_quesDay','educator_quesDay' );

add_action( 'wp_ajax_send_educator_quesDay','send_educator_quesDay' );
add_action( 'wp_ajax_nopriv_send_educator_quesDay','send_educator_quesDay' );

add_action( 'wp_ajax_students_activity','students_activity' );
add_action( 'wp_ajax_nopriv_students_activity','students_activity' );

add_action( 'wp_ajax_students_activity_graph','students_activity_graph' );
add_action( 'wp_ajax_nopriv_students_activity_graph','students_activity_graph' );

add_action( 'wp_ajax_getting_grades_value','getting_grades_value' );
add_action( 'wp_ajax_nopriv_getting_grades_value','getting_grades_value' );

add_action( 'wp_ajax_getting_tags_values','getting_tags_values' );
add_action( 'wp_ajax_nopriv_getting_tags_values','getting_tags_values' );

add_action( 'wp_ajax_view_check_tags_assesments','view_check_tags_assesments' );
add_action( 'wp_ajax_nopriv_view_check_tags_assesments','view_check_tags_assesments' );

add_action( 'wp_ajax_weekly_activity_record','weekly_activity_record' );
add_action( 'wp_ajax_nopriv_weekly_activity_record','weekly_activity_record' );

add_action( 'wp_ajax_class_students_lesson_progress_progress','class_students_lesson_progress_progress' );
add_action( 'wp_ajax_nopriv_class_students_lesson_progress_progress','class_students_lesson_progress_progress' );

add_action( 'wp_ajax_class_lesson_reports','class_lesson_reports' );
add_action( 'wp_ajax_nopriv_class_lesson_reports','class_lesson_reports' );

add_action( 'wp_ajax_get_lessons_onselect_progress','get_lessons_onselect_progress' );
add_action( 'wp_ajax_nopriv_get_lessons_onselect_progresss','get_lessons_onselect_progress' );

add_action( 'wp_ajax_get_concepts_progress','get_concepts_progress' );
add_action( 'wp_ajax_nopriv_get_concepts_progress','get_concepts_progress' );

add_action( 'wp_ajax_user_find_all_assessments','user_find_all_assessments');
add_action( 'wp_ajax_nopriv_user_find_all_assessments','user_find_all_assessments');

add_action( 'wp_ajax_single_assessment_question','single_assessment_question');
add_action( 'wp_ajax_nopriv_single_assessment_question','single_assessment_question');

add_action( 'wp_ajax_send_msgs_to_educator','send_msgs_to_educator');
add_action( 'wp_ajax_nopriv_send_msgs_to_educator','send_msgs_to_educator');

add_action( 'wp_ajax_student_home_screen_affrimation','student_home_screen_affrimation');
add_action( 'wp_ajax_nopriv_student_home_screen_affrimation','student_home_screen_affrimation');

add_action( 'wp_ajax_form_educator_student_custom_login', 'form_educator_student_custom_login' );
add_action( 'wp_ajax_nopriv_form_educator_student_custom_login', 'form_educator_student_custom_login' );



add_action('wp_ajax_save_last_selected_class_to_usermeta', 'save_last_selected_class_to_usermeta');
add_action( 'wp_ajax_nopriv_save_last_selected_class_to_usermeta','save_last_selected_class_to_usermeta' );

add_action( 'wp_ajax_educator_signup_form', 'educator_signup_form' );
add_action( 'wp_ajax_nopriv_educator_signup_form', 'educator_signup_form' );

add_action( 'wp_ajax_assign_school_to_educator', 'assign_school_to_educator' );
add_action( 'wp_ajax_nopriv_assign_school_to_educator', 'assign_school_to_educator' );

add_action( 'wp_ajax_save_educator_class_grade', 'save_educator_class_grade' );
add_action( 'wp_ajax_nopriv_save_educator_class_grade', 'save_educator_class_grade' );

add_action( 'wp_ajax_educator_add_new_school', 'educator_add_new_school' );
add_action( 'wp_ajax_nopriv_educator_add_new_school', 'educator_add_new_school' );

add_action( 'wp_ajax_user_update_session_assessment_type', 'user_update_session_assessment_type' );
add_action( 'wp_ajax_nopriv_user_update_session_assessment_type', 'user_update_session_assessment_type' );

add_action( 'wp_ajax_load_more_messages', 'load_more_messages' );
add_action( 'wp_ajax_nopriv_load_more_messages', 'load_more_messages' );

add_action( 'wp_ajax_educator_save_student_icon', 'educator_save_student_icon' );
add_action( 'wp_ajax_nopriv_educator_save_student_icon', 'educator_save_student_icon' );

add_action( 'wp_ajax_educator_single_student_progress', 'educator_single_student_progress' );
add_action( 'wp_ajax_nopriv_educator_single_student_progress', 'educator_single_student_progress' );

add_action( 'wp_ajax_educator_single_student_concept_progress', 'educator_single_student_concept_progress' );
add_action( 'wp_ajax_nopriv_educator_single_student_concept_progress', 'educator_single_student_concept_progress' );

add_action('wp_ajax_educator_courses_load_more_posts', 'educator_courses_load_more_posts');
add_action('wp_ajax_nopriv_educator_courses_load_more_posts', 'educator_courses_load_more_posts');

add_action('wp_ajax_change_grade_level_assessment_status', 'change_grade_level_assessment_status');
add_action('wp_ajax_nopriv_change_grade_level_assessment_status', 'change_grade_level_assessment_status');

add_action('wp_ajax_get_assessment_question_data', 'get_assessment_question_data');
add_action('wp_ajax_nopriv_get_assessment_question_data', 'get_assessment_question_data');

add_action('wp_ajax_get_all_concepts_progress', 'get_all_concepts_progress');
add_action('wp_ajax_nopriv_get_all_concepts_progress', 'get_all_concepts_progress');

add_action('wp_ajax_progress_report_lessons_data', 'progress_report_lessons_data');
add_action('wp_ajax_nopriv_progress_report_lessons_data', 'progress_report_lessons_data');

add_action('wp_ajax_send_refer_mail', 'send_refer_mail');
add_action('wp_ajax_nopriv_send_refer_mail', 'send_refer_mail');

add_action( 'wp_ajax_educator_save_class_icon', 'educator_save_class_icon' );
add_action( 'wp_ajax_nopriv_educator_save_class_icon', 'educator_save_class_icon' );

add_action( 'wp_ajax_educator_class_grade_changes', 'educator_class_grade_changes' );
add_action( 'wp_ajax_nopriv_educator_class_grade_changes', 'educator_class_grade_changes' );

add_action( 'wp_ajax_educator_update_password', 'educator_update_password');
add_action( 'wp_ajax_nopriv_educator_update_password', 'educator_update_password');

add_action( 'wp_ajax_archieve_student', 'archieve_student');
add_action( 'wp_ajax_nopriv_archieve_student', 'archieve_student');

add_action( 'wp_ajax_delete_student', 'delete_student');
add_action( 'wp_ajax_nopriv_delete_student', 'delete_student');

add_action( 'wp_ajax_delete_class', 'delete_class');
add_action( 'wp_ajax_nopriv_delete_class', 'delete_class');

add_action( 'wp_ajax_get_material_downloadable_content', 'get_material_downloadable_content');
add_action( 'wp_ajax_nopriv_get_material_downloadable_content', 'get_material_downloadable_content');

add_action( 'wp_ajax_get_assessment_comparison_data_progress_report', 'get_assessment_comparison_data_progress_report');
add_action( 'wp_ajax_nopriv_get_assessment_comparison_data_progress_report', 'get_assessment_comparison_data_progress_report');

add_action( 'wp_ajax_skip_add_material', 'skip_add_material');
add_action( 'wp_ajax_nopriv_skip_add_material', 'skip_add_material');

add_action( 'wp_ajax_clicked_on_take_me_to_my_dashboard', 'clicked_on_take_me_to_my_dashboard_function');
add_action( 'wp_ajax_nopriv_clicked_on_take_me_to_my_dashboard', 'clicked_on_take_me_to_my_dashboard_function');

add_action( 'wp_ajax_delete_educator_student', 'delete_educator_student');
add_action( 'wp_ajax_nopriv_delete_educator_student', 'delete_educator_student');

add_action('wp_ajax_register_users_ajax', 'register_users_ajax');
add_action('wp_ajax_nopriv_register_users_ajax', 'register_users_ajax');

add_action('wp_ajax_ajax_processing_form_data', 'ajax_processing_form_data');
add_action('wp_ajax_nopriv_ajax_processing_form_data', 'ajax_processing_form_data');

add_action('wp_ajax_skip_add_students', 'skip_add_students'); 
add_action('wp_ajax_nopriv_ajax_skip_add_students', 'skip_add_students');

add_action('wp_ajax_educator_move_to_dashboard', 'educator_move_to_dashboard'); 
add_action('wp_ajax_nopriv_ajax_educator_move_to_dashboard', 'educator_move_to_dashboard');

add_action('wp_ajax_educator_leave_feedback', 'educator_leave_feedback'); 
add_action('wp_ajax_nopriv_educator_leave_feedback', 'educator_leave_feedback');

add_action('wp_ajax_show_educator_quesDay', 'show_educator_quesDay'); 
add_action('wp_ajax_nopriv_show_educator_quesDay', 'show_educator_quesDay');

add_action('wp_ajax_get_user_h5p_result_response', 'get_user_h5p_result_response'); 
add_action('wp_ajax_nopriv_get_user_h5p_result_response', 'get_user_h5p_result_response');

add_action('wp_ajax_save_selected_educator_video_resource', 'save_selected_educator_video_resource'); 
add_action('wp_ajax_nopriv_save_selected_educator_video_resource', 'save_selected_educator_video_resource');

add_action('wp_ajax_save_selected_student_movement_video', 'save_selected_student_movement_video'); 
add_action('wp_ajax_nopriv_save_selected_student_movement_video', 'save_selected_student_movement_video');

add_action('wp_ajax_send_source_video_to_students', 'send_source_video_to_students'); 
add_action('wp_ajax_nopriv_send_source_video_to_students', 'send_source_video_to_students');

add_action('wp_ajax_updateFeedbackSeencolumn', 'updateFeedbackSeencolumn'); 
add_action('wp_ajax_nopriv_updateFeedbackSeencolumn', 'updateFeedbackSeencolumn');

add_action('wp_ajax_notification_set_seen', 'notification_set_seen'); 
add_action('wp_ajax_nopriv_notification_set_seen', 'notification_set_seen');

add_action('wp_ajax_all_clear_notification', 'all_clear_notification'); 
add_action('wp_ajax_nopriv_all_clear_notification', 'all_clear_notification');

add_action('wp_ajax_populate_educator_QOTD', 'populate_educator_QOTD'); 
add_action('wp_ajax_nopriv_populate_educator_QOTD', 'populate_educator_QOTD');

add_action('wp_ajax_load_feedback_page', 'load_feedback_page_callback');
add_action('wp_ajax_nopriv_load_feedback_page', 'load_feedback_page_callback');

add_action( 'wp_ajax_educator_profile_save_class_icon', 'educator_profile_save_class_icon' );
add_action( 'wp_ajax_nopriv_educator_profile_save_class_icon', 'educator_profile_save_class_icon' );

// add_action( 'wp_ajax_educator_verify_2fa_code', 'educator_verify_2fa_code' );
// add_action( 'wp_ajax_nopriv_educator_verify_2fa_code', 'educator_verify_2fa_code' );

add_action('save_post', 'handle_learndash_course_created', 10, 3);

add_action('wp_ajax_verify_educator_2fa_code', 'verify_educator_2fa_code');
add_action('wp_ajax_nopriv_verify_educator_2fa_code', 'verify_educator_2fa_code'); 

add_action('wp_ajax_resend_2fa_code', 'resend_educator_2fa_code');
add_action('wp_ajax_nopriv_resend_2fa_code', 'resend_educator_2fa_code');