<?php 
global $wpdb; 

$educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
$educator_class_id = $educator_last_selected_class_id;


$educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));
$view_class_data = get_term($educator_class_id);

if (is_wp_error($view_class_data) || !$view_class_data) {
    //echo "Invalid class data.";
} else {
    if (isset($view_class_data->term_id) && isset($view_class_data->taxonomy)) {
        $sub_terms = get_term_children($view_class_data->term_id, $view_class_data->taxonomy);

        if (!empty($sub_terms)) {
            $sub_term = get_term($sub_terms[0], $view_class_data->taxonomy);
            
            if (!is_wp_error($sub_term) && $sub_term) {
                $student_grade = strtolower($sub_term->name);

            }
        }
    }
}


$class_name = get_term($educator_class_id);
$studentKeysArray = get_all_educator_students_multiple_classes(get_current_user_id(), $educator_class_id, true);

$student_courses_strCheck = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $educator_class_id);
$student_courses = explode(',',$student_courses_strCheck);
sort($student_courses);
$curr_selected_course = isset($_GET['curr-selected-course']) ? $_GET['curr-selected-course'] : $student_courses[0];

$custom_lessons_list = learndash_get_lesson_list($curr_selected_course);

//TOP CONCEPTS TO WORK ON DATA START

$top_concepts_to_work_on_data = getTopConceptsToWorkOn('classroom',get_current_user_id(),null);
$top_concepts_to_work_on = isset($top_concepts_to_work_on_data['assessment']) ? $top_concepts_to_work_on_data['assessment'] : [];
$overall_completion_status = isset($top_concepts_to_work_on_data['overall_completion_status']) 
    ? $top_concepts_to_work_on_data['overall_completion_status'] 
    : 0;
//TOP CONCEPTS TO WORK ON DATA END

$grade_name = $student_grade; 

$query_args = array( 
    'post_type'         =>   'sfwd-quiz', 
    'posts_per_page'    =>   -1,
    'orderby'           =>   'title',
    'order'             =>   'ASC',
    'meta_key'          => 'course_id',
    'meta_value'        => $student_courses,
    'meta_compare'      => 'IN',
);

$get_all_quizzes = new WP_Query( $query_args );
// PHP CODE TO GET DATA FOR THE TO LESSON GRAPH 

$graph_selected_course = $student_courses[0];
$course_lessons_data = learndash_get_course_lessons_list($graph_selected_course);

$firstElement = reset($course_lessons_data);
$first_lesson_id = isset($firstElement['id']) ? $firstElement['id'] : 0;
$lesson = $first_lesson_id;

$correct_answers_graph = array();
$time_spend = array();
$student_names = array();
$total_questions = array();
$quiz_list = learndash_get_lesson_quiz_list($lesson);

foreach($quiz_list as $quiz){
    foreach($studentKeysArray as $student){
        if(!in_array(get_userdata($student)->display_name,$student_names)) $student_names[] = get_userdata($student)->display_name;

        $quiz_progress = learndash_user_get_quiz_progress( $student, $quiz['id'], $course );
        $total_questions_in_quiz = count(learndash_get_quiz_questions( $quiz['id']) );
        
        if(isset($total_questions[$student])){
            $total_questions[$student] =  $total_questions[$student] + (int)$total_questions_in_quiz;
        }else{
            $total_questions[$student] = (int)$total_questions_in_quiz;
        }

        if(!empty($quiz_progress)){

            end($quiz_progress);
            $lastValue = current($quiz_progress);

            if(isset($time_spend[$student])){
                $time_spend[$student] =  $time_spend[$student] + number_format((int)$lastValue['timespent']/60,1);
            }else{
                $time_spend[$student] = number_format((int)$lastValue['timespent']/60,1);
            }

            if(isset($correct_answers_graph[$student])){
                $correct_answers_graph[$student] =  $correct_answers_graph[$student] + (int)$lastValue['score'];
            }else{
                $correct_answers_graph[$student] = (int)$lastValue['score'];
            }
        }else{
            if(isset($time_spend[$student])){
                $time_spend[$student] =  (int)$time_spend['timespent'] + 0;
            }else{
                $time_spend[$student] = 0;
            }

            if(isset($correct_answers_graph[$student])){
                $correct_answers_graph[$student] =  (int)$correct_answers_graph['score'] + 0;
            }else{
                $correct_answers_graph[$student] = 0;
            }
        }
    }
}
$correct_answers_graph = array_values($correct_answers_graph);
$time_spend = array_values($time_spend);
$total_questions = array_values($total_questions);

foreach($studentKeysArray as $students){

    if(!in_array(get_userdata($students)->display_name,$student_names)) $student_names[] = get_userdata($students)->display_name;
}
$quotedArr = array_map(function($item) { return "'$item'"; }, $student_names);
$students_string = implode(",", $studentKeysArray);

$check_class = class_progress_data_onloading($students_string,$lesson, $curr_selected_course); 
$get_all_content_ids = single_student_get_content_ids_by_assessment('beg-mid-end', '', $student_grade);

$beg_assessment_student_data = getYearlyAssessmentData('beg', $studentKeysArray, $get_all_content_ids);
$mid_assessment_student_data = getYearlyAssessmentData('mid', $studentKeysArray, $get_all_content_ids);
$end_assessment_student_data = getYearlyAssessmentData('end', $studentKeysArray, $get_all_content_ids); 

?>



<div id="progress_reports" class="tabcontent">
    <div class="students_header_parent">
        <div class="students_header">
                <div class="custom-mutiple-class-with-headiing">
                <h2>Progress Reports</h2>
                    <div class="multiple_classroom_data">
                        <select id="get_multi_class_id" data-page-type="progress">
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

        <div class="progress_reports progress_tab_graph <?php if(empty($student_courses) || !$student_courses_strCheck || !array_sum($time_spend)) echo 'waiting-block-error';?>">
            <div class="custom_chart">
                <div class="chart_top">
                    <div class="chart_top_left">
                        <h6>Lesson Results</h6>
                    </div>
                    <div class="report_pg_top_sec_btns">
                        <div class="chart_top_right select_chart_date_range">
                            
                            <select class="progress-change-course" id="custom_progress_change_course">
                                <option selected disabled> Select Course</option>
                                <?php 
                                    if(!empty($student_courses) && $student_courses_strCheck){
                                        foreach($student_courses as $course){ ?>
                                            <option <?php echo ($curr_selected_course == $course) ? 'selected' : '';?> value="<?php echo $course;?>"><?php echo get_field('mat_name',$course);?></option>
                                        <?php
                                        }
                                    }?>
                            </select>
                        </div>
               
                        <div class="chart_top_right select_chart_date_range">
                            <select class="progress-change-lesson" name="progress">
                                <option> Select Lesson</option>

                                <?php 
                                    if(!empty($custom_lessons_list)){
                                        foreach($custom_lessons_list as $cus_lesson){ ?>
                                            <option <?php echo ($lesson == $cus_lesson->ID) ? 'selected' : '';?> value="<?php echo $cus_lesson->ID;?>"><?php echo $cus_lesson->post_title;?></option>
                                        <?php
                                        }
                                    }
                                ?>


                            </select>
                        </div>
                    </div>             
                </div>
                <div id="top-chart-bottom-section">
                    <?php 
                    if(!empty($student_courses) && $student_courses_strCheck && array_sum($time_spend)){
                        echo '<div class="progress_report_top_sec_graph_btns">
                                <div class="progress_report_top_sec_graph_btns_inner">
                                    <div class="progress_report_top_colored_sec"></div>
                                    <span>Time Spent</span>
                                </div>
                                <div class="progress_report_top_sec_graph_btns_inner">
                                    <div class="progress_report_top_colored_sec progress_report_top_colored_sec_two"></div>
                                    <span>Correct Answers</span>
                                </div>
                            </div>
                            <div class="chart" style="height:240px">
                                <canvas id="progress-report-all-lessons-chart"></canvas>
                            </div>';
                    }else{
                        echo '<div class="progress_report_assessment_err">
                                <div class="progress_report_assessment_err_inner">
                                    <p>Waiting for Student Submissions</p>
                                    <div>Once students submit lessons, results will populate here for you to review.</div>
                                </div>
                            </div>';
                    } ?>
                </div>
            </div>
        </div>
        <div class="plan_overview">
            <div class="manage_teaching_plan_data manage_teaching_plan_data_left <?php if(empty($student_courses) || !$student_courses_strCheck) echo 'waiting-block-error';?>">
                <div class="custom_chart">
                    <div class="chart_top">
                        <div class="chart_top_left">
                            <h6>Class Lesson Reports</h6>
                        </div>
                        <div class="class_lesson_report_side_btns">
                            <div class="chart_top_right select_chart_date_range">
                                <select class="progress-change-course-lessonSection">
                                    <option value="" disabled selected> Select Course</option>

                                    <?php 
                                    if(!empty($student_courses) && $student_courses_strCheck){
                                        foreach($student_courses as $course){ ?>
                                            <option <?php echo ($curr_selected_course == $course) ? 'selected' : '';?> value="<?php echo $course;?>"><?php echo get_field('mat_name',$course);?></option>
                                        <?php
                                        }
                                    }?>
                                </select>
                            </div>
                            <div class="chart_top_right select_chart_date_range">
                                <select class="progress-change-lesson-lessonSection">
                                    <option value="" selected disabled> Select Lesson</option>
                                <?php 
                                    if(!empty($custom_lessons_list)){
                                        foreach($custom_lessons_list as $cus_lesson){ ?>
                                            <option <?php echo ($lesson == $cus_lesson->ID) ? 'selected' : '';?> value="<?php echo $cus_lesson->ID;?>"><?php echo $cus_lesson->post_title;?></option>
                                        <?php
                                        }
                                    }
                                ?>
                                </select>
                            </div>
                        </div>
                        
                    </div>                    
                    <?php 
                    if(!empty($student_courses) && $student_courses_strCheck){ ?>
                    <div class="aspect-ratio Class_Lesson_Reports">
                                <!-- <div class="Class_Lesson_Reports_left"> -->
                                <div class="Class_Lesson_Reports_left" data-completed-percentage="<?php echo !empty($check_class['completed_percentage']) ? $check_class['completed_percentage'] : '0'; ?>">

                                    <div class="Class_Lesson_Reports_left_inner">
                                        <p><span id="circle-inner-count"><?php echo !empty($check_class['completed_percentage']) ? $check_class['completed_percentage'] : '0'; ?></span>% of all students completed</p>
                                    </div>
                                </div>
                                <div class="Class_Lesson_Reports_right">
                                    <div class="Class_Lesson_Reports_right_ratio_part">
                                        <div class="Class_Lesson_Reports_right_ratio_part_blue">
                                            <div class="Class_Lesson_Reportscircles"></div>
                                            <span>Completed</span>
                                        </div>
                                        <div class="Class_Lesson_Reports_right_ratio_part_blue Class_Lesson_Reports_right_ratio_part_yellow">
                                            <div class="Class_Lesson_Reportscircles"></div>
                                            <span>Not Completed</span>
                                        </div>
                                    </div>
                                    <div class="Class_Lesson_Reports_right_counts">
                                        <p><span id="class-lesson-completed-count"><?php echo !empty($check_class['completed']) ? $check_class['completed'] : '0'; ?></span> Students</p>
                                        <p><span id="class-lesson-incompleted-count"><?php echo !empty($check_class['incompleted']) ? $check_class['incompleted'] : '0'; ?></span> Students</p>
                                    </div>
                                </div>
                            </div>
                   <?php  }else{ ?>
                        <div class="progress_report_assessment_err">
                                <div class="progress_report_assessment_err_inner">
                                    <p>Waiting for Student Submissions</p>
                                    <div>Once students submit lessons, results will populate here for you to review.</div>
                                </div>
                            </div>
                 <?php   } ?>
                </div>
            </div>
            <div class="manage_teaching_plan_data <?php if(in_array('waiting for students submission', [$beg_assessment_student_data, $mid_assessment_student_data, $end_assessment_student_data])) echo 'waiting-block-error';?>">
            <div class="custom_chart">
        <div class="chart_top">
            <div class="chart_top_left assessment_comparasion_heading_n_btn">
                <h6>Assessment Comparisons</h6>
                <button id="viewAnswersBtn" class="Assessment_Comparisons_side_btn">VIEW STUDENT ANSWERS</button>
            </div>
            <div class="chart_top_right">
                <select name="progress_change_course_ass_comp" class="progress_change_course_ass_comp">
                    <option value="" disabled> Change Assessment Here</option>
                    <option value="" selected data-assement-type="grade_level" data-grade-name="<?php echo $grade_name;?>">Grade Level Assessment</option> 
                    <?php 

                    if(!empty($student_courses) && $student_courses_strCheck){
                        foreach($student_courses as $course){ ?>
                            <option value="<?php echo $course;?>" data-assement-type="mat_level"><?php echo get_field("mat_name", $course) . ' ' . 'Assessment';?></option>
                        <?php
                        }
                    }?>
                </select>
            </div>
        </div>

        <div class="assement_comparison_body_section">
            <?php   

                    if (
                $beg_assessment_student_data === 'waiting for students submission' ||
                $mid_assessment_student_data === 'waiting for students submission' ||
                $end_assessment_student_data === 'waiting for students submission'
            ) {
                echo '<div class="progress_report_assessment_err">
                        <div class="progress_report_assessment_err_inner">
                            <p>Waiting for Student Submissions</p>
                            <div>Once students submit lessons, results will populate here for you to review.</div>
                        </div>
                    </div>';
            } elseif (
                empty($beg_assessment_student_data) &&
                empty($mid_assessment_student_data) &&
                empty($end_assessment_student_data)
            ) {
                echo '<div class="progress_report_assessment_err">
                        <div class="progress_report_assessment_err_inner">
                            <p>No assessment data available</p>
                            <div>Please ensure that students have submitted their assessments for results to be displayed here.</div>
                        </div>
                    </div>';
            } else {
                // Show the chart
                echo '<div class="assessment_comparasion_graph_btns testing">
                        <div class="progress_report_top_sec_graph_btns_inner">
                            <div class="progress_report_top_colored_sec progress_report_top_colored_sec_one"></div>
                            <span>Beginning of the Year</span>
                        </div>
                        <div class="progress_report_top_sec_graph_btns_inner">
                            <div class="progress_report_top_colored_sec"></div>
                            <span>Mid-Year</span>
                        </div>

                        <div class="progress_report_top_sec_graph_btns_inner">
                            <div class="progress_report_top_colored_sec progress_report_top_colored_sec_two"></div>
                            <span>End of the Year</span>
                        </div>
                    </div>
                    <div class="chart assessment_comparison" style="height:240px">
                        <canvas id="assessment_comparisons_chart"></canvas>
                    </div>';
            }

       
 ?>
        </div>
    </div>
</div>


            <div class="assessments_progresse">
                <?php 
                $all_student_completed_beg = 1;
                $all_student_completed_beg_data = array('eightyfive'=>0,'seventy'=>0,'below'=>0);

                foreach($studentKeysArray as $student){
     
                    $status = single_student_check_assessments_status($get_all_content_ids, 'beg_year', $student);
       
                    if($status['status'] != 'completed'){
                        $all_student_completed_beg = 0;
                        break;
                    }else{
                        if($status['total_score_percentage'] >= 85){
                            $all_student_completed_beg_data['eightyfive'] = $all_student_completed_beg_data['eightyfive'] + 1;
                        }elseif($status['total_score_percentage'] >= 70){
                            $all_student_completed_beg_data['seventy'] = $all_student_completed_beg_data['seventy'] + 1;
                        }else{
                            $all_student_completed_beg_data['below'] = $all_student_completed_beg_data['below'] + 1;
                        }
                    }
                } ?>
                <div class="custom_assesments_sections">
                   <div class="custom_inner_section">
                        <!-- <div class="custom_icon">
                            <i class="fa fa-pencil"> </i>
                        </div> -->
                        <div class="custom_percentage">
                            <h6>Beginning of Year Baseline Assessment</h6>
                            <?php
                            $beg_assessment_status = 'beg_assessment_status_' .$educator_class_id;
                            $grade_beg_assessment_assign_status = get_user_meta( get_current_user_id(), $beg_assessment_status, true );
                            if(!empty($get_all_content_ids) && $grade_beg_assessment_assign_status): ?> 
                                <div><span class="purple">85-100%:</span> <?php echo $all_student_completed_beg_data['eightyfive'];?> Students</div>
                                <div><span class="medium-blue">70-84%:</span> <?php echo $all_student_completed_beg_data['seventy'];?> Students</div>
                                <div><span class="red">Below 70%:</span> <?php echo $all_student_completed_beg_data['below'];?> Students</div>
                            <?php
                            else: ?>
                                <div><i>Waiting for Student Data</i></div>
                            <?php
                            endif;?>
                        </div>
                    </div>
                </div>

                <?php 
                $all_student_completed_mid = 1;
                $all_student_completed_mid_data = array('eightyfive'=>0,'seventy'=>0,'below'=>0);

                foreach($studentKeysArray as $student){
                    $status = single_student_check_assessments_status($get_all_content_ids, 'mid_year', $student);
                    if($status['status'] != 'completed'){
                        $all_student_completed_mid = 0;
                        break;
                    }else{
                        if($status['total_score_percentage'] >= 85){
                            $all_student_completed_mid_data['eightyfive'] = $all_student_completed_mid_data['eightyfive'] + 1;
                        }elseif($status['total_score_percentage'] >= 70){
                            $all_student_completed_mid_data['seventy'] = $all_student_completed_mid_data['seventy'] + 1;
                        }else{
                            $all_student_completed_mid_data['below'] = $all_student_completed_mid_data['below'] + 1;
                        }
                    }
                } ?>

                <div class="custom_assesments_sections">
                    <div class="custom_inner_section">
                        <!-- <div class="custom_icon">
                            <i class="fa fa-pencil"> </i>
                        </div> -->
                        <div class="custom_percentage">
                            <h6>Mid-Year Progress Assessment</h6>
                            <?php
                            $mid_assessment_status = 'mid_assessment_status_' .$educator_class_id;
                            $grade_mid_assessment_assign_status = get_user_meta( get_current_user_id(), $mid_assessment_status, true );
                            if(!empty($get_all_content_ids) && $grade_mid_assessment_assign_status): ?>
                                <div><span class="purple">85-100%:</span> <?php echo $all_student_completed_mid_data['eightyfive'];?> Students</div>
                                <div><span class="medium-blue">70-84%:</span> <?php echo $all_student_completed_mid_data['seventy'];?> Students</div>
                                <div><span class="red">Below 70%:</span> <?php echo $all_student_completed_mid_data['below'];?> Students</div>
                            <?php
                            else: ?>
                                <div><i>Waiting for Student Data</i></div>
                            <?php
                            endif;?>
                        </div>
                    </div>
                </div>

                <?php 
                $all_student_completed_end = 1;
                $all_student_completed_end_data = array('eightyfive'=>0,'seventy'=>0,'below'=>0);

                foreach($studentKeysArray as $student){
                    $status = single_student_check_assessments_status($get_all_content_ids, 'end_year', $student);
                    if($status['status'] != 'completed'){
                        $all_student_completed_end = 0;
                        break;
                    }else{
                        if($status['total_score_percentage'] >= 85){
                            $all_student_completed_end_data['eightyfive'] = $all_student_completed_end_data['eightyfive'] + 1;
                        }elseif($status['total_score_percentage'] >= 70){
                            $all_student_completed_end_data['seventy'] = $all_student_completed_end_data['seventy'] + 1;
                        }else{
                            $all_student_completed_end_data['below'] = $all_student_completed_end_data['below'] + 1;
                        }
                    }
                } ?>
                <div class="custom_assesments_sections">
                    <div class="custom_inner_section">
                        <!-- <div class="custom_icon">
                            <i class="fa fa-pencil"> </i>
                        </div> -->
                        <div class="custom_percentage">
                            <h6>End of Year Growth Assessment</h6>
                            <?php
                            $end_assessment_status = 'end_assessment_status_' .$educator_class_id;
                            $grade_end_assessment_assign_status = get_user_meta( get_current_user_id(), $end_assessment_status, true );
                            if(!empty($get_all_content_ids) && $grade_end_assessment_assign_status): ?>
                                <div><span class="purple">85-100%:</span> <?php echo $all_student_completed_end_data['eightyfive'];?> Students</div>
                                <div><span class="medium-blue">70-84%:</span> <?php echo $all_student_completed_end_data['seventy'];?> Students</div>
                                <div><span class="red">Below 70%:</span> <?php echo $all_student_completed_end_data['below'];?> Students</div>
                            <?php
                            else: ?>
                                <div><i>Waiting for Student Data</i></div>
                            <?php
                            endif;?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="custom_progress">
                <?php 
                $concept_all_concepts_data = getPrePostConceptAssessmentDataRelativeCourseConcepts($curr_selected_course,'post',$studentKeysArray); 
               ?>
             <div id="custom_progress_inner" class="concept_progress<?php echo (empty($concept_all_concepts_data['assessment']) ? ' waiting-block-error' : ''); ?>">
                <div class="custom_chart" id="concept-progress-section">
                    <div class="chart_top">
                        <div class="chart_top_left">
                            <h6>Concept Understanding</h6>
                        </div>
                        <div class="chart_top_right select_chart_date_range">
                            <select name="concept-progress-change" class="concept-progress-change">
                                <option value="" selected disabled> Select Course</option>
                                <?php 
                                if(!empty($student_courses) && $student_courses_strCheck){
                                    foreach($student_courses as $course){ ?>
                                        <option <?php echo ($curr_selected_course == $course) ? 'selected' : '';?> value="<?php echo $course;?>"><?php echo get_field('mat_name',$course);?></option>
                                    <?php
                                    }
                                }?>
                            </select>
                        </div>
                    </div>
                </div>

                <?php
                if (!empty($concept_all_concepts_data['assessment']) && is_array($concept_all_concepts_data['assessment'])) { 
                    $anyConceptShown = false;
                    foreach ($concept_all_concepts_data['assessment'] as $key => $value) {
                        $post_value = isset($value['post']) ? floatval($value['post']) : 0;
                        $post_assessment_status = isset($value['post_assessment_status']) ? $value['post_assessment_status'] : 0;
                        $post_assessment_check = isset($value['post_assessment_check']) ? $value['post_assessment_check'] : 0;
                        $course_started_type = isset($value['course_started_type']) ? $value['course_started_type'] : '';

                        if (
                            (is_numeric($post_value) && $post_value > 0 && $post_value <= 100)
                            || (
                                $post_value == 0 &&
                                (
                                    $post_assessment_status == 1 ||
                                    $post_assessment_check == 1 ||
                                    $course_started_type == 'completed'
                                )
                            )
                        ) {
                            $anyConceptShown = true;
                            break;
                        }
                    }
                    ?>

                    <div class="progress_report_concept_box <?php echo ($anyConceptShown) ? '' : 'additional_class_name'; ?>">
                        <?php 
                        if ($anyConceptShown) {
                     
                            foreach ($concept_all_concepts_data['assessment'] as $key => $value) {
                                $post_value = isset($value['post']) ? floatval($value['post']) : 0;
                                $post_assessment_status = isset($value['post_assessment_status']) ? $value['post_assessment_status'] : 0;
                                $post_assessment_check = isset($value['post_assessment_check']) ? $value['post_assessment_check'] : 0;
                                $course_started_type = isset($value['course_started_type']) ? $value['course_started_type'] : '';

                                if (
                                    (is_numeric($post_value) && $post_value > 0 && $post_value <= 100)
                                    || (
                                        $post_value == 0 &&
                                        (
                                            $post_assessment_status == 1 ||
                                            $post_assessment_check == 1 ||
                                            $course_started_type == 'completed'
                                        )
                                    )
                                ) {
                                    ?>
                                    <div class="concept_progress_bottom_rows">
                                        <div class="concept_progress_bottom_text">
                                            <p><?php echo get_field('concept_title', $key); ?></p>
                                            <span class="concept-progress-tooltip-hover"><?php echo round($post_value); ?>%</span>
                                        </div>
                                        <div class="concept_progress_bottom_lines">
                                            <div class="concept_progress_bottom_lines_graph" style="width:<?php echo round($post_value); ?>%;"></div>
                                        </div>
                                    </div>
                                    <?php
                                }
                            }
                        } else {
                        
                            ?>
                            <div class="progress_report_assessment_err">
                                <div class="progress_report_assessment_err_inner">
                                    <p>Waiting for Student Submissions</p>
                                    <div>Once students submit lessons, results will populate here for you to review.</div>
                                </div>
                            </div>
                            <?php
                        }
                        ?>
                    </div>

                <?php 
                } else { ?>
                    <div class="progress_report_assessment_err jhgjghjhg">
                        <div class="progress_report_assessment_err_inner">
                            <p>Waiting for Student Submissions</p>
                            <div>Once students submit lessons, results will populate here for you to review.</div>
                        </div>
                    </div>
                <?php } ?>

            </div>

                <div class="top_four_concepts  <?php if(empty($top_concepts_to_work_on)) echo 'waiting-block-error';?>">
                    <h4>Top Concepts to Work On</h4>
                    <div class="single_concept_parentt">
                        <?php 
                                if(!empty($top_concepts_to_work_on )){ 
                                    $courses_concepts = [];
                                    foreach ($top_concepts_to_work_on as $key => $value) {
                                        $courseId = get_post_meta($key, 'course_id', true);
                                        $courses_concepts[$courseId][] = [
                                            'key' => $key,
                                            'post_assessment_check' => $value['post_assessment_check'],
                                            'post' => $value['post'],
                                            'post_assessment_status' => $value['post_assessment_status']
                                        ];
                                    }

                                    $finalCount = 1; // Global numbering
                                          $displayed_concepts = [];
                                        foreach ($courses_concepts as $courseId => $concepts) {
                                            $count = 1; // Per course
                                            foreach ($concepts as $concept) {
                                                $raw_concept_title = get_field('concept_title', $concept['key']);
                                                if (!$raw_concept_title) continue;
                                                $concept_title = strtolower(trim($raw_concept_title));
                                                if (in_array($concept_title, $displayed_concepts)) {
                                                    continue; // skip duplicate in this course
                                                }
                                                $displayed_concepts[] = $concept_title;

                                                if ($count > 4) break; // Only 4 per course

                                                if ($concept['post'] < 100) {
                                                    echo '<div class="single_concept">
                                                            <div class="concept_no">' . $finalCount . '</div>
                                                            <div class="concept_name">
                                                                <label>' . esc_html($raw_concept_title) . '</label>
                                                                <p>' . get_post_meta($concept['key'], "concept_brief_description", true) . '</p>
                                                            </div>
                                                        </div>';
                                                    $finalCount++;
                                                    $count++;
                                                }
                                            }
                                    }
                                        if ($finalCount == 1) {
                                            echo '<div class="progress_report_assessment_err">
                                                    <div class="progress_report_assessment_no_concept_to_work_on">
                                                        <div class="no_concept_to_work_on">
                                                            <img src='.MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/circle-check-mark.png>
                                                            <h6>Student(s) scored 100% on all recent post-assessments.</h6>
                                                            <p>No concepts to work on.</p>
                                                        </div>
                                                    </div>
                                                </div>';
                                        }
                                } else{
                                        echo '<div class="progress_report_assessment_err">
                                                <div class="progress_report_assessment_err_inner">
                                                    <p>Waiting for Student Submissions</p>
                                                    <div>Once students submit lessons, results will populate here for you to review.</div>
                                                </div>
                                            </div>';
                                }
                        ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="custom_progress"></div>
    </div>
</div>
<script type="text/javascript">

jQuery(".progress-change-course").on('change', function () {
    jQuery('.loader_div').show();
    var selectedCourse = jQuery(this).val();
    jQuery.ajax({
        type: "post",
        url: mathandmovementAjaxScript,
        data: {
            action: "get_lessons_onselect_progress",
            "selectedCourse": selectedCourse
        },
        success: function (response) {
            response = JSON.parse(response);
            if(response.status == 'success'){
                jQuery('.progress-change-lesson').html(response.data);
            }else{
                alert('Error not handled!')
            }
            jQuery('.loader_div').hide();
        }
    });
});

jQuery('select[name="concept-progress-change"]').change(function () {
    event.preventDefault();
    jQuery('.loader_div').show();
    var value = jQuery(this).val();
    var currentUrl = window.location.href;
    var url = new URL(currentUrl);
    var queryParams = new URLSearchParams(url.search);

    queryParams.set("curr-selected-course", value);

    var updatedUrl = url.origin + url.pathname + '?' + queryParams.toString();

    history.replaceState(null, null, updatedUrl);
    window.location.reload();
});

jQuery(".progress-change-course-lessonSection").on('change', function () {
    jQuery('.loader_div').show();
    var courseID = jQuery(this).val();
    jQuery.ajax({
        type: "post",
        url: mathandmovementAjaxScript,
        data: {
            action: "get_lessons_onselect_progress",
            "selectedCourse": courseID
        },
        success: function (response) {
            response = JSON.parse(response);
            if(response.status == 'success'){
                jQuery('.progress-change-lesson-lessonSection').html(response.data);
            }else{
                alert('Error not handled!')
            }
            jQuery('.loader_div').hide();
        }
    });
});

jQuery(".progress-change-lesson-lessonSection").on('change', function () {
    jQuery('.loader_div').show();
    var lesson_id = jQuery(this).val();
    var course_id = jQuery('.progress-change-course-lessonSection').val();
    var viewStudentIdArray = '<?php echo implode(',',$studentKeysArray); ?>';
    jQuery.ajax({
        type: "post",
        url: mathandmovementAjaxScript,
        data: {
            action: "progress_report_lessons_data",
            "lesson": lesson_id,
            "course" : course_id,
            "students" : viewStudentIdArray
        },
        success: function (response) {
            response = JSON.parse(response);
            if(response.status == 'success'){
                console.log(response);
                jQuery('#class-lesson-completed-count').text(response.data.completed);
                jQuery('#class-lesson-incompleted-count').text(response.data.incompleted);
                jQuery('#circle-inner-count').text(response.data.completed_percentage);
                jQuery('.Class_Lesson_Reports_left').css({'background': 'conic-gradient( #4163ae '+response.data.completed_percentage+'%, #fbce06 0%)'});
            }else{
                alert('Error not handled!')
            }
            jQuery('.loader_div').hide();
        }
    });
});


function processZeroValues(dataArray) {
    return dataArray.map(function(value) {
        var numValue = parseFloat(value);
        return numValue === 0 ? 2 : numValue;
    });
}


function updateAssessmentUI(type) {
    if (type === 'beg-mid-end') {
        jQuery('.assessment_comparasion_graph_btns').removeClass('custom-pre-post-assesment-class');
        jQuery('.assessment_comparasion_graph_btns').find('.progress_report_top_sec_graph_btns_inner').each(function(index) {
            switch (index) {
                case 0:
                    jQuery(this).find('.progress_report_top_colored_sec').addClass('progress_report_top_colored_sec_one');
                    jQuery(this).find('span').text('Beginning of the Year');
                    break;
                case 1:
                    jQuery(this).find('span').text('Mid-Year');
                    break;
            }
        });
        
        // Add third element if it doesn't exist
        if (jQuery('.assessment_comparasion_graph_btns').find('.progress_report_top_sec_graph_btns_inner').length < 3) {
            var thirdElement = '<div class="progress_report_top_sec_graph_btns_inner">' +
                                '<div class="progress_report_top_colored_sec progress_report_top_colored_sec_two"></div>' +
                                '<span>End of the Year</span>' +
                              '</div>';
            jQuery('.assessment_comparasion_graph_btns').append(thirdElement);
        }
    } else if (type === 'pre-post') {
        jQuery('.assessment_comparasion_graph_btns').addClass('custom-pre-post-assesment-class');
        jQuery('.assessment_comparasion_graph_btns').find('.progress_report_top_sec_graph_btns_inner').each(function(index) {
            switch (index) {
                case 0:
                    jQuery(this).find('.progress_report_top_colored_sec').addClass('progress_report_top_colored_sec_one');
                    jQuery(this).find('span').text('Pre-Assessment');
                    break;
                case 1:
                    jQuery(this).find('span').text('Post-Assessment');
                    break;
            }
        });
        
        // Remove third element if it exists
        jQuery('.assessment_comparasion_graph_btns').find('.progress_report_top_sec_graph_btns_inner').eq(2).remove();
    }
}

// Helper function to create assessment comparison HTML
function createAssessmentComparisonHTML(type) {
    var buttonsHTML = '';
    
    if (type === 'beg-mid-end') {
        buttonsHTML = '<div class="assessment_comparasion_graph_btns">' +
                      '<div class="progress_report_top_sec_graph_btns_inner">' +
                      '<div class="progress_report_top_colored_sec progress_report_top_colored_sec_one"></div>' +
                      '<span>Beginning of the Year</span></div>' +
                      '<div class="progress_report_top_sec_graph_btns_inner">' +
                      '<div class="progress_report_top_colored_sec"></div>' +
                      '<span>Mid-Year</span></div>' +
                      '<div class="progress_report_top_sec_graph_btns_inner">' +
                      '<div class="progress_report_top_colored_sec progress_report_top_colored_sec_two"></div>' +
                      '<span>End of the Year</span></div></div>';
    } else {
        buttonsHTML = '<div class="assessment_comparasion_graph_btns custom-pre-post-assesment-class">' +
                      '<div class="progress_report_top_sec_graph_btns_inner">' +
                      '<div class="progress_report_top_colored_sec progress_report_top_colored_sec_one"></div>' +
                      '<span>Pre-Assessment</span></div>' +
                      '<div class="progress_report_top_sec_graph_btns_inner">' +
                      '<div class="progress_report_top_colored_sec"></div>' +
                      '<span>Post-Assessment</span></div></div>';
    }
    
    jQuery('.assement_comparison_body_section').html(buttonsHTML + '<div class="chart assessment_comparison" style="height:240px"><canvas id="assessment_comparisons_chart"></canvas></div>');
}

jQuery("select[name='progress_change_course_ass_comp']").on('change', function () {
    jQuery('.loader_div').show();

    var grade = '';
    var courseId = '';

    var selectedOption = jQuery(this).find('option:selected'); 
    var assessmentType = selectedOption.data('assement-type');

    if (assessmentType === 'grade_level') {
        grade = selectedOption.data('grade-name');
    } else if (assessmentType === 'mat_level') {
        courseId = selectedOption.val();
    } else {
        alert("No assessment type specified.");
        jQuery('.loader_div').hide();
        return;
    }

    jQuery('#viewAnswersBtn').off('click').on('click', function() {
        var baseUrl = '<?php echo CURRENT_URL; ?>';
        
        if (grade) {
            var newUrl = baseUrl + '?tab=all-assessments-results&result-type=assessment';
        } else if (courseId) {
            var newUrl = baseUrl + '?tab=all-assessments-results&result-type=mat-pre-post';
        }
        window.location.href = newUrl;
    });

    var StudentIds = '<?php echo implode(',',$studentKeysArray); ?>';

    var ajaxData = {
        action: "get_assessment_comparison_data_progress_report",
        students: StudentIds,
    };

    if (courseId !== '') {
        ajaxData.student_courses = courseId;
    }

    if (grade !== '') {
        ajaxData.assessment_grade = grade;
    }

    jQuery.ajax({
        type: "post",
        url: mathandmovementAjaxScript,
        data: ajaxData,
        success: function (response) {
            response = JSON.parse(response);
            if(response.status == 'success'){

                if(response.data.assessmentType == 'beg-mid-end'){
                    updateAssessmentUI('beg-mid-end');
                    
                    if(jQuery('.assessment_comparison').length){
                        jQuery('.assessment_comparison').html('<canvas id="assessment_comparisons_chart"></canvas>');
                        assessmnet_cmparison_chart();                                
                    }else{
                        createAssessmentComparisonHTML('beg-mid-end');
                        assessmnet_cmparison_chart();
                    }
                    
                    chart_assessment_comparison.data.labels = response.data.students;
                    chart_assessment_comparison.data.datasets[0].data = processZeroValues(response.data.beg_assessment_student_data);
                    chart_assessment_comparison.data.datasets[1].data = processZeroValues(response.data.mid_assessment_student_data);
                    chart_assessment_comparison.data.datasets[2].data = processZeroValues(response.data.end_assessment_student_data);
                    
                    // Store original data for tooltips
                    chart_assessment_comparison.data.datasets[0].originalData = response.data.beg_assessment_student_data;
                    chart_assessment_comparison.data.datasets[1].originalData = response.data.mid_assessment_student_data;
                    chart_assessment_comparison.data.datasets[2].originalData = response.data.end_assessment_student_data;
                    
                    chart_assessment_comparison.update();

                }else if(response.data.assessmentType == 'pre-post'){
                    updateAssessmentUI('pre-post');
                    
                    if(jQuery('.assessment_comparison').length){
                        jQuery('.assessment_comparison').html('<canvas id="assessment_comparisons_chart"></canvas>');
                        assessmnet_cmparison_chart();
                    }else{
                        createAssessmentComparisonHTML('pre-post');
                        assessmnet_cmparison_chart();
                    }
                    
                    chart_assessment_comparison.data.labels = response.data.students;
                    chart_assessment_comparison.data.datasets[0].data = processZeroValues(response.data.pre_assessment_student_data);
                    chart_assessment_comparison.data.datasets[1].data = processZeroValues(response.data.post_assessment_student_data);
                    
                    // Store original data for tooltips
                    chart_assessment_comparison.data.datasets[0].originalData = response.data.pre_assessment_student_data;
                    chart_assessment_comparison.data.datasets[1].originalData = response.data.post_assessment_student_data;

                    // Remove third dataset if it exists
                    if(chart_assessment_comparison.data.datasets[2]){
                        chart_assessment_comparison.data.datasets.pop();
                    }

                    chart_assessment_comparison.update();
                }

            }else{
                jQuery('.assessment_comparison').html('<div class="progress_report_assessment_err"><div class="progress_report_assessment_err_inner"><p>Waiting for Student Submissions</p><div>Once students submit lessons, results will populate here for you to review.</div></div></div>');
            }
        },
        error: function (xhr, status, error) {
            console.error(error);
        },
        complete:function(){
            jQuery('.loader_div').hide();
        }
    });
});

jQuery(".progress-change-lesson").on('change', function () {
    jQuery('.loader_div').show();

    var selectedCourse =  jQuery(".progress-change-course").val();
    var selectedLesson = jQuery(this).val();
    var students = '<?php echo implode(',',$studentKeysArray); ?>';

    jQuery.ajax({
        type: "post",
        url: mathandmovementAjaxScript,
        data: {
            action: "class_students_lesson_progress_progress",
            'selectedCourse' : selectedCourse,
            'selectedLesson' : selectedLesson,
            'students' : students
        },
        success: function (response) {
            response = JSON.parse(response);
            const sum = response.data.time_spend.reduce((accumulator, currentValue) => accumulator + currentValue, 0);
            if(response.status == 'success' && sum){
                if(jQuery('#progress-report-all-lessons-chart').length){
                    myChart.data.labels = response.data.students;
                    myChart.data.datasets[0].data = response.data.time_spend;
                    // Process correct answers to show minimum bar height of 1 for zeros
                    myChart.data.datasets[1].data = processDataForDisplay(response.data.correct_answers);
                    // Store original data for tooltips
                    myChart.data.datasets[1].originalData = response.data.correct_answers;
                    myChart.update(); 
                }else{
                    jQuery('#top-chart-bottom-section').html(`<div class="progress_report_top_sec_graph_btns">
                            <div class="progress_report_top_sec_graph_btns_inner">
                                <div class="progress_report_top_colored_sec"></div>
                                <span>Time Spent</span>
                            </div>
                            <div class="progress_report_top_sec_graph_btns_inner">
                                <div class="progress_report_top_colored_sec progress_report_top_colored_sec_two"></div>
                                <span>Correct Answers</span>
                            </div>
                        </div>
                        <div class="chart" style="height:240px">
                            <canvas id="progress-report-all-lessons-chart"></canvas>
                        </div>`);
                        runChartjs();
                        myChart.data.labels = response.data.students;
                        myChart.data.datasets[0].data = response.data.time_spend;
                        // Process correct answers to show minimum bar height of 1 for zeros
                        myChart.data.datasets[1].data = processDataForDisplay(response.data.correct_answers);
                        // Store original data for tooltips
                        myChart.data.datasets[1].originalData = response.data.correct_answers;
                        myChart.update(); 
                }
            }else{
                jQuery('#top-chart-bottom-section').html(`<div class="progress_report_assessment_err">
                        <div class="progress_report_assessment_err_inner">
                                <p>Waiting for Student Submissions</p>
                            <div>Once students submit lessons, results will populate here for you to review.</div>
                        </div>
                        </div>`);
            }

            jQuery('.loader_div').hide();
        }
    });
});

let chart_assessment_comparison;
let myChart;

function assessmnet_cmparison_chart() {
    const ctx_assessment_comparison = document.getElementById('assessment_comparisons_chart');
   
    if (!ctx_assessment_comparison) {
        console.error("Canvas element not found");
        return;
    }

    // PHP array checks to ensure they are not empty
    const labels = <?php echo !empty($quotedArr) ? json_encode($quotedArr) : '[]'; ?>;
    const cleanedLabels = labels.map(label => label.replaceAll("'", ''));
    const rawBegData = <?php echo !empty($beg_assessment_student_data) ? json_encode($beg_assessment_student_data) : '[]'; ?>;
    const begData = Array.isArray(rawBegData) ? rawBegData : Object.values(rawBegData);
    const safebegData = processZeroValues(begData);

    const rawMidData = <?php echo !empty($mid_assessment_student_data) ? json_encode($mid_assessment_student_data) : '[]'; ?>;
    const midData = Array.isArray(rawMidData) ? rawMidData : Object.values(rawMidData);
    const safemidData = processZeroValues(midData);

    const rawEndData = <?php echo !empty($end_assessment_student_data) ? json_encode($end_assessment_student_data) : '[]'; ?>;
    const endData = Array.isArray(rawEndData) ? rawEndData : Object.values(rawEndData);
    const safeendData = processZeroValues(endData);

    // Check if all the arrays have values
    if (labels.length > 0 && safebegData.length > 0 && safemidData.length > 0 && safeendData.length > 0) {
        const data = {
            labels: cleanedLabels,
            datasets: [{
                data: safebegData,
                backgroundColor: 'rgb(154, 191, 222)',
                borderColor: 'rgb(255, 255, 255)',
                borderRadius: 10,
                barThickness: 17,
                borderColor: "rgba(0,0,0,0)",
                borderWidth: 1.5,
                originalData: begData // Store original data for tooltips
            }, {
                data: safemidData,
                backgroundColor: 'rgb(251, 205, 15)',
                borderColor: 'rgb(255, 255, 255)',
                borderRadius: 10,
                barThickness: 17,
                borderColor: "rgba(0,0,0,0)",
                borderWidth: 1.5,
                originalData: midData // Store original data for tooltips
            }, {
                data: safeendData,
                backgroundColor: 'rgb(68, 98, 172)',
                borderColor: 'rgb(255, 255, 255)',
                borderRadius: 10,
                barThickness: 17,
                borderColor: "rgba(0,0,0,0)",
                borderWidth: 1.5,
                originalData: endData // Store original data for tooltips
            }]
        };
        
        const config = {
            type: 'bar',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        min: 0,
                        max: 4,
                        ticks: {
                            font: {
                                size: 15
                            }
                        }
                    },
                    y: {
                        max: 100,
                        min: 0,
                        ticks: {
                            beginAtZero: true,
                            stepSize: 25,
                            callback: function (value, index, values) {
                                return value + '%';
                            },
                            font: {
                                size: 15
                            },
                            padding: 10
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                // Show original value in tooltip, not the processed value
                                const originalValue = context.dataset.originalData[context.dataIndex];
                                return originalValue + '%';
                            }
                        }
                    }
                }
            },
        };

        // Destroy existing chart if it exists
        if (chart_assessment_comparison) {
            chart_assessment_comparison.destroy();
        }

        chart_assessment_comparison = new Chart(ctx_assessment_comparison, config);
        chart_assessment_comparison.canvas.addEventListener('wheel', (e) => {
            e.preventDefault();
            scrollerAssessment(e, chart_assessment_comparison);
        });
    } else {
        console.error("One or more PHP arrays are empty.");
    }
}

// Initialize the assessment comparison chart
assessmnet_cmparison_chart();

// Helper function to process data (convert 0 to 1 for display)
function processDataForDisplay(dataArray) {
    return dataArray.map(value => value === 0 ? 0.1 : value);
}

function runChartjs() {
    const ctx = document.getElementById('progress-report-all-lessons-chart');
    
    if (ctx) {

        const originalData = [<?php echo implode(',', $correct_answers_graph); ?>];
        const processedData = processDataForDisplay(originalData);

        // Calculate appropriate scale based on data
        const maxValue = Math.max(...originalData);
        const yAxisMax = Math.max(5, maxValue + 1);
        const stepSize = 1;

        const data = {
            labels: [<?php echo implode(',', $quotedArr); ?>],
            datasets: [
                {
                    type: "line",
                    data: [<?php echo implode(',', $time_spend); ?>],
                    backgroundColor: "#FBCD0F",
                    fill: false,
                    borderColor: '#FBCD0F',
                    order: 0,
                    tension: 0.4
                },
                {
                    type: "bar",
                    data: processedData,
                    backgroundColor: 'rgb(68, 98, 172)',
                    order: 1,
                    borderRadius: 10,
                    barThickness: 15,
                    originalData: originalData
                }
            ]
        };
        
        const config = {
            type: 'bar',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        min: 0,
                        max: 7,
                        ticks: {
                            font: { size: 15 }
                        }
                    },
                    y: {
                        min: 0,
                        max: yAxisMax,
                        ticks: {
                            stepSize: stepSize,
                            precision: 0,
                            font: { size: 15 },
                            padding: 10
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        callbacks: {
                            label: function(tooltipItem) {
                                if (tooltipItem.datasetIndex === 0) {
                                    return tooltipItem.raw + ' Minutes';
                                } else if (tooltipItem.datasetIndex === 1) {
                                    const originalValue = tooltipItem.chart.data.datasets[1].originalData[tooltipItem.dataIndex];
                                    return originalValue + ' Questions';
                                }
                            }
                        }
                    }
                }
            },
        };
        
        if (myChart) {
            myChart.destroy();
        }
                
        myChart = new Chart(ctx, config);

        myChart.canvas.addEventListener('wheel', (e) => {
            e.preventDefault();
            scroller(e, myChart);
        });
    }
}
runChartjs();

function scroller(scroll, chart) {
    const dataLength = chart.data.labels.length;

    if (scroll.deltaY > 0) {
        chart.config.options.scales.x.min += 1;
        chart.config.options.scales.x.max += 1;

        if (chart.config.options.scales.x.max >= dataLength) {
            chart.config.options.scales.x.min = dataLength - 8;
            chart.config.options.scales.x.max = dataLength - 1;
        }
    } else if (scroll.deltaY < 0) {
        if (chart.config.options.scales.x.min <= 0) {
            chart.config.options.scales.x.min = 0;
            chart.config.options.scales.x.max = 7;
        } else {
            chart.config.options.scales.x.min -= 1;
            chart.config.options.scales.x.max -= 1;
        }
    }
    chart.update();
}

function scrollerAssessment(scroll, chart) {
    const dataLength = chart.data.labels.length;

    if (scroll.deltaY > 0) {
        chart.config.options.scales.x.min += 1;
        chart.config.options.scales.x.max += 1;

        if (chart.config.options.scales.x.max >= dataLength) {
            chart.config.options.scales.x.min = dataLength - 5;
            chart.config.options.scales.x.max = dataLength - 1;
        }
    } else if (scroll.deltaY < 0) {
        if (chart.config.options.scales.x.min <= 0) {
            chart.config.options.scales.x.min = 0;
            chart.config.options.scales.x.max = 4;
        } else {
            chart.config.options.scales.x.min -= 1;
            chart.config.options.scales.x.max -= 1;
        }
    }
    chart.update();
}

// Get the completed percentage from the data attribute
var completedPercentage = document.querySelector('.Class_Lesson_Reports_left').getAttribute('data-completed-percentage');

// Apply the background using the completed percentage
if (completedPercentage) {
    document.querySelector('.Class_Lesson_Reports_left').style.background = 'conic-gradient(#4163ae ' + completedPercentage + '%, #fbce06 0%)';
}

jQuery('#viewAnswersBtn').off('click').on('click', function() {
    var baseUrl = '<?php echo CURRENT_URL; ?>';
    var newUrl = baseUrl + '?tab=all-assessments-results&result-type=assessment';
    window.location.href = newUrl;
});

</script>