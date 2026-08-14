<?php
$class_id = isset($_GET['class_id']) && $_GET['class_id'] ? $_GET['class_id'] : '';
update_user_meta(get_current_user_id(), 'last_selected_class_id', $class_id);

$get_educator_class_id = get_user_meta(get_current_user_id(), 'educator_classes', true);

$educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));

$view_class_data = get_term($class_id);

// Check if the term is valid and not an error
if (is_wp_error($view_class_data) || !$view_class_data) {
   // echo "Invalid class data.";
} else {
    // Ensure term_id and taxonomy exist before accessing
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


$studentKeysArray = get_all_educator_students_multiple_classes(get_current_user_id(), $class_id, true);
$student_courses_strCheck = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $class_id);

$student_courses = explode(',',$student_courses_strCheck);
sort($student_courses);
$selected_student_course = isset($_GET['recent-selected']) ? $_GET['recent-selected'] : $student_courses[0];
$curr_selected_course = isset($_GET['curr-selected-course']) ? $_GET['curr-selected-course'] : $student_courses[0];

//TOP CONCEPTS TO WORK ON DATA START

$top_concepts_to_work_on_data = getTopConceptsToWorkOn('classroom',get_current_user_id(),null);
$top_concepts_to_work_on = isset($top_concepts_to_work_on_data['assessment']) ? $top_concepts_to_work_on_data['assessment'] : [];



$overall_completion_status = isset($top_concepts_to_work_on_data['overall_completion_status']) 
    ? $top_concepts_to_work_on_data['overall_completion_status'] 
    : 0;

$all_concepts_data = get_all_concepts_progress_data($student_courses,$studentKeysArray,true);
$selected_from_date = 0;
$selected_to_date = 0;
if(isset($_GET['from-date'])) $selected_from_date = $_GET['from-date'];
if(isset($_GET['to-date'])) $selected_to_date = $_GET['to-date'];

$total_attempted_questions = array();
$total_correct_answers_graph = array();
$time_spent = array();
$graph_labels = array();

if(isset($_GET['from-date']) && isset($_GET['to-date'])){
    $startloopday = date('Y-m-d', $_GET['from-date']);
    $endloopday = date('Y-m-d', $_GET['to-date']);
}else{
    $startloopday = date('Y-m-d', strtotime('last Monday')); 
    $endloopday = date('Y-m-d', strtotime('+4 days', strtotime("last Monday"))); 

    if($endloopday > date('Y-m-d')){
        $endloopday = date('Y-m-d');
    }
}                                                                                                                                                                                                                                                                                                                            
$startloopday = strtotime($startloopday);
$endloopday = strtotime($endloopday);

for ($i = $startloopday; $i <= $endloopday; $i = $i + 86400) {
    
    $total_count = 0;
    $total_answers_count = 0;
    $total_time_spend = 0;

    $graph_labels[] = date("d M",$i);

    foreach($studentKeysArray as $student){
        $filteredArray = array_filter($all_concepts_data, function ($subarray) use ($i,$student) {
            return (date('Y-m-d',$subarray['started']) ==  date('Y-m-d',$i)) && ($student == $subarray['student_id']);
        });

        if(!empty($filteredArray)){
            foreach($filteredArray as $key => $value) {
     
                $total_count += $value['count'];
                $total_answers_count += $value['score'];
                $total_time_spend += $value['timespent'];
            }
            $total_time_spend = round($total_time_spend/60);
        }else{
            $total_count += 0;
            $total_answers_count += 0;
            $total_time_spend += 0;
        }
    }

    $total_attempted_questions[] = $total_count;
    $total_correct_answers_graph[] = $total_answers_count;
    $time_spent[] = $total_time_spend;
}

$quotedData = array_map(function($value) {
    return '"' . date('M d', strtotime($value)) . '"';
}, $graph_labels);  

/******************** GET CONTENT IDs PRE-POST**********************/
$student_course_pre_post_content_ids = single_student_get_content_ids_by_assessment('pre-post',$selected_student_course,'');

/******************** GET CONTENT IDs BEG-MID-END**********************/
$student_course_beg_mid_end_content_ids = single_student_get_content_ids_by_assessment('beg-mid-end','',$student_grade);

/******************** GET BEG, MID AND END ASSESSMENTS **********************/

$beg_assessment_status = 'beg_assessment_status_' .$class_id;
$mid_assessment_status = 'mid_assessment_status_' .$class_id;
$end_assessment_status = 'end_assessment_status_' .$class_id;

$grade_beg_assessment_assign_status = get_user_meta( get_current_user_id(), $beg_assessment_status, true );
$grade_mid_assessment_assign_status = get_user_meta( get_current_user_id(), $mid_assessment_status, true );
$grade_end_assessment_assign_status = get_user_meta( get_current_user_id(), $end_assessment_status, true );

/******************** GET PRE ASSESSMENT STATUS CHECK **********************/
$total_yearly_assessment_questions = count($student_course_beg_mid_end_content_ids);

$beg_all_students_avg_assessment = array(
    'totalpercentageofallstudents' => 0,
    'total_score_percentage' => 0,
    'totaltime' => 0,
    'correct_answers' => 0,
    'total_correct_question' => 0,
);
$mid_all_students_avg_assessment = array(
    'totalpercentageofallstudents' => 0,
    'total_score_percentage' => 0,
    'totaltime' => 0,
    'correct_answers' => 0,
    'total_correct_question' => 0,
);
$end_all_students_avg_assessment = array(
    'totalpercentageofallstudents' => 0,
    'total_score_percentage' => 0,
    'totaltime' => 0,
    'correct_answers' => 0,
    'total_correct_question' => 0,
);

$students_pre_assessment_avg_status = array(
    'totalpercentageofallstudents' => 0,
    'totalscoreofallstudents' => 0,
);
$students_post_assessment_avg_status =  array(
    'totalpercentageofallstudents' => 0,
    'totalscoreofallstudents' => 0,
);

$students_pre_assessment_avg_status['status'] = 'not_started';
$students_post_assessment_avg_status['status'] = 'not_started';

$students_course_status = array(
    'totalpercentageofallstudents' => 0,
);
$students_course_status['status'] = 'not_started';

$pre_check_count = 0;
$post_check_count = 0;
$course_check_count = 0;

$validBegStudentCount = 0;
$validMidStudentCount = 0;
$validEndStudentCount = 0;

$preAssessmentStudentCount = 0;

foreach ($studentKeysArray as $id) {

    $beg_student_single_check = single_student_check_assessments_status($student_course_beg_mid_end_content_ids,'beg_year',$id, $class_id);
   if ($beg_student_single_check['status'] != 'not_started') {
    $validBegStudentCount++;
   }
    $beg_all_students_avg_assessment['totalpercentageofallstudents'] += $beg_student_single_check['assCompletionPercentage'];
    $beg_all_students_avg_assessment['total_score_percentage'] += $beg_student_single_check['total_score_percentage'];
    $beg_all_students_avg_assessment['total_correct_question'] += $beg_student_single_check['total_correct_question'];
    
    foreach($beg_student_single_check['result'] as $result){
        $beg_all_students_avg_assessment['totaltime'] += $result->time_spent;
        $beg_all_students_avg_assessment['correct_answers'] += $result->score;
    }

    $mid_student_single_check = single_student_check_assessments_status($student_course_beg_mid_end_content_ids,'mid_year',$id, $class_id);
   
    if ($mid_student_single_check['status'] != 'not_started') {
        $validMidStudentCount++;
    }
   
    $mid_all_students_avg_assessment['totalpercentageofallstudents'] += $mid_student_single_check['assCompletionPercentage'];
    $mid_all_students_avg_assessment['total_score_percentage'] += $mid_student_single_check['total_score_percentage'];
    $mid_all_students_avg_assessment['total_correct_question'] += $mid_student_single_check['total_correct_question'];

    foreach($mid_student_single_check['result'] as $result){
        $mid_all_students_avg_assessment['totaltime'] += $result->time_spent;
        $mid_all_students_avg_assessment['correct_answers'] += $result->score;
    }
    
    $end_student_single_check = single_student_check_assessments_status($student_course_beg_mid_end_content_ids,'end_year',$id, $class_id);
    
    if ($end_student_single_check['status'] != 'not_started') {
        $validEndStudentCount++;
    }
    
    $end_all_students_avg_assessment['totalpercentageofallstudents'] += $end_student_single_check['assCompletionPercentage'];
    $end_all_students_avg_assessment['total_score_percentage'] += $end_student_single_check['total_score_percentage'];
    $end_all_students_avg_assessment['total_correct_question'] += $end_student_single_check['total_correct_question'];

    foreach($end_student_single_check['result'] as $result){
        $end_all_students_avg_assessment['totaltime'] += $result->time_spent;
        $end_all_students_avg_assessment['correct_answers'] += $result->score;
    }

    $student_single_pre_check = single_student_check_assessments_status($student_course_pre_post_content_ids,'pre_assessment',$id, $class_id);
 
    $students_pre_assessment_avg_status['totalpercentageofallstudents'] += $student_single_pre_check['assCompletionPercentage'];
    $students_pre_assessment_avg_status['totalscoreofallstudents'] += $student_single_pre_check['total_score_percentage'];
    if($student_single_pre_check['status'] != 'not_started'){
        $preAssessmentStudentCount++;
        $students_pre_assessment_avg_status['status'] = 'in_progress';
    }
    if($student_single_pre_check['status'] == 'completed'){
        $pre_check_count++;
    }

    $student_single_post_check = single_student_check_assessments_status($student_course_pre_post_content_ids,'post_assessment',$id, $class_id);
    $students_post_assessment_avg_status['totalpercentageofallstudents'] += $student_single_post_check['assCompletionPercentage'];
    $students_post_assessment_avg_status['totalscoreofallstudents'] += $student_single_post_check['total_score_percentage'];
    if($student_single_post_check['status'] != 'not_started'){
        $students_post_assessment_avg_status['status'] = 'in_progress';
    }
    if($student_single_post_check['status'] == 'completed'){
        $post_check_count++;
    }

    $student_course_status = single_student_get_course_progress($selected_student_course,$id);
    $students_course_status['totalpercentageofallstudents'] += $student_course_status['assCompletionPercentage'];
    if($students_course_status['status'] != 'not_started'){
        $students_course_status['status'] = 'in_progress';
    }
    if($student_single_post_check['status'] == 'completed'){
        $course_check_count++;
    }
}

if(count($studentKeysArray) == $pre_check_count) $students_pre_assessment_avg_status['status'] = 'completed';
if(count($studentKeysArray) == $post_check_count) $students_post_assessment_avg_status['status'] = 'completed';
if(count($studentKeysArray) == $course_check_count) $students_course_status['status'] = 'completed'; ?>

<div id="single-class-content" class="tabcontent">
            <div id="single-students" class="tabcontent ss single-class-content_parent">
                <div class="students_header">
        <div class="custom-mutiple-class-with-headiing">
            <h2>Classroom</h2>
                <div class="multiple_classroom_data">
                    <select id="get_view_class_id">
                    <option selected="" disabled="">Change Classroom</option>
                        <?php 
                            foreach ($educator_class_ids as $educator_class_info) {
                                $single_class_data = get_term($educator_class_info);
                                ?>
                            <option <?php echo ($class_id == $single_class_data->term_id) ? 'selected' : '';?> value='<?php echo $single_class_data->term_id; ?>'><?php echo $single_class_data->name; ?></option>
                            <?php  }
                        ?>
                                
                    </select>
                </div>
            </div>

                </div>
                <div class="view_single_student_content">
                    <div class="single_studnet_loader_div"></div>
                    <div class="view_user_top">
                        <div class="view_student_content">
                            <div class="user_data_image">
                                <div class="image">
                                    <?php 
                                    $class_profile_img = get_term_meta($class_id, 'class_profile_img',true); 
                                    if($class_profile_img){ ?>
                                        <img id="single-class-profile-img" src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/classroomIcons/'.$class_profile_img; ?>'>
                                    <?php 
                                    }else{ ?>
                                        <img id="single-class-profile-img" src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'. getIcon(); ?>'>
                                    <?php 
                                    } ?>
                                    <button  class="single-class-content_profile_btn"><i class="fa fa-caret-right" aria-hidden="true"></i></button>
                                </div>
                                <div class="profile-image-list" style="display:none;">
                                    <?php
                                    $image_folder_path = MATHANDMOVEMENT_LEARNMASTER_PATH .'assets/classroomIcons/';
                                    $image_urls = array();

                                    $image_files = glob($image_folder_path . '/*.jpg');

                                    foreach ($image_files as $image_file) {
                                        $image_urls[] = MATHANDMOVEMENT_DIR_PATH . 'assets/classroomIcons/' . basename($image_file);
                                    }
                                    ?>
                                    <div class="profile-image-gallery">
                                        <?php foreach ($image_urls as $image_url): ?>
                                            <img data-bs-toggle="modal" data-bs-target="#verify-student-icon-change" class="profile-gallery-single-image" width="40" src="<?php echo $image_url; ?>" alt="Gallery Image">
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="name_and_class">
                                    <label><?php echo $view_class_data->name;?></label>
                                    <p><?php echo count($studentKeysArray);?> students</p>
                                </div>
                            </div>
                            <div class="view_student_yearly_assessments">
                                <div class="year_beginning_assessment yearly_assessments">
                                <div class="assessment_icon">
                                        <?php 
                                        if ($validBegStudentCount == 0 && $beg_all_students_avg_assessment['totalpercentageofallstudents'] == 0) {
                                            ?>
                                            <div class="assesment_icon_circle"></div>
                                        <?php 
                                        } else if ($validBegStudentCount != 0) {
                                            $average = $beg_all_students_avg_assessment['totalpercentageofallstudents'] / $validBegStudentCount;
                                            if ($average == 100) {
                                            ?>
                                                <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/check.svg'; ?>">
                                            <?php 
                                            } else { ?>
                                                <div class="assesment_icon_circle"></div>
                                            <?php 
                                            }
                                        }
                                        ?>
                                    </div>

                                    <div class="assessment_name">
                                        <label>Beginning of Year Baseline Assessment</label>
                                        <span class="assessment_results">
                                        Results: 
                                        <?php 
                                        echo (!empty($studentKeysArray) && $validBegStudentCount != 0) 
                                            ? round($beg_all_students_avg_assessment['total_score_percentage'] / $validBegStudentCount) 
                                            : '0'; 
                                        ?>%
                                        </span>

                                    </div>
                                </div>
                                <div class="year_middle_assessment yearly_assessments">
                                <div class="assessment_icon">
                                    <?php 
                                    if ($validMidStudentCount == 0 && $mid_all_students_avg_assessment['totalpercentageofallstudents'] == 0) {
                                        ?>
                                        <div class="assesment_icon_circle"></div>
                                    <?php 
                                    } else if ($validMidStudentCount != 0) {
                                        $average = $mid_all_students_avg_assessment['totalpercentageofallstudents'] / $validMidStudentCount;
                                        if ($average == 100) {
                                        ?>
                                            <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/check.svg'; ?>">
                                        <?php 
                                        } else { ?>
                                            <div class="assesment_icon_circle"></div>
                                        <?php 
                                        }
                                    }
                                    ?>
                                </div>

                                    <div class="assessment_name">
                                        <label>Middle of Year Check in Assessment</label>
                                        <span class="assessment_results">
                                            Results: 
                                            <?php 
                                            echo (!empty($studentKeysArray) && $validMidStudentCount != 0) 
                                                ? round($mid_all_students_avg_assessment['total_score_percentage'] / $validMidStudentCount) 
                                                : '0'; 
                                            ?>%
                                            </span>
                                    </div>
                                </div>
                                <div class="year_end_assessment yearly_assessments">
                                <div class="assessment_icon">
                                    <?php 
                                    if ($validEndStudentCount == 0 && $end_all_students_avg_assessment['totalpercentageofallstudents'] == 0) {
                                        ?>
                                        <div class="assesment_icon_circle"></div>
                                    <?php 
                                    } else if ($validEndStudentCount != 0) {
                                        $average = $end_all_students_avg_assessment['totalpercentageofallstudents'] / $validEndStudentCount;
                                        if ($average == 100) {    
                                        ?>
                                            <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/check.svg';?>">
                                        <?php
                                        } else { ?>
                                            <div class="assesment_icon_circle"></div>
                                        <?php 
                                        }
                                    } 
                                    ?>
                                </div>

                                    <div class="assessment_name">
                                        <label>End of Year Growth Assessment</label>
                                        <span class="assessment_results">
                                        Results: 
                                        <?php 
                                        echo (!empty($studentKeysArray) && $validEndStudentCount != 0) 
                                            ? round($end_all_students_avg_assessment['total_score_percentage'] / $validEndStudentCount) 
                                            : '0'; 
                                        ?>%
                                        </span>

                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="view_student_graph">
                            <div class="single_student_main_chart_date">
                                <div class="classroom-record">
									<label>Classroom Daily Records</label>
									<div class="rit-c">
									<div class="chart_top_right select_chart_date_range single_student_main_chart">
									<input type="text" placeholder="From : <?php if($selected_from_date){ echo date('m-d-Y',$selected_from_date);};?>" name="start_activity_date" id="start_activity_date" autocomplete="off"/>
									<input type="hidden" id="start_activity_date_unixtimestamp">
									</div>
								
                                <div class="chart_top_right select_chart_date_range single_student_main_chart">
									<input type="text" placeholder="To : <?php if($selected_to_date){ echo date('m-d-Y',$selected_to_date);};?>" name="end_activity_date" id="end_activity_date" autocomplete="off"/>
									<input type="hidden" id="end_activity_date_unixtimestamp">
                                </div>
								</div>
								</div>
                                <?php 
      
                                   //if(!empty($student_courses) && $student_courses_strCheck && array_sum($time_spent)){ ?>
                                        <div id="for_classroom_section" class="student_daily_records_colored_btns">
                                            <div class="student_daily_records_colored_btns_inner">
                                                <span></span>
                                                <p>Attempted Questions</p>
                                            </div>
                                            <div class="student_daily_records_colored_btns_inner    student_daily_records_colored_btns_inner_blue">
                                                <span></span>
                                                <p>Total Correct Answers</p>
                                            </div>
                                            <div class="student_daily_records_colored_btns_inner    student_daily_records_colored_btns_inner_yellow">
                                                <span></span>
                                                <p>Minutes Spent</p>
                                            </div>
                                        </div>
                                    <?php 
                                   // } ?>
                            </div>
                            <?php 
                            $attempted = is_array($total_attempted_questions) ? array_sum($total_attempted_questions) : 0;
                            $correct   = is_array($total_correct_answers_graph) ? array_sum($total_correct_answers_graph) : 0;
                            $time      = is_array($time_spent) ? array_sum($time_spent) : 0;
                            if ($attempted || $correct || $time) { ?>
                                <div class="single_classroom_main_chart" style="height:100%">
                                    <canvas id="single_classroom_bar_chart"></canvas>
                                </div>
                            <?php
                            }else{ ?>
                                <div class="progress_report_assessment_err">
                                    <div class="progress_report_assessment_err_inner">
                                        <p>Waiting for Student Submissions</p>
                                        <div>Once students submit lessons, results will populate here for you to review.</div>
                                    </div>
                                </div>
                            <?php
                            }?>
                        </div>
                        <div class="top_concepts_work_on">
                            <div class="top_four_concepts">
                                <h4>Top Concepts to Work On</h4>
                                <?php
                                if(!empty($top_concepts_to_work_on )){ 
                                    $courses_concepts = [];

                                    // Group concepts by course ID
                                    foreach ($top_concepts_to_work_on as $key => $value) {
                                        $courseId = get_post_meta($key, 'course_id', true);
                                        $courses_concepts[$courseId][] = [
                                            'key' => $key,
                                            'post_assessment_check' => $value['post_assessment_check'],
                                            'post' => $value['post'],
                                            'post_assessment_status' => $value['post_assessment_status']
                                        ];
                                    }
                                        $finalCount = 1; 
                                        $displayed_concepts = []; 

                                    foreach ($courses_concepts as $courseId => $concepts) {
                                        $count = 1; // Per course
                                        foreach ($concepts as $concept) {
                                                $raw_concept_title = get_field('concept_title', $concept['key']);
                                                if (!$raw_concept_title) continue;
                                                $concept_title = strtolower(trim($raw_concept_title));
                                                if (in_array($concept_title, $displayed_concepts)) {
                                                    continue; // skip duplicate globally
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
                    <div class="user_view_center">
                    <div class="user_recent_activity">
                        <div class="recent-top-block">
                            <label class="recent_activity_text">Recent Activity</label>
                            <form class="concept_progress_form">
                                <select name="recent-activity-courses" class="concept_progress_select">
                                    <option selected disabled>Change Course Here</option>
                                    <?php 
                                    if(!empty($student_courses) && $student_courses_strCheck){
                                        foreach($student_courses as $course){ ?>
                                            <option value="<?php echo $course;?>" <?php echo $selected_student_course == $course  ? 'selected' : '';?>><?php echo get_field('mat_name',$course);?></option>
                                        <?php
                                        }
                                    } ?>
                                </select>
                            </form>
                        </div>
                        <?php 
                        if(!empty($student_courses) && $student_courses_strCheck && !empty($studentKeysArray)){ ?>
                        <div class="recent-activity-slider-block">
                            <div class="single-student-recent pre_test_activity">
                                <div class="pre_test_name">
                                    <h6>Course Pre-Test</h6>
                                </div>
                                <div class="pre_test_progressBar">
                                    <div class="score_progressbar">
                                        <div class="progress-circle single-student-assessment-result">
                                            <span class="progress_text">
                                                <p id="pre-progress-percentage" class="progress_percentage"><?php echo round($students_pre_assessment_avg_status['totalscoreofallstudents']/count($studentKeysArray));?><sub>%</sub></p>
                                                <p class="progress_span">Final Score</p>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="completion_progressbar">
                                        <div class="score_progressbar">
                                            <div id="pre-progress-circle" class="progress-circle single-student-assessment-status" data-info="<?php echo $students_pre_assessment_avg_status['status'];?>">
                                                <span class="progress_text">
                                                    <p id="pre-progress-span" class="progress_span"><?php echo ucwords(str_replace('_',' ',$students_pre_assessment_avg_status['status']));?></p>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="Report_btn">
                                    <button onclick="window.location.href='<?php echo site_url('/?tab=all-assessments-results&result-type=mat-pre-post&assessment-result-type=pre_assessment');?>'">View Full Report</button>
                                </div>
                            </div>
                            <div class="single-student-recent course_activity">
                                <div class="single_student_course_title">
                                    <h6>Course Progress</h6>
                                </div>
                                <div class="progress-circle single-student-course-result">
                                    <span class="progress_text">    
                                        <p id="course-progress-percentage" class="progress_percentage"><?php echo round($students_course_status['totalpercentageofallstudents']/count($studentKeysArray));?><sub>%</sub></p>
                                        <p class="progress_span">Complete</p>
                                    </span>
                                </div>
                                <div class="Report_btn">
                                    <button><?php echo ucwords(str_replace('_',' ',$students_course_status['status']));?></button>
                                </div>
                            </div>
                            <div class="single-student-recent pre_test_activity">
                                <div class="pre_test_name">
                                    <h6>Course Post-Test</h6>
                                </div>
                                <div class="pre_test_progressBar">
                                    <div class="score_progressbar">
                                        <div class="progress-circle single-student-assessment-result">
                                            <span class="progress_text">
                                                <p id="post-progress-percentage" class="progress_percentage"><?php echo round($students_post_assessment_avg_status['totalscoreofallstudents']/count($studentKeysArray));?><sub>%</sub></p>
                                                <p class="progress_span">Final Score</p>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="completion_progressbar">
                                        <div class="score_progressbar">
                                            <div id="post-progress-circle" class="progress-circle single-student-assessment-status" data-info="<?php echo $students_post_assessment_avg_status['status'];?>">
                                                <span class="progress_text">
                                                    <p id="post-progress-span" class="progress_span"><?php echo ucwords(str_replace('_',' ',$students_post_assessment_avg_status['status']));?></p>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="Report_btn">
                                    <button onclick="window.location.href='<?php echo site_url('/?tab=all-assessments-results&result-type=mat-pre-post&assessment-result-type=post_assessment');?>'">View Full Report</button>
                                </div>
                            </div>
                        </div>
                        <?php 
                        }else{
                            echo '<div class="progress_report_assessment_err">
                                    <div class="progress_report_assessment_err_inner">
                                        <p>Waiting for Student Submissions</p>
                                        <div>Once students submit lessons, results will populate here for you to review.</div>
                                    </div>
                                </div>';
                        } ?>
                    </div>
                    <div class="user_concept_progress">
                        <div class="user_concept_progress_inner">
                            <div class="concept_progress_upper">
                                <label>Concept Understanding</label>
                                <form class="concept_progress_form">
                                    <select name="concept-progress-courses" class="concept_progress_select">
                                        <option selected disabled>Change Course Here</option>
                                        <?php 
                                        if(!empty($student_courses) && $student_courses_strCheck){
                                            foreach($student_courses as $course){ ?>
                                                <option <?php echo ($selected_student_course == $course) ? 'selected' : '';?> value="<?php echo $course;?>"><?php echo get_field('mat_name',$course);?></option>
                                            <?php
                                            }
                                        } ?>
                                    </select>
                                </form>
                            </div>

                            <?php
                            $concept_all_concepts_data = getPrePostConceptAssessmentDataRelativeCourseConcepts($selected_student_course, 'post', $studentKeysArray);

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
                            } else { 
                      
                                ?>
                                <div class="progress_report_assessment_err">
                                    <div class="progress_report_assessment_err_inner">
                                        <p>Waiting for Student Submissions</p>
                                        <div>Once students submit lessons, results will populate here for you to review.</div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                        <div class="User_Assignment-Result">
                            <div class="assessment__label-wrapper">
                                <label class="assigmnet-label">Assignment Results</label> 
                                <i class="fa fa-circle-info"></i>
                                <p>Results from course quizzes and assessments.</p>
                            </div>
                            <div class="User_Assignment-Result_mibble">
                                <div class="User_Assignment-Result_mibble_selections">
                                    <div class="User_Assignment_form_group User_Assignment_form_first-grp">
                                        <form class="User_Assignment_form">
                                            <label for="cars">COURSE:</label>
                                            <select name="single-classroom-result-table-course">
                                                <option value="all" selected="">All</option>
                                                <?php 
                                                if(!empty($student_courses) && $student_courses_strCheck){
                                                    foreach($student_courses as $course){ ?>
                                                        <option value="<?php echo $course;?>"><?php echo get_field('mat_name',$course);?></option>
                                                    <?php
                                                    }
                                                } ?>
                                            </select>
                                        </form>
                                    </div>
                                </div>
                                <div class="User_Assignment-Result_mibble_print">
                                    <i class="fa fa-print" aria-hidden="true"></i>
                                </div>
                            </div>
                            
                            <div class="User_Assignment-Result-table_outer">
                                <table class="User_Assignment-Result-table" id="single_classroom_assignment_result_table">
								<colgroup>
                                    <col class="user-col-1">
                                    <col class="user-col-2">
                                    <col class="user-col-3">
                                    <col class="user-col-4">
                                </colgroup>
                                    <thead class="assignment_thead">
                                    <tr>
                                        <th>
                                            <div class="th_title th_data">
                                                <span>TITLE</span>
                                            </div>
                                        </th>
                                        <th class="content-type">
                                            <div class="th_content th_data">
                                                <span>CONTENT TYPE</span>
                                            </div>
                                        </th>
                                        <th>
                                            <div class="th_time th_data">
                                                <span>TIME SPENT</span>
                                            </div>
                                        </th>
                                        <th>
                                            <div class="th_answers th_data">
                                                <span>CORRECT ANSWERS</span>
                                            </div>
                                        </th>
                                    </tr>
                                    </thead>

                                    <tbody class="assignment_tbody assignment_tbody_main">
                                    <?php 
                                    if(isset($_GET['table-selected-course']) && $_GET['table-selected-course']!= 'all'){
                                        $student_courses = array($_GET['table-selected-course']);
                                    }

                                    $getDetailedReport = getDetailedReportofClassroomOrSingleStudent($student_courses,$studentKeysArray);

                                    if(!empty($getDetailedReport) && !empty($student_courses) && $student_courses_strCheck){
                                        foreach($getDetailedReport as $courseKey => $courseDetail){ ?>
                                    
                                            <tr class="tr_parent tr_parent_second">
                                                <td class="tr_parent_title">
                                                    <span class="first_tr_span"> 
                                                        <button class="course_arrow_up_btn_icon">
                                                            <i class="fa fa-angle-down" aria-hidden="true"></i>
                                                        </button> 
                                                        <?php echo get_field('mat_name',$courseKey);?>
                                                    </span>
                                                </td>
                                                <td class="tr_parent_assignment tr_parent_assignment_color_cream"><span>Course</span></td>
                                                <td class="tr_parent_min"><?php echo student_assessment_total_time_spent($courseDetail['avg_totaltime']);?></td>
                                                <td class="tr_parent_answers"><?php echo $courseDetail['avg_correct_questions'].'/'.$courseDetail['total_questions'];?></td>
                                            </tr>
                                    
                                            <tr class="tr_child" style="display:none;">
                                                <td class="tr_child_title">
                                                    <span>Course Pre-Test</span>
                                                </td>
                                                <td class="tr_child_course"><span>Pre-Assessment</span></td>
                                                <td class="tr_child_min"><?php echo student_assessment_total_time_spent($courseDetail['status_pre']['avg_totaltime']);?></td>
                                                <td class="tr_child_answers"><?php echo $courseDetail['status_pre']['avg_correct_questions']."/".$courseDetail['status_pre']['total_questions'];?></td>
                                            </tr>
                                    
                                            <?php
                                            if(isset($courseDetail['status_lessons'])):
                                                foreach($courseDetail['status_lessons'] as $lesson_key => $lessonDetail){ ?>
                                                    <tr class="tr_child tr_child_lesson_quiz" style="display:none;">
                                                        <td class="tr_child_title">
                                                            <span><?php echo get_the_title($lesson_key);?></span>
                                                        </td>
                                                        <td class="tr_child_course"><span>Lesson</span></td>
                                                        <td class="tr_child_min"><?php echo student_assessment_total_time_spent($lessonDetail['avg_totaltime']);?></td>
                                                        <td class="tr_child_answers"><?php echo $lessonDetail['avg_correct_questions'].'/'.$lessonDetail['total_questions'];?></td>
                                                    </tr>
                                                <?php 
                                                }
                                            endif; ?>
                                    
                                            <tr class="tr_child tr_child_post_test" style="display:none;">
                                                <td class="tr_child_title">
                                                    <span>Course Post-Test</span>
                                                </td>
                                                <td class="tr_child_course"><span>Post-Assessment</span></td>
                                                <td class="tr_child_min"><?php echo student_assessment_total_time_spent($courseDetail['status_post']['avg_totaltime']);?></td>
                                                <td class="tr_child_answers"><?php echo $courseDetail['status_post']['avg_correct_questions']."/".$courseDetail['status_post']['total_questions'];?></td>
                                            </tr>
                                        <?php
                                        }
                                    } ?>
                                        
                                    <tr class="tr_parent">
                                        <td class="tr_parent_title">
                                            <span>Beginning of the Year Assessment</span>
                                        </td>
                                        <td class="tr_parent_assignment"><span>Baseline Assessment</span></td>
                                        <?php 
                                        if($grade_beg_assessment_assign_status){ ?>
                                            <td class="tr_parent_min"><?php echo $beg_all_students_avg_assessment['totaltime'] ? student_assessment_total_time_spent(round($beg_all_students_avg_assessment['totaltime']/count($studentKeysArray))): '0 seconds';?></td>
                                            <td class="tr_parent_answers">
                                            <?php 
                                            if (!empty($studentKeysArray) && $validBegStudentCount > 0) {
                                                $avgCorrect = round($beg_all_students_avg_assessment['total_correct_question'] / $validBegStudentCount);
                                                echo $avgCorrect . "/" . $total_yearly_assessment_questions;
                                            } else {
                                                echo " ";
                                            }
                                            ?>
                                            </td>
                                        <?php 
                                        }else{ ?>
                                            <td colspan="3" style="text-align:center;" class="tr_parent_assessment_status">Assessment not assigned.</td>
                                        <?php
                                        } ?>
                                    </tr>
                                    
                                    <tr class="tr_parent">
                                        <td class="tr_parent_title">
                                            <span>Mid-Year Assessment</span>
                                        </td>
                                        <td class="tr_parent_assignment"><span>Progress Assessment</span></td>
                                        <?php 
                                        if($grade_mid_assessment_assign_status){ ?>
                                            <td class="tr_parent_min"><?php echo $mid_all_students_avg_assessment['totaltime'] ? student_assessment_total_time_spent(round($mid_all_students_avg_assessment['totaltime']/count($studentKeysArray))): '0 seconds';?></td>
                                            <td class="tr_parent_answers">
                                            <?php 
                                                if (!empty($studentKeysArray) && $validMidStudentCount > 0) {
                                                    $avgMidCorrect = round($mid_all_students_avg_assessment['total_correct_question'] / $validMidStudentCount);
                                                    echo $avgMidCorrect . "/" . $total_yearly_assessment_questions;
                                                } else {
                                                    echo "";
                                                }
                                            ?>
                                            </td>
                                        <?php 
                                        }else{ ?>
                                            <td colspan="3" style="text-align:center;" class="tr_parent_assessment_status">Assessment not assigned.</td>
                                        <?php
                                        } ?>
                                    </tr>

                                    <tr class="tr_parent">
                                        <td class="tr_parent_title">
                                            <span>End of the Year Assessment</span>
                                        </td>
                                        <td class="tr_parent_assignment"><span>Summative Assessment</span></td>
                                        <?php 
                                        if($grade_end_assessment_assign_status){ ?>
                                            <td class="tr_parent_min"><?php echo $end_all_students_avg_assessment['totaltime'] ? student_assessment_total_time_spent(round($end_all_students_avg_assessment['totaltime']/count($studentKeysArray))): '0 seconds';?></td>
                                            <td class="tr_parent_answers">
                                            <?php 
                                                if (!empty($studentKeysArray) && $validEndStudentCount > 0) {
                                                    $avgEndCorrect = round($end_all_students_avg_assessment['total_correct_question'] / $validEndStudentCount);
                                                    echo $avgEndCorrect . "/" . $total_yearly_assessment_questions;
                                                } else {
                                                    echo "";
                                                }
                                                ?>
                                            </td>
                                            <?php 
                                        }else{ ?>
                                            <td colspan="3" style="text-align:center;" class="tr_parent_assessment_status">Assessment not assigned.</td>
                                        <?php
                                        } ?>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
             <!-- VERIFY STUDENT ICON CHANGE -->
            <div class="modal fade" id="verify-student-icon-change" tabindex="-1" aria-labelledby="verify-student-icon-change-Label" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">Are you sure you want to make this change?</div>
                        <input type="hidden" value="" id="hidden-icon-name" >
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">NO</button>
                            <button type="button" class="btn btn-primary verify-icon-change">Yes</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <style>
        select#get_view_class_id {
        background-color: #fff;
        border: unset;
        font-size: 14px;
        border-radius: 10px;
    }
    </style>
        <script>
            jQuery('.recent-activity-slider-block').slick({
                infinite: false,
                speed: 300,
                slidesToShow: 2,
                slidesToScroll: 1,
                arrows :true,
                responsive: [
                    {
                    breakpoint: 1024,
                    settings: {
                        slidesToShow: 2,
                        slidesToScroll: 1,
                    }
                    },
                    {
                    breakpoint: 600,
                    settings: {
                        slidesToShow: 2,
                        slidesToScroll: 1,
                    }
                    },
                    {
                    breakpoint: 480,
                    settings: {
                        slidesToShow: 1,
                        slidesToScroll: 1,
                    }
                    }
                ]
                });


    jQuery('select[name="concept-progress-courses"]').change(function () {

        event.preventDefault();
        jQuery('.loader_div').show();
        var value = jQuery(this).val();
        var currentUrl = window.location.href;
        var url = new URL(currentUrl);
        var queryParams = new URLSearchParams(url.search);

        queryParams.set("recent-selected", value);

        var updatedUrl = url.origin + url.pathname + '?' + queryParams.toString();

        history.replaceState(null, null, updatedUrl);
        window.location.reload();
    });

    const ctx = document.getElementById('single_classroom_bar_chart');
      if(ctx){
        const data = {
            labels: [<?php echo implode(',',$quotedData);?>],
            datasets: [
                {
                    type: "line",
                    data: [<?php echo implode(',',$time_spent);?>],
                    backgroundColor: "#FBCD0F",
                    fill: false,
                    borderColor: '#FBCD0F',
                    order:0,
                    tension: 0
                },
                {
                    type: "bar",
                    data:  [<?php echo implode(',',$total_attempted_questions);?>],
                    backgroundColor: 'rgb(154, 191, 222)',
                    order:1,
                    borderRadius: 10,
                    borderSkipped: false,
                },
                {
                    type: "bar",
                    data: [<?php echo implode(',',$total_correct_answers_graph);?>],
                    backgroundColor: 'rgb(68, 98, 172)',
                    order:2,
                    borderRadius: 10,
                    borderSkipped: false,
                }
            ]
        };
        
        const config = {
            type: 'bar',
            data: data,
            options: {
                barPercentage: 0.7,
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        min:0,
                        max:10,
                        ticks: {
                                font: {
                                    size: 15 // Adjust this value to increase font size
                                }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        min:0,
                        ticks: {
                            stepSize: 5,
                            font: {
                                    size: 15 // Adjust this value to increase font size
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
                            label: function(tooltipItem) {
                                if (tooltipItem.datasetIndex === 0) {
                                    return tooltipItem.raw + ' Minutes';
                                } else if (tooltipItem.datasetIndex === 1) {
                                    return tooltipItem.raw + ' Questions';
                                } else if (tooltipItem.datasetIndex === 2) {
                                    return tooltipItem.raw + ' Questions';
                                }
                            }
                        }
                    }
                }
            },
        };
                
        var myChart = new Chart(ctx,config);

        myChart.canvas.addEventListener('wheel',(e)=>{
            e.preventDefault();
            scroller(e,myChart);
        })
    }

    function scroller(scroll,chart){
        const dataLength = chart.data.labels.length;

        if(scroll.deltaY > 0 ){
            chart.config.options.scales.x.min += 1;
            chart.config.options.scales.x.max += 1;

            if(chart.config.options.scales.x.max >= dataLength){
                chart.config.options.scales.x.min = dataLength - 11;
                chart.config.options.scales.x.max = dataLength - 1;
            }

        }else if(scroll.deltaY < 0 ){
            if(chart.config.options.scales.x.min <= 0){
                chart.config.options.scales.x.min = 0;
                chart.config.options.scales.x.max = 10;
            }else{
                chart.config.options.scales.x.min -= 1;
                chart.config.options.scales.x.max -= 1;
            }
        
        }else{
        // do nothing
        }
        chart.update();
    }
    var selected_from_date = <?php echo $selected_from_date*1000; ?>;
    if(!selected_from_date){
        var selected_from_date = new Date();
    }else{
        var selected_from_date = new Date(selected_from_date);
    }

    var user_classroom_id = <?php echo $class_id;?>;

    jQuery('#start_activity_date').datetimepicker({
            timepicker:false,
            format: "m-d-Y",
            scrollMonth	: false,		
            scrollTime	: false,		
            scrollInput : false,
            maxDate : 0,
            onGenerate:function( ct ){
                jQuery(this).find('.xdsoft_date.xdsoft_weekend')
                .addClass('xdsoft_disabled');
            },
            defaultDate: selected_from_date,
            onSelectDate: function (ct, $i) {
                    var selected_date = new Date(ct);
                    jQuery('#end_activity_date').datetimepicker('setOptions', {minDate:ct} );
                    var get_time = Math.floor(selected_date.getTime()/1000);
                    jQuery('input[id="start_activity_date_unixtimestamp"]').val(get_time);

                    var end_activity_date_unixtimestamp = jQuery('input[id="end_activity_date_unixtimestamp"]').val();
                    if(end_activity_date_unixtimestamp){
                        jQuery('.loader_div').show();
                        window.location.href = window.location.origin + window.location.pathname + '?tab=allclassrooms&class_id='+user_classroom_id+'&from-date='+start_activity_date_unixtimestamp+'&to-date='+get_time;
                    }
                }
    });

    var selected_to_date = <?php echo $selected_to_date*1000; ?>;
    if(!selected_to_date){
        var selected_to_date = new Date();
    }else{
        var selected_to_date = new Date(selected_to_date);
    }

        jQuery('#end_activity_date').datetimepicker({
                timepicker:false,
                format: "m-d-Y",
                scrollMonth	: false,		
                scrollTime	: false,		
                scrollInput : false,
                maxDate : 0,
                onGenerate:function( ct ){
                    jQuery(this).find('.xdsoft_date.xdsoft_weekend')
                    .addClass('xdsoft_disabled');
                },
                defaultDate: selected_to_date,
                onSelectDate: function (ct, $i) {
                        var selected_date = new Date(ct);
                        jQuery('#start_activity_date').datetimepicker('setOptions', {maxDate:ct} );
                        var get_time = Math.floor(selected_date.getTime()/1000);
                        jQuery('input[id="end_activity_date_unixtimestamp"]').val(get_time);

                        var start_activity_date_unixtimestamp = jQuery('input[id="start_activity_date_unixtimestamp"]').val();
                        if(start_activity_date_unixtimestamp){
                            jQuery('.loader_div').show();
                            window.location.href = window.location.origin + window.location.pathname + '?tab=allclassrooms&class_id='+user_classroom_id+'&from-date='+start_activity_date_unixtimestamp+'&to-date='+get_time;
                        }
                    }
        });

        jQuery('select[name="recent-activity-courses"]').change(function () {
            jQuery('.loader_div').show();
            var id = jQuery(this).val();
            window.location.href= '<?php echo site_url('/?tab=allclassrooms&class_id='.$class_id);?>'+'&recent-selected='+id;
        });

        function progress_check_circle(element,check_type) {
        if(check_type == 'status'){
            let circularProgress = element;
            let info = circularProgress.dataset.info;
            if(info == 'not_started'){
                return false; 
            }else if(info == 'completed'){
                var color = 'rgb(19, 167, 34)';
            }else if(info == 'in_progress'){
                var color = 'rgb(251 205 15)'; 
            }
            let speed = 1;
            let progressEndValue = 100;
            let progressStartValue = 0;
            let progress = setInterval(() => {
               progressStartValue++;
                circularProgress.style.background = `conic-gradient(${color} ${progressStartValue * 3.6}deg, transparent 0deg)`
                if (progressStartValue == progressEndValue) {
                    clearInterval(progress);
                }
            }, speed);

        }else{
            let circularProgress = element,
                progressElement = element.querySelector(".progress_percentage");

            let progressValue = parseInt(progressElement.textContent);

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
    }

    var progressCircles = document.querySelectorAll(".progress-circle.single-student-assessment-status");
    if(progressCircles){
        progressCircles.forEach(circle => { 
            progress_check_circle(circle,'status');
        });
    }

    var percentageCircles = document.querySelectorAll(".progress-circle.single-student-assessment-result");
    if(percentageCircles){
        percentageCircles.forEach(circle => {
            progress_check_circle(circle,'percentage');
        });
    }

    var courseCircles = document.querySelectorAll(".progress-circle.single-student-course-result");
    if(courseCircles){
        courseCircles.forEach(circle => {
            progress_check_circle(circle,'course');
        });
    }

    jQuery('.course_arrow_up_btn_icon').click(function(e){
        if(jQuery(this).children('i').hasClass('fa-angle-down')){
            jQuery(this).children('i').removeClass('fa-angle-down');
            jQuery(this).children('i').addClass('fa-angle-up');
        }else{
            jQuery(this).children('i').removeClass('fa-angle-up');
            jQuery(this).children('i').addClass('fa-angle-down');
        }
        jQuery(this).parents('tr').nextUntil('.tr_parent').fadeToggle('5000');
    })

    jQuery('.single-class-content_profile_btn').click(function(e){
        jQuery('.profile-image-list').toggle();
    })

    jQuery(document).on('click',function(event){
        if(!event.target.closest('.single-class-content_profile_btn') && !event.target.closest('.profile-image-list')  ){
            jQuery('.profile-image-list').hide();
        }
    })

    jQuery('.profile-gallery-single-image').click(function(e){
        let iconSrc = jQuery(this).attr('src');
        iconSrc = iconSrc.split("/");
        var iconName = iconSrc[iconSrc.length-1];
        jQuery('#hidden-icon-name').val(iconName);
    })

    jQuery('.verify-icon-change').click(function(e){
    var iconName = jQuery('#hidden-icon-name').val();
    jQuery('.loader_div').show();

    jQuery.ajax({
        type: "post",
        url: mathandmovementAjaxScript,
        data: {
            action: "educator_save_class_icon",
            'icon-name': iconName,
            'class-id': <?php echo (int)$class_id;?>
        },
        success: function (response) {
            parsedData = JSON.parse(response);
            iconUrl = "<?php echo MATHANDMOVEMENT_DIR_PATH . 'assets/classroomIcons/';?>"+iconName;
            jQuery("#single-class-profile-img").attr('src',iconUrl);
            jQuery("#verify-student-icon-change").modal('hide');
            jQuery('.loader_div').hide();
        }
    })
    })

    jQuery('select[name="single-classroom-result-table-course"]').change(function () {
        let course_id =jQuery(this).val();
        var path =window.location.href;
        var pathArr = path.split('&');
        var notFound = false;

        pathArr.forEach((element,index,arr) => {
            var newArr = element.split('=');
            if(newArr.includes('table-selected-course')){
                var newArrString = 'table-selected-course='+course_id;
                pathArr[index] = newArrString;
                notFound = true;
            }
        });
        if(!notFound){
            pathArr[pathArr.length] = 'table-selected-course='+course_id;
        }
        
        window.location.replace(pathArr.join('&'));
    });

     jQuery("#get_view_class_id").change(function () {
        jQuery('.loader_div').show();
        var selectedClassId = jQuery(this).val();

        if (selectedClassId) {
            // Save selected class to user meta via AJAX
            jQuery.ajax({
                url: mathandmovementAjaxScript, 
                method: "POST",
                data: {
                    action: "save_last_selected_class_to_usermeta",
                    class_id: selectedClassId,
                },
                success: function(response) {
                    // Optional: Handle response
                    console.log("Class saved to user meta.");
                    // Now redirect
                    window.location.href = "<?php echo CURRENT_URL; ?>?tab=allclassrooms&class_id=" + selectedClassId;
                    jQuery('.loader_div').hide();
                }
            });
        }
    });

    jQuery('.User_Assignment-Result_mibble_print').click(function(e){
        e.preventDefault();
        jQuery('.tr_child').show();
        jQuery('.User_Assignment-Result-table').print({
            globalStyles: true,
            mediaPrint: true,
            stylesheet: null,
            noPrintSelector: ".no-print",
            iframe: true,
            append: null,
            prepend: null,
            manuallyCopyFormValues: true,
            deferred: jQuery.Deferred().done(function() {
                jQuery('.tr_child').hide();
            })
        });
    })
    </script>