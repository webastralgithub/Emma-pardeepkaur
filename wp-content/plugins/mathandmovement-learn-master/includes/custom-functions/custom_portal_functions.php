<?php

defined('ABSPATH') || exit;
global $wp_session;
session_start();

function create_multiple_tables()
{
    global $wpdb;

    $table_names = [
        'educator_student_notification' => $wpdb->prefix . 'educator_student_notification',
        'assessment_feedback' => $wpdb->prefix . 'assessment_feedback',
        'question_of_day_history' =>  $wpdb->prefix . 'question_of_day_history',
        'students_assessments_feedback' => $wpdb->prefix . 'students_assessments_feedback',
        'grades_shown' => $wpdb->prefix . 'grades_shown',
        'custom_h5p_questions_metadata' => $wpdb->prefix . 'custom_h5p_questions_metadata',
        'funmath_questions_results' => $wpdb->prefix . 'funmath_questions_results',
        'funmath_chat' => $wpdb->prefix . 'funmath_chat',
        'questions_results_response' => $wpdb->prefix . 'questions_results_response',
        'custom_h5p_categories' => $wpdb->prefix . 'custom_h5p_categories',
        'h5p_contents_categories' => $wpdb->prefix . 'h5p_contents_categories',
        'custom_classroom_course_progress' => $wpdb->prefix . 'custom_classroom_course_progress',

    ];

    $charset_collate = $wpdb->get_charset_collate();

    $sql_queries = [
        "CREATE TABLE IF NOT EXISTS {$table_names['educator_student_notification']} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            sender_type CHAR(255),
            receiver_type CHAR(255),
            sender_id bigint(20) UNSIGNED NOT NULL,
            receiver_ids text NOT NULL,
            message text NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['assessment_feedback']} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT,
            educator_id INT,
            assessment_id INT,
            assessment_type CHAR(255),
            assessment_result_type CHAR(255),
            educator_feedback LONGTEXT
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['question_of_day_history']} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            content_id INT,
            educator_id INT,
            question_title CHAR(255),
            question_answer CHAR(255),
            assigned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['students_assessments_feedback']} (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        educator_id INT,
        assessment_id INT,
        assessment_type CHAR(255),
        assessment_result_type CHAR(255),
        educator_feedback LONGTEXT,
        course_id INT,
        class_id INT,
        quiz_post_id INT,
        question_post_id INT,
        seen TINYINT(1)
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['grades_shown']} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            grade_name CHAR(255)
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['custom_h5p_questions_metadata']} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            content_id CHAR(255),
            meta_key CHAR(255),
            meta_value CHAR(255)
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['funmath_questions_results']} (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            user_id INT(11) NOT NULL,
            max_score INT(11) NOT NULL,
            score INT(11) NOT NULL,
            content_id INT(11) NOT NULL,
            question_assessment_type VARCHAR(255) NULL,
            opened INT(200) NULL,
            finished INT(200) NULL,
            time_spent INT(200) NOT NULL,
            submitted_date TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['custom_classroom_course_progress']} (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            user_id INT(11) NOT NULL,
            class_id INT(11) NOT NULL,
            course_id INT NOT NULL,
            status VARCHAR(200) DEFAULT 'not_started'
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['funmath_chat']} (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            sender_id INT(11) NOT NULL,
            class_id INT(11) NOT NULL,
            receiver_id INT(11) NOT NULL,
            message_content text NOT NULL,
            receiver_seen INT(200) NULL,
            timestamp TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['questions_results_response']} (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            user_id INT(11) NOT NULL,
            content_id INT(11) NOT NULL,
            course_id INT(11) NULL,
            assessment_result_type CHAR(255) NOT NULL,
            response CHAR(255) NOT NULL
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['custom_h5p_categories']} (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            name CHAR(255) NOT NULL
        ) $charset_collate;",

        "CREATE TABLE IF NOT EXISTS {$table_names['h5p_contents_categories']} (
            content_id INT UNSIGNED NOT NULL,
            category_id INT UNSIGNED NOT NULL,
            PRIMARY KEY  (content_id,category_id)
        ) $charset_collate;"
    ];

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

    foreach ($sql_queries as $sql) {
        dbDelta($sql);
    }

    $table_name_grades_shown = $table_names['grades_shown'];
    $existing_grades = $wpdb->get_var("SELECT COUNT(*) FROM $table_name_grades_shown");

    if ($existing_grades == 0) {
        $initial_values = [
            'kindergarten',
            'first grade',
            'second grade',
            'third grade',
            'fourth grade',
            'fifth grade',
            'sixth grade',
            'seventh grade',
            'eighth grade'
        ];

        foreach ($initial_values as $grade_name) {
            $wpdb->insert($table_name_grades_shown, ['grade_name' => $grade_name]);
        }
    }
}

add_action('init', 'create_multiple_tables');


function store_notification_message(
    $message,
    $sender_type,
    $receiver_type,
    $grade = null,
    $notification_type,
    $notification_result_type,
    $notification_content_id,
    $class_id,
    $course_id,
    $quiz_post_id,
    $question_post_id,
    $receiver_id
) {
    global $wpdb;
    $notification_table = $wpdb->prefix . 'educator_student_notification';

    // Check if the sender is an admin and return false if it's the admin
    if ($sender_type === 'admin' && current_user_can('administrator')) {
        return false;  // No notifications for admin sender
    }

    // Determine sender ID based on whether a course creator admin ID is provided
    $sender_id = get_current_user_id();

    $receiver_ids_array = array();

    // Logic for educator to student notifications
    if ($sender_type === 'educator' && $receiver_type === 'student') {

        if ($notification_type == 'mat-pre-post' || $notification_type == 'new_message' || $notification_type == 'course' || $notification_type == 'assessment') {
            $receiver_ids_array[$receiver_id] = 1;
        } else {
            $educator_last_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
            $sender_all_receivers = get_all_educator_students_multiple_classes($sender_id, $educator_last_class_id, true);
            foreach ($sender_all_receivers as $receiver) {
                $receiver_ids_array[$receiver] = 1;
            }
        }
    }

    // Logic for student to educator notifications
    elseif ($sender_type === 'student' && $receiver_type === 'educator') {
        $receiver_id = get_user_meta($sender_id, 'educator_id', true);
        if ($receiver_id) {
            $receiver_ids_array[$receiver_id] = 1;
        }
    }

    // If no receivers found, return false
    if (empty($receiver_ids_array)) {
        return false;
    }

    // Convert receiver IDs array to JSON format
    $receiver_ids_array_json = json_encode($receiver_ids_array);

    // Insert notification record into the database
    $insert_data = array(
        'sender_type' => $sender_type,
        'receiver_type' => $receiver_type,
        'sender_id' => $sender_id,
        'receiver_ids' => $receiver_ids_array_json,
        'message' => wp_kses_post($message),
        'notification_type' => $notification_type,
        'notification_result_type' => $notification_result_type,
        'notification_content_id' => $notification_content_id,
        'class_id' => $class_id,
        'course_id' => $course_id,
        'quiz_post_id' => $quiz_post_id,
        'question_post_id' => $question_post_id
    );

    // Perform the database insert
    $inserted = $wpdb->insert($notification_table, $insert_data);

    // Check if insertion was successful
    return ($inserted !== false) ? true : false;
}



function get_all_educator_students($educator_id, $only_keys)
{
    global $wpdb;
    $educator_class_id = '513';
    $educator_all_students = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT user_id 
            FROM {$wpdb->prefix}usermeta 
            WHERE meta_key = %s 
            AND meta_value LIKE %s 
            AND user_id NOT IN (
                SELECT user_id 
                FROM {$wpdb->prefix}usermeta 
                WHERE meta_key = 'student_archive_status' 
                AND meta_value = '1'
            )",
            'classrooms',
            $wpdb->esc_like($educator_class_id)
        )
    );
    if ($only_keys) {

        $studentKeysArray = array_map(function ($item) {
            return $item->user_id;
        }, $educator_all_students);

        return $studentKeysArray;
    } else {
        return $educator_all_students;
    }
}

function save_last_selected_class_to_usermeta()
{
    if (!is_user_logged_in()) {
        echo json_encode(array(
            'status'  => 'error',
            'message' => 'User not logged in'
        ));
        wp_die();
    }

    $user_id = get_current_user_id();
    $class_id = isset($_POST['class_id']) ? intval($_POST['class_id']) : 0;

    if ($class_id) {
        update_user_meta($user_id, 'last_selected_class_id', $class_id);

        $response = array(
            'status'    => 'success',
            'message'   => 'Class saved successfully',
            'class_id'  => $class_id
        );
    } else {
        $response = array(
            'status'  => 'error',
            'message' => 'Invalid class ID'
        );
    }

    echo json_encode($response);
    wp_die();
}


function student_change_classroom_to_usermeta()
{
    if (!is_user_logged_in()) {
        echo json_encode(array(
            'status'  => 'error',
            'message' => 'User not logged in'
        ));
        wp_die();
    }

    $user_id = get_current_user_id();
    $stu_class_id = isset($_POST['stu_class_id']) ? intval($_POST['stu_class_id']) : 0;

    if ($stu_class_id) {
        update_user_meta($user_id, 'multiples_classrooms', $stu_class_id);

        $educator_id = get_user_meta($user_id, 'educator_id', true);
        $student_courses_str_check = is_course_assigned_to_class_for_student($educator_id, $stu_class_id);
        $student_courses = explode(',', $student_courses_str_check);

        echo json_encode(array(
            'status'  => 'success',
            'message' => 'Classroom saved successfully.',
            'class_id' => $stu_class_id,
            'course_id' => $student_courses[0]
        ));
    } else {
        echo json_encode(array(
            'status'  => 'error',
            'message' => 'Invalid class ID'
        ));
    }

    wp_die();
}


function get_all_educator_students_multiple_classes($educator_id, $class_id, $only_keys)
{
    global $wpdb;

    $educator_class_id = $class_id;

    $students_with_archive_status = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT user_id 
            FROM {$wpdb->prefix}usermeta 
            WHERE meta_key LIKE %s 
            AND meta_value != '1'",
            'student_archive_status_' . $educator_class_id
        )
    );
    $matched_students = [];

    foreach ($students_with_archive_status as $student) {
        // Get the classrooms meta for the student
        $classrooms_meta_value = get_user_meta($student->user_id, 'classrooms', true);

        $classrooms_array = explode(',', $classrooms_meta_value);

        if (in_array($class_id, $classrooms_array)) {
            $matched_students[] = $student->user_id;
        }
    }

    $educator_all_students = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT user_id 
            FROM {$wpdb->prefix}usermeta 
            WHERE meta_key = %s 
            AND meta_value LIKE %s 
            AND user_id NOT IN (
                SELECT user_id 
                FROM {$wpdb->prefix}usermeta 
                WHERE meta_key = %s 
                AND meta_value = '1'
            )",
            'classrooms',
            '%' . $wpdb->esc_like($educator_class_id) . '%',
            'student_archive_status_' . $educator_class_id
        )
    );

    $final_students = array_filter($educator_all_students, function ($student) use ($matched_students) {
        return in_array($student->user_id, $matched_students);
    });

    if ($only_keys) {
        $studentKeysArray = array_map(function ($item) {
            return $item->user_id;
        }, $final_students);

        return $studentKeysArray;
    } else {
        // Return the full student details
        return $final_students;
    }
}


function get_students_by_educator_and_class($educator_id, $class_id)
{
    global $wpdb;

    $students = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT user_id 
            FROM {$wpdb->prefix}usermeta 
            WHERE meta_key = %s 
            AND meta_value = %s",
            'educator_id',
            $educator_id
        )
    );

    $matched_students = [];

    foreach ($students as $student) {
        $classrooms = get_user_meta($student->user_id, 'classrooms', true);

        if (!$classrooms) {
            continue;
        }

        $classroom_ids = explode(',', $classrooms);

        if (in_array($class_id, $classroom_ids)) {
            $matched_students[] = $student->user_id;
        }
    }

    return $matched_students;
}



function add_meta_viewport()
{
    if (is_page() && strpos($_SERVER['REQUEST_URI'], '/account/') !== false) {
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n";
    }
}

add_action('wp_head', 'add_meta_viewport');

function display_categories()
{

    global $wpdb;
    $category_table_name = $wpdb->prefix . "custom_h5p_categories";
    $category_content_table_name = $wpdb->prefix . "h5p_contents_categories";
    $current_content_id = $_POST["current_content_id"];

    $get_categories = $wpdb->get_row("SELECT category_id from " . $category_content_table_name . " WHERE content_id = " . $current_content_id);


    if ($get_categories) {
        $get_category_names = $wpdb->get_row("SELECT name from " . $category_table_name . " WHERE id = " . $get_categories->category_id);

        echo $get_category_names = $get_category_names->name;
    }

    wp_die();
}


function custom_create_categories_h5p()
{
    global $wpdb;
    $all_categories = $_POST["categories"];
    $current_content_id = $_POST["current_content_id"];


    $exists = $wpdb->get_row($wpdb->prepare(
        "SELECT t.id, ct.content_id
             FROM {$wpdb->prefix}custom_h5p_categories t
        LEFT JOIN {$wpdb->prefix}h5p_contents_categories ct ON ct.content_id = %d AND ct.category_id = t.id
            WHERE t.name = %s",
        $current_content_id,
        $all_categories
    ));

    if (empty($exists)) {
        // Create category
        $exists = array('name' => $all_categories);
        $wpdb->insert("{$wpdb->prefix}custom_h5p_categories", $exists, array('%s'));
        $exists = (object) $exists;
        $exists->id = $wpdb->insert_id;
    }
    $category_ids[] = $exists->id;

    if (empty($exists->content_id)) {
        // Connect to content
        $wpdb->insert("{$wpdb->prefix}h5p_contents_categories", array('content_id' => $current_content_id, 'category_id' => $exists->id), array('%d', '%d'));
    }

    wp_die();
}


function populate_educator_QOTD()
{

    global $wpdb;

    $selected_category = $_POST['selectedCat'];
    $educator_grade = $_POST['educatorGrade'];
    $get_current_month = date('F');

    $data = '';


    $query = $wpdb->prepare(
        "SELECT DISTINCT a.content_id
            FROM {$wpdb->prefix}custom_h5p_questions_metadata a
            JOIN {$wpdb->prefix}custom_h5p_questions_metadata b ON a.content_id = b.content_id
            JOIN {$wpdb->prefix}h5p_contents_categories hcc ON hcc.content_id = a.content_id
            JOIN {$wpdb->prefix}custom_h5p_categories hc ON hc.id = hcc.category_id
            WHERE (a.meta_key = 'assessment_type' AND a.meta_value = 'ques-of-day')
            AND (b.meta_key = 'grade' AND b.meta_value = %s)
            AND hc.id = %d",
        $educator_grade,
        $selected_category
    );

    $get_all_content_ids = $wpdb->get_results($query);

    $content_ids = array();

    foreach ($get_all_content_ids as $result) {
        $content_ids[] = $result->content_id;
    }
    if (!empty($get_all_content_ids)):
        $content_ids_list = implode(',', $content_ids);
        $getallQuestions = $wpdb->get_results(
            "SELECT id, title FROM {$wpdb->prefix}h5p_contents WHERE id IN ($content_ids_list)"
        );
    endif;

    if ($getallQuestions) {
        foreach ($getallQuestions as $key => $single_content) {
            $title = $single_content->title;
            $data .= "<li class='dropdown-item' data-attribute='" . $single_content->id . "'>" . $title . "</li>";
        }
        echo json_encode(array(
            'status' => 'success',
            'message' => '',
            'data' => $data
        ));
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => '',
            'data' => $data
        ));
    }


    wp_die();
}



function assign_assessment_ajax()
{
    global $wpdb;
    $course_data = $_POST['assignment'];

    foreach ($course_data as $key => $single_course_data) {
        update_post_meta($single_course_data['course_id'], "pre_assessment", $single_course_data['pre_assessment']);
        update_post_meta($single_course_data['course_id'], "post_assessment", $single_course_data['post_assessment']);
    }
    die();
}

function students_activity()
{
    global $wpdb;

    $query_args = array(
        'post_type' => 'sfwd-courses',
        'post_status' => 'publish',
        'fields' => 'ids',
        'orderby' => 'title',
        'order' => 'ASC',
        'nopaging' => true
    );

    $query = new WP_Query($query_args);
    $total_time_all = 0;
    foreach ($query->posts as $values) {
        $sql = "SELECT activity_started, activity_updated from {$wpdb->prefix}learndash_user_activity where course_id= '$values' and activity_type ='course'";
        $result = $wpdb->get_results($sql);
        $total_time = 0;
        foreach ($result as $results) {
            $value1 = $results->activity_started;
            $value2 = $results->activity_updated;
            $subtracted_time = $value2 - $value1;
            $total_time = $total_time + $subtracted_time;
        }

        $total_time_all = $total_time_all + $total_time;
    }



    $total_time_all = ($total_time_all > 0) ? (round($total_time_all / (60 * 60), 2)) : 0;

    $week_time_all = 0;
    foreach ($query->posts as $values) {
        $Wsql = "SELECT activity_started, activity_updated from {$wpdb->prefix}learndash_user_activity where course_id= '$values' and activity_type ='course' and WEEK(DATE_FORMAT(FROM_UNIXTIME(`activity_started`), '%Y-%m-%d %H'), 1) = WEEK(DATE_FORMAT(NOW(), '%Y-%m-%d %H'), 1)";

        $Wresult = $wpdb->get_results($Wsql);

        $week_time = 0;

        foreach ($Wresult as $Wresults) {

            $value1W = $Wresults->activity_started;
            $value2W = $Wresults->activity_updated;
            $subtracted_timeW = $value2W - $value1W;
            $week_time = $week_time + $subtracted_timeW;
        }
        $week_time_all = $week_time_all + $week_time;
    }
    $week_time_all = ($week_time_all > 0) ? (round($week_time_all / (60 * 60), 2)) : 0;

    $today_time_all = 0;
    foreach ($query->posts as $values) {
        $Wsql = "SELECT activity_started, activity_updated from {$wpdb->prefix}learndash_user_activity where course_id= '$values' and activity_type ='course' and DATE_FORMAT(FROM_UNIXTIME(`activity_started`), '%Y-%m-%d') = DATE_FORMAT(NOW(), '%Y-%m-%d')";
        $Wresult = $wpdb->get_results($Wsql);
        $today_time = 0;

        foreach ($Wresult as $Wresults) {

            $value1W = $Wresults->activity_started;

            $value2W = $Wresults->activity_updated;
            $subtracted_timeW = $value2W - $value1W;
            $today_time = $today_time + $subtracted_timeW;
        }
        $today_time_all = $today_time_all + $today_time;
    }
    $today_time_all = ($today_time_all > 0) ? (round($today_time_all / (60 * 60), 2)) : 0;

    $content = array("status" => "success", "data" => array("total_time_all" => $total_time_all, "week_time_all" => $week_time_all, "today_time_all" => $today_time_all));

    echo json_encode($content);
    exit();
}
function students_activity_graph()
{
    global $wpdb;
    $customQuery = '';
    if (isset($_POST['start_date']) && $_POST['start_date'] != '') {
        $start_date = strtotime($_POST['start_date']);
        $end_date = strtotime($_POST['end_date']);

        $customQuery .= " where DATE_FORMAT(FROM_UNIXTIME(`opened`), '%Y-%m-%d') >= DATE_FORMAT(FROM_UNIXTIME($start_date), '%Y-%m-%d') 
			AND DATE_FORMAT(FROM_UNIXTIME(`finished`), '%Y-%m-%d') <= DATE_FORMAT(FROM_UNIXTIME($end_date), '%Y-%m-%d')";
    }
    $sql = "SELECT *,COUNT(*) as total_attempet,rs.score FROM `{$wpdb->prefix}h5p_results` as rs Left join {$wpdb->prefix}h5p_contents as cn on rs.content_id = cn.id " . $customQuery;

    $results = $wpdb->get_results($sql);
    $total_attempeted = 0;
    $total_correct = 0;
    $total_spend_time = 0;
    foreach ($results as $result) {

        $value1W = $result->opened;
        $value2W = $result->finished;
    }
    exit();
}

function current_user_data()
{
    $current_user_id = get_current_user_id();
    $user = new WP_User($current_user_id);
}

function update_profile_image()
{
    print_r($_FILES);
    die;
}
function DeleteCategory()
{
    $category_name = $_POST['data'];
    global $wpdb;
    $query = "update wp_custom_h5p_categories set categories=replace(categories,'$category_name,','')";
    $query2 = "update wp_custom_h5p_categories set categories=replace(categories,'$category_name','')";
    echo $query;
    $sql = $wpdb->query($query);
    $sql2 = $wpdb->query($query2);
    if ($sql) {
        echo "done";
    } else if ($sql2) {
        echo "done";
    } else {
        echo "not done";
        print_r(mysqli_errno($wpdb));
    }
}

function get_unique_slug($term_name, $taxonomy)
{
    $base_slug = sanitize_title($term_name);
    $slug = $base_slug;
    $i = 1;

    while (term_exists($slug, $taxonomy)) {
        $slug = $base_slug . '-' . $i;
        $i++;
    }

    return $slug;
}

function create_classroom()
{
    global $wpdb;

    $current_id      = get_current_user_id();
    $class_name      = sanitize_text_field($_POST["class_name"]);
    $selected_grade  = intval($_POST["selected_grade"]);
    $school_id       = intval($_POST["school_id"]);
    $students        = $_POST['students'];

    // Get grade name
    $query = $wpdb->prepare("SELECT grade_name FROM {$wpdb->prefix}grades_shown WHERE id = %d", $selected_grade);
    $grade_name = $wpdb->get_var($query);
    $unique_grade_slug = get_unique_slug($grade_name, "classrooms");

    // --- Directly create class (no duplicate check) ---
    $parent_term = wp_insert_term($class_name, "classrooms", [
        'slug' => sanitize_title($class_name) . '-' . uniqid(), // always unique slug
    ]);

    if (is_wp_error($parent_term)) {
        $response = array(
            'status' => 'error',
            'message' => $parent_term->get_error_message()
        );
        echo json_encode($response);
        wp_die();
    }

    $parent_term_id = $parent_term['term_id'];

    // Add class ID to educator meta
    $existing_classes = get_user_meta($current_id, "educator_classes", true);
    $class_array = !empty($existing_classes) ? explode(",", $existing_classes) : [];

    if (!in_array($parent_term_id, $class_array)) {
        $class_array[] = $parent_term_id;
        update_user_meta($current_id, "educator_classes", implode(",", $class_array));
    }

    // Link class to school
    $school_terms = wp_get_object_terms($school_id, 'classrooms');
    $school_term_ids = wp_list_pluck($school_terms, 'term_id');
    $school_term_ids[] = $parent_term_id;
    wp_set_post_terms($school_id, $school_term_ids, 'classrooms');

    // Add random icon
    $icon_dir = MATHANDMOVEMENT_LEARNMASTER_PATH . "assets/classroomIcons/";
    $icons = array_diff(scandir($icon_dir), ['.', '..']);
    if (!empty($icons)) {
        $icon = $icons[array_rand($icons)];
        add_term_meta($parent_term_id, 'class_profile_img', $icon, true);
    }

    // Create sub-term (grade)
    $sub_term = wp_insert_term($grade_name, "classrooms", [
        'slug'   => sanitize_title($grade_name) . '-' . uniqid(), // also make grade slug unique
        'parent' => $parent_term_id
    ]);

    // Assign students to the class
    foreach ($students as $user) {
        update_user_meta($user, "classrooms", $parent_term_id);
    }

    // Success response
    $response = array(
        'status' => 'success',
        'message' => 'Classroom created successfully.'
    );
    echo json_encode($response);
    wp_die();
}


function get_class_students()
{
    $selected_Class = $_POST['selected_class'];
    print_r($_POST['selected_class']);
    wp_die();
}


function send_educator_quesDay()
{
    global $wpdb;

    $current_id = get_current_user_id();
    $question = $_POST['selected_quesDay'];
    $selected_date = $_POST['selected_date'];
    $selected_class_id = $_POST['selected_class_id'];
    $current_date = date('Y-m-d');
    $check_prev_assigned = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}question_of_day_history 
            WHERE content_id = %s 
            AND DATE(assigned_date) = %s
            AND educator_id = %d
            AND class_id = %d",
            $question,
            $current_date,
            $current_id,
            $selected_class_id
        )
    );

    if (!$check_prev_assigned) {
        $wpdb->query('START TRANSACTION');
        try {
            $currentQuesDayDate_clsid = 'currentQuesDayDate_' . $selected_class_id;
            $currentQuesDay_clsid = 'currentQuesDay_' . $selected_class_id;

            update_user_meta($current_id, $currentQuesDayDate_clsid, $selected_date);
            update_user_meta($current_id, $currentQuesDay_clsid, $question);


            $assessment_results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}h5p_contents WHERE id = %d",
                    $question
                )
            );

            // $assessment_results = json_decode($assessment_results[0]->filtered, true);

            if (!empty($assessment_results[0]->filtered)) {
                $assessment_results = json_decode($assessment_results[0]->filtered, true);
            } else {
                $assessment_results = json_decode($assessment_results[0]->parameters, true);
            }

            $question_text =  $assessment_results['question'] ? $assessment_results['question'] : $assessment_results['questions'];

            if (is_array($question_text)) {
                $actual_question_text = $assessment_results['questions'][0];
            } else {
                $actual_question_text = $question_text;
            }

            $question_text = strip_tags($actual_question_text);

            $correct_answer = array();

            if (isset($assessment_results['answers'])) {
                foreach ($assessment_results['answers'] as $value) {
                    if ($value['correct'] == '1') {
                        $correct_answer[] = strip_tags($value['text']);
                    }
                }
            } else {
                if (str_contains($question_text, '*')) {
                    $start = strpos($question_text, '*');
                    $end = strpos($question_text, '*', $start + 1);
                    $extractedText = substr($question_text, $start + 1, $end - $start - 1);
                    $correct_answer[] = $extractedText;
                    $question_text = substr($question_text, 0, $start + 1);
                }
            }

            $correct_answer = join(" ", $correct_answer);


            $user_meta_table = $wpdb->prefix . 'usermeta';
            $get_class_users = $wpdb->get_results("SELECT * FROM " . $user_meta_table . " WHERE `meta_key` = 'classrooms' AND `meta_value` LIKE '%" . $selected_class_id . "%'");
            foreach ($get_class_users as $value) {
                $stu_quesDay_clsid = 'quesDay_' . $selected_class_id;
                $stu_quesDayDate_clsid = 'quesDayDate_' . $selected_class_id;
                if (metadata_exists('user', $value->user_id, $stu_quesDay_clsid)) {
                    $update3 = update_user_meta($value->user_id, $stu_quesDay_clsid, $question);
                    $update4 = update_user_meta($value->user_id, $stu_quesDayDate_clsid, $selected_date);
                } else {
                    $update3 = add_user_meta($value->user_id, $stu_quesDay_clsid, $question);
                    $update4 = add_user_meta($value->user_id, $stu_quesDayDate_clsid, $selected_date);

                    if (!$update3 || !$update4) {
                        throw new Exception('Failed to update student meta');
                    }
                }
            }

            $history_table = $wpdb->prefix . 'question_of_day_history';

            $insert = $wpdb->insert($history_table, array(
                'content_id' => $question,
                'educator_id' => $current_id,
                'class_id' => $selected_class_id,
                'question_title' => $question_text,
                'question_answer' => $correct_answer
            ));

            if ($insert === false) {
                throw new Exception('Failed to insert question of the day history');
            }

            store_notification_message('Question of the Day has been assigned!', 'educator', 'student', null, 'qotd_assign', null, null, $selected_class_id, null, null, null, null);

            $wpdb->query('COMMIT');

            echo json_encode(array(
                'status' => 'success',
                'question' => $question_text,
                'question_answer' => $correct_answer,
            ));
        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage(),
            ));
        }
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Error While Sending Question of the Day!',
        ));
    }
    wp_die();
}


function show_educator_quesDay()
{
    global $wpdb;
    $current_id = get_current_user_id();

    $selected_quesDayId = $_POST['selected_quesDay'];


    $assessment_results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}h5p_contents WHERE id = %d",
            $selected_quesDayId
        )
    );

    if (!empty($assessment_results[0]->filtered)) {
        $assessment_results = json_decode($assessment_results[0]->filtered, true);
    } else {
        $assessment_results = json_decode($assessment_results[0]->parameters, true);
    }

    $question_text =  $assessment_results['question'] ? $assessment_results['question'] : $assessment_results['questions'];



    if (is_array($question_text)) {
        $actual_question_text = $assessment_results['questions'][0];
    } else {
        $actual_question_text = $question_text;
    }

    $question_text = strip_tags($actual_question_text);

    $correct_answer = array();

    if (isset($assessment_results['answers'])):
        foreach ($assessment_results['answers'] as $key => $value) {
            if ($value['correct'] == '1') {
                $correct_answer[] = strip_tags($value['text']);
            }
        }
    else:
        if (str_contains($question_text, '*')):
            $start = strpos($question_text, '*');
            $end = strpos($question_text, '*', $start + 1);
            $extractedText = substr($question_text, $start + 1, $end - $start - 1);
            $correct_answer[] = $extractedText;
            $question_text = substr($question_text, 0, $start + 1);
        endif;
    endif;
    $correct_answer = join(" ", $correct_answer);

    echo json_encode(array(
        'status' => 'success',
        'question_tiltle' => $question_text,
        'question_answer' => $correct_answer,
    ));

    wp_die();
}


function archive_class()
{
    $classID = isset($_POST['classID']) ? absint($_POST['classID']) : 0;

    $current_id = get_current_user_id();

    $get_all_students_single_class = get_all_educator_students_multiple_classes($current_id, $classID, true);

    $allclassrooms = get_user_meta($current_id, 'educator_classes', true);
    if (!empty($allclassrooms)) {
        $all_Classes = explode(',', $allclassrooms); // Convert the comma-separated string into an array
        $all_Classes = array_filter($all_Classes, function ($class) use ($classID) {
            return $class != $classID;
        });

        if (!empty($all_Classes)) {
            $sortclasses = implode(',', $all_Classes);
            update_user_meta($current_id, 'educator_classes', $sortclasses);
            $new_last_selected = reset($all_Classes);
            update_user_meta($current_id, 'last_selected_class_id', $new_last_selected);
        } else {
            update_user_meta($current_id, 'educator_classes', '');
            update_user_meta($current_id, 'last_selected_class_id', ''); // Clear the last selected class
        }
    }

    $educator_archived_classes = get_user_meta($current_id, 'archived_classes', true);

    if (!empty($educator_archived_classes)) {
        $educator_archived_classes_array = explode(',', $educator_archived_classes);
    } else {
        $educator_archived_classes_array = [];
    }

    if (!in_array($classID, $educator_archived_classes_array)) {
        $educator_archived_classes_array[] = $classID; // Add the classID to the archived list
    }

    $archived_classes = implode(',', $educator_archived_classes_array);
    update_user_meta($current_id, 'archived_classes', $archived_classes);

    foreach ($get_all_students_single_class as $single_cls_student_ids) {
        $class_archive_status = 'class_archive_status_' . $classID;
        update_user_meta($single_cls_student_ids, $class_archive_status, 1);
        update_user_meta($single_cls_student_ids, 'archived_date_' . $classID, current_time('mysql'));
    }

    wp_send_json_success(array('status' => 'success', 'message' => 'Class archived successfully.'));
}

function unarchive_class()
{

    if (!isset($_POST['unarchived_class_id'])) {
        wp_send_json(array('status' => 'error', 'message' => 'Class ID is missing.'));
    }
    $classID = isset($_POST['unarchived_class_id']) ? absint($_POST['unarchived_class_id']) : 0;

    $current_id = get_current_user_id();
    $get_all_students_single_class = get_all_educator_students_multiple_classes($current_id, $classID, true);
    if (!$current_id) {
        wp_send_json(array('status' => 'error', 'message' => 'User not logged in.'));
    }

    $educator_archived_classes = get_user_meta($current_id, 'archived_classes', true);

    if (!empty($educator_archived_classes)) {
        $educator_archived_classes_array = explode(',', $educator_archived_classes);

        if (in_array($classID, $educator_archived_classes_array)) {
            $educator_archived_classes_array = array_filter($educator_archived_classes_array, function ($class) use ($classID) {
                return $class != $classID;
            });

            $updated_archived_classes = implode(',', $educator_archived_classes_array);
            update_user_meta($current_id, 'archived_classes', $updated_archived_classes);
            foreach ($get_all_students_single_class as $single_cls_student_ids) {
                $class_archive_status = 'class_archive_status_' . $classID;
                update_user_meta($single_cls_student_ids, $class_archive_status, 0);
                delete_user_meta($single_cls_student_ids, 'archived_date_' . $classID);
            }
            $educator_classes = get_user_meta($current_id, 'educator_classes', true);

            // If educator_classes exist, add the classID back to the active classes list
            if (!empty($educator_classes)) {
                $educator_classes_array = explode(',', $educator_classes); // Convert to array
                if (!in_array($classID, $educator_classes_array)) {
                    $educator_classes_array[] = $classID; // Add class to active classes list
                    $updated_educator_classes = implode(',', $educator_classes_array); // Convert back to string
                    update_user_meta($current_id, 'educator_classes', $updated_educator_classes);
                    update_user_meta($current_id, 'last_selected_class_id', $classID);
                }
            } else {
                // If no active classes, simply set educator_classes with the classID
                update_user_meta($current_id, 'educator_classes', $classID);

                update_user_meta($current_id, 'last_selected_class_id', $classID);
            }

            wp_send_json_success(array('status' => 'success', 'message' => 'Class unarchived and added back to educator\'s classes.'));
        } else {
            wp_send_json_success(array('status' => 'error', 'message' => 'Class not found in archived classes.'));
        }
    } else {
        // Send error message if no archived classes exist
        wp_send_json_success(array('status' => 'error', 'message' => 'No archived classes found.'));
    }

    wp_die();  // Terminate the request
}

function delete_student_direct($student_delete_id, $stu_dlt_cls_id)
{
    global $wpdb;
    $type_check = 'delete_type';
    if ($student_delete_id > 0 && $type_check === 'delete_type') {
        $wpdb->query('START TRANSACTION');
        $educator_classes = get_user_meta($student_delete_id, 'classrooms', true);
        $classes_array = !empty($educator_classes) ? explode(',', $educator_classes) : [];
        $is_last_class = (count($classes_array) === 1 && $classes_array[0] == $stu_dlt_cls_id);
        if ($is_last_class) {
            $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}usermeta WHERE user_id = %d", $student_delete_id));
            $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}users WHERE ID = %d", $student_delete_id));
            $wpdb->delete($wpdb->prefix . 'funmath_chat', ['class_id' => $stu_dlt_cls_id]);
            $wpdb->delete($wpdb->prefix . 'students_assessments_feedback', ['class_id' => $stu_dlt_cls_id]);
            $wpdb->delete($wpdb->prefix . 'funmath_questions_results', ['class_id' => $stu_dlt_cls_id, 'user_id' => $student_delete_id]);
            $wpdb->delete($wpdb->prefix . 'questions_results_response', ['class_id' => $stu_dlt_cls_id, 'user_id' => $student_delete_id]);
            single_rows_delete_educator_student_notification($student_delete_id, $stu_dlt_cls_id);
            $wpdb->query('COMMIT');
            return true;
        } else {
            $get_stu_courses_id  = get_classroom_learndash_course_status($student_delete_id, $stu_dlt_cls_id);
            custom_learndash_delete_user_data($student_delete_id, $get_stu_courses_id);
            $keys_to_delete = [
                'student_archive_status_' . $stu_dlt_cls_id,
                'beg_assessment_status_' . $stu_dlt_cls_id,
                'mid_assessment_status_' . $stu_dlt_cls_id,
                'end_assessment_status_' . $stu_dlt_cls_id,
                'quesDay_' . $stu_dlt_cls_id,
                'quesDayDate_' . $stu_dlt_cls_id,
                'classroom_grade_' . $stu_dlt_cls_id,
                'course_completed_' . $get_stu_courses_id,
                'archived_date_' . $get_stu_courses_id,
                'course_' . $get_stu_courses_id . '_access_from',
                'learndash_course_' . $get_stu_courses_id . '_enrolled_at',
                'student_completed_course',
                $get_stu_courses_id . '_pre_assessment_' . $stu_dlt_cls_id,
                $get_stu_courses_id . '_post_assessment_' . $stu_dlt_cls_id,
                $student_delete_id . '_beg_year_' . $stu_dlt_cls_id,
                $student_delete_id . '_mid_year_' . $stu_dlt_cls_id,
                $student_delete_id . '_end_year_' . $stu_dlt_cls_id,
            ];
            foreach ($keys_to_delete as $key) {
                delete_user_meta($student_delete_id, $key);
            }
            if (!empty($educator_classes)) {
                $educator_archived_classes_array = explode(',', $educator_classes);
                if (($key = array_search($stu_dlt_cls_id, $educator_archived_classes_array)) !== false) {
                    unset($educator_archived_classes_array[$key]);
                }
                $updated_archived_classes = implode(',', $educator_archived_classes_array);
                update_user_meta($student_delete_id, 'classrooms', $updated_archived_classes);
                if (!empty($updated_archived_classes)) {
                    update_user_meta($student_delete_id, 'multiples_classrooms', $updated_archived_classes);
                } else {
                    delete_user_meta($student_delete_id, 'multiples_classrooms');
                }
            }
            $custom_tables = [
                $wpdb->prefix . 'questions_results_response',
                $wpdb->prefix . 'funmath_questions_results'
            ];
            foreach ($custom_tables as $table) {
                $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE user_id = %d AND class_id = %d", $student_delete_id, $stu_dlt_cls_id));
            }
            single_rows_delete_educator_student_notification($student_delete_id, $stu_dlt_cls_id);
            $wpdb->delete($wpdb->prefix . 'students_assessments_feedback', ['class_id' => $stu_dlt_cls_id]);
            $wpdb->delete($wpdb->prefix . 'h5p_results', ['user_id' => $student_delete_id]);
            $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}funmath_chat WHERE (sender_id = %d OR receiver_id = %d) AND class_id = %d", $student_delete_id, $student_delete_id, $stu_dlt_cls_id));
            $wpdb->query('COMMIT');
            return true;
        }
    }
    return false;
}

function delete_class()
{
    global $wpdb;
    $classID = isset($_POST['delete_class_id']) ? absint($_POST['delete_class_id']) : 0;
    $termsID = isset($_POST['delete_terms_id']) ? absint($_POST['delete_terms_id']) : 0;
    $current_id = get_current_user_id();

    $student_ids = get_all_educator_students_multiple_classes($current_id, $classID, true);
    foreach ($student_ids as $student_id) {
        delete_student_direct($student_id, $classID);
    }

    $child_terms = get_terms(array(
        'taxonomy' => 'classrooms',
        'parent' => $classID,
        'hide_empty' => false,
        'fields' => 'ids'
    ));

    if (!empty($child_terms) && !is_wp_error($child_terms)) {
        foreach ($child_terms as $child_term_id) {
            delete_term_meta($child_term_id, 'class_profile_img');
            wp_delete_term($child_term_id, 'classrooms');
        }
    }

    $term_deleted = wp_delete_term($classID, 'classrooms');
    if (is_wp_error($term_deleted)) {
        wp_send_json_success(array('status' => 'error', 'message' => 'Failed to delete term.'));
    }
    delete_term_meta($termsID, 'class_profile_img');
    $educator_archived_classes = get_user_meta($current_id, 'archived_classes', true);
    if (!empty($educator_archived_classes)) {
        $educator_archived_classes_array = explode(',', $educator_archived_classes);
        if (($key = array_search($classID, $educator_archived_classes_array)) !== false) {
            unset($educator_archived_classes_array[$key]);
        }
        $updated_archived_classes = implode(',', $educator_archived_classes_array);
        update_user_meta($current_id, 'archived_classes', $updated_archived_classes);
    }
    $table_name = $wpdb->prefix . 'multiples_classes_teaching_plan_courses';
    $wpdb->delete(
        $table_name,
        [
            'user_id' => $current_id,
            'class_id' => $classID
        ]
    );
    wp_send_json_success(array('status' => 'success', 'message' => 'Class deleted successfully'));
    wp_die();
}


function get_lessons_onselect_progress()
{
    $courseID = $_POST['selectedCourse'];
    $data = '';

    if (isset($courseID)) {
        $lessons = learndash_get_lesson_list($courseID);
        $data .= "<option disabled selected> Select Lesson </option>";
        foreach ($lessons as $lesson) {
            $check_quiz_list = learndash_get_lesson_quiz_list((int)$lesson->ID);
            if (!empty($check_quiz_list)) {
                $data .= "<option value='" . $lesson->ID . "'>" . $lesson->post_title . "</option>";
            }
        }
        echo json_encode(array(
            'status' => 'success',
            'message' => '',
            'data' => $data
        ));
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => '',
            'data' => $data
        ));
    }
    wp_die();
}

function getting_grades_value()
{
    global $wpdb;
    $sql = "SELECT * FROM `{$wpdb->prefix}grades_shown`";
    $result = $wpdb->get_results($sql);
    foreach ($result as $values) {
    ?>
        <option value="<?php echo $values->grade_name ?>"><?php echo $values->grade_name ?></option>
    <?php
    }
    wp_die();
}

function view_check_tags_assesments()
{

    global $wpdb;

    $tags = $_POST['asstags'];

    $all_h5p_cats = $wpdb->get_results("SELECT * FROM " . $wpdb->prefix . "custom_h5p_categories as c INNER JOIN " . $wpdb->prefix . "h5p_contents_tags as t ON c.content_id = t.content_id where t.tag_id=" . $tags);

    if (empty($all_h5p_cats)) {
        echo "0";
    } else {
        print_r($tags);
    }
    wp_die();
}

function getting_tags_values()
{
    global $wpdb;
    $sql = "SELECT * FROM `wp_h5p_tags`";
    $result = $wpdb->get_results($sql);
    ?>
    <option value="">Select Floor Mat</option>
    <?php
    foreach ($result as $values) {
    ?>
        <option value="<?php echo $values->id ?>"><?php echo $values->name ?></option>
    <?php
    }
    wp_die();
}

function edit_educator_profile()
{
    global $wpdb;

    try {
        $wpdb->query('START TRANSACTION');
        $attachment_src = 0;
        $current_user_id = get_current_user_id();

        $firstName = sanitize_text_field($_POST['first_name']);
        $lastName = sanitize_text_field($_POST['last_name']);
        $educatorSalutation = sanitize_text_field($_POST['educator_salutation']);
        $editEmail = sanitize_email($_POST['email']);

        if (isset($_POST['schoolFieldsHasChange']) && $_POST['schoolFieldsHasChange']) {
            $school_name = sanitize_text_field($_POST['school_name']);
            $address = sanitize_text_field($_POST['address']);
            $city = sanitize_text_field($_POST['city']);
            $state = sanitize_text_field($_POST['state']);
            $country = sanitize_text_field($_POST['country']);


            $new_school = array(
                'post_title' => $school_name,
                'post_content' => '',
                'post_type' => 'schools',
                'post_status' => 'publish',
            );

            $new_school_id = wp_insert_post($new_school);

            if (!$new_school_id) {
                throw new Exception('Error creating new school.');
            }

            add_post_meta($new_school_id, 'address', $address);
            add_post_meta($new_school_id, 'city', $city);
            add_post_meta($new_school_id, 'state', $state);
            add_post_meta($new_school_id, 'country', $country);
            update_user_meta($current_user_id, 'educator_school', $new_school_id);
        }
        update_user_meta($current_user_id, 'educator_salutation', $educatorSalutation);

        if (isset($_POST['isProfileImageHasChange']) && $_POST['isProfileImageHasChange']) {
            if (isset($_FILES['edit_profile_image'])) {
                $file = $_FILES['edit_profile_image'];
                $filename = sanitize_file_name($file['name']);
                $wp_upload_dir = wp_upload_dir();

                if (move_uploaded_file($file['tmp_name'], $wp_upload_dir['path'] . '/' . $filename)) {
                    $attachment_id = wp_insert_attachment(
                        array(
                            'guid' => $wp_upload_dir['url'] . '/' . $filename,
                            'post_mime_type' => 'image',
                            'post_title' => preg_replace('/\.[^.]+$/', '', $filename),
                            'post_content' => '',
                            'post_status' => 'inherit'
                        )
                    );

                    if (!$attachment_id) {
                        throw new Exception('Error creating attachment.');
                    }

                    require_once(ABSPATH . 'wp-admin/includes/image.php');
                    wp_update_attachment_metadata($attachment_id, wp_generate_attachment_metadata($attachment_id, $file));
                    update_user_meta($current_user_id, 'educator_profile_image', $attachment_id);
                    $attachment_src = wp_get_attachment_url($attachment_id);
                } else {
                    throw new Exception('Error uploading profile image.');
                }
            }
        } elseif (isset($_POST['get_educator_profile_icon']) && $_POST['get_educator_profile_icon']) {
            $class_profile_img = sanitize_text_field($_POST['get_educator_profile_icon']);
            update_user_meta($current_user_id, 'educator_profile_image', $class_profile_img);
        }

        $user_data = array(
            'ID'           => $current_user_id,
            'first_name'   => $firstName,
            'last_name'    => $lastName,
            'user_email'   => $editEmail
        );

        if (is_wp_error(wp_update_user($user_data))) {
            throw new Exception('Error updating user data.');
        }

        $wpdb->query('COMMIT');

        $ajax_response = array(
            'status' => 'success',
            'message' => 'Your settings have been updated.',
            'data' => ''
        );

        if ($attachment_src) {
            $ajax_response['attachment_src'] = $attachment_src;
        }
        echo json_encode($ajax_response);
    } catch (Exception $e) {
        $wpdb->query('ROLLBACK');

        echo json_encode(array(
            'status' => 'error',
            'message' => $e->getMessage(),
            'data' => ''
        ));
    }

    wp_die();
}

function mutplie_classes_single_students()
{
    // Validate inputs
    if (empty($_POST['student_ids']) || empty($_POST['exiting_class_id'])) {
        echo json_encode(array(
            'status'  => 'error',
            'message' => 'Missing required parameters.'
        ));
        wp_die();
    }

    $get_add_students = $_POST['student_ids'];
    $exiting_class_id = $_POST['exiting_class_id'];

    if (!is_array($get_add_students)) {
        echo json_encode(array(
            'status'  => 'error',
            'message' => 'Invalid student list.'
        ));
        wp_die();
    }

    foreach ($get_add_students as $student_id) {
        $existing_classes = get_user_meta($student_id, 'classrooms', true);

        if (empty($existing_classes)) {
            $existing_classes = '';
        }

        $existing_classes_array = explode(',', $existing_classes);

        if (!in_array($exiting_class_id, $existing_classes_array)) {
            $existing_classes_array[] = $exiting_class_id;
            $new_class_string = implode(',', $existing_classes_array);

            $student_archive_status_cls = 'student_archive_status_' . $exiting_class_id;

            update_user_meta($student_id, $student_archive_status_cls, 0);
            update_user_meta($student_id, 'classrooms', $new_class_string);

            $get_courses_id = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $exiting_class_id);
            $auto_enroll_user = '';

            if ($get_courses_id) {
                // Check if it is a comma-separated string (multiple IDs) or a single ID
                if (strpos($get_courses_id, ',') !== false) {
                    // Multiple course IDs are separated by commas
                    $course_ids = explode(',', $get_courses_id);

                    // Loop through each course ID and update access
                    foreach ($course_ids as $course_id) {
                        $course_id = trim($course_id); // Trim any extra spaces
                        $auto_enroll_user = ld_update_course_access($student_id, $course_id);
                    }
                } else {
                    // Single course ID, directly process it
                    $course_id = trim($get_courses_id); // Trim any extra spaces
                    $auto_enroll_user = ld_update_course_access($student_id, $course_id);
                }
            }
        }
    }

    // Final response
    echo json_encode(array(
        'status'  => 'success',
        'message' => 'Students assigned to class successfully.',
        'auto_enroll_user' => $auto_enroll_user
    ));
    wp_die();
}


function update_classroom()
{


    global $wpdb;

    $table_name = $wpdb->prefix . "terms";
    $class_id = $_POST['class_id'];
    $class_name = $_POST['className'];

    $result = $wpdb->query("UPDATE " . $table_name . " SET name = '" . $class_name . "' WHERE term_id = " . $class_id);
    if ($result) {
        echo json_encode(array(
            'status' => 'success',
            'message' => 'Class Name Updated Successfully!',
            'data' => ''
        ));
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Error While Updating Class Name!',
            'data' => ''
        ));
    }

    wp_die();
}

function get_class_grade($educator_class_id)
{

    $view_class_data = get_term($educator_class_id);

    $sub_terms = get_term_children($view_class_data->term_id, $view_class_data->taxonomy);

    $student_class_grade = '';
    if (!empty($sub_terms)) {
        $sub_term = get_term($sub_terms[0], $view_class_data->taxonomy);
        if (!is_wp_error($sub_term)) {
            $student_class_grade = strtolower($sub_term->name);
        }
    }

    return $student_class_grade;
}

function educator_add_student()
{
    global $wpdb;

    $stu_first_name = sanitize_text_field($_POST['stu_first_name']);
    $stu_last_name = sanitize_text_field($_POST['stu_last_name']);
    $stu_username = sanitize_text_field($_POST['stu_username']);
    $stu_password = $_POST['stu_password'];
    $student_class = sanitize_text_field($_POST['stu_classroom']);


    $educator_id = get_current_user_id();

    if (empty($stu_first_name && $stu_last_name && $stu_username && $stu_password && $student_class)):

        $stu_first_name = !empty($_POST['educator_new_student_login_firstname']) ? sanitize_text_field($_POST['educator_new_student_login_firstname']) : sanitize_text_field($_POST['educator_keep_student_login_firstname']);

        $stu_last_name = !empty($_POST['educator_new_student_login_lastname']) ? sanitize_text_field($_POST['educator_new_student_login_lastname']) : sanitize_text_field($_POST['educator_keep_student_login_lastname']);
        $stu_password = !empty($_POST['educator_new_student_login_password']) ? sanitize_text_field($_POST['educator_new_student_login_password']) : sanitize_text_field($_POST['educator_keep_student_password']);
        $stu_username = !empty($_POST['educator_keep_student_username']) ? sanitize_text_field($_POST['educator_keep_student_username']) : sanitize_text_field($_POST['educator_keep_student_username']);
        $student_class = !empty($_POST['educator_new_student_class']) ? sanitize_text_field($_POST['educator_new_student_class']) : sanitize_text_field($_POST['educator_keep_student_class']);

    endif;

    // Get list of student icons
    $full_dir = MATHANDMOVEMENT_LEARNMASTER_PATH . "assets/studentIcons/";
    $files = scandir($full_dir);
    $count = count($files);
    if ($count > 2) {
        $index = rand(2, ($count - 1));
        $filename = $files[$index];
    }



    $beg_assessment_status = 'beg_assessment_status_' . $student_class;
    $mid_assessment_status = 'mid_assessment_status_' . $student_class;
    $end_assessment_status = 'end_assessment_status_' . $student_class;

    $course_beg_assessment_assign_status = get_user_meta($educator_id, $beg_assessment_status, true);
    $course_mid_assessment_assign_status = get_user_meta($educator_id, $mid_assessment_status, true);
    $course_end_assessment_assign_status = get_user_meta($educator_id, $end_assessment_status, true);
    $user_data = array(
        'user_login' => $stu_username,
        'first_name' => $stu_first_name,
        'last_name' => $stu_last_name,
        'nickname' => $stu_username,
        'user_pass' => $stu_password,
        'role'       => 'student'
    );

    $user_id = wp_insert_user($user_data);

    if (!is_wp_error($user_id)) {

        $user = new WP_User($user_id);

        if (!empty($student_class)) {
            $classroom_grade_key = 'classroom_grade_' . $student_class;
            $get_stu_class_grade = get_class_grade($student_class);
            update_user_meta($user_id, $classroom_grade_key, $get_stu_class_grade);
        }
        update_user_meta($user_id, 'classrooms', $student_class);
        update_user_meta($user_id, 'multiples_classrooms', $student_class);

        $student_archive_status_cls = 'student_archive_status_' . $student_class;
        $current_id = get_current_user_id();
        update_user_meta($user_id, 'educator_id', $current_id);
        update_user_meta($user_id, $student_archive_status_cls, 0);
        update_user_meta($user_id, 'student_profile_img', $filename);

        $educator_last_class_id = get_user_meta($current_id, 'last_selected_class_id', true);
        $get_courses_id = get_multiples_classes_teaching_plan_courses($current_id, $educator_last_class_id);
        $auto_enroll_user = '';

        // Check if course IDs are available
        if ($get_courses_id) {
            // Check if it is a comma-separated string (multiple IDs) or a single ID
            if (strpos($get_courses_id, ',') !== false) {
                // Multiple course IDs are separated by commas
                $course_ids = explode(',', $get_courses_id);

                // Loop through each course ID and update access
                foreach ($course_ids as $course_id) {
                    $course_id = trim($course_id); // Trim any extra spaces
                    $auto_enroll_user = ld_update_course_access($user_id, $course_id);
                }
            } else {
                // Single course ID, directly process it
                $course_id = trim($get_courses_id); // Trim any extra spaces
                $auto_enroll_user = ld_update_course_access($user_id, $course_id);
            }
        }






        if ($course_beg_assessment_assign_status)
            $update_beg_assessment_status = 'beg_assessment_status_' . $student_class;
        update_user_meta($user_id, $update_beg_assessment_status, true);

        if ($course_mid_assessment_assign_status)
            $update_mid_assessment_status = 'mid_assessment_status_' . $student_class;
        update_user_meta($user_id, $update_mid_assessment_status, true);

        if ($course_end_assessment_assign_status)
            $update_end_assessment_status = 'end_assessment_status_' . $student_class;
        update_user_meta($user_id, $update_end_assessment_status, true);



        $user_first_name = get_user_meta($user_id, 'first_name', true);
        $user_last_name = get_user_meta($user_id, 'last_name', true);

        echo json_encode(array(
            'status' => 'success',
            'message' => 'Student Added Successfully!',
            'data' => array(
                'first_name' => $user_first_name,
                'last_name' => $user_last_name,
                'id' => $user_id,
                'auto_enroll_user' => $auto_enroll_user
            )
        ));
    } else if (email_exists($_POST['stu_username'])) {

        echo json_encode(array(
            'status' => 'error',
            'message' => 'Student username already exists!',
            'data' => 'error'
        ));
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => $user_id->get_error_message(),
            'data' => 'error'
        ));
    }

    wp_die();
}

function has_student_same_grade_in_another_class($student_id, $current_class_id, $current_grade, $students_with_grades)
{
    foreach ($students_with_grades as $record) {
        if (
            $record['student_id'] == $student_id &&
            $record['class_id'] != $current_class_id &&
            strtolower(trim($record['grade'])) == strtolower(trim($current_grade))
        ) {
            return true;
        }
    }
    return false;
}


function add_student_classroom()
{

    $AddclassID = $_POST['AddclassID'];
    $user = $_POST['users_select_classroom'];

    $havemeta = get_user_meta($user, 'classrooms');
    if ($havemeta) {
        update_user_meta($user, "classrooms", $AddclassID);
        update_user_meta($user, "multiples_classrooms", $AddclassID);
    } else {
        add_user_meta($user, "classrooms", $AddclassID);
        add_user_meta($user, "multiples_classrooms", $AddclassID);
    }
    $userData = get_user_by('id', $user);
    $username = $userData->display_name;
    $content = array("class_id" => $AddclassID, "data" => $username);

    echo json_encode($content);
    wp_die();
}

function update_student()
{
    global $wpdb;

    $response = array(
        'status' => 'error',
        'message' => '',
        'data' => 0
    );

    $type_check = sanitize_text_field($_POST['type']);
    $student_id = (int)$_POST['student_id'];

    try {
        if ($type_check == 'name') {
            $student_name = sanitize_text_field($_POST['student_name']);
            $student_email = sanitize_text_field($_POST['student_email']);
            $user_data = array(
                'ID' => $student_id,
                'display_name' => $student_name,
                'user_login'   => $student_email
            );
            wp_update_user($user_data);
        } elseif ($type_check == 'password') {
            $student_password = sanitize_text_field($_POST['student_password']);
            wp_set_password($student_password, $student_id);
        } else {
            throw new Exception('Invalid update type.');
        }

        $response['status'] = 'success';
        $response['message'] = 'Student updated successfully';
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }

    echo json_encode($response);
    wp_die();
}

function view_single_student()
{
    global $wpdb;
    get_template_part("/funmath-portal/custom-functions/include-call/my_account.php");
    wp_die();
}
function last_viewed_classroom()
{

    $userID = wp_get_current_user();
    $classID = $_POST['class_id'];

    print_r($classID);

    $havemeta = get_user_meta($userID->ID, 'last_viewed_classroom', false);

    if ($havemeta) {
        update_user_meta($userID->ID, 'last_viewed_classroom', $classID);
    } else {
        add_user_meta($userID->ID, 'last_viewed_classroom', $classID);
    }

    wp_die();
}

function view_single_classroom()
{
    global $wpdb;
    print_r($_POST['class_id']);
    wp_die();
}

function find_activities_search()
{
    global $wpdb;

    get_template_part("/funmath-portal/custom-functions/include-call/my_account.php");
    wp_die();
}

function find_activities_content()
{
    global $wpdb;

    get_template_part("/funmath-portal/custom-functions/include-call/my_account.php");
    wp_die();
}

function view_single_assessment()
{
    global $wpdb;
    get_template_part("/funmath-portal/custom-functions/include-call/my_account.php");
    wp_die();
}

function add_course_toMyTeachingPlan()
{


    global $wpdb;
    $user_id = get_current_user_id();

    $getcourse_page_type = '';
    $get_courses_classID = '';
    if (isset($_POST["courses_toAssign"]) && is_array($_POST["courses_toAssign"])) {
        $courses_array = array_unique($_POST["courses_toAssign"]);
        $courses = implode(",", $courses_array);
    } else {
        $courses_array = [];
        $courses = ''; // Set a default value in case it's not an array or not set
    }

    if (isset($_POST["class_ids"])) {
        $courses_class_ids = $_POST["class_ids"];
    } else {
        $courses_class_ids = [];
    }

    if (isset($_POST["course_page_type"])) {
        $getcourse_page_type = $_POST["course_page_type"];
    }


    if (isset($_POST["courses_classID"])) {
        $get_courses_classID = $_POST["courses_classID"];
    }



    $notification_table = $wpdb->prefix . 'educator_student_notification';

    if (!empty($_POST["unchecked_courses"])) {
        $unchecked_courses_array = array_unique($_POST["unchecked_courses"]);

        foreach ($unchecked_courses_array as $course_id_to_delete) {
            $course_id_to_delete = intval($course_id_to_delete); // sanitize

            $wpdb->delete(
                $notification_table,
                [
                    'sender_id' => $user_id,
                    'class_id' => $courses_class_ids,
                    'course_id' => $course_id_to_delete
                ]
            );
        }
    }

    if (empty($_POST['courses_toAssign'])) {
        $unchecked_courses_array = array_unique($_POST["unchecked_courses"]);
    } else {
        $unchecked_courses_array = [];
    }


    if (isset($_POST["self_enroll_courses"]) && is_array($_POST["self_enroll_courses"])) {
        $self_enroll_courses_array = array_unique($_POST["self_enroll_courses"]);
        $self_enroll_courses = implode(",", $self_enroll_courses_array);
    } else {
        $self_enroll_courses_array = [];
        $self_enroll_courses = ''; // Default value if it's not an array
    }

    $assign_course_classid = $courses_class_ids;

    $get_all_students = [];

    if (is_array($assign_course_classid)) {
        foreach ($assign_course_classid as $single_class_id) {
            $students = get_all_educator_students_multiple_classes($user_id, $single_class_id, true);
            $get_all_students = array_merge($get_all_students, $students);
        }
        $get_all_students = array_unique($get_all_students); // Remove duplicates
    } else {
        $get_all_students = get_all_educator_students_multiple_classes($user_id, $assign_course_classid, true);
    }



    if (!empty($get_all_students) && !empty($courses_array)) {
        foreach ($courses_array as $course_id) {
            $course_id = trim($course_id);
            foreach ($get_all_students as $student_id) {
                ld_update_course_access($student_id, $course_id);
            }
        }
    }

    try {
        $table_name = $wpdb->prefix . 'multiples_classes_teaching_plan_courses';
        $wpdb->query('START TRANSACTION');

        // Get current record for this user + class
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE user_id = %d AND class_id = %d",
            $user_id,
            $assign_course_classid
        ));

        $get_old_courses = explode(',', $existing->teaching_plan_courses);


        // Prepare course values (after removing unchecked)
        $unchecked_self_enroll_courses_array = isset($_POST["unchecked_self_enroll_courses"]) ? array_unique($_POST["unchecked_self_enroll_courses"]) : [];

        $final_courses_array = array_diff($courses_array, $unchecked_courses_array);
        $final_courses = implode(',', $final_courses_array);

        $final_self_enroll_courses_array = array_diff($self_enroll_courses_array, $unchecked_self_enroll_courses_array);
        $final_self_enroll_courses = implode(',', $final_self_enroll_courses_array);

        $get_old_courses =  array_filter($get_old_courses, fn($value) => !is_null($value) && $value !== '');

        $total_old_courses = count($get_old_courses);
        if ($existing) {

            if (empty($courses_array)) {
                $wpdb->delete(
                    $table_name,
                    [
                        'user_id' => $user_id,
                        'class_id' => $assign_course_classid
                    ]
                );
            } else {
                $result = $wpdb->update(
                    $table_name,
                    [
                        'teaching_plan_courses' => $final_courses,
                        'self_enroll_courses' => $final_self_enroll_courses
                    ],
                    [
                        'id' => $existing->id
                    ],
                    [
                        '%s',
                        '%s'
                    ],
                    [
                        '%d'
                    ]
                );
                if (!$result) {
                    throw new Exception('Failed to update teaching plan courses.');
                }
            }
        } else {
            // Only insert if at least one course is being assigned
            if (!empty($final_courses_array) || !empty($final_self_enroll_courses_array)) {
                $result = $wpdb->insert(
                    $table_name,
                    [
                        'user_id' => $user_id,
                        'class_id' => $assign_course_classid,
                        'teaching_plan_courses' => $final_courses,
                        'self_enroll_courses' => $final_self_enroll_courses
                    ],
                    [
                        '%d',
                        '%d',
                        '%s',
                        '%s'
                    ]
                );
            } else {
                // Nothing to insert, but still mark result as true
                $result = true;
            }

            $total_old_courses = 0;
        }

        if ($getcourse_page_type == 'signup_type') {
            update_user_meta($user_id, 'my_teaching_plan_courses', $courses);
        }




        if ($getcourse_page_type !== 'signup_type') {
            $total_new_courses = count($courses_array);
            if ($total_new_courses > $total_old_courses) {
                foreach ($final_courses_array as $notifi_assign_course) {
                    if (!in_array($notifi_assign_course, $get_old_courses)) {
                        $notification_response = store_notification_message('New material has been assigned!', 'educator', 'student', null, 'new_material', null, null, $assign_course_classid, $notifi_assign_course, null, null, null);
                    }
                }

                if (!$notification_response) {
                    throw new Exception('Failed to store notification message.');
                }
            }
        }

        $wpdb->query('COMMIT');

        echo json_encode(array('status' => true, 'data' => $result));
    } catch (Exception $e) {
        $wpdb->query('ROLLBACK');
        echo json_encode(array('status' => false, 'data' => $e->getMessage()));
    }

    wp_die();
}

function get_multiples_classes_teaching_plan_courses($user_id, $class_id)
{
    global $wpdb;
    $table_name = $wpdb->prefix . 'multiples_classes_teaching_plan_courses';
    $existing_multiples_classes = $wpdb->get_row($wpdb->prepare(
        "SELECT teaching_plan_courses FROM {$table_name} WHERE user_id = %d AND class_id = %d",
        $user_id,
        $class_id
    ));
    $myteachingplan_courses = '';
    foreach ($existing_multiples_classes as $single_multiples_classes_teaching) {
        $myteachingplan_courses = $single_multiples_classes_teaching;
    }

    return $myteachingplan_courses;
}


function get_all_educator_self_courses($educator_id, $class_id)
{
    global $wpdb;
    $table_name = $wpdb->prefix . 'multiples_classes_teaching_plan_courses';
    $existing_multiples_classes = $wpdb->get_row($wpdb->prepare(
        "SELECT self_enroll_courses FROM {$table_name} WHERE user_id = %d AND class_id = %d",
        $educator_id,
        $class_id
    ));
    $educator_enrolled_courses = '';
    foreach ($existing_multiples_classes as $single_educator_enrolled_courses) {
        $educator_enrolled_courses = $single_educator_enrolled_courses;
    }
    return $educator_enrolled_courses;
}


function is_course_assigned_to_class_for_student($educator_id, $student_class)
{
    global $wpdb;
    $table_name = $wpdb->prefix . 'multiples_classes_teaching_plan_courses';
    $student_multiples_classes = $wpdb->get_row($wpdb->prepare(
        "SELECT teaching_plan_courses FROM {$table_name} WHERE user_id = %d AND class_id = %d",
        $educator_id,
        $student_class
    ));
    $single_classes_courses = '';
    foreach ($student_multiples_classes as $single_classes) {
        $single_classes_courses = $single_classes;
    }
    return $single_classes_courses;
}

function select_course_materials()
{
    global $wpdb;

    get_template_part("/funmath-portal/custom-functions/include-call/my_account.php");
    wp_die();
}

function weekly_activity_record()
{
    global $wpdb;

    $query_args = array(
        'post_type' => 'sfwd-courses',
        'post_status' => 'publish',
        'fields' => 'ids',
        'orderby' => 'title',
        'order' => 'ASC',
        'nopaging' => true
    );
    $activity = array();
    $query = new WP_Query($query_args);

    $current_Dates = array();

    $last_monday = date('Y-m-d', strtotime('-1 days'));
    $tuesday = date('Y-m-d', strtotime('-2 days'));
    $wednesday = date('Y-m-d', strtotime('-3 days'));
    $thursday = date('Y-m-d', strtotime('-4 days'));
    $friday = date('Y-m-d', strtotime('-5 days'));

    $start_date = '2022-12-21';
    $end_date = '2022-12-22';



    $current_Dates = array($last_monday, $tuesday, $wednesday, $thursday, $friday);

    $record = array();

    $i = 0;

    foreach ($current_Dates as $dateValue) {
        foreach ($query->posts as $values) {
            $sql = "Select activity_id from {$wpdb->prefix}learndash_user_activity where activity_type='quiz' and course_id='$values' and DATE_FORMAT(FROM_UNIXTIME(`activity_started`), '%Y-%m-%d') =  '$dateValue'                                                
			";

            $result = $wpdb->get_results($sql);
            foreach ($result as $values) {

                $sql2 = "Select activity_meta_value from {$wpdb->prefix}learndash_user_activity_meta where activity_id='$values->activity_id' and (activity_meta_key='score' OR activity_meta_key='count' OR activity_meta_key='started' OR activity_meta_key='completed' )";
                $result1 = $wpdb->get_results($sql2);
                foreach ($result1 as $valuez) {
                    $all_values[] = $valuez->activity_meta_value;
                }
            }
        }
        $z = 0;
        $question_counted = 0;
        $quiz_correct = 0;
        $time = 0;
        $total_time = 0;
        while ($z < count($all_values)) {
            $question_counted = $question_counted + $all_values[$z];
            $quiz_correct = $quiz_correct + $all_values[$z + 1];
            $time = $all_values[$z + 3] - $all_values[$z + 2];
            $total_time = $total_time + $time;
            $z = $z + 4;
        }
        $total_time_used = date('H:i:s', $total_time);
        $dateValues = explode('-', $dateValue);
        $record[$i]['date'] = $dateValues[1] . "/" . $dateValues[2];
        $record[$i]['question_counted'] = $question_counted;
        $record[$i]['quiz_correct'] = $quiz_correct;
        $record[$i]['total_time_used'] = $total_time;

        $i++;
    }

    echo json_encode($record);
    exit;
}

function class_students_lesson_progress_progress()
{
    global $wpdb;
    $students = explode(',', $_POST['students']);
    $course = $_POST['selectedCourse'];
    $lesson = $_POST['selectedLesson'];

    $correct_answers = array();
    $time_spend = array();
    $student_names = array();
    $total_questions = array();

    $quiz_list = learndash_get_lesson_quiz_list($lesson);
    if (!empty($quiz_list)) {
        foreach ($quiz_list as $quiz) {
            foreach ($students as $student) {
                if (!in_array(get_userdata($student)->display_name, $student_names)) {
                    $student_names[] = get_userdata($student)->display_name;
                }
                $quiz_progress = learndash_user_get_quiz_progress($student, $quiz['id'], $course);
                $total_questions_in_quiz = count(learndash_get_quiz_questions($quiz['id']));

                if (isset($total_questions[$student])) {
                    $total_questions[$student] =  $total_questions[$student] + (int)$total_questions_in_quiz;
                } else {
                    $total_questions[$student] = (int)$total_questions_in_quiz;
                }
                if (!empty($quiz_progress)) {

                    end($quiz_progress);
                    $lastValue = current($quiz_progress);

                    if (isset($time_spend[$student])) {
                        $time_spend[$student] =  $time_spend[$student] + number_format((int)$lastValue['timespent'] / 60, 1);
                    } else {
                        $time_spend[$student] = number_format((int)$lastValue['timespent'] / 60, 1);
                    }

                    if (isset($correct_answers[$student])) {
                        $correct_answers[$student] =  $correct_answers[$student] + (int)$lastValue['score'];
                    } else {
                        $correct_answers[$student] = (int)$lastValue['score'];
                    }
                } else {
                    if (isset($time_spend[$student])) {
                        $time_spend[$student] =  (int)$time_spend['timespent'] + 0;
                    } else {
                        $time_spend[$student] = 0;
                    }

                    if (isset($correct_answers[$student])) {
                        $correct_answers[$student] =  (int)$correct_answers['score'] + 0;
                    } else {
                        $correct_answers[$student] = 0;
                    }
                }
            }
        }
    }
    $correct_answers = array_values($correct_answers);
    $time_spend = array_values($time_spend);
    $total_questions = array_values($total_questions);

    $resultArray = array('students' => $student_names, 'time_spend' => $time_spend, 'correct_answers' => $correct_answers, 'total_questions' => $total_questions);

    echo json_encode(array(
        'status' => 'success',
        'message' => '',
        'data' => $resultArray
    ));
    wp_die();
}

/********* GET ALL ASSESSMENT TITLES ************/

function user_find_all_assessments()
{
    global $wpdb, $wp_session;
    $content_ids = $_POST['content_ids'];
    $assessment_type = $_POST['selected_assessment_type'];

    // session_start();
    // $wp_session['assessment_name'] = $assessment_type;

    if (!empty($content_ids)) {
        $content_ids_list = implode(',', $content_ids);
        $get_titles = $wpdb->get_results(
            "SELECT id, title FROM {$wpdb->prefix}h5p_contents WHERE id IN ($content_ids_list)"
        );
        echo json_encode(
            array(
                'status' => true,
                'data' => $get_titles
            )
        );
        wp_die();
    }
}

/********* GET ASSESSMENT QUESTION ************/
function single_assessment_question()
{
    global $wpdb;
    $content_id = $_POST['content_id'];
    $user_id = $_POST['user_id'];

    $count_exists = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}funmath_questions_results WHERE content_id = %d AND user_id = %d",
            $content_id,
            $user_id
        )
    );
    if ($count_exists == 0) {
        $status = false;
    } else {
        $status = true;
    }

    echo json_encode(
        array(
            'status' => $status,
            'data' => ''
        )
    );
    wp_die();
}


function send_msgs_to_educator()
{
    global $wpdb;
    $message = sanitize_text_field(wp_unslash($_POST['msg']));
    $class_id = $_POST['classId'];
    $sender_id = $_POST['senderId'];
    $receiver_id = $_POST['receiverId'];
    $user = get_userdata($sender_id);
    $get_last_name = get_user_meta($sender_id, 'last_name', true);
    $get_educator_salutation = get_user_meta($sender_id, 'educator_salutation', true);
    $roles = $user->roles;
    $sender_name = $user->display_name;

    $table_name = $wpdb->prefix . 'funmath_chat';
    $timestamp = current_time('mysql');

    $data = array(
        'class_id' => $class_id,
        'sender_id' => $sender_id,
        'receiver_id' => $receiver_id,
        'message_content' => $message,
        'timestamp' => $timestamp
    );

    $wpdb->insert($table_name, $data);

    $user = get_userdata($sender_id);
    $roles = $user->roles;
    $sender_name = $user->display_name;

    if ($roles[0] == 'educator'):
        $sender = 'educator';
        $receiver = 'student';
        $notification_message = 'New message from ' . $get_educator_salutation . ' ' . $get_last_name . '!';
    else:
        $sender = 'student';
        $receiver = 'educator';
        $notification_message = 'New message from ' . $sender_name . '!';
    endif;

    store_notification_message($notification_message, $sender, $receiver, null, 'new_message', null, null, $class_id, null, null, null, $receiver_id);

    if ($wpdb->last_error) {
        echo json_encode(
            array(
                'status' => false,
                'data' => 'Error : ' . $wpdb->last_error,
            )
        );
    } else {
        echo json_encode(
            array(
                'status' => true,
                'data' => array(
                    'message' => $message,
                    'timestamp' => formatTimestamp($timestamp),
                )
            )
        );
    }
    wp_die();
}

function student_home_screen_affrimation()
{
    global $wpdb;
    $userId = $_POST['userId'];
    $affrimationName = $_POST['affrimationName'];

    $result = update_user_meta((int)$userId, 'affrimation-name', $affrimationName);

    if ($result) {
        echo json_encode(
            array(
                'status' => true,
                'data' => 'Affrimation Successful Added!',
            )
        );
    } else {
        echo json_encode(
            array(
                'status' => false,
                'data' => 'Affrimation Not Added!',
            )
        );
    }
    wp_die();
}

function form_educator_student_custom_login()
{

    $param_user = isset($_POST['educator_student_login_email']) ? $_POST['educator_student_login_email'] : '';
    $param_password = isset($_POST['educator_student_login_password']) ? $_POST['educator_student_login_password'] : '';
    $educator_student_type = isset($_POST['educator_student_type']) ? $_POST['educator_student_type'] : ''; // Default to empty if not set


    $creds = array(
        'user_login'    => sanitize_user($param_user),
        'user_password' => sanitize_user($param_password),
        'remember'      => true
    );

    $auth = wp_authenticate($creds['user_login'], $creds['user_password']);

    if (is_wp_error($auth)) {
        $error_code = $auth->get_error_code();

        $custom_message = $auth->get_error_message(); // default error message

        // Role based error customization
        if ($error_code === 'invalid_username') {
            if ($educator_student_type === 'student') {
                $custom_message = '<strong>Error:</strong> The username <strong>' . $creds['user_login'] . '</strong> is not registered on this site.';
            } elseif ($educator_student_type === 'educator') {
                $custom_message = 'Unknown email address. Check again or try your username.';
            } else {
                $custom_message = '<strong>Error:</strong> User not found. Please verify your login credentials.';
            }
        }

        if ($error_code === 'incorrect_password') {
            if ($educator_student_type === 'student') {
                $custom_message = '<strong>Error:</strong> The password you entered for the username <strong>' . $creds['user_login'] . '</strong> is incorrect.';
            } elseif ($educator_student_type === 'educator') {
                $custom_message = '<strong>Error:</strong> The password you entered for the useremail <strong>' . $creds['user_login'] . '</strong> is incorrect.';
            } else {
                $custom_message = '<strong>Error:</strong> Incorrect password. Please enter the correct password.';
            }
        }

        echo json_encode(array(
            'status' => 'error',
            'message' => $custom_message
        ));
        wp_die();
    } else {
        if (is_email($creds['user_login'])) {
            $check_login_type = 'email';
        } else {
            $check_login_type = 'login';
        }

        $user_obj = get_user_by($check_login_type, $creds['user_login']);

        if ($user_obj) {
            $user_roles = $user_obj->roles;
            $user_role = $user_roles[0];

            if ($educator_student_type === 'student' && $user_role !== 'student') {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => __('This login is for students only. Please use student credentials.', 'textdomain')
                ));
                wp_die();
            } elseif ($educator_student_type === 'educator' && $user_role !== 'educator') {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => __('This login is for educators only. Please use educator credentials.', 'textdomain')
                ));
                wp_die();
            }

            if ($user_role === 'educator') {
                // Generate auth code
                $auth_code = wp_rand(100000, 999999);

                // Store code for verification later
                update_user_meta($user_obj->ID, '_2fa_auth_code', $auth_code);
                update_user_meta($user_obj->ID, '_2fa_auth_time', time()); // Save current timestamp

                // Send code via email
                send_two_step_auth_email($user_obj->ID, $auth_code);

                // You can store the user ID or login in session/transient to verify later
                // Here, using session for simplicity
                if (!session_id()) {
                    session_start();
                }
                $_SESSION['pending_2fa_user'] = $user_obj->ID;

                echo json_encode(array(
                    'status' => '2fa_required',
                    'message' => __('A verification code has been sent to your email. Please verify to complete login.', 'textdomain'),
                    'role' => $user_role
                ));
                wp_die();
            }

            // If student or any other type (no 2FA)
            $user = wp_signon($creds, false);
            if (is_wp_error($user)) {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => $user->get_error_message(),
                    'role' => ''
                ));
            } else {
                echo json_encode(array(
                    'status' => 'success',
                    'message' => __('Login successful, redirecting...', 'textdomain'),
                    'role' => $user_role
                ));
            }
            wp_die();
        }
    }
}


// function form_educator_student_custom_login()
// {

//     $param_user = isset($_POST['educator_student_login_email']) ? $_POST['educator_student_login_email'] : '';
//     $param_password = isset($_POST['educator_student_login_password']) ? $_POST['educator_student_login_password'] : '';
//     $educator_student_type = isset($_POST['educator_student_type']) ? $_POST['educator_student_type'] : ''; // Default to empty if not set


//     $creds = array(
//         'user_login'    => sanitize_user($param_user),
//         'user_password' => sanitize_user($param_password),
//         'remember'      => true
//     );

//     $auth = wp_authenticate($creds['user_login'], $creds['user_password']);

//     if (is_wp_error($auth)) {
//         $error_code = $auth->get_error_code();

//         $custom_message = $auth->get_error_message(); // default error message

//         // Role based error customization
//         if ($error_code === 'invalid_username') {
//             if ($educator_student_type === 'student') {
//                 $custom_message = '<strong>Error:</strong> The username <strong>' . $creds['user_login'] . '</strong> is not registered on this site.';
//             } elseif ($educator_student_type === 'educator') {
//                 $custom_message = 'Unknown email address. Check again or try your username.';
//             } else {
//                 $custom_message = '<strong>Error:</strong> User not found. Please verify your login credentials.';
//             }
//         }

//         if ($error_code === 'incorrect_password') {
//             if ($educator_student_type === 'student') {
//                 $custom_message = '<strong>Error:</strong> The password you entered for the username <strong>' . $creds['user_login'] . '</strong> is incorrect.';
//             } elseif ($educator_student_type === 'educator') {
//                 $custom_message = '<strong>Error:</strong> The password you entered for the useremail <strong>' . $creds['user_login'] . '</strong> is incorrect.';
//             } else {
//                 $custom_message = '<strong>Error:</strong> Incorrect password. Please enter the correct password.';
//             }
//         }

//         echo json_encode(array(
//             'status' => 'error',
//             'message' => $custom_message
//         ));
//         wp_die();
//     } else {
//         if (is_email($creds['user_login'])) {
//             $check_login_type = 'email';
//         } else {
//             $check_login_type = 'login';
//         }

//         $user_obj = get_user_by($check_login_type, $creds['user_login']);

//         if ($user_obj) {
//             $user_roles = $user_obj->roles;
//             $user_role = $user_roles[0];

//             if ($educator_student_type === 'student' && $user_role !== 'student') {
//                 echo json_encode(array(
//                     'status' => 'error',
//                     'message' => __('This login is for students only. Please use student credentials.', 'textdomain')
//                 ));
//                 wp_die();
//             } elseif ($educator_student_type === 'educator' && $user_role !== 'educator') {
//                 echo json_encode(array(
//                     'status' => 'error',
//                     'message' => __('This login is for educators only. Please use educator credentials.', 'textdomain')
//                 ));
//                 wp_die();
//             }

//             // Direct login for both educator and student (2FA removed)
//             $user = wp_signon($creds, false);
//             if (is_wp_error($user)) {
//                 echo json_encode(array(
//                     'status' => 'error',
//                     'message' => $user->get_error_message(),
//                     'role' => ''
//                 ));
//             } else {
//                 echo json_encode(array(
//                     'status' => 'success',
//                     'message' => __('Login successful, redirecting...', 'textdomain'),
//                     'role' => $user_role
//                 ));
//             }
//             wp_die();
//         }
//     }
// }

function send_two_step_auth_email($user_id, $auth_code)
{
    $user = get_user_by('id', $user_id);

    if (!$user) {
        return false; // User does not exist
    }

    ob_start();
    include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'assets/two-step-educator-template/index.php';
    $message = ob_get_clean();

    // Headers for HTML email
    $admin_email = 'support@mathandmovementonlinelearning.com';
    $subject = 'Here\'s Your Code to Access the Classroom Portal';
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: Math & Movement <' . $admin_email . '>',
        'Reply-To: ' . $admin_email
    );

    // Send the email
    return wp_mail($user->user_email, $subject, $message, $headers);
}



function verify_educator_2fa_code()
{
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    $user_id = isset($_SESSION['pending_2fa_user']) ? $_SESSION['pending_2fa_user'] : 0;
    $entered_code = isset($_POST['two_factor_code']) ? sanitize_text_field($_POST['two_factor_code']) : '';

    if (!$user_id || !$entered_code) {
        wp_send_json_error(['message' => 'Invalid verification code.']);
    }

    $saved_code = get_user_meta($user_id, '_2fa_auth_code', true);
    $auth_time = get_user_meta($user_id, '_2fa_auth_time', true);

    $current_time = time();
    $time_diff = $current_time - (int)$auth_time;

    if ($time_diff > 600) {
        delete_user_meta($user_id, '_2fa_auth_code');
        delete_user_meta($user_id, '_2fa_auth_time');
        unset($_SESSION['pending_2fa_user']);

        wp_send_json_error(['message' => 'The verification code has expired. Please login again.']);
    }

    if ($entered_code == $saved_code) {
        delete_user_meta($user_id, '_2fa_auth_code');
        unset($_SESSION['pending_2fa_user']);

        // Complete login
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);

        wp_send_json_success(['message' => 'Authentication successful. Logging you in...']);
    } else {
        wp_send_json_error(['message' => 'Invalid verification code.']);
    }
}


function resend_educator_2fa_code()
{
    session_start();

    // Check if session is set and user is logged in
    if (!isset($_SESSION['pending_2fa_user'])) {
        wp_send_json_error(['message' => 'Session expired. Please log in again.']);
        return; // Stop further processing if session doesn't exist
    }

    $user_id = $_SESSION['pending_2fa_user'];

    // Check if the user exists
    if (!$user_id) {
        wp_send_json_error(['message' => 'Session expired. Please log in again.']);
        return;
    }

    // Check if the user exists in the database
    $user = get_user_by('ID', $user_id);
    if (!$user) {
        wp_send_json_error(['message' => 'User not found. Please log in again.']);
        return;
    }

    // Get the stored 2FA code and time
    $saved_code = get_user_meta($user_id, '_2fa_auth_code', true);
    $auth_time = get_user_meta($user_id, '_2fa_auth_time', true);

    // Check if the code is expired (5 minutes = 300 seconds)
    $current_time = time();
    $time_diff = $current_time - (int)$auth_time;

    if ($time_diff > 600) {
        // Code expired, generate a new one
        $auth_code = wp_rand(100000, 999999);

        // Update the code and time
        update_user_meta($user_id, '_2fa_auth_code', $auth_code);
        update_user_meta($user_id, '_2fa_auth_time', time()); // Save new timestamp

        // Send the new code via email
        if (send_two_step_auth_email($user_id, $auth_code)) {
            wp_send_json_success(['message' => 'A new verification code has been sent to your email.']);
        } else {
            wp_send_json_error(['message' => 'Failed to send email. Please try again later.']);
        }
    } else {
        wp_send_json_error(['message' => 'Code is still valid. Please use the existing code within 10 minutes.']);
    }
}




function educator_signup_form()
{
    if ($_POST['educator_password'] == ""):
        echo json_encode(array(
            'status' => 'error',
            'message' => "Please Enter a Valid Password."
        ));
        wp_die();
    endif;

    if ($_POST['educator_salutation'] == ""):
        echo json_encode(array(
            'status' => 'error',
            'message' => "Please Select your Salutation."
        ));
        wp_die();
    endif;

    if (!is_email($_POST['educator_email'])):
        echo json_encode(array(
            'status' => 'error',
            'message' => "Please Enter a Valid Email."
        ));
        wp_die();
    endif;
    $get_educator_icon_name = getIcon();

    // Get list of Educator icons
    $upload_dir = wp_upload_dir();
    $full_dir = $upload_dir['basedir'] . "/studentIcons/";
    $files = scandir($full_dir);
    $count = count($files);

    $attachment_id = null;

    if ($count > 2) {
        $index = rand(2, ($count - 1));
        $filename = $files[$index];

        // Generate full file path
        $file_path = $full_dir . $filename;

        // Set the file information for further processing
        $file = array(
            'name' => $filename,
            'tmp_name' => $file_path
        );

        $sanitized_filename = sanitize_file_name($file['name']);
        $wp_upload_dir = wp_upload_dir();

        if (copy($file['tmp_name'], $wp_upload_dir['path'] . '/' . $sanitized_filename)) {
            $attachment_id = wp_insert_attachment(
                array(
                    'guid' => $wp_upload_dir['url'] . '/' . $sanitized_filename,
                    'post_mime_type' => 'image',
                    'post_title' => preg_replace('/\.[^.]+$/', '', $sanitized_filename),
                    'post_content' => '',
                    'post_status' => 'inherit'
                )
            );

            if (!$attachment_id) {
                echo json_encode(array(
                    'status' => 'error',
                    'message' => "Error creating attachment."
                ));
                wp_die();
            }

            require_once(ABSPATH . 'wp-admin/includes/image.php');
            wp_update_attachment_metadata($attachment_id, wp_generate_attachment_metadata($attachment_id, $file_path));
        } else {
            echo json_encode(array(
                'status' => 'error',
                'message' => "Error copying profile image."
            ));
            wp_die();
        }
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => "No images found in the directory."
        ));
        wp_die();
    }

    // Create the educator account
    $creds = array(
        'user_login'    => sanitize_user($_POST['educator_email']),
        'user_pass'     => sanitize_user($_POST['educator_password']),
        'user_email'    => sanitize_user($_POST['educator_email']),
        'role'          => 'educator',
        'first_name'    => sanitize_user($_POST['first-name']),
        'last_name'     => sanitize_user($_POST['last-name']),
        'display_name'  => sanitize_user($_POST['first-name'] . " " . $_POST['last-name']),
        'meta_input'    => array(
            'educator_salutation' => $_POST['educator_salutation'],
            'educator_class_profile_icon' => $get_educator_icon_name
        ),
    );

    $reg_user = wp_insert_user($creds);
    if (is_wp_error($reg_user)):
        echo json_encode(array(
            'status' => 'error',
            'message' => $reg_user->get_error_message()
        ));
    else:
        echo json_encode(array(
            'status' => 'success',
            'message' => __('SignUp Successful. Redirecting to the Login Page....', 'textdomain')
        ));
    endif;
    wp_die();
}

function assign_school_to_educator()
{
    $current_user_id = sanitize_text_field($_POST['current-user-id']);
    $school_id = sanitize_text_field($_POST['school-id']);

    $update_user_school = update_user_meta((int)$current_user_id, 'educator_school', (int)$school_id);
    if ($school_id == -1) {
        $update_teacher_count = true;
    } else {
        $teachers_count = get_post_meta((int)$school_id, 'teachers_count', true);
        $update_teacher_count = update_post_meta((int)$school_id, 'teachers_count', (int)$teachers_count + 1);
    }

    if ($update_teacher_count && $update_user_school) {
        echo json_encode(array(
            'status' => 'success',
            'message' => __('School Successfully Updated. Redirecting to the Next Step....', 'textdomain')
        ));
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Error While Updating School'
        ));
    }
    wp_die();
}

// function save_educator_class_grade()
// {
//     global $wpdb;

//     $current_id = get_current_user_id();
//     $class_name = sanitize_text_field($_POST["educator-class-name"]);
//     $selected_grade = sanitize_text_field($_POST["educator_grade_select"]);
//     $school_id = sanitize_text_field($_POST["school_id"]);

//     $get_classes_educator = get_user_meta($current_id, 'educator_classes', true);

//     if(!$class_name || !$selected_grade){
//         echo json_encode(
//             array(
//                 'status'=>'error',
//                 'message'=>'Class name and grade can\'t be empty',
//             )
//         );
//         wp_die();
//     }

//     $grade_query = $wpdb->prepare("SELECT grade_name FROM {$wpdb->prefix}grades_shown WHERE id = %d", $selected_grade);
//     $selected_grade_name = $wpdb->get_var($grade_query);
//     echo"<pre>"; print_r($selected_grade_name); echo"</pre>";

//         // Check if the class already exists
//     $term_exists = term_exists($class_name, 'classrooms');

//     if ($term_exists && is_array($term_exists)) {
//         $existing_term_id = $term_exists['term_id'];
//         $sub_terms = get_term_children($existing_term_id, 'classrooms');

//         // Check if the same grade already exists as a sub-term
//         if (!empty($sub_terms)) {
//             foreach ($sub_terms as $sub_term_id) {
//                 $sub_term = get_term($sub_term_id);
//                 if (!is_wp_error($sub_term) && strtolower($sub_term->name) === strtolower($selected_grade_name)) {

//                         $response = array(
//                                 'status' => 'error',
//                                 'message' => 'Sorry, this Class and grade already exist. Please create a new class with different name or grade.'
//                             );
//                         echo json_encode($response);
//                         wp_die();
//                 }
//             }
//         }
//     }

//     $full_class_name = $class_name;

//     $parent_term = wp_insert_term($full_class_name, "classrooms", [
//         'slug' => $full_class_name,
//     ]);

//     if (!is_wp_error($parent_term)) {
//         $parent_term_id = $parent_term['term_id'];
//         update_user_meta($current_id, "educator_classes", $parent_term_id);
//         update_user_meta($current_id, "last_selected_class_id", $parent_term_id);
//         wp_set_object_terms($school_id, $parent_term['term_id'], 'classrooms', true);

//         $query = $wpdb->prepare(
//             "SELECT grade_name FROM {$wpdb->prefix}grades_shown WHERE id = %d",
//             $selected_grade
//         );

//         $grade_name = $wpdb->get_var($query);

//         $sub_term = wp_insert_term($grade_name, "classrooms", [
//             'slug' => $grade_name,
//             'parent' => $parent_term_id
//         ]); 

//         // Get list of student icons
//         $full_dir = MATHANDMOVEMENT_LEARNMASTER_PATH . "assets/classroomIcons/";
//         $files = scandir($full_dir);
//         $count = count($files);

//       // Ensure there are files to choose from
//         if ($count > 2) {
//             $index = rand(2, ($count - 1));
//             $filename = $files[$index];
//         } else {
//             $filename = ''; // Default or error handling if no files are found
//         }

//         if (!is_wp_error($sub_term)) {
//             //print_r($sub_term['term_id']); 
//         // Store the image URL in term meta
//         if ($filename) {
//             $term_id = $parent_term['term_id']; // The ID of the term
//             $meta_key = 'class_profile_img'; // The key for your custom meta
//             // Add term meta for the first time
//             add_term_meta($term_id, $meta_key, $filename, true);

//         }
//             echo json_encode(
//                 array(
//                     'status'=>'success',
//                     'message'=>'Class and Grade are correctly configured',
//                 )
//             );
//         } else{
//             echo json_encode(
//                 array(
//                     'status'=>'error',
//                     'message'=>'Please choose different classroom name',
//                 )
//             );
//         }
//     }
//    wp_die();
// }

function save_educator_class_grade()
{
    global $wpdb;

    $current_id     = get_current_user_id();
    $class_name     = sanitize_text_field($_POST["educator-class-name"]);
    $selected_grade = intval($_POST["educator_grade_select"]);
    $school_id      = intval($_POST["school_id"]);

    if (!$class_name || !$selected_grade) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Class name and grade can\'t be empty',
        ]);
        wp_die();
    }

    // Grade name from DB
    $grade_query = $wpdb->prepare("SELECT grade_name FROM {$wpdb->prefix}grades_shown WHERE id = %d", $selected_grade);
    $selected_grade_name = $wpdb->get_var($grade_query);

    if (!$selected_grade_name) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Invalid grade selected',
        ]);
        wp_die();
    }

    // --- STEP 1: Check if class already exists (taxonomy = classrooms) ---
    $term_exists = term_exists($class_name, 'classrooms');

    if ($term_exists && is_array($term_exists)) {
        $existing_term_id = $term_exists['term_id'];

        // Check if this class belongs to the current user
        $user_class_id = get_user_meta($current_id, 'educator_classes', true);

        if ($user_class_id == $existing_term_id) {
            // --- STEP 2: Check grade under this class ---
            $sub_terms = get_term_children($existing_term_id, 'classrooms');

            if (!empty($sub_terms)) {
                foreach ($sub_terms as $sub_term_id) {
                    $sub_term = get_term($sub_term_id);
                    if (!is_wp_error($sub_term) && strtolower($sub_term->name) === strtolower($selected_grade_name)) {
                        echo json_encode([
                            'status'  => 'error',
                            'message' => 'Sorry, this Class and Grade already exist.',
                        ]);
                        wp_die();
                    }
                }
            }

            $sub_term = wp_insert_term($selected_grade_name, "classrooms", [
                'slug'   => sanitize_title($selected_grade_name),
                'parent' => $existing_term_id,
            ]);

            if (!is_wp_error($sub_term)) {
                echo json_encode([
                    'status'  => 'success',
                    'message' => 'New Grade added to your existing class.',
                ]);
            } else {
                echo json_encode([
                    'status'  => 'error',
                    'message' => 'Failed to add grade.',
                ]);
            }
            wp_die();
        }
    }

    // --- STEP 3: 
    $parent_term = wp_insert_term($class_name, "classrooms", [
        'slug' => sanitize_title($class_name) . '-' . uniqid(),
    ]);

    if (!is_wp_error($parent_term)) {
        $parent_term_id = $parent_term['term_id'];

        // Link class with user and school
        update_user_meta($current_id, "educator_classes", $parent_term_id);
        update_user_meta($current_id, "last_selected_class_id", $parent_term_id);
        wp_set_object_terms($school_id, $parent_term_id, 'classrooms', true);

        // Insert grade as child of class
        $sub_term = wp_insert_term($selected_grade_name, "classrooms", [
            'slug'   => sanitize_title($selected_grade_name),
            'parent' => $parent_term_id
        ]);

        // Assign random icon
        $full_dir = MATHANDMOVEMENT_LEARNMASTER_PATH . "assets/classroomIcons/";
        $files    = scandir($full_dir);
        $count    = count($files);

        $filename = '';
        if ($count > 2) {
            $index    = rand(2, ($count - 1));
            $filename = $files[$index];
        }

        if ($filename) {
            add_term_meta($parent_term_id, 'class_profile_img', $filename, true);
        }

        if (!is_wp_error($sub_term)) {
            echo json_encode([
                'status'  => 'success',
                'message' => 'Class and Grade created successfully',
            ]);
        } else {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Please choose a different classroom name',
            ]);
        }
    } else {
        echo json_encode([
            'status'  => 'error',
            'message' => 'Could not create class',
        ]);
    }

    wp_die();
}



function educator_add_new_school()
{
    global $wpdb;
    $name = sanitize_text_field($_POST["school-name"]);
    $address = sanitize_text_field($_POST["school-address"]);
    $city = sanitize_text_field($_POST["school-city"]);
    $state = sanitize_text_field($_POST["school-state"]);
    $country = sanitize_text_field($_POST["school-country"]);

    $new_school = array(
        'post_title' => $name,
        'post_content' => '',
        'post_type' => 'schools',
        'post_status' => 'publish',
    );

    $new_school_id = wp_insert_post($new_school);

    if ($new_school_id) {
        $addresschk = add_post_meta($new_school_id, 'address', $address);
        $citychk = add_post_meta($new_school_id, 'city', $city);
        $statechk = add_post_meta($new_school_id, 'state', $state);
        $countrychk = add_post_meta($new_school_id, 'country', $country);
        $assignSchool = add_user_meta(get_current_user_id(), 'educator_school', $new_school_id);

        echo json_encode(array(
            'status' => 'success',
            'message' => 'School Added Successfully!',
        ));
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Error while Adding School!',
        ));
    }
    wp_die();
}

/*********** Function TO PRELOAD THE MATERIALS ************/
function preload_mat_search_results()
{
    if (is_page_template('funmath_portal_dashboard.php')) {
        $args = array(
            'post_type' => 'sfwd-courses',
            'tax_query' => array(
                array(
                    'taxonomy' => 'ld_course_category',
                    'field' => 'slug',
                    'terms' => 'teacher_course',
                ),
            ),
            'posts_per_page' => -1,
        );

        $query = new WP_Query($args);
        $results = array();

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $mat_name = get_the_title();

                $results[] = array(
                    'mat_name' => $mat_name,
                    'id' => get_the_ID()
                );
            }
        }

        wp_reset_postdata();

        wp_add_inline_script('jquery', 'var preloadedSearchMatResults = ' . json_encode($results) . ';', 'before');
    }
}
add_action('wp_enqueue_scripts', 'preload_mat_search_results');

function h5pmods_alter_user_result(&$data, $result_id, $content_id, $user_id)
{

    global $wpdb, $wp_session;

    if (is_user_logged_in()) {
        $user_role = get_user_by('ID', $user_id)->roles[0];

        if ($user_role == 'student') {

            $exiting_class_id = get_user_meta(get_current_user_id(), 'multiples_classrooms', true);
            $assessment_type = $_SESSION['assessment-type'];
            if ($assessment_type !== 'ques-of-day') {
                if ($assessment_type == 'beg_year' || $assessment_type == 'mid_year' || $assessment_type == 'end_year') {
                    $metaKey = get_current_user_id() . "_" . $assessment_type . '_' . $exiting_class_id;
                    update_user_meta(get_current_user_id(), $metaKey, $content_id);
                } else {
                    $curr_course = $_SESSION['curr-course'];
                    $metaKey = $curr_course . "_" . $assessment_type . '_' . $exiting_class_id;
                    update_user_meta(get_current_user_id(), $metaKey, $content_id);
                }
            }
            $table_name = $wpdb->prefix . 'funmath_questions_results';

            $wpdb->insert(
                $table_name,
                array(
                    'user_id' => $user_id,
                    'class_id' => $exiting_class_id,
                    'max_score' => $data['max_score'],
                    'score' => $data['score'],
                    'content_id' => $content_id,
                    'question_assessment_type' => $assessment_type,
                    'opened' => $data['opened'],
                    'finished' => $data['finished'],
                    'time_spent' => (int)$data['finished'] - (int)$data['opened']
                ),
                array(
                    '%d',
                    '%d',
                    '%d',
                    '%d',
                    '%d',
                    '%s',
                    '%s',
                    '%s',
                    '%d'
                )
            );
        }
    }
}

add_action('h5p_alter_user_result', 'h5pmods_alter_user_result', 10, 4);




function load_more_messages()
{
    global $wpdb;

    $offset = isset($_POST["offset"]) ? intval($_POST["offset"]) : 0;
    $current_student_id = intval($_POST["currentId"]);
    $educator_id = intval($_POST["educatorId"]);
    $class_id = intval($_POST["classId"]);

    if ($offset) {
        $query = "
            SELECT *
            FROM {$wpdb->prefix}funmath_chat
            WHERE (sender_id = %d AND receiver_id = %d)
            OR (sender_id = %d AND receiver_id = %d)
            AND class_id = %d
            ORDER BY timestamp DESC
            LIMIT 5 OFFSET $offset;
        ";

        $messages = $wpdb->get_results(
            $wpdb->prepare($query, $current_student_id, $educator_id, $educator_id, $current_student_id, $class_id),
            ARRAY_A
        );
        foreach ($messages as &$msg) {
            $msg['timestamp'] = formatTimestamp($msg['timestamp']);
        }

        if (!empty($messages)) {
            echo json_encode(array(
                'status' => 'success',
                'message' => $messages,
            ));
        } else {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'No More Messages Found!',
            ));
        }
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Error While Retrieving Messages!',
        ));
    }
    wp_die();
}

function educator_save_student_icon()
{
    global $wpdb;

    $icon_name = $_POST["icon-name"];
    $student_id = (int)$_POST["student-id"];

    if ($icon_name) {
        $result = update_user_meta($student_id, 'student_profile_img', $icon_name);
        if ($result) {
            echo json_encode(array(
                'status' => 'success',
                'message' => 'User Profile Icon is Changed Successfully!',
            ));
        } else {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Error While Changing Icon!',
            ));
        }
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Error While Changing Icon!',
        ));
    }
    wp_die();
}

function educator_single_student_progress()
{
    global $wpdb;

    $course_id = $_POST["courseId"];
    $student_id = $_POST["studentId"];

    if ($course_id && $student_id) {
        $data = array();
        $data[] = array('course_status' => single_student_get_course_progress($course_id, $student_id));

        $course_assessments_content_ids = single_student_get_content_ids_by_assessment('pre-post', $course_id, '');

        $data[] = array('course_pre_assessment_status' => single_student_check_assessments_status($course_assessments_content_ids, 'pre_assessment', $student_id));
        $data[] = array('course_post_assessment_status' => single_student_check_assessments_status($course_assessments_content_ids, 'post_assessment', $student_id));
        echo json_encode(array(
            'status' => 'success',
            'message' => $data,
        ));
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Error While Retrieving Data!',
        ));
    }
    wp_die();
}

/* FUNCTION TO GET COURSE PROGRESS */
function single_student_get_course_progress($selected_student_course, $current_user_id)
{

    $course_progress = learndash_course_status($selected_student_course, $current_user_id, true);
    $user_course_progress = learndash_user_get_course_progress($current_user_id, $selected_student_course);
    if (isset($user_course_progress['total']) && (int)$user_course_progress['total'] != 0):
        $user_course_progress_percentage = ((int)$user_course_progress['completed'] / (int)$user_course_progress['total']) * 100;
    else:
        $user_course_progress_percentage = 0;
    endif;

    $course_status_check = array('assCompletionPercentage' => $user_course_progress_percentage, 'status' => $course_progress, 'status_msg' => ucwords(str_replace('_', ' ', $course_progress)) . '!', 'whole_progress' => $user_course_progress);
    return $course_status_check;
}

/* FUNCTION TO GET THE CONTENT IDS OF THE ASSESSMENT QUESTIONS */
function single_student_get_content_ids_by_assessment($assessment, $selected_student_course, $grade)
{
    global $wpdb;
    $where_conditions = array(
        $wpdb->prepare("(a.meta_key = %s AND a.meta_value = %s)", 'assessment_type', $assessment)
    );

    if ($assessment == 'beg-mid-end') {
        $where_conditions[] = $wpdb->prepare("(b.meta_key = %s AND b.meta_value = %s)", 'grade', $grade);
    } elseif ($assessment == 'pre-post') {
        $where_conditions[] = $wpdb->prepare("(b.meta_key = %s AND b.meta_value = %d)", 'course_id', $selected_student_course);
    }

    $where_clause = implode(' AND ', $where_conditions);

    $query = $wpdb->prepare(
        "SELECT DISTINCT a.content_id
            FROM {$wpdb->prefix}custom_h5p_questions_metadata a
            JOIN {$wpdb->prefix}custom_h5p_questions_metadata b ON a.content_id = b.content_id
            WHERE $where_clause"
    );

    $get_all_content_ids = $wpdb->get_results($query);
    $content_ids = array();

    foreach ($get_all_content_ids as $result) {
        $content_ids[] = $result->content_id;
    }

    return $content_ids;
    /*else:
        return [];
    endif;*/
}

/* FUNCTION TO CHECK THE ASSESSMENT STATUS OF THE STUDENT */
function single_student_check_assessments_status($content_ids, $assessment, $student_id, $class_id = null)
{
    global $wpdb;
    $completed_count = 0;
    $total_content_count = 0;

    if (!empty($content_ids) && $assessment && $student_id):
        $content_ids = array_map('intval', $content_ids);
        $user_id = intval($student_id);
        $assessment = sanitize_text_field($assessment);
        $escaped_content_ids = array_map(array($wpdb, 'prepare'), $content_ids);

        $query = "SELECT * FROM {$wpdb->prefix}funmath_questions_results WHERE user_id = %d AND question_assessment_type = %s";

        // Add class_id condition if provided
        if (!is_null($class_id)) {
            $query .= " AND class_id = %d";
        }

        // Add content_id filters
        $query .= " AND (";
        $query .= implode(' OR ', array_fill(0, count($escaped_content_ids), 'content_id = %d'));
        $query .= ")";
        $query .= " ORDER BY submitted_date ASC";

        // Prepare values for the query
        $prepare_args = [$user_id, $assessment];
        if (!is_null($class_id)) {
            $prepare_args[] = intval($class_id);
        }
        $prepare_args = array_merge($prepare_args, $content_ids);

        $prepared_query = $wpdb->prepare($query, ...$prepare_args);
        $result = $wpdb->get_results($prepared_query);

        $completed_count = count($result);
    endif;

    $total_content_count = count($content_ids);
    $assCompletionPercentage = $total_content_count ? (int)(($completed_count / $total_content_count) * 100) : 0;

    $submitted_date = 'Assessment not assigned.';
    if ($completed_count == $total_content_count && $total_content_count != 0) {
        $submitted_date = $result[count($result) - 1]->submitted_date;
    }

    $total_correct = 0;
    if (!empty($result)) {
        foreach ($result as $item) {
            $total_correct += ($item->score > 0) ? 1 : 0;
        }
    }

    $total_score_percentage = $total_content_count > 0
        ? number_format(($total_correct / $total_content_count) * 100, 2)
        : 0;

    // Return status based on completion
    if ($completed_count == 0) {
        return array(
            'class' => 'status_msg_color_red',
            'status' => 'not_started',
            'status_msg' => 'Not Started!',
            'assCompletionPercentage' => 0,
            'completed_questions' => $completed_count,
            'total-question' => $total_content_count,
            'result' => isset($result) ? $result : [],
            'submitted_date' => $submitted_date,
            'total_score_percentage' => $total_score_percentage,
            'total_correct_question' => $total_correct
        );
    } elseif ($completed_count < $total_content_count) {
        return array(
            'class' => 'status_msg_color_yellow',
            'status' => 'in_progress',
            'status_msg' => 'In Progress!',
            'assCompletionPercentage' => $assCompletionPercentage,
            'completed_questions' => $completed_count,
            'total-question' => $total_content_count,
            'result' => $result,
            'submitted_date' => $submitted_date,
            'total_score_percentage' => $total_score_percentage,
            'total_correct_question' => $total_correct
        );
    } else {
        return array(
            'class' => 'status_msg_color_green',
            'status' => 'completed',
            'status_msg' => 'Completed',
            'assCompletionPercentage' => $assCompletionPercentage,
            'completed_questions' => $completed_count,
            'total-question' => $total_content_count,
            'result' => $result,
            'submitted_date' => $submitted_date,
            'total_score_percentage' => $total_score_percentage,
            'total_correct_question' => $total_correct
        );
    }
}


function get_all_concepts_progress_data($student_courses, $view_student_id, $get_all_quiz_data_only)
{

    $top_worst_concepts = array();
    $all_quiz_data = array();

    if (!is_array($student_courses)) {
        $student_courses = [$student_courses];
    }
    if (!is_array($view_student_id)) {
        $view_student_id = [$view_student_id];
    }

    foreach ($student_courses as $course) {
        $course_lessons = learndash_get_course_lessons_list($course);
        foreach ($course_lessons as $lesson) {
            $quiz_list = learndash_get_lesson_quiz_list((int)$lesson['id']);

            foreach ($quiz_list as $quiz) {
                foreach ($view_student_id as $student) {
                    $quiz_progress = learndash_user_get_quiz_progress($student, $quiz['id'], $course);

                    if (!empty($quiz_progress)) {

                        end($quiz_progress);
                        $lastValue = current($quiz_progress);

                        $lastValue['student_id'] = $student;
                        $lastValue['quiz_name'] = get_post_meta($lastValue['quiz'], 'concept_title', true);
                        $lastValue['attempted'] = 1;/*

                        echo'<pre>';
                        print_r($lastValue);*/


                        $all_quiz_data[] = $lastValue;

                        if ($lastValue['percentage'] != 100) {
                            $top_worst_concepts[] = $lastValue;
                        }
                    } else {
                        $top_worst_concepts[] = array(
                            'quiz' => $quiz['id'],
                            'score' => 0,
                            'count' => 0,
                            'question_show_count' => 0,
                            'pass' => 0,
                            'rank' => 0,
                            'time' => 0,
                            'pro_quizid' => 0,
                            'course' => 0,
                            'lesson' => 0,
                            'topic' => 0,
                            'points' => 0,
                            'total_points' => 0,
                            'percentage' => 0,
                            'timespent' => 0,
                            'has_graded' => 0,
                            'statistic_ref_id' => 0,
                            'started' => 0,
                            'completed' => 0,
                            'ld_version' => 0,
                            'quiz_key' => 0,
                            'quiz_name' => get_post_meta($quiz['id'], 'concept_title', true),
                            'student_id' => $student,
                            'attempted' => 0
                        );
                        $all_quiz_data[] = array(
                            'quiz' => $quiz['id'],
                            'score' => 0,
                            'count' => 0,
                            'question_show_count' => 0,
                            'pass' => 0,
                            'rank' => 0,
                            'time' => 0,
                            'pro_quizid' => 0,
                            'course' => 0,
                            'lesson' => 0,
                            'topic' => 0,
                            'points' => 0,
                            'total_points' => 0,
                            'percentage' => 0,
                            'timespent' => 0,
                            'has_graded' => 0,
                            'statistic_ref_id' => 0,
                            'started' => 0,
                            'completed' => 0,
                            'ld_version' => 0,
                            'quiz_key' => 0,
                            'quiz_name' => get_post_meta($quiz['id'], 'concept_title', true),
                            'student_id' => $student,
                            'attempted' => 0
                        );
                    }
                }
            }
        }
    }
    if ($get_all_quiz_data_only) {
        return $all_quiz_data;
    } else {
        return $top_worst_concepts;
    }
}

function educator_single_student_concept_progress()
{
    global $wpdb;

    $course_id = $_POST["courseId"];
    $student_id = $_POST["studentId"];

    $selected_course_concept_data = get_all_concepts_progress_data($course_id, $student_id, true);

    $all_lowestPercentages = array();
    $total_concept_per_sum = 0;

    foreach ($selected_course_concept_data as $item) {
        $quiz = $item['quiz'];
        $percentage = $item['percentage'];
        $quiz_name = $item['quiz_name'];

        if (!isset($all_lowestPercentages[$quiz])) {
            $all_lowestPercentages[$quiz] = array(
                'quiz_name' => $quiz_name,
                'percentage' => $percentage
            );
        } else {
            $get_percentage = $all_lowestPercentages[$quiz]['percentage'];
            $new_percentage = $get_percentage + $percentage;
            $all_lowestPercentages[$quiz]['percentage'] = $new_percentage;
        }
        $total_concept_per_sum += (int)$percentage;
    }

    asort($all_lowestPercentages);
    foreach ($all_lowestPercentages as $itemkey => $itemValue) {

        /*print_r($itemValue);
        die("cb");*/
        if ($itemValue['percentage'] > 0) {
            $all_lowestPercentages[$itemkey]['percentage'] = number_format((int)$itemValue['percentage'] / count($student_id));
        }
    }

    if (!empty($all_lowestPercentages)) {
        echo json_encode(array(
            'status' => 'success',
            'message' => 'Data Found!',
            'data' => $all_lowestPercentages,
            'total_concept_per_sum' => $total_concept_per_sum
        ));
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Data Not Found!',
            'data' => 0
        ));
    }
    wp_die();
}

/******************** FUNCTION TO GET THE TOTAL ASSESSMENT TIME SPENT  **********************/
function student_assessment_total_time_spent($total_time_array)
{
    $total_time_spent = 0;
    if (is_array($total_time_array) && !empty($total_time_array)) {

        foreach ($total_time_array as $total_time) {
            $total_time_spent += (int)$total_time->time_spent;
        }
    } else {
        $total_time_spent = (int)$total_time_array;
    }

    if ($total_time_spent > 0) {
        $hours = floor($total_time_spent / 3600);
        $minutes = floor(($total_time_spent % 3600) / 60);

        $seconds = round($total_time_spent % 60);

        $formattedTime = [];

        if ($hours > 0) {
            $formattedTime[] = $hours . " " . ($hours === 1 ? "Hour" : "Hours");
        }

        if ($minutes > 0 || $hours > 0) {
            $formattedTime[] = $minutes . " " . ($minutes === 1 ? "Minute" : "Minutes");
        }

        if ($seconds > 0 || ($hours == 0 && $minutes == 0)) {
            $formattedTime[] = $seconds . " " . ($seconds === 1 ? "Second" : "Seconds");
        }

        return implode(" ", $formattedTime);
    }

    return "0 Seconds";
}

function educator_courses_load_more_posts()
{
    global $wpdb;

    $offset = intval($_POST['offset']);
    $educator_enrolled_courses = $_POST['educator_enrolled_courses'];

    $educator_class_id = get_user_meta(get_current_user_id(), 'educator_classes', true);
    $get_class_users = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}usermeta WHERE `meta_key` = 'classrooms' AND `meta_value` LIKE '%" . $educator_class_id . "%'");
    $get_class_users = array_map(function ($id) {
        return $id->user_id;
    }, $get_class_users);


    $args = array(
        'post_type' => 'sfwd-courses',
        'post__in' => $educator_enrolled_courses,
        'tax_query' => array(
            array(
                'taxonomy' => 'ld_course_category',
                'field' => 'slug',
                'terms' => 'teacher_course',
            ),
        ),
        'posts_per_page' => 5,
        'offset' => $offset,
    );

    $custom_query = new WP_Query($args);
    $response = '';
    if ($custom_query->have_posts()) :
        while ($custom_query->have_posts()) :
            $custom_query->the_post();

            $course_url = get_permalink();
            $title = get_the_title();

            $progress = learndash_user_get_course_progress(get_current_user_id(), get_the_id());
            $current_lesson_name = '';
            if ($progress['status'] == 'in_progress') {
                $current_lesson_name = get_the_title($progress['last_id']);
            } elseif ($progress['status'] == 'completed') {
                $current_lesson_name = '-- Course Completed! --';
            } elseif ($progress['status'] == 'not_started') {
                $current_lesson_name = '-- Course Not Started Yet --';
            }

            $response .= '<div class="single_course_data" data_course_url="' . $course_url . '">';
            $response .= '<div class="open_single_course"><i class="fa fa-external-link"></i></div>';
            $response .= '<div class="course-main">';
            $response .= '<div class="course_content_img">';
            $response .= '<div class="img-head">';
            $response .= '<img src="https://secure.gravatar.com/avatar/8a3b923d65f16ee7015e53ebe4443e50?s=96&d=mm&r=g">';
            $response .= '</div>';
            $response .= '</div>';
            $response .= '<div class="course_content">';
            $response .= '<div class="course_title">' . $title . '</div>';
            $response .= '<div class="course_current_course course_current_course_other"><span>Mat overview </span>Your Current Lesson Your Current Lesson Your Current Lesson Your Current Lesson Your Current Lesson </div>';
            $response .= '<div class="course_current_course"><span>Your Current Lesson: </span>' . $current_lesson_name . '</div>';
            $response .= '<hr>';
            $response .= '<label class="concepts_title">Concepts Learned So Far</label>';
            $response .= '<div class="course_lessons">';

            if (!empty($get_class_users)) {
                $students_quiz_complete_data = array();
                $course_lessons = learndash_get_course_lessons_list(get_post_meta(get_the_id(), 'duplicate_course_for_teacher', true));
                if (!empty($course_lessons)) {
                    foreach ($course_lessons as $lesson) {
                        $quiz_list = learndash_get_lesson_quiz_list((int)$lesson['id']);
                        if (!empty($quiz_list)) {
                            foreach ($quiz_list as $quiz) {
                                $student_counter = 0;
                                foreach ($get_class_users as $student) {
                                    $student_completed_quiz = learndash_is_quiz_complete($student, $quiz['id'], get_the_id());
                                    if ($student_completed_quiz) {
                                        $students_quiz_complete_data[$quiz['id']]['counter'] = $student_counter + 1;
                                        $student_counter = $student_counter + 1;
                                    } else {
                                        $students_quiz_complete_data[$quiz['id']]['counter'] = 0;
                                    }
                                }
                                $students_quiz_complete_data[$quiz['id']]['lesson'] = $lesson['id'];
                            }
                        } else {
                            $response .= '<div class="educator-courses-single-not-found">No Concepts found! Please contact to Admin.  </div>';
                        }
                    }

                    uasort($students_quiz_complete_data, function ($a, $b) {
                        return $a['counter'] - $b['counter'];
                    });

                    if (count($students_quiz_complete_data) > 3) {
                        $keys = array_slice(array_keys($students_quiz_complete_data), 0, 3);
                        $students_quiz_complete_data = array_intersect_key($students_quiz_complete_data, array_flip($keys));
                    }

                    $all_students_compeleted_course = 1;
                    foreach ($get_class_users as $student) {
                        $all_students_compeleted_course = learndash_course_completed($student, get_post_meta(get_the_id(), 'duplicate_course_for_teacher', true));
                        if (!$all_students_compeleted_course) {
                            $all_students_compeleted_course = 0;
                            break;
                        }
                    }

                    if (!$all_students_compeleted_course) {
                        $overall_data = array();

                        foreach ($students_quiz_complete_data as $data_key => $value) {
                            $selected_student_course = get_post_meta(get_the_id(), 'duplicate_course_for_teacher', true);
                            $content_ids = single_student_get_content_ids_by_assessment_and_concept('pre-post', $selected_student_course, '', $data_key);

                            $grade_pre_precentage = 0;
                            $grade_post_precentage = 0;

                            foreach ($get_class_users as $student) {
                                $single_pre_data = single_student_check_assessments_status($content_ids, 'pre_assessment', $student);
                                $results = $single_pre_data['result'];
                                $all_pre_assessments = count($results);
                                $score_counter = 0;
                                foreach ($results as $key => $value) {
                                    if ($value->score == 1) {
                                        $score_counter = $score_counter + 1;
                                    }
                                }
                                $grade_pre_precentage = $grade_pre_precentage + number_format(($score_counter / $all_pre_assessments) * 100);

                                $single_post_data = single_student_check_assessments_status($content_ids, 'post_assessment', $student);
                                $results = $single_post_data['result'];
                                $all_post_assessments = count($results);
                                $score_counter = 0;
                                foreach ($results as $key => $value) {
                                    if ($value->score == 1) {
                                        $score_counter = $score_counter + 1;
                                    }
                                }
                                $grade_post_precentage = $grade_post_precentage + number_format(($score_counter / $all_post_assessments) * 100);
                            }

                            $total_concept_precentage = number_format(($grade_post_precentage - $grade_pre_precentage) / count($get_class_users));
                            $overall_data[$data_key] = $total_concept_precentage;
                        }
                        $response .= '<ul class="course_lessons_ul">';

                        if (!empty($overall_data)) {
                            foreach ($overall_data as $key => $data) {
                                $response .= '<li class="concepts_single_li">';

                                $response .= get_the_title($key);
                                if ($data > 0) {
                                    $response .= ' <i class="fa-solid fa-arrow-up-long skill-improve" aria-hidden="true"></i> <span class="skill-improve-span">' . abs($data) . '% Skill Improvement</span>';
                                } elseif ($data == 0) {
                                    $response .= ' <i class="fa fa-arrows-h skill-stagnation" aria-hidden="true"></i> <span class="skill-improve-stagnation">Skill Stagnation</span>';
                                } elseif ($data < 0) {
                                    $response .= ' <i class="fa-solid fa-arrow-down-long skill-decline" aria-hidden="true"></i> <span class="skill-improve-decline">' . abs($data) . '% Skill Decline</span>';
                                }

                                $response .= '</li>';
                            }
                        }
                    } else {
                        foreach ($students_quiz_complete_data as $data_key => $value) {
                            $percentage_student_completed = number_format((($students_quiz_complete_data[$data_key]['counter'] / count($get_class_users)) * 100));
                            $response .= '<li>' . get_the_title($data_key) . ' ( Quiz From : ' . get_the_title($students_quiz_complete_data[$data_key]['lesson']) . ' ) :- <span>' . $percentage_student_completed . '%</span></li>';
                        }
                    }

                    $response .= '</ul>';
                } else {
                    $response .= '<div class="educator-courses-single-not-found">Error while fetching Lessons! Please contact to Admin. </div>';
                }
            } else {
                $response .= '<div class="educator-courses-single-not-found"> No Student Found! Please Add Students in your Class!</div>';
            }
            $response .= '</div>';

            $response .= '<div class="educator-self-course-view-results"><a href="' . site_url('/account/?tab=progress') . '">View Full Results</a></div>';
            $response .= '<div class="course-progress"></div>';
            $response .= '</div>';
            $response .= '</div>';

            $user_course_progress = learndash_user_get_course_progress(get_current_user_id(),  get_the_id());
            if ($progress['status'] == 'in_progress' || $progress['status'] == 'completed') {
                $get_course_last_activity = learndash_activity_course_get_latest_completed_step(get_current_user_id(),  get_the_id());
                $get_course_last_activity = date('F d, Y H:i a', $get_course_last_activity['activity_completed']);
                $percentage_completion = number_format(($user_course_progress['completed'] / $user_course_progress['total']) * 100, 0);
            } else {
                $get_course_last_activity = '00:00:00';
                $percentage_completion = 0;
            }

            $response .= '<div class="course_progress_inner">';
            $response .= '<div class="pragress_bar">';
            $response .= '<div class="progress_graph" style="width: ' . $percentage_completion . '%"></div>';
            $response .= '</div>';
            $response .= '<p>' . $percentage_completion . '% COMPLETE</p>';
            $response .= '<span>Last Activity on ' . $get_course_last_activity . '</span>';
            $response .= '<button>' . ucwords(str_replace("_", " ", $user_course_progress['status'])) . '</button>';
            $response .= '</div>';
            $response .= '</div>';
            $response .= '</div>';
        endwhile;
    endif;

    wp_reset_postdata();

    echo $response;

    wp_die();
}

/* FUNCTION TO GET THE CONTENT IDS OF PARTICULAR CONCEPT */
function single_student_get_content_ids_by_assessment_and_concept($assessment, $selected_student_course, $grade, $concept_id)
{
    global $wpdb;

    $where_conditions = array(
        $wpdb->prepare("(a.meta_key = %s AND a.meta_value = %s)", 'assessment_type', $assessment),
    );

    if ($assessment == 'beg-mid-end') {
        $where_conditions[] = $wpdb->prepare("(b.meta_key = %s AND b.meta_value = %d)", 'grade', $grade);
    } elseif ($assessment == 'pre-post') {
        $where_conditions[] = $wpdb->prepare("(b.meta_key = %s AND b.meta_value = %d)", 'concept_id', $concept_id);
        $where_conditions[] = $wpdb->prepare("(c.meta_key = %s AND c.meta_value = %d)", 'course_id', $selected_student_course);
    }

    $where_clause = implode(' AND ', $where_conditions);

    $query = $wpdb->prepare(
        "SELECT DISTINCT a.content_id
        FROM {$wpdb->prefix}custom_h5p_questions_metadata a
        JOIN {$wpdb->prefix}custom_h5p_questions_metadata b ON a.content_id = b.content_id
        JOIN {$wpdb->prefix}custom_h5p_questions_metadata c ON b.content_id = c.content_id
        WHERE $where_clause"
    );

    $get_all_content_ids = $wpdb->get_results($query);

    $content_ids = array();

    foreach ($get_all_content_ids as $result) {
        $content_ids[] = $result->content_id;
    }

    return $content_ids;
}

// function secondsToTime($seconds) {
//     $dtF = new DateTime("@0");
//     $dtT = new DateTime("@$seconds");
//     $diff = $dtF->diff($dtT);
//     $timeString = '';

//     if ($diff->y > 0) {
//         $timeString .= $diff->y . ' year';
//         if ($diff->y > 1) {
//             $timeString .= 's';
//         }
//         $timeString .= ' ';
//     }

//     if ($diff->m > 0) {
//         $timeString .= $diff->m . ' month';
//         if ($diff->m > 1) {
//             $timeString .= 's';
//         }
//         $timeString .= ' ';
//     }

//     if ($diff->d > 0) {
//         $timeString .= $diff->d . ' day';
//         if ($diff->d > 1) {
//             $timeString .= 's';
//         }
//         $timeString .= ' ';
//     }

//     if ($diff->h > 0) {
//         $timeString .= $diff->h . ' hour';
//         if ($diff->h > 1) {
//             $timeString .= 's';
//         }
//         $timeString .= ' ';
//     }

//     $extra_minutes = 0;
//     if ($diff->s > 30) {
//         $extra_minutes = 1;
//     }

//     if ($diff->i > 0 || $extra_minutes) {
//         $total_minutes = $diff->i + $extra_minutes;
//         $timeString .= $total_minutes . ' minute';
//         if ($total_minutes > 1) {
//             $timeString .= 's';
//         }
//         $timeString .= ' ';
//     }

//     if ($diff->i <= 0 && !$extra_minutes) {
//         $timeString .= $diff->s . ' seconds';
//         if (isset($total_minutes) && $total_minutes > 1) {
//             $diff->s .= 's';
//         }
//         $timeString .= ' ';
//     }

//     return trim($timeString);
// }


function secondsToTime($seconds)
{
    // Calculate hours, minutes, and seconds
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $seconds = $seconds % 60;

    // Build the time string
    $timeString = '';

    // Add hours if there are any
    if ($hours > 0) {
        $timeString .= $hours . ' hour';
        if ($hours > 1) {
            $timeString .= 's';
        }
        $timeString .= ' ';
    }

    // Add minutes if there are any
    if ($minutes > 0) {
        $timeString .= $minutes . ' minute';
        if ($minutes > 1) {
            $timeString .= 's';
        }
        $timeString .= ' ';
    }

    // Add seconds if there are any
    if ($seconds > 0) {
        $timeString .= $seconds . ' second';
        if ($seconds > 1) {
            $timeString .= 's';
        }
    }

    return trim($timeString);
}


function change_grade_level_assessment_status()
{
    global $wpdb;

    try {
        $educator_id = get_current_user_id();
        $educator_class_id = get_user_meta($educator_id, 'last_selected_class_id', true);
        $get_educator_class_id = get_user_meta($educator_id, 'last_selected_class_id', true);

        if (!$educator_id) {
            throw new Exception('Invalid educator ID.');
        }

        $assessment_type = isset($_POST['assessment_type']) ? sanitize_text_field($_POST['assessment_type']) : null;
        $class_assessment_type = $assessment_type . '_' . $get_educator_class_id;
        $all_students = isset($_POST['all_students']) ? sanitize_text_field($_POST['all_students']) : null;
        $single_screen = isset($_POST['single_screen']) ? sanitize_text_field($_POST['single_screen']) : null;

        if (!$assessment_type || !$all_students) {
            throw new Exception('Missing required parameters.');
        }

        $all_students_array = explode(',', $all_students);
        if (empty($all_students_array)) {
            throw new Exception('Students Not Found!');
        }

        $all_students_array[] = $educator_id;

        $wpdb->query('START TRANSACTION');

        $check_status_array = [];
        foreach ($all_students_array as $student) {
            $result = update_user_meta($student, $class_assessment_type, 1);
            $check_status_array[] = $result ? 1 : 0;
        }

        $educator_ass_status = update_user_meta($educator_id, $class_assessment_type, 1);
        $beg_assessment_status_class = 'beg_assessment_status_' . $get_educator_class_id;
        if ($class_assessment_type == $beg_assessment_status_class) {
            $notification_title = 'Beginning';
        }

        $end_assessment_status_class = 'end_assessment_status_' . $get_educator_class_id;
        if ($class_assessment_type == $end_assessment_status_class) {
            $notification_title = 'End';
        }

        $mid_assessment_status_class = 'mid_assessment_status_' . $get_educator_class_id;

        if ($class_assessment_type == $mid_assessment_status_class) {
            $notification_title = 'Middle';
            $notification_title_msg = 'Mid-Year Assessment has been assigned!';
            $notification_response = store_notification_message($notification_title_msg, 'educator', 'student', null, 'assement_assign', $notification_title, null, $get_educator_class_id, null, null, null, null);
        } else {
            $notification_response = store_notification_message($notification_title . ' of the Year Assessment has been assigned!', 'educator', 'student', null, 'assement_assign', $notification_title, null, $get_educator_class_id, null, null, null, null);
        }



        if (!$notification_response) {
            throw new Exception('Failed to store notification message.');
        }

        $wpdb->query('COMMIT');
        if (in_array(0, $check_status_array)) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Assessments are already assigned!',
                'screen' => $single_screen,
                'data' => 0
            ));
        } else {
            echo json_encode(array(
                'status' => 'success',
                'message' => 'Assessment Assigned Successfully!',
                'screen' => $single_screen,
                'data' => 0
            ));
        }
    } catch (Exception $e) {
        $wpdb->query('ROLLBACK');
        echo json_encode(array(
            'status' => 'error',
            'message' => $e->getMessage(),
            'screen' => $single_screen,
            'data' => 0
        ));
    }

    wp_die();
}

function get_assessment_question_data()
{
    global $wpdb;
    $content_id = $_POST['content_id'];

    try {
        if (isset($content_id)) {
            $assessment_results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}h5p_contents WHERE id = %d",
                    $content_id
                )
            );

            if (!empty($assessment_results)) {

                // $assessment_results = json_decode($assessment_results[0]->filtered, true);

                if (!empty($assessment_results[0]->filtered)) {
                    $assessment_results = json_decode($assessment_results[0]->filtered, true);
                } else {
                    $assessment_results = json_decode($assessment_results[0]->parameters, true);
                }

                $question_text =  $assessment_results['question'] ? $assessment_results['question'] : $assessment_results['questions'];

                if (is_array($question_text)) {
                    $actual_question_text = $assessment_results['questions'][0];
                } else {
                    $actual_question_text = $question_text;
                }

                $question_text = strip_tags($actual_question_text);

                $attached_image = $assessment_results['media']['type']['params']['file']['path'];
                $image_name = substr($attached_image, strpos($attached_image, '/') + 1);

                if (!empty($image_name)) {
                    $questionimage = '/wp-content/uploads/h5p/content/' . $content_id . '/images/' . $image_name;
                } else {
                    $questionimage = '';
                }

                $correct_answer = array();
                $all_answers = array();

                if (isset($assessment_results['answers'])) {
                    foreach ($assessment_results['answers'] as $value) {
                        if ($value['correct'] == '1') {
                            $correct_answer[] = strip_tags($value['text']);
                        }
                        $all_answers[] = strip_tags($value['text']);
                    }
                } else {
                    if (str_contains($question_text, '*')) {
                        $start = strpos($question_text, '*');
                        $end = strpos($question_text, '*', $start + 1);
                        $extractedText = substr($question_text, $start + 1, $end - $start - 1);
                        $correct_answer[] = $extractedText;
                        $question_text = substr($question_text, 0, $start + 1);
                    }
                }

                $correct_answer = join(" ", $correct_answer);

                echo json_encode(array(
                    'status' => 'success',
                    'message' => 'Data Fetched Successfully!',
                    'data' => array('question_title' => $question_text, 'question_answer' => $correct_answer, 'question_image' => $questionimage, 'all_answers' => $all_answers)
                ));
            } else {
                throw new Exception("Error while fetching data");
            }
        } else {
            throw new Exception("Content ID is missing");
        }
    } catch (Exception $e) {
        echo json_encode(array(
            'status' => 'error',
            'message' => $e->getMessage(),
            'data' => 0
        ));
    }
    wp_die();
}
function get_all_concepts_progress()
{
    $student_courses = $_POST['student_courses'];
    $view_student_id = $_POST['view_student_id'];
    $total_concept_per_sum = 0;

    $all_quiz_data = array();
    if (!is_array($student_courses)) {
        $student_courses = [$student_courses];
    }

    $view_student_id = explode(',', $view_student_id);

    foreach ($student_courses as $course) {
        $course_lessons = learndash_get_course_lessons_list($course);
        foreach ($course_lessons as $lesson) {
            $quiz_list = learndash_get_lesson_quiz_list((int)$lesson['id']);
            foreach ($quiz_list as $quiz) {
                foreach ($view_student_id as $student) {
                    $quiz_progress = learndash_user_get_quiz_progress($student, $quiz['id'], $course);
                    if (!empty($quiz_progress)) {
                        end($quiz_progress);
                        $lastValue = current($quiz_progress);
                        $lastValue['student_id'] = $student;

                        $all_quiz_data[] = $lastValue;
                    } else {
                        $all_quiz_data[] = array(
                            'quiz' => $quiz['id'],
                            'score' => 0,
                            'count' => 0,
                            'question_show_count' => 0,
                            'pass' => 0,
                            'rank' => 0,
                            'time' => 0,
                            'pro_quizid' => 0,
                            'course' => 0,
                            'lesson' => 0,
                            'topic' => 0,
                            'points' => 0,
                            'total_points' => 0,
                            'percentage' => 0,
                            'timespent' => 0,
                            'has_graded' => 0,
                            'statistic_ref_id' => 0,
                            'started' => 0,
                            'completed' => 0,
                            'ld_version' => 0,
                            'quiz_key' => 0,
                            'quiz_name' => get_post_meta($quiz['id'], 'concept_title', true),
                            'student_id' => $student
                        );
                    }
                }
            }
        }
    }
    $all_lowestPercentages = array();
    foreach ($all_quiz_data as $item) {
        $quiz = $item['quiz'];
        $percentage = $item['percentage'];

        if (!isset($all__lowestPercentages[$quiz])) {
            $all_lowestPercentages[$quiz] = (int)$percentage;
        } else {
            $get_percentage = $all_lowestPercentages[$quiz];
            $new_percentage = $get_percentage + $percentage;
            $all_lowestPercentages[$quiz] = $new_percentage;
        }
        $total_concept_per_sum += $percentage;
    }
    asort($all_lowestPercentages);

    foreach ($all_lowestPercentages as $itemkey => $itemValue) {
        if ($itemValue > 0) {
            $all_lowestPercentages[$itemkey] = number_format((int)$itemValue / count($view_student_id));
        }
    }
    $data = '';
    foreach ($all_lowestPercentages as $key => $value) {
        $data .= '<div class="progress_report_concept_child">
                    <div class="progress_report_concept_text">
                        <p>' . get_the_title($key) . '</p>
                        <span>' . $value . '%</span>
                    </div>
                    <div class="assessments_circle_progress progress_report_concept_bars">
                        <div class="progress_report_concept_bars_inner" style="width:' . $value . '%;"></div>
                    </div>
                </div>';
    }

    echo json_encode(array(
        'status' => 'success',
        'message' => '',
        'data' => $data,
        'total_concept_per_sum' => $total_concept_per_sum
    ));
    wp_die();
}

function progress_report_lessons_data()
{
    $lesson = $_POST['lesson'];
    $course = $_POST['course'];
    $students = $_POST['students'];

    $returnedArray = array('completed' => 0, 'incompleted' => 0, 'completed_percentage' => 0, 'incompleted_percentage' => 0);

    $students = explode(',', $students);

    foreach ($students as $student) {
        $status_check = learndash_is_lesson_complete($student, $lesson, $course);
        if ($status_check) {
            $returnedArray['completed'] = $returnedArray['completed'] + 1;
        } else {
            $returnedArray['incompleted'] = $returnedArray['incompleted'] + 1;
        }
    }

    $completed_percentage = number_format(($returnedArray['completed'] / count($students)) * 100);
    $incompleted_percentage = number_format(($returnedArray['incompleted'] / count($students)) * 100);

    $returnedArray['completed_percentage'] = $completed_percentage;
    $returnedArray['incompleted_percentage'] = $incompleted_percentage;

    echo json_encode(array(
        'status' => 'success',
        'message' => '',
        'data' => $returnedArray
    ));

    wp_die();
}

function class_progress_data_onloading($students_string, $lesson, $curr_selected_course)
{
    // Convert the string back to an array and remove empty values
    $students_array = array_filter(explode(",", $students_string));

    $returnedArray = array(
        'completed' => 0,
        'incompleted' => 0,
        'completed_percentage' => 0,
        'incompleted_percentage' => 0
    );

    $total_students = count($students_array);

    if ($total_students === 0) {
        // Return 0 if no students
        return $returnedArray;
    }

    foreach ($students_array as $customstudent) {
        $status_check = learndash_is_lesson_complete($customstudent, $lesson, $curr_selected_course);
        if ($status_check) {
            $returnedArray['completed']++;
        } else {
            $returnedArray['incompleted']++;
        }
    }

    $returnedArray['completed_percentage'] = number_format(($returnedArray['completed'] / $total_students) * 100);
    $returnedArray['incompleted_percentage'] = number_format(($returnedArray['incompleted'] / $total_students) * 100);

    return $returnedArray;
}

function send_refer_mail()
{
    $emails_raw = sanitize_text_field($_POST['refer_teacher_email']);
    $refer_teacher_emails = array_map('trim', explode(',', $emails_raw));

    $invalid_emails = [];
    foreach ($refer_teacher_emails as $email) {
        if (!is_email($email)) {
            $invalid_emails[] = $email;
        }
    }

    if (!empty($invalid_emails)) {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Invalid email(s): ' . implode(', ', $invalid_emails),
        ));
        wp_die();
    }

    $admin_email = 'support@mathandmovementonlinelearning.com';
    $sender = wp_get_current_user();
    $sender_email = $sender->user_email ?? $admin_email;
    $subject = 'Classroom Portal Access Shared!';
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $sender_email,
        'Reply-To: ' . $admin_email
    );

    ob_start();
    include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'assets/refer-mail-template/index.php';
    $message = ob_get_clean();

    foreach ($refer_teacher_emails as $single_mail) {
        $result = wp_mail($single_mail, $subject, $message, $headers);
        if (!$result) {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Failed to send email to: ' . $single_mail,
            ));
            wp_die();
        }
    }

    echo json_encode(array(
        'status' => 'success',
        'message' => 'Success! We have sent them a link to the Math & Movement Classroom Portal.',
    ));
    wp_die();
}




// function getWeekDaysTimestamps($year, $month) {
//     $weekDays = array();
//     $weeksInMonth = ceil(date("t", strtotime("$year-$month-01")) / 7);

//     for ($week = 1; $week <= $weeksInMonth; $week++) {
//         $weekDays["WK $week"] = array();

//         $firstDayTimestamp = strtotime("$year-$month-01");
//         $weekStartTimestamp = strtotime("+$week week", $firstDayTimestamp);
//         $weekEndTimestamp = strtotime("+1 week -1 day", $weekStartTimestamp);

//         for ($day = 1; $day <= 5; $day++) { 
//             $dayTimestamp = strtotime("+$day day", $weekStartTimestamp);
//             if ($dayTimestamp <= $weekEndTimestamp) {
//                 $weekDays["WK $week"][] = $dayTimestamp;
//             }
//         }
//     }
//     return $weekDays;
// }

function getWeekDaysTimestamps($year, $month)
{
    $weekDays = array();
    $firstDayOfMonth = strtotime("$year-$month-01");
    $lastDayOfMonth = strtotime(date("Y-m-t", $firstDayOfMonth));

    // Find the first Monday on or after the 1st of the month
    $current = $firstDayOfMonth;
    if (date('N', $current) != 1) {
        $current = strtotime('next monday', $current);
        if ($current > $lastDayOfMonth) {
            $current = $firstDayOfMonth; // If no Monday in month, start from 1st
        }
    }

    $week = 1;
    while ($current <= $lastDayOfMonth) {
        $weekStart = $current;
        $weekEnd = strtotime('+4 days', $weekStart);
        if ($weekEnd > $lastDayOfMonth) {
            $weekEnd = $lastDayOfMonth;
        }
        $weekDays["WK $week"] = array();
        for ($day = $weekStart; $day <= $weekEnd; $day = strtotime('+1 day', $day)) {
            // Only add if it's a weekday (Mon-Fri)
            if (date('N', $day) >= 1 && date('N', $day) <= 5 && $day >= $firstDayOfMonth && $day <= $lastDayOfMonth) {
                $weekDays["WK $week"][] = $day;
            }
        }
        $current = strtotime('+1 week', $weekStart);
        $week++;
    }
    return $weekDays;
}
function getTimestampsForYear($year)
{
    $timestamps = array();

    for ($month = 1; $month <= 12; $month++) {
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
        $monthName = date('M', strtotime("$year-$month-1"));

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $timestamp = strtotime("$year-$month-$day");
            if (!array_key_exists($monthName, $timestamps)) {
                $timestamps[$monthName] = array();
            }
            $timestamps[$monthName][] = $timestamp;
        }
    }

    return $timestamps;
}

function educator_save_class_icon()
{
    global $wpdb;

    $icon_name = $_POST["icon-name"];
    $class_id = (int)$_POST["class-id"];

    if ($icon_name) {
        $result = update_term_meta($class_id, 'class_profile_img', $icon_name);
        if ($result) {
            echo json_encode(array(
                'status' => 'success',
                'message' => 'User Profile Icon is Changed Successfully!',
            ));
        } else {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Error While Changing Icon!',
            ));
        }
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Error While Changing Icon!',
        ));
    }
    wp_die();
}


function educator_profile_save_class_icon()
{
    global $wpdb;

    $profile_eductor_icon_name = $_POST["profile-eductor-icon-name"];
    $profile_eductor_user_id = (int)$_POST["profile-eductor-user-id"];

    if ($profile_eductor_icon_name) {
        $result = update_user_meta($profile_eductor_user_id, 'educator_class_profile_icon', $profile_eductor_icon_name);
        if ($result) {
            echo json_encode(array(
                'status' => 'success',
                'message' => 'Educator User Profile Icon is Changed Successfully!',
            ));
        } else {
            echo json_encode(array(
                'status' => 'error',
                'message' => 'Error While Changing Icon!',
            ));
        }
    } else {
        echo json_encode(array(
            'status' => 'error',
            'message' => 'Error While Changing Icon!',
        ));
    }
    wp_die();
}

function educator_class_grade_changes()
{
    global $wpdb;

    try {
        $wpdb->query('START TRANSACTION');

        // Debug: Log incoming POST data
        //  error_log(print_r($_POST, true)); 

        $classHasChanges = isset($_POST["classHasChanges"]) ? $_POST["classHasChanges"] : null;
        $gradeHasChanges = isset($_POST["gradeHasChanges"]) ? $_POST["gradeHasChanges"] : null;
        $classroom_id = isset($_POST["classroom_id"]) ? $_POST["classroom_id"] : null;
        $view_class_data = get_term($classroom_id);

        if (!$classroom_id) {
            throw new Exception("Error while updating data: Classroom Id is Invalid");
        }

        update_user_meta(get_current_user_id(), 'last_selected_class_id', $classroom_id);

        if ($classHasChanges) {
            $classroom_name = sanitize_text_field($_POST["classroom_name"]);
            $args = array(
                'name' => $classroom_name,
            );
            wp_update_term($classroom_id, $view_class_data->taxonomy, $args);
        }

        if ($gradeHasChanges) {
            $new_term_name = sanitize_text_field($_POST['gradeName']);
            $child_terms = get_term_children($classroom_id, $view_class_data->taxonomy);

            foreach ($child_terms as $child_term) {
                wp_delete_term($child_term, $view_class_data->taxonomy);
            }

            $new_term_args = array(
                'taxonomy' => $view_class_data->taxonomy,
                'parent'   => $classroom_id,
                'name'     => $new_term_name,
            );

            $new_term = wp_insert_term($new_term_name, $view_class_data->taxonomy, $new_term_args);

            if (is_wp_error($new_term)) {
                throw new Exception("Error while updating data: " . $new_term->get_error_message());
            }

            $educator_all_students = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT user_id FROM " . $wpdb->prefix . "usermeta WHERE meta_key = %s AND meta_value LIKE %s",
                    'classrooms',
                    $wpdb->esc_like($classroom_id)
                ),
                ARRAY_A
            );

            // Debug: Log the students retrieved
            error_log('Educator all students: ' . print_r($educator_all_students, true));

            foreach ($educator_all_students as $student) {
                delete_user_meta($student['user_id'], 'classrooms');
                delete_user_meta($student['user_id'], 'beg_assessment_status');
                delete_user_meta($student['user_id'], 'mid_assessment_status');
                delete_user_meta($student['user_id'], 'end_assessment_status');
            }

            delete_user_meta(get_current_user_id(), 'educator_skipped_to_dash');
            delete_user_meta(get_current_user_id(), 'educator_add_new_student_skipped');
            delete_user_meta(get_current_user_id(), 'my_teaching_plan_courses');
            delete_user_meta(get_current_user_id(), 'beg_assessment_status');
            delete_user_meta(get_current_user_id(), 'mid_assessment_status');
            delete_user_meta(get_current_user_id(), 'end_assessment_status');
            delete_user_meta(get_current_user_id(), 'self_enroll_courses');
            delete_user_meta(get_current_user_id(), 'skipped_add_material');
        }

        $wpdb->query('COMMIT');
        echo json_encode(array(
            'status'  => 'success',
            'message' => 'Data Updated Successfully!',
        ));
    } catch (Exception $e) {
        $wpdb->query('ROLLBACK');

        // Debug: Log the error message
        error_log('Error: ' . $e->getMessage());

        echo json_encode(array(
            'status'  => 'error',
            'message' => "Error while updating data: " . $e->getMessage(),
        ));
    }

    wp_die();
}


function educator_update_password()
{
    try {
        $current_password = sanitize_text_field($_POST["current_password"]);
        $new_password = sanitize_text_field($_POST["new_password"]);
        $user_id = get_current_user_id();

        if (!wp_check_password($current_password, get_user_meta($user_id, 'password_hash', true), $user_id)) {
            throw new Exception("Current password is incorrect.");
        }

        wp_set_password($new_password, $user_id);

        echo json_encode(array(
            'status'  => 'success',
            'message' => 'Password updated successfully!',
        ));
    } catch (Exception $e) {
        echo json_encode(array(
            'status'  => 'error',
            'message' => "Error while Updating Password: " . $e->getMessage(),
        ));
    }
    wp_die();
}

function archieve_student()
{

    $response = array(
        'status' => 'error',
        'message' => '',
        'data' => 0
    );

    try {
        $student_id = $_POST['student_id'];
        $archieve_class_id = $_POST['archieve_class_id'];
        $type_check = sanitize_text_field($_POST['type']);
        $student_archive_status_cls = 'student_archive_status_' . $archieve_class_id;

        if ($type_check == "archived") {
            update_user_meta($student_id, $student_archive_status_cls, 1);
            // Save archive date when archiving student
            update_user_meta($student_id, 'archived_date_' . $archieve_class_id, current_time('mysql'));
            $response['message'] = 'Student archived successfully. Archived students will be automatically deleted after 30 days.';
        } elseif ($type_check == 'unarchieved') {
            update_user_meta($student_id, $student_archive_status_cls, 0);
            // Remove archive date when unarchiving student
            delete_user_meta($student_id, 'archived_date_' . $archieve_class_id);
            $response['message'] = 'Student unarchived successfully Test';
        } else {
            throw new Exception('Invalid request type.');
        }
        $response['status'] = 'success';
    } catch (Exception $e) {
        $response['message'] = 'Error while archiving the student!';
    }

    echo json_encode($response);
    wp_die();
}


function single_rows_delete_educator_student_notification($userid, $stu_dlt_cls_id)
{
    global $wpdb;

    $table = $wpdb->prefix . 'educator_student_notification';

    // Step 1: Get rows where class_id matches AND receiver_ids contains the userid
    $targeted_rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $table WHERE class_id = %d AND receiver_ids LIKE %s",
            $stu_dlt_cls_id,
            '%' . $wpdb->esc_like($userid) . '%'
        )
    );

    $handled_ids = [];

    foreach ($targeted_rows as $row) {
        $receiver_ids = json_decode($row->receiver_ids, true);

        if (isset($receiver_ids[$userid])) {
            unset($receiver_ids[$userid]);

            if (empty($receiver_ids)) {
                // Delete row if receiver_ids becomes empty
                $wpdb->delete($table, ['id' => $row->id]);
            } else {
                // Otherwise update the row
                $wpdb->update(
                    $table,
                    ['receiver_ids' => json_encode($receiver_ids)],
                    ['id' => $row->id]
                );
            }

            $handled_ids[] = $row->id; // Track IDs we already processed
        }
    }

    // Step 2: Delete other rows that match class_id but are NOT the ones already handled
    if (!empty($handled_ids)) {
        // Prepare list for SQL IN clause
        $placeholders = implode(',', array_fill(0, count($handled_ids), '%d'));
        $query = $wpdb->prepare(
            "DELETE FROM $table WHERE class_id = %d AND id NOT IN ($placeholders)",
            array_merge([$stu_dlt_cls_id], $handled_ids)
        );
        $wpdb->query($query);
    } else {
        // No rows updated/deleted, delete all rows with that class_id
        $wpdb->delete($table, ['class_id' => $stu_dlt_cls_id]);
    }

    return true;
}

function custom_learndash_delete_user_data($user_id, $course_id)
{
    global $wpdb;

    // Tables
    $activity_table = $wpdb->prefix . 'learndash_user_activity';
    $activity_meta_table = $wpdb->prefix . 'learndash_user_activity_meta';

    // Start transaction
    $wpdb->query('START TRANSACTION');

    try {
        // Get all activity IDs and related post_ids for this user and course
        $activity_data = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT activity_id, post_id FROM $activity_table WHERE user_id = %d AND course_id = %d",
                $user_id,
                $course_id
            )
        );

        $activity_ids = [];
        $post_ids = [];

        if (!empty($activity_data)) {
            foreach ($activity_data as $row) {
                $activity_ids[] = $row->activity_id;
                $post_ids[] = $row->post_id;
            }

            // Delete activity meta
            $placeholders = implode(',', array_fill(0, count($activity_ids), '%d'));
            $delete_meta = $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM $activity_meta_table WHERE activity_id IN ($placeholders)",
                    ...$activity_ids
                )
            );
            if ($delete_meta === false) throw new Exception('Error deleting activity meta');

            // Delete user activity
            $delete_activities = $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM $activity_table WHERE activity_id IN ($placeholders)",
                    ...$activity_ids
                )
            );
            if ($delete_activities === false) throw new Exception('Error deleting activities');
        }

        // ---------- Clean _sfwd-quizzes ----------
        $quizzes_meta = get_user_meta($user_id, '_sfwd-quizzes', true);
        if (!empty($quizzes_meta) && is_array($quizzes_meta)) {
            foreach ($quizzes_meta as $index => $quiz) {
                if (
                    isset($quiz['course']) && $quiz['course'] == $course_id &&
                    isset($quiz['quiz']) && in_array($quiz['quiz'], $post_ids)
                ) {
                    unset($quizzes_meta[$index]);
                }
            }
            update_user_meta($user_id, '_sfwd-quizzes', array_values($quizzes_meta));
        }

        // ---------- Clean _sfwd-course_progress ----------
        $progress_meta = get_user_meta($user_id, '_sfwd-course_progress', true);
        if (!empty($progress_meta) && isset($progress_meta[$course_id])) {
            $course_progress = $progress_meta[$course_id];

            // Clean lessons and topics
            if (isset($course_progress['lessons']) && is_array($course_progress['lessons'])) {
                foreach ($course_progress['lessons'] as $lesson_id => $completed) {
                    if (in_array($lesson_id, $post_ids)) {
                        unset($progress_meta[$course_id]['lessons'][$lesson_id]);
                    }
                }
            }
            if (isset($course_progress['topics']) && is_array($course_progress['topics'])) {
                foreach ($course_progress['topics'] as $lesson_id => $topics) {
                    foreach ($topics as $topic_id => $completed) {
                        if (in_array($topic_id, $post_ids)) {
                            unset($progress_meta[$course_id]['topics'][$lesson_id][$topic_id]);
                        }
                    }
                    // Clean empty topic groups
                    if (empty($progress_meta[$course_id]['topics'][$lesson_id])) {
                        unset($progress_meta[$course_id]['topics'][$lesson_id]);
                    }
                }
            }

            // Clean course if all progress removed
            if (
                empty($progress_meta[$course_id]['lessons']) &&
                empty($progress_meta[$course_id]['topics'])
            ) {
                unset($progress_meta[$course_id]);
            }

            update_user_meta($user_id, '_sfwd-course_progress', $progress_meta);
        }

        $wpdb->query('COMMIT');
        return true;
    } catch (Exception $e) {
        $wpdb->query('ROLLBACK');
        error_log('Learndash delete error: ' . $e->getMessage());
        return false;
    }
}

function delete_student()
{
    $response = array(
        'status' => 'error',
        'message' => '',
        'data' => 0,
        'deleted_tables' => [],
        'single_rows_delete_educator_notification' => ''
    );

    try {
        $student_delete_id = isset($_POST['student_delete_id']) ? intval($_POST['student_delete_id']) : 0;
        $stu_dlt_cls_id = isset($_POST['stu_dlt_cls_id']) ? intval($_POST['stu_dlt_cls_id']) : 0;
        $type_check = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';

        if ($student_delete_id > 0 && $type_check === 'delete_type') {
            // Yahan direct call karo:
            $result = delete_student_direct($student_delete_id, $stu_dlt_cls_id);

            if ($result) {
                $response['status'] = 'success';
                $response['message'] = 'Student deleted successfully.';
                $response['data'] = $student_delete_id;
            } else {
                $response['message'] = 'Error deleting student.';
            }
        } else {
            $response['message'] = 'Invalid student ID or type.';
        }
    } catch (Exception $e) {
        $response['message'] = 'Error while deleting student: ' . $e->getMessage();
    }

    echo json_encode($response);
    wp_die();
}

function h5pmods_alter_styles(&$styles, $libraries, $embed_type)
{
    $styles[] = (object) array(
        /*
       * Path can be relative to wp-content/uploads/h5p or absolute or set using
       * WordPress functions
       */
        'path' => MATHANDMOVEMENT_DIR_PATH . 'assets/css/h5p-custom.css',
        'version' => '?ver=1.6.11' // Cache buster    
    );
}
add_action('h5p_alter_library_styles', 'h5pmods_alter_styles', 10, 3);

/** GET THE COURSE & THE LESSON MATERIAL FOR THE RESOURCES SCREEN START **/

function filter_and_sort_materials_by_search_query($content, $searchQuery)
{
    // Use DOMDocument to parse and filter the content
    $dom = new DOMDocument;
    @$dom->loadHTML(mb_convert_encoding($content, 'HTML-ENTITIES', 'UTF-8'));

    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query('//p');

    $filtered_nodes = [];

    foreach ($nodes as $node) {
        if (stripos($node->textContent, $searchQuery) !== false) { // Case-insensitive search
            $filtered_nodes[] = $node;
        }
    }

    // Sort nodes by relevance
    usort($filtered_nodes, function ($a, $b) use ($searchQuery) {
        $textA = strtolower($a->textContent);
        $textB = strtolower($b->textContent);
        $searchQueryLower = strtolower($searchQuery);

        // Calculate the position of the search query in the text
        $posA = strpos($textA, $searchQueryLower);
        $posB = strpos($textB, $searchQueryLower);

        // If both positions are equal, sort alphabetically
        if ($posA == $posB) {
            return strcmp($textA, $textB);
        }

        // Sort by position (earlier positions first)
        return $posA - $posB;
    });

    $filtered_content = '';
    foreach ($filtered_nodes as $node) {
        $filtered_content .= $dom->saveHTML($node);
    }

    return $filtered_content;
}

function get_material_downloadable_content()
{
    $courseID = isset($_POST['selectedCourse']) ? intval($_POST['selectedCourse']) : 0;
    $educator_id = isset($_POST['educatorID']) ? intval($_POST['educatorID']) : 0;
    $searchQuery = isset($_POST['searchQuery']) ? sanitize_text_field($_POST['searchQuery']) : '';

    $educator_class = get_user_meta($educator_id, 'educator_classes', true);

    if (!$courseID) {
        wp_die();
    }

    // Initialize output variables
    $output = '';

    // Output course materials
    $course_post = get_post($courseID);
    if ($course_post && in_array($course_post->post_type, learndash_get_post_types(), true)) {
        $course_atts = array('post_id' => $courseID, 'autop' => 'true'); // Set default values for $course_atts
        $course_materials_out = '';

        $course_context = learndash_get_post_type_key($course_post->post_type);
        $course_materials = learndash_get_setting($course_atts['post_id']);

        if (isset($course_materials[$course_context . '_materials_enabled']) && 'on' === $course_materials[$course_context . '_materials_enabled']) {
            if (isset($course_materials[$course_context . '_materials']) && !empty($course_materials[$course_context . '_materials'])) {
                $course_materials_out = wp_specialchars_decode(strval($course_materials[$course_context . '_materials']), ENT_QUOTES);

                if ('true' === $course_atts['autop']) {
                    $course_materials_out = wpautop($course_materials_out);
                }
            }
        }

        if (!empty($course_materials_out)) {
            $output .= $course_materials_out;
        }
    }

    // Output lesson materials
    $lessons = learndash_get_course_lessons_list($courseID);

    foreach ($lessons as $key => $lesson) {
        $post = get_post($lesson['id']);

        if (!$post) {
            wp_die();
        }

        if (in_array($post->post_type, learndash_get_post_types(), true)) {
            $atts = array('post_id' => $lesson['id'], 'autop' => 'true'); // Set default values for $atts
            $materials_out = '';

            $context = learndash_get_post_type_key($post->post_type);
            $materials = learndash_get_setting($atts['post_id']);

            if (isset($materials[$context . '_materials_enabled']) && 'on' === $materials[$context . '_materials_enabled']) {
                if (isset($materials[$context . '_materials']) && !empty($materials[$context . '_materials'])) {
                    $materials_out = wp_specialchars_decode(strval($materials[$context . '_materials']), ENT_QUOTES);

                    if ('true' === $atts['autop']) {
                        $materials_out = wpautop($materials_out);
                    }
                }
            }

            if (!empty($materials_out)) {
                $output .= $materials_out;
            }
        }
    }

    // Filter materials based on the search query
    if (!empty($searchQuery)) {
        $output = filter_and_sort_materials_by_search_query($output, $searchQuery);
    }

    // echo $output;

    // Initialize the HTML content
    $html_content = '';

    // Extract <p> elements for titles and <a> elements for links
    preg_match_all('/<p>(.*?)<\/p>/s', $output, $matches, PREG_SET_ORDER);
    foreach ($matches as $match) {
        // Extract the text before the <a> tag
        preg_match('/^(.*?)(<a\s[^>]*?>.*?<\/a>)/is', $match[1], $text_and_link);

        if (!empty($text_and_link)) {
            // Extract title and link
            $title = strip_tags($text_and_link[1]);

            // Extract <a> elements within this <p> and get their href attribute
            preg_match_all('/<a\s[^>]*?href=[\'"](.+?)[\'"][^>]*?>/i', $text_and_link[2], $link_matches);
            foreach ($link_matches[1] as $href) {
                // Append each link to the HTML content
                $html_content .= '<div class="downloadables_table_inner">
                                    <div class="downloadables_table_img">
                                        <img src="https://funmathcamp.com/wp-content/themes/hello-theme-child-master/funmath-portal/assets/classroomIcons/classroomIcon%2008.jpg" alt="">
                                    </div>
                                    <div class="downloadables_table_content">
                                        <h2>' . $title . '</h2>
                                        <p>Description goes here. Description goes here</p>
                                        <div class="downloadables_table_content_inner">
                                            <div class="downloadables_table_data">
                                                <span>Mat:</span><span class="enter_data_here"><' . get_the_title($courseID) . '></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="downloadables_table_download_btn">
                                        <a href="' . $href . '"><button>Download</button></a>
                                    </div>
                                </div>';
            }
        }
    }

    // Output the collected materials
    if (!empty($html_content)) {
        echo $html_content;
    } else {
        echo '<p style="margin-top:15px;">No matching results found.</p>';
    }

    wp_die();
}


/** GET THE COURSE & THE LESSON MATERIAL FOR THE RESOURCES SCREEN END **/
function get_question_attempted_status($selected_content_id, $selected_assessment_type, $user_id, $class_id)
{

    global $wpdb;

    $response = array(
        'status' => 'error',
        'message' => '',
        'data' => 0
    );

    try {
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}funmath_questions_results 
                WHERE content_id = %d AND user_id = %d AND class_id = %d AND question_assessment_type = %s",
                $selected_content_id,
                $user_id,
                $class_id,
                $selected_assessment_type
            )
        );

        // echo "<pre>"; print_r($results); echo "</pre>"; die('test');

        $contentData = get_h5p_content_data_by_id($selected_content_id);


        if ($contentData) {

            $imagePath = null;
            array_walk_recursive($contentData, function ($value, $key) use (&$imagePath) {

                if ($key == 'path') {
                    $imagePath = $value;
                }
            });

            // Construct full URL
            $image_url = content_url('uploads/h5p/content/' . $selected_content_id . '/' . $imagePath);
        }


        if (empty($results)) {
            $data = do_shortcode("[h5p id=\"$selected_content_id\"]");

            $response['status'] = 'success';
            $response['data'] = $data;
            $response['image'] = $image_url;
        } else {
            $data = "<h6 class='alert-danger'><i class='fa fa-info' aria-hidden='true'></i>
            You have already submitted this question.</h6><br>";

            $response['data'] = $data;
            //  $response['image'] = $image_url; // You can still return the image even if already submitted
        }
    } catch (Exception $e) {
        $response['message'] = 'Error: ' . $e->getMessage();
    }

    return $response;
}

function get_h5p_content_data_by_id($content_id)
{
    global $wpdb;

    // Get the filtered content JSON
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT filtered FROM {$wpdb->prefix}h5p_contents WHERE id = %d",
        $content_id
    ));

    if ($row) {
        $contentData = json_decode($row->filtered, true);
        return $contentData;
    }

    return false;
}
function get_assessment_comparison_data_progress_report()
{
    $studentKeysArray = explode(',', $_POST['students']);
    $status = 'error';
    $resultArray = array();

    if (isset($_POST['students']) && !empty($_POST['students'])) {
        if (isset($_POST['assessment_grade']) && !empty($_POST['assessment_grade'])) {
            $student_grade = $_POST['assessment_grade'];
            $content_ids = single_student_get_content_ids_by_assessment('beg-mid-end', '', $student_grade);

            if ($content_ids) {
                $beg_assessment_student_data = getYearlyAssessmentData('beg', $studentKeysArray, $content_ids);
                $mid_assessment_student_data = getYearlyAssessmentData('mid', $studentKeysArray, $content_ids);
                $end_assessment_student_data = getYearlyAssessmentData('end', $studentKeysArray, $content_ids);

                if (!in_array('waiting for students submission', [$beg_assessment_student_data, $mid_assessment_student_data, $end_assessment_student_data])) {
                    $get_student_names = array();
                    $filtered_data = array_intersect_key($beg_assessment_student_data, $mid_assessment_student_data, $end_assessment_student_data);

                    $final_beg = array();
                    $final_mid = array();
                    $final_end = array();

                    foreach ($filtered_data as $student_id => $score) {
                        $user = get_userdata($student_id);
                        if ($user) {
                            $get_student_names[] = $user->display_name;
                            $final_beg[] = $beg_assessment_student_data[$student_id];
                            $final_mid[] = $mid_assessment_student_data[$student_id];
                            $final_end[] = $end_assessment_student_data[$student_id];
                        }
                    }

                    $resultArray = array(
                        'students' => $get_student_names,
                        'beg_assessment_student_data' => $final_beg,
                        'mid_assessment_student_data' => $final_mid,
                        'end_assessment_student_data' => $final_end,
                        'assessmentType' => 'beg-mid-end'
                    );

                    $status = 'success';
                }
            }
        } elseif (isset($_POST['student_courses']) && !empty($_POST['student_courses'])) {
            $course_id = $_POST['student_courses'];
            $content_ids = single_student_get_content_ids_by_assessment('pre-post', $course_id, '');

            if (!empty($content_ids)) {
                $pre_assessment_student_data = getYearlyAssessmentData('pre_assessment', $studentKeysArray, $content_ids);
                $post_assessment_student_data = getYearlyAssessmentData('post_assessment', $studentKeysArray, $content_ids);

                if (!in_array('waiting for students submission', [$pre_assessment_student_data, $post_assessment_student_data])) {
                    $filtered_students = array_intersect_key($pre_assessment_student_data, $post_assessment_student_data);

                    if (!empty($filtered_students)) {
                        $get_student_names = array();
                        $filtered_pre_data = array();
                        $filtered_post_data = array();

                        foreach ($filtered_students as $student_id => $pre_score) {
                            $user = get_userdata($student_id);
                            if ($user) {
                                $get_student_names[] = $user->display_name;
                                $filtered_pre_data[] = $pre_score;
                                $filtered_post_data[] = $post_assessment_student_data[$student_id];
                            }
                        }

                        $resultArray = array(
                            'students' => $get_student_names,
                            'pre_assessment_student_data' => $filtered_pre_data,
                            'post_assessment_student_data' => $filtered_post_data,
                            'assessmentType' => 'pre-post'
                        );

                        $status = 'success';
                    }
                }
            }
        }
    } else {
        echo "Error: No students data received.";
    }

    echo json_encode(array(
        'status' => $status,
        'message' => '',
        'data' => $resultArray
    ));

    wp_die();
}

function getYearlyAssessmentData($assessmentType, $studentKeysArray, $content_ids)
{
    $assessment_student_data = array();
    $filtered_students = array();

    if ($assessmentType != "pre_assessment" && $assessmentType != "post_assessment") {
        $educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
        $get_assesment_type = $assessmentType . '_assessment_status_' . $educator_last_selected_class_id;
        $assessment_status = get_user_meta(get_current_user_id(), $get_assesment_type, true);

        if ($assessment_status !== false) {
            $has_any_student_started = false;
            foreach ($studentKeysArray as $student) {
                $status_check = single_student_check_assessments_status($content_ids, $assessmentType . '_year', $student);
                if (!empty($status_check) && isset($status_check['status']) && $status_check['status'] != 'not_started') {
                    $has_any_student_started = true;
                    $filtered_students[] = $student;
                }
            }
            if (!$has_any_student_started) {
                return 'waiting for students submission';
            }
            foreach ($filtered_students as $student) {
                $status_check = single_student_check_assessments_status($content_ids, $assessmentType . '_year', $student);
                $score_percentage = !empty($status_check['total_score_percentage']) ? $status_check['total_score_percentage'] : 0;
                $assessment_student_data[$student] = $score_percentage;
            }
        } else {
            return 'waiting for students submission';
        }
    } else {
        // Pre or post assessments
        foreach ($studentKeysArray as $student) {
            $pre_status = single_student_check_assessments_status($content_ids, 'pre_assessment', $student);
            $post_status = single_student_check_assessments_status($content_ids, 'post_assessment', $student);
            $course_status = isset($_POST['student_courses']) ? single_student_get_course_progress($_POST['student_courses'], $student) : array('status' => 'not_started');

            if (
                ($pre_status['status'] != 'not_started') ||
                ($post_status['status'] != 'not_started') ||
                ($course_status['status'] != 'not_started')
            ) {
                $status_check = single_student_check_assessments_status($content_ids, $assessmentType, $student);
                if ($status_check['status'] == 'completed') {
                    $score_percentage = $status_check['total_score_percentage'];
                    $assessment_student_data[$student] = $score_percentage;
                }
            }
        }
        if (empty($assessment_student_data)) {
            return 'waiting for students submission';
        }
    }

    return $assessment_student_data;
}


function skip_add_material()
{

    global $wpdb;
    $educator_id = get_current_user_id();
    $result = update_user_meta($educator_id, "skipped_add_material", 1);

    if ($result) {
        echo json_encode(array('status' => true, 'data' => $result));
    } else {
        echo json_encode(array('status' => false, 'data' => $result));
    }

    wp_die();
}

function educator_move_to_dashboard()
{
    global $wpdb;

    $educator_id = get_current_user_id();

    $skipped_to_dash = false;
    $skipped_material = false;
    $skipped_students = false;

    try {
        $wpdb->query('START TRANSACTION');

        $skipped_to_dash = update_user_meta($educator_id, "educator_skipped_to_dash", 1);

        $skipped_students = update_user_meta($educator_id, "educator_add_new_student_skipped", 1);

        $skipped_material = update_user_meta($educator_id, "skipped_add_material", 1);

        $wpdb->query('COMMIT');

        echo json_encode(array('status' => true, 'data' => 'All updates were successful'));
    } catch (Exception $e) {
        $wpdb->query('ROLLBACK');
        if ($skipped_to_dash) {
            delete_user_meta($educator_id, "educator_skipped_to_dash");
        }
        if ($skipped_students) {
            delete_user_meta($educator_id, "educator_add_new_student_skipped");
        }
        if ($skipped_material) {
            delete_user_meta($educator_id, "skipped_add_material");
        }

        echo json_encode(array('status' => false, 'data' => $e->getMessage()));
    }

    wp_die();
}

function skip_add_students()
{

    global $wpdb;
    $educator_id = get_current_user_id();
    $result = update_user_meta($educator_id, "educator_add_new_student_skipped", 1);
    $result_dash_skipped = update_user_meta($educator_id, "educator_skipped_to_dash", 1);

    if ($result && $result_dash_skipped) {
        echo json_encode(array('status' => true, 'data' => $result));
    } else {
        echo json_encode(array('status' => false, 'data' => $result));
    }

    wp_die();
}

function clicked_on_take_me_to_my_dashboard_function()
{
    $user_id = get_current_user_id();

    if ($user_id) {
        update_user_meta($user_id, 'educator_data_saved_moved_dashboard', '1');
        echo json_encode(array(
            'status' => "success",
            'message' => 'Value saved in DB',
        ));
    } else {
        echo json_encode(array(
            'status' => "error",
            'message' => "User ID not found",
        ));
    }
    wp_die();
}

function delete_educator_student()
{
    $student_ID = $_POST['student'];
    $status = 'error';

    if (wp_delete_user($student_ID)) {
        $status = 'success';
    }

    echo json_encode(array(
        'status' => $status,
        'message' => "",
    ));

    wp_die();
}

function ajax_processing_form_data()
{

    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['file']['tmp_name'];
        $csvData = file_get_contents($file);
        $destination = wp_upload_dir()['path'] . '/' . $_FILES['file']['name'];
        move_uploaded_file($file, $destination);
        echo json_encode(['success' => true, 'message' => 'File uploaded successfully', 'csvData' => $csvData]);
    } else {
        echo json_encode(['success' => false, 'message' => 'File upload failed']);
    }

    exit;
}


function register_users_ajax()
{
    if (!is_user_logged_in()) {
        wp_send_json_error('Unauthorized', 403);
    }

    $users_data = json_decode(stripslashes($_POST['users_data']), true);

    $registered_users = [];
    $existing_users = [];

    $full_dir = MATHANDMOVEMENT_LEARNMASTER_PATH . 'assets/studentIcons/';
    $files = scandir($full_dir);
    $count = count($files);



    $duplicate_usernames = []; // Track renamed usernames

    foreach ($users_data as $user_data) {
        $original_username = $user_data['user_login'];
        $username = $original_username;

        // Generate a unique username if duplicate exists
        // while (username_exists($username)) {
        //     $username = $original_username . wp_generate_password(4, false);
        // }

        $counter = 1;

        // Generate a unique username if duplicate exists
        while (username_exists($username)) {
            $username = $original_username . $counter;
            $counter++;
        }

        // If username changed, track it
        if ($username !== $original_username) {
            $duplicate_usernames[] = [
                'original' => $original_username,
                'new' => $username
            ];
        }

        // Update user data
        $user_data['user_login'] = $username;
        $user_data['user_nicename'] = $username;
        $user_data['display_name'] = $user_data['first_name'] . ' ' . $user_data['last_name'];

        $user_id = wp_insert_user($user_data);

        if (!is_wp_error($user_id)) {
            if ($count > 2) {
                $index = rand(2, ($count - 1));
                $filename = $files[$index];
            }



            $current_id = get_current_user_id();

            $educator_class_id = get_user_meta($current_id, 'last_selected_class_id', true);
            $get_courses_id = get_multiples_classes_teaching_plan_courses($current_id, $educator_class_id);
            $auto_enroll_user = '';

            // Check if course IDs are available
            if ($get_courses_id) {
                // Check if it is a comma-separated string (multiple IDs) or a single ID
                if (strpos($get_courses_id, ',') !== false) {
                    // Multiple course IDs are separated by commas
                    $course_ids = explode(',', $get_courses_id);

                    // Loop through each course ID and update access
                    foreach ($course_ids as $course_id) {
                        $course_id = trim($course_id); // Trim any extra spaces
                        $auto_enroll_user = ld_update_course_access($user_id, $course_id);
                    }
                } else {
                    // Single course ID, directly process it
                    $course_id = trim($get_courses_id); // Trim any extra spaces
                    $auto_enroll_user = ld_update_course_access($user_id, $course_id);
                }
            }

            //$educator_class_id = get_user_meta($current_id, 'educator_classes', true);

            $student_archive_status_cls = 'student_archive_status_' . $educator_class_id;

            update_user_meta($user_id, 'educator_id', $current_id);
            update_user_meta($user_id, $student_archive_status_cls, 0);
            update_user_meta($user_id, 'classrooms', $educator_class_id);
            update_user_meta($user_id, 'multiples_classrooms', $educator_class_id);
            update_user_meta($user_id, 'student_profile_img', $filename);

            $registered_users[] = $user_id;
        }
    }

    update_user_meta(get_current_user_id(), 'educator_skipped_to_dash', 1);

    if (!empty($registered_users)) {
        wp_send_json_success([
            'registered_users' => $registered_users,
            'renamed_users' => $duplicate_usernames,
            'auto_enroll_user' => $auto_enroll_user
        ]);
    } else {
        wp_send_json_error('Failed to register users');
    }


    // foreach ($users_data as $user_data) {

    //     $user = get_user_by('login', $user_data['user_login']);
    //     // Check if the username already exists
    //     if (username_exists($user_data['user_login'])) {
    //         $existing_users[] = [
    //             'username' => $user->user_login,
    //             'first_name' => $user_data['first_name'],
    //             'last_name' => $user_data['last_name']
    //         ];
    //         continue; // Skip this user
    //     }

    //     $user_id = wp_insert_user($user_data);

    //     if (!is_wp_error($user_id)) {

    //         if ($count > 2) {
    //             $index = rand(2, ($count - 1));
    //             $filename = $files[$index];
    //         }

    //         $current_id = get_current_user_id();
    //         $educator_class_id = get_user_meta($current_id,'educator_classes',true);

    //         update_user_meta($user_id, 'educator_id', $current_id);
    //         update_user_meta($user_id, 'student_archive_status', 0);
    //         update_user_meta($user_id, 'classrooms', $educator_class_id);
    //         update_user_meta($user_id, 'student_profile_img', $filename);

    //         if (!is_wp_error($user_id)) {
    //             $registered_users[] = $user_id;
    //         }
    //     }
    // }

    // update_user_meta(get_current_user_id(),'educator_skipped_to_dash',1);

    // if (!empty($registered_users)) {
    //     wp_send_json_success(['registered_users' => $registered_users, 'existing_users' => $existing_users]);
    // } else {
    //     wp_send_json_error('Failed to register users');
    // }

}

function educator_leave_feedback()
{
    global $wpdb;

    try {
        $fields = [
            'student_id' => isset($_POST['student_id']) ? intval($_POST['student_id']) : null,
            'assessment_id' => isset($_POST['assessment_id']) ? intval($_POST['assessment_id']) : null,
            'assessment_type' => isset($_POST['assessment_type']) ? sanitize_text_field($_POST['assessment_type']) : null,
            'assessment_result_type' => isset($_POST['assessment_result_type']) ? sanitize_text_field($_POST['assessment_result_type']) : null,
            'educator_feedback' => isset($_POST['educator_feedback']) ? wp_kses_post($_POST['educator_feedback']) : null,
            'course_id' => isset($_POST['courseId']) ? intval($_POST['courseId']) : null,
            'class_id' => isset($_POST['classId']) ? intval($_POST['classId']) : null,
            'quiz_post_id' => isset($_POST['quizId']) ? intval($_POST['quizId']) : null,
            'question_post_id' => isset($_POST['questionId']) ? intval($_POST['questionId']) : null,
            'seen' => 1
        ];

        $fields = array_filter($fields, function ($value) {
            return !is_null($value);
        });

        $educator_id = get_current_user_id();
        $get_first_name = get_user_meta($educator_id, 'first_name', true);
        $get_last_name = get_user_meta($educator_id, 'last_name', true);
        $get_educator_salutation = get_user_meta($educator_id, 'educator_salutation', true);
        $get_fullname = esc_html($get_first_name) . ' ' . esc_html($get_last_name);


        if (!$educator_id || !isset($fields['student_id']) || !isset($fields['assessment_type']) || !isset($fields['educator_feedback'])) {
            throw new Exception('Missing required parameters.');
        }

        $table_name = $wpdb->prefix . 'students_assessments_feedback';

        $where = [
            'educator_id' => $educator_id,
            'student_id' => $fields['student_id'],
            'assessment_type' => $fields['assessment_type'],
            'assessment_result_type' => $fields['assessment_result_type']
        ];

        foreach (['assessment_id', 'course_id', 'quiz_post_id', 'question_post_id'] as $key) {
            if (isset($fields[$key])) {
                $where[$key] = $fields[$key];
            }
        }


        $where_format = array_fill(0, count($where), '%d');
        $where_format[array_search('assessment_type', array_keys($where))] = '%s';

        $existing_record = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE " . implode(" AND ", array_map(function ($key) {
                return "$key = %s";
            }, array_keys($where))),
            array_values($where)
        ));

        //  $lesson_id = learndash_get_lesson_id( $fields['quiz_post_id'], $fields['course_id'] );
        // $lesson_name = get_the_title($lesson_id);
        // print_r($lesson_name);

        // Determine the text to show based on assessment type
        $feedback_text = '';
        if ($fields['assessment_type'] === 'course') {
            //$quiz_post_title = get_field('concept_title',$fields['quiz_post_id']); 
            $feedback_text = $get_educator_salutation . ' ' . $get_last_name . ' left feedback on your practice problems!';
        } elseif ($fields['assessment_type'] === 'mat-pre-post') {
            $feedback_text = $get_educator_salutation . ' ' . $get_last_name . ' left feedback on the course assessment.';
        } elseif ($fields['assessment_type'] === 'assessment' && ($fields['assessment_result_type'] === 'beg_year' || $fields['assessment_result_type'] === 'mid_year' || $fields['assessment_result_type'] === 'end_year')) {
            $feedback_text = $get_educator_salutation . ' ' . $get_last_name . ' left feedback on your grade level assessment.';
        }
        $notification_feedback_response = store_notification_message($feedback_text, 'educator', 'student', null, $fields['assessment_type'], $fields['assessment_result_type'], $fields['assessment_id'], $fields['class_id'], $fields['course_id'], $fields['quiz_post_id'], $fields['question_post_id'], $fields['student_id']);

        if (!$notification_feedback_response) {
            throw new Exception('Failed to store notification message.');
        }


        if ($existing_record) {
            $fields['created_at'] = current_time('mysql');
            $wpdb->update(
                $table_name,
                [
                    'educator_feedback' => $fields['educator_feedback'],
                    'seen' => 1,
                    'created_at' => $fields['created_at']
                ],
                ['id' => $existing_record->id]
            );
            wp_send_json_success('Feedback updated successfully.');
        } else {
            $fields['educator_id'] = $educator_id;
            $fields['created_at'] = current_time('mysql');

            $inserted = $wpdb->insert($table_name, $fields);

            if ($inserted === false) {
                throw new Exception('Failed to save data.');
            }

            wp_send_json_success('Data saved successfully.');
        }
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    } finally {
        wp_die();
    }
}



function handle_learndash_course_created($post_id, $post, $update)
{
    // Skip if it's an autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    // Check if it's a LearnDash course (sfwd-courses)
    if ($post->post_type !== 'sfwd-courses') return;

    // Handle logic for updating course
    if ($update) {
        // Get the custom grade level of the current course
        $custom_course_grade_level = get_post_meta($post_id, 'custom_course_grade_level', true);

        // Query to find courses with the same grade level
        $args = array(
            'post_type' => 'sfwd-courses',
            'posts_per_page' => -1,
            'tax_query' => array(
                array(
                    'taxonomy' => 'ld_course_category',
                    'field' => 'slug',
                    'terms' => 'teacher_course'
                ),
            ),
            'meta_query' => array(
                array(
                    'key' => 'custom_course_grade_level',
                    'value' => $custom_course_grade_level,
                    'compare' => '=',
                ),
            ),
            'orderby' => 'date', // Order by date (latest first)
            'order' => 'DESC', // Get the most recent course
        );

        // Execute the query to get related courses
        $all_courses = new WP_Query($args);

        if ($all_courses->have_posts()) {
            while ($all_courses->have_posts()) {
                $all_courses->the_post();

                $latest_course_id = get_the_ID();
                $course_creator_id = get_post_field('post_author', $post_id);

                // Get mat_name of the current course and the latest course
                $latest_mat_name = get_field('mat_name', $latest_course_id);
                $mat_name = get_field('mat_name', $post_id);

                // Get duplicate_course_for_teacher for the latest course
                $get_duplicate_course_for_teacher = get_field('duplicate_course_for_teacher', $latest_course_id);

                // Log the mat_name for debugging
                // error_log('Current Course mat name: ' . $mat_name);

                // Check if the mat_name of the current course is the same as the latest
                if ($mat_name === $latest_mat_name && $get_duplicate_course_for_teacher) {
                    // Handle the notification logic
                    send_notification_for_educators($course_creator_id, $custom_course_grade_level, $latest_course_id);
                }
            }
        }
    }
}

function send_notification_for_educators($course_creator_id, $custom_course_grade_level, $latest_course_id)
{
    // Check if notification has already been sent
    $last_notification_sent = get_post_meta($latest_course_id, '_last_course_notification_sent', true);

    if (empty($last_notification_sent)) {
        // Get the list of educators
        $educators = [];
        $user_query = new WP_User_Query([
            'role' => 'educator',
            'orderby' => 'user_login',
            'order' => 'ASC',
        ]);
        if (!empty($user_query->results)) {
            foreach ($user_query->results as $user) {
                $educator_classes = get_user_meta($user->ID, 'educator_classes', true);
                if (!$educator_classes) continue;
                $class_ids = array_filter(array_map('trim', explode(',', $educator_classes)));
                foreach ($class_ids as $class_id) {
                    $class_grade = get_class_grade($class_id);
                    if ($class_grade && strtolower($class_grade) === strtolower($custom_course_grade_level)) {
                        $educators[] = [
                            'educator_id' => $user->ID,
                            'class_id' => $class_id
                        ];
                    }
                }
            }
        }

        if (!empty($educators)) {
            // Create the notification message
            $admin_notification_message = 'New course added for your grade level!';

            global $wpdb;
            $table_name = $wpdb->prefix . 'educator_student_notification';

            foreach ($educators as $educator) {
                $data = array(
                    'message' => $admin_notification_message,
                    'sender_type' => 'admin',
                    'receiver_type' => 'educator',
                    'sender_id' => $course_creator_id,
                    'receiver_ids' => json_encode([$educator['educator_id'] => 1]),
                    'notification_type' => 'new_material_added_by_admin',
                    'notification_result_type' => null,
                    'notification_content_id' => null,
                    'class_id' => $educator['class_id'], // yahan class_id aa jayegi
                    'course_id' => null,
                    'quiz_post_id' => null,
                    'question_post_id' => null,
                    'created_at' => date("Y-m-d H:i:s")
                );
                $wpdb->insert($table_name, $data);
            }

            if ($wpdb->insert_id) {
                // Save the meta value to indicate the notification was sent
                update_post_meta($latest_course_id, '_last_course_notification_sent', 'yes');
                // error_log('Notification saved for Course ID: ' . $latest_course_id);
            } else {
                //error_log('Failed to save notification for Course ID: ' . $latest_course_id);
            }
        }
    } else {
        error_log('Notification already sent for this course');
    }
}


function get_user_h5p_result_response()
{
    $content_id = $_POST['contentId'];
    $response = $_POST['response'];
    $course_id = $_POST['courseId'];
    $user_id = get_current_user_id();
    $student_class_id = get_user_meta($user_id, 'multiples_classrooms', true);
    global $wpdb, $wp_session;

    if (is_user_logged_in()) {

        $user_role = get_user_by('ID', $user_id)->roles[0];

        if ($user_role == 'student') {

            $assessment_type = $_SESSION['assessment-type'];

            $table_name = $wpdb->prefix . 'questions_results_response';

            $wpdb->insert(
                $table_name,
                array(
                    'user_id' => $user_id,
                    'class_id' => $student_class_id,
                    'content_id' => $content_id,
                    'course_id' => $course_id,
                    'question_assessment_type' => $assessment_type,
                    'response' => $response,
                ),
                array(
                    '%d',
                    '%d',
                    '%d',
                    '%d',
                    '%s',
                    '%s',
                )
            );

            echo json_encode(array(
                'status' => 'success',
                'message' => '',
            ));
            wp_die();
        }
    }
}

function render_add_classroom_modal($current_user_id, $selected_class_grades)
{
    global $wpdb;

    // Get grade options
    $grades = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}grades_shown");
    $school_id = get_user_meta($current_user_id, "educator_school", true);
    ob_start(); ?>


    <form id="class_add_form" action="#" method="post" enctype="multipart/form-data">
        <div class="classroom_image_main_class">
            <div>
                <a href="javascript:void(0)" class="open_single_class_modal" data-toggle="modal" data-target="new_class_room">
                    <span class="add_classroom_icon fa fa-plus"></span>
                    <div class="classroom_name_class">New Class</div>
                </a>
            </div>
        </div>

        <div class="modal fade" id="new_class_room" tabindex="-1" aria-labelledby="new_class_roomLabel" aria-modal="true" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title"><strong>Add Class</strong></h4>
                        <button type="button" id="classroomClose" class="btn-close classroom_modal_close_btn" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="create_classroom">
                            <div class="create_classroom_form" method="post">
                                <div class="single_tab_content">

                                    <div class="classroom_data classroom_data_edu single_class_edited">
                                        <label class="classroom_name_label">Classroom Name</label>
                                        <input type="text" name="class_name" id="class_name_edu">
                                    </div>

                                    <div class="classroom_data classroom_data_edu single_grade_edited">
                                        <label class="grade_select_label" style="width: 23%">Grade</label>
                                        <!-- <select name="select_grade_edu" id="select_grade_edu">
                                                <option disabled selected="selected" value="">Grade</option>
                                                <?php
                                                // foreach ($grades as $row) {
                                                //     $grade_name = strtolower(trim($row->grade_name));
                                                //     $is_disabled = in_array($grade_name, array_map('strtolower', array_map('trim', $selected_class_grades)));
                                                //     $disabled_attr = $is_disabled ? 'disabled' : '';
                                                //     $class_attr = $is_disabled ? 'class="disabled-option"' : '';

                                                //     echo '<option value="' . esc_attr($row->id) . '" ' . $disabled_attr . ' ' . $class_attr . '>' . ucwords(esc_html($row->grade_name)) . '</option>';
                                                // } 
                                                ?>

                                            </select> -->

                                        <select name="select_grade_edu" id="select_grade_edu">
                                            <option disabled selected="selected" value="">Grade</option>
                                            <?php foreach ($grades as $row) {
                                                echo '<option value="' . esc_attr($row->id) . '">' . ucwords(esc_html($row->grade_name)) . '</option>';
                                            } ?>
                                        </select>
                                        <input type="hidden" id="school_id_edu" value="<?php echo esc_attr($school_id); ?>">
                                    </div>
                                    <button type="button" class="create_class_btn_educator">CREATE CLASS</button>
                                    <span id="class_succeess_msg"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <?php
    return ob_get_clean();
}


function save_selected_educator_video_resource()
{
    $educator_id = $_POST['educatorID'];
    $video_embedded_url = $_POST['embedUrl'];
    $image_embedded_url = $_POST['imageUrl'];


    if ($video_embedded_url) {
        update_user_meta($educator_id, 'selected_resourse_video', $video_embedded_url);
        update_user_meta($educator_id, 'selected_resourse_image', $image_embedded_url);


        echo json_encode(array(
            'status' => 'success',
            'message' => 'video saved successfully',
        ));
    }

    wp_die();
}

function save_selected_student_movement_video()
{
    $student_id = $_POST['studentID'];
    $video_movmement_url = $_POST['videoUrl'];

    if ($video_movmement_url) {
        update_user_meta($student_id, 'selected_movement_video', $video_movmement_url);

        echo json_encode(array(
            'status' => 'success',
            'message' => 'student movement video saved successfully',
        ));
    }

    wp_die();
}

function send_source_video_to_students()
{
    global $wpdb;

    $educator_id = intval($_POST['educatorID']);
    $class_id = intval($_POST['selectedClassID']);
    $video_url = esc_url_raw($_POST['videosrc']);
    $image_url = esc_url_raw($_POST['get_share_image_url']);

    $educator_all_students = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT user_id 
             FROM {$wpdb->prefix}usermeta
             WHERE meta_key = %s 
             AND meta_value LIKE %s",
            'classrooms',
            '%' . $wpdb->esc_like($class_id) . '%'
        )
    );

    $student_ids = array_map(function ($item) {
        return $item->user_id;
    }, $educator_all_students);

    $new_sent = 0;
    $already_sent = 0;

    foreach ($student_ids as $student_id) {
        $get_resource_video_class = 'resource_video_' . $class_id;
        $existing_resources = get_user_meta($student_id, $get_resource_video_class, true);

        if (!is_array($existing_resources)) {
            $existing_resources = [];
        }

        $already_exists = false;
        foreach ($existing_resources as $resource) {
            if (isset($resource['video_url']) && $resource['video_url'] === $video_url) {
                $already_exists = true;
                break;
            }
        }

        if (!$already_exists) {
            array_unshift($existing_resources, [
                'video_url' => $video_url,
                'image_url' => $image_url,
            ]);

            update_user_meta($student_id, $get_resource_video_class, $existing_resources);
            $new_sent++;
        } else {
            $already_sent++;
        }
    }

    // Only update educator's resource if new video was sent
    if ($new_sent > 0) {
        $all_resource_videos_class = 'all_resource_videos_' . $class_id;
        update_user_meta($educator_id, $all_resource_videos_class, $existing_resources);

        // Send notification ONLY IF video was newly sent
        store_notification_message(
            'New movement has been added!',
            'educator',
            'student',
            null,
            'new_movement_assigned',
            null,
            null,
            $class_id,
            null,
            null,
            null,
            null
        );
    }

    if ($already_sent && $new_sent === 0) {
        echo json_encode([
            'success' => "This video has already been sent to the students."
        ]);
    } else {
        echo json_encode([
            'success' => "Video sent to students!"
        ]);
    }

    wp_die();
}

function updateFeedbackSeencolumn()
{
    global $wpdb;

    try {
        $table_name = $wpdb->prefix . 'students_assessments_feedback';
        $id = isset($_POST['id']) ? intval($_POST['id']) : null;
        if (!$id) {
            throw new Exception('Missing required parameters.');
        }
        $wpdb->update($table_name, ['seen' => 0], ['id' => $id]);
        wp_send_json_success('Data saved successfully.');
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    } finally {
        wp_die();
    }
}
function fun_m_shorten_text($text, $word_limit = 20)
{
    $words = explode(' ', $text);
    if (count($words) > $word_limit) {
        return implode(' ', array_slice($words, 0, $word_limit)) . '...';
    } else {
        return $text;
    }
}


function get_all_notifications($sender_type, $receiver_type)
{
    global $wpdb;

    $receiver_type = sanitize_text_field($receiver_type);

    if (!is_array($sender_type)) {
        $sender_type = array($sender_type);
    }
    $sender_type = array_map('sanitize_text_field', $sender_type);

    $receiver_id = get_current_user_id();
    if (empty($receiver_id)) {
        return [];
    }

    $placeholders_sender = implode(',', array_fill(0, count($sender_type), '%s'));

    // Correct JSON path: wrap receiver_id in double quotes
    $json_path = '$."' . $receiver_id . '"';

    $query = $wpdb->prepare(
        "SELECT *
        FROM {$wpdb->prefix}educator_student_notification 
        WHERE sender_type IN ($placeholders_sender) 
        AND receiver_type = %s
        AND JSON_UNQUOTE(JSON_EXTRACT(receiver_ids, %s)) = '1'",
        array_merge($sender_type, [$receiver_type], [$json_path])
    );

    $get_notification_data = $wpdb->get_results($query);

    return $get_notification_data;
}

function notification_set_seen()
{
    global $wpdb;
    //print_r($_POST);
    // die('test');
    try {
        $table_name = $wpdb->prefix . 'educator_student_notification';
        $current_user_id = get_current_user_id();
        $id = isset($_POST['id']) ? intval($_POST['id']) : null;
        if (!$id) {
            throw new Exception('Missing required parameters.');
        }

        $query = $wpdb->prepare(
            "SELECT receiver_ids FROM $table_name WHERE id = %d",
            $id
        );

        $get_receiver_ids = $wpdb->get_results($query);

        if (empty($get_receiver_ids)) {
            throw new Exception('Notification not found.');
        }

        $ids = json_decode($get_receiver_ids[0]->receiver_ids, true);

        if (!is_array($ids)) {
            throw new Exception('Invalid receiver_ids format.');
        }

        $ids[$current_user_id] = 0;

        $update_result = $wpdb->update(
            $table_name,
            ['receiver_ids' => json_encode($ids)],
            ['id' => $id]
        );

        if ($update_result === false) {
            throw new Exception('Failed to update the notification.');
        }

        wp_send_json_success('Notification marked as seen successfully.');
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    } finally {
        wp_die();
    }
}

function all_clear_notification()
{
    global $wpdb;

    try {
        $table_name = $wpdb->prefix . 'educator_student_notification';
        $current_user_id = get_current_user_id();

        $ids = isset($_POST['notification_ids']) ? $_POST['notification_ids'] : [];

        if (!$current_user_id || empty($ids) || !is_array($ids)) {
            throw new Exception('Missing or invalid parameters.');
        }

        foreach ($ids as $id) {
            $id = intval($id);

            // Get receiver_ids for each notification
            $query = $wpdb->prepare(
                "SELECT receiver_ids FROM $table_name WHERE id = %d",
                $id
            );

            $result = $wpdb->get_row($query);

            if (!$result) {
                continue; // Skip if not found
            }

            $receiver_ids = json_decode($result->receiver_ids, true);

            if (!is_array($receiver_ids)) {
                continue; // Skip if invalid
            }

            // Remove current user
            if (array_key_exists($current_user_id, $receiver_ids)) {
                unset($receiver_ids[$current_user_id]);
            }

            if (empty($receiver_ids)) {
                // No more users? Delete the row
                $wpdb->delete($table_name, ['id' => $id]);
            } else {
                // Otherwise, update the JSON
                $wpdb->update(
                    $table_name,
                    ['receiver_ids' => json_encode($receiver_ids)],
                    ['id' => $id]
                );
            }
        }

        wp_send_json_success('All notifications cleared for current user.');
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    } finally {
        wp_die();
    }
}
function getPrePostConceptAssessmentDataRelativeCourseConcepts($courseIds = null, $returnDataOfAssessment = 'all', $students = [])
{
    $response = [];
    $overallCompletionStatus = 1; // Initialize as completed
    $hasAssessments = false; // Track if there are any assessments

    if (!is_array($courseIds)) {
        if (empty($courseIds)) {
            return $response;
        }
        $courseIds = [$courseIds];
    }

    if (!is_array($students)) {
        if (empty($students)) {
            return $response;
        }
        $students = [$students];
    }

    foreach ($courseIds as $courseId) {
        $courseLessons = learndash_get_course_lessons_list($courseId);
        if (empty($courseLessons)) {
            continue;
        }

        foreach ($courseLessons as $lesson) {
            $quizList = learndash_get_lesson_quiz_list((int) $lesson['id']);
            if (empty($quizList)) {
                continue;
            }

            foreach ($quizList as $quiz) {
                $completionStatusPreConcept = 1;
                $completionStatusPostConcept = 1;

                $conceptCoursePrePostContentIds = single_student_get_content_ids_by_assessment_and_concept('pre-post', $courseId, '', $quiz['id']);
                $conceptTotalPrePostQuestions = count($conceptCoursePrePostContentIds);

                if ($conceptTotalPrePostQuestions === 0) {
                    continue;
                }

                $conceptTotalPreQuestionsPercentage = 0;
                $conceptTotalPostQuestionsPercentage = 0;
                $hasAssessments = true;

                $numStudents = 0;  // We'll count only students who have started something
                $postAssessmentCompletedForAll = true;
                $quizAttemptPercentages = [];

                foreach ($students as $student) {
                    $conceptPreStudentAssessmentStatusCheck = single_student_check_assessments_status($conceptCoursePrePostContentIds, 'pre_assessment', $student);
                    $conceptPostStudentAssessmentStatusCheck = single_student_check_assessments_status($conceptCoursePrePostContentIds, 'post_assessment', $student);
                    $course_status = single_student_get_course_progress($courseId, $student);

                    // Skip student if pre, post, and course all are 'not_started'
                    if (
                        ($conceptPreStudentAssessmentStatusCheck['status'] ?? 'not_started') === 'not_started' &&
                        ($conceptPostStudentAssessmentStatusCheck['status'] ?? 'not_started') === 'not_started' &&
                        ($course_status['status'] ?? 'not_started') === 'not_started'
                    ) {
                        continue; // skip this student entirely
                    }

                    $numStudents++; // count only students who have started something

                    // Sum pre assessment percentages
                    $conceptTotalPreQuestionsPercentage += !empty($conceptPreStudentAssessmentStatusCheck['total_score_percentage']) ? $conceptPreStudentAssessmentStatusCheck['total_score_percentage'] : 0;

                    if ($completionStatusPreConcept === 1 && ($conceptPreStudentAssessmentStatusCheck['status'] ?? '') !== 'completed') {
                        $completionStatusPreConcept = 0;
                    }

                    // Sum post assessment percentages
                    $conceptTotalPostQuestionsPercentage += !empty($conceptPostStudentAssessmentStatusCheck['total_score_percentage']) ? $conceptPostStudentAssessmentStatusCheck['total_score_percentage'] : 0;

                    if ($completionStatusPostConcept === 1 && ($conceptPostStudentAssessmentStatusCheck['status'] ?? '') !== 'completed') {
                        $completionStatusPostConcept = 0;
                        $postAssessmentCompletedForAll = false;
                    }

                    // If post assessment is not completed, check quiz attempts
                    if (($conceptPostStudentAssessmentStatusCheck['status'] ?? '') !== 'completed') {
                        $quiz_progress = learndash_user_get_quiz_progress($student, $quiz['id'], $courseId);
                        if (!empty($quiz_progress)) {
                            end($quiz_progress);
                            $lastValue = current($quiz_progress);
                            if (isset($lastValue['percentage'])) {
                                $quizAttemptPercentages[] = floatval($lastValue['percentage']);
                            }
                        }
                    }
                }

                // Update overallCompletionStatus
                if ($completionStatusPreConcept === 0 || $completionStatusPostConcept === 0) {
                    $overallCompletionStatus = 0;
                }

                // Calculate averages safely
                $conceptTotalPreQuestionsPercentageAverage = $numStudents > 0 ? round($conceptTotalPreQuestionsPercentage / $numStudents, 2) : 0;
                $conceptTotalPostQuestionsPercentageAverage = $numStudents > 0 ? round($conceptTotalPostQuestionsPercentage / $numStudents, 2) : 0;

                // Only add to response if at least one student has started
                if ($numStudents > 0) {
                    // Pre-assessment data
                    if ($returnDataOfAssessment === 'pre' || $returnDataOfAssessment === 'all') {
                        $response['assessment'][$quiz['id']]['pre'] = $conceptTotalPreQuestionsPercentageAverage;
                        $response['assessment'][$quiz['id']]['pre_assessment_status'] = $completionStatusPreConcept;
                    }

                    // Post-assessment or fallback to quiz data
                    if ($returnDataOfAssessment === 'post' || $returnDataOfAssessment === 'all') {
                        if ($completionStatusPostConcept === 1) {
                            // Post-assessment completed for all students
                            $response['assessment'][$quiz['id']]['post'] = $conceptTotalPostQuestionsPercentageAverage;
                            $response['assessment'][$quiz['id']]['post_assessment_status'] = $completionStatusPostConcept;
                            $response['assessment'][$quiz['id']]['courseId'] = $courseId;
                            $response['assessment'][$quiz['id']]['course_started_type'] = isset($conceptPostStudentAssessmentStatusCheck['status']) ? $conceptPostStudentAssessmentStatusCheck['status'] : '';
                            $response['assessment'][$quiz['id']]['post_assessment_check'] = 1;
                        } else {
                            // Post-assessment not completed: use quiz data if available
                            if (!empty($quizAttemptPercentages)) {
                                $quizAvg = round(array_sum($quizAttemptPercentages) / count($quizAttemptPercentages));
                                $response['assessment'][$quiz['id']]['post'] = $quizAvg;
                                $response['assessment'][$quiz['id']]['post_assessment_status'] = 1;
                                $response['assessment'][$quiz['id']]['courseId'] = $courseId;
                                $response['assessment'][$quiz['id']]['course_started_type'] = 'completed';
                                $response['assessment'][$quiz['id']]['post_assessment_check'] = 1;
                            } else {
                                // No quiz attempts either, fallback to 0
                                $response['assessment'][$quiz['id']]['post'] = 0;
                                $response['assessment'][$quiz['id']]['post_assessment_status'] = 0;
                                $response['assessment'][$quiz['id']]['courseId'] = $courseId;
                                $response['assessment'][$quiz['id']]['course_started_type'] = isset($conceptPostStudentAssessmentStatusCheck['status']) ? $conceptPostStudentAssessmentStatusCheck['status'] : '';
                                $response['assessment'][$quiz['id']]['post_assessment_check'] = 0;
                            }
                        }
                    }
                }
            }
        }
    }

    // If no assessments found, overall_completion_status is 0
    $response['overall_completion_status'] = $hasAssessments ? $overallCompletionStatus : 0;

    return $response;
}


function get_classroom_learndash_course_status($user_id, $class_id)
{
    global $wpdb;
    $table = $wpdb->prefix . 'custom_classroom_course_progress';

    $status = $wpdb->get_var($wpdb->prepare(
        "SELECT course_id FROM $table 
         WHERE user_id = %d AND class_id = %d",
        $user_id,
        $class_id
    ));

    return $status ?: '';
}

function getTopConceptsToWorkOnForAllTabs($data_type = 'classroom', $educator_id = null, $single_student_id = null)
{
    $topConcepts = array();

    if (!$educator_id || !$data_type) {
        return $topConcepts;
    }
    $educator_last_class_id = get_user_meta($educator_id, 'last_selected_class_id', true);

    $student_courses_meta = get_multiples_classes_teaching_plan_courses($educator_id, $educator_last_class_id);
    $student_courses = explode(',', $student_courses_meta);

    if (empty($student_courses)) {
        return $topConcepts;
    }

    switch ($data_type) {
        case 'single_student':
            if (!$single_student_id) {
                return $topConcepts;
            }
            $students = [$single_student_id];
            break;

        case 'classroom':
            // $students = get_all_educator_students($educator_id, true);
            $students = get_all_educator_students_multiple_classes($educator_id, $educator_last_class_id, true);

            if (empty($students)) {
                return $topConcepts;
            }

            break;

        default:
            return $topConcepts;
    }
    $response = getPrePostConceptAssessmentDataRelativeCourseConcepts($student_courses, 'post', $students);
    if (!empty($response) && !empty($response['assessment'])) {
        $filtered = array_filter($response['assessment'], function ($entry) {
            return $entry['post'] != 100;
        });

        function comparePost($a, $b)
        {
            return $a['post'] <=> $b['post'];
        }
        if (empty($filtered)) return array('assessment' => array(), 'overall_completion_status' => 1);

        uasort($filtered, 'comparePost');
        $response['assessment'] = $filtered;
        return $response;
    } else {
        return $response;
    }
}

function getTopConceptsToWorkOn($data_type = 'classroom', $educator_id = null, $single_student_id = null)
{
    $topConcepts = array();

    if (!$educator_id || !$data_type) {
        return $topConcepts;
    }
    $educator_last_class_id = get_user_meta($educator_id, 'last_selected_class_id', true);
    $student_courses_meta = get_multiples_classes_teaching_plan_courses($educator_id, $educator_last_class_id);
    $student_courses = explode(',', $student_courses_meta);

    if (empty($student_courses)) {
        return $topConcepts;
    }

    switch ($data_type) {
        case 'single_student':
            if (!$single_student_id) {
                return $topConcepts;
            }
            $students = [$single_student_id];
            break;

        case 'classroom':
            $students = get_all_educator_students_multiple_classes($educator_id, $educator_last_class_id, true);
            //$students = get_all_educator_students($educator_id, true);
            if (empty($students)) {
                return $topConcepts;
            }
            break;

        default:
            return $topConcepts;
    }

    $response = getPrePostConceptAssessmentDataRelativeCourseConcepts($student_courses, 'post', $students);
    if (!empty($response) && !empty($response['assessment'])) {

        $lesson_status = true; // Assume all posts are 100 unless proven otherwise

        // Filter to keep only those where post_assessment_check is 1
        $filtered = array_filter($response['assessment'], function ($entry) use (&$lesson_status) {
            if (isset($entry['post'])) {
                if ((int)$entry['post'] !== 100) {
                    $lesson_status = false; // If any post is not 100, set false
                }
            }
            return isset($entry['post_assessment_check']) && $entry['post_assessment_check'] == 1;
        });

        function comparePost($a, $b)
        {
            return $a['post'] <=> $b['post'];
        }

        // If no data passes the filter, return empty assessment and a status
        //if (empty($filtered)) return array('assessment' => array(),'overall_completion_status' => 1);

        // Sort the filtered data based on the 'post' field
        uasort($filtered, 'comparePost');
        $response['assessment'] = $filtered;

        if ($lesson_status) {
            return array('assessment' => $filtered, 'overall_completion_status' => 100);
        } else {
            return array('assessment' => $filtered, 'overall_completion_status' => 1);
        }

        return $response;
    } else {
        return $response;
    }
}

function assessment_yearly_status_check($content_ids, $studentKeysArray, $assessment_type, $class_id, $type = null)
{
    if (empty($content_ids) || empty($studentKeysArray) || empty($assessment_type)) return [];

    $all_students_avg_assessment = array();
    $all_students_avg_assessment['status'] = '';
    $all_students_avg_assessment['totalpercentageofallstudents'] = 0;
    $all_students_avg_assessment['total_score_percentage'] = 0;
    $all_students_avg_assessment['correct_answers'] = 0;
    $all_students_avg_assessment['totaltime'] = 0;

    $valid_students_count = 0; // Track valid students

    // $total_students = count($studentKeysArray);

    foreach ($studentKeysArray as $id) {
        $student_single_check = single_student_check_assessments_status($content_ids, $assessment_type, $id, $class_id);

        if ($student_single_check['assCompletionPercentage'] > 0) {

            $valid_students_count++; // Count only valid students

            $all_students_avg_assessment['totalpercentageofallstudents'] += $student_single_check['assCompletionPercentage'];
            $all_students_avg_assessment['total_score_percentage'] += $student_single_check['total_score_percentage'];

            if ($student_single_check['status'] == 'completed' && ($all_students_avg_assessment['status'] == '' || $all_students_avg_assessment['status'] == 'completed')) {
                $all_students_avg_assessment['status'] = 'completed';
            }

            if ($student_single_check['status'] == 'not_started' && ($all_students_avg_assessment['status'] == '' || $all_students_avg_assessment['status'] == 'not_started')) {
                $all_students_avg_assessment['status'] = 'not_started';
            }

            if ($student_single_check['status'] == 'in_progress') {
                $all_students_avg_assessment['status'] = 'in_progress';
            }

            foreach ($student_single_check['result'] as $result) {
                $all_students_avg_assessment['totaltime'] += $result->time_spent;

                if ($result->score == 3 || $result->score == 2) {
                    //  print_r($result->id);
                    $result->score = 1;
                }
                if ($result->score != 0) {
                    $all_students_avg_assessment['correct_answers'] += $result->score;
                }
            }

            if ($type && $type == 'single') {
                $dateString = $student_single_check['submitted_date'];
                $timestamp = strtotime($dateString);
                if ($timestamp) $submission_date = date('F j, Y', $timestamp);
                else $submission_date = $dateString;
                $all_students_avg_assessment['submitted_date'] = $submission_date;
            }
        }
    }
    // Calculate averages only if there are valid students
    if ($valid_students_count > 0) {
        $all_students_avg_assessment['totalpercentageofallstudents'] = round($all_students_avg_assessment['totalpercentageofallstudents'] / $valid_students_count);
        $all_students_avg_assessment['total_score_percentage'] = round($all_students_avg_assessment['total_score_percentage'] / $valid_students_count);
        $all_students_avg_assessment['avg_correct_questions'] = round($all_students_avg_assessment['correct_answers'] / $valid_students_count);
    } else {
        $all_students_avg_assessment['totalpercentageofallstudents'] = 0;
        $all_students_avg_assessment['total_score_percentage'] = 0;
        $all_students_avg_assessment['avg_correct_questions'] = 0;
    }

    $all_students_avg_assessment['total_questions'] = count($content_ids);

    return $all_students_avg_assessment;
}

function formatTimestamp($timestamp)
{
    $dateTime = new DateTime($timestamp);
    $currentDate = new DateTime();

    if ($dateTime->format('Y-m-d') == $currentDate->format('Y-m-d')) {
        // US 12-hour format with AM/PM in uppercase
        return 'Today at ' . strtoupper($dateTime->format('g:i a'));
    } else {
        // US 12-hour format with AM/PM in uppercase and date
        return $dateTime->format('M d') . ' at ' . strtoupper($dateTime->format('g:i a'));
    }
}


function customLearndashGetTotalQuestionsInLesson($lesson = null)
{
    if (!$lesson || gettype((int)$lesson) != 'integer') return 0;

    $quiz_list = learndash_get_lesson_quiz_list($lesson);
    $total_questions = 0;

    foreach ($quiz_list as $quiz) {
        $total_questions += count(learndash_get_quiz_questions($quiz['id']));
    }

    return $total_questions;
}

function getDetailedReportofClassroomOrSingleStudent($courses = null, $students = null, $type = null, $class_id = null)
{
    if (!$courses || !$students) return array();

    if (!is_array($courses)) $courses = [$courses];
    if (!is_array($students)) $students = [$students];

    $total_students = count($students);

    $response = array();
    foreach ($courses as $course) {

        $course = (int)$course;
        if (gettype($course) != 'integer') return [];

        $response[$course] = array();

        $overall_totaltime = 0;
        $overall_total_questions = 0;
        $overall_total_correct = 0;

        $course_pre_post_content_ids = single_student_get_content_ids_by_assessment('pre-post', $course, '');
        $get_students_concepts_progress_data = get_all_concepts_progress_data($course, $students, true);

        //STUDENTS/STUDENT COURSE PRE ASSESSMENT OVERALL CALCULATION
        $students_course_pre_assessment_data = assessment_yearly_status_check($course_pre_post_content_ids, $students, 'pre_assessment', $class_id, $type);
        $students_course_pre_assessment_data['avg_totaltime'] = isset($students_course_pre_assessment_data['totaltime']) ? round($students_course_pre_assessment_data['totaltime'] / $total_students, 2) : 0;

        $overall_totaltime += isset($students_course_pre_assessment_data['totaltime']) ? number_format($students_course_pre_assessment_data['totaltime'], 2) : 0;
        $overall_total_questions += isset($students_course_pre_assessment_data['total_questions']) ? (int)$students_course_pre_assessment_data['total_questions'] : 0;
        $overall_total_correct += isset($students_course_pre_assessment_data['correct_answers']) ? (int)$students_course_pre_assessment_data['correct_answers'] : 0;

        if (!empty($students_course_pre_assessment_data)) {
            $response[$course]['status_pre'] = $students_course_pre_assessment_data;
        }

        //STUDENTS/STUDENT COURSE POST ASSESSMENT OVERALL CALCULATION
        $students_course_post_assessment_data = assessment_yearly_status_check($course_pre_post_content_ids, $students, 'post_assessment', $class_id, $type);
        $students_course_post_assessment_data['avg_totaltime'] = isset($students_course_post_assessment_data['totaltime']) ? round($students_course_post_assessment_data['totaltime'] / $total_students, 2) : 0;

        $overall_totaltime += isset($students_course_post_assessment_data['totaltime']) ? number_format($students_course_post_assessment_data['totaltime'], 2) : 0;
        $overall_total_questions += isset($students_course_post_assessment_data['total_questions']) ? (int)$students_course_post_assessment_data['total_questions'] : 0;
        $overall_total_correct += isset($students_course_post_assessment_data['correct_answers']) ? (int)$students_course_post_assessment_data['correct_answers'] : 0;

        if (!empty($students_course_post_assessment_data)) {
            $response[$course]['status_post'] = $students_course_post_assessment_data;
        }

        //STUDENTS/STUDENT COURSE LESSONS OVERALL CALCULATION
        $course_lessons = learndash_get_course_lessons_list($course);
        foreach ($course_lessons as $lesson) {

            $total_lesson_questions = customLearndashGetTotalQuestionsInLesson($lesson['id']);
            $total_correct_answers = 0;
            $total_time_spent = 0;

            $filteredArray = array_filter($get_students_concepts_progress_data, function ($subarray) use ($lesson) {
                return $subarray['lesson'] == $lesson['id'];
            });
            foreach ($filteredArray as $data) {
                $total_correct_answers += $data['score'];
                $total_time_spent += $data['timespent'];
                $submitted_date = $data['time'];
            }
            $response[$course]['status_lessons'][$lesson['id']]['correct_answers'] = $total_correct_answers;
            $response[$course]['status_lessons'][$lesson['id']]['total_questions'] = $total_lesson_questions;
            $response[$course]['status_lessons'][$lesson['id']]['totaltime'] = $total_time_spent;
            $response[$course]['status_lessons'][$lesson['id']]['avg_totaltime'] = round($total_time_spent / $total_students, 2);
            $response[$course]['status_lessons'][$lesson['id']]['avg_correct_questions'] = round($total_correct_answers / $total_students);

            if ($type && $type == 'single' && $submitted_date) {
                $date_submission = date('F j, Y', $submitted_date);
            } else {
                $date_submission = 'Assignment not submitted yet!';
            }
            $response[$course]['status_lessons'][$lesson['id']]['submitted_date'] = $date_submission;

            $overall_totaltime += number_format($total_time_spent);
            $overall_total_questions += (int)$total_lesson_questions;
            $overall_total_correct += (int)$total_correct_answers;
        }

        $response[$course]['totaltime'] = $overall_totaltime;
        $response[$course]['avg_totaltime'] = round($overall_totaltime / $total_students, 2);
        $response[$course]['total_questions'] = $overall_total_questions;
        $response[$course]['correct_answers'] = $overall_total_correct;
        $response[$course]['avg_correct_questions'] = round($overall_total_correct / $total_students);
    }

    return $response;
}

function getDetailedReportofAllStudentsIndividually($courses = null, $students = null, $class_id)
{
    if (!$courses || !$students) return array();

    if (!is_array($courses)) $courses = [$courses];
    if (!is_array($students)) $students = [$students];

    $response = array();

    foreach ($students as $student) {
        $student_profile_img = get_user_meta($student, 'student_profile_img', true);
        $avatar_url = $student_profile_img ? MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . $student_profile_img : null;
        $student_name = get_userdata($student)->display_name;

        $response[$student]['student_data'] = array('name' => $student_name, 'avatar_url' => $avatar_url);

        foreach ($courses as $course) {
            $course = (int)$course;
            if (gettype($course) != 'integer') return [];

            $response[$student]['courses'][$course] = array();

            $overall_totaltime = 0;
            $overall_total_questions = 0;
            $overall_total_correct = 0;
            $total_attempted_questions = 0;
            $total_correct_answers = 0;

            $course_pre_post_content_ids = single_student_get_content_ids_by_assessment('pre-post', $course, '');
            $get_students_concepts_progress_data = get_all_concepts_progress_data($course, $student, true);

            // Pre and Post Assessment Calculations
            $student_course_pre_assessment_data = single_student_check_assessments_status($course_pre_post_content_ids, 'pre_assessment', $student, $class_id);
            $student_course_post_assessment_data = single_student_check_assessments_status($course_pre_post_content_ids, 'post_assessment', $student, $class_id);

            $overall_totaltime += isset($student_course_pre_assessment_data['totaltime']) ? number_format($student_course_pre_assessment_data['totaltime'], 2) : 0;
            $overall_total_questions += isset($student_course_pre_assessment_data['total_questions']) ? (int)$student_course_pre_assessment_data['total_questions'] : 0;
            $overall_total_correct += isset($student_course_pre_assessment_data['correct_answers']) ? (int)$student_course_pre_assessment_data['correct_answers'] : 0;

            if (!empty($student_course_pre_assessment_data)) {
                $response[$student]['courses'][$course]['status_pre'] = $student_course_pre_assessment_data;
            }

            $overall_totaltime += isset($student_course_post_assessment_data['totaltime']) ? number_format($student_course_post_assessment_data['totaltime'], 2) : 0;
            $overall_total_questions += isset($student_course_post_assessment_data['total_questions']) ? (int)$student_course_post_assessment_data['total_questions'] : 0;
            $overall_total_correct += isset($student_course_post_assessment_data['correct_answers']) ? (int)$student_course_post_assessment_data['correct_answers'] : 0;

            if (!empty($student_course_post_assessment_data)) {
                $response[$student]['courses'][$course]['status_post'] = $student_course_post_assessment_data;
            }

            // Lesson Data and Sorting
            $course_lessons = learndash_get_course_lessons_list($course);
            $lessons_data = [];
            foreach ($course_lessons as $lesson) {
                $total_lesson_questions = customLearndashGetTotalQuestionsInLesson($lesson['id']);

                $filteredArray = array_filter($get_students_concepts_progress_data, function ($subarray) use ($lesson) {
                    return $subarray['lesson'] == $lesson['id'];
                });

                $lesson_correct_answers = 0;
                $lesson_attempted_questions = 0;
                $lesson_time_spent = 0;
                $latest_completed_date = null;

                foreach ($filteredArray as $data) {
                    if ($latest_completed_date === null || strtotime($data['completed']) > strtotime($latest_completed_date)) {
                        $latest_completed_date = date('F j, Y h:i:s', $data['completed']);
                    }
                    $lesson_correct_answers += $data['score'];
                    $lesson_attempted_questions += $data['count'];
                    $lesson_time_spent += $data['timespent'];
                }

                $lessons_data[] = [
                    'lesson_id' => $lesson['id'],
                    'correct_answers' => $lesson_correct_answers,
                    'total_questions' => $total_lesson_questions,
                    'total_attempted_questions' => $lesson_attempted_questions,
                    'totaltime' => $lesson_time_spent,
                    'lesson_completed_date' => $latest_completed_date
                ];

                $overall_totaltime += number_format($lesson_time_spent);
                $overall_total_questions += (int)$total_lesson_questions;
                $overall_total_correct += (int)$lesson_correct_answers;
                $total_attempted_questions += $lesson_attempted_questions;
                $total_correct_answers += $lesson_correct_answers;
            }

            // Sort lessons by `lesson_completed_date` (most recent first)
            usort($lessons_data, function ($a, $b) {
                return strtotime($b['lesson_completed_date']) - strtotime($a['lesson_completed_date']);
            });

            // Add sorted lessons to the response
            $response[$student]['courses'][$course]['status_lessons'] = $lessons_data;

            // Course Totals
            $response[$student]['courses'][$course]['totaltime'] = secondsToTime($overall_totaltime);
            $response[$student]['courses'][$course]['total_questions'] = $overall_total_questions;
            $response[$student]['courses'][$course]['correct_answers'] = $overall_total_correct;
            $response[$student]['courses'][$course]['total_score_percentage'] = $overall_total_questions ? round(($overall_total_correct / $overall_total_questions) * 100, 2) : 0;
            $response[$student]['courses'][$course]['total_score_attempted_percentage'] = $total_attempted_questions ? round(($total_correct_answers / $total_attempted_questions) * 100, 2) : 0;
        }
    }

    return $response;
}



function reorderReportByRecentLessonCompletionDate($report)
{
    // Extract the most recent `lesson_completed_date` for each student
    foreach ($report as $studentId => &$studentData) {
        $mostRecentDate = null;

        foreach ($studentData['courses'] as $courseData) {
            if (!empty($courseData['status_lessons'])) {
                foreach ($courseData['status_lessons'] as $lesson) {
                    $lessonDate = $lesson['lesson_completed_date'] ?? null;

                    if ($lessonDate && (is_null($mostRecentDate) || strtotime($lessonDate) > strtotime($mostRecentDate))) {
                        $mostRecentDate = $lessonDate;
                    }
                }
            }
        }

        // Store the most recent date in a temporary key for sorting
        $report[$studentId]['most_recent_lesson_date'] = $mostRecentDate;
    }

    // Perform sorting based on `most_recent_lesson_date`
    uasort($report, function ($a, $b) {
        // Convert date strings to Unix timestamps; fallback to 0 if not set
        $dateA = isset($a['most_recent_lesson_date']) ? strtotime($a['most_recent_lesson_date']) : 0;
        $dateB = isset($b['most_recent_lesson_date']) ? strtotime($b['most_recent_lesson_date']) : 0;

        // Sort by most recent date first (descending)
        return $dateB <=> $dateA;
    });

    // Remove the temporary key after sorting
    foreach ($report as &$studentData) {

        unset($studentData['most_recent_lesson_date']);
    }

    return $report;
}



function mathandmovement_get_all_schools()
{
    global $wpdb;
    $args = array(
        'post_type' => 'schools',
        'posts_per_page' => -1,
    );

    $query = new WP_Query($args);
    $results = array();

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $school_name = get_the_title();
            $school_address = get_post_meta(get_the_ID(), 'address', true);
            $teachers_count = get_post_meta(get_the_ID(), 'teachers_count', true);

            $results[] = array(
                'school_name' => $school_name,
                'school_address' => $school_address,
                'teachers_count' => $teachers_count,
                'id' => get_the_ID()
            );
        }
    }
    wp_reset_postdata();
    return $results;
}

function get_page_url($template_name)
{
    global $wpdb;
    $pages = get_posts([
        'post_type' => 'page',
        'post_status' => 'publish',
        'meta_query' => [
            [
                'key' => '_wp_page_template',
                'value' => $template_name . '.php',
                'compare' => '='
            ]
        ]
    ]);

    if (!empty($pages)) {
        $query = $wpdb->prepare("
            SELECT post_name
            FROM {$wpdb->posts}
            WHERE ID = %d
            AND post_type = 'page'
            AND post_status = 'publish'
        ", $pages[0]->ID);

        $post_name = $wpdb->get_var($query);
        return home_url('/' . $post_name . '/');
    } else {
        return home_url();
    }
}

function getIcon()
{
    $full_dir = MATHANDMOVEMENT_LEARNMASTER_PATH . 'assets/studentIcons/';
    $files = scandir($full_dir);
    $count = count($files);
    if ($count > 2) {
        $index = rand(2, ($count - 1));
        $filename = $files[$index];
    }

    return $filename;
}

function getClassRoomIcon()
{
    $full_dir = MATHANDMOVEMENT_LEARNMASTER_PATH . 'assets/classroomIcons/';
    $files = scandir($full_dir);
    $count = count($files);
    if ($count > 2) {
        $index = rand(2, ($count - 1));
        $filename = $files[$index];
    }

    return $filename;
}



function custom_course_previous_step_text($text)
{
    // Check if the current label is "Previous Practice Problems"
    if ($text === 'Previous Practice Problems') {
        $text = 'Previous'; // Change it to 'Previous'
    }

    // Return the modified or original text
    return $text;
}

add_filter('learndash_get_label_course_step_previous', 'custom_course_previous_step_text');

function get_funmath_blogs()
{
    $url = 'https://mathandmovement.com/wp-json/wp/v2/posts?_embed&per_page=3';
    $max_retries = 3;
    $retry_delay = 2; // seconds

    $response = null;

    for ($attempt = 1; $attempt <= $max_retries; $attempt++) {
        $response = wp_remote_get($url, ['timeout' => 20]);

        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            break; // success
        }

        sleep($retry_delay); // wait before retrying
    }

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return []; // Still failed
    }

    $body = wp_remote_retrieve_body($response);
    $posts = json_decode($body);

    if (empty($posts)) {
        return [];
    }

    $formatted_posts = [];

    foreach ($posts as $post) {
        // Try to get featured image from _embedded if it exists
        $image_url = '';
        if (!empty($post->featured_image_src)) {
            $image_url = $post->featured_image_src;
        }

        $formatted_posts[] = (object)[
            'title'   => $post->title->rendered ?? '',
            'image'   => $image_url,
            'date'    => $post->date ?? '',
            'link'    => $post->link ?? '',
            'excerpt' => $post->excerpt->rendered ?? '',
        ];
    }

    return $formatted_posts;
}

function delete_archived_students_after_30_days()
{
    global $wpdb;
    // Get all educators
    $users = get_users(array('role' => 'educator'));
    foreach ($users as $educator) {
        $archived_classes = get_user_meta($educator->ID, 'archived_classes', true);
        if (empty($archived_classes)) continue;
        $archived_class_ids = array_filter(array_map('trim', explode(',', $archived_classes)));
        foreach ($archived_class_ids as $class_id) {
            // Get all students of this class
            $student_ids = get_all_educator_students_multiple_classes($educator->ID, $class_id, true);
            foreach ($student_ids as $student_id) {
                // Check if student is archived in this class
                $status = get_user_meta($student_id, 'student_archive_status_' . $class_id, true);
                if ($status === '') {
                    $status = get_user_meta($student_id, 'class_archive_status_' . $class_id, true);
                }

                if ($status == 1) {
                    $archived_date = get_user_meta($student_id, 'archived_date_' . $class_id, true);
                    if ($archived_date) {
                        $archived_timestamp = strtotime($archived_date);
                        if (time() - $archived_timestamp >= 30 * DAY_IN_SECONDS) {
                            // Delete student from this class
                            delete_student_direct($student_id, $class_id);
                        }
                    }
                }
            }
        }
    }
}

if (! wp_next_scheduled('delete_archived_students_cron_hook')) {
    wp_schedule_event(time(), 'daily', 'delete_archived_students_cron_hook');
}
add_action('delete_archived_students_cron_hook', 'delete_archived_students_after_30_days');

function custom_cron_schedule($schedules)
{
    $schedules['every_month'] = array(
        'interval' => 30 * 24 * 60 * 60,
        'display'  => __('Every 1 Month'),
    );
    return $schedules;
}
add_filter('cron_schedules', 'custom_cron_schedule');

// Cron job ko schedule karna
function my_custom_cron_job()
{
    // Cron job ko schedule karna
    if (!wp_next_scheduled('my_custom_cron_hook')) {
        wp_schedule_event(time(), 'every_month', 'my_custom_cron_hook');
    }
}
add_action('wp', 'my_custom_cron_job');

function delete_student_noactivity_with_login_12months()
{
    global $wpdb;

    // Get all users with the 'student' role
    $args = array(
        'role'   => 'student', // Only students
        'fields' => 'ID', // Only user IDs
    );
    $users = get_users($args);

    // Loop through each user
    foreach ($users as $user_id) {
        // Get user object
        $student = get_user_by('id', $user_id);

        // Get last login time from LearnDash (if available)
        $last_login = get_user_meta($user_id, 'learndash-last-login', true);

        // Ensure the $student is a valid object
        if ($student && is_object($student)) {
            // Get the registration date of the user
            $user_registered = $student->user_registered;

            // Get current server time
            $current_timestamp = current_time('mysql');

            // Convert registration time and current time to timestamps
            $user_registered_timestamp = strtotime($user_registered);
            $current_timestamp_value = strtotime($current_timestamp);

            // Calculate the difference in seconds between registration time and current time
            $time_difference = $current_timestamp_value - $user_registered_timestamp;

            // One year in seconds
            $one_year_in_seconds = 365 * 24 * 60 * 60;

            // If the user has been registered for over 12 months, we proceed
            if ($time_difference >= $one_year_in_seconds) {
                // If last login is available, check time difference from last login
                if ($last_login) {
                    $last_login_timestamp = strtotime($last_login);
                    $time_since_last_login = $current_timestamp_value - $last_login_timestamp;

                    // If 12 months of inactivity
                    if ($time_since_last_login >= $one_year_in_seconds) {
                        // Check activity in other tables
                        $last_activity_feedback = $wpdb->get_var($wpdb->prepare(
                            "SELECT MAX(created_at) FROM flnb_students_assessments_feedback WHERE student_id = %d",
                            $user_id
                        ));

                        $last_activity_results = $wpdb->get_var($wpdb->prepare(
                            "SELECT MAX(submitted_date) FROM flnb_funmath_questions_results WHERE user_id = %d",
                            $user_id
                        ));

                        $last_activity_notification = $wpdb->get_var($wpdb->prepare(
                            "SELECT MAX(created_at) FROM flnb_educator_student_notification WHERE sender_id = %d",
                            $user_id
                        ));

                        $last_activity_chat = $wpdb->get_var($wpdb->prepare(
                            "SELECT MAX(timestamp) FROM flnb_funmath_chat WHERE sender_id = %d OR receiver_id = %d",
                            $user_id,
                            $user_id
                        ));

                        $last_activity_h5p_results = $wpdb->get_var($wpdb->prepare(
                            "SELECT MAX(opened) FROM flnb_h5p_results WHERE user_id = %d",
                            $user_id
                        ));

                        $last_activity_questions_results_response = $wpdb->get_var($wpdb->prepare(
                            "SELECT * FROM flnb_questions_results_response WHERE user_id = %d",
                            $user_id
                        ));

                        // Combine the activity from all tables
                        $last_activity = max(
                            strtotime($last_activity_feedback),
                            strtotime($last_activity_results),
                            strtotime($last_activity_notification),
                            strtotime($last_activity_chat),
                            strtotime($last_activity_h5p_results),
                            strtotime($last_activity_questions_results_response)
                        );

                        // If no activity (NULL) or last activity was more than a year ago
                        if (!$last_activity) {
                            // Delete the user
                            $delete_student = wp_delete_user($user_id);
                            if ($delete_student) {
                                error_log("Deleted student due to inactivity: User ID " . $user_id);
                            } else {
                                error_log("Failed to delete student: User ID " . $user_id);
                            }
                        }
                    }
                } else {
                    // If no last login data, delete based on registration time (12 months)
                    $delete_student = wp_delete_user($user_id);
                    if ($delete_student) {
                        error_log("Deleted student based on registration time: User ID " . $user_id);
                    } else {
                        error_log("Failed to delete student: User ID " . $user_id);
                    }
                }
            }
        }
    }
}
add_action('my_custom_cron_hook', 'delete_student_noactivity_with_login_12months');



// Define the custom cron schedule to run once every month
function delete_chat_message_after_1_month_cron_schedules($schedules)
{
    $schedules['every_2_months'] = array(
        'interval' => 60 * 24 * 60 * 60, // 30 days (1 month) in seconds
        'display'  => __('Every 2 Months')
    );
    return $schedules;
}
add_filter('cron_schedules', 'delete_chat_message_after_1_month_cron_schedules');

// Schedule the cron job to run on the 'wp' hook
function delete_msg_custom_cron_job()
{
    // Check if the cron job is already scheduled
    if (!wp_next_scheduled('delete_expired_chat_records_cron_hook')) {
        // Schedule the event to run monthly
        wp_schedule_event(time(), 'every_2_months', 'delete_expired_chat_records_cron_hook');
    }
}
add_action('wp', 'delete_msg_custom_cron_job');

// Function to delete chat records older than 12 months
function delete_expired_chat_records_cron_hook()
{

    global $wpdb;

    // Get the current server date time in the correct format
    $current_timestamp = current_time('mysql');
    error_log("current_timestamp: " . $current_timestamp);

    // Prepare a safe query to select records older than 12 months based on the 'timestamp' field
    $query = $wpdb->prepare(
        "DELETE FROM {$wpdb->prefix}funmath_chat WHERE timestamp < DATE_SUB(%s, INTERVAL 12 MONTH)",
        $current_timestamp
    );

    // Execute the query to delete records older than 12 months
    $deleted_rows = $wpdb->query($query);

    if ($deleted_rows) {
        error_log("Deleted records: " . $deleted_rows);
    } else {
        error_log("No records found to delete.");
    }
}


add_action('h5p_after_delete', 'custom_delete_from_my_table', 10, 1);

function custom_delete_from_my_table($content_id)
{
    global $wpdb;

    // Assuming your custom table is called wp_my_custom_table
    $table_name = $wpdb->prefix . 'question_of_day_history';

    // Delete all rows from the custom table where content_id matches the deleted H5P content
    $wpdb->delete(
        $table_name,
        array('content_id' => $content_id),  // where content_id matches
        array('%d')  // Type of content_id (integer)
    );
}



function enqueue_inactivity_script_with_popup()
{
    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        if (in_array('student', (array) $user->roles) || in_array('educator', (array) $user->roles)) {
    ?>
            <style>
                #inactivity-popup {
                    display: none;
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100vw;
                    height: 100vh;
                    background-color: rgba(0, 0, 0, 0.6);
                    z-index: 9999;
                    justify-content: center;
                    align-items: center;
                }

                #inactivity-popup-content {
                    background: white;
                    padding: 30px;
                    border-radius: 8px;
                    text-align: center;
                    max-width: 500px;
                    width: 90%;
                    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
                    position: relative;
                    font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
                }

                #inactivity-popup-content h2 {
                    margin-top: 0;
                    font-size: 24px;
                    font-weight: bold;
                    color: #333;
                }

                #inactivity-popup-content p {
                    font-size: 16px;
                    color: #555;
                    margin: 20px 0;
                }

                #inactivity-popup-content .button-row {
                    display: flex;
                    justify-content: center;
                    gap: 15px;
                }

                #inactivity-popup-content button {
                    padding: 12px 20px;
                    font-size: 14px;
                    border-radius: 8px;
                    border: 1px solid transparent;
                    cursor: pointer;
                    transition: 0.2s ease-in-out;
                    border: 1px solid #ef6b6b;
                }

                #stay-logged-in {
                    background-color: #ef6b6b;
                    color: white;
                    border: none;
                }

                #logout-now {
                    background-color: white;
                    color: #ef6b6b;
                    border: 1px solid #ef6b6b;
                }

                #close-popup {
                    position: absolute;
                    top: 10px;
                    right: 15px;
                    font-size: 26px;
                    font-weight: bold;
                    color: #000;
                    cursor: pointer;
                }
            </style>

            <div id="inactivity-popup">
                <div id="inactivity-popup-content">
                    <span id="close-popup">&times;</span>
                    <h2>Still here?</h2>
                    <p>It looks like you've been away for a bit.<br>Would you like to continue your session?</p>
                    <div class="button-row">
                        <button id="stay-logged-in">YES, EXTEND MY SESSION.</button>
                        <button id="logout-now">NO, THANKS – I'M DONE.</button>
                    </div>
                </div>
            </div>

            <script>
                (function() {
                    const warningTime = 30 * 60 * 1000; // 30 mins idle before showing popup
                    const finalTime = 1 * 60 * 1000; // 1 min after popup = logout
                    const LOCAL_KEY = 'user_last_activity';
                    const LEADER_KEY = 'leader_tab_id';
                    const TAB_ID = `${Date.now()}-${Math.random()}`;
                    let inactivityTimer = null;
                    let logoutTimer = null;

                    const popup = document.getElementById('inactivity-popup');
                    const stayBtn = document.getElementById('stay-logged-in');
                    const logoutBtn = document.getElementById('logout-now');
                    const closeBtn = document.getElementById('close-popup');


                    function isLeaderTab() {
                        const leader = localStorage.getItem(LEADER_KEY);
                        return !leader || leader === TAB_ID;
                    }

                    function claimLeadership() {
                        if (!document.hidden && document.hasFocus()) {
                            localStorage.setItem(LEADER_KEY, TAB_ID);
                        }
                    }

                    function updateActivity() {
                        localStorage.setItem(LOCAL_KEY, Date.now().toString());
                        if (isLeaderTab()) resetInactivityTimer();
                    }

                    function resetInactivityTimer() {
                        clearTimeout(inactivityTimer);
                        clearTimeout(logoutTimer);

                        if (!isLeaderTab()) {
                            popup.style.display = 'none';
                            return;
                        }

                        if (popup.style.display === 'flex') {
                            popup.style.display = 'none';
                        }

                        inactivityTimer = setTimeout(checkInactivity, warningTime);
                    }

                    function checkInactivity() {
                        if (!isLeaderTab()) return;

                        const last = parseInt(localStorage.getItem(LOCAL_KEY), 10);
                        const now = Date.now();
                        if ((now - last) > warningTime) {
                            showPopup();
                        } else {
                            resetInactivityTimer();
                        }
                    }

                    function showPopup() {
                        if (!isLeaderTab()) return;
                        popup.style.display = 'flex';
                        logoutTimer = setTimeout(logoutUser, finalTime);
                    }

                    function hidePopupAndReset() {
                        if (!isLeaderTab()) return;
                        popup.style.display = 'none';
                        localStorage.setItem(LOCAL_KEY, Date.now().toString());
                        resetInactivityTimer();
                    }

                    function logoutUser() {
                        fetch('/wp-admin/admin-ajax.php?action=custom_inactive_logout', {
                            method: 'POST',
                            credentials: 'same-origin'
                        }).then(() => {
                            window.location.href = 'https://mathandmovementonlinelearning.com';
                        });
                    }

                    function bindActivityEvents(target = window) {
                        ['mousemove', 'keydown', 'scroll', 'click'].forEach(evt => {
                            target.addEventListener(evt, () => {
                                if (popup.style.display !== 'flex') {
                                    updateActivity();
                                }
                            });
                        });
                    }

                    // Event bindings
                    bindActivityEvents();
                    stayBtn.addEventListener('click', hidePopupAndReset);
                    closeBtn.addEventListener('click', hidePopupAndReset);
                    logoutBtn.addEventListener('click', logoutUser);

                    // Leadership
                    claimLeadership();
                    window.addEventListener('focus', claimLeadership);
                    document.addEventListener('visibilitychange', () => {
                        if (!document.hidden) claimLeadership();
                    });

                    window.addEventListener('storage', (e) => {
                        if (e.key === LOCAL_KEY && isLeaderTab()) resetInactivityTimer();
                        if (e.key === LEADER_KEY && e.newValue !== TAB_ID) {
                            clearTimeout(inactivityTimer);
                            clearTimeout(logoutTimer);
                            popup.style.display = 'none';
                        }
                    });

                    // Optional iframe support (if not cross-domain)
                    document.querySelectorAll('iframe').forEach(frame => {
                        frame.onload = () => {
                            try {
                                bindActivityEvents(frame.contentWindow);
                            } catch (e) {
                                console.warn("⚠️ Cannot bind to cross-origin iframe.");
                            }
                        };
                    });

                    // Periodic forced recheck
                    setInterval(() => {
                        if (isLeaderTab()) {
                            checkInactivity();
                        }
                    }, 10000);

                    // Optional server ping
                    setInterval(() => {
                        if (isLeaderTab()) {
                            fetch('/wp-admin/admin-ajax.php?action=update_user_last_activity', {
                                method: 'POST',
                                credentials: 'same-origin'
                            });
                        }
                    }, 30000);

                    // Kickstart
                    updateActivity();
                })();

                jQuery(document).ready(function($) {

                    $('.wpProQuiz_question')
                        .prev('div')
                        .addClass('student-course-category')
                        .hide();

                });
            </script>
<?php
        }
    }
}
add_action('wp_footer', 'enqueue_inactivity_script_with_popup');

// AJAX logout handler
add_action('wp_ajax_custom_inactive_logout', 'custom_inactive_logout_handler');
add_action('wp_ajax_nopriv_custom_inactive_logout', 'custom_inactive_logout_handler');
// function custom_inactive_logout_handler() {
//     if (is_user_logged_in()) {
//         wp_logout();
//     }
//     wp_die();
// }

function custom_inactive_logout_handler()
{
    if (is_user_logged_in()) {
        $user_id = get_current_user_id();

        if (class_exists('WP_Session_Tokens')) {
            $manager = WP_Session_Tokens::get_instance($user_id);
            $manager->destroy_all();
        }

        wp_logout();
    }
    wp_die();
}

// Optional: activity update
add_action('wp_ajax_update_user_last_activity', function () {
    if (is_user_logged_in()) {
        update_user_meta(get_current_user_id(), 'last_activity_time', current_time('timestamp'));
    }
    wp_die();
});

add_action('learndash_quiz_submitted', 'ld_quiz_submitted_debug', 10, 2);

function ld_quiz_submitted_debug($quizdata, $user)
{

    error_log("========== QUIZ SUBMITTED ==========");

    error_log("User ID: " . $user->ID);
    error_log("Quiz ID: " . ($quizdata['quiz'] ?? 0));
    error_log("Course ID: " . ($quizdata['course']->ID ?? 0));
    error_log("Lesson ID: " . ($quizdata['lesson']->ID ?? 0));
    error_log("Score: " . ($quizdata['score'] ?? 0));
    error_log("Percentage: " . ($quizdata['percentage'] ?? 0));
    error_log("Statistic Ref ID: " . ($quizdata['statistic_ref_id'] ?? 0));
}


add_action('learndash_quiz_completed', 'ld_quiz_completed_debug', 10, 2);

function ld_quiz_completed_debug($quizdata, $user)
{

    error_log("========== QUIZ COMPLETED ==========");

    error_log("User ID: " . $user->ID);
    error_log("Quiz ID: " . ($quizdata['quiz'] ?? 0));
    error_log("Course ID: " . ($quizdata['course']->ID ?? 0));
    error_log("Lesson ID: " . ($quizdata['lesson']->ID ?? 0));
    error_log("Score: " . ($quizdata['score'] ?? 0));
    error_log("Percentage: " . ($quizdata['percentage'] ?? 0));
    error_log("Statistic Ref ID: " . ($quizdata['statistic_ref_id'] ?? 0));
}
