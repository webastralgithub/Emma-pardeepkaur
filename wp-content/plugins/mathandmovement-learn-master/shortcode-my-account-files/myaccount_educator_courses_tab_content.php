<?php
$educator_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
$educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));
?>
<div id="lessons" class="my_teaching_plan_tabcontent">
    <div class="my_teaching_plan_main_heading">
    <div class="custom-mutiple-class-with-headiing">
    <h2>Courses</h2>
        <div class="multiple_classroom_data">
            <select id="get_multi_class_id" data-page-type="my_teaching_plan&subtab=courses">
            <option selected="" disabled="">Change Classroom</option>
                <?php 
                    foreach ($educator_class_ids as $educator_class_info) {
                        $single_class_data = get_term($educator_class_info);
                        ?>
                    <option <?php echo ($educator_class_id == $single_class_data->term_id) ? 'selected' : '';?> value='<?php echo $single_class_data->term_id; ?>'><?php echo $single_class_data->name; ?></option>
                    <?php  }
                ?>
                        
            </select>
        </div>
    </div>

    </div>
    <div id="post-container" class="current_courses courses_grid">
        <?php
        
        $educator_self_courses_classes = get_all_educator_self_courses(get_current_user_id(), $educator_class_id);

        $get_class_users = get_all_educator_students_multiple_classes(get_current_user_id(), $educator_class_id, true);



        $educator_enrolled_courses = explode(',',$educator_self_courses_classes);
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
        );
        
        $all_courses = new WP_Query($args);
        // echo"<pre>"; print_r($args); echo"</pre>";
        if ($all_courses->have_posts()):
        while ($all_courses->have_posts()):
            $all_courses->the_post();
            $course_id = get_the_id(); 
            $post_thumbnail_url = get_the_post_thumbnail_url(get_the_id(), 'full');

            ld_update_course_access(get_current_user_id(), $course_id);

            $progress = learndash_user_get_course_progress( get_current_user_id(), get_the_id() );
            $current_lesson_name = '';

            $course_lessons = learndash_get_course_lessons_list($course_id);
            $incomplete_lesson_permalink = '';
            // Check if course is "in_progress"
            if ($progress['status'] === 'in_progress' && !empty($course_lessons)) {
                if (!empty($progress['lessons'])) {
                    foreach ($course_lessons as $lesson) {
                        $lesson_id = $lesson['post']->ID;

                        // Check if lesson is not completed
                        if (empty($progress['lessons'][$lesson_id])) {
                            // Get permalink of the first incomplete lesson
                            $incomplete_lesson_permalink = get_permalink($lesson_id); 
                            break;
                        }
                    }
                }
            }
            if ($progress['status'] === 'in_progress' && !empty($incomplete_lesson_permalink)) {
                $teacher_course_url = $incomplete_lesson_permalink;
            } else {
                $teacher_course_url = get_the_permalink();
            }

            if($progress['status'] == 'in_progress'){
                $current_lesson_name = get_the_title( $progress['last_id'] );
            }elseif($progress['status'] == 'completed'){
                $current_lesson_name = '-- Course Completed! --';
            }elseif($progress['status'] == 'not_started'){
                $current_lesson_name = '-- Course Not Started Yet --';
            } ?>

            <div class="single_course_data" data_course_url="<?php echo $teacher_course_url; ?>">
                <div class="open_single_course"><i class="fa fa-external-link"></i></div>
                <div class="course-main">
                    <div class="course_content_img">
                        <div class="img-head">
                            <img src="<?= $post_thumbnail_url ?>">
                        </div>
                    </div>
                    <div class="course_content">
                        <div class="course_title"><?php echo get_field( "mat_name", get_the_ID()); ?></div>
                        <div class="course_current_course course_current_course_other"><span>Course Overview: </span><?php echo get_the_excerpt();?> </div>
                        
                        <div class="course_current_course"><span>Your Current Lesson: </span> <?php echo $current_lesson_name; ?></div>

                        <?php

                        $user_course_progress = learndash_user_get_course_progress( get_current_user_id(),  get_the_id() );
                        if($progress['status'] == 'in_progress' || $progress['status'] == 'completed'){
                            $get_course_last_activity = learndash_activity_course_get_latest_completed_step( get_current_user_id(),  get_the_id() );
                            $get_course_last_activity = date('F d, Y H:i a', $get_course_last_activity['activity_completed']);
                            $percentage_completion = number_format(($user_course_progress['completed']/$user_course_progress['total'])*100,0);
                        }else{
                            $get_course_last_activity = '00:00:00';
                            $percentage_completion = 0;
                        }
                        ?>
                        <div class="course_progress_inner"> 
                            <div class="pragress_bar">   
                                <div class="progress_graph" style="width: <?php echo $percentage_completion;?>%"></div>
                            </div>
                            <p><?php echo $percentage_completion;?>% COMPLETE</p>
                            <span>Last Activity on <?php echo $get_course_last_activity;?></span>
                            <button><?php echo ucwords(str_replace("_"," ",$user_course_progress['status']));?></button> 
                        </div>
                        <hr>

                        <label class="concepts_title">Lessons and Concepts Completed By Students </label>
                        <div class="course_lessons"> 
                            <?php
                            if(!empty($get_class_users)){
                                $students_quiz_complete_data = array();
                                $course_lessons = learndash_get_course_lessons_list(get_post_meta(get_the_id(), 'duplicate_course_for_teacher',true));
                                if(!empty($course_lessons)){
                                    foreach($course_lessons as $lesson){
                                        $quiz_list = learndash_get_lesson_quiz_list((int)$lesson['id']);
                                        if(!empty($course_lessons)){
                                            foreach($quiz_list as $quiz){
                                            
                                                $student_counter = 0;
                                                $quiz_data = array();
                                                foreach($get_class_users as $student){
                                                    $student_completed_quiz = learndash_user_get_quiz_progress( $student, $quiz['id'], get_the_id() );

                                                    if($student_completed_quiz){

                                                    $latest_quiz_entries = array_values(array_reduce($student_completed_quiz, function ($carry, $quiz_data) {
                                                        $quiz_id = $quiz_data['quiz'];

                                                        if (!isset($carry[$quiz_id]) || $quiz_data['completed'] > $carry[$quiz_id]['completed']) {
                                                            $carry[$quiz_id] = $quiz_data;
                                                        }

                                                        return $carry;
                                                    }, []));

                                                    $student_counter += count($latest_quiz_entries);
                                                    $lesson_id = $lesson['id'];

                                                    $quiz_data = array_merge($quiz_data,$latest_quiz_entries);
                                                    }else{
                                                        $students_quiz_complete_data[$quiz['id']]['counter']= 0;
                                                    }
                                                }

                                                if ($student_counter > 0) {

                                                $students_quiz_complete_data[$quiz['id']] = array(
                                                    'total_points' => array_sum(array_column($quiz_data, 'total_points')),
                                                    'points' => array_sum(array_column($quiz_data, 'points')),
                                                    'counter' => $student_counter,
                                                    'lesson_id' => $lesson_id,
                                                );
                                            }
                                            }
                                        }else{
                                            echo '<div class="educator-courses-single-not-found">No Concepts found! Please contact to Admin.  </div>'; 
                                        }
                                    }

                                    uasort($students_quiz_complete_data, function($a, $b) {
                                        return $a['counter'] - $b['counter'];
                                    });

                                    if(count($students_quiz_complete_data)>3){
                                        $keys = array_slice(array_keys($students_quiz_complete_data), 0, 3);
                                        $students_quiz_complete_data = array_intersect_key($students_quiz_complete_data, array_flip($keys));
                                    }

                                    $all_students_compeleted_course = 1;
                                    $all_students_compeleted_post_assessment = 1;
                                    
                                    $student_chk_course = get_post_meta(get_the_id(), 'duplicate_course_for_teacher',true);
                                    $course_chk_content_ids = single_student_get_content_ids_by_assessment('pre-post',$student_chk_course, '');
                                    
                                    foreach($get_class_users as $student){
                                        $all_students_compeleted_course = learndash_course_completed( $student, get_post_meta(get_the_id(), 'duplicate_course_for_teacher',true) );
                                        if(!$all_students_compeleted_course){
                                            $all_students_compeleted_course = 0;
                                            break;
                                        }

                                        $all_students_post_assessment_completion = single_student_check_assessments_status($course_chk_content_ids, 'post_assessment', $student);
                                        if($all_students_post_assessment_completion['status'] != 'completed'){
                                            $all_students_compeleted_post_assessment = 0;
                                            break;
                                        }
                                    }
                                    
                                    echo '<ul>';
                                    if (count($students_quiz_complete_data) > 0) {
                                    $totalCounters = array_reduce($students_quiz_complete_data, function($carry, $item) {
                                        return $carry + $item['counter'];
                                    }, 0);
                                    
                                    if($all_students_compeleted_course && $all_students_compeleted_post_assessment){
                                        $overall_data = array();
                                        $total_grade_pre_precentage = array();
                                        foreach($students_quiz_complete_data as $data_key => $value) {
                                            
                                            $selected_student_course = get_post_meta(get_the_id(), 'duplicate_course_for_teacher', true);
                                            $content_ids = single_student_get_content_ids_by_assessment_and_concept('pre-post', $selected_student_course, '', $data_key);
                                        
                                            $grade_pre_precentage = 0;
                                            $grade_post_precentage = 0;
                                        
                                            foreach($get_class_users as $student) {
                                                // Calculate pre-assessment percentages
                                                $single_pre_data = single_student_check_assessments_status($content_ids, 'pre_assessment', $student);
                                                $results = $single_pre_data['result'];
                                                $all_pre_assessments = count($results);
                                                $score_counter = 0;
                                        
                                                foreach($results as $key => $value) {
                                                    if($value->score == 1) {
                                                        $score_counter++;
                                                    }
                                                }
                                        
                                                $grade_pre_precentage += ($all_pre_assessments > 0) ? ($score_counter / $all_pre_assessments) * 100 : 0;
                                        
                                                // Calculate post-assessment percentages
                                                $single_post_data = single_student_check_assessments_status($content_ids, 'post_assessment', $student);
                                                $results = $single_post_data['result'];
                                                $all_post_assessments = count($results);
                                                $score_counter = 0;
                                        
                                                foreach($results as $key => $value) {
                                                    if($value->score == 1) {
                                                        $score_counter++;
                                                    }
                                                }
                                        
                                                $grade_post_precentage += ($all_post_assessments > 0) ? ($score_counter / $all_post_assessments) * 100 : 0;
                                            }
                                            $adjusted_pre_percentage = ($grade_pre_precentage == 0) ? 1 : $grade_pre_precentage;
                                        
                                            $total_concept_precentage = (($grade_post_precentage - $adjusted_pre_percentage) / $adjusted_pre_percentage) * 100;


                                            $total_grade_pre_precentage[$data_key] = $grade_pre_precentage;
                                            $overall_data[$data_key] = $total_concept_precentage;
                                        }
                                        if (!empty($overall_data)) {
                                            foreach ($overall_data as $key => $data) {
                                                $pre_percentage_data = isset($total_grade_pre_precentage[$key]) ? $total_grade_pre_precentage[$key] : null;
                                                ?>
                                                <li>
                                                    <?php echo get_field('concept_title', $key); ?>

                                                    <?php if ($data > 0) { ?>
                                                        <i class="fa-solid fa-arrow-up-long skill-improve" aria-hidden="true"></i>
                                                        <span class="skill-improve-span"><?php echo round($data); ?>% Skill Improvement</span>
                                                    <?php } elseif ($pre_percentage_data == 0 || $data == 0) { ?>
                                                        <i class="fa fa-arrows-h skill-stagnation" aria-hidden="true"></i>
                                                        <span class="skill-improve-stagnation">Skill Stagnation</span>
                                                    <?php } elseif ($data < 0) { ?>
                                                        <i class="fa-solid fa-arrow-down-long skill-decline" aria-hidden="true"></i>
                                                        <span class="skill-improve-decline"><?php echo abs(round($data)); ?>% Skill Decline</span>
                                                    <?php } ?>
                                                </li>
                                            <?php }
                                        } 

                                    }else{
                        
                                        if($totalCounters){
                                            foreach($students_quiz_complete_data as $data_key => $value){
                                                $percentage_student_completed = number_format((($value['points']/$value['total_points'])*100));
                                                 if($value['counter'] > 0){
                                                    echo '<li test>'.get_field('concept_title',$data_key).' - '.get_the_title($value['lesson_id']).': <span>'.$percentage_student_completed.'%</span></li>';
                                                 }        
                                            }
                                        }else{ 
                                            echo '<li><i>Waiting for students to complete lesson practice problems to calculate scores.</i></li>';
                                        }
                                    }
                                }
                                    echo '</ul>';
                                }else{
                                    echo '<div class="educator-courses-single-not-found">Error while fetching Lessons! Please contact to Admin. </div>'; 
                                }
                            }else{
                                echo '<div class="educator-courses-single-not-found"> No Student Found! Please Add Students in your Class!</div>';
                            } ?>
                        </div>
                        <?php 
                        if($totalCounters){
                            echo '<div class="educator-self-course-view-results"><a href="'.site_url('/?tab=all-assessments-results&result-type=course').'">View Full Results</a></div>';
                        } ?>
                    </div> 
                </div>
                
            </div>
        <?php 
        endwhile;
        endif;?>
    </div>

    <?php 
    if(count($educator_enrolled_courses)>5){ ?>
        <div class="course_bottom_btn">
            <button id="load-more-posts">LOAD MORE</button>
        </div>
    <?php 
    } ?>
    
    <div class="more_courses_section">
        <p>Find Courses</p>
        <button onclick="window.location.href='<?php echo CURRENT_URL.'?tab=find-courses';?>'">More Courses</button>
    </div>

</div>

<script>
jQuery(document).ready(function ($) {
    var postsPerPage = 5;
    var $loadMoreButton = $('#load-more-posts');
    var $postContainer = $('#post-container');

    $loadMoreButton.on('click', function () {
        $.ajax({
            url: mathandmovementAjaxScript.ajax_url,
            type: 'POST',
            data: {
                action: 'educator_courses_load_more_posts',
                offset: postsPerPage, 
                educator_enrolled_courses : <?php echo $educator_enrolled_courses;?>
            },
            success: function (response) {
                if (response) {
                    $postContainer.append(response);
                    postsPerPage += 5;
                } else {
                    $loadMoreButton.hide();
                }
            },
        });
    });

    jQuery(document).on('click', '.open_single_course', function () {
        var course_url = jQuery(this).parent().attr("data_course_url");
        window.location.replace(course_url);
    });

});
</script>