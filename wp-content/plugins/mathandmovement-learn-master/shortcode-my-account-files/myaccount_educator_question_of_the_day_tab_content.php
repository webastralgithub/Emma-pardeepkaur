<?php
global $wpdb;

$daysOfWeek = [
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
    ];

$currentDate = isset($_GET['selected-date'])? date('Y-m-d H:i:s', $_GET['selected-date']) : date('Y-m-d H:i:s', time());;

if(date('N', strtotime($currentDate)) == 1){
        $startOfWeek = $currentDate;
}else{
        $startOfWeek = date('Y-m-d', strtotime('last monday', strtotime($currentDate)));
}

$endOfWeek = date('Y-m-d', strtotime('next friday', strtotime($startOfWeek)));

$tableName = $wpdb->prefix . 'funmath_questions_results';

$query = $wpdb->prepare(
    "SELECT *
    FROM $tableName
    WHERE DATE(submitted_date) BETWEEN %s AND %s AND question_assessment_type = %s",
    date('Y-m-d H:i:s', strtotime("-1 day", strtotime($startOfWeek))),
    date('Y-m-d H:i:s', strtotime("+1 day", strtotime($endOfWeek))),
    'ques-of-day'
);

$results = $wpdb->get_results($query, ARRAY_A);

$educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
$educator_class_id = $educator_last_selected_class_id;

$educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));
$educator_all_students = get_all_educator_students_multiple_classes(get_current_user_id(), $educator_class_id, true);


$start_date = strtotime($startOfWeek);
$end_date = strtotime($endOfWeek);  

$questableName = $wpdb->prefix . 'question_of_day_history';

$ques_query = $wpdb->prepare(
    "SELECT *
    FROM {$wpdb->prefix}question_of_day_history
    WHERE DATE(assigned_date) BETWEEN %s AND %s
    AND class_id = %d",
    date('Y-m-d', strtotime($startOfWeek . ' -1 day')),
    date('Y-m-d', strtotime($endOfWeek . ' +1 day')),
    $educator_class_id
);
$all_weekly_assessment_data = $wpdb->get_results($ques_query, ARRAY_A); 
?>

<div id="message_day_tab_content" class="message_day_tab tabcontent" >
    <div class="message_day_inner_tab">
        <div class="message_day_heading">
                <div class="custom-mutiple-class-with-headiing">
                <h2>Question of the Day</h2>
                        <div class="multiple_classroom_data">
                        <select id="get_multi_class_id" data-page-type="question_of_the_day">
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
            <div class="call_message_day_date" id="datepicker-qod">
                <span>Week of <?php echo date('F d, Y',strtotime($currentDate));?><img height="15" width="15" alt src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/img/calendar-time-date-schedule-day-icon.svg';?>" class="image_attachment image_attachment_custom"></span>
            </div>
            <input type="hidden" id="datepicker" value="">
        </div>
        <div class="message_day_content">
                <div class="answers_box">
                <?php
                $current_date = $start_date;
                for ($i = 1; $i <= 5; $i++) {
                        $desired_date = date('Y-m-d', $current_date);

                        if($desired_date > date('Y-m-d') ) break;

                        $matching_results = array_filter($all_weekly_assessment_data, function ($result) use ($desired_date) {
                                $assigned_date_date = date('Y-m-d', strtotime($result['assigned_date']));
                                return ($assigned_date_date == $desired_date);
                        });

                        if (!empty($matching_results)) {
                                
                                $matching_result = reset($matching_results);
                                if ($matching_result['question_answer'] && $matching_result['question_title']) { 

                                    $question_title = $matching_result['question_title'];

                                    if (strpos($question_title, '*') !== false) {
                                        $question_title = str_replace('*', '<span class="transform-fill-line">_</span>', $question_title);
                                    } ?>
                                        <div class="answer_boxes_inner">
                                                <h4><?php echo date('l, F d',strtotime($desired_date));?></h4>
                                                <div class="question_here_box crt_answer">
                                                        <p class="question_text"><?php echo $question_title;?></p>
                                                        <p class="answer_text">Answer: <?php echo $matching_result['question_answer'];?></p>
                                                </div>
                                                <?php 
                                         
                                                $student_success_data = count(array_filter($results, function ($result) use ($desired_date,$matching_result) {
                                                        $assigned_date_date = date('Y-m-d', strtotime($result['submitted_date']));
                                                        return ($assigned_date_date == $desired_date && $matching_result['content_id'] == $result['content_id'] && $result['score'] == 1 );
                                                }));

                                                $student_failed_data = count(array_filter($results, function ($result) use ($desired_date,$matching_result) {
                                                        $assigned_date_date = date('Y-m-d', strtotime($result['submitted_date']));
                                                        return ($assigned_date_date == $desired_date && $matching_result['content_id'] == $result['content_id'] && $result['score'] == 0 );
                                                }));

                                                $not_attempted_student_count = 0;
                                                foreach($educator_all_students as $student){
                                                        $student_not_attempt_data = count(array_filter($results, function ($result) use ($desired_date,$matching_result,$student) {
                                                                $assigned_date_date = date('Y-m-d', strtotime($result['submitted_date']));
                                                                return ($assigned_date_date == $desired_date && $matching_result['content_id'] == $result['content_id'] && $result['user_id'] == $student );
                                                        }));
                                                        if(!$student_not_attempt_data) $not_attempted_student_count++;
                                                } ?>

                                                <div class="answers_percentage">
                                                
                                                        <span class="correct_percentage answers_percentage_text">
                                                            <?php 
                                                                $correct_percentage = (int)$student_success_data / count($educator_all_students) * 100; 
                                                                echo round($correct_percentage, 2) . "% "; 
                                                            ?>
                                                            <span class="break-txt">Correct</span>
                                                        </span>

                                                        <span class="incorrect_percentage answers_percentage_text">
                                                            <?php 
                                                                $incorrect_percentage = (int)$student_failed_data / count($educator_all_students) * 100; 
                                                                echo round($incorrect_percentage, 2) . "% "; 
                                                            ?>
                                                            <span class="break-txt">Incorrect</span>
                                                        </span>

                                                        <span class="incomplete_percentage answers_percentage_text">
                                                            <?php 
                                                                $incomplete_percentage = (int)$not_attempted_student_count / count($educator_all_students) * 100; 
                                                                echo round($incomplete_percentage, 2) . "% "; 
                                                            ?>
                                                            <span class="break-txt">Incomplete</span>
                                                        </span>

                                                </div>
                                        </div>
                                <?php } 
                        } else { 
                                ?>
                                <div class="answer_boxes_inner">
                                        <h4>--</h4>
                                        <div class="question_here_box">
                                                <p class="question_text">Data Not Available</p>
                                        </div>
                                        <div class="answers_percentage">
                                                <span class="correct_percentage answers_percentage_text">---</span>
                                                <span class="incorrect_percentage answers_percentage_text">---</span>
                                                <span class="incomplete_percentage answers_percentage_text">---</span>
                                        </div>
                                </div>
                        <?php }
                        $current_date += 86400;
                } ?>
                </div>
            <div class="question_the_day_table">
                <div class="question_the_day_table_inner"> 
                        <div class="question_table_heading">
                                <h3>Weekly Class Results: <?php echo date('F d',strtotime($startOfWeek));?> - <?php echo date('F d',strtotime($endOfWeek));?> </h3>
                        </div>
                        <div class="downloadables_middle question_table_middel">
                                <input id="search-students" type="text" placeholder="Search Students">
                        </div>
                        <div class="question_table">
                                <table class="question_table table">
                                        <thead class="question_table_head">
                                                <tr class="question_table_heading_row">
                                                        <th scope="col" class="question_table_heading_bold-m">
                                                                <div class="question_table_heading_bold">
                                                                        <span>Student Name</span>
                                                                        <button>
                                                                                <i class="fa fa-arrow-down"
                                                                                        aria-hidden="true"></i>
                                                                        </button>
                                                                </div>
                                                        </th>
                                                        <?php
                                                        foreach ($daysOfWeek as $day) { ?>
                                                                <th scope="col">
																<?php echo $day;?>
                                                                </th>
                                                        <?php
                                                        } ?>
                                                </tr>
                                        </thead>
                                        <tbody id="table-results-main" class="question_table_body">
                                        <?php
                                        foreach ($educator_all_students as $student) { ?>
                                        <tr class="question_table_body_row">
                                                <td class="question_table_name">
                                                <span>
                                                        <?php echo ucwords($user = get_user_by('id', $student)->data->display_name); ?>
                                                </span>
                                                </td>
                                                <?php
                                                $current_date = $start_date;
                                                for ($i = 1; $i <= 5; $i++) {
                                                        $desired_date = date('Y-m-d', $current_date);
                                                        $student_user_id = $student;

                                                        $matching_results = array_filter($results, function ($result) use ($desired_date, $student_user_id) {
                                                                $submitted_date_date = date('Y-m-d', strtotime($result['submitted_date']));
                                                                return ($submitted_date_date == $desired_date && $result['user_id'] == $student_user_id);
                                                        });
                                                        if (!empty($matching_results)) {
                                                                $matching_result = reset($matching_results);
                                                                if ($matching_result['max_score'] && $matching_result['score']) { ?>
                                                                <td class="question_table_circle">
                                                                        <span></span>
                                                                </td>
                                                                <?php } elseif ($matching_result['max_score'] && !$matching_result['score']) { ?>
                                                                <td class="question_table_circle">
                                                                        <span style="background-color: #f26c6c;"></span>
                                                                </td>
                                                                <?php }
                                                        } else { 
                                                                ?>
                                                                <td class="question_table_circle">
                                                                <span style="background-color: #ffffff;border: 1px solid grey;"></span>
                                                                </td>
                                                        <?php }
                                                        $current_date += 86400;
                                                } ?>
                                        </tr>
                                        <?php
                                        }
                                        ?>

                                        </tbody>
                                </table>
                        </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
jQuery('#datepicker-qod').datetimepicker({
        timepicker:false,
        onSelectDate: function (ct, $i) {
                var selected_date = new Date(ct);
                window.location.href = window.location.origin + window.location.pathname + '?tab=question_of_the_day&selected-date=' + Math.floor(selected_date.getTime()/1000);
        }
});

/*****************************JS FOR FILTER STUDENTS***********************************/
jQuery('#search-students').on('keyup', function() {
        const filterText = jQuery('#search-students').val().toLowerCase().trim();
        jQuery('#table-results-main tr').each(function() {
                var studentName = jQuery(this).children('.question_table_name').children('span').text().toLowerCase();
                if (studentName.includes(filterText)) {
                jQuery(this).closest('tr').show();
                } else {
                jQuery(this).closest('tr').hide();
                }
        });
});
</script>