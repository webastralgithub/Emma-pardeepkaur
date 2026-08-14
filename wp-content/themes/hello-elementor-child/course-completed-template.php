<?php /* Template Name: Course Completed Template */ 


global $wpdb;
$current_user_id = get_current_user_id();

// Query usermeta where meta_key starts with 'course_completed_'
$results = $wpdb->get_results( $wpdb->prepare(
    "SELECT meta_key, meta_value, umeta_id
     FROM {$wpdb->usermeta}
     WHERE user_id = %d AND meta_key LIKE %s
     ORDER BY umeta_id DESC",
     $current_user_id, 'course_completed_%'
) );

$course_id = null;

if ( ! empty( $results ) ) {
    // Extract the course ID from the latest meta_key
    $latest_meta = $results[0];
    $course_id = (int) str_replace( 'course_completed_', '', $latest_meta->meta_key );
}

// echo 'User ID: ' . $current_user_id . '<br>';
// echo 'Latest Course ID: ' . $course_id;

$user_role = get_user_by('ID', $current_user_id)->roles[0];

$all_course_url = '';
$redirect_button_text = '';
if($user_role == 'student'){
    $current_id = get_current_user_id();
    $student_selected_class = get_user_meta($current_id, 'multiples_classrooms', true);
    $all_course_url = site_url() .'/?curr-course='.$course_id.'&curr-class='.$student_selected_class;
    $redirect_button_text = 'Return to Dashboard';
}else if($user_role == 'educator'){

    $all_course_url = '';
    $redirect_button_text = '';
    $course_mat_name = get_field('mat_name', $course_id);
    
    if ( $course_mat_name ) {
        $all_course_url = site_url( '/?tab=my_teaching_plan&subtab=courses' );
        $redirect_button_text = 'Return to Courses';

    }
     else {

        $all_course_url = site_url( '/?tab=traning' );
        $redirect_button_text = 'Return to Online Training';
      
   }

}


?>



<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap');

body{
    font-family: "Poppins", sans-serif;
}

            .side_bar .student_sidebar, .custom_header_bar_main, .offcanvas.offcanvas-end, .student-chat-icon{
                display: none;
            }
            body, .parent_div, .account_page_custom, .custom-page-educator-student{background-color: transparent !important;}
            
            .complete-course-bx{max-width: 700px; margin: 50px auto;}
            .complete-course-bx p{margin-bottom: 50px; color: green; font-size: 24px;}
			.complete-course-bx h1{
				font-size: 1.6rem;
				font-weight: 700;
				color: #000;
			}
			.quiz-info a{background-color: #f26c6c; color:#fff; font-weight: 500;transition: opacity .3s ease;justify-content: center; align-items: center; line-height: 1.25em; border-radius: 12px; font-size: 14px; max-width: 260px; padding: 15px 10px; display:flex; width:100%; text-transform: uppercase;text-decoration: none; margin-top: 20px;}
			.spacing-r{padding:0px 5px;}
			
        </style>
            <div class="complete-course-bx"> 
           
          
                <div class="quiz-info" style="text-align: center;"> 
                <h1>Great work — you’ve completed this course!</h1>
                <div class="d-flex justify-content-center align-items-center" style="justify-content: center; display: flex;"><a href="<?php echo $all_course_url; ?>"><span class="ld-icon ld-icon-arrow-left" style="
    font-size: 20px;
"><</span> <span class="spacing-r"><?php echo $redirect_button_text; ?></span></a></div>

                </div>
            
         
            </div>