<?php 
global $wpdb;

$educator_id = get_user_meta($current_id, 'educator_id', true);
$educator_class_id = get_user_meta($educator_id, 'educator_classes', true);
$student_class = get_user_meta($current_id, 'multiples_classrooms', true);
$educator_class_data = get_term($student_class);
$active_question_number = 1;
$student_courses_str_check = is_course_assigned_to_class_for_student($educator_id, $student_class);
$student_courses = explode(',',$student_courses_str_check);
$sub_terms = get_term_children($educator_class_data->term_id,$educator_class_data->taxonomy);
$educator_grade = strtolower(get_term($sub_terms[0], $educator_class_data->taxonomy)->name); 

$tab_name = $_GET['result-type']?$_GET['result-type']:'assessment';
$selected_student = get_current_user_id();

if($tab_name == 'assessment'){
    $assessment_result_type = $_GET['assessment-result-type'] ? $_GET['assessment-result-type'] : 'beg_year';
    $contentIdsArray = single_student_get_content_ids_by_assessment('beg-mid-end','',$educator_grade);
    $selected_content_id = $_GET['selected_content_id'] ? $_GET['selected_content_id'] : $contentIdsArray[0];

    if($assessment_result_type == 'beg_year'){
        $assessment__title = 'Beginning of Year Assessment';
    }elseif($assessment_result_type == 'mid_year'){
        $assessment__title = 'Mid-Year Assessment';

    }elseif($assessment_result_type == 'end_year'){
        $assessment__title = 'End of Year Assessment';
    }

}elseif($tab_name == 'course'){
    $selected_student_course = isset($_GET['curr-course-type']) ? $_GET['curr-course-type'] : $student_courses[0];
    $course_lessons = learndash_get_course_lessons_list($selected_student_course);
    $selected_lesson_id = isset($_GET['curr-lesson-id']) ? $_GET['curr-lesson-id'] : '';
    $selected_quiz_id = isset($_GET['curr-quiz']) ? $_GET['curr-quiz'] : '';

    $quiz_pro_id = get_post_meta($selected_quiz_id,'quiz_pro_id',true);
    
}elseif($tab_name == 'mat-pre-post'){
    $assessment_result_type = $_GET['assessment-result-type'] ? $_GET['assessment-result-type'] : 'pre_assessment';

    if($assessment_result_type == 'pre_assessment'){
        $assessment_result_title = 'Pre-Assessment';
    }else{
        $assessment_result_title = 'Post-Assessment';
    }

    $selected_student_course = isset($_GET['curr-course-type']) ? $_GET['curr-course-type'] : $student_courses[0];
    $contentIdsArray = single_student_get_content_ids_by_assessment('pre-post',$selected_student_course,'');
    $selected_content_id = isset($_GET['selected_content_id']) ? $_GET['selected_content_id'] : $contentIdsArray[0];
}

$table_name = $wpdb->prefix . 'students_assessments_feedback';

if($tab_name == 'mat-pre-post' || $tab_name == 'assessment'){
    $conditions = array_map(function($id) {
        return sprintf("assessment_id = %d", intval($id));
    }, $contentIdsArray);
    $assessment_id_conditions = implode(' OR ', $conditions);
    $sql = "
        SELECT * FROM $table_name 
        WHERE educator_id = %d 
        AND student_id = %d 
        AND assessment_type = %s 
        AND ($assessment_id_conditions) 
        AND assessment_result_type = %s
    ";
    $query = $wpdb->prepare($sql, $educator_id, $selected_student, $tab_name, $assessment_result_type);
    $existing_record = $wpdb->get_results($query);

    $student_seen_status = [];
    foreach ($existing_record as $item) {
        $student_seen_status[$item->assessment_id] = $item->seen;
    }
}

if($tab_name == 'course'){
    $sql = "
        SELECT question_post_id,seen FROM $table_name 
        WHERE educator_id = %d 
        AND student_id = %d 
        AND assessment_type = %s
        AND course_id = %d
    ";
    $query = $wpdb->prepare($sql, $educator_id, $selected_student, $tab_name, $selected_student_course);
    $existing_record = $wpdb->get_results($query);
    $student_seen_status = [];
    foreach ($existing_record as $item) {
        $student_seen_status[$item->question_post_id] = $item->seen;
    }
} ?>
<div class="assessment_results_page_parent"> 
    <div id="all_assessment_reault" class="tabcontent feedback_tabcontent">
        <h2>Assignment Results</h2>
        <div class="all_assessment_results_class">
            <div class="all_assessment_results_class_part_one all_courses_results_part_one">
                <div class="assesment_part_one_inner courses_part_one_inner">
                    <a <?php echo $tab_name === 'assessment'? 'class="active" style="pointer-events: none;"': null;?> onclick="redirect_on_call(event,'assessment')" href="#">Grade Assessment Results</a>
                    <a <?php echo $tab_name === 'mat-pre-post'? 'class="active" style="pointer-events: none;"': null;?> onclick="redirect_on_call(event,'mat-pre-post')" href="#">Course Pre-Post Results</a>
                    <a <?php echo $tab_name === 'course'? 'class="active" style="pointer-events: none;"': null;?> onclick="redirect_on_call(event,'course')" href="#">Course Results</a>
                </div>
            </div>
            <?php if($tab_name === 'assessment'):?>
            <div class="all_assessment_results_class_part_two">
                <div class="all_assessment_student_activity">
                    <div class="all_assessment_student_activity_left">
                        <div class="all_assessment_student_activity_img">
                        <img src="<?php echo MATHANDMOVEMENT_DIR_PATH.'/assets/img/magnifying-glass.png'; ?>" alt="">
                        </div>
                        <select name="all-assessment-result-type" id="all-assessment-result-type" onchange="updateAssessmentResultType(event)">
                            <option <?php echo $assessment_result_type == 'beg_year' ? 'selected' : null; ?> value="beg_year">Beginning of Year Assessment</option>
                            <option <?php echo $assessment_result_type == 'mid_year' ? 'selected' : null; ?> value="mid_year">Mid-Year Assessment</option>
                            <option <?php echo $assessment_result_type == 'end_year' ? 'selected' : null; ?> value="end_year">End of Year Assessment</option>
                        </select>
                    </div>
                    <div class="all_assessment_student_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
            <div class="all_assessment_results_class_part_three">
                <div class="all_assessment_results_class_part_three_left">
                    <h2><?php echo $assessment__title;?></h2>
                    <?php 
                    if(!empty($contentIdsArray)): ?>
                    <div class="Beginning_of_assessment_part">
                        <?php 
                        for ($i = 0; $i < count($contentIdsArray); $i++) : ?>
                            <span onclick = "updateStudentId(event,'<?php echo $contentIdsArray[$i];?>')" data-content_id="<?php echo $contentIdsArray[$i]; ?>"><a href="#" class="<?php if ($contentIdsArray[$i] == $selected_content_id) { $active_question_number = $i + 1; echo 'active'; } ?>" >Question <?php echo $i + 1; ?></a> <sup class="student-feedback-reminder"><?php echo $student_seen_status[$contentIdsArray[$i]]? '<i class="fa-solid fa-bell fa-shake"></i>' : '' ;?></sup></span>
                        <?php
                        endfor; ?>
                        <span class="Beginning_of_assessment_part_last">End of Quiz</span>
                        <hr>
                    </div>
                    <?php 
                    else:
                        echo '<div class="not-submitted-assessment">Assessment Not added yet!</div>';
                    endif; ?>
                </div>
                <div class="all_assessment_results_class_part_three_right">
                <?php 
                    if(!empty($contentIdsArray)): ?>
                    <form class="all_assessment_results_form" action="">
                        <div class="assessment_form_question">
                            <?php
                                $assessment_results = $wpdb->get_results(
                                    $wpdb->prepare(
                                        "SELECT * FROM {$wpdb->prefix}h5p_contents WHERE id = %d",
                                        $selected_content_id
                                    )
                                );
                                $user_response = $wpdb->get_var(
                                    $wpdb->prepare(
                                        "SELECT response FROM {$wpdb->prefix}questions_results_response WHERE content_id = %d AND user_id = %d AND question_assessment_type = %s",
                                        $selected_content_id,
                                        $selected_student,
                                        $assessment_result_type 
                                    )
                                );
                    
                                if (!empty($assessment_results)) {
                                    $assessment_results = json_decode($assessment_results[0]->filtered,true);
                                    $attached_image = $assessment_results['media']['type']['params']['file']['path'];

                                    $image_name = substr($attached_image, strpos($attached_image, '/') + 1);

                                    if(!empty($image_name)){
                                        $question_image = '/wp-content/uploads/h5p/content/'.$selected_content_id.'/images/'.$image_name;
                                    }else{
                                        $question_image = '';
                                    }

                                    $question_text =  $assessment_results['question'] ? $assessment_results['question'] : $assessment_results['questions'];

                                    if(is_array($question_text)){
                                        $actual_question_text = $assessment_results['questions'][0];
                                    }else{
                                        $actual_question_text = $question_text;
                                    }

                                    $question_text = strip_tags($actual_question_text);

                                    $correct_answer = array(); 

                                    if(isset($assessment_results['answers'])):
                                        foreach($assessment_results['answers'] as $key => $value){
                                            if($value['correct'] == '1'){
                                                $correct_answer[] = strip_tags($value['text']);
                                            }
                                        }
                                    else:
                                        if(str_contains($question_text, '*')):
                                            $start = strpos($question_text, '*');
                                            $end = strpos($question_text, '*', $start + 1);
                                            $extractedText = substr($question_text, $start + 1, $end - $start - 1);
                                            $correct_answer[] = $extractedText;
                                            $question_text = substr($question_text, 0, $start + 1);
                                        endif; 
                                    endif;

                                    $correct_answer = join(" ",$correct_answer);
                                }else{
                                    $question_text = '---NOT FOUND---';
                                    $correct_answer = '---NOT FOUND---';
                                    $user_response = '---NOT FOUND---';
                                } ?>

                            <p>
                                <span><?php echo 'Question'.' '.$active_question_number;?>.</span>
                                <?php if($question_image):?>
                                    <div class="mb-2">
                                        <image id="single_ass_image" class="rounded" src="<?php echo $question_image;?>">
                                    </div>
                                <?php endif;?>
                                <?php echo $question_text;?>
                            </p>
                        </div>
                        <?php 
                        if($user_response){ ?>
                            <label class="student-feedback-answers">Your Answer:</label>

                            <?php 
                             $isMatch = $user_response == $correct_answer; 
                             $class = ($user_response == $correct_answer) ? 'input-match' : 'input-mismatch';
                             ?>
                                <input disabled readonly type="text" 
                                placeholder="Student answer should be here" 
                                value="<?php echo $user_response; ?>" 
                                class="<?php echo $class; ?>">

                             <!--input disabled readonly type="text" placeholder="Student answer should be here" value="<?php echo $user_response;?>"-->
                            <?php 
                            $existng_record = $wpdb->get_row($wpdb->prepare(
                                "SELECT * FROM $table_name WHERE educator_id = %d AND student_id = %d AND assessment_type = %s AND assessment_id = %d AND assessment_result_type = %s",
                                $educator_id,
                                $selected_student,
                                $tab_name,
                                $selected_content_id,
                                $assessment_result_type
                            ));
                            if($existng_record && $existng_record->educator_feedback):
                                echo '<label class="educator-feedback">Teacher\'s Feedback:</label><textarea disabled readonly name="all_assessment_feedback" id="all_assessment_feedback" cols="30" rows="10" placeholder="Type feedback here">'.$existng_record->educator_feedback.'</textarea>';
                            //else:
                              //  echo "<div class='not-submitted-assessment'>waiting for feedback..</div>";
                            endif; ?>
                            <div class="assessment_form_btns">
                                <?php 
                                if($existng_record && $existng_record->educator_feedback && $existng_record->seen):
                                    echo '<button id="student-read-note test" data-info="'.$existng_record->id.'" class="assessment_form_fdbk_btn" onclick="handleReadNoteSubmission.call(this)">I READ THIS NOTE!</button>';
                                endif; ?>
                                <button class="assessment_form_next_btn" <?php echo $active_question_number === count($contentIdsArray) ? 'disabled' : null; ?> onclick="handleNextQuestion(event)">NEXT QUESTION<i class="fa fa-angle-right" aria-hidden="true"></i></button>
                            </div>       
                        <?php 
                        }else{
                            echo '<div class="not-submitted-assessment">
                               Assessment not submitted yet!
                            </div>';
                        } ?>
                    </form>
                    <?php endif;?>
                </div>
            </div>
            <?php endif; ?>

            <?php if($tab_name === 'course'):?>
            <div class="all_assessment_results_class_part_two all_courses_results_part_two">
                <div class="all_assessment_student_activity all_courses_results_student_activity">
                    <div class="all_assessment_student_activity_left all_courses_results_left">
                        <div class="all_assessment_student_activity_img all_courses_results_activity_img">
                        <?php 
                            
                            if($selected_student_course){
                                $course_image_url = get_the_post_thumbnail_url($selected_student_course, 'full');
                            }else{
                                $course_image_url = 'https://secure.gravatar.com/avatar/8a3b923d65f16ee7015e53ebe4443e50?s=96&d=mm&r=g';
                            }
                            //echo"<pre>"; print_r($course_image_url); echo"</pre>";
                            ?>
                            <img src="<?php echo $course_image_url; ?>" alt="">
                        </div>
                        <select name="course-tab-courses" id="pre-post-course" onchange="changeCourseType(event)">
                            <?php
                            if(!empty($student_courses) && $student_courses_str_check){
                                $course_count = 1;
                                foreach($student_courses as $course){ ?>
                                    <option <?php if($selected_student_course == $course ){ echo "selected"; }elseif($course_count == 1){ echo 'selected';} ?> value="<?php echo $course; ?>"><?php echo get_field( "mat_name", $course );?></option>
                                <?php $course_count++; 
                                } 
                            } ?>
                        </select>
                    </div>
                    <div class="all_assessment_student_activity_right all_courses_results_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
            <div class="all_assessment_results_class_part_three all_courses_results_part_three">
                <div class="all_assessment_results_class_part_three_left all_courses_results_class_part_left">
                    <h2><?php echo get_field('mat_name',$selected_student_course);?></h2>
                    <div class="Beginning_of_course_result_part">
                        <?php 
                        foreach($course_lessons as $lesson){
                            ?>
                            <div class="course_result_radio_btn_part">
                                <div class="course_result_radio_btn">
                                    <input type="radio" name="custom_name" id=""></input><label for=""><?php echo get_the_title((int)$lesson['id']);?></label>
                                </div>
                                <div class="course_results_practice">
                                    <div class="course_results_practice_problems" onclick="handleShowQuiz(this)">
                                        <i class="fa fa-angle-down" aria-hidden="true"></i><p>Practice Problems</p>
                                    </div>
                                    <?php
                                    $quiz_list = learndash_get_lesson_quiz_list((int)$lesson['id']);
                                    ?>
                                    <div class="quiz__main-block toggleQuizzes">
                                        <?php
                                        if(empty($quiz_list)):
                                           echo '<div class="practice_problems_title">
                                                    <p class="not-submitted-assessment">No quiz found!</p>
                                                </div>';
                                        else:
                                            foreach($quiz_list as $quiz):
                                                $quiz__Id = $quiz['id'];
                                                //$quiz__Title = get_the_title((int)$quiz__Id);
                                                $quiz__Title = get_field('concept_title',(int)$quiz__Id);

                                                $is__Active = isset($_GET['curr-quiz']) && $_GET['curr-quiz'] == $quiz__Id ? 'active' : '';
                                                $quiz__questions = learndash_get_quiz_questions((int)$quiz__Id); ?>

                                                <div class="practice_problems_title" onclick="handleLessonsQuestion.call(this)" data-quiz="<?php echo $quiz__Id;?>">
                                                    <i class="ld-icon ld-icon-quiz"></i>
                                                    <p class="<?php echo $is__Active;?>"><?php echo $quiz__Title;?></p>
                                                </div>
                                                <div class="quiz-questions <?php echo (isset($_GET['curr-quiz']) && $_GET['curr-quiz'] == $quiz__Id)?'': 'toggle-question-block'; ?>" id="<?php echo $quiz__Id;?>">
                                                    <?php 
                                                    foreach ($quiz__questions as $question_key => $question_value) {
                                                        $question__title = get_the_title($question_key);
                                                        $escaped_question = esc_attr($question_key);
                                                        $escaped_question_title = esc_html($question__title);
                                                        $is__Active = isset($_GET['curr-question']) && $_GET['curr-question'] == $escaped_question ? 'active' : '';

                                                        echo '<span class="single-quiz-question ' . esc_attr($is__Active) . '" data-info="' . esc_attr($escaped_question) . '" onclick="handleQuizChange(event, ' . esc_js($quiz__Id) . ', \'' . esc_js($escaped_question) . '\')">' . esc_html($escaped_question_title) .' '. (isset($student_seen_status[$question_key]) && $student_seen_status[$question_key] ? '<sup class="student-feedback-reminder"><i class="fa-solid fa-bell fa-shake"></i></sup>' : '') . '</span>';
                                                    }                                                    
                                                    ?>
                                                </div>
                                            <?php
                                            endforeach;
                                        endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php
                        } ?>
                    </div>
                </div>
                <div class="all_assessment_results_class_part_three_right all_courses_results_class_part__three_right">
                    <h1><?php echo get_field('mat_name',$selected_student_course);?></h1>
                    <?php 
                    if(isset($_GET['curr-quiz']) && isset($_GET['curr-question']) && $selected_student_course): ?>
                        <form class="all_assessment_results_form all_courses_results_form" action="">
                            <div class="assessment_form_question all_courses_form_question course-tab-question-context">
                                <?php
                                $post = get_post((int)$_GET['curr-question']);

                                if ($post) {
                                    $post_title = $post->post_title;
                                    $post_content = $post->post_content; ?>
                                    <p><?php echo $post_title;?></p>
                                    <p><?php echo $post_content;?></p>

                                    <?php 
                                    $quiz_progress = learndash_user_get_quiz_progress( $selected_student, $selected_quiz_id, $selected_student_course );
                                    

                                   // echo '<pre>';
                                    // print_r($quiz_progress);
                                    // echo $_GET['curr-question'];
                                    // echo $selected_student_course;

                                    $question_pro_id = get_post_meta((int)$_GET['curr-question'],'question_pro_id',true);
                                    // echo $question_pro_id.'</br>';
                                    // echo $quiz_pro_id;

                                    $get_question_data = $wpdb->get_results(
                                        $wpdb->prepare(
                                            "SELECT answer_data,answer_type FROM {$wpdb->prefix}learndash_pro_quiz_question WHERE id = %d AND quiz_id = %d",
                                            $question_pro_id,
                                            $quiz_pro_id,
                                        )
                                    );
                                    // echo "<pre>";
                                    // print_r(unserialize($get_question_data[0]->answer_data));
                                    if (!empty($get_question_data)):
                                        $answer_data = unserialize($get_question_data[0]->answer_data);
                                        $answer_type = $get_question_data[0]->answer_type;
                                        // echo $answer_type;
                                        $all_answers = array();
                                        if ($answer_type == 'free_answer' || $answer_type == 'single'):
                                            foreach ($answer_data as $data):
                                                $all_answers[] = array('correct'=>$data->isCorrect(),'answer'=>$data->getAnswer());
                                            endforeach;
                                        elseif ($answer_type == 'cloze_answer'):
                                            //echo "hello";
                                            if ($answer_data[0]->getAnswer()):
                                                $pattern = '/\{([^}]*)\}/';
                                                $dataArr = array();
                                                preg_match_all($pattern, strtolower($answer_data[0]->getAnswer()), $dataArr);
                                                $all_answers = $dataArr[1];
                                            endif;
                                        endif;
                                      //print_r($all_answers);
                                        $get_statistic_ref_id = $wpdb->get_var(
                                            $wpdb->prepare(
                                                "SELECT statistic_ref_id FROM {$wpdb->prefix}learndash_pro_quiz_statistic_ref WHERE quiz_id = %d AND quiz_post_id = %d AND course_post_id = %d AND user_id = %d ORDER BY create_time DESC",
                                                $quiz_pro_id,
                                                $selected_quiz_id,
                                                $selected_student_course,
                                                $selected_student
                                            )
                                        );
                                        if($get_statistic_ref_id): 
                                            $get_student_submitted_data = $wpdb->get_results(
                                                $wpdb->prepare(
                                                    "SELECT correct_count,answer_data FROM {$wpdb->prefix}learndash_pro_quiz_statistic WHERE statistic_ref_id = %d AND question_id = %d AND question_post_id = %d",
                                                    $get_statistic_ref_id,
                                                    $question_pro_id,
                                                    $_GET['curr-question']
                                                )
                                            );
                                            //print_r($get_student_submitted_data); 
                                            $correct_count = $get_student_submitted_data[0]->correct_count;
                                            $answer_data = json_decode($get_student_submitted_data[0]->answer_data);

                                            $submitted__answers = '';
                                            if ($answer_type == 'single'):
                                                $index = array_search("1", $answer_data);
                                                //echo 'index of student submitted answer : '. $index;
                                                $submitted__answers = $all_answers[$index]['answer'];
                                            elseif ($answer_type == 'cloze_answer' || $answer_type == 'free_answer'):
                                                $submitted__answers = join(',',$answer_data);
                                            endif; ?>

                                            <label class="student-feedback-answers">Your Answer:</label>
                                            <input disabled readonly type="text" value="<?php echo $submitted__answers;?>"/>

                                            <?php 
                                            $existng_record = $wpdb->get_row($wpdb->prepare(
                                                "SELECT * FROM $table_name WHERE educator_id = %d AND student_id = %d AND assessment_type = %s AND course_id = %d AND quiz_post_id = %d AND question_post_id = %d",
                                                $educator_id,
                                                $selected_student,
                                                $tab_name,
                                                $selected_student_course,
                                                $selected_quiz_id,
                                                $_GET['curr-question']
                                            ));
                                            if($existng_record && $existng_record->educator_feedback):
                                                echo '<label class="educator-feedback">Teacher\'s Feedback:</label><textarea disabled readonly name="all_assessment_feedback" id="all_assessment_feedback" cols="30" rows="10" placeholder="Type feedback here">'.$existng_record->educator_feedback.'</textarea>';
                                            // else:
                                            //     echo "<div class='not-submitted-assessment'>waiting for feedback..</div>";
                                            endif; ?>
                                            <div class="assessment_form_btns all_courses_form_btns">
                                            <?php 
                                                if($existng_record && $existng_record->educator_feedback && $existng_record->seen):
                                                    echo '<button id="student-read-note" data-info="'.$existng_record->id.'" class="assessment_form_fdbk_btn" onclick="handleReadNoteSubmission.call(this)">I READ THIS NOTE!</button>';
                                                endif; ?>
                                                <button class="assessment_form_next_btn all_courses_form_next_btn" onclick="handleNextQuestionQuizzes(event)">NEXT QUESTION<i class="fa fa-angle-right" aria-hidden="true"></i></button>
                                            </div>

                                        <?php
                                        else:
                                            echo '<div class="not-submitted-assessment">You have to submit the question first</div>';
                                        endif; ?>
                                    <?php
                                    else:
                                        echo "<div class='not-submitted-assessment'>Submission not found. Please contact to Educator</div>";
                                    endif;
                                }else{
                                    echo '<div class="not-submitted-assessment">Question data not found. Please contact to Educator</div>';
                                } ?>
                            </div>
                        </form>
                    <?php
                    else:
                        echo '<div class="not-submitted-assessment">Please select the lesson and the question from the left side navigation</div>';
                    endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if($tab_name === 'mat-pre-post'):?>
            <div class="all_assessment_results_class_part_two">
                <div class="all_assessment_student_activity">
                    <div class="all_assessment_student_activity_left">
                        <div class="all_assessment_student_activity_img">
                        <?php 
                            
                            if($selected_student_course){
                                $course_image_url = get_the_post_thumbnail_url($selected_student_course, 'full');
                            }else{
                                $course_image_url = 'https://secure.gravatar.com/avatar/8a3b923d65f16ee7015e53ebe4443e50?s=96&d=mm&r=g';
                            }
                            //echo"<pre>"; print_r($course_image_url); echo"</pre>";
                            ?>
                            <img src="<?php echo $course_image_url; ?>" alt="">
                        </div>
                        <select name="course-tab-courses" id="pre-post-course" onchange="changeCourseType(event)">
                            <?php
                            if(!empty($student_courses) && $student_courses_str_check){
                                $course_count = 1;
                                foreach($student_courses as $course){ ?>
                                    <option <?php if($selected_student_course == $course ){ echo "selected"; }elseif($course_count == 1){ echo 'selected';} ?> value="<?php echo $course; ?>"><?php echo get_field( "mat_name", $course );?></option>
                                <?php $course_count++; 
                                } 
                            } ?>
                        </select>
                    </div>
                    <div class="all_assessment_student_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="all_assessment_student_activity">
                    <div class="all_assessment_student_activity_left">
                        <div class="all_assessment_student_activity_img">
                        <?php 
                            
                            if($selected_student_course){
                                $course_image_url = get_the_post_thumbnail_url($selected_student_course, 'full');
                            }else{
                                $course_image_url = 'https://secure.gravatar.com/avatar/8a3b923d65f16ee7015e53ebe4443e50?s=96&d=mm&r=g';
                            }
                            //echo"<pre>"; print_r($course_image_url); echo"</pre>";
                            ?>
                            <img src="<?php echo $course_image_url; ?>" alt="">
                        </div>
                        <select name="all-assessment-result-student" id="all-assessment-result-student" onchange="updateAssessmentResultType(event)">
                            <option value="pre_assessment" <?php echo ($_GET['assessment-result-type'] === 'pre_assessment') ? 'selected' : ''; ?>>Pre-Assessment</option>
                            <option value="post_assessment" <?php echo ($_GET['assessment-result-type'] === 'post_assessment') ? 'selected' : ''; ?>>Post-Assessment</option>
                        </select>
                    </div>
                    <div class="all_assessment_student_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div>
                </div>
            </div>
            <div class="all_assessment_results_class_part_three">
                <div class="all_assessment_results_class_part_three_left">
                    <h2>Course <?php echo $assessment_result_title;?></h2>
                    <div class="Beginning_of_assessment_part">
                    <?php 
                    if(!empty($contentIdsArray)):
                        for ($i = 0; $i < count($contentIdsArray); $i++) : ?>

                            <span onclick = "updateStudentId(event,'<?php echo $contentIdsArray[$i];?>')" data-content_id="<?php echo $contentIdsArray[$i]; ?>"><a href="#" class="<?php if ($contentIdsArray[$i] == $selected_content_id) { $active_question_number = $i + 1; echo 'active'; } ?>" >Question <?php echo $i + 1; ?></a> <sup class="student-feedback-reminder"><?php echo $student_seen_status[$contentIdsArray[$i]]? '<i class="fa-solid fa-bell fa-shake"></i>' : '' ;?></sup></span>

                        <?php
                        endfor; ?>
                        <span class="Beginning_of_assessment_part_last">End of Quiz</span>
                    <?php 
                    else:
                        echo '<div class="not-submitted-assessment">Assessment Not added yet! Please contact to the Admin!</div>';
                    endif; ?>
                    <hr>
                    </div>
                </div>
                <?php 
                if(!empty($contentIdsArray)): ?>
                <div class="all_assessment_results_class_part_three_right">
                    <form class="all_assessment_results_form" action="">
                        <div class="assessment_form_question">
                            <?php
                                $assessment_results = $wpdb->get_results(
                                    $wpdb->prepare(
                                        "SELECT * FROM {$wpdb->prefix}h5p_contents WHERE id = %d",
                                        $selected_content_id
                                    )
                                );
                                $user_response = $wpdb->get_var(
                                    $wpdb->prepare(
                                        "SELECT response FROM {$wpdb->prefix}questions_results_response WHERE content_id = %d AND user_id = %d AND course_id = %d AND question_assessment_type = %s",
                                        $selected_content_id, 
                                        $selected_student,
                                        $selected_student_course,
                                        $assessment_result_type 
                                    )
                                );
                    
                                if (!empty($assessment_results)) {
                                    $assessment_results = json_decode($assessment_results[0]->filtered,true);
                                    $attached_image = $assessment_results['media']['type']['params']['file']['path'];

                                    $image_name = substr($attached_image, strpos($attached_image, '/') + 1);

                                    if(!empty($image_name)){
                                        $question_image = '/wp-content/uploads/h5p/content/'.$selected_content_id.'/images/'.$image_name;
                                    }else{
                                        $question_image = '';
                                    }

                                    $question_text =  $assessment_results['question'] ? $assessment_results['question'] : $assessment_results['questions'];

                                    if(is_array($question_text)){
                                        $actual_question_text = $assessment_results['questions'][0];
                                    }else{
                                        $actual_question_text = $question_text;
                                    }

                                    $question_text = strip_tags($actual_question_text);

                                    $correct_answer = array(); 

                                    if(isset($assessment_results['answers'])):
                                        foreach($assessment_results['answers'] as $key => $value){
                                            if($value['correct'] == '1'){
                                                $correct_answer[] = strip_tags($value['text']);
                                            }
                                        }
                                    else:
                                        if(str_contains($question_text, '*')):
                                            $start = strpos($question_text, '*');
                                            $end = strpos($question_text, '*', $start + 1);
                                            $extractedText = substr($question_text, $start + 1, $end - $start - 1);
                                            $correct_answer[] = $extractedText;
                                            $question_text = substr($question_text, 0, $start + 1);
                                        endif; 
                                    endif;

                                    $correct_answer = join(" ",$correct_answer);
                                }else{
                                    $question_text = '---NOT FOUND---';
                                    $correct_answer = '---NOT FOUND---';
                                    $user_response = '---NOT FOUND---';
                                }?>

                            <p>
                                <span><?php echo 'Question'.' '.$active_question_number;?>.</span>
                                <?php if($question_image):?>
                                    <div class="mb-2">
                                        <image id="single_ass_image" class="rounded" src="<?php echo $question_image;?>">
                                    </div>
                                <?php endif;?>
                                <?php echo $question_text;?>
                            </p>
                        </div>
                        <?php 
                        if($user_response){ ?>
                            <label class="student-feedback-answers">Your Answer:</label>

                            <?php 
                             $isMatch = $user_response == $correct_answer; 
                             $class = ($user_response == $correct_answer) ? 'input-match' : 'input-mismatch';
                             ?>
                                <input disabled readonly type="text" 
                                placeholder="Student answer should be here" 
                                value="<?php echo $user_response; ?>" 
                                class="<?php echo $class; ?>">

                             <!--input disabled readonly type="text" placeholder="Student answer should be here" value="<?php echo $user_response;?>"-->
                            <?php 
                            $existng_record = $wpdb->get_row($wpdb->prepare(
                                "SELECT * FROM $table_name WHERE educator_id = %d AND student_id = %d AND assessment_type = %s AND assessment_id = %d AND assessment_result_type = %s",
                                $educator_id,
                                $selected_student,
                                $tab_name,
                                $selected_content_id,
                                $assessment_result_type
                            ));
                            if($existng_record && $existng_record->educator_feedback):
                                echo '<lable class="educator-feedback">Teacher\'s Feedback</label><textarea disabled readonly name="all_assessment_feedback" id="all_assessment_feedback" cols="30" rows="10" placeholder="Type feedback here">'.$existng_record->educator_feedback.'</textarea>';
                            // else:
                            //     echo "<div class='not-submitted-assessment'>waiting for feedback..</div>";
                            endif; ?>
                            <div class="assessment_form_btns">
                                <?php 
                                if($existng_record && $existng_record->educator_feedback && $existng_record->seen):
                                    echo '<button id="student-read-note" data-info="'.$existng_record->id.'" class="assessment_form_fdbk_btn" onclick="handleReadNoteSubmission.call(this)">I READ THIS NOTE!</button>';
                                endif; ?>
                                <button class="assessment_form_next_btn" <?php echo $active_question_number === count($contentIdsArray) ? 'disabled' : null; ?> onclick="handleNextQuestion(event)">NEXT QUESTION<i class="fa fa-angle-right" aria-hidden="true"></i></button>
                            </div>       
                        <?php 
                        }else{
                            echo '<div class="not-submitted-assessment">
                               You have to submit the assessment first!
                            </div>';
                        } ?>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
    function redirect_on_call(event,type){
        event.preventDefault();
        window.location.href = "<?php echo site_url('/?tab=feedback&result-type=');?>"+type;
    }

    function updateStudentId(event,newContentId) {
        event.preventDefault();
        jQuery('.loader_div').show();
        var currentUrl = window.location.href;
        if(currentUrl.includes('selected_content_id')){
            var updatedUrl = currentUrl.replace(/(\?|&)selected_content_id=\d+/i, '$1selected_content_id=' + newContentId);
        }else{
            var updatedUrl = currentUrl+'&selected_content_id='+newContentId;
        }
        
        window.location.href = updatedUrl;
    }   

    function updateStudent(event){
        event.preventDefault();
        jQuery('.loader_div').show();
        var currentUrl = window.location.href;
        var updatedUrl;
        if(currentUrl.includes('student-id')){
            updatedUrl = currentUrl.replace(/(\?|&)student-id=\d+/i, '$1student-id=' + event.target.value);
        }else{
            updatedUrl = currentUrl+'&student-id='+event.target.value;
        }
        window.location.href = updatedUrl;
    }

    function changeCourseType(event) {
        event.preventDefault();
        jQuery('.loader_div').show();

        var currentUrl = window.location.href;
        var updatedUrl;

        var url = new URL(currentUrl);
        var params = new URLSearchParams(url.search);

        params.delete('curr-quiz');
        params.delete('curr-question');

        if (params.has('curr-course-type')) {
            params.set('curr-course-type', event.target.value);
        } else {
            params.append('curr-course-type', event.target.value);
        }

        updatedUrl = url.origin + url.pathname + '?' + params.toString();

        window.location.href = updatedUrl;
    }

    function updateAssessmentResultType(event){
        event.preventDefault();
        jQuery('.loader_div').show();
        var currentUrl = window.location.href;
        var updatedUrl;
        if(currentUrl.includes('assessment-result-type')){
            var queryParams = new URLSearchParams(window.location.search);
            queryParams.set("assessment-result-type", event.target.value);
            history.replaceState(null, null, "?"+queryParams.toString());
            window.location.reload();
            return false;
        }else{
            updatedUrl = currentUrl+'&assessment-result-type='+event.target.value;
        }
        window.location.href = updatedUrl;
    }

    function handleQuizChange(event, id, quesId) {
        event.preventDefault();
        jQuery('.loader_div').show();

        var currentUrl = window.location.href;
        var url = new URL(currentUrl);
        var queryParams = new URLSearchParams(url.search);

        queryParams.set("curr-quiz", id);
        queryParams.set("curr-question", quesId);

        var updatedUrl = url.origin + url.pathname + '?' + queryParams.toString();

        history.replaceState(null, null, updatedUrl);
        window.location.reload();
    }

    function handleNextQuestion(event) {
        event.preventDefault();
        jQuery('.loader_div').show();
        if (jQuery('.Beginning_of_assessment_part span .active').parent().next().hasClass('Beginning_of_assessment_part_last')) {
            return false;
        }

        jQuery('.Beginning_of_assessment_part span .active').parent().next().click();
    }

    function handleNextQuestionQuizzes(event) {
        event.preventDefault();

        const elements = document.querySelectorAll('.quiz-questions');
        elements.forEach(element => {
            const activeElement = element.querySelector('.active');
            if (activeElement) {
                jQuery('.loader_div').show();
                const nextSibling = activeElement.nextElementSibling;
                if (nextSibling) {
                    nextSibling.click();
                }else{
                    jQuery('.loader_div').hide();
                }
            }
        });
    }

    //remove the next question button on the course page if the question is the last question

    const quiz__questionsElements = document.querySelectorAll('.quiz-questions');
    if(quiz__questionsElements){
        quiz__questionsElements.forEach(element => {
            const activeElement = element.querySelector('.active');
            if (activeElement) {
                const nextSibling = activeElement.nextElementSibling;
                if (!nextSibling) {
                    jQuery('.assessment_form_next_btn').remove();
                }
            }
        });
    }
    
    function handleShowQuiz(element){
        var childElement = element.querySelector("i");
        var toggleElement = element.nextElementSibling;

        if (toggleElement.classList.contains("toggleQuizzes")) {
            childElement.classList.add('fa-angle-up');
            childElement.classList.remove('fa-angle-down');
            toggleElement.classList.remove("toggleQuizzes");
        } else {
            childElement.classList.add('fa-angle-down');
            childElement.classList.remove('fa-angle-up');
            toggleElement.classList.add("toggleQuizzes");
        }
    }

    document.querySelectorAll('.quiz__main-block').forEach(block => {
        if (block.querySelector('.active')) {
            block.classList.remove('toggleQuizzes');
        }
    });

    function handleLessonsQuestion(){
        const quizId = this.getAttribute('data-quiz');
        const questionsBlock = document.getElementById(quizId);

        this.lastElementChild.classList.toggle('active');
        questionsBlock.classList.toggle('toggle-question-block');
    }

    function handleReadNoteSubmission(){
        //console.log('mathandmovementAjaxScript.ajax_url', mathandmovementAjaxScript);
        event.preventDefault();
        //alert('testing');
        jQuery('.loader_div').show();
        var id = jQuery(this).data('info');
        if(id){
            jQuery.ajax({
                type: "POST",
                url: mathandmovementAjaxScript,
                data: {
                    action: "updateFeedbackSeencolumn",
                    id:id,
                },
                success: function (response) {
                    window.location.reload();
                }
            });
        }
    }
</script>

<style>
    .toggleQuizzes{
        display: none;
    }
</style>