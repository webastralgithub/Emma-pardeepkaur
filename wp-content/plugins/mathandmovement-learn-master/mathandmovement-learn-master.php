<?php
/*
Plugin Name: Math and Movement Learn Master
Description: Math and Movement Learn Master is the ultimate solution for educational institutions, online academies, and training centers looking to streamline their course management and enhance the learning experience. This comprehensive plugin integrates seamlessly with WordPress, offering a robust platform to manage courses, assessments, educators, students, and their relationships.
Version: 1.0
Author: Math and Movement
Requires PHP:      7.0
Requires at least: 5.8
*/

defined('ABSPATH') || exit;

define( 'MATHANDMOVEMENT_LEARNMASTER_PATH', plugin_dir_path( __FILE__ ) );
define('MATHANDMOVEMENT_DIR_PATH', plugin_dir_url( __FILE__ ));
function shortcode_my_account_plugin_activate() {

    if ( ! is_plugin_active( 'advanced-custom-fields/acf.php' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( 'This plugin requires the Advanced Custom Fields plugin to be installed and active.' );
    }

    if ( ! is_plugin_active( 'sfwd-lms/sfwd_lms.php' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( 'This plugin requires the LearnDash plugin to be installed and active.' );
    }

    if ( ! is_plugin_active( 'h5p/h5p.php' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( 'This plugin requires the H5P plugin to be installed and active.' );
    }

    $template_dir = get_template_directory();
    $plugin_template_dir = plugin_dir_path(__FILE__) . 'templates/';

    $templates = [
        'mathandmovement-portal-template.php' => $template_dir . '/mathandmovement-portal-template.php',
        'header-mathandmovement.php' => $template_dir.'/header-mathandmovement.php',
        'footer-mathandmovement.php' => $template_dir.'/footer-mathandmovement.php'
    ];

    foreach ($templates as $plugin_template => $theme_template) {
        if (!file_exists($theme_template)) {
            copy($plugin_template_dir . $plugin_template, $theme_template);
        }
    }


}
register_activation_hook( __FILE__, 'shortcode_my_account_plugin_activate' );




function register_custom_plugin_template($templates) {
    $templates['mathandmovement-portal-template.php'] = 'Math And Movement Portal Template';
    return $templates;
}

add_filter('theme_page_templates', 'register_custom_plugin_template');

function load_custom_plugin_template($template) {
    global $post;

    if (!$post) {
        return $template;
    }

    $template_name = get_post_meta($post->ID, '_wp_page_template', true);
    if ($template_name == 'mathandmovement-portal-template.php') {
        $template = plugin_dir_path(__FILE__) . 'templates/mathandmovement-portal-template.php';
    }

    return $template;
}

add_filter('template_include', 'load_custom_plugin_template');







function my_custom_template_plugin_deactivate() {
    $template_dir = get_template_directory();

    $templates = [
        'mathandmovement-portal-template.php' => $template_dir . '/mathandmovement-portal-template.php',
        'header-mathandmovement.php' => $template_dir.'/header-mathandmovement.php',
        'footer-mathandmovement.php' => $template_dir.'/footer-mathandmovement.php'
    ];

    foreach ($templates as $theme_template) {
        if (file_exists($theme_template)) {
            unlink($theme_template);
        }
    }
    //Remove the roles 
    remove_role('student');
    remove_role('educator');
    // remove_role('principal');
}

register_deactivation_hook(__FILE__, 'my_custom_template_plugin_deactivate');

// Admin notice if dependencies are missing
function shortcode_my_account_plugin_admin_notice() {
    if ( ! is_plugin_active( 'advanced-custom-fields/acf.php' ) || ! is_plugin_active( 'sfwd-lms/sfwd_lms.php' ) || ! is_plugin_active( 'h5p/h5p.php' ) ) {
        echo '<div class="error">
                <p>
                    <strong>My Custom Shortcode plugin requires the Advanced Custom Fields, LearnDash, and H5P plugins to be installed and active.</strong>
                </p>
            </div>';
    }
}
add_action('admin_notices', 'shortcode_my_account_plugin_admin_notice');

// Include custom post type files
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/custom-post-types/cpt_affirmations.php';
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/custom-post-types/cpt_faq.php';
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/custom-post-types/cpt_school.php';


//Include Submenu 
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/submenus/school_import_quiz.php';

//Include Scripts and Styles
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/enqueue-scripts-styles/enqueue_admin_scripts.php';
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/enqueue-scripts-styles/enqueue_scripts.php';
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/enqueue-scripts-styles/enqueue_styles.php';

//Include Custom-functions
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/custom-functions/custom_portal_functions.php';

//Register ACFs
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/custom-functions/register-acf.php';

//Add Ajax CAlls
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/custom-functions/ajax-calls.php';

//Add roles
include_once MATHANDMOVEMENT_LEARNMASTER_PATH . 'includes/custom-functions/mathandmovement-roles.php';

// define('CURRENT_URL',get_page_url('mathandmovement-portal-template'));
if (is_page()) {
    $current_template = get_page_template_slug(get_the_ID());
    if ($current_template) {
        define('CURRENT_URL', get_page_url(str_replace('.php', '', $current_template)));
    } else {
        define('CURRENT_URL', get_permalink());
    }
} else {
    define('CURRENT_URL', home_url());
}

add_shortcode( 'math-movement-learn-master', 'shortcode_my_account' );
function shortcode_my_account(){ ?>
    <!-- This Block is to handle all the loading actions ( loader ) -->
        <div class="loader_div" style="display:none;">
            <i class="fa-solid fa-ellipsis fa-beat-fade" style="color: #f16c6c;font-size:10rem"></i>
        </div>  
    <?php
    if(is_user_logged_in()){
        global $wpdb;
        $get_user = new WP_user(get_current_user_id());
        $user_roles = $get_user->roles;
        $user_is_educator = false;
        $educator_has_class = false;
        $educator_has_school = false;
        $educator_has_material = false;
        $educator_has_students = false;
        $educator_add_material_skipped = false;
        $educator_added_students_skiped = false;
        $skipped_to_dash = false;
        $class_archive_status = false; // default

        if(in_array('educator',$user_roles)){
        
        if(!empty(get_user_meta(get_current_user_id(), 'last_selected_class_id', true))){
            $educator_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
        }else{
            $educator_class_id = get_user_meta(get_current_user_id(), 'educator_classes', true);
        }

        //  $educator_all_classes = get_user_meta(get_current_user_id(), 'educator_classes', true);
        //  $educator_class_ids = array_filter(array_map('trim', explode(',', $educator_all_classes)));
        // if (!empty($educator_class_ids)) {
        //     $studentKeysArray = [];
        //     foreach ($educator_class_ids as $educator_class_single_id) {
        //         // Get students associated with the educator's class
        //         $educator_all_students = $wpdb->get_results(
        //             $wpdb->prepare(
        //                 "SELECT user_id 
        //                  FROM {$wpdb->prefix}usermeta 
        //                  WHERE meta_key = %s 
        //                  AND meta_value LIKE %s 
        //                  AND user_id NOT IN (
        //                      SELECT user_id 
        //                      FROM {$wpdb->prefix}usermeta 
        //                      WHERE meta_key = 'student_archive_status' 
        //                      AND meta_value = '1'
        //                  )",
        //                 'classrooms',
        //                 '%' . $wpdb->esc_like($educator_class_single_id) . '%'
        //             )
        //         );

        //         // Add each student's user_id to the list
        //         $studentKeysArray[] = array_map(function ($item) {
        //             return $item->user_id;
        //         }, $educator_all_students);
        //     }

        // //     // Flatten the array of students
        //     $flat_students = array_merge(...$studentKeysArray);
            
        //     if (count($flat_students) > 0){
        //             $educator_has_students = true;
        //         }
        // }


            if($educator_class_id){
                $educator_all_students = $wpdb->get_results(
                $wpdb->prepare(
                        "SELECT user_id 
                        FROM {$wpdb->prefix}usermeta 
                        WHERE meta_key = %s 
                        AND meta_value LIKE %s",
                        'classrooms',
                        $wpdb->esc_like($educator_class_id)
                    )
                );

                $studentKeysArray = array_map(function ($item) {
                    return $item->user_id;
                }, $educator_all_students);

                if (count($studentKeysArray) > 0){
                    $educator_has_students = true;
                }
            }


            $user_is_educator = true;
            if(get_user_meta(get_current_user_id(), 'educator_classes' ,true)){
                $educator_has_class = get_user_meta(get_current_user_id(), 'educator_classes' ,true);
            }else{
               $get_all_arviched_classes = get_user_meta(get_current_user_id(), 'archived_classes' ,true);
               $educator_archived_classes_ids = array_filter(array_map('trim', explode(',', $get_all_arviched_classes)));
                $educator_has_class = $educator_archived_classes_ids;
               
            }
          
            $educator_has_school = get_user_meta(get_current_user_id(), 'educator_school' ,true);
            //$my_teaching_plan_courses_classes = 'my_teaching_plan_courses_' . $educator_class_id;
            if(!empty(get_multiples_classes_teaching_plan_courses(get_current_user_id(), $educator_class_id))){
                $educator_has_material = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $educator_class_id);
            }else{
                $educator_has_material = get_user_meta(get_current_user_id(), 'my_teaching_plan_courses',true);
            }
            $educator_add_material_skipped = get_user_meta(get_current_user_id(),'skipped_add_material',true);
            $educator_added_students_skiped = get_user_meta(get_current_user_id(), 'educator_add_new_student_skipped', true);
            $skipped_to_dash = get_user_meta(get_current_user_id(), 'educator_skipped_to_dash', true);

        }
        
        // elseif(in_array("student", $user_roles)){

        //      $classrooms_id = get_user_meta(get_current_user_id(), 'classrooms', true);
        //     $class_archive_status_stu = 'class_archive_status_' . $classrooms_id;
        //     $class_archive_status = get_user_meta(get_current_user_id(), $class_archive_status_stu, true);

        //     $student_archive_status = get_user_meta(get_current_user_id(),'student_archive_status',true);
        // }
    }


    if (
        !is_user_logged_in() ||
        (
            $user_is_educator && (
                !$educator_has_school ||
                (!$educator_add_material_skipped && !$educator_has_material) ||
                (!$educator_added_students_skiped && !$educator_has_students) ||
                !$skipped_to_dash
            ) 
        )
    ){
        include_once plugin_dir_path(__FILE__) .'shortcode-my-account-files/myaccount-educator-student-login.php';
    }else {

        // if(in_array("student", $user_roles) && ($student_archive_status || $class_archive_status) ){
        //     echo '<div class="dis-student-archived-msg alert alert-warning">Please contact your teacher or school administrator to access this page.</div>';
        // }else
        if(in_array("administrator", $user_roles)){
            echo '<div class="dis-student-archived-msg alert alert-warning">You are a admin. Your screens are under progress..</div>';
        }else{
            $user_meta_table = $wpdb->prefix . "usermeta";
            $user = new WP_user(get_current_user_id());
            $user_roles = $user->roles;
        ?>
            <div class="dashboard_whole_block custom-page-educator-student account_page_custom">
                <?php 
                if(in_array('educator',$user_roles) || in_array("student", $user_roles)){
                    /******************** Dashboard Top menu items ********************************/
                    include_once plugin_dir_path(__FILE__) .'shortcode-my-account-files/myaccount_dashboard_top_items.php';
                }
                if (in_array("educator", $user_roles)) {
                    /******************** Educator Dashboard start here ********************************/
                    include_once plugin_dir_path(__FILE__) .'shortcode-my-account-files/myaccount_educator_dashboard.php';
                }if (in_array("student", $user_roles)) {
                    /******************** Student Dashboard start here ********************************/
                   include_once plugin_dir_path(__FILE__) .'shortcode-my-account-files/myaccount_student_dashboard.php';
                } ?>
            </div>
        <?php
        }
    }
}
