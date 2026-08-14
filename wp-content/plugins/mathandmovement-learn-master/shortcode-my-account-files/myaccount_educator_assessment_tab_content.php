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
    // Check if term_id and taxonomy exist
    if (isset($view_class_data->term_id) && isset($view_class_data->taxonomy)) {
        $sub_terms = get_term_children($view_class_data->term_id, $view_class_data->taxonomy);

        if (!empty($sub_terms)) {
            $sub_term = get_term($sub_terms[0], $view_class_data->taxonomy);
            
            if (!is_wp_error($sub_term) && $sub_term) {
                $student_grade = strtolower($sub_term->name);
                $educator_grade_level = $sub_term->name;
            } 
        }
    } 
}

$class_name = get_term($educator_class_id);


$studentKeysArray = get_all_educator_students_multiple_classes(get_current_user_id(), $educator_class_id, true);
$student_courses_strCheck = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $educator_class_id);
$student_courses = explode(',', $student_courses_strCheck);

sort($student_courses);
$curr_selected_course = isset($_GET['curr-selected-course']) ? $_GET['curr-selected-course'] : $student_courses[0];

$custom_lessons_list = learndash_get_lesson_list($curr_selected_course);
//TOP CONCEPTS TO WORK ON DATA START

$top_concepts_to_work_on_data = getTopConceptsToWorkOn('classroom',get_current_user_id(),null);
   // echo"<pre>"; print_r($top_concepts_to_work_on_data); echo"</pre>";

$top_concepts_to_work_on = isset($top_concepts_to_work_on_data['assessment']) ? $top_concepts_to_work_on_data['assessment'] : [];
$overall_completion_status = isset($top_concepts_to_work_on_data['overall_completion_status']) 
    ? $top_concepts_to_work_on_data['overall_completion_status'] 
    : 0;

$view_class_data = get_term($educator_class_id);


if (is_wp_error($view_class_data) || !$view_class_data) {
 //   echo "Invalid educator class data.";
} else {
    // Ensure term_id and taxonomy are set
    if (isset($view_class_data->term_id) && isset($view_class_data->taxonomy)) {
        $sub_terms = get_term_children($view_class_data->term_id, $view_class_data->taxonomy);

        if (!empty($sub_terms)) {
            $sub_term = get_term($sub_terms[0], $view_class_data->taxonomy);

            if (!is_wp_error($sub_term) && $sub_term) {
                $grade_name = strtolower($sub_term->name);
            } 
        }
    }
}



$content_ids = single_student_get_content_ids_by_assessment('beg-mid-end', '', $grade_name);

$beg_student_status_check = assessment_yearly_status_check($content_ids, $studentKeysArray, 'beg_year', $educator_class_id);
$mid_student_status_check = assessment_yearly_status_check($content_ids, $studentKeysArray, 'mid_year', $educator_class_id);
$end_student_status_check = assessment_yearly_status_check($content_ids, $studentKeysArray, 'end_year', $educator_class_id);

// PHP CODE TO GET DATA FOR THE TO STUDENT PROGRESS GRAPH 

$graph_selected_course = $student_courses[0];
$course_lessons_data = learndash_get_course_lessons_list($graph_selected_course);
$firstElement = reset($course_lessons_data);
$first_lesson_id = isset($firstElement['id']) ? $firstElement['id'] : [];
$lesson = $first_lesson_id;

$correct_answers_graph = array();
$time_spend = array();
$student_names = array();

$quiz_list = learndash_get_lesson_quiz_list($lesson);
foreach ($quiz_list as $quiz) {
    foreach ($studentKeysArray as $student) {
        $stu_sing_name = get_userdata($student)->display_name;
        if (!in_array($stu_sing_name, $student_names)) $student_names[] = $stu_sing_name;
        $quiz_progress = learndash_user_get_quiz_progress($student, $quiz['id'], $course);
        if (!empty($quiz_progress)) {

            end($quiz_progress);
            $lastValue = current($quiz_progress);

            if (isset($time_spend[$student])) {
                $time_spend[$student] =  $time_spend[$student] + number_format((int)$lastValue['timespent'] / 60, 1);
            } else {
                $time_spend[$student] = number_format((int)$lastValue['timespent'] / 60, 1);
            }

            if (isset($correct_answers_graph[$student])) {
                $correct_answers_graph[$student] =  $correct_answers_graph[$student] + (int)$lastValue['score'];
            } else {
                $correct_answers_graph[$student] = (int)$lastValue['score'];
            }
        } else {
            if (isset($time_spend[$student])) {
                $time_spend[$student] =  (int)$time_spend['timespent'] + 0;
            } else {
                $time_spend[$student] = 0;
            }

            if (isset($correct_answers_graph[$student])) {
                $correct_answers_graph[$student] =  (int)$correct_answers_graph['score'] + 0;
            } else {
                $correct_answers_graph[$student] = 0;
            }
        }
    }
}
$correct_answers_graph = array_values($correct_answers_graph);
$time_spend = array_values($time_spend);
$quotedArr = array_map(function ($item) {
    return "'$item'";
}, $student_names);



?>

<div id="my_teaching_plan" class="tabcontent">
    <div class="my_teaching_plan_main_heading">
    <div class="custom-mutiple-class-with-headiing">
    <h2>My Teaching Plan</h2>
        <div class="multiple_classroom_data">
            <select id="get_multi_class_id" data-page-type="my_teaching_plan">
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

    <div class="manage_graph_teaching_plan">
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
        <div class="manage_teaching_plan_graph">
            <div class="teaching_graph_heading_n_inputs">
                <h4>Student Progress</h4>
                <form class="teaching_plan_graph_form">
                    <select class="student_progress_change_course" name="student_progress_change_course" id="student_progress_change_course">
                        <option value="Select Course" selected disabled>Select Course</option>
                        <?php 
                            if(!empty($student_courses) && $student_courses_strCheck){
                                foreach($student_courses as $course){ ?>
                                    <option <?php echo ($curr_selected_course == $course) ? 'selected' : '';?> value="<?php echo $course;?>"><?php echo get_field('mat_name',$course);?></option>
                                <?php
                                }
                            }
                        ?>
                    </select>
                    <select class="student_progress_lesson_populate" name="student_progress_lesson_populate" id="student_progress_lesson_populate">
                        <option value="Select Lesson" selected disabled>Select Lesson</option>
                        <?php 
                            if(!empty($custom_lessons_list)){
                                foreach($custom_lessons_list as $cus_lesson){ ?>
                                    <option <?php echo ($lesson == $cus_lesson->ID) ? 'selected' : '';?> value="<?php echo $cus_lesson->ID;?>"><?php echo $cus_lesson->post_title;?></option>
                                <?php
                                }
                            }
                        ?>

                    </select>
                </form>
            </div>
            <div id="top-chart-bottom-section">
                <?php
                if(!empty($student_courses) && $student_courses_strCheck && array_sum($time_spend)){
                    echo '<div class="teachinf_plan_student_progress_btn">
                                <div class="teachinf_plan_student_progress_btn_inner">
                                    <div class="teachinf_plan_student_progress_colored"></div>
                                    <span>Time Spent</span>
                                </div>
                                <div class="teachinf_plan_student_progress_btn_inner">
                                    <div class="teachinf_plan_student_progress_colored teachinf_plan_student_progress_colored_blue"></div>
                                    <span>Correct Answers</span>
                                </div>
                            </div>
                            <div class="chart" style="height:240px">
                                <canvas id="teaching-plan-student-progress-chart"></canvas>
                            </div>';
                } else {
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
        <div class="manage_teaching_plan_data">
            <div class="manage_left">
                <i class="fa fa-bullhorn" aria-hidden="true"></i>
                <label class="grade_level_ass_label">Grade Level Assessments</label>
            </div>
            <div class="manage_right">
                <div class="manage_right_inner">
                    <i class="fa fa-check <?php if(isset($beg_student_status_check['status']) && $beg_student_status_check['status'] == 'completed') echo 'checked'; ?>" aria-hidden="true"></i>
                    <div class="manage_right_inner_text">
                       <!--  <h3><?php //echo ucwords($student_grade); ?> Beginning-Year Review</h3> -->
                       <h3>Beginning of the Year Assessment</h3>
                        <?php
                        if(isset($beg_student_status_check['status']) && $beg_student_status_check['status'] == 'completed') echo "<p>Average Classroom Results : ".$beg_student_status_check['total_score_percentage']."%</p>"; ?>
                    
                    <?php
                    if(isset($beg_student_status_check['status']) && $beg_student_status_check['status'] == 'completed') echo '<button onclick="window.location.href=\'' . CURRENT_URL.'/?tab=progress' . '\'">View Full Results</button>'; ?>
                </div>
                </div>

                <div class="manage_right_inner">
                    <i class="fa fa-check <?php if(isset($mid_student_status_check['status']) && $mid_student_status_check['status'] == 'completed') echo 'checked'; ?>" aria-hidden="true"></i>
                    <div class="manage_right_inner_text">
                        <!-- <h3><?php //echo ucwords($student_grade); ?> Mid-Year Review</h3> -->
                        <h3>Mid-Year Progress Assessment</h3>
                        <?php
                        if(isset($mid_student_status_check['status']) && $mid_student_status_check['status'] == 'completed') echo "<p>Average Classroom Results : ".$mid_student_status_check['total_score_percentage']."%</p>"; ?>
                    
                    <?php
                    if(isset($mid_student_status_check['status']) && $mid_student_status_check['status'] == 'completed') echo '<button onclick="window.location.href="' . CURRENT_URL.'/?tab=progress' . '">View Full Results</button>'; ?>
                </div>
                </div>

                <div class="manage_right_inner">
                    <i class="fa fa-check <?php if (isset($end_student_status_check['status']) && $end_student_status_check['status'] == 'completed') echo 'checked'; ?>" aria-hidden = "true"></i>
                    <div class="manage_right_inner_text">
                        <!-- <h3><?php //echo ucwords($student_grade); ?> End-Year Review</h3> -->
                        <h3>End of Year Growth Assessment</h3>
                        <?php
                        if (isset($end_student_status_check['status']) && $end_student_status_check['status'] == 'completed') echo "<p>Average Classroom Results : ".$end_student_status_check['total_score_percentage']."%</p>"; ?>
                    
                    <?php
                    if (isset($end_student_status_check['status']) && $end_student_status_check['status'] == 'completed') echo '<button onclick="window.location.href="' . CURRENT_URL.'/?tab=progress'.'">View Full Results</button>'; ?>
                </div>
                </div>
            </div>
        </div>
        <div class="current_lessons current_single">
            <?php
            $educator_class_data = get_term($educator_class_id);

            // Check if the term is valid
            if (is_wp_error($educator_class_data) || !$educator_class_data) {
               // echo "Invalid educator class data.";
            } else {
                // Ensure term_id and taxonomy are set
                if (isset($educator_class_data->term_id) && isset($educator_class_data->taxonomy)) {
                    $sub_terms = get_term_children($educator_class_data->term_id, $educator_class_data->taxonomy);
            
                    if (!empty($sub_terms)) {
                        $sub_term = get_term($sub_terms[0], $educator_class_data->taxonomy);
            
                        if (!is_wp_error($sub_term) && $sub_term) {
                            $class_grade = $sub_term->name;
                        }
                    } 
                } 
            }

            $get_multiples_classes_teaching = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $educator_class_id);
            $myteachingplan_courses = explode(",", $get_multiples_classes_teaching);
            $args = array(
                'post_type' => 'sfwd-courses',
                'posts_per_page' => -1,
                'tax_query' => array(
                    array(
                        'taxonomy' => 'ld_course_category',
                        'field' => 'slug',
                        'terms' => 'student_course'
                    ),
                ),
                'meta_query' => array(
                    array(
                        'key' => 'custom_course_grade_level',
                        'value' => $class_grade,
                        'compare' => '=',
                    ),
                ),
            );
            $all_courses = new WP_Query($args); ?>
            <div id="find_activities" class="tabcontent current-courses-parent">
                <?php       
                 if ($all_courses->have_posts()) : ?>
                    <div class="find_activities_body">
                        <div onclick="window.location.href='<?php echo CURRENT_URL.'/?tab=find-courses'; ?>'" class="current_lessons current_single_btn"><i class="fa fa-plus" aria-hidden="true"></i></div>
                        <h5>Current Courses</h5>
                        <?php
                        if ($all_courses->have_posts()) :
                            while ($all_courses->have_posts()) :
                                $all_courses->the_post();
                                
                                if (in_array(get_the_id(), $myteachingplan_courses)) {
                                    $checked = "checked";
                                } else {
                                    $checked = "";
                                    continue;
                                }

                                // if (in_array(get_the_id(), $myteachingplan_courses)) $checked = "checked";
                                // else $checked = ""; 

                                if($checked){
                                    $enrolled_status = 'enrolled';
                                }else{
                                    $enrolled_status = '';
                                }
                                
                                $has_students = !empty($studentKeysArray);
                              
                                if ($checked) {
                                    $show_add_students_message = true;
                                } else {
                                    $show_add_students_message = false;
                                }
                                ?>
                                <div class="current_courses_lesson_parent">
                                    <div class="current_course_lessons <?php echo $enrolled_status;?>" course_id="<?php echo get_the_id(); ?>" data-duplicate="
                                    <?php echo get_post_meta(get_the_id(), 'duplicate_course_for_teacher', true); ?>">
                                        <?php $thumbnail_id = get_post_meta(get_the_id(), '_thumbnail_id', true);

                                        if ($thumbnail_id) {

                                            echo wp_get_attachment_image($thumbnail_id, 'thumbnail');
                                        } else {
                                            echo '<img src="' . esc_url(MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/current_course.png') . '" alt="Static Image" class="attachment-thumbnail size-thumbnail">';
                                        } ?>
                                        <label class="lesson_name"><?php echo get_field("mat_name", get_the_ID()); ?><span></span></label>
                                        <span class="course-status-parent">
                                        <?php
                                        if ($checked != "") {
                                            $open_modal = "";

                                            if ($show_add_students_message) {
                                                echo '<i class="far fa-check-circle" style="color: #32CD32;">&nbsp;</i><span class="course-status">Students are enrolled</span>';
                                            } else {
                                                // Message for when there are no students
                                                echo '<a href="' . CURRENT_URL . '?tab=students"><i class="far fa-plus" style="color: #d13d3d;">&nbsp;</i></a><span class="no-students-message"> Please add students to your class</span>';
                                            }
                                        } else {
                                            $open_modal = "enroll-student-modal";
                                            echo '<i class="far fa-circle" style="color: #d13d3d;">&nbsp;</i><span class="course-status">Enroll Students in Course</span>';
                                            ?>
                                            </span>
                                                <span><i class="fa fa-chevron-right <?php echo $open_modal;?> " aria-hidden="true" data-course_id="<?php echo get_the_id();?>" data-course_name="<?php echo get_the_title(get_the_id());?>" data-duplicate_course_id="
                                            <?php echo get_post_meta(get_the_id(), 'duplicate_course_for_teacher', true); ?>"></i></span>
                                        <?php  } ?>
                                    </div>

                                </div>
                        <?php
                            endwhile;
                        endif;
                        wp_reset_postdata();
                        ?>


                    </div>
                <?php
                    else :
                        echo '<div class="waiting-not-found-main"><div class="waiting-not-found"><h5>Looks like you need to add courses!</h5><p>Click the plus sign at the top right of this block and add courses to your teaching plan.</p></div></div>';
                    endif;
                 ?>
            </div>
        </div>
    </div>
    <div class="teaching_plan_summary">
        <h4>Teaching Plan Summary</h4>
        <div class="teaching_plan_summary_inner">
            <div class="class_name teaching_plan_single">
                <div class="teaching_plan_single_btn" onclick="window.location.href='/?tab=allclassrooms'">
                    <i class="fa fa-pencil" aria-hidden="true"></i>
                </div>
                <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/account-group.svg';?>">
                <label class="current_class_name"><?php echo $class_name->name; ?></label>
                <p class="grade_levels">Grade Level:</p>
                <span><?php echo ucwords($educator_grade_level); ?></span>
                <span><?php echo count($studentKeysArray); ?> Students</span>
            </div>
            <div class="class_concepts teaching_plan_single">
                <div class="class_concepts_data_left">
                    <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/bell-ring.svg';?>"/>
                    <h5>Class Progress</h5>
                    <p>View your student progress on assigned lessons.</p>
                </div>

                <!---->
                <div class="class_concepts_data_right">
                    
                    <div class="class_concepts_sata_right_inner">
                    <?php
                    $query_args = array(
                        'post_type'      => 'sfwd-quiz',
                        'posts_per_page' => -1,
                        'orderby'        => 'title',
                        'order'          => 'ASC',
                        'meta_key'       => 'course_id',
                        'meta_value'     => $student_courses,
                        'meta_compare'   => 'IN',
                    );

                    $get_all_quizzes = new WP_Query($query_args);
                    $any_quiz_attempted = false;

                    // Step 1: Group quizzes by concept title (case-insensitive, trimmed)
                    $concept_quiz_map = [];
                    if (!empty($get_all_quizzes->posts)) {
                        foreach ($get_all_quizzes->posts as $post) {
                            $raw_concept_title = get_field('concept_title', $post->ID);
                            if (!$raw_concept_title) continue;
                            $concept_title = strtolower(trim($raw_concept_title));
                            if (!isset($concept_quiz_map[$concept_title])) {
                                $concept_quiz_map[$concept_title] = [
                                    'posts' => [],
                                    'display_title' => $raw_concept_title // Save original for display
                                ];
                            }
                            $concept_quiz_map[$concept_title]['posts'][] = $post;
                        }
                    }

                    // Step 2: For each unique concept, show only once, aggregate/average progress, and show most recent mat_name
                    if (!empty($concept_quiz_map)) {
                        foreach ($concept_quiz_map as $concept_data) {
                            $quizzes = $concept_data['posts'];
                            $concept_title_display = $concept_data['display_title'];

                            // Find the most recent quiz for this concept (to get the most recent mat_name)
                            $most_recent_quiz = null;
                            foreach ($quizzes as $quiz) {
                                if (!$most_recent_quiz || strtotime($quiz->post_date) > strtotime($most_recent_quiz->post_date)) {
                                    $most_recent_quiz = $quiz;
                                }
                            }

                            // Get the mat_name from the most recent quiz
                            $quiz_course_ids = get_post_meta($most_recent_quiz->ID, 'course_id', false);
                            $valid_course_ids = array_intersect($quiz_course_ids, $student_courses);
                            $mat_name = '';
                            if (!empty($valid_course_ids)) {
                                $mat_name = get_field('mat_name', reset($valid_course_ids));
                            }

                            // Aggregate progress for all quizzes of this concept
                            // ** Unique student completion count for this concept **
                            $students_completed_for_concept = [];

                            $total_courses = 0; // total valid courses for this concept's quizzes
                            $total_questions_count = 0;
                            $grade_pre_total_correct_count = 0;
                            $grade_post_total_correct_count = 0;

                            foreach ($quizzes as $post) {
                                $quiz_course_ids = get_post_meta($post->ID, 'course_id', false);
                                $valid_course_ids = array_intersect($quiz_course_ids, $student_courses);
                                if (empty($valid_course_ids)) continue;

                                $total_courses += count($valid_course_ids);

                                // For each student, check if completed any quiz for any valid course of this concept
                                foreach ($studentKeysArray as $student) {
                                    foreach ($valid_course_ids as $course_id) {
                                        if (learndash_user_quiz_has_completed($student, $post->ID, $course_id)) {
                                            $any_quiz_attempted = true;
                                            if (!in_array($student, $students_completed_for_concept)) {
                                                $students_completed_for_concept[] = $student;
                                            }
                                            break; // student completed this quiz for a valid course, no need to check other courses
                                        }
                                    }
                                }

                                // Skill improvement aggregation (this can count multiple times because it's per quiz/course/student)
                                foreach ($studentKeysArray as $student) {
                                    foreach ($valid_course_ids as $course_id) {
                                        $get_course_completion_data = learndash_course_completed($student, $course_id);
                                        if ($get_course_completion_data) {
                                            $content_ids = single_student_get_content_ids_by_assessment_and_concept('pre-post', $course_id, '', $post->ID);
                                            $total_questions_count += count($content_ids);

                                            $post_status = single_student_check_assessments_status($content_ids, 'post_assessment', $student);
                                            if ($post_status['status'] == 'completed') {
                                                $pre_data = single_student_check_assessments_status($content_ids, 'pre_assessment', $student);
                                                foreach ($pre_data['result'] as $value) {
                                                    if ($value->score == 1) {
                                                        $grade_pre_total_correct_count++;
                                                    }
                                                }
                                                foreach ($post_status['result'] as $value) {
                                                    if ($value->score == 1) {
                                                        $grade_post_total_correct_count++;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }

                            // Calculate completion count and percentage
                            $total_student_counter = count($students_completed_for_concept);

                            $counter_percentage = 0;
                            if (!empty($studentKeysArray) && $total_courses > 0) {
                                $counter_percentage = number_format(($total_student_counter / (count($studentKeysArray))) * 100);
                                // Note: denominator is total students, since each student is counted max once per concept
                            }

                            // Skill improvement calculation
                            $grade_pre_avg = $grade_pre_total_correct_count / max(1, count($studentKeysArray) * $total_courses);
                            $grade_post_avg = $grade_post_total_correct_count / max(1, count($studentKeysArray) * $total_courses);

                            $grade_pre_percentage = ($total_questions_count > 0) ? ($grade_pre_avg / $total_questions_count) * 100 : 0;
                            $grade_post_percentage = ($total_questions_count > 0) ? ($grade_post_avg / $total_questions_count) * 100 : 0;

                            $adjusted_pre_percentage = ($grade_pre_percentage == 0) ? 1 : $grade_pre_percentage;
                            $total_concept_percentage = (($grade_post_percentage - $adjusted_pre_percentage) / $adjusted_pre_percentage) * 100;

                            // Only show if some progress
                            if ($counter_percentage > 0) {
                                ?>
                                <div class="custom_progress_Data">
                                    <div class="custom_progressbar">
                                        <div class="progress" role="progressbar" aria-valuenow="<?php echo $counter_percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                                            <div class="progress-bar" style="width: <?php echo $counter_percentage; ?>%"></div>
                                        </div>
                                        <span class="custom_progress_content">
                                            <h4><?php echo esc_html($concept_title_display); ?></h4>
                                            <span class="progress_text"><?php echo $total_student_counter . "/" . count($studentKeysArray); ?> students Completed</span>
                                        </span>
                                        <div class="class-progress-skill-improve">
                                            <p class="progress_text">
                                                <?php echo esc_html($mat_name); // Most recent mat_name ?>
                                            </p>
                                            <p class="progress_text">
                                                <?php if ($total_concept_percentage > 0) { ?>
                                                    <i class="fa-solid fa-arrow-up-long skill-improve"></i>
                                                    <span class="skill-improve-span"><?php echo round($total_concept_percentage); ?>% Skill Improvement</span>
                                                <?php } elseif ($grade_pre_percentage == 0 || $total_concept_percentage == 0) { ?>
                                                    <i class="fa fa-arrows-h skill-stagnation"></i>
                                                    <span class="skill-improve-stagnation">Skill Stagnation</span>
                                                <?php } else { ?>
                                                    <i class="fa-solid fa-arrow-down-long skill-decline"></i>
                                                    <span class="skill-improve-decline"><?php echo abs(round($total_concept_percentage)); ?>% Skill Decline</span>
                                                <?php } ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="custom_progress_icon" onclick="window.location.href='<?php echo CURRENT_URL . '/?tab=progress'; ?>'">></div>
                                </div>
                                <?php
                            }
                        }
                    }

                    // Show waiting message if no quizzes attempted or none available
                    if (empty($get_all_quizzes->posts) || !$any_quiz_attempted) {
                        echo '<div class="waiting-not-found-main">
                                <div class="waiting-not-found">
                                    <h5>Waiting for Student Submissions!</h5>
                                    <p>Once students submit lessons, results will populate here for you to review.</p>
                                    <p>*Please add your material(s) if you have not yet!</p>
                                </div>
                            </div>';
                    }
                    ?>
                </div>


                    <?php
                    $h5p_content_id = $wpdb->get_results(" SELECT `id`,`title` FROM " . ' ' . $wpdb->prefix . "h5p_contents WHERE `library_id` ='21'");
                    foreach ($h5p_content_id as $content_id) {
                        $con_id = $content_id->id;
                        $h5p_result = $wpdb->get_results("SELECT * FROM" . ' ' . $wpdb->prefix . "h5p_results WHERE `content_id` ='" . $con_id . "'");
                        if (!empty($h5p_result)) { ?>
                            <?php
                            $count = array();
                            foreach ($h5p_result as $key => $results) {
                                $count[$results->content_id][] = $results;
                            }
                        }
                        foreach ($count as $data) { ?>
                            <div class="single_class_pro_data">
                                <div class="class_progress"><progress class="progress" value="<?php echo count($data); ?>" max="100"></progress></div>
                                <div class="progress_course_data">
                                    <div class="progress_course_name">
                                        <label><?php echo $content_id->title; ?></label>
                                        <p>Count to 10 Mat</p>
                                    </div>
                                    <div class="course_students_assignment">
                                        <label><?php echo count($data) . '/' . count($data) . ' '; ?>Students Completed</label>
                                    </div>
                                <?php } ?>
                                </div>
                            </div>
                        <?php } ?>
                </div>
                <!---->

            </div>
        </div>
        <div class="current_lesson_quiz_data">
            <div class="assignment_results">
                <h5>Assignment Results</h5>
                <div class="assignment_results_table">
                    <?php
                    if (!empty($student_courses) && $student_courses_strCheck && !empty($studentKeysArray)) { ?>
                        <table class="table">

                <table class="table">
                <!-- Define the colgroup -->
                            <colgroup>
                                <col style="width: 15%;"> 
                                <col style="width: 15%;"> 
                                <col style="width: 20%;"> 
                                <col style="width: 20%;"> 
                                <col style="width: 20%;"> 
                                <col style="width: 10%;">
                            </colgroup>

                            <thead>
                                <th scope="col">STUDENT NAME</th>
                                <th scope="col">COURSE TITLE</th>
                                <th scope="col">LESSON NAME</th>
                                <th scope="col">LESSON RESULTS</th>
                                <th scope="col">DATE SUBMITTED</th>
                                <th></th>
                            </thead>
                            <tbody>
                                <?php
                            foreach ($student_courses as $course) {
                                foreach ($studentKeysArray as $student) {
                                    $user_course_progress = learndash_user_get_course_progress($student, $course);
                                    $lesson_title = '';
                                    if ($user_course_progress['status'] === 'not_started') {
                                        // Check if lessons array is not empty
                                        if (!empty($user_course_progress['lessons']) && is_array($user_course_progress['lessons'])) {
                                            // Get the first lesson ID from the lessons array keys
                                            $first_lesson_id = array_key_first($user_course_progress['lessons']);
                                            if ($first_lesson_id) {
                                                $lesson_title = get_the_title($first_lesson_id);
                                            }
                                        }
                                    } elseif (!empty($user_course_progress['last_id'])) {
                                        $lesson_title = get_the_title($user_course_progress['last_id']);
                                    }
                                    
                                    $submitted_date = learndash_user_get_course_completed_date($student, $course);
                                    if (!$submitted_date) {
                                        $submitted_date = 'Course Not Submitted Yet!';
                                        $style_active = true;
                                    } else {
                                        $submitted_date = date('F d, Y', $submitted_date);
                                        $style_active = false;
                                    } ?>
                                    <tr>
                                        <td class="assignment_table_stu_name"><?php echo ucwords(get_userdata($student)->display_name); ?></td>
                                        <td class="assignment_table_lesson"><?php echo get_field( "mat_name", $course); ?></td>
                                        <td class="assignment_table_lesson"><?php echo $lesson_title; ?></td>
                                        <td class="assignment_table_result"><?php echo $user_course_progress['completed'] . '/' . $user_course_progress['total']; ?></td>
                                        <td class="assignment_table_date" <?php if ($style_active) echo "style='color:#f26c6c;'"; ?>><?php echo $submitted_date; ?></td>
                                        <td class="assignment_table_eye-icon"><i class='far fa-eye' onclick="window.location.href='<?php echo CURRENT_URL.'/?tab=all-assessments-results&result-type=course&student-id='.$student.'&curr-course-type='.$course; ?>'"></i></td>
                                    </tr>
                            <?php
                                }
                            }
                                ?>
                            </tbody>
                        </table>
                    <?php
                    } else {
                        echo '<div class="waiting-not-found-main">
                                <div class="waiting-not-found" >
                                    <h5>Waiting for Student Submissions!</h5>
                                    <p>
                                        Once students submit lessons, results will populate here for you to review.
                                    </p>
                                    <p>
                                        *Please add your material(s) if you have not yet!.
                                    </p>
                                </div>
                            </div>';
                    }
                    ?>
                </div>
            </div>
        </div>
        <?php
         $detailed_report = getDetailedReportofAllStudentsIndividually($student_courses,$studentKeysArray, $educator_class_id);

         $sorted_report = reorderReportByRecentLessonCompletionDate($detailed_report);

         // Assuming 'last_activity' is the timestamp you want to sort by. Replace with your actual field if different.
         
             ?>
             <div class="recent_activity_data">
                 <div class="recent_activity_data_inner">
                     <div class="recent_activity_overview recent_activity_box custom_activity_box_same_class">
                         <div class="recent_activity_content">
                             <img decoding="async" src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/clock-fast.svg';?>" class="acitivity_img custom_activity_img">
                             <label class="current_class_name">Recent Activity</label>
                             <p class="grade_levels">Review your students’ recent activity, check total time spent in the course and course scores.</p>
                             <!-- Time spent on course quizzes, lesson activities, and course pre- and post-assessments -->
                         </div>
                     </div>
                     <?php
                     if (!empty($sorted_report)) {
 
                     foreach ($sorted_report as $studentKey => $single_student_report) {
                      
                        if(!empty($single_student_report['student_data'])){
 
                         $student_display_name = $single_student_report['student_data']['name'];
                         $student_profile_url = $single_student_report['student_data']['avatar_url'];
 
                         if(isset($single_student_report['courses']) && !empty($single_student_report['courses'])){
                                // Sort the courses first
                                uasort($single_student_report['courses'], function($a, $b) {
                                    $dateA_pre  = isset($a['status_pre']['submitted_date'])  ? strtotime($a['status_pre']['submitted_date'])  : 0;
                                    $dateA_post = isset($a['status_post']['submitted_date']) ? strtotime($a['status_post']['submitted_date']) : 0;
                                    $latestA = max($dateA_pre, $dateA_post);

                                    $dateB_pre  = isset($b['status_pre']['submitted_date'])  ? strtotime($b['status_pre']['submitted_date'])  : 0;
                                    $dateB_post = isset($b['status_post']['submitted_date']) ? strtotime($b['status_post']['submitted_date']) : 0;
                                    $latestB = max($dateB_pre, $dateB_post);
                                    return $latestB <=> $latestA;
                                 });

                                 foreach ($single_student_report['courses'] as $key => $single_course_report) {    
                                     $score_percentage = round($single_course_report['total_score_attempted_percentage']);
                                        
                                     $course_status = $single_course_report['status_post']['status_msg'];
                                  
                                    //  echo"<pre>"; print_r($score_percentage); echo"</pre>";
                                     if(($single_course_report['status_pre']['status'] == 'completed' || $single_course_report['status_post']['status'] == 'completed')){ ?>
 
                                         <div class="recent_activity_box custom_activity_box custom_activity_box_same_class">
                                             <div class="acitivity_top_text">
                                                 <p><?php //echo $single_course_report['total_score_percentage'];?></p>
                                             </div>
                                             <div class="activity_middle_content">
                                                 <img class='user_profile_img acitivity_img' src='<?php echo $student_profile_url; ?>'>
                                                 <p><?php echo $student_display_name; ?></p>
                                             </div>
                                             <div class="custom-activity-container">
                                             <div class="activity_botom_content">
                                                 <ul>
                                                   
                                                     <li class="recent-activity__course-result-notice-display">
                                                     <div class="main-cus-recent-activity__course">
                                                    <!-- <div class="main-cus-recent-activity-child">    
                                                     <i class="fa fa-circle-info"></i>   
                                                     </div> -->
                                                     <div class="main-cus-recent-activity">
                                                     <p class="Cust_namee"><b><?php echo get_field('mat_name',$key); ?></b></p>
                                                     <p class="activity-score"><b>Lesson Practice Problems Score:</b> <span><?php echo round($single_course_report['total_score_attempted_percentage']); ?>%</span></p>
                                                     <p class="recent-activity__course-result-notice">Time spent on course quizzes, lesson activities, and course pre- and post-assessments</p>
                                                     <p><b>Time Spent:</b> <?php echo $single_course_report['totaltime']; ?></p>   
                                                     </div>
                                                     </div>    
                                                     </li>
                                                 </ul>
                                                 <script>
                                                     jQuery('.recent-activity__course-result-notice-display i').hover( function() { jQuery(this).siblings('.recent-activity__course-result-notice').show() },function() { jQuery(this).siblings('.recent-activity__course-result-notice').hide() })
                                                 </script>
                                             </div>
                                             </div>
                                             <div class="activity_bottom_text">
                                                 <span class="green_activity_text"><?php echo $course_status; ?></span>
                                                 <a href="javascript:void(0)" onclick="window.location.href='<?php echo CURRENT_URL.'/?tab=all-assessments-results&result-type=course&student-id='.$studentKey; ?>'" class="activity_link">View full result</a>
                                             </div>
                                        
                                         </div>
                                     <?php
                                     }
                                 }
                             } else {
                                 echo '<div class="waiting-not-found-main">
                                         <div class="waiting-not-found" >
                                             <h5>Waiting for Student Submissions!</h5>
                                             <p>
                                                 Once students submit lessons, results will populate here for you to review.
                                             </p>
                                             <p style="font-size:8px">
                                                 *Please add your material(s) if you have not yet!.
                                             </p>
                                         </div>
                                     </div>';
                             }
                         } 
                     } ?>
                 </div>
             </div>
         <?php
         }
        else {
            echo '<div class="waiting-not-found-main">
                    <div class="waiting-not-found" >
                        <h5>Waiting for Student Submissions!</h5>
                        <p>
                            Once students submit lessons, results will populate here for you to review.
                        </p>
                        <p>
                            *Please add your material(s) if you have not yet!.
                        </p>
                    </div>
                </div>';
        }
         ?>
</div>

<!-- Enroll Student Into the Course confirmation Modal -->

<div class="modal fade remarks_model show" id="studentEnrollModal" tabindex="-1" aria-labelledby="assessmentkModalLabel" aria-modal="true" role="dialog">
            <div class="modal-dialog studentEnroll_modal_dialog_popup">
                <div class="modal-content modal-content_studentEnroll_popup">
                    <div class="studentEnroll_popup_outer">
                        <button type="button" class="btn-close remarks_close_btn remarks_close_btn_assessment" data-bs-dismiss="modal" aria-label="Close"></button>
                        <h3></h3>
                        <div class="studentEnroll_popup">
                            <p id="modal-text-body">Are you sure you want to assign this course to your students?</p>
                            <div class="studentEnroll_popupbtn">
                                <button data-value = "0" class="assignment_popup_do_not_btn" data-bs-dismiss="modal">DO NOT ASSIGN</button>
                                <button data-value = "1" class="studentEnroll_popup_sure_btn">I AM SURE. <br> ASSIGN TO STUDENTS</button>
                                <input type="hidden" value="" id="course-assign-id">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<script>

    jQuery(document).ready(function(){
        jQuery('.enroll-student-modal').on('click', function() {
            var course_id = jQuery(this).data('course_id');
            var self_course_id = jQuery(this).data('duplicate_course_id');
            var course_name = jQuery(this).data('course_name');
            jQuery('#studentEnrollModal').modal('show');
            jQuery('.studentEnroll_popup_outer h3').text(course_name);
            jQuery('#course-assign-id').val(course_id);
            jQuery('#course-assign-id').attr('data-duplicate_course_id',self_course_id);
        });

    });


    jQuery(".studentEnroll_popup_sure_btn").click(function () { 
        jQuery('.loader_div').show();
        var courses = [];
        var self_enroll_courses = [];

        jQuery('.current_course_lessons.enrolled').each(function() {
            var singleCourse = jQuery(this).attr('course_id');
            var single_self_enroll = jQuery(this).data('duplicate');

            // Use course_id and duplicate_course_id as needed
            courses.push(singleCourse);
            self_enroll_courses.push(single_self_enroll);
        });

        var single_self_enroll = jQuery('#course-assign-id').data('duplicate_course_id');
        var singleCourse = jQuery('#course-assign-id').val();

        courses.push(singleCourse);
        self_enroll_courses.push(single_self_enroll);

        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "add_course_toMyTeachingPlan",
                "courses_toAssign": courses,
                "self_enroll_courses" : self_enroll_courses
            },
            success: function (html) {
                var response =JSON.parse(html);
                jQuery('#studentEnrollModal').modal('hide');
                jQuery('.loader_div').hide();
                window.location.reload();
            }
        });
    });



    var myChart;

    function processDataForDisplay(dataArray) {
       
        return dataArray.map(value => value === 0 ? 0.1 : value);
    }

   function runChartjs() {
    const ctx = document.getElementById('teaching-plan-student-progress-chart');
    if (ctx) {
        const originalData = [<?php echo implode(',', $correct_answers_graph); ?>];

        // Simple, clean sequential scale
        const maxValue = Math.max(...originalData, 0);
        const yAxisMax = Math.max(5, maxValue + 1); // hamesha kam se kam 0-5 dikhega
        const stepSize = 1;

        const data = {
            labels: [<?php echo implode(',', $quotedArr); ?>],
            datasets: [{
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
                    data: originalData,   // ab processDataForDisplay ki zaroorat nahi
                    backgroundColor: 'rgb(68, 98, 172)',
                    order: 1,
                    borderRadius: 10,
                    barThickness: 15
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
                        ticks: { font: { size: 15 } }
                    },
                    y: {
                        min: 0,
                        max: yAxisMax,
                        ticks: {
                            stepSize: stepSize,
                            font: { size: 15 },
                            padding: 10
                            // koi custom callback nahi — seedha 0,1,2,3,4,5... dikhega
                        }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(tooltipItem) {
                                if (tooltipItem.datasetIndex === 0) {
                                    return tooltipItem.raw + ' Minutes';
                                } else if (tooltipItem.datasetIndex === 1) {
                                    return tooltipItem.raw + ' Questions';
                                }
                            }
                        }
                    }
                }
            },
        };

        myChart = new Chart(ctx, config);

        myChart.canvas.addEventListener('wheel', (e) => {
            e.preventDefault();
            scroller(e, myChart);
        });
    }
}

    // Modified AJAX success handler for lesson progress
    jQuery(".student_progress_lesson_populate").on('change', function() {
        jQuery('.loader_div').show();

        var selectedCourse = jQuery(".student_progress_change_course").val();
        var selectedLesson = jQuery(this).val();
        var students = '<?php echo implode(',', $studentKeysArray); ?>';

        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "class_students_lesson_progress_progress",
                'selectedCourse': selectedCourse,
                'selectedLesson': selectedLesson,
                'students': students
            },
            success: function(response) {
                response = JSON.parse(response);
                const correct_answers = response.data.correct_answers[0];
                const sum = response.data.time_spend.reduce((accumulator, currentValue) => accumulator + currentValue, 0);

                if (response.status == 'success' && sum) {
                    
                    if (jQuery('#progress-report-all-lessons-chart').length) {
                        myChart.data.labels = response.data.students;
                        myChart.data.datasets[0].data = response.data.time_spend;
                        // Process correct answers to show minimum bar height of 1 for zeros
                        myChart.data.datasets[1].data = processDataForDisplay(response.data.correct_answers);
                        // Store original data for tooltips
                        myChart.data.datasets[1].originalData = response.data.correct_answers;
                        myChart.update();
                    } else {
                        jQuery('#top-chart-bottom-section').html(`<div class="teachinf_plan_student_progress_btn">
                                <div class="teachinf_plan_student_progress_btn_inner">
                                    <div class="teachinf_plan_student_progress_colored"></div>
                                    <span>Time Spent</span>
                                </div>
                                <div class="teachinf_plan_student_progress_btn_inner">
                                    <div class="teachinf_plan_student_progress_colored teachinf_plan_student_progress_colored_blue"></div>
                                    <span>Correct Answers</span>
                                </div>
                            </div>
                            <div class="chart" style="height:240px">
                                <canvas id="teaching-plan-student-progress-chart"></canvas>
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
                } else {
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

    // Initialize chart on page load
    runChartjs();

    jQuery(".student_progress_change_course").on('change', function() {
        jQuery('.loader_div').show();
        var selectedCourse = jQuery(this).val();
        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "get_lessons_onselect_progress",
                "selectedCourse": selectedCourse
            },
            success: function(response) {
                response = JSON.parse(response);
                if (response.status == 'success') {
                    jQuery('.student_progress_lesson_populate').html(response.data);
                } else {
                    alert('Error not handled!')
                }
                jQuery('.loader_div').hide();
            }
        });
    });

    // Second AJAX handler (duplicate - keeping both for your existing functionality)
    jQuery(".student_progress_lesson_populate").on('change', function() {
        jQuery('.loader_div').show();

        var selectedCourse = jQuery(".student_progress_change_course").val();
        var selectedLesson = jQuery(this).val();
        var students = '<?php echo implode(',', $studentKeysArray); ?>';

        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "class_students_lesson_progress_progress",
                'selectedCourse': selectedCourse,
                'selectedLesson': selectedLesson,
                'students': students
            },
            success: function(response) {
                response = JSON.parse(response);
                const correct_answers = response.data.correct_answers[0];
                const sum = response.data.time_spend.reduce((accumulator, currentValue) => accumulator + currentValue, 0);
 
                if (response.status == 'success' && sum) {
                   
                    if (jQuery('#progress-report-all-lessons-chart').length) {
                        myChart.data.labels = response.data.students;
                        myChart.data.datasets[0].data = response.data.time_spend;
                        myChart.data.datasets[1].data = processDataForDisplay(response.data.correct_answers);
                        myChart.data.datasets[1].originalData = response.data.correct_answers;
                        myChart.update();
                    } else {
                        jQuery('#top-chart-bottom-section').html(`<div class="teachinf_plan_student_progress_btn">
                                <div class="teachinf_plan_student_progress_btn_inner">
                                    <div class="teachinf_plan_student_progress_colored"></div>
                                    <span>Time Spent</span>
                                </div>
                                <div class="teachinf_plan_student_progress_btn_inner">
                                    <div class="teachinf_plan_student_progress_colored teachinf_plan_student_progress_colored_blue"></div>
                                    <span>Correct Answers</span>
                                </div>
                            </div>
                            <div class="chart" style="height:240px">
                                <canvas id="teaching-plan-student-progress-chart"></canvas>
                            </div>`);
                        runChartjs();
                        myChart.data.labels = response.data.students;
                        myChart.data.datasets[0].data = response.data.time_spend;
                        myChart.data.datasets[1].data = processDataForDisplay(response.data.correct_answers);
                        myChart.data.datasets[1].originalData = response.data.correct_answers;
                        myChart.update();
                    }
                } else {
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

        } else {
            // do nothing
        }
        chart.update();
    }

    jQuery(document).ready(function(){
        jQuery('.recent_activity_data_inner').slick({
            infinite: false,
            slidesToShow: 3,
            slidesToScroll: 1,
            arrows: true,
            responsive: [
                {
                    breakpoint: 1024,
                    settings: {
                        slidesToShow: 3,
                        slidesToScroll: 1,
                        infinite: true,
                        arrows: true
                    }
                },
                {
                    breakpoint: 600,
                    settings: {
                        slidesToShow: 3,
                        slidesToScroll: 1,
                        infinite: true,
                        arrows: true
                    }
                },
                {
                    breakpoint: 480,
                    settings: {
                        slidesToShow: 1.5,
                        slidesToScroll: 1,
                        infinite: true,
                        arrows:false,
                        dots: true
                    }
                }
            ]
        }); 
        
    });
</script>

<style>
.slick-track
{
    display: flex !important;
}

.slick-slide
{
    height: inherit !important;
    margin: 0 10px;
}

.slick-list{
    margin: 0 -10px;
}
.recent_activity_data_inner button{
    font-size: 0;
    line-height: 0;
    position: absolute;
    top: 50%;
    display: block;
    width: 25px;
    height: 25px;
    padding: 0;
    cursor: pointer;
    color: transparent;
    border: none;
    outline: none;
    background: transparent;
}
.recent_activity_data_inner button.slick-prev{left:-14px;}
.recent_activity_data_inner button.slick-next{right: -14px;}

.recent_activity_data_inner button:hover,
.recent_activity_data_inner button:focus,
.recent_activity_data_inner button:hover{background: transparent;}
.recent_activity_data_inner button.slick-prev:before, .recent_activity_data_inner button.slick-next:before{
    content: "\f105";
    background-color: var(--white);
    border-radius: 50%;
    width: 100%;
    height: 100%;
    position: relative;
    box-shadow: 0px 0px 5px 0px #80808099;
    color: var(--blue);
    font: normal normal normal 14px / 2 FontAwesome;
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1;
}

.recent_activity_data_inner button.slick-prev:before {
    content: "\f104" !important;
}

</style>