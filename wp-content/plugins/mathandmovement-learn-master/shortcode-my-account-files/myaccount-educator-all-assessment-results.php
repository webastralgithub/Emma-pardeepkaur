<?php 
global $wpdb;
$current_id = get_current_user_id();

 $educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
 $educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));

$educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
$educator_class_id = $educator_last_selected_class_id;

$educator_class_data = get_term($educator_class_id);
$active_question_number = 1;

$student_courses_str_check = get_multiples_classes_teaching_plan_courses($current_id, $educator_class_id);
$student_courses = explode(',',$student_courses_str_check);

$sub_terms = get_term_children($educator_class_data->term_id,$educator_class_data->taxonomy);
$educator_grade = strtolower(get_term($sub_terms[0], $educator_class_data->taxonomy)->name); 

$studentKeysArray = get_all_educator_students_multiple_classes(get_current_user_id(), $educator_class_id, true);

$tab_name = isset($_GET['result-type'])?$_GET['result-type']:'assessment';
$selected_student = isset($_GET['student-id']) && in_array($_GET['student-id'],$studentKeysArray) ? $_GET['student-id'] : $studentKeysArray[0];

if($tab_name == 'assessment'){
    $assessment_result_type = isset($_GET['assessment-result-type']) ? $_GET['assessment-result-type'] : 'beg_year';
    $contentIdsArray = single_student_get_content_ids_by_assessment('beg-mid-end','',$educator_grade);
    $selected_content_id = isset($_GET['selected_content_id']) ? $_GET['selected_content_id'] : (isset($contentIdsArray[0]) ? $contentIdsArray[0] : '');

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
    $assessment_result_type = isset($_GET['assessment-result-type']) ? $_GET['assessment-result-type'] : 'pre_assessment';

    if($assessment_result_type == 'pre_assessment'){
        $assessment_result_title = 'Pre-Assessment';
    }else{
        $assessment_result_title = 'Post-Assessment';
    }
    $selected_student_course = isset($_GET['curr-course-type']) ? $_GET['curr-course-type'] : $student_courses[0];
    $contentIdsArray = single_student_get_content_ids_by_assessment('pre-post',$selected_student_course,'');
    $selected_content_id = isset($_GET['selected_content_id']) ? $_GET['selected_content_id'] : (isset($contentIdsArray[0]) ? $contentIdsArray[0] : '');
}

$table_name = $wpdb->prefix . 'students_assessments_feedback';

?>
<div class="assessment_results_page_parent">
    <div id="all_assessment_reault" class="tabcontent">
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
                    <!--div class="all_assessment_student_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div-->
                </div>
                <div class="all_assessment_student_activity">
                    <div class="all_assessment_student_activity_left">
                        <div class="all_assessment_student_activity_img">
                        <?php
                            $student_profile_img = get_user_meta($selected_student,'student_profile_img',true);
                            if($student_profile_img){ ?>
                                <img id="single-user-profile-img" class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH.'/assets/studentIcons/'.$student_profile_img; ?>'>
                            <?php 
                            }else{ ?>
                                <img id="single-user-profile-img" class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.getIcon(); ?>'>
                            <?php 
                            } ?>
                        </div>
                        <select name="all-assessment-result-student" id="all-assessment-result-student" onchange="updateStudent(event)">
                            <?php 
                            foreach($studentKeysArray as $student){
                                echo '<option '. ($selected_student == $student ? "selected": null) .' value="'.$student.'" >'.get_userdata($student)->display_name.'</option>';
                            } ?>
                        </select>
                    </div>
                    <!--div class="all_assessment_student_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div-->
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
                            <span onclick = "updateStudentId(event,'<?php echo $contentIdsArray[$i];?>')" data-content_id="<?php echo $contentIdsArray[$i]; ?>"><a href="#" class="<?php if ($contentIdsArray[$i] == $selected_content_id) { $active_question_number = $i + 1; echo 'active'; } ?>" >Question <?php echo $i + 1; ?></a></span>
                        <?php
                        endfor; ?>
                        <span class="Beginning_of_assessment_part_last">End of Quiz</span>
                        <hr>
                    </div>
                    <?php 
                    else:
                        echo '<div class="not-submitted-assessment">Assessment not found! Contact support.</div>';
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
                   
                                    function extractValuesFromQuestion($question) {
                                        preg_match_all('/\*(.*?)\*/', $question, $matches);
                                        return array_map('trim', $matches[1]); // Extract values inside * * and trim spaces
                                    }
                                    
                                    function validateUserResponse($question, $userResponse) {
                                        $correctAnswers = extractValuesFromQuestion($question);
                                    
                                        $userAnswers = explode('[,]', $userResponse);

                                        $userAnswers = array_map('trim', $userAnswers);
           
                                        if (count($userAnswers) !== count($correctAnswers)) {
                                            return false; // Different number of answers → Incorrect
                                        }
               
                                        foreach ($userAnswers as $index => $answer) {
                                            if (!isset($correctAnswers[$index])) {
                                                return false; // User provided extra answers → Incorrect
                                            }
                                    
                 
                                            $acceptedValues = explode('/', $correctAnswers[$index]);
                                            $acceptedValues = array_map('trim', $acceptedValues); // Trim spaces from values
                                    
      
                                            $normalizedUserAnswer = str_replace([',', ' '], '', $answer);
                                            $normalizedCorrectValues = array_map(fn($val) => str_replace([',', ' '], '', $val), $acceptedValues);
                                    
            
                                            if (!in_array($normalizedUserAnswer, $normalizedCorrectValues)) {
                                                return false; // No match found → Incorrect
                                            }
                                        }
                                    
                                        return true; // All answers are correct
                                    }
                                    
         
                                    $correct_answer = array();
                                    $question_cstom_type = '';

                                    if(isset($assessment_results['questions'][0])){

                                        if (validateUserResponse($question_text, $user_response)) {
                                           $question_cstom_type = 'Correct';
                                        } else {
                                            $question_cstom_type = 'incorrect';
                                        }   
                                        
                                    } 
                                    if(isset($assessment_results['answers'])){
                                        foreach($assessment_results['answers'] as $key => $value){
                                            if($value['correct'] == '1'){
                                                
                                                $correct_answer[] = strip_tags($value['text']);
                                            }
                                        }
                               
                                    } else { 

                                        $correct_answer = [];

                                        if (str_contains($question_text, '*')) {
                                            // Match all text between asterisks
                                            if (preg_match_all('/\*([^*]+)\*/', $question_text, $matches)) {
                                                foreach ($matches[1] as $match) {
                                                    $correct_answer[] = $match;
                                                }
                                        
                                                $question_text = preg_replace('/\*[^*]+\*/', '⬜', $question_text); // You can also use '____'
                                            }
                                        }
                                    }
               
                                    $correct_answer = join(" ", $correct_answer);
                                } ?>
                            <p>
                                <span><?php 
                                echo 'Question'.' '.$active_question_number;?>.</span>
                                <?php if($question_image):?>
                                    <div class="mb-2">
                                        <image id="single_ass_image" class="rounded" src="<?php echo $question_image;?>">
                                    </div>
                                <?php endif;?>
                                <?php echo $question_text;?>
                            </p>
                            <?php
                                // Display answer options
                                if (isset($assessment_results['answers'])) {
                                    echo "<ul class='options'>";
                                    foreach ($assessment_results['answers'] as $value) { 
                                        echo "<li>" . $value['text'] . "</li>";
                                    }
                                    echo "</ul>";
                                }
                            ?> 
                        </div>
                        <?php 
                        if($user_response){ ?>
                             <label class="student-feedback-answers">Student's answer:</label>
                             <?php 
                            $clean_correct_answer = trim($correct_answer);
                 

                            $clean_correct_answer = html_entity_decode($clean_correct_answer);
                                if ($user_response == $clean_correct_answer) {
                                    $class = 'input-match';
                                } else {
                                    if($question_cstom_type == 'Correct'){
                                        $class = 'input-match';
                                        $formattedResponse = str_replace('[,]', ',', $user_response);
                                    }else {
                                        $class = 'input-mismatch';
                                        $formattedResponse = str_replace('[,]', ',', $user_response);
                                    }
                                   
                                }
                             ?>
                                <input disabled readonly type="text" 
                                placeholder="Student answer should be here" 
                                value="<?php echo $formattedResponse ?? $user_response; ?>"
                                class="<?php echo $class; ?>">
                             
                            <?php 
                            $existng_record = $wpdb->get_row($wpdb->prepare(
                                "SELECT * FROM $table_name WHERE educator_id = %d AND class_id = %d AND student_id = %d AND assessment_type = %s AND assessment_id = %d AND assessment_result_type = %s",
                                $current_id,
                                $educator_class_id,
                                $selected_student,
                                $tab_name,
                                $selected_content_id,
                                $assessment_result_type
                            ));
                            ?>
                            <textarea name="all_assessment_feedback" id="all_assessment_feedback" cols="30" rows="10" placeholder="Type feedback here"><?php if ($existng_record) echo $existng_record->educator_feedback; ?></textarea>
                            <div class="assessment_form_btns">
                                <button class="assessment_form_fdbk_btn" onclick="handleLeaveFeedback(event, <?php echo $selected_student; ?>, '<?php echo $tab_name; ?>', <?php echo $selected_content_id; ?>, '<?php echo $assessment_result_type; ?>' , '', '', '','<?php echo $educator_class_id; ?>')">LEAVE FEEDBACK</button>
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
                            ?>
                            <img src="<?php echo $course_image_url; ?>" alt="">
                        </div>
                        <select name="course-tab-courses" id="pre-post-course" onchange="changeCourseType(event)">
                            <?php
                            if(!empty($student_courses) && $student_courses_str_check){
                                $course_count = 1;
                                foreach($student_courses as $course){ 
                                    ?>
                                    <option <?php if($selected_student_course == $course ){ echo "selected"; }elseif($course_count == 1){ echo 'selected';} ?> value="<?php echo $course; ?>"><?php echo get_field( "mat_name", $course );?></option>
                                <?php $course_count++; 
                                } 
                            } ?>
                        </select>
                    </div>
                    <!--div class="all_assessment_student_activity_right all_courses_results_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div-->
                </div>
                <div class="all_assessment_student_activity all_courses_results_student_activity">
                    <div class="all_assessment_student_activity_left all_courses_results_left">
                        <div class="all_assessment_student_activity_img">
                        <?php
                            $student_profile_img = get_user_meta($selected_student,'student_profile_img',true);
                            if($student_profile_img){ ?>
                                <img id="single-user-profile-img" class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.$student_profile_img; ?>'>
                            <?php 
                            }else{ ?>
                                <img id="single-user-profile-img" class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.getIcon(); ?>'>
                            <?php 
                            } ?>
                        </div>
                        <select name="all-assessment-result-student" id="all-assessment-result-student" onchange="updateStudent(event)">
                            <?php 
                            foreach($studentKeysArray as $student){
                                $selected = ($selected_student == $student) ? "selected" : "";
                                echo '<option value="'.$student.'" '.$selected.'>'.get_userdata($student)->display_name.'</option>';
                            } 
                            ?>
                        </select>
                    </div>
                    <!--div class="all_assessment_student_activity_right all_courses_results_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div-->
                </div>
            </div>
            <div class="all_assessment_results_class_part_three all_courses_results_part_three">
                <div class="all_assessment_results_class_part_three_left all_courses_results_class_part_left">
                    <h2><?php echo get_field('mat_name',$selected_student_course); ?></h2>
                    <div class="Beginning_of_course_result_part">
                        <?php 
                        foreach($course_lessons as $lesson){ ?>
                         <?php
                            $quiz_list = learndash_get_lesson_quiz_list((int)$lesson['id']);
                            if(!empty($quiz_list)):
                            ?>
                            <div class="course_result_radio_btn_part">
                                <div class="course_result_radio_btn">
								
								<?php $lesson_id = (int)$lesson['id']; ?>
                                <input type="radio" name="custom_name" id="lesson-<?php echo $lesson_id; ?>" />
                                <label for="lesson-<?php echo $lesson_id; ?>"><?php echo get_the_title($lesson_id); ?></label>
                                </div>
                                <div class="course_results_practice">
                                    <div class="course_results_practice_problems" onclick="handleShowQuiz(this)">
                                        <i class="fa fa-angle-down" aria-hidden="true"></i><p>Practice Problems</p>
                                    </div>
                                   
                                    <div class="quiz__main-block toggleQuizzes">
                                        <?php
                                        if(!empty($quiz_list)):
        
                                            foreach($quiz_list as $quiz):
                                                $quiz__Id = $quiz['id'];
                                                $quiz__Title = get_field('concept_title',(int)$quiz__Id);
                                                $is__Active = isset($_GET['curr-quiz']) && $_GET['curr-quiz'] == $quiz__Id ? 'active' : '';
                                                $quiz__questions = learndash_get_quiz_questions((int)$quiz__Id); ?>

                                                <div class="practice_problems_title" onclick="handleLessonsQuestion.call(this)" data-quiz="<?php echo $quiz__Id;?>">
                                                    <i class="ld-icon ld-icon-quiz"></i>
                                                    <p class="<?php echo $is__Active;?>"><?php echo $quiz__Title;?></p>
                                                </div>
                                                <div class="quiz-questions <?php echo (isset($_GET['curr-quiz']) && $_GET['curr-quiz'] == $quiz__Id)?'': 'toggle-question-block'; ?>" id="<?php echo $quiz__Id;?>">
                                                    <?php 
                                                    foreach($quiz__questions as $question_key => $question_value){
                                                        $question__title = get_the_title($question_key);
                                                        $escaped_question = esc_attr($question_key);
                                                        $escaped_question_title = esc_html($question__title);
                                                        $is__Active = isset($_GET['curr-question']) && $_GET['curr-question'] == $escaped_question ? 'active' : '';

                                    
                                                        echo '<span class="single-quiz-question ' . $is__Active . '" data-info="' . $escaped_question . '" onclick="handleQuizChange(event, ' . $quiz__Id . ', \'' . $escaped_question . '\')">' . $escaped_question_title . '</span>';
                                      
                                                        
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
                        endif;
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
                                    <p class="geometric-questions"><?php echo $post_title;?></p>
                                    <p><?php echo $post_content;?></p>
                                    

                                    <?php 
                                    $quiz_progress = learndash_user_get_quiz_progress( $selected_student, $selected_quiz_id, $selected_student_course );
                                    

                                    $question_pro_id = get_post_meta((int)$_GET['curr-question'],'question_pro_id',true);

                                    $get_question_data = $wpdb->get_results(
                                        $wpdb->prepare(
                                            "SELECT answer_data,answer_type FROM {$wpdb->prefix}learndash_pro_quiz_question WHERE id = %d AND quiz_id = %d",
                                            $question_pro_id,
                                            $quiz_pro_id,
                                        )
                                    );
                                    if (!empty($get_question_data)):
                                        $answer_data = unserialize($get_question_data[0]->answer_data);
                                        $answer_type = $get_question_data[0]->answer_type;
                                        $all_answers = array();
                                        if ($answer_type == 'free_answer' || $answer_type == 'single'):
                                            foreach ($answer_data as $data):
                                                $all_answers[] = array('correct'=>$data->isCorrect(),'answer'=>$data->getAnswer());
                                            endforeach;
                                        elseif ($answer_type == 'cloze_answer'):
                                            if ($answer_data[0]->getAnswer()):
                                                $pattern = '/\{([^}]*)\}/';
                                                $dataArr = array();
                                                preg_match_all($pattern, strtolower($answer_data[0]->getAnswer()), $dataArr);
                                                $all_answers = $dataArr[1];
                                            endif;
                                        endif;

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
                                           
                                            $correct_count = $get_student_submitted_data[0]->correct_count;
                                            $answer_data = json_decode($get_student_submitted_data[0]->answer_data);
                             
                                            $submitted__answers = '';
                                            if ($answer_type == 'single'):
                                                $index = array_search("1", $answer_data);
                                                $submitted__answers = $all_answers[$index]['answer'];
                                            elseif ($answer_type == 'cloze_answer' || $answer_type == 'free_answer'):
                                                $submitted__answers = join(',',$answer_data);
                                            endif; 
                                            
                                           if (isset($all_answers) && is_array($all_answers)) {
                                                echo "<ul class='course-results-options'>";
                                                foreach ($all_answers as $value) {
                                                    if (is_array($value) && isset($value['answer'])) {
                                                        echo "<li>" . esc_html($value['answer']) . "</li>";
                                                    } else {
                                                        echo "<li>" . esc_html($value) . "</li>";
                                                    }
                                                }
                                                echo "</ul>";
                                            }
                                        


                                            if ($correct_count == 1) {
                                                $correct_ans_class = 'input-match';
                                            } else {
                                                $correct_ans_class = 'input-mismatch';
                                            }

                                            ?>
                                            
                                            <label class="student-feedback-answers">Student's answer:</label>

                                            <input disabled readonly type="text"
                                             value="<?php echo $submitted__answers;?>"
                                            class="<?php echo $correct_ans_class; ?>"
                                              />

                                            <?php 
                                            $existng_record = $wpdb->get_row($wpdb->prepare(
                                                "SELECT * FROM $table_name WHERE educator_id = %d AND class_id = %d AND student_id = %d AND assessment_type = %s AND course_id = %d AND quiz_post_id = %d AND question_post_id = %d",
                                                $current_id,
                                                $educator_class_id,
                                                $selected_student,
                                                $tab_name,
                                                $selected_student_course,
                                                $selected_quiz_id,
                                                $_GET['curr-question']
                                            ));

                                            ?>

                                            <textarea name="all_assessment_feedback" id="all_assessment_feedback" cols="30" rows="10" placeholder="Type feedback here"><?php if ($existng_record) echo $existng_record->educator_feedback; ?></textarea>

                                            <div class="assessment_form_btns all_courses_form_btns">

                                                <button class="assessment_form_fdbk_btn all_courses_form_fdbk_btn" onclick="handleLeaveFeedback(event, <?php echo $selected_student; ?>, '<?php echo $tab_name; ?>','', '',<?php echo $selected_student_course;?>,<?php echo $selected_quiz_id;?>,<?php echo $_GET['curr-question'];?> ,<?php echo $educator_class_id; ?>)">LEAVE FEEDBACK</button>

                                                <button class="assessment_form_next_btn all_courses_form_next_btn" onclick="handleNextQuestionQuizzes(event)">NEXT QUESTION<i class="fa fa-angle-right" aria-hidden="true"></i></button>
                                            </div>

                                        <?php
                                        else:
                                            echo '<div class="not-submitted-assessment">Question not submitted yet</div>';
                                        endif; ?>
                                    <?php
                                    else:
                                        echo "<div class='not-submitted-assessment'>Student submission not found. Please contact to Admin!</div>";
                                    endif;
                                }else{
                                    echo '<div class="not-submitted-assessment">Question data not found. Please contact to admin!</div>';
                                } ?>
                            </div>
                        </form>
                    <?php
                    else: ?>
                        <div class="not-submitted-assessment">Please select the lesson and the question from the left side navigation</div>
                    <?php
                    endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if($tab_name === 'mat-pre-post'):
                
              $selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
                
                ?>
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
                            ?>
                            <img src="<?php echo $course_image_url; ?>" alt="">
                        </div>
                        <select name="pre-post-course" id="pre-post-course" onchange="changeCourseType(event)">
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
                    <!--div class="all_assessment_student_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div-->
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
                            ?>
                            <img src="<?php echo $course_image_url; ?>" alt="">
                        </div>
                        <select name="all-assessment-result-student" id="all-assessment-result-student" onchange="updateAssessmentResultType(event)">
                        <option value="pre_assessment" <?php echo (isset($_GET['assessment-result-type']) && $_GET['assessment-result-type'] === 'pre_assessment') ? 'selected' : ''; ?>>Pre-Assessment</option>
                        <option value="post_assessment" <?php echo (isset($_GET['assessment-result-type']) && $_GET['assessment-result-type'] === 'post_assessment') ? 'selected' : ''; ?>>Post-Assessment</option>

                        </select>
                    </div>
                    <!--div class="all_assessment_student_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div-->
                </div>
                <div class="all_assessment_student_activity">
                    <div class="all_assessment_student_activity_left">
                    <div class="all_assessment_student_activity_img">
                        <?php
                            $student_profile_img = get_user_meta($selected_student,'student_profile_img',true);
                            if($student_profile_img){ ?>
                                <img id="single-user-profile-img" class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.$student_profile_img; ?>'>
                            <?php 
                            }else{ ?>
                                <img id="single-user-profile-img" class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.getIcon(); ?>'>
                            <?php 
                            } ?>
                        </div>
                        <select name="all-assessment-result-student" id="all-assessment-result-student" onchange="updateStudent(event)">
                        <?php 
                            foreach($studentKeysArray as $student){
                                $selected = ($selected_student == $student) ? "selected" : "";
                                echo '<option value="'.$student.'" '.$selected.'>'.get_userdata($student)->display_name.'</option>';
                            } 
                        ?>
                        </select>
                    </div>
                    <!--div class="all_assessment_student_activity_right">
                        <i class="fa fa-angle-left" aria-hidden="true"></i>
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </div-->
                </div>
            </div>
            <div class="all_assessment_results_class_part_three">
                <div class="all_assessment_results_class_part_three_left">
                    <h2>Course <?php echo $assessment_result_title;?></h2>
                    <div class="Beginning_of_assessment_part">
                    <?php 
                    if(!empty($contentIdsArray)):
                        for ($i = 0; $i < count($contentIdsArray); $i++) : ?>

                            <span onclick = "updateStudentId(event,'<?php echo $contentIdsArray[$i];?>')" data-content_id="<?php echo $contentIdsArray[$i]; ?>"><a href="#" class="<?php if ($contentIdsArray[$i] == $selected_content_id) { $active_question_number = $i + 1; echo 'active'; } ?>" >Question <?php echo $i + 1; ?></a></span>

                        <?php
                        endfor; ?>
                        <span class="Beginning_of_assessment_part_last">End of Quiz</span>
                    <?php 
                    else:
                        echo '<div class="not-submitted-assessment">Assessment not found! Contact support.</div>';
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
                                $h5p_content_table = $wpdb->prefix .'h5p_contents';
                                $h5p_question_result_response = $wpdb->prefix .'questions_results_response';
                                $assessment_results = $wpdb->get_results(
                                    $wpdb->prepare(
                                        "SELECT * FROM $h5p_content_table WHERE id = %d",
                                        $selected_content_id
                                    )
                                );
                                $user_response = $wpdb->get_var(
                                    $wpdb->prepare(
                                        "SELECT response FROM $h5p_question_result_response WHERE content_id = %d AND user_id = %d AND course_id = %d AND question_assessment_type = %s",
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
                                
                                    $question_text = isset($assessment_results['question']) ? $assessment_results['question'] : (isset($assessment_results['questions']) ? $assessment_results['questions'] : '');
                                 
                                    if(is_array($question_text)){
                                        $actual_question_text = $assessment_results['questions'][0];
                                    }else{
                                        $actual_question_text = $question_text;
                                    }
                                
                                    $question_text = strip_tags($actual_question_text);
                                    function extractValuesFromQuestion($question) {
                                        preg_match_all('/\*(.*?)\*/', $question, $matches);
                                        return array_map('trim', $matches[1]); // Extract values inside * * and trim spaces
                                    }
                                    
                                    function validateUserResponse($question, $userResponse) {
                                        // Extract correct answers from the question
                                        $correctAnswers = extractValuesFromQuestion($question);
                                    
                                        // Convert user response into an array by splitting on '[,]'
                                        $userAnswers = explode('[,]', $userResponse);
                                    
                                        // Trim whitespace from each user answer
                                        $userAnswers = array_map('trim', $userAnswers);
                                
                                        if (count($userAnswers) !== count($correctAnswers)) {
                                            return false; // Different number of answers → Incorrect
                                        }
                                
                                        foreach ($userAnswers as $index => $answer) {
                                            if (!isset($correctAnswers[$index])) {
                                                return false; // User provided extra answers → Incorrect
                                            }
                                    
                                
                                            $acceptedValues = explode('/', $correctAnswers[$index]);
                                            $acceptedValues = array_map('trim', $acceptedValues); // Trim spaces from values
                                    
                                
                                            $normalizedUserAnswer = str_replace([',', ' '], '', $answer);
                                            $normalizedCorrectValues = array_map(fn($val) => str_replace([',', ' '], '', $val), $acceptedValues);
                                    
                                
                                            if (!in_array($normalizedUserAnswer, $normalizedCorrectValues)) {
                                                return false; // No match found → Incorrect
                                            }
                                        }
                                    
                                        return true; // All answers are correct
                                    }
                                    
                                
                                    $correct_answer = array();
                                    $question_cstom_type = '';
                                
                                    if(isset($assessment_results['questions'][0])){
                                
                                        if (validateUserResponse($question_text, $user_response)) {
                                           $question_cstom_type = 'Correct';
                                        } else {
                                            $question_cstom_type = 'incorrect';
                                        }   
                                        
                                    } 
                                    if(isset($assessment_results['answers'])){
                                        foreach($assessment_results['answers'] as $key => $value){
                                            if($value['correct'] == '1'){
                                                
                                                $correct_answer[] = strip_tags($value['text']);
                                            }
                                        }
                                
                                    } else { 

                                        $correct_answer = [];

                                        if (str_contains($question_text, '*')) {
                                            // Match all text between asterisks
                                            if (preg_match_all('/\*([^*]+)\*/', $question_text, $matches)) {
                                                foreach ($matches[1] as $match) {
                                                    $correct_answer[] = $match;
                                                }
                                        
                                                // Replace all *text* with a box (⬜ or ____ or anything else you like)
                                                $question_text = preg_replace('/\*[^*]+\*/', '⬜', $question_text); // You can also use '____'
                                            }
                                        }
                                        
                                        
                                    }
                                
                                    $correct_answer = join(" ", $correct_answer);
                                }

                            ?>

                            <p>
                                <span><?php echo 'Question'.' '.$active_question_number;?>.</span>
                                <?php if($question_image):?>
                                    <div class="mb-2">
                                        <image id="single_ass_image" class="rounded" src="<?php echo $question_image;?>">
                                    </div>
                                <?php endif;?>
                                <?php echo $question_text;?>
                                
                            </p>
                           <?php
                                // Display answer options
                                if (isset($assessment_results['answers'])) {
                                    echo "<ul class='options'>";
                                    foreach ($assessment_results['answers'] as $value) {
                                        echo "<li>" . $value['text'] . "</li>";
                                    }
                                    echo "</ul>";
                                }
                            ?> 
                        </div>
                        <?php
                        if($user_response){ ?>
                            <label class="student-feedback-answers">Student's answer:</label>
                             <?php 
                            $clean_correct_answer = trim($correct_answer);
                 

                            $clean_correct_answer = html_entity_decode($clean_correct_answer);
                                if ($user_response == $clean_correct_answer) {
                                    $class = 'input-match';
                                } else {
                                    if($question_cstom_type == 'Correct'){
                                        $class = 'input-match';
                                        $formattedResponse = str_replace('[,]', ',', $user_response);
                                    }else {
                                        $class = 'input-mismatch';
                                        $formattedResponse = str_replace('[,]', ',', $user_response);
                                    }
                                   
                                }
                             ?>
                                <input disabled readonly type="text" 
                                placeholder="Student answer should be here" 
                                value="<?php echo $formattedResponse ?? $user_response; ?>"
                                class="<?php echo $class; ?>">
                            <?php 
                            $existng_record = $wpdb->get_row($wpdb->prepare(
                                "SELECT * FROM $table_name WHERE educator_id = %d AND class_id = %d AND student_id = %d AND assessment_type = %s AND assessment_id = %d AND assessment_result_type = %s",
                                $current_id,
                                $educator_class_id,
                                $selected_student,
                                $tab_name,
                                $selected_content_id,
                                $assessment_result_type
                            ));
                            
                            ?>
                            <textarea name="all_assessment_feedback" id="all_assessment_feedback" cols="30" rows="10" placeholder="Type feedback here"><?php if ($existng_record) echo $existng_record->educator_feedback; ?></textarea>
                            <div class="assessment_form_btns">

                            
                                <button class="assessment_form_fdbk_btn" onclick="handleLeaveFeedback(event, <?php echo $selected_student; ?>, '<?php echo $tab_name; ?>', <?php echo $selected_content_id; ?>, '<?php echo $assessment_result_type; ?>','', '', '', '<?php echo $educator_class_id; ?>')">LEAVE FEEDBACK</button>
                                <button class="assessment_form_next_btn" <?php echo $active_question_number === count($contentIdsArray) ? 'disabled' : null; ?> onclick="handleNextQuestion(event)">NEXT QUESTION<i class="fa fa-angle-right" aria-hidden="true"></i></button>
                            </div>       
                        <?php 
                        }else{
                            echo '<div class="not-submitted-assessment">
                               Assessment not submitted yet!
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

<div class="modal fade remarks_model show" id="errassessmentkModal" tabindex="-1" aria-labelledby="errassessmentkModalLabel" aria-modal="true" role="dialog">
    <div class="modal-dialog asssesment_modal_dialog_popup errassessmentkModal">
        <div class="modal-content modal-content_assessment_popup">
            <div class="assesmeny_by_year_popup_outer">
                <button type="button" class="btn-close remarks_close_btn remarks_close_btn_assessment" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="assesmeny_by_year_popup">
                    <p id="modal-err-text-body"></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function redirect_on_call(event,type){
        event.preventDefault();
           // Create a URLSearchParams object to parse the query string
        var urlParams = new URLSearchParams(window.location.search);
        // Get the student-id value from the query string
        var studentId = urlParams.get('student-id');
            if(studentId){
                window.location.href = "<?php echo CURRENT_URL.'?tab=all-assessments-results&result-type=';?>" + type+ "&student-id=" + studentId;
            }else{
                window.location.href = "<?php echo CURRENT_URL.'?tab=all-assessments-results&result-type=';?>" + type;
            }
       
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

    // Update the URL
    const currentUrl = window.location.href;
    const url = new URL(currentUrl);
    const queryParams = new URLSearchParams(url.search);

    queryParams.set("curr-quiz", id);
    queryParams.set("curr-question", quesId);

    const updatedUrl = url.origin + url.pathname + '?' + queryParams.toString();

    // Update URL without reloading
    history.replaceState(null, null, updatedUrl);

    // Reload the page
    window.location.reload();
}



    function handleLeaveFeedback(event,student_id,assessment_type,assessment_id = null,assessment_result_type = null,courseId = null,quizId = null,questionId = null, classId = null){
        event.preventDefault();
        let feedback =jQuery('#all_assessment_feedback').val().trim();
        if(assessment_type == 'course'){
            if (!student_id || !assessment_type || !courseId || !quizId || !questionId || !classId || !feedback) {
                return false;
            } 
        }else{
            if (!student_id || !assessment_type || !assessment_id || !assessment_result_type || !classId || !feedback) {
                return false;
            } 
        }
        jQuery('.loader_div').show();
        jQuery.ajax({
			type: "POST",
			url: mathandmovementAjaxScript,
			data: {
				action: "educator_leave_feedback",
                student_id,
                assessment_type,
                educator_feedback:feedback,
                assessment_id,
                assessment_result_type,
                courseId,
                classId,
                quizId,
                questionId
			},
            success: function(response) {
                console.log('Success:', response);
                if (response.success) {
                    jQuery('.loader_div').hide();
                    jQuery('#modal-err-text-body').text('Response sent successfully!');
                    jQuery('#errassessmentkModal').modal('show');
                } else {
                    jQuery('.loader_div').hide();
                    jQuery('#modal-err-text-body').text('Failed to send response : ' + response.data);
                    jQuery('#errassessmentkModal').modal('show');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('Error:', errorThrown);
            },
            complete: function() {
                jQuery('.loader_div').hide();
            }
		});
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
</script>

<style>
    .toggleQuizzes{
        display: none;
    }
</style>