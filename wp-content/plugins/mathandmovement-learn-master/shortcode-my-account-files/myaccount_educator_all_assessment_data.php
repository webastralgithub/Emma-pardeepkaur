<?php 

    global $wpdb; 
    $current_id = get_current_user_id();

    $educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
    $educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));
    
    $educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
    $educator_class_id = $educator_last_selected_class_id;

    $studentKeysArray = get_students_by_educator_and_class($current_id, $educator_class_id);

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
                    $student_grade = strtolower($sub_term->name);
                }
            } 
        } 
    }


if(isset($_GET['tab']) && isset($_GET['subtab']) && !isset($_GET['assessment_scr'])): 

    $beg_assessment_status = 'beg_assessment_status_' .$educator_class_id;
    $mid_assessment_status = 'mid_assessment_status_' .$educator_class_id;
    $end_assessment_status = 'end_assessment_status_' .$educator_class_id;

    $grade_beg_assessment_assign_status = get_user_meta( $current_id, $beg_assessment_status, true );
    $grade_mid_assessment_assign_status = get_user_meta( $current_id, $mid_assessment_status, true );
    $grade_end_assessment_assign_status = get_user_meta( $current_id, $end_assessment_status, true );
    ?>

    <div id="assessments" class="my_teaching_plan_tabcontent">
            <div class="custom-mutiple-class-with-headiing">
                <h2>Assessments</h2>
                    <div class="multiple_classroom_data">
                        <select id="get_multi_class_id" data-page-type="my_teaching_plan&subtab=assessments">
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
        <div class="custom_dropdowns">
            <select class="showing_grades" id="showing_grades" disabled>
                <option value="<?php echo $student_grade;?>" disabled selected><?php echo ucwords($student_grade);?></option>
            </select>
        </div>

        <div class="custom_assesment_by_year">
            <div class="custom_assesment_by_year_inner">
                <div class="assesment_by_year_topbtn" data-assessment_type = "beginning_of_the_year_assessment">
                    <i class="fa fa-clone" aria-hidden="true"></i>
                </div>
                <p class="assesment_by_year_heading">Beginning of the Year</p>
                <div class="assesment_by_year_data">
                    <span>This grade level assessment meets common core standards and is based on typical questions found on state exams. The goal of this assessment is to set a baseline and illustrate your students’ concept understanding at the beginning of the year. </span>
                </div>
                <span class="assesment_by_year_bottom_data">This assessment is usually assigned in August or September.</span>
                <div class="assesment_by_year_btn">
                    <?php
                    if(empty($studentKeysArray)){
                        echo "<button style='color: #F26C6C;border: unset;' onclick='window.location.href=\"" . home_url() . "?tab=students\";'>Please Add Students First!</button>";
                    }elseif($grade_beg_assessment_assign_status){
                        echo "<button onclick=\"window.location.href='" . CURRENT_URL.'/?tab=progress' . "'\">View Progress Report</button>";
                    }else{
                        echo '<button data-assessment_type = "beg_assessment_status" class="modal-call" data-bs-toggle="modal" data-bs-target="#assessmentkModal">Assign to Students</button>';
                    } ?>
                </div>
            </div>

            <div class="custom_assesment_by_year_inner">
                <div class="assesment_by_year_topbtn" data-assessment_type = "middle_of_the_year_assessment">
                    <i class="fa fa-clone" aria-hidden="true"></i>
                </div>
                <p class="assesment_by_year_heading">Mid-Year</p>
                <div class="assesment_by_year_data">
                    <span>This grade level assessment meets common core standards and is based on typical questions found on state exams. The goal of this assessment is to illustrate your students’ progress halfway through the school year. </span>
                </div>
                <span class="assesment_by_year_bottom_data">This assessment is usually assigned in December or January.</span>
                <div class="assesment_by_year_btn">
                <?php 
                    if(empty($studentKeysArray)){
                        echo "<button style='color: #F26C6C;border: unset;' onclick='window.location.href=\"" . home_url() . "?tab=students\";'>Please Add Students First!</button>";
                    }elseif(!$grade_beg_assessment_assign_status){
                        echo '<button class="err-modal-call" data-bs-toggle="modal" data-bs-target="#errassessmentkModal">Assign to Students</button>';
                    }elseif($grade_mid_assessment_assign_status){
                        echo "<button onclick=\"window.location.href='" . CURRENT_URL.'/?tab=progress' . "'\">View Progress Report</button>";
                    }else{
                        echo '<button class="modal-call" data-assessment_type = "mid_assessment_status" data-bs-toggle="modal" data-bs-target="#assessmentkModal">Assign to Students</button>';
                    } ?>
                </div>
            </div>

            <div class="custom_assesment_by_year_inner">
                <div class="assesment_by_year_topbtn" data-assessment_type = "end_of_the_year_assessment">
                    <i class="fa fa-clone" aria-hidden="true"></i>
                </div>
                <p class="assesment_by_year_heading">End of the Year</p>
                <div class="assesment_by_year_data">
                    <span>This grade level assessment meets common core standards and is based on typical questions found on state exams. The goal of this assessment is to summarize your students’ progress throughout the entire school year. It will also give you insight on which concepts need to be addressed before the next school year. </span>
                </div>
                <span class="assesment_by_year_bottom_data">This assessment is usually assigned in May or June.</span>
                <div class="assesment_by_year_btn">
                <?php
                    if(empty($studentKeysArray)){
                        echo "<button style='color: #F26C6C;border: unset;' onclick='window.location.href=\"" . home_url() . "?tab=students\";'>Please Add Students First!</button>";
                    }elseif(!$grade_mid_assessment_assign_status){
                        echo '<button class="err-modal-call" data-bs-toggle="modal" data-bs-target="#errassessmentkModal">Assign to Students</button>';
                    }elseif($grade_end_assessment_assign_status){
                        echo "<button onclick=\"window.location.href='" . CURRENT_URL.'/?tab=progress' . "'\">View Progress Report</button>";
                    }else{
                        echo '<button class="modal-call" data-assessment_type = "end_assessment_status" data-bs-toggle="modal" data-bs-target="#assessmentkModal">Assign to Students</button>';
                    } ?>
                </div>
            </div>
        </div>

        <div class="modal fade remarks_model show" id="assessmentkModal" tabindex="-1" aria-labelledby="assessmentkModalLabel" aria-modal="true" role="dialog">
            <div class="modal-dialog asssesment_modal_dialog_popup">
                <div class="modal-content modal-content_assessment_popup">
                    <div class="assesmeny_by_year_popup_outer">
                        <button type="button" class="btn-close remarks_close_btn remarks_close_btn_assessment" data-bs-dismiss="modal" aria-label="Close"></button>
                        <h3>Are you sure you want to assign this assessment to your students?</h3>
                        <div class="assesmeny_by_year_popup">
                            <p id="modal-text-body"></p>
                            <div class="assesment_of_year_popupbtn">
                                <button data-value = "0" class="assignment_popup_do_not_btn" data-bs-dismiss="modal">DO NOT ASSIGN</button>
                                <button data-value = "1" class="assignment_popup_sure_btn">I AM SURE. <br> ASSIGN TO STUDENTS</button>
                                <input type="hidden" value="" id="assessment-type-value">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
<?php
endif;

if(isset($_GET['tab']) && isset($_GET['subtab']) && isset($_GET['assessment_scr'])): ?>
    <!--------- Single Assessment data -------->
    <?php 
    $accepted_assessment_scr = array('beginning_of_the_year_assessment','middle_of_the_year_assessment','end_of_the_year_assessment');
    if(in_array($_GET['assessment_scr'],$accepted_assessment_scr)):
        
        $get_all_content_ids = single_student_get_content_ids_by_assessment('beg-mid-end','',$student_grade);
        if(!empty($get_all_content_ids)):
            $selected_content_id = $get_all_content_ids[0];
            $assessment_results = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}h5p_contents WHERE id = %d",
                    $selected_content_id
                )
            );

            if (!empty($assessment_results)) {
                $assessment_results = json_decode($assessment_results[0]->filtered);
                $question_text = $assessment_results->question;
                $question_text = strip_tags($question_text);

                $attached_image = $assessment_results->media->type->params->file->path;
                $image_name = substr($attached_image, strpos($attached_image, '/') + 1);

                if(!empty($image_name)){
                    $question_image = site_url().'/wp-content/uploads/h5p/content/'.$selected_content_id.'/images/'.$image_name;
                }else{
                    $question_image = '';
                }

                $correct_answer = '';
                foreach ($assessment_results->answers as $key => $value) {
                    if ($value->correct == '1') {
                        $correct_answer = $value->text;
                    }
                }

                $correct_answer = strip_tags($correct_answer);
            }else{
                $question_text = '---NOT FOUND---';
                $correct_answer = '---NOT FOUND---';
            }?>
    
            <!-- ======== assessment_question ========== -->
            <?php 

            if($_GET['assessment_scr'] == 'beginning_of_the_year_assessment'){$accessment_title = 'Beginning of Year Assessment'; $assessment_type="beg_assessment_status";}
                else if($_GET['assessment_scr'] == 'middle_of_the_year_assessment'){$accessment_title = 'Middle of Year Assessment'; $assessment_type="mid_assessment_status";}
                    else if($_GET['assessment_scr'] == 'end_of_the_year_assessment'){$accessment_title = 'End of Year Assessment'; $assessment_type="end_assessment_status";}
                        else{$accessment_title == ''; $assessment_type == '';}
            ?>
            <div id="single_assessments_screen" class="single_assessments_screen">
                <h2 class="assessment_type"><?php echo $accessment_title;?><span class="class_nanme"><select class="class_name"><option selected=""><?php echo $view_class_data->name;?></option></select></span></h2>
                <div id="educator_assessment_question" class="tabcontent assessment_question">
				<div class="row">
				<div class="col-sm-9">
                    <div class="assessment_question_right">
                        <div class="top-b">
							<h2> <span id="assessment-question-counter">Question 1</span></h2>
							<div class="send_to_all_students" style="display: none;"><label>Send to </label><select class="send_to_students"><option selected="" value="<?php echo $assessment_type;?>" data-assessment_type="<?php echo $assessment_type;?>">All Students in <?php echo $view_class_data->name;?></option></select><input type="hidden" value="" id="all-assessment-type-value"></div>
						</div>
                        <div class="assessment_question_right_list">
						 <div class="assessment_question_right_list-inner">
                            <?php if($question_image):?><image class="q-estion" id="single_ass_image" src="<?php echo $question_image;?>"><?php endif;?>
                            <p id="assessment-question-main-text mt-3" class="assessment-question-cus"><?php echo $question_text;?></p>
                            <?php
                                // Display answer options
                                if (isset($assessment_results->answers)) {
                                    echo "<ul class='options' id='answerList'>";
                                    foreach ($assessment_results->answers as $key => $value) {
                                        echo "<li>" . $value->text . "</li>";
                                    }
                                    echo "</ul>";
                                }
                            ?> 
                            <div>
                            <ul class='options' id='ajax_answerList'>
                            </ul>
                            </div>
                            <div class="answer-here">Answer: <span id="assessment-question-answer-text" ><?php echo $correct_answer;?><span></div>
                        </div>
						</div>
                        <div class="assessment_question_swipe_btns">
                            <i class="fa fa-angle-left question-angle-left" aria-hidden="true"></i>
                            <i class="fa fa-angle-right question-angle-right" aria-hidden="true"></i>
                        </div>
                    </div>
					</div>

					<div class="col-sm-2">
                    <div class="assessment_question_left">
                        <?php 
                        for($i=0;$i<count($get_all_content_ids);$i++): ?>
                           <div class="d-block text-center"> <p class="left_questions <?php if($i==0) echo 'active';?>" data-counter="<?php echo $i+1;?>" data-type="question" data-content_id="<?php echo $get_all_content_ids[$i];?>">Question <?php echo $i+1;?></p></div>
                        <?php
                        endfor; ?>
                        <div class="d-block text-center"><p class="left_questions" data-type="end_quiz">End of Quiz</p></div>
                    </div>
					</div>
                </div>
				 </div>

            </div>
            <!-- ======== assessment_question_end ========== -->
        <?php
        else:?>
            <div class="selected_assessment_not_found_err">
                <div class="selected_assessment_not_found_err_inner">
                    <span>Assessments Not Found! Please Contact to Admin</span>
                </div>
            </div>
        <?php
        endif;
    else: ?>
        <div class="selected_assessment_not_found_err">
            <div class="selected_assessment_not_found_err_inner">
                <span>Selected Assessment Not Found!</span>
            </div>
        </div>
    <?php
    endif;
endif; ?>
<!-- ERROR POP UP HTML -->
<div class="modal fade remarks_model show" id="errassessmentkModal" tabindex="-1" aria-labelledby="errassessmentkModalLabel" aria-modal="true" role="dialog">
    <div class="modal-dialog asssesment_modal_dialog_popup errassessmentkModal">
        <div class="modal-content modal-content_assessment_popup">
            <div class="assesmeny_by_year_popup_outer">
                <button type="button" class="btn-close remarks_close_btn remarks_close_btn_assessment" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="assesmeny_by_year_popup">
                    <p id="modal-err-text-body" >Please assign Previous Assessment First!</p>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    jQuery('.assesment_by_year_btn .modal-call').on('click', function (e) {
        var text = jQuery(this).parent().siblings('span').text();
        jQuery('#modal-text-body').text(text);
        var assessment_name = jQuery(this).attr('data-assessment_type');
        jQuery('#assessment-type-value').val(assessment_name);
    })

    jQuery('#assessmentkModal .assignment_popup_sure_btn').on('click', function (e) {
        var value = jQuery(this).siblings('#assessment-type-value').val();
        jQuery('#assessmentkModal').modal('hide');
        jQuery('.loader_div').show();
        var students_string = "<?php echo implode(',',$studentKeysArray);?>";
        $single_screen = false;

        assign_assements_to_students(value,students_string,);
    })


    /** OPEN THE MODEL FROM SINGLE ASSIGNMENT PAGE **/
    jQuery(".send_to_students").on('change click', function() {
      if (jQuery(this).find('option').length === 1 && !jQuery(this).find('option:selected').length) {
        jQuery(this).find('option').prop("selected", true);
      }

      var value = jQuery(this).find("option:selected").data('assessment_type');
      var students_string = "<?php echo implode(',',$studentKeysArray);?>";
      var single_screen = true;

      assign_assements_to_students(value,students_string,single_screen);
    });

    function assign_assements_to_students(value,students_string,single_screen){

        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: { 
                action: "change_grade_level_assessment_status",
                "assessment_type": value,
                "single_screen" : single_screen,
                "all_students" : students_string
            },
            success: function (response) {
                response =JSON.parse(response);
                if(response.status == 'success'){
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery('#modal-err-text-body').text('Assessment assigned!');
                } else {
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery('#modal-err-text-body').text(response.message);
                }
                window.location.reload();
            }
        });

    }

    jQuery("#errassessmentkModal").on("hidden.bs.modal", function () {
        jQuery('#modal-err-text-body').text('Please assign Previous Assessment First!');
    });

    jQuery('.assesment_by_year_topbtn').on('click', function (e) {
        var assessment_name = jQuery(this).attr('data-assessment_type');
        window.location.href= '<?php echo CURRENT_URL.'/?tab=my_teaching_plan&subtab=assessments&assessment_scr='; ?>'+assessment_name;
    })

    // For next question (right button)
    jQuery('.question-angle-right').on('click', function (e) {
        var activeElement = jQuery('.assessment_question_left p.active');
        var questions = jQuery('.assessment_question_left p'); // All questions
        var index = questions.index(activeElement);

        if (index < questions.length - 1) {
            // If there is a next question
            questions.eq(index + 1).click(); // Click the next question
        } else {
            console.log('This is the last question');
        }
    });
    
    jQuery('.question-angle-left').on('click', function (e) {
        var activeElement = jQuery('.assessment_question_left p.active');
        var questions = jQuery('.assessment_question_left p');
        var index = questions.index(activeElement);

        if (index > 0) {
            // If there is a previous question
            questions.eq(index - 1).click(); // Click the previous question
        } else {
            console.log('This is the first question');
        }
    });

    jQuery(".assessment_question_left p").click(function () {
        var question_type = jQuery(this).data('type');

        if(question_type == 'end_quiz'){
            jQuery('#assessment-question-counter').text('END OF ASSESSMENT');
            jQuery('.send_to_all_students').show();
            jQuery('.assessment_question_right_list').hide();
            jQuery(".assessment_question_left p").removeClass("active");
            jQuery(this).addClass("active");
        
        }else{
            jQuery('.loader_div').show();
            jQuery('.assessment_question_right_list').show();
            jQuery('.send_to_all_students').hide();
            var content_id = jQuery(this).data("content_id");
            var counter = jQuery(this).data("counter");

            var this_pointer = jQuery(this);
           
            if (content_id != undefined) {
                jQuery.ajax({
                    type: "post",
                    url: mathandmovementAjaxScript,
                    data: {
                        action: "get_assessment_question_data",
                        'content_id': content_id,
                    },
                    success: function (response) {
                        response = JSON.parse(response);
                       // console.log(response);
                        if (response.status == 'success') {
                            var question_title =response.data.question_title;
                            var question_answer =response.data.question_answer;
                            var question_image = response.data.question_image;

                            var dynamicArray = response.data.all_answers;
                            var ajax_answerList = document.getElementById("ajax_answerList");
                            ajax_answerList.innerHTML = '';
                            // Loop through the dynamic array and create <li> elements for each value
                            dynamicArray.forEach(function(answerGroup) {
                                var li = document.createElement("li"); // Create a new <li> element
                                li.textContent = answerGroup; // Set the text of the <li> to the current value from the array
                                ajax_answerList.appendChild(li); // Append the <li> to the answerList <ul>
                            });
                            jQuery('#answerList').hide();
                            jQuery('#assessment-question-answer-text').text(question_answer);
                            jQuery('.assessment-question-cus').text(question_title);
                            if (question_image !== '') {
                                jQuery('#single_ass_image').show();

                                jQuery('#single_ass_image').attr('src', question_image);
                            } else {
                                jQuery('#single_ass_image').hide();
                            }

                            jQuery(".assessment_question_left p").removeClass("active");
                            this_pointer.addClass("active");

                            jQuery("#assessment-question-counter").text('Question ' + counter);
                            
                        } else {
                            jQuery('#modal-err-text-body').text('Error While Fetching Data');
                            jQuery("#errassessmentkModal").modal("show");
                        }
                        jQuery('.loader_div').hide();
                    }
                });
            }
        }
        
    });

</script>