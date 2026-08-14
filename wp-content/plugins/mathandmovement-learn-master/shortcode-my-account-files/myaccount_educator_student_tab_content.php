<?php 
global $wpdb;

$educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));

$educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
$educator_class_id = $educator_last_selected_class_id;


$studentKeysArray = get_all_educator_students_multiple_classes(get_current_user_id(), $educator_class_id, true);



$educator_class_data = [];
foreach ($educator_class_ids as $class_id) {
    $term = get_term($class_id);
    if ($term && !is_wp_error($term)) {
        $educator_class_data[] = $term;
    }
}

$get_multiples_classes_teaching_plan_courses = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $educator_class_id);
$student_courses = explode(',', $get_multiples_classes_teaching_plan_courses);
$all_concepts_data = get_all_concepts_progress_data($student_courses,$studentKeysArray,true);
$whole_total_time = 0;
$whole_week_time = 0;
$whole_todays_average = 0;

if(!empty($all_concepts_data)){
    foreach($all_concepts_data as $concept){
        $whole_total_time += $concept['timespent'];
    }
}

$total_count_students = count(value: $studentKeysArray);

if ($total_count_students > 0) {
    $total_average_time = $whole_total_time / $total_count_students;
} else {
    $total_average_time = 0; 
}


$whole_total_time = student_assessment_total_time_spent($total_average_time);


$week_start = date('Y-m-d', strtotime('last Monday')); 
$week_end = date('Y-m-d', strtotime('+4 days', strtotime("last Monday"))); 

if($week_end > date('Y-m-d')){
    $week_end = date('Y-m-d');
}

$week_start = strtotime($week_start);
$week_end = strtotime($week_end);  

for ($i = $week_start; $i <= $week_end; $i = $i + 86400) {
    $filteredArray = array_filter($all_concepts_data, function ($subarray) use ($i) {
        return date('Y-m-d',$subarray['started']) ==  date('Y-m-d',$i);
    });

    if(!empty($filteredArray)){
        foreach($filteredArray as $key => $value) {
            $whole_week_time += $value['timespent'];
        }
    }
}

$total_week_count_students = count(value: $studentKeysArray);

if ($total_week_count_students > 0) {
    $total_average_week_time = $whole_week_time / $total_week_count_students;
} else {
    $total_average_week_time = 0; // or null, or display a message like "No students found"
}

$whole_week_time = student_assessment_total_time_spent($total_average_week_time);

$filteredArray_to_get_todays_total_time = array_filter($all_concepts_data, function ($subarray){
    return date('Y-m-d',$subarray['started']) ==  date('Y-m-d');
});
if(!empty($filteredArray_to_get_todays_total_time)){
    foreach($filteredArray_to_get_todays_total_time as $key => $value) {
        $whole_todays_time += $value['timespent'];
    }
}
$total_todays_count_students = count(value: $studentKeysArray);
$whole_todays_time = isset($whole_todays_time) ? $whole_todays_time : 0;
$total_todays_count_students = isset($total_todays_count_students) ? $total_todays_count_students : 0;

if ($total_todays_count_students > 0) {
    $total_today_average = $whole_todays_time / $total_todays_count_students;
} else {
    $total_today_average = 0; // or null/message
}

 $whole_todays_average = student_assessment_total_time_spent($total_today_average);

$selected_from_date = 0;
$selected_to_date = 0;
if(isset($_GET['from-date'])){
    $selected_from_date = $_GET['from-date'];
} 
if(isset($_GET['to-date'])) {
    $selected_to_date = $_GET['to-date'];
}

$total_attempted_questions = array();
$total_correct_answers = array();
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

    $filteredArray = array_filter($all_concepts_data, function ($subarray) use ($i) {
        return date('Y-m-d',$subarray['started']) ==  date('Y-m-d',$i);
    });

    $graph_labels[] = date("d M",$i);

    if(!empty($filteredArray)){
        $total_count = 0;
        $total_answers_count = 0;
        $total_time_spend = 0;
        foreach($filteredArray as $key => $value) {
            $total_count += $value['count'];
            $total_answers_count += $value['score'];
            $total_time_spend += $value['timespent'];
        }
        $total_time_spend = number_format($total_time_spend/60,1);
        
        $total_attempted_questions[] = $total_count;
        $total_correct_answers[] = $total_answers_count;
        $time_spent[] = $total_time_spend;
    }else{
        $total_attempted_questions[] = 0;
        $total_correct_answers[] = 0;
        $time_spent[] = 0;
    }
}

$quotedData = array_map(function($value) {
    return '"' . date('M d', strtotime($value)) . '"';
}, $graph_labels);  

?>
<div id="students" class="tabcontent">
    <div class="students_header_parent">
        <div class="students_header">
                <div class="custom-mutiple-class-with-headiing">
            <h2>My Students</h2>
                <div class="multiple_classroom_data">
                    <select id="get_multi_class_id" data-page-type="students">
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
            
                <button class="archive-students-btn" onclick="window.location.href='<?php echo CURRENT_URL.'?tab=students&subtab=archieved-students';?>'">View Archived Students</button>
        </div>
        <div class="students_activity_graph students_tab_graph">
    
            <div class="graph_left">
            <div class="time-spend">
                 <p>Average<br>Student Time<br>Spent on Lessons</p>
            </div>
                <div>
                    <label>Today</label>
                    <h4 class="activity-total-today"><?php echo $whole_todays_average;?></h4>
                </div>
                <div>
                    <label>This Week</label>
                    <h4 class="activity-total-week"><?php echo $whole_week_time;?></h4>
                </div>
  
                
            </div>
            <div class="custom_chart">
                <div class="custom_chart_main">
                    <div class="chart-block">
                        <div class="block-top">
                            <div class="chart_top_left">
                                <h6>Student Activity</h6>
                            </div>
                            <div class="chart_top_parent">
                                <div class="chart_top_right select_chart_date_range">
                                    <input type="text" placeholder="From : <?php if($selected_from_date){ echo date('m-d-Y',$selected_from_date);};?>" name="start_activity_date" id="start_activity_date" autocomplete="off" class="flatpickr-input" readonly="readonly">
                                    <input type="hidden" id="start_activity_date_unixtimestamp">
                                </div>
                                <div class="chart_top_right select_chart_date_range">
                                    <input type="text" placeholder="To : <?php if($selected_to_date){ echo date('m-d-Y',$selected_to_date);};?>" name="end_activity_date" id="end_activity_date" autocomplete="off" class="flatpickr-input" readonly="readonly">
                                    <input type="hidden" id="end_activity_date_unixtimestamp">
                                </div>
                            </div>

                             <div class="chart_top_right select_chart_date_range">
                                <button onclick="window.location.href='<?php echo CURRENT_URL.'?tab=progress';?>'" class="activity_chart_view_all">All Progress Reports</button>
                            </div>
                        </div>
                    </div>
                    <div class="my_students_top_graph">
                        <div class="block-chart-main">
                        <?php 
                        if(array_sum($total_attempted_questions) || array_sum($total_correct_answers) || array_sum($time_spent)){ ?>
                            <div class="chart">
                                <canvas id="students_screen_top_chart" style="width:100%;height: 241px;"></canvas>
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
                            } ?>
                        </div>
                        <div class="label-block">
                            <?php 
                            if(array_sum($total_attempted_questions) || array_sum($total_correct_answers) || array_sum($time_spent)){ ?>
                                <div class="label-chart-main">
                                    <div class="label-chart-main_inner">
                                        <div class="label-chart-main_empty_div"></div>
                                        <span>Attemped Questions</span>
                                    </div>
                                    <div class="label-chart-main_inner">
                                        <div class="label-chart-main_empty_div label-chart-main_empty_div_blue"></div>
                                        <span>Total Correct Answers</span>
                                    </div>
                                    <div class="label-chart-main_inner">
                                        <div class="label-chart-main_empty_div label-chart-main_empty_div_yellow"></div>
                                        <span>Minutes Spent</span>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>                    
                </div>
            </div>
        </div>
    </div>
    <div class="students_content">
        <?php
        foreach ($studentKeysArray as $key => $single_user_id) {
            $user = new WP_user($single_user_id);
             $get_student_class_id = get_user_meta($single_user_id, 'classrooms', true);
             $get_terms_name = get_term($get_student_class_id);
            $user_profile_img = get_avatar_data($single_user_id); ?>

            <div class="custom_square_box single_student test" data-user-id="<?php echo $single_user_id; ?>">
                <div class="edit_student_links">
                    <span class="open_edit_student_links"><i class="fa fa-ellipsis-v"></i></span>
                    <div class="edit_links tooltip-hidden">
                        <ul>
                            <li class="open_single_student_modal" data-toggle="modal" data-target="edit_student_modal_<?php echo $single_user_id; ?>">Edit Student</li>
                            <li class="archieved-student" data-user-id="<?php echo $single_user_id;?>" data-archieve-class-id="<?php echo $educator_class_id;?>">Archive Student</li>
                        </ul>
                    </div>
                </div>
                <div class="student_image" onclick="location='<?php echo CURRENT_URL.'?tab=students&student_id='.$single_user_id;?>'">
                <?php
                    $student_profile_img = get_user_meta($single_user_id,'student_profile_img',true);
                    if($student_profile_img){ ?>
                        <img id="user_profile_img" class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.$student_profile_img; ?>'>
                    <?php 
                    }else{ ?>
                        <img id="user_profile_img" class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.getIcon(); ?>'>
                    <?php 
                    } ?>
                    <div class="student_name"><?php echo $user->display_name; ?></div>
                </div>
            </div>
            <div class="modal fade student_modal" id="edit_student_modal_<?php echo $single_user_id; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title"><strong>Edit</strong> <?php echo $user->display_name; ?></h4>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="single_students_content">
                                <ul class="links">
                                    <li><span class="students_tablinks students_tablinks<?php echo $single_user_id; ?> active" onclick="open_student_tab_<?php echo $single_user_id; ?>(event, 'info_tab_<?php echo $single_user_id; ?>')" id="defaultOpen">Student Info</span></li>

                                    <li><span class="students_tablinks students_tablinks<?php echo $single_user_id; ?>" onclick="open_student_tab_<?php echo $single_user_id; ?>(event, 'student_courses_settings_<?php echo $single_user_id; ?>')">Courses</span></li>

                                    <li><span class="students_tablinks students_tablinks<?php echo $single_user_id; ?>" onclick="open_student_tab_<?php echo $single_user_id; ?>(event, 'student_change_password_settings_<?php echo $single_user_id; ?>')">Change Student Password</span></li>
                                </ul>
                            </div>
                            <div id="info_tab_<?php echo $single_user_id; ?>" class="students_tabcontent<?php echo $single_user_id; ?> students_tabcontent">
                                <div class="single_tab_content">
                                    <div class="students_data">
                                        <div class="student_name_div">
                                            <label class="students_name_label">Student Name</label>
                                            <input type="text" name="students_name_input" class="students_name_input" data-user_id="<?php echo $single_user_id; ?>" value="<?php echo $user->display_name; ?>">
                                            <input type="hidden" name="students_name_input_check" value="<?php echo $user->display_name; ?>">
                                        </div>
                                        <div class="student_email_div">
                                            <label class="students_email_label">Student Username</label>
                                            <input type="text" name="students_email_input" class="students_email_input" data-user_id="<?php echo $single_user_id; ?>" value="<?php echo $user->user_login; ?>" readonly>
                                            <input type="hidden" name="students_email_input_check" value="<?php echo $user->user_login; ?>">
                                        </div>
                                        <div class="update_class_div">
                                            <label class="students_name_label">Classroom</label>
                                            <select class="update_class" id="stu_classroom_update" name="stu_classroom_update" disabled>
                                                <option value='<?php echo $get_student_class_id; ?>'><?php echo $get_terms_name->name; ?></option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <button class="btn btn-danger update_student">SAVE CHANGES</button>
                            </div>
                            <div id="student_courses_settings_<?php echo $single_user_id; ?>" class="student_enrolled_courses students_tabcontent<?php echo $single_user_id; ?> students_tabcontent" style="display: none;">
                                <div class="student_enrolled_courses_inner">
                                    <?php
                                    $course_status_data = '';
                                    if(!empty($student_courses) && !empty($student_courses[0])){
                                        foreach($student_courses as $course){
                                            $student_course_progress = learndash_user_get_course_progress($single_user_id, $course);

                                            $results = $wpdb->get_var( 
                                                $wpdb->prepare(
                                                    "SELECT MIN(activity_started) AS started_date, post_id
                                                    FROM {$wpdb->prefix}learndash_user_activity
                                                    WHERE user_id = %d
                                                    AND activity_type = %s
                                                    AND course_id = %d",
                                                    intval($single_user_id),'course',intval($course)
                                                )
                                            );
                                            if(isset($results)) $started_date = date("F d, Y H:i A",$results);
                                            else $started_date = "----";

                                            $course_status_data .='<div class="student_enrolled_courses_inner_text">
                                                                        <a href="#">'. get_field('mat_name',$course).'</a>
                                                                        <p>Status: '.ucwords(str_replace("_", " ", $student_course_progress['status'])).' | Completed '.$student_course_progress['completed'].' Out of '.$student_course_progress['total'].' steps | Since : '.$started_date.'</p>
                                                                    </div>';
                                        }
                                        echo $course_status_data;
                                    }else{
                                        echo '<div class="student_material_not_found" style="margin-top: 1rem;"> <i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <p>Please add your Math & Movement materials under Find Courses. </p></div>';
                                    } ?>
                                </div>

                            </div>
                            <div  id="student_change_password_settings_<?php echo $single_user_id; ?>" class="student-change-password-tabscreen students_tabcontent<?php echo $single_user_id; ?> students_tabcontent" style="display: none;">
                                
                                <div class="students_tabcontent_inner">
                                    <div class="single_tab_content">
                                        <div class="students_change_password" data-user_id= "<?php echo $single_user_id; ?>">
                                            <div class="student_new_password">
                                                <label class="students_password_label">New Password</label>
                                                <input type="password" name="new-password" class="students_password_input">
                                            </div>
                                            <div class="student_new_confirm_password">
                                                <label class="students_passowrd_label">Confirm Password</label>
                                                <input type="password" name="confirm-password" class="update_pass_confirm">
                                            </div>
                                            <p class="student_pass_text">This will reset the current student password.</p>
                                        </div>
                                    </div>
                                    <button class="btn btn-danger update_student_password">SAVE CHANGES</button>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script type="text/javascript">
                function open_student_tab_<?php echo $single_user_id; ?>(evt, tab_name) {
                    var i, tabcontent, tablinks;
                    tabcontent = document.getElementsByClassName("students_tabcontent<?php echo $single_user_id; ?>");
                    for (i = 0; i < tabcontent.length; i++) {
                        tabcontent[i].style.display = "none";
                    }
                    tablinks = document.getElementsByClassName("students_tablinks<?php echo $single_user_id; ?>");
                    for (i = 0; i < tablinks.length; i++) {
                        tablinks[i].className = tablinks[i].className.replace(" active", "");
                    }
                    document.getElementById(tab_name).style.display = "block";
                    evt.currentTarget.className += " active";
                }
            </script>
            <?php } ?>
        <div class="custom_square_box single_students">
            <div class="add_student">
                <div>
                    <a href="javascript:void(0)" class="open_single_class_modal" data-toggle="modal" data-target="new_student_add_tab">
                        <span class="add_classroom_icon fa fa-plus">
                    </a>
                    <div class="student_name">Add Student</div>
                </div>
            </div>
            <div class="modal fade" id="new_student_add_tab" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title"><strong>Add Student</strong></h4>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="create_classroom">
                                <div class="create_classroom_form" method="post">
                                    <div class="single_tab_content">
                                        <div class="classroom_data classroom_data_edu">
                                            <label>First Name</label>
                                            <input type="text" name="stu_first_name" id="stu_first_name">
                                        </div>
                                        <div class="classroom_data classroom_data_edu">
                                            <label>Last Name</label>
                                            <input type="text" name="stu_last_name" id="stu_last_name">
                                        </div>
                                        <div class="classroom_data classroom_data_edu">
                                            <label> Username </label>
                                            <input type="text" name="stu_username" id="stu_username">
                                        </div>
                                        <div class="classroom_data classroom_data_edu">
                                            <label> Password </label>
                                            <input type="password" name="stu_password" id="stu_password">
                                        </div>
                                        <div class="classroom_data classroom_data_edu">
                                            <label>Classroom</label>
                                                <select id="stu_classroom" name="stu_classroom">
                                                    <option selected disabled>Select classroom</option>
                                                    <?php 
                                                    foreach ($educator_class_data as $educator_class_id) { ?>
                                                    <option value='<?php echo $educator_class_id->term_id; ?>'><?php echo $educator_class_id->name; ?></option>
                                                  <?php  }
                                                    ?>
                                                   
                                                </select>
                                        </div>
                                        <button id="create_student_educator">Submit</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ERROR POP UP HTML -->
<div class="modal fade remarks_model show" id="errassessmentkModal" tabindex="-1" aria-labelledby="errassessmentkModalLabel" aria-modal="true" role="dialog">
    <div class="modal-dialog asssesment_modal_dialog_popup errassessmentkModal">
        <div class="modal-content modal-content_assessment_popup">
            <div class="assesmeny_by_year_popup_outer">
                <button type="button" class="btn-close remarks_close_btn remarks_close_btn_assessment" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="assesmeny_by_year_popup">
                    <p id="modal-err-text-body" ></p>
                </div>
            </div>
        </div>
    </div>
</div>



<script>
jQuery('.student_image').click(function(){
    jQuery('.loader_div').show();
})
// JS CODE FOR DATEPICKER OF THE GRAPH
var selected_from_date = <?php echo $selected_from_date*1000; ?>;
if(!selected_from_date){
    var selected_from_date = new Date();
}else{
    var selected_from_date = new Date(selected_from_date+1);
}

    jQuery('#start_activity_date').datetimepicker({
            timepicker:false,
            scrollMonth	: false,		
            scrollTime	: false,		
            scrollInput : false,
            maxDate : 0,
            onGenerate:function( ct ){
                jQuery(this).find('.xdsoft_date.xdsoft_weekend')
                .addClass('xdsoft_disabled');
            },
            format: "m-d-Y",
            defaultDate: selected_from_date,
            onSelectDate: function (ct, $i) {
                    var selected_date = new Date(ct);
                    jQuery('#end_activity_date').datetimepicker('setOptions', {minDate:ct} );
                    var get_time = Math.floor(selected_date.getTime()/1000);
                    jQuery('input[id="start_activity_date_unixtimestamp"]').val(get_time);

                    var end_activity_date_unixtimestamp = jQuery('input[id="end_activity_date_unixtimestamp"]').val();
                    if(end_activity_date_unixtimestamp){
                        jQuery('.loader_div').show();
                        window.location.href = window.location.origin + window.location.pathname + '?tab=students&from-date='+start_activity_date_unixtimestamp+'&to-date='+get_time;
                    }
                }
    });

var selected_to_date = <?php echo $selected_to_date*1000; ?>;
if(!selected_to_date){
    var selected_to_date = new Date();
}else{
    var selected_to_date = new Date(selected_to_date+1);
}

    jQuery('#end_activity_date').datetimepicker({
            timepicker  : false,
            format: "m-d-Y",
            scrollMonth	: false,		
            scrollTime	: false,		
            scrollInput : false,
            maxDate : 0,
            onGenerate:function( ct ){
                jQuery(this).find('.xdsoft_date.xdsoft_weekend')
                .addClass('xdsoft_disabled');
            },
            format: "m-d-Y",
            defaultDate: selected_to_date,
            onSelectDate: function (ct, $i) {
                    var selected_date = new Date(ct);
                    jQuery('#start_activity_date').datetimepicker('setOptions', {maxDate:ct} );
                    var get_time = Math.floor(selected_date.getTime()/1000);
                    jQuery('input[id="end_activity_date_unixtimestamp"]').val(get_time);

                    var start_activity_date_unixtimestamp = jQuery('input[id="start_activity_date_unixtimestamp"]').val();
                    if(start_activity_date_unixtimestamp){
                        jQuery('.loader_div').show();
                        window.location.href = window.location.origin + window.location.pathname + '?tab=students&from-date='+start_activity_date_unixtimestamp+'&to-date='+get_time;
                    }
                }
    });
// JS CODE FOR DATEPICKER OF THE GRAPH ENDS

    var open_edit_student_links =Array.from(document.getElementsByClassName('open_edit_student_links'));
    var all_links = Array.from(document.getElementsByClassName('edit_links'));

    open_edit_student_links.forEach((element,index) => {
        element.addEventListener('click',(e)=>{
           togglecurrenttooltip(element,index);
           closeAllTooltipsexcept(all_links,index);
        })
    });

    window.addEventListener('click',(e)=>{
        if(!e.target.closest('.open_edit_student_links')){
            closeAllTooltips(all_links);
        }
    })

    function  closeAllTooltipsexcept(all_links,indexToKeepOn){
        all_links.forEach((element,index)=>{
            if(index !== indexToKeepOn){
                if (!element.classList.contains('tooltip-hidden')) {
                    element.classList.add('tooltip-hidden');
                }
            }
        })
    }

    function  closeAllTooltips(all_links){
        all_links.forEach((element,index)=>{
            if (!element.classList.contains('tooltip-hidden')) {
                element.classList.add('tooltip-hidden');
            }
        })
    }

    function togglecurrenttooltip(element, index) {
        const tooltip = element.nextElementSibling;
        if (tooltip.classList.contains('tooltip-hidden')) {
            tooltip.classList.remove('tooltip-hidden');
        } else {
            tooltip.classList.add('tooltip-hidden');
        }
    }


    // List of input IDs to apply validation on
const inputIds = [
  "stu_username"
];

// Attach validation to each input field
inputIds.forEach(id => addUsernameValidation(id));
    
    jQuery("#create_student_educator").click(function (e) {
        e.preventDefault();
        jQuery('.loader_div').show();

		var stu_first_name = jQuery("#stu_first_name").val();
		var stu_last_name = jQuery("#stu_last_name").val();
        var stu_username = jQuery("#stu_username").val();
		var stu_password = jQuery("#stu_password").val();
		var stu_classroom = jQuery("#stu_classroom").val();

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			data: {
				action: "educator_add_student",
				"stu_first_name": stu_first_name,
				"stu_last_name": stu_last_name,
                "stu_username": stu_username,
				"stu_password": stu_password,
				"stu_classroom": stu_classroom
			},
			success: function (response) {
                jQuery('.loader_div').hide();
                response =JSON.parse(response);
                if(response.status == 'success'){
                    window.location.reload();
                }else{
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text(response.message);
                }
			}
		});
	});

    jQuery(".update_student").click(function (e) {
        e.preventDefault();
        jQuery('.loader_div').show();

		var new_student_name = jQuery(this).parent().find(".students_name_input").val().trim();
        var old_student_name = jQuery(this).parent().find("input[name='students_name_input_check']").val().trim();

        var new_student_email = jQuery(this).parent().find(".students_email_input").val().trim();
        var old_student_email = jQuery(this).parent().find("input[name='students_email_input_check']").val().trim();

		var student_id = jQuery(this).parent().find(".students_name_input").attr("data-user_id");

        if( ( new_student_name.toLowerCase() == old_student_name.toLowerCase() ) && ( new_student_email.toLowerCase() == old_student_email.toLowerCase() ) ){
            jQuery('.loader_div').hide();
            jQuery('#errassessmentkModal').modal('show');
            jQuery("#modal-err-text-body").text('The student\'s email address and name remained unchanged!');
            return false;
        }

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			data: {
				action: "update_student",
				"student_name": new_student_name,
				"student_email": new_student_email,
				"student_id": student_id,
                'type' : 'name'
			},
			success: function (response) {
                jQuery('.loader_div').hide();
                response = JSON.parse(response);
                if(response.status == 'success'){
                    window.location.href = "<?php echo CURRENT_URL;?>?tab=students";
                }else{
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text(response.message);
                }
			}
		});
	});

    jQuery(".update_student_password").click(function (e) {
        e.preventDefault();
        jQuery('.loader_div').show();
    
		var old_student_password = jQuery(this).parent().find("input[name='new-password']").val();
        var new_student_password = jQuery(this).parent().find("input[name='confirm-password']").val();

		var student_id = jQuery(this).parent().find(".students_change_password").attr("data-user_id");

        if(new_student_password != old_student_password){
            jQuery('.loader_div').hide();
            jQuery('#errassessmentkModal').modal('show');
            jQuery("#modal-err-text-body").text('New Password and Confirm Password are not same!');
            return false;
        }

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			data: {
				action: "update_student",
				"student_password": new_student_password,
				"student_id": student_id,
                'type' : 'password'
			},
			success: function (response) {
                jQuery('.loader_div').hide();
                
                jQuery("input[name='new-password']").val('');
                jQuery("input[name='confirm-password']").val('');

                response = JSON.parse(response);
                if(response.status == 'success'){
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text('Password Updated Successfully!');
                }else{
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text(response.message);
                }
			}
		});
	});


    /*** ARCHIEVED STUDENT FUNCTIOANLITY ***/
    jQuery(".archieved-student").click(function (e) {
        e.preventDefault();
        jQuery('.loader_div').show();

        var student_id = jQuery(this).data('user-id');
        var archieve_class_id = jQuery(this).data('archieve-class-id');

        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "archieve_student",
                "student_id": student_id,
                "archieve_class_id": archieve_class_id,
                "type": "archived"
            },
            success: function (response) {
                jQuery('.loader_div').hide();

                response = JSON.parse(response);
                if(response.status == 'success'){
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text(response.message);
                     //window.location.reload();
                }else{
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text(response.message);
                }
            }
        });
    });

    /* If click on the close button reload the page when archieved successful popup opens */
    jQuery('.remarks_close_btn_assessment').click(function(){
    	window.location.reload();
    });

    /* If click outside the popup archieved successful realod the page */
    jQuery('#errassessmentkModal').on('hidden.bs.modal', function (e) {
    // Check if modal was closed by clicking outside
	    if (e.target === this) {
	        window.location.reload();
	    }
	});

    const ctx = document.getElementById('students_screen_top_chart');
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
                    data: [<?php echo implode(',',$total_correct_answers);?>],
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

</script>

<style>
    .tooltip-hidden{
        display: none !important;
    }
</style>