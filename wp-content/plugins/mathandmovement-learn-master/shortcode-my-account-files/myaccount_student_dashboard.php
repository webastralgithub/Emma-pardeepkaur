<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$current_id = get_current_user_id();
$student_data = get_userdata($current_id);
$stu_multiple_classes_id = get_user_meta($current_id, 'classrooms', true);
$student_multiple_classes = array_filter(array_map('trim', explode(',', $stu_multiple_classes_id)));
$current_course_id = isset($_GET['curr-course']) ? $_GET['curr-course'] : null;

if(isset($_GET['curr-class'])){
    $student_class = $_GET['curr-class'];
}else{
    $student_class = get_user_meta($current_id, 'multiples_classrooms', true);
}

$student_class_data = get_term($student_class);
$educator_id = get_user_meta($current_id, 'educator_id', true);
$last_name = get_user_meta($educator_id, 'last_name', true);
$salutation = get_user_meta($educator_id, 'educator_salutation', true);
$educator_name = $salutation.' '.$last_name;

$student_courses_str_check = is_course_assigned_to_class_for_student($educator_id, $student_class);
$student_courses = explode(',',$student_courses_str_check);
sort($student_courses);

$sub_terms = get_term_children($student_class_data->term_id,$student_class_data->taxonomy);
$student_grade = strtolower(get_term( $sub_terms[0], $student_class_data->taxonomy)->name); 

if(isset($_GET['curr-course'])){
    $selected_student_course = $_GET['curr-course'];

}else{
    $selected_student_course = $student_courses[0];
} 

$student_profile_img = get_user_meta(get_current_user_id(),'student_profile_img',true);
if($student_profile_img){
    $profile_url = MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.$student_profile_img;
}else{
    $profile_url = MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/default-profile-student.png';
}

$educator_profile_image = get_user_meta($educator_id, 'educator_class_profile_icon', true);
$attachment_url = MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . $educator_profile_image;
if(!$attachment_url){
    $attachment_url = MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/default_logo_teacher.png';
}

$_SESSION['assessment-type'] = 'ques-of-day'; 
$post_type = 'affirmation';
$transient_key = 'daily_random_post_' . $post_type;
$random_post_id = get_transient($transient_key);

if (!$random_post_id) {
    $args = array(
        'post_type' => $post_type,
        'orderby' => 'rand'
    );

    $random_post = new WP_Query($args);

    if ($random_post->have_posts()) {
        $random_post->the_post();
        $random_post_id = get_the_ID();
        set_transient($transient_key, $random_post_id, 86400);
    }

    wp_reset_postdata();
}

?>

<div class="parent_div student_dashboard">
    <?php 
    $current_class_id = !empty($_GET['curr-class'])
        ? sanitize_text_field($_GET['curr-class'])
        : get_user_meta($current_id, 'multiples_classrooms', true);


    $class_archive_key = 'class_archive_status_' . $current_class_id;
    $class_archive_status = get_user_meta($current_id, $class_archive_key, true);

    $student_archive_key = 'student_archive_status_' . $current_class_id;
    $student_archive_status = get_user_meta($current_id, $student_archive_key, true);

    if (empty($student_archive_status)) {
        $student_archive_status = get_user_meta($current_id, 'student_archive_status', true);
    }
    $class_archive_statuses = [];
    foreach ($student_multiple_classes as $class_id) {
        $class_status = get_user_meta($current_id, 'class_archive_status_' . $class_id, true);
        $student_status = get_user_meta($current_id, 'student_archive_status_' . $class_id, true);
        if (empty($student_status)) {
            $student_status = get_user_meta($current_id, 'student_archive_status', true);
        }
        $class_archive_statuses[$class_id] = [
            'class_archive_status' => $class_status,
            'student_archive_status' => $student_status
        ];
    }

    if(!isset($_GET['tab']) || $_GET['tab'] != 'single-assessment-tab'): ?>
	<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasNavbar2" aria-labelledby="offcanvasNavbar2Label">
        <div class="side_bar student_sidebar">
            <img id="student-profile-image-main" class='user_profile' src="<?php echo $profile_url; ?>">
            <div id="user_display_name" data-info= "<?php echo $current_id;?>" class="student_name">
                <?php echo $student_data->display_name; ?>
            </div>
           <?php 
            if(!isset($_GET['tab']) || $_GET['tab'] != 'feedback'): ?>
            <div class="student_class_name">
                     <div class="multiple_classroom_data student-side">
                    <select id="student_change_classroom" class="form-select">
                            <option selected disabled>Select class</option>
                            <?php 
                            foreach ($student_multiple_classes as $multiple_class_id) {
                                $single_class_data = get_term($multiple_class_id);

                                $class_status = get_user_meta($current_id, 'class_archive_status_' . $multiple_class_id, true);
                                $student_status = get_user_meta($current_id, 'student_archive_status_' . $multiple_class_id, true);

                                if (empty($student_status)) {
                                    $student_status = get_user_meta($current_id, 'student_archive_status', true);
                                }

                                if ($class_status || $student_status) {
                                    continue;
                                }
                            ?>
                                <option 
                                    <?php echo ($student_class == $single_class_data->term_id) ? 'selected' : ''; ?> 
                                    value='<?php echo $single_class_data->term_id; ?>'>
                                    <?php echo ucwords($single_class_data->name); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
            </div>
               <?php if (!$student_archive_status && !$class_archive_status): ?>
                <div class="student_select_course">
                    <select class="form-select" id="student_dash_change_course">
                        <option selected disabled>Select course</option>
                        <?php
                        if(!empty($student_courses) && $student_courses_str_check){
                            $course_count = 1;
                            foreach($student_courses as $course){
                                ?>
                               <option 
                                <?php 
                                    $curr_course = isset($_GET['curr-course']) ? $_GET['curr-course'] : ''; 
                                    $course = isset($course) ? $course : ''; 
                                    $course_count = isset($course_count) ? $course_count : 0;

                                    if ($curr_course == $course) { 
                                        echo "selected"; 
                                    } elseif ($course_count == 1) { 
                                        echo "selected"; 
                                    } 
                                ?> 
                                value="<?php echo $course; ?>">
                                <?php echo get_field("mat_name", $course); ?>
                            </option>
                            <?php $course_count++; 
                            } 
                        } ?>
                    </select>
                </div>
            <?php
             endif; 
            endif; ?>
        </div>
		</div>
    <?php 
    endif; ?>

    <?php /****************** STUDENT HOME TAB  ****************/ ?>
    <?php 
    if($student_archive_status || $class_archive_status){
            echo '<div class="dis-student-archived-msg alert alert-warning arcvied-class-educator">You do not have access to this Class.</div>';
    } else {
    if(!isset($_GET['tab']) || $_GET['tab'] == 'home'): 
    
    /******************** GET CONTENT IDs **********************/

    $course_pre_post_content_ids = single_student_get_content_ids_by_assessment('pre-post',$selected_student_course,'');
    ?>

    <div class="tabcontent" id="home">
        <div class="content_page">
            <div class="student_welcome_msg">
                <h4>Welcome back, <?php echo $student_data->display_name; ?>! <br> Let's have fun learning today.</h4>
            </div>
    
            <?php
            
                $get_quesDay_cls_id = 'quesDay_'. $student_class;
                $get_quesDayDate_cls_id = 'quesDayDate_'. $student_class;
                $lastquesDay = get_user_meta($current_id, $get_quesDay_cls_id, true);
                $lastquesDayDate = get_user_meta($current_id, $get_quesDayDate_cls_id, true);

                if (is_numeric($lastquesDayDate)) {
                    $assigned__date = date("Y-m-d", intval($lastquesDayDate));
                } else {
                    $assigned__date = $lastquesDayDate ? date("Y-m-d", strtotime($lastquesDayDate)) : '';
                }
                $currentDate = date("Y-m-d");

                $assigned__ques_day = $assigned__date !== $currentDate ? false : true;
                $question_result_table = $wpdb->prefix . 'funmath_questions_results';

                if($assigned__ques_day){

                        $attempted__ques_day = $wpdb->get_var(
                            $wpdb->prepare(
                                "SELECT COUNT(*)
                                FROM $question_result_table
                                WHERE DATE(submitted_date) = %s AND user_id = %d AND content_id = %d AND question_assessment_type = %s",
                                date('Y-m-d',$lastquesDayDate),
                                $current_id,
                                $lastquesDay,
                                'ques-of-day'
                            )
                        );

                        $question_day_history = $wpdb->prefix . 'question_of_day_history';
                        $question_details = $wpdb->get_row(
                            $wpdb->prepare(
                                "SELECT *
                                FROM $question_day_history
                                WHERE content_id = %d AND DATE(assigned_date) = %s",
                                $lastquesDay,
                                date('Y-m-d',$lastquesDayDate),
                            )
                        ); 
                        $ques__day__title = rtrim($question_details->question_title, '*');     

                        if (strpos($question_title, '*') !== false) {
                            $question_title = str_replace('*', '<span class="transform-fill-line">_</span>', $question_title);
                        }
                } ?>

                <div class="question_of_the_day_main">
                    <div class="question_of_the_day">
                        <div class="question_content">                      
                            <div class="question_box_student">
                                <h5>Question of the Day</h5>
                                <p><?php echo $assigned__ques_day ? $ques__day__title : 'Question not assigned.';?></p>
                            </div>
                            <?php echo $assigned__ques_day ?
                                '<div ' . ($attempted__ques_day ? 'style="background-color: #4CAF50"' : null) . ' class="send_question_student">
                                    <button '.(!$attempted__ques_day ? 'onclick="showQuesOfDayModal()"' : null) . ' class="send_question_btn_student">' . ($attempted__ques_day ? 'ALREADY SUBMITTED' : 'ATTEMPT NOW') . '</button>
                                </div>' : null;
                            ?>

                        </div>
                    </div>
                    <div class="i_affrimation_msg">
                        <?php
                        if ($random_post_id) {
                            $affirmation = get_post($random_post_id);
                            $thumbnail_id = get_post_meta($random_post_id, '_thumbnail_id', true);
                        }
                        if(isset($thumbnail_id)){
                            echo wp_get_attachment_image($thumbnail_id, 'thumbnail'); 
                        }
                        ?>
                    </div>
                </div>
            
                <h4>My Assignments</h4>
                <?php  
                if(isset($_GET['curr-course'])){
                    $selected_student_course = $_GET['curr-course'];
                }else{
                    $selected_student_course = $student_courses[0];
                }

            
            /******************** FUNCTION TO CHECK ASSESSMENT STATUS **********************/

            function check_assessments_status($content_ids, $assessment, $student_class) {
                global $wpdb;
                $completed_count = 0;
                
                if (!empty($content_ids) && $assessment) {

                    $content_ids = array_map('intval', $content_ids);

                    $user_id = get_current_user_id();
                    
                    $placeholders = implode(',', array_fill(0, count($content_ids), '%d')); // Generate placeholders for content_ids
                    
                    $query = "
                        SELECT COUNT(*) 
                        FROM {$wpdb->prefix}funmath_questions_results 
                        WHERE user_id = %d 
                        AND class_id = %d 
                        AND question_assessment_type = %s 
                        AND content_id IN ($placeholders)
                    ";
                    
                    $prepared_query = $wpdb->prepare($query, $user_id, $student_class, $assessment, ...$content_ids);
                    
                    $completed_count = $wpdb->get_var($prepared_query);
                }
                
                $total_content_count = count($content_ids);

                if ($total_content_count) {
                    $assCompletionPercentage = (int)(($completed_count / $total_content_count) * 100);
                } else {
                    $assCompletionPercentage = 0;
                }

                if ($completed_count == 0) {
                    return array('class' => 'status_msg_color_red', 'status' => 'not_started', 'status_msg' => 'Not Started!', 'assCompletionPercentage' => 0);
                } elseif ($completed_count < $total_content_count && $completed_count >= 1) {
                    return array('class' => 'status_msg_color_yellow', 'status' => 'in_progress', 'status_msg' => 'In Progress!', 'assCompletionPercentage' => $assCompletionPercentage);
                } else {
                    return array('class' => 'status_msg_color_green', 'status' => 'completed', 'status_msg' => 'Completed!', 'assCompletionPercentage' => $assCompletionPercentage);
                }
            }

            $pre_assessment_status_check = check_assessments_status($course_pre_post_content_ids,'pre_assessment', $student_class);


          

            $course_progress = learndash_course_status($selected_student_course,$current_id,true);
            $user_course_progress = learndash_user_get_course_progress( $current_id, $selected_student_course);
            $course_lessons = learndash_get_course_lessons_list($selected_student_course);
            $incomplete_lesson_permalink = '';
            // Check if course is "in_progress"
            if ($course_progress === 'in_progress' && !empty($course_lessons)) {
                if (!empty($user_course_progress['lessons'])) {
                    foreach ($course_lessons as $lesson) {
                        $lesson_id = $lesson['post']->ID;

                        // Check if lesson is not completed
                        if (empty($user_course_progress['lessons'][$lesson_id])) {
                            // Get permalink of the first incomplete lesson
                            $incomplete_lesson_permalink = get_permalink($lesson_id); 
                            break;
                        }
                    }
                }
            }

            if(isset($user_course_progress['total']) && (int)$user_course_progress['total'] != 0):
                $user_course_progress_percentage = ((int)$user_course_progress['completed'] / (int)$user_course_progress['total']) * 100;
            else:
                $user_course_progress_percentage = 0;
            endif;

            if($course_progress =="in_progress"){
                $course_progress_class = "status_msg_color_yellow";
            }elseif($course_progress =="completed"){
                $course_progress_class = "status_msg_color_green";
            }elseif($course_progress =="not_started"){
                $course_progress_class = "status_msg_color_red";
            }

            $course_status_check = array('assCompletionPercentage'=>$user_course_progress_percentage,'status' => $course_progress,'status_msg'=> ucwords(str_replace('_', ' ', $course_progress)).'!');
            if ($course_progress === 'in_progress' && !empty($incomplete_lesson_permalink)) {
                $course_permalink = $incomplete_lesson_permalink;
            } else {
                $course_permalink = get_permalink($selected_student_course);
            }



            $post_assessment_status_check = check_assessments_status($course_pre_post_content_ids,'post_assessment', $student_class);
            
            if(!empty($student_courses) && $student_courses_str_check):?>
                <div class="your_courses">
                    <div class="assessments_content">
                        <p id="assessment_quiz_title_tab_pre" data-class-id="<?php echo $student_class; ?>" data-info='<?php echo json_encode($course_pre_post_content_ids);?>' class="assessment_quiz_title_tab" data-assessment_name="pre_assessment" data-assessment_status="<?php echo $pre_assessment_status_check['status'];?>" data-last_attempted="<?php echo get_user_meta( get_current_user_id(),$selected_student_course."_pre_assessment"."_".$student_class, true ) ? get_user_meta( get_current_user_id(),$selected_student_course."_pre_assessment"."_".$student_class, true ):0;?>">Pre-Assessment</p>

                        <div class="assessments_circle_progress">
                            <span class="progress-value">0%</span>
                            <span class="progress-value-num"><?php echo $pre_assessment_status_check['assCompletionPercentage'];?></span>
                        </div>

                        <div class="assessment_status <?php echo $pre_assessment_status_check['class'];?>"><?php echo $pre_assessment_status_check['status_msg'];?></div>
                    </div>

                    <div class="assessments_content"  data-course_url="<?php echo $course_permalink; ?>">
                        <p id="assessment_quiz_title_tab_course" data-class-id="<?php echo $student_class; ?>" class="assessment_quiz_title_tab " data-assessment_name="course" data-assessment_status="<?php echo $course_status_check['status'];?>">My Course</p>

                        <div class="assessments_circle_progress">
                            <span class="progress-value">0%</span>
                            <span class="progress-value-num"><?php echo $course_status_check['assCompletionPercentage'];?></span>
                        </div>

                        <div class="assessment_status <?php echo $course_progress_class;?>"><?php echo $course_status_check['status_msg'];?></div>
                    </div>

                    <div class="assessments_content">
                        <p id="assessment_quiz_title_tab_post" data-class-id="<?php echo $student_class; ?>" class="assessment_quiz_title_tab" data-assessment_name="post_assessment" data-info='<?php echo json_encode($course_pre_post_content_ids);?>' data-assessment_status="<?php echo $post_assessment_status_check['status'];?>" data-last_attempted="<?php echo get_user_meta( get_current_user_id(),$selected_student_course."_post_assessment"."_".$student_class, true ) ? get_user_meta( get_current_user_id(),$selected_student_course."_post_assessment"."_".$student_class, true ):0;?>">Post-Assessment</p>

                        <div class="assessments_circle_progress">
                            <span class="progress-value">0%</span>
                            <span class="progress-value-num"><?php echo $post_assessment_status_check['assCompletionPercentage'];?></span>
                        </div>

                        <div class="assessment_status <?php echo $post_assessment_status_check['class'];?>"><?php echo $post_assessment_status_check['status_msg'];?></div>
                    </div>
                </div>
            <?php
            else: ?>
                <div class="student_material_not_found"> <i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <p>Material Not found. please contact your educator. </p></div>
            <?php 
            endif; ?>
            <h4>Yearly Assignments</h4>
            <?php

            $beg_assessment_status = 'beg_assessment_status_' .$student_class;
            $mid_assessment_status = 'mid_assessment_status_' .$student_class;
            $end_assessment_status = 'end_assessment_status_' .$student_class;

            $course_beg_assessment_assign_status = get_user_meta( $educator_id, $beg_assessment_status, true );
            $course_mid_assessment_assign_status = get_user_meta( $educator_id, $mid_assessment_status, true );
            $course_end_assessment_assign_status = get_user_meta( $educator_id, $end_assessment_status, true );
    
             /******************** GET CONTENT IDs **********************/
             $course_beg_mid_end_content_ids = single_student_get_content_ids_by_assessment('beg-mid-end','',$student_grade);

            /************************************ */
            $beg_assessment_status_check = check_assessments_status($course_beg_mid_end_content_ids,'beg_year', $student_class);
            $mid_assessment_status_check = check_assessments_status($course_beg_mid_end_content_ids,'mid_year', $student_class);
            $end_assessment_status_check = check_assessments_status($course_beg_mid_end_content_ids,'end_year', $student_class);

            ?>
            <div class="your_courses">
                <div class="assessments_content">
                    <p id="assessment_quiz_title_tab_beg" data-class-id="<?php echo $student_class; ?>" class="assessment_quiz_title_tab" data-info='<?php echo json_encode($course_beg_mid_end_content_ids);?>'  data-assign_status= "<?php echo $course_beg_assessment_assign_status;?>" data-assessment_name="beg_year" data-assessment_status="<?php echo $beg_assessment_status_check['status'];?>" data-last_attempted="<?php echo get_user_meta( get_current_user_id(),get_current_user_id()."_beg_year"."_".$student_class, true ) ? get_user_meta( get_current_user_id(),get_current_user_id()."_beg_year"."_".$student_class, true ):0;?>">Beginning of the Year</p>

                    <div class="assessments_circle_progress">
                        <span class="progress-value">0%</span>
                        <span class="progress-value-num"><?php echo $beg_assessment_status_check['assCompletionPercentage'];?></span>
                    </div>

                    <div class="assessment_status <?php echo $beg_assessment_status_check['class'];?>"><?php echo $beg_assessment_status_check['status_msg'];?></div>
                </div>
                <div class="assessments_content">
                    <p id="assessment_quiz_title_tab_mid" data-class-id="<?php echo $student_class; ?>" data-assign_status= "<?php echo $course_mid_assessment_assign_status;?>" class="assessment_quiz_title_tab" data-info='<?php echo json_encode($course_beg_mid_end_content_ids);?>' data-assessment_name="mid_year" data-assessment_status="<?php echo $mid_assessment_status_check['status'];?>" data-last_attempted="<?php echo get_user_meta( get_current_user_id(),get_current_user_id()."_mid_year"."_".$student_class, true ) ? get_user_meta( get_current_user_id(),get_current_user_id()."_mid_year"."_".$student_class, true ):0;?>">Mid-Year</p>

                    <div class="assessments_circle_progress">
                        <span class="progress-value">0%</span>
                        <span class="progress-value-num"><?php echo $mid_assessment_status_check['assCompletionPercentage'];?></span>
                    </div>


                    <div class="assessment_status <?php echo $mid_assessment_status_check['class'];?>"><?php echo $mid_assessment_status_check['status_msg'];?></div>
                </div>
                <div class="assessments_content">
                    <p id="assessment_quiz_title_tab_end" data-class-id="<?php echo $student_class; ?>" data-assign_status= "<?php echo $course_end_assessment_assign_status;?>" class="assessment_quiz_title_tab" data-info='<?php echo json_encode($course_beg_mid_end_content_ids);?>' data-assessment_name="end_year" data-assessment_status="<?php echo $end_assessment_status_check['status'];?>" data-last_attempted="<?php echo get_user_meta( get_current_user_id(),get_current_user_id()."_end_year"."_".$student_class, true ) ? get_user_meta( get_current_user_id(),get_current_user_id()."_end_year"."_".$student_class, true ):0;?>">End of the Year</p>

                    <div class="assessments_circle_progress">
                        <span class="progress-value">0%</span>
                        <span class="progress-value-num"><?php echo $end_assessment_status_check['assCompletionPercentage'];?></span>
                    </div>
                    <div class="assessment_status <?php echo $end_assessment_status_check['class'];?>"><?php echo $end_assessment_status_check['status_msg'];?></div>
                </div>
            </div>
        </div>
        <div class="right_sidebar"></div>
    </div>
    <?php 
    endif;?>

    <?php /****************** STUDENT MOVEMENT BREAK TAB  ****************/ ?>
    <?php 
    if(isset($_GET['tab']) && $_GET['tab'] == 'movement-break'): ?>

        <div class="tabcontent" id="daily_affirmation">
            <div class="content_page">
                <?php
                $current_user_id = get_current_user_id();
                $educator_related_id = get_user_meta($current_user_id, 'educator_id', true);
                $classroom_id = $student_class;

                // Step 1: Get current user's resource videos
                $student_resource_videos = 'resource_video_' . $classroom_id;
                $single_resource_video = get_user_meta($current_user_id, $student_resource_videos, true);
                
                // Step 2: Get educator's all resource videos
                 $all_resource_videos_class = 'all_resource_videos_' . $classroom_id;
                $educator_videos = get_user_meta($educator_related_id, $all_resource_videos_class, true);
                // Normalize both to arrays
                $single_resource_video = (is_array($single_resource_video)) ? array_filter($single_resource_video) : [$single_resource_video];
                $educator_videos = (is_array($educator_videos)) ? array_filter($educator_videos) : [$educator_videos];
                
                // Step 3: Check if student has any of the educator's assigned videos
                $has_assigned_video = false;
                foreach ($single_resource_video as $video) {
                    if (in_array($video, $educator_videos)) {
                        $has_assigned_video = true;
                        break;
                    }
                }
                
                // Step 4: If no assigned video found, assign educator videos to student
                if (!$has_assigned_video) {
                    // Update user's resource_video with educator's videos
                    $student_resource_videos = 'resource_video_' . $classroom_id;
                    update_user_meta($current_user_id, $student_resource_videos, $educator_videos);
                    $get_resource_video = $educator_videos;
                } else {
                    $get_resource_video = $single_resource_video;
                }
                
                // Final normalization
                if (empty($get_resource_video) || (is_array($get_resource_video) && count(array_filter($get_resource_video)) === 0)) {
                    $get_resource_video = [];
                } elseif (!is_array($get_resource_video)) {
                    $get_resource_video = [$get_resource_video];
                }
             
            
                if ($random_post_id) {
                $affirmation = get_post($random_post_id);
                $thumbnail_id = get_post_meta($random_post_id, '_thumbnail_id', true); 
      
                ?>

                <div class="affirmation-positive">
                    <div class="affirmation-positive-text">
                        <h3>Today's Positive Affirmation is</h3>
                        <h2><?php echo $affirmation->post_title;?></h2>
                        <P><?php echo $affirmation->post_content;?></P>
                        <br>
                    </div>
                    <div class="affirmation-positive-img">
                        <?php echo wp_get_attachment_image($thumbnail_id, 'thumbnail');?>
                    </div>
                </div>

                 <?php
                    wp_reset_postdata();
                } ?>

            <div class="affirmation-break-video">
                <?php if (!empty($get_resource_video)) { ?>
                    <div class="video_section student-movement-video_section">
                        <h3>Time for a Brain Break! Press Play to Begin!</h3>
                        <div class="video_section_inner">
                            <div class="right_video_section" id="right_video_section">
                                <?php 
                                $get_selected_video = get_user_meta($current_user_id, 'selected_movement_video', true);
                                $src = $get_selected_video ?: $get_resource_video[0]['video_url'];
                                ?>
                                <div class="video-container-16-9" style="height:0px;padding-bottom:56.4%;position:relative;width:100%;"> 
                                    <iframe id="right_video_iframe2" class="movement-break" src="<?php echo esc_url($src); ?>" title="Vimeo video player" frameborder="0" scrolling="no" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                                </div>
                            </div>

                            <hr>

                            <div class="left_video_section">
                                <div class="left_video_slider">
                                    <?php
                                    foreach ($get_resource_video as $item) {
                                        if (!empty($item['video_url']) && !empty($item['image_url'])) {
                                            echo '
                                            <div class="student_all_videos" data-video-url="' . esc_url($item['video_url']) . '" data-image-url="' . esc_url($item['image_url']) . '" data-student-id="' . $current_user_id . '">
                                                <img src="' . esc_url($item['image_url']) . '" class="thumb-v">
                                                <img src="/wp-content/plugins/mathandmovement-learn-master/assets/img/play-thumb-over.svg" alt="play" class="play-over">
                                                <img src="/wp-content/plugins/mathandmovement-learn-master/assets/img/play-v.svg" alt="play" class="thumb-player-icons">
                                            </div>';
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } else { ?>
                    <div class="break-movement-no-videos">
                        <h3>More movements coming soon!</h3>
                    </div>
                <?php } ?>
            </div>

            </div>
        </div>

        <?php /****************** STUDENT AFFIRMATION MODAL  ****************/ ?>
        <div class="modal fade" id="affirmation-image-modal" tabindex="-1" aria-labelledby="affirmation-image-modalLabel" aria-hidden="true">
            <div class="modal-dialog affirmation_img_custom">
                <div class="modal-content affirmation_centent_custom">
                    <div class="modal-header">
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body affirmation_body_custom">
                        <img id="modal-image-affirmation" src="" data-affirmation_name="">
                    </div>
                    <div id="custom_text_affirmative_block" class="custom_text_affirmative">
                        <p>Do you want add this affirmation on your Home Screen?</p>
                    </div>
                    <div id="arrirmative_custom_btns_block" class="arrirmative_custom_btns">
                        <button type="button" id="affirmation_modal_conf" class="btn btn-primary affirmation_custom_confirm_btn" >Confirm</button>
                        <button type="button" class="btn btn-secondary affirmation_custom_close_btn" data-bs-dismiss="modal">Cancel</button>
                    </div>
                </div>
            </div>
        </div>
    <?php 
    endif;
    ?>


    <?php /****************** COMPLETED COURSES PAGE TAB  ****************/ ?>
        <?php 
        if(isset($_GET['tab']) && $_GET['tab'] == 'completed-courses'): 
        $get_completed_course_id = isset($_GET["course_id"]) ? $_GET["course_id"] : '';
        ?>
    
    <style>
            .side_bar .student_sidebar, .custom_header_bar_main, .offcanvas.offcanvas-end, .student-chat-icon{
                display: none;
            }
            body, .parent_div, .account_page_custom, .custom-page-educator-student{background-color: transparent !important;}
            
            .complete-course-bx{max-width: 700px; margin: 50px auto; text-align: center;}
            .complete-course-bx p{margin-bottom: 50px; color: green; font-size: 24px;}
			.complete-course-bx h1{
				font-size: 1.6rem;
				font-weight: 700;
				color: #000;
			}
			.quiz-info a{background-color: #f26c6c; color:#fff; font-weight: 500;transition: opacity .3s ease;justify-content: center; align-items: center; line-height: 1.25em; border-radius: 12px; font-size: 15px; max-width: 260px; padding: 15px 10px; display:flex; width:100%; text-transform: uppercase;}
			.spacing-r{padding:0px 5px;}
			
        </style>
            <div class="complete-course-bx"> 
           
          
                <div class="quiz-info"> 
                <h1>Great work — you’ve completed this course!</h1>
                <div class="d-flex justify-content-center align-items-center"><a href="/?curr-course=<?php echo urlencode($get_completed_course_id); ?>"><span class="ld-icon ld-icon-arrow-left"></span> <span class="spacing-r">Return to Dashboard</span></a></div>

                </div>
            
         
            </div>

        <?php 
        endif; ?>

    <?php /****************** STUDENT HELP TAB  ****************/ ?>
    <?php 
    if(isset($_GET['tab']) && $_GET['tab'] == 'student_help'): ?>

    <div class="tabcontent" id="help">
        <div class="content_page">
            <div class="help_chat_box">
                <h2>Need Help? Message <?php echo $educator_name;?></h2>
                <?php 
                global $wpdb;
                $current_student_id = $current_id;
                $educator_id = get_user_meta($current_id, 'educator_id', true);
                $query = "
                    SELECT *
                    FROM {$wpdb->prefix}funmath_chat
                    WHERE (sender_id = %d AND receiver_id = %d)
                    OR (sender_id = %d AND receiver_id = %d)
                    AND class_id = %d
                    ORDER BY timestamp DESC LIMIT 5;
                ";

                $chat_history = $wpdb->get_results(
                    $wpdb->prepare($query, $current_student_id, $educator_id, $educator_id, $current_student_id, $student_class),
                    ARRAY_A
                ); ?>
                <div id="educator-main-chat-container" class="chat_bw_person">
                    <?php 
                    if(count($chat_history)>=5):
                        echo '<div class="load-more-msgs" id="load-more-msgs-block"> 
                                <span>
                                    <i class="fa fa-refresh"></i> Fetch older messages
                                </span>
                            </div>';
                    endif; ?>
                    <?php
                    for($i=count($chat_history)-1;$i>=0;$i--) {
                        if($chat_history[$i]['sender_id'] == $current_student_id){ ?>
                            <div class="second_person_chat">
                                <div class="second_person_msg">
                                    <p><?php echo $chat_history[$i]['message_content'];?></p>
                                </div>
                                <span class="second_person_chat_time"><?php echo formatTimestamp($chat_history[$i]['timestamp']);?></span>
                            </div>
                        <?php 
                        }elseif($chat_history[$i]['sender_id'] == $educator_id){ ?>
                            <div class="first_person_chat">
                                <div class="first_person_msg">
                                    <p><?php echo $chat_history[$i]['message_content']; ?></p>
                                </div>
                                <span class="first_person_chat_time"><?php echo formatTimestamp($chat_history[$i]['timestamp']);?></span>
                            </div>
                        <?php }
                    }
                    ?>
                </div>
				<div class="message-input frame_message-input">
                    <div class="wrap frame_message-input_wrap">
                <input id="student_help_msg" class="help_message" type="text" placeholder="type your message here">
                <button id="help_msg_send_button" class="help_message_sender"><i class="fa fa-paper-plane" aria-hidden="true"></i></button>
            </div>
			 </div>
        </div>
        </div>
    </div>

    <?php 
    endif; 
    ?>

    <?php /****************** STUDENT CHAT WITH US ICON  ****************/ ?>
    <?php 
    $get_site_url = site_url();
    if($get_site_url && (!isset($_GET['tab']) || $_GET['tab'] != 'student_help')):    ?>

        <div class="student-chat-icon" id="student-chatIcon">
            <span>&#128172;</span>
        </div>

        <?php /****************** STUDENT CHAT WITH POPUP WINDOW  ****************/ ?>
        <div class="student-chat-box" id="student-chatBox">
            <div class="student-chat-header">
                <?php
                $feedback_table_name = $wpdb->prefix . 'students_assessments_feedback'; 
                $sql = "
                SELECT * FROM $feedback_table_name 
                WHERE educator_id = %d 
                AND student_id = %d 
                AND seen = %d
                ORDER BY created_at DESC
                LIMIT 9
                ";
                $query = $wpdb->prepare($sql,$educator_id,$current_id, 1);
                $existing_record = $wpdb->get_results($query); ?>
                    <div class="bulletin_chat_board">
                        <div class="bulletin-board__top-section">
                            <h3>Bulletin Board</h3>
                            <button onclick="handleViewAllNotes()">VIEW ALL NOTES</button>
                        </div>
                        <div class="bulletin_chat">
                            <?php 
                            $questionTitle = 'Question #';
                            foreach($existing_record as $record): 
                                $assessment_results = $wpdb->get_results(
                                        $wpdb->prepare(
                                        "SELECT * FROM {$wpdb->prefix}h5p_contents WHERE id = %d",
                                        $record->assessment_id
                                        )
                                );
                                // Check if results are not empty and get the title
                                if (!empty($assessment_results)) {
                                    $questionTitle = $assessment_results[0]->title; // Assuming 'title' is the column name
                                }

                                if (!empty($record->question_post_id)) {
                                    $post = get_post((int)$record->question_post_id);
                                    $questionTitle = $post->post_title; // Assuming 'title' is the column name
                                }

                                $feedback = fun_m_shorten_text($record->educator_feedback);

                                if($record->assessment_type == 'course'):

                                    $course_name = get_field( "mat_name", $record->course_id );
                                    $lesson_id = learndash_get_lesson_id( $record->quiz_post_id, $record->course_id );
                                    $lesson_name = get_the_title($lesson_id);
                                    $questionLabel = $course_name .' : '. $lesson_name;

                                elseif($record->assessment_type == 'mat-pre-post'):

                                    $content_id = $record->assessment_id; 
                                    $meta_key = 'course_id';
                                    $table_name = $wpdb->prefix . 'custom_h5p_questions_metadata';
                                    $meta_value = $wpdb->get_var( $wpdb->prepare(
                                        "SELECT meta_value FROM $table_name WHERE meta_key = %s AND content_id = %d",
                                        $meta_key, $content_id
                                    ) );
                                    $record->course_id = $meta_value;

                                    if($record->assessment_result_type == 'pre_assessment'):
                                        $questionLabel = 'Pre-Assessment';
                                    elseif($record->assessment_result_type == 'post_assessment'):
                                        $questionLabel = 'Post-Assessment';
                                    endif;

                                elseif($record->assessment_type == 'assessment'):

                                    if($record->assessment_result_type == 'beg_year'):
                                        $questionLabel = 'Beginning of the Year Assessment';
                                    elseif($record->assessment_result_type == 'mid_year'):
                                        $questionLabel = 'Middle of the Year Assessment';
                                    elseif($record->assessment_result_type == 'end_year'):
                                        $questionLabel = 'End of the Year Assessment';
                                    endif;

                                endif; ?>
                            <div class="bulletin_chat_box"  onclick="handleClickBulletinBoard(<?php echo htmlspecialchars(json_encode($record), ENT_QUOTES, 'UTF-8'); ?>)">
                                <h4><?php echo $questionLabel;?></h4>
                                <p><?php echo $questionTitle;?></p>
                                <p><?php echo $feedback;?></p>
                            </div>
                            <?php 
                            endforeach; ?>
                        </div>
                        <div class="bulletin_slider_dots"></div>
                    </div>
                <?php 
                // endif; ?>
                <div id="student_educator_chat_popup" class="message_your_teacher">
                <div class="student_chat_popup_heading"><h3>Message Your Teacher</h3></div>
                    <?php 
                    global $wpdb;
                    $current_student_id = $current_id;
                    $educator_id = get_user_meta($current_id, 'educator_id', true);

                    $query = "
                        SELECT *
                        FROM {$wpdb->prefix}funmath_chat
                        WHERE (sender_id = %d AND receiver_id = %d)
                        OR (sender_id = %d AND receiver_id = %d)
                        ORDER BY timestamp DESC LIMIT 5;
                    ";

                    $chat_history = $wpdb->get_results(
                        $wpdb->prepare($query, $current_student_id, $educator_id, $educator_id, $current_student_id),
                        ARRAY_A
                    );
                    
                    if(count($chat_history) >= 5):
                        echo '<div class="load-more-msgs" id="load-more-msgs-block-pop-up"> 
                            <span>
                                <i class="fa fa-refresh"></i> Fetch older messages
                            </span>
                        </div>';
                    endif; 
                    for($i=count($chat_history)-1;$i>=0;$i--) {
                        if($chat_history[$i]['sender_id'] == $current_student_id){ ?>
                            <div class="student_chat">
                                <div class="student_message">
                                    <div class="msg_n_time_student">
                                        <h4>You</h4>
                                        <span><?php echo formatTimestamp($chat_history[$i]['timestamp']);?></span>
                                    </div>
                                    <p><?php echo $chat_history[$i]['message_content'];?></p>
                                </div>

                                <div class="student_img">
                                    <img src="<?php echo $profile_url;?>" alt="">
                                </div>
                            </div>
                        <?php 
                        }elseif($chat_history[$i]['sender_id'] == $educator_id){ ?>
                            <div class="teacher_chat">
                                <div class="teacher_img">
                                    <img src="<?php echo $attachment_url;?>" alt="">
                                </div>
                                <div class="teacher_message">
                                    <div class="msg_n_time">
                                        <h4><?php echo $educator_name;?></h4>
                                        <span><?php echo formatTimestamp($chat_history[$i]['timestamp']);?></span>
                                    </div>
                                    <p><?php echo $chat_history[$i]['message_content'];?></p>
                                </div>
                            </div>
                        <?php 
                        }
                    } ?>
                </div>
                <div class="your_message">
                    <input id="chat_popup_msg" type="text" placeholder="Type your message">
                    <span id="chat_popup_msg_submit" ><i class="fab fa-telegram" aria-hidden="true"></i></span>
                </div>
            </div>
        </div>
    <?php
    endif; 
   }
    ?>

    <!--------------------------SHOW ERROR MESSAGE MODAL------------------------->
    <div class="modal fade" id="student_dash_error_msg_modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Please ask your educator to assign assessment.
                </div>
            </div>
        </div>
    </div>

    <!--------------------------QUESTION OF THE DAY POPUP------------------------->
    <div class="modal fade" id="student_question_of_the_day_popup" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                <div id="loader" class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p>Loading, please wait...</p>
                </div>
                     <!-- Shortcode content -->
                <div id="modal-content">
                    <?php
                    if (isset($lastquesDay)) {
                        echo do_shortcode("[h5p id=\"$lastquesDay\"]"); 
                    } else {
                        echo '<p>No question available for today.</p>'; // Optional fallback
                    }
                    ?>
                </div>
                </div>
                <div id="student_qod__success-message"></div>
            </div>
        </div>
    </div>


    <!---------------------------- END ASSIGNMENT TAB BOTIFICATION ---------------------->
    <div class="modal fade" id="end-pre-accessment-modal" tabindex="-1" aria-labelledby="end-pre-accessment-modalLabel" aria-hidden="true">
        <div class="modal-dialog end_pre_accessment_custom">
            <div class="modal-content end_pre_accessment_centent">
                <div class="modal-body end_pre_accessment_body_custom">
                    <p>Your assessment is complete!</p>
                </div>
                <div id="end_pre_accessment_custom_btns_block" class="end_pre_accessment_custom_btns">
                <a href="<?php echo site_url(); ?>/?curr-course=<?php echo urlencode($selected_student_course); ?>&curr-class=<?php echo urlencode($student_class); ?>" class="btn btn-primary end_preass_account_back_btn" id="end_preass_account_back">
                    RETURN TO MY DASHBOARD
                </a>
                </div>
            </div>
        </div>
    </div>

    <?php /****************** STUDENT ASSESSMENT TAB  ****************/ ?>
    <?php 

    if(isset($_GET['tab']) && $_GET['tab'] == 'single-assessment-tab' && isset($_GET['curr-course']) && $_GET['curr-course'] !="" && isset($_GET['curr-class']) && $_GET['curr-class'] !="" && isset($_GET['selected-assessment-type'])  && isset($_GET['selected_content_id']) && $_GET['selected_content_id'] !=""):

        if(isset($_GET['selected-assessment-type'])):
            $_SESSION['assessment-type'] = $_GET['selected-assessment-type'];
            $_SESSION['curr-course'] = $_GET['curr-course'];
            $_SESSION['curr-class'] = $_GET['curr-class'];

            if($_GET['selected-assessment-type'] == 'beg_year' || $_GET['selected-assessment-type'] == 'mid_year' || $_GET['selected-assessment-type'] == 'end_year'){

                $contentIdsArray = single_student_get_content_ids_by_assessment('beg-mid-end','',$student_grade);

            }else if($_GET['selected-assessment-type'] == 'pre_assessment' || $_GET['selected-assessment-type'] == 'post_assessment'){
                $contentIdsArray = single_student_get_content_ids_by_assessment('pre-post',$selected_student_course,'');
            }
        endif; ?>
        <div id="student_single_assessment_display">
                <div class="single_assessment_content">
                        <div class="contents_lists">
                            <ul id="student_assessment_lists_ul" class="contents_lists_ul">
                                <?php
                                $class_id = $_GET['curr-class'];
                                for ($i = 0; $i < count($contentIdsArray); $i++) :
                                    $get_question_status = get_question_attempted_status($contentIdsArray[$i],$_GET['selected-assessment-type'],get_current_user_id(), $class_id);
                                    if($get_question_status['status'] == 'error'){
                                        $already_taken = '<i class="fas fa-check-circle"></i>';
                                        $allow_click = '';
                                    }else{
                                        $already_taken = "";
                                        $allow_click = 'onclick="allowclick(this)"';
                                    }
                                    ?>
                                    <li class="<?php if ($contentIdsArray[$i] == $_GET['selected_content_id']) echo 'active'; ?>" data-type="<?php echo ($i === count($contentIdsArray) - 1) ? 'end_assessment' : 'student_per_asses'; ?>" data-counter="<?php echo $i + 1; ?>" data-content_id="<?php echo $contentIdsArray[$i]; ?>" <?php echo $allow_click;?>><?php echo $already_taken;?>Question <?php echo $i + 1; ?></li>
                                <?php endfor; ?>
                            </ul>

                        </div>
                        <?php 
                                $selected_content_id = $_GET['selected_content_id'];
                                $selected_assessment_type = $_GET['selected-assessment-type'];
                                $user_id = get_current_user_id();

                                $get_question_status = get_question_attempted_status($selected_content_id,$selected_assessment_type,$user_id, $class_id);

                                if ($get_question_status['image']) {
                                    // Get the image path
                                    $image_path = $get_question_status['image'];

                                    $file_info = pathinfo($image_path);
                                    $file_extension = strtolower($file_info['extension']); // Get file extension and convert to lowercase

                                    // Check if the file is a PNG or JPG
                                    if ($file_extension == 'png' || $file_extension == 'jpg' || $file_extension == 'jpeg') {
                                        $custom_image_check = 'custom-default-h5p-image'; // Set the class if it's PNG or JPG
                                    } else {
                                        $custom_image_check = 'custom-h5p-image '; // Set the class if it's not PNG or JPG
                                    }
                                }

                               
                                ?>
                    <div id="student_single_assessment_display_inner">
                        <h2>Question #<?php echo isset($_GET['question_number']) ? $_GET['question_number'] : "1"; ?></h2>
                        <div class="student_single_assessment_display_inner_content">
                            <div class="student_single_assessment_display_inner_content-inner <?php echo $custom_image_check; ?>">

                           <?php  echo $get_question_status['data']; ?>

                            </div>
                        </div>

                            <!-- ✅ Add this block -->
                            <div class="question-helper">

                                <span class="helper-text">
                                    <strong>Click </strong>  <span class="arrow">→ </span><strong>twice to submit your answer</strong>
                                </span>
                            </div>

                        <div class="student_single_assessment_display_icons">
                            <i class="fa fa-angle-left single_assignment_angle_left" aria-hidden="true"></i>
                            <i class="fa fa-angle-right single_assignment_angle_right" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            
        </div>
    <?php 
    endif;  ?>

<?php /****************** STUDENT ASSESSMENT TAB  ****************/ ?>
    <?php 
    if(isset($_GET['tab']) && $_GET['tab'] == 'feedback'):
        require_once 'myaccount_student_feedback.php';
    endif;
    ?>
</div>

<?php /****************** JS FOR SENDING MESSAGES TO EDUCATOR ( DON'T REMOVE IT FORM HERE AND DON'T PUT THIS ON SCRIPT FILE ) ****************/ ?>
<script>
    var mathandmovementAjaxScript = '<?php echo site_url();?>'+'/wp-admin/admin-ajax.php';
   
    function handleClickBulletinBoard(record) {
        jQuery('.loader_div').show();
        const siteUrl = '<?php echo site_url(); ?>';
        const urlParams = new URLSearchParams();
        urlParams.set('tab', 'feedback');

        switch (record.assessment_type) {
            case 'assessment':
                urlParams.set('assessment-result-type', record.assessment_result_type);
                urlParams.set('selected_content_id', record.assessment_id);
                break;
            case 'course':
                urlParams.set('result-type', 'course');
                urlParams.set('curr-quiz', record.quiz_post_id);
                urlParams.set('curr-question', record.question_post_id);
                urlParams.set('curr-course-type', record.course_id);
                break;
            case 'mat-pre-post':
                urlParams.set('result-type', 'mat-pre-post');
                urlParams.set('curr-course-type', record.course_id);
                urlParams.set('assessment-result-type', record.assessment_result_type);
                urlParams.set('selected_content_id', record.assessment_id);
                break;
            default:
                console.error('Unknown assessment type:', record.assessment_type);
                return;
        }

        window.location.href = `${siteUrl}?${urlParams.toString()}`;
    }

    function progress_check_circle(element) {
        let circularProgress = element,
            progressValueElement = element.querySelector(".progress-value-num"),
            progressElement = element.querySelector(".progress-value");

        let progressValue = parseInt(progressValueElement.textContent);
        let progressEndValue = progressValue;
        let speed = 1;

        let progressStartValue = 0;
        if(progressStartValue == progressEndValue) return false;

        let progress = setInterval(() => {
            progressStartValue++;

            progressElement.textContent = `${progressStartValue}%`
            circularProgress.style.background = `conic-gradient(rgb(81 189 94) ${progressStartValue * 3.6}deg, transparent 0deg)`

            if (progressStartValue == progressEndValue) {
                clearInterval(progress);
            }
        }, speed);
    }

    const progressCircles = document.querySelectorAll(".assessments_circle_progress");
    if(progressCircles){
        progressCircles.forEach(circle => {                                                                                               
                progress_check_circle(circle);
            });
    }

    let send_help_msg = document.getElementById('student_help_msg');
    if(send_help_msg){
        let send_help_msg_submit = document.getElementById('help_msg_send_button');
        send_help_msg_submit.addEventListener('click',(event)=>{
            event.preventDefault();
            let msg = send_help_msg.value.trim();
            if(msg){
                jQuery.ajax({
                    type: "post",
                    url: mathandmovementAjaxScript,
                    data: {
                        action: "send_msgs_to_educator",
                        classId: <?php echo $student_class;?>,
                        senderId: <?php echo $current_id;?>,
                        receiverId: <?php echo $educator_id;?>,
                        msg: msg,
                    },
                    success: function (response) {
                        parsedData = JSON.parse(response);

                        let chatElement = document.querySelector('.chat_bw_person');
                        let appendElement = document.createElement('div');
                        appendElement.className = 'second_person_chat';

                        appendElement.innerHTML = `
                            <div class="second_person_msg">
                                <p>${parsedData.data.message}</p>
                            </div>
                            <span class="second_person_chat_time">${parsedData.data.timestamp}</span>
                        `;

                        chatElement.appendChild(appendElement); 
                        send_help_msg.value = "";
                        let chatContainer = document.getElementById('educator-main-chat-container');
                        if(chatContainer){
                            chatContainer.scrollTop =chatContainer.scrollHeight;
                        }
                    }
                });
            }
        })
    }

    let send_help_msg_popup = document.getElementById('chat_popup_msg');
    if(send_help_msg_popup){
        let send_help_msg_popup_submit = document.getElementById('chat_popup_msg_submit');
        send_help_msg_popup_submit.addEventListener('click',(event)=>{
            event.preventDefault();
            let msg = send_help_msg_popup.value.trim();
            if(msg){
                jQuery.ajax({
                    type: "post",
                    url: mathandmovementAjaxScript,
                    data: {
                        action: "send_msgs_to_educator",
                        classId: <?php echo $student_class;?>,
                        senderId: <?php echo get_current_user_id();?>,
                        receiverId: <?php echo $educator_id;?>,
                        msg: msg,
                    },
                    success: function (response) {
                        parsedData = JSON.parse(response);

                        let chatElement = document.querySelector('#student_educator_chat_popup');
                        let appendElement = document.createElement('div');
                        appendElement.className = 'student_chat';

                        appendElement.innerHTML = `
                            <div class="student_message">
                                <div class="msg_n_time_student">
                                    <h4>You</h4>
                                    <span>${parsedData.data.timestamp}</span>
                                </div>
                                <p>${parsedData.data.message}</p>
                            </div>

                            <div class="student_img">
                                <img src="<?php echo $profile_url;?>" alt="">
                            </div>
                        `;
                        send_help_msg_popup.value = "";
                        chatElement.appendChild(appendElement); 
                        let student_educator_chat_popup = document.getElementById('student_educator_chat_popup');
			            student_educator_chat_popup.scrollTop = student_educator_chat_popup.scrollHeight;
                    }
                });
            }
        })
    }

jQuery("#student_change_classroom").change(function () {
    jQuery('.loader_div').show();
    var selectedClassId = jQuery(this).val();

    if (selectedClassId) {
        jQuery.ajax({
            url: mathandmovementAjaxScript, 
            method: "POST",
            data: {
                action: "student_change_classroom_to_usermeta",
                stu_class_id: selectedClassId,
            },
            success: function(responseText) {
            var response = JSON.parse(responseText);

            if (response.status === 'success') {

                var url = new URL(window.location.href);
                url.searchParams.set('curr-course', response.course_id);
                url.searchParams.set('curr-class', selectedClassId);
                window.location.href = url.toString(); // Redirect to updated URL
            } else {
                alert(response.message); // Show error message
            }


            jQuery('.loader_div').hide();
            },
            error: function() {
                jQuery('.loader_div').hide();
            }
        });
    }
});


    jQuery('.affirmation-single-image').click(function(event){
        let imgSrc = jQuery(this).attr('src');

        let affrimationName = imgSrc.split('/');
        affrimationName = affrimationName[affrimationName.length-1];
        affrimationName =  affrimationName.split('?');
        affrimationName =  affrimationName[0];

        jQuery('#modal-image-affirmation').attr('src', imgSrc);
        jQuery('#modal-image-affirmation').attr('data-affirmation_name', affrimationName);
        jQuery('#affirmation-image-modal').modal('show'); 
    });

    jQuery('#affirmation_modal_conf').click(function(event) {
        let affrimationName =  jQuery('#modal-image-affirmation').attr('data-affirmation_name');
        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "student_home_screen_affrimation",
                userId: <?php echo $current_id;?>,
                affrimationName: affrimationName,
            },
            success: function (response) {
                parsedData = JSON.parse(response);
                //console.log(parsedData);
                if(parsedData.status == true){
                    var text = 'Affrimation Successfully Added!';
                    var responseClass = "affrimation_response_success";
                }else{
                    var text = 'Error While Saving Affrimation!';
                    var responseClass = "affrimation_response_error";
                } 
                jQuery('#custom_text_affirmative_block p').text(text);
                jQuery('#custom_text_affirmative_block p').removeClass();
                jQuery('#custom_text_affirmative_block p').addClass(responseClass);
                jQuery('#arrirmative_custom_btns_block').css('display','none');
            }
        });
    });

    jQuery('#affirmation-image-modal').on('hidden.bs.modal', function (event) {
        jQuery('#custom_text_affirmative_block p').text('Do you want add this affirmation on your Home Screen?');
        jQuery('#custom_text_affirmative_block p').removeClass();
        jQuery('#arrirmative_custom_btns_block').css('display','');
    });

   let chatContainer = document.getElementById('educator-main-chat-container');
   if(chatContainer){
        chatContainer.scrollTop =chatContainer.scrollHeight;
    }

    /*****************************JS FOR LOAD MORE MESSAGES***********************************/


    var load_more_msgs_offset = 0;
    jQuery('#load-more-msgs-block span').on('click', function (event) {
        jQuery('#load-more-msgs-block span').css({'pointer-events':'none'});
        load_more_msgs_offset +=5;

        jQuery('#load-more-msgs-block span i').removeClass();
        jQuery('#load-more-msgs-block span i').addClass('fa fa-spinner fa-spin');

        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "load_more_messages",
                offset : load_more_msgs_offset,
                currentId : <?php echo $current_id;?>,
                educatorId : <?php echo $educator_id;?>,
                classId : <?php echo $student_class;?>
            },
            success: function (response) {
               
                parsedData = JSON.parse(response);
                if(parsedData.status == 'success'){
                    let chat_history = parsedData.message;
                    let data = '';

                    for(let i=chat_history.length-1;i>=0;i--) {
                         // console.log(chat_history[i].timestamp);
                        if(chat_history[i].sender_id == <?php echo $current_id;?>){
                            data += `<div class="second_person_chat">
                                        <div class="second_person_msg">
                                            <p>${chat_history[i].message_content}</p>
                                        </div>
                                        <span class="second_person_chat_time">${chat_history[i].timestamp}</span>
                                    </div>`;
                        }else if(chat_history[i]['sender_id'] == <?php echo $educator_id; ?>){
                            data += `<div class="first_person_chat">
                                        <div class="first_person_msg">
                                            <p>${chat_history[i].message_content}</p>
                                        </div>
                                        <span class="first_person_chat_time">${chat_history[i].timestamp}</span>
                                    </div>`;
                        }
                    }
                    jQuery('#educator-main-chat-container div:first').after(data);
                    jQuery('#load-more-msgs-block span').css({'pointer-events':'all'});

                    jQuery('#load-more-msgs-block span i').removeClass();
                    jQuery('#load-more-msgs-block span i').addClass('fa fa-refresh');

                }else{
                    jQuery('#load-more-msgs-block').remove();
                    var html = '<div class="custom-msg-response alert alert-danger d-flex align-items-center alert-dismissible fade show" role="alert"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-exclamation-triangle-fill flex-shrink-0 me-2" viewBox="0 0 16 16" role="img" aria-label="Warning:"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>'+parsedData.message+'<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';

                    jQuery('#educator-main-chat-container').prepend(html);
                }
            }
        });

        
    });

        /*****************************JS FOR LOAD MORE MESSAGES FOR STUDENT POPUP***********************************/
        var load_more_msgs_offset_pop_up = 0;
    jQuery('#load-more-msgs-block-pop-up span').on('click', function (event) {
        jQuery('#load-more-msgs-block-pop-up span').css({'pointer-events':'none'});
        load_more_msgs_offset_pop_up +=5;

        jQuery('#load-more-msgs-block-pop-up span i').removeClass();
        jQuery('#load-more-msgs-block-pop-up span i').addClass('fa fa-spinner fa-spin');

        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "load_more_messages",
                offset : load_more_msgs_offset_pop_up,
                currentId : <?php echo $current_id;?>,
                educatorId : <?php echo $educator_id;?>,
                classId : <?php echo $student_class;?>
            },
            success: function (response) {

                parsedData = JSON.parse(response);

                if(parsedData.status == 'success'){
                    let chat_history = parsedData.message;
                    let data = '';

                    for(let i=chat_history.length-1;i>=0;i--) {
                        if(chat_history[i].sender_id == <?php echo $current_id;?>){
                            data += `<div class="student_chat">
                                <div class="student_message">
                                    <div class="msg_n_time_student">
                                        <h4>You</h4>
                                        <span>${chat_history[i].timestamp}</span>
                                    </div>
                                    <p>${chat_history[i].message_content}</p>
                                </div>

                                <div class="student_img">
                                    <img src="<?php echo $profile_url;?>" alt="">
                                </div>
                            </div> `;
                        }else if(chat_history[i].sender_id == <?php echo $educator_id;?>){
                            data += `<div class="teacher_chat">
                                <div class="teacher_img">
                                    <img src="<?php echo $attachment_url;?>" alt="">
                                </div>
                                <div class="teacher_message">
                                    <div class="msg_n_time">
                                        <h4><?php echo $educator_name;?></h4>
                                        <span>${chat_history[i].timestamp}</span>
                                    </div>
                                    <p>${chat_history[i].message_content}</p>
                                </div>
                            </div>`
                        }
                    }

                    jQuery('#student_educator_chat_popup div:first').after(data);
                    jQuery('#load-more-msgs-block-pop-up span').css({'pointer-events':'all'});

                    jQuery('#load-more-msgs-block-pop-up span i').removeClass();
                    jQuery('#load-more-msgs-block-pop-up span i').addClass('fa fa-refresh');

                }else{
                    jQuery('#load-more-msgs-block-pop-up').remove();
                    var html = '<div class="custom-msg-response alert alert-danger d-flex align-items-center alert-dismissible fade show" role="alert"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-exclamation-triangle-fill flex-shrink-0 me-2" viewBox="0 0 16 16" role="img" aria-label="Warning:"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>'+parsedData.message+'<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';

                    jQuery('#student_educator_chat_popup').prepend(html);
                }
            }
        });

        
    });


/********** view single assessement **************/

jQuery("p.assessment_quiz_title_tab").click(function (event) {
    var assessment_name = jQuery(this).attr('data-assessment_name');
    var assessment_class_id = jQuery(this).attr('data-class-id');
    var selected_assessment_type = jQuery(this).attr("data-assessment_name");
    var assign_status = jQuery(this).attr('data-assign_status');

    if (assessment_name == "beg_year" || assessment_name == "mid_year" || assessment_name == "end_year") {
        if (assign_status == false) {
            jQuery('#student_dash_error_msg_modal .modal-body').text('Please ask your educator to assign this assessment.')
            jQuery('#student_dash_error_msg_modal').modal('show');
            return false;
        }
    }

    if (assessment_name == "course") {
        var prev_assessment_status = jQuery("#assessment_quiz_title_tab_pre").attr('data-assessment_status');
        if (prev_assessment_status != "completed") {
            jQuery('#student_dash_error_msg_modal .modal-body').text('Complete previous assignment first!')
            jQuery('#student_dash_error_msg_modal').modal('show');
            return false;
        } else {
            var course_url = jQuery(this).parent().attr('data-course_url');
            window.open(course_url, "_blank");
            return false;
        }
    }

    if (assessment_name == "post_assessment") {
        var prev_assessment_status = jQuery("#assessment_quiz_title_tab_course").attr('data-assessment_status');
        var assign_status = jQuery("#assessment_quiz_title_tab_pre").attr('data-assign_status');
        if (assign_status == false) {
            jQuery('#student_dash_error_msg_modal .modal-body').text('Please Ask Your Educator to Assign Assessment!')
            jQuery('#student_dash_error_msg_modal').modal('show');
            return false;
        }
        if (prev_assessment_status != "completed") {
            jQuery('#student_dash_error_msg_modal .modal-body').text('Complete previous assignment first!')
            jQuery('#student_dash_error_msg_modal').modal('show');
            return false;
        }
    }

    if (assessment_name == "mid_assessment") {
        var prev_assessment_status = jQuery("#assessment_quiz_title_tab_beg").attr('data-assessment_status');
        if (prev_assessment_status != "completed") {
            jQuery('#student_dash_error_msg_modal .modal-body').text('Complete previous assignment first!')
            jQuery('#student_dash_error_msg_modal').modal('show');
            return false;
        }
    }

    if (assessment_name == "end_assessment") {
        var prev_assessment_status = jQuery("#assessment_quiz_title_tab_end").attr('data-assessment_status');
        if (prev_assessment_status != "completed") {
            jQuery('#student_dash_error_msg_modal .modal-body').text('Complete previous assignment first!')
            jQuery('#student_dash_error_msg_modal').modal('show');
            return false;
        }
    }

    var content_ids =  jQuery(this).attr("data-info");
    // Check if content_ids is empty
    if (content_ids.length === 2) {
        // If empty, show the error modal and return false to prevent redirection
        jQuery('#student_dash_error_msg_modal .modal-body').text('Admin has not assigned it yet!');
        jQuery('#student_dash_error_msg_modal').modal('show');
        return false;
    }


    content_ids = JSON.parse(content_ids);
    var first_content_id = content_ids[0];
    console.log(first_content_id);

    var selected_content_id = jQuery(this).attr("data-last_attempted");
    var add_query_string_count = '';
    var question_count_query_str = ''; 
    
    if(selected_content_id == '0'){
        selected_content_id = first_content_id;
    }else{
        add_query_string_count = content_ids.indexOf(selected_content_id) + 1;
        question_count_query_str = '&question_number='+add_query_string_count;
    }
    window.location.href = "<?php echo site_url('/?tab=single-assessment-tab&selected-assessment-type=');?>"+selected_assessment_type+"&selected_content_id="+selected_content_id+"&curr-course="+<?php echo $selected_student_course;?>+question_count_query_str+"&curr-class="+assessment_class_id;
});

/** JQUERY FOR THE RIGHT AND LEFT ANGLES ON THE SINGLE ASSESSMENT **/

    jQuery('.single_assignment_angle_right').on('click', function (e) {

        var activeLi = jQuery('#student_assessment_lists_ul li.active');

        var type = activeLi.data('type');

        if(type == 'end_assessment'){
            jQuery("#end-pre-accessment-modal").modal("show");
        }else{

            var nextLi = activeLi.next('li');

            var next_content_id = nextLi.data('content_id');

            var question_number = nextLi.data('counter');
            var current_url = window.location.href;


            var updated_url = current_url.replace(/(selected_content_id=)\d+/, '$1' + next_content_id);

            if (updated_url.includes('content_ids')) {
                updated_url = updated_url.replace(/(content_ids=)\d+/, '$1' + next_content_id);
            }

            if (updated_url.includes('question_number')) {
                updated_url = updated_url.replace(/(question_number=)\d+/, '$1' + question_number);
            } else {
                updated_url += (updated_url.includes('?') ? '&' : '?') + 'question_number=' + question_number;
            }

            window.location.href = updated_url;

        }


        });
    jQuery('.single_assignment_angle_left').on('click', function (e) {

        var activeLi = jQuery('#student_assessment_lists_ul li.active');
        var prevLi = activeLi.prev('li');

        var prev_content_id = prevLi.data('content_id');

        var question_number = prevLi.data('counter');

        var current_url = window.location.href;

        var updated_url = current_url.replace(/(selected_content_id=)\d+/, '$1' + prev_content_id);

        if (updated_url.includes('content_ids')) {
                updated_url = updated_url.replace(/(content_ids=)\d+/, '$1' + prev_content_id);
            }

        if (updated_url.includes('question_number')) {
                updated_url = updated_url.replace(/(question_number=)\d+/, '$1' + question_number);
            } else {
                updated_url += (updated_url.includes('?') ? '&' : '?') + 'question_number=' + question_number;
            }

        window.location.href = updated_url;

        });

    var $activeElement = jQuery('.contents_lists .active');
    var $innercontainer = jQuery('#student_assessment_lists_ul');

    if ($activeElement.length > 0) {
        jQuery('.contents_lists').scrollTop($activeElement.offset().top - $innercontainer.offset().top + $innercontainer.scrollTop());
    }

    function allowclick(element) {
        //console.log(element);
        var dataType = element.getAttribute('data-type');
        var contentId = element.getAttribute('data-content_id');
        var counter = element.getAttribute('data-counter');

        var currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('selected_content_id', contentId);
        currentUrl.searchParams.set('question_number', counter);

        // Reload the screen with the updated URL
        window.location.href = currentUrl.href;
    }

    function handleViewAllNotes(){
        jQuery('.loader_div').show();
        window.location.href = "<?php echo site_url('/?tab=feedback');?>"
    }
    </script>
    <script>

    function showQuesOfDayModal() {
        jQuery('#student_question_of_the_day_popup').modal('show');
  

        // Show loader and hide content until modal is ready
        jQuery("#loader").show();
        jQuery("#modal-content").hide();
        // Simulate loading time or hide the loader once content is ready
        setTimeout(function() {
            // Hide the loader and show the content
            jQuery("#loader").hide();
            jQuery("#modal-content").show();
           resizeH5PContent();
        }, 1000); // Simulate a delay of 1 second (you can adjust this as needed)

    }
    </script>
    
    <script>

    function resizeH5PContent() {
        // Check if you are using H5P content and resize it accordingly
        var h5pContent = jQuery('.h5p-iframe'); // Adjust the selector based on your H5P structure
       // console.log('h5pContent:', h5pContent);  // Debugging log
        if (h5pContent.length) {
            // Wait until H5P content is fully loaded (this step might be needed if content takes time to load)
            h5pContent.on('load', function() {
                // Adjust the iframe size to fit within the modal after loading
                h5pContent.css({
                    'height': 'auto',  // Adjust height based on content
                    'width': '100%'    // Set width to 100% for responsiveness
                });
            });

            // In case H5P iframe is not dynamically loading, set the height/width immediately
            if (h5pContent[0].contentWindow) {
                h5pContent.css({
                    'height': h5pContent[0].contentWindow.document.body.scrollHeight + 'px',  // Adjust height based on content
                    'width': '100%'  // Adjust width to fit content
                });
            }
        } else {
            console.log("No H5P content found.");
        }
    }

    jQuery("#student_question_of_the_day_popup").on("hidden.bs.modal", function () {
       window.location.reload();
        
   });

    (function ($) {
    $(window).on('load', function () {
        var mathandmovementAjaxScript = '<?php echo site_url();?>'+'/wp-admin/admin-ajax.php';


        if(typeof H5P !== 'undefined'){
            H5P.externalDispatcher.on('xAPI', function (event) {

        // setTimeout(function() {
        //     document.querySelectorAll('.h5p-question-try-again').forEach(function(button) {
        //         button.addEventListener('click', function() {
        //             console.log('sdfsdsfhhsdfjshdkj');
        //         });
        //     });
        // }, 3000);

                if (event.data.statement.verb.display['en-US'] === 'answered') {

                    var statement = event.data.statement;
                    var response = statement.result.response;
                    var submittedAnswer;
                    var courseId = <?php echo $selected_student_course;?>;

                    if(statement.object.definition.interactionType === 'choice'){
                        const choices = statement.object.definition.choices;
                        choices.forEach(element => {
                            if(element.id === response){
                                submittedAnswer = element.description['en-US'];
                            }
                        });
                    }else{
                        submittedAnswer = response;
                    }
                    
                    var contentId = statement.object.definition.extensions['http://h5p.org/x-api/h5p-local-content-id'];

                    console.log('Response: ' + submittedAnswer);
                    console.log('Content ID: ' + contentId); 

                    jQuery('.loader_div').show();
                    jQuery.ajax({
                        type: "post",
                        url: mathandmovementAjaxScript,
                        data: {
                            action: "get_user_h5p_result_response",
                            contentId,
                            response: submittedAnswer,
                            courseId
                        },
                        success: function (response) {
                            parsedData = JSON.parse(response);
                            if(jQuery('#student_qod__success-message')) jQuery('#student_qod__success-message').text('Answer submitted successfully!');
                        },
                        complete:function(){
                            $('.loader_div').hide();
                        }
                    });
                }
            });
        }
    });
})(jQuery);


</script>

<script>
    jQuery(document).ready(function($) {
  $(".student_all_videos").click(function(){
        $('.loader_div').show();
        var video_url = $(this).data('video-url');
        var studentID = $(this).data('student-id');
        
        $('#right_video_iframe2').attr('src', video_url).show();
        $('#right_video_placeholder').hide();

        $.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "save_selected_student_movement_video",
                studentID: studentID,
                videoUrl: video_url
            },
            success: function(response) {
                $('.loader_div').hide();
            }
        });
    });
});
</script>

<style>
body{background-color: var(--light-bg);}

    .slick-dots{
        bottom : -24px;
    }

    .slick-dots li{
        margin: 0 0px;
    }

    .slick-dots li button {
        background-color:transparent;
    }
    .slick-dots li button:hover,
    .slick-dots li button:focus,
    .slick-dots li button:active{
        background-color: transparent;
    }

    .slick-dots li.slick-active button:before{
        color:#4462ad;
    }

    .slick-dots li button:before{
        font-size: 0.6rem;
    }

</style>