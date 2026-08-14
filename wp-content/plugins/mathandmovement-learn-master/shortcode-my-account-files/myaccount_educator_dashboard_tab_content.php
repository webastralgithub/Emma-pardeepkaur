<?php
global $wpdb;
if (isset($_GET['graph-type']) && $_GET['graph-type'] == 'month') {
    if (isset($_GET['from-date'])) {
        $from_date = $_GET['from-date'];
    } else {
        $from_date = strtotime(date('Y-m-d'));
    }
    $selected_from_date = date('M Y', $from_date);
} elseif (isset($_GET['graph-type']) && $_GET['graph-type']  == 'year') {
    if (isset($_GET['from-date'])) {
        $from_date = $_GET['from-date'];
    } else {
        $from_date = strtotime(date('Y-m-d'));
    }
    $selected_from_date = date('Y', $from_date);
} else {
    if (isset($_GET['from-date']) && isset($_GET['to-date'])) {
        $from_date = $_GET['from-date'];
        $to_date = $_GET['to-date'];
    } else {
        $from_date = strtotime('last Monday');
        $to_date = strtotime('+4 days', strtotime("last Monday"));
    }
    if (date('Y-m-d', $to_date) > date('Y-m-d')) {
        $to_date = strtotime(date('Y-m-d'));
    }

    $selected_from_date = date('m-d-Y', $from_date);
    $selected_to_date = date('m-d-Y', $to_date);
}

$user_meta_table = $wpdb->prefix . "usermeta";

$current_user_id = get_current_user_id();
$educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true);
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));

$educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
$educator_class_id = $educator_last_selected_class_id;
$educator_class_data = get_term($educator_class_id);

if (is_wp_error($educator_class_data) || !$educator_class_data) {
    // echo "Invalid educator class data.";
} else {
    $sub_terms = get_term_children($educator_class_data->term_id, $educator_class_data->taxonomy);

    if (!empty($sub_terms)) {
        $sub_term = get_term($sub_terms[0], $educator_class_data->taxonomy);
        if (!is_wp_error($sub_term) && $sub_term) {
            $educator_grade = strtolower($sub_term->name);
        }
    }
}

$studentKeysArray = get_all_educator_students_multiple_classes(get_current_user_id(), $educator_class_id, true);

!isset($_GET['graph-type']) ? $graph_type = 'week' : $graph_type = $_GET['graph-type'];

$get_multiples_classes_teaching_plan_courses = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $educator_class_id);
$student_courses = explode(',', $get_multiples_classes_teaching_plan_courses);
$all_concepts_data = get_all_concepts_progress_data($student_courses, $studentKeysArray, true);
$whole_total_time = 0;
$whole_week_time = 0;
$whole_todays_time = 0;


if (!empty($all_concepts_data)) {
    foreach ($all_concepts_data as $concept) {
        $whole_total_time += $concept['timespent'];
    }
}
$total_count_students = count($studentKeysArray);

if ($total_count_students > 0) {
    $total_average_time = $whole_total_time / $total_count_students;
} else {
    $total_average_time = 0;
}

$whole_total_time = student_assessment_total_time_spent($total_average_time);

$week_start = date('Y-m-d', strtotime('last Monday'));
$week_end = date('Y-m-d', strtotime('+4 days', strtotime("last Monday")));

if ($week_end > date('Y-m-d')) {
    $week_end = date('Y-m-d');
}

$week_start = strtotime($week_start);
$week_end = strtotime($week_end);

for ($i = $week_start; $i <= $week_end; $i = $i + 86400) {
    $filteredArray = array_filter($all_concepts_data, function ($subarray) use ($i) {
        return date('Y-m-d', $subarray['started']) ==  date('Y-m-d', $i);
    });

    if (!empty($filteredArray)) {
        foreach ($filteredArray as $key => $value) {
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

$filteredArray_to_get_todays_total_time = array_filter($all_concepts_data, function ($subarray) {
    return date('Y-m-d', $subarray['started']) ==  date('Y-m-d');
});
if (!empty($filteredArray_to_get_todays_total_time)) {
    foreach ($filteredArray_to_get_todays_total_time as $key => $value) {
        $whole_todays_time += $value['timespent'];
    }
}

$total_todays_count_students = count(value: $studentKeysArray);

if ($total_todays_count_students > 0) {
    $total_today_average = $whole_todays_time / $total_todays_count_students;
} else {
    $total_today_average = 0; // or null, or display a message like "No students found"
}

$whole_todays_average = student_assessment_total_time_spent($total_today_average);

$total_attempted_questions = array();
$total_correct_answers = array();
$time_spent = array();
$graph_labels = array();

if ($graph_type == "week") {
    if (isset($_GET['from-date']) && isset($_GET['to-date'])) {
        $startloopday = date('Y-m-d', $_GET['from-date']);
        $endloopday = date('Y-m-d', $_GET['to-date']);
    } else {
        $startloopday = date('Y-m-d', strtotime('last Monday'));
        $endloopday = date('Y-m-d', strtotime('+4 days', strtotime("last Monday")));

        if ($endloopday > date('Y-m-d')) {
            $endloopday = date('Y-m-d');
        }
    }
    $startloopday = strtotime($startloopday);
    $endloopday = strtotime($endloopday);

    for ($i = $startloopday; $i <= $endloopday; $i = $i + 86400) {

        $filteredArray = array_filter($all_concepts_data, function ($subarray) use ($i) {
            return date('Y-m-d', $subarray['started']) ==  date('Y-m-d', $i);
        });

        $graph_labels[] = date("n/j", $i);

        if (!empty($filteredArray)) {
            $total_count = 0;
            $total_answers_count = 0;
            $total_time_spend = 0;
            foreach ($filteredArray as $key => $value) {
                $total_count += $value['count'];
                $total_answers_count += $value['score'];
                $total_time_spend += $value['timespent'];
            }
            $total_time_spend = number_format($total_time_spend / 60, 1);

            $total_attempted_questions[] = $total_count;
            $total_correct_answers[] = $total_answers_count;
            $time_spent[] = $total_time_spend;
        } else {
            $total_attempted_questions[] = 0;
            $total_correct_answers[] = 0;
            $time_spent[] = 0;
        }
    }
} elseif ($graph_type == 'month') {

    if (!isset($_GET['from-date'])) {
        $month = date('n');
        $year = date('Y');
    } else {
        $month = date('n', $_GET['from-date']);
        $year = date('Y', $_GET['from-date']);
    }

    $timestampsByWeek = getWeekDaysTimestamps($year, $month);
    foreach ($timestampsByWeek as $key => $week) {
        $weekStartDate = date('Y-m-d', $week[0]);
        $weekEndDate = date('Y-m-d', $week[count($week) - 1]);

        $filteredArray = array_filter($all_concepts_data, function ($subarray) use ($weekStartDate, $weekEndDate) {
            $subarrayDate = date('Y-m-d', $subarray['started']);
            return $subarrayDate >= $weekStartDate && $subarrayDate <= $weekEndDate;
        });

        if (!empty($filteredArray)) {
            $total_count = 0;
            $total_answers_count = 0;
            $total_time_spend = 0;

            foreach ($filteredArray as $keyArr => $value) {
                $total_count += $value['count'];
                $total_answers_count += $value['score'];
                $total_time_spend += $value['timespent'];
            }

            $total_time_spend = number_format($total_time_spend / 60, 1);

            $total_attempted_questions[$key] = ($total_attempted_questions[$key] ? $total_attempted_questions[$key] : 0) + $total_count;
            $total_correct_answers[$key] = ($total_correct_answers[$key] ? $total_correct_answers[$key] : 0) + $total_answers_count;
            $time_spent[$key] = ($time_spent[$key] ? $time_spent[$key] : 0) + $total_time_spend;
        } else {
            $total_attempted_questions[$key] = ($total_attempted_questions[$key] ? $total_attempted_questions[$key] : 0) + 0;
            $total_correct_answers[$key] = ($total_correct_answers[$key] ? $total_correct_answers[$key] : 0) + 0;
            $time_spent[$key] = ($time_spent[$key] ? $time_spent[$key] : 0) +  0;
        }

        $graph_labels[] = $key;
    }

    $total_attempted_questions = array_values($total_attempted_questions);
    $total_correct_answers = array_values($total_correct_answers);
    $time_spent = array_values($time_spent);
} elseif ($graph_type == 'year') {

    if (!isset($_GET['from-date'])) {
        $year = date('Y');
    } else {
        $year = date('Y', $_GET['from-date']);
    }

    $timestamps = getTimestampsForYear($year);

    foreach ($timestamps as $key => $months) {

        $monthStartDate = date('Y-m-d', $months[0]);
        $monthEndDate = date('Y-m-d', $months[count($months) - 1]);

        $filteredArray = array_filter($all_concepts_data, function ($subarray) use ($monthStartDate, $monthEndDate) {
            $subarrayDate = date('Y-m-d', $subarray['started']);
            return $subarrayDate >= $monthStartDate && $subarrayDate <= $monthEndDate;
        });

        if (!empty($filteredArray)) {
            $total_count = 0;
            $total_answers_count = 0;
            $total_time_spend = 0;

            foreach ($filteredArray as $keyArr => $value) {
                $total_count += $value['count'];
                $total_answers_count += $value['score'];
                $total_time_spend += $value['timespent'];
            }

            $total_time_spend = number_format($total_time_spend / 60, 1);

            $total_attempted_questions[$key] = ($total_attempted_questions[$key] ? $total_attempted_questions[$key] : 0) + $total_count;
            $total_correct_answers[$key] = ($total_correct_answers[$key] ? $total_correct_answers[$key] : 0) + $total_answers_count;
            $time_spent[$key] = ($time_spent[$key] ? $time_spent[$key] : 0) + $total_time_spend;
        } else {
            $total_attempted_questions[$key] = ($total_attempted_questions[$key] ? $total_attempted_questions[$key] : 0) + 0;
            $total_correct_answers[$key] = ($total_correct_answers[$key] ? $total_correct_answers[$key] : 0) + 0;
            $time_spent[$key] = ($time_spent[$key] ? $time_spent[$key] : 0) +  0;
        }
        $graph_labels[] = $key;
    }

    $total_attempted_questions = array_values($total_attempted_questions);
    $total_correct_answers = array_values($total_correct_answers);
    $time_spent = array_values($time_spent);
}

if ($graph_type == 'week') {
    $quotedData = array_map(function ($value) {
        return '"' . strtoupper(date('M', strtotime($value))) . ' ' . date('d', strtotime($value)) . '"';
    }, $graph_labels);
} elseif ($graph_type == 'month') {
    $quotedData = array_map(function ($value) {
        // $value is like 'WK 1', 'WK 2', ...
        return '"' . $value . '"';
    }, $graph_labels);
} elseif ($graph_type == 'year') {
    $quotedData = array_map(function ($value) {
        // $value is like 'Jan', 'Feb', ...
        return '"' . $value . '"';
    }, $graph_labels);
} else {
    $quotedData = array_map(function ($value) {
        return '"' . $value . '"';
    }, $graph_labels);
}
?>
<div id="dashboard" class="tabcontent">
    <div class="content_page">
        <div class="classroom_heading">
            <h2><?php echo $educator_class_data->name; ?></h2>
            <h6><?php echo count($studentKeysArray); ?> Students</h6>

            <div class="custom-mutiple-class-with-headiing cus-dashboard">
                <div class="multiple_classroom_data">
                    <select id="get_multi_class_id" data-page-type="dashboard">
                        <option selected="" disabled="">Change Classroom</option>
                        <?php
                        foreach ($educator_class_ids as $educator_class_info) {
                            $single_class_data = get_term($educator_class_info);
                        ?>
                            <option <?php echo ($educator_class_id == $single_class_data->term_id) ? 'selected' : ''; ?> value='<?php echo $single_class_data->term_id; ?>'><?php echo $single_class_data->name; ?></option>
                        <?php  }
                        ?>

                    </select>
                </div>
            </div>
        </div>
        <div class="center_content row">
            <div class="center_main col-md-8 col-sm-12">
                <div class="sub_content row">
                    <div class="col-sm-7 col-xs-12 mt-4 max-8">
                        <div class="question_of_the_day">
                            <div class="question_content">
                                <h5>Question of the Day Test</h5>
                                <?php
                                $current_id = get_current_user_id();

                                $currentQuesDayDate_clsid = 'currentQuesDayDate_' . $educator_class_id;
                                $currentQuesDay_clsid = 'currentQuesDay_' . $educator_class_id;

                                $lastquesDay = get_user_meta($current_id, $currentQuesDayDate_clsid, true);
                                $lastquesDayDate = get_user_meta($current_id, $currentQuesDay_clsid, true);

                                if ($lastquesDay && $lastquesDayDate) {
                                    $date = date("Y-m-d", (int)$lastquesDay);
                                    $currentDate = date("Y-m-d");

                                    $question_sent = 0;

                                    if ($date !== $currentDate) {
                                        $question_sent = 0;
                                        $assignPrev = 1;
                                    } else {
                                        $question_sent = 1;
                                        $assignPrev = 0;
                                    }

                                    $get_ques_day_result = $wpdb->get_results(
                                        $wpdb->prepare(
                                            "SELECT question_title, question_answer, assigned_date 
                                        FROM {$wpdb->prefix}question_of_day_history 
                                        WHERE content_id = %d AND class_id = %d",
                                            $lastquesDayDate,
                                            $educator_class_id
                                        )
                                    );



                                    // 🔥 FIX: filter today's record
                                    $today_question = '';
                                    $today_answer = '';

                                    if (!empty($get_ques_day_result)) {
                                        foreach ($get_ques_day_result as $row) {

                                            $assignedDate = date("Y-m-d", strtotime($row->assigned_date));

                                            if ($assignedDate === $currentDate) {
                                                $today_question = $row->question_title;
                                                $today_answer = $row->question_answer;
                                                break;
                                            }
                                        }
                                    }

                                    $get_answer = $wpdb->get_var(
                                        $wpdb->prepare(
                                            "SELECT question_answer 
                                        FROM {$wpdb->prefix}question_of_day_history 
                                        WHERE content_id = %d AND class_id = %d",
                                            $lastquesDayDate,
                                            $educator_class_id
                                        )
                                    );
                                } ?>

                                <div class="questionDay" id="questionDay" data-assignprev="<?php echo isset($assignPrev) ? $assignPrev : ''; ?>" data-quesdate="<?php echo $lastquesDayDate; ?>" data-quesid="<?php echo $lastquesDay; ?>" data-classid="<?php echo $educator_class_id; ?>">
                                    <?php

                                    if (!empty($today_question) && $date == $currentDate) {

                                        echo '<span class="queston_day_title_block">
                                        Question: ' . preg_replace('/\*+$/', '', $today_question) . ' <br>
                                        Answer: ' . $today_answer . '
                                    </span>';
                                    } else {
                                        echo '<span class="queston_day_title_block">No Question Found!</span>';
                                    }
                                    ?>
                                </div>
                                <div class="edit_options">
                                    <div class="left">
                                        <a href="javascript:void(0)" class="open_single_class_modal" data-toggle="modal" data-target="edit_question_days">
                                            Select Question
                                        </a>
                                    </div>
                                    <div class="right" style="display:none;">
                                        <label>Send to </label>
                                        <select class="send_to_select">
                                            <option selected>All Students</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="responses_btn"><button onclick="location='<?php echo CURRENT_URL . '?tab=question_of_the_day'; ?>'">VIEW ALL RESPONSES</button></div>
                            </div>
                            <div class="send_question">
                                <?php $question_sent = isset($question_sent) ? $question_sent : 0; ?>
                                <div id="ques_of_day__inner-main" class="<?php echo $question_sent ? 'send_educator_quesDay_sent' : null; ?> send_question_inner">
                                    <button id="send_question_day_all" class="send_question_btn <?php if ($question_sent == 0) {
                                                                                                    echo "send_educator_quesDay";
                                                                                                } else {
                                                                                                    echo 'send_educator_quesDay_sent';
                                                                                                } ?>" <?php if (isset($question_sent) && $question_sent == 1) {
                                                                                                            echo "data-bs-toggle='modal' data-bs-target='#send-now-error-pop-up'";
                                                                                                        } ?>> <?php if ($question_sent == 0) {
                                                                                                                    echo 'SEND NOW';
                                                                                                                } else {
                                                                                                                    echo 'QUESTION SENT';
                                                                                                                } ?></button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-5 col-sx-12 mt-4 max-4">
                        <div class="assessments">
                            <h4>My Teaching Plan</h4>
                            <div class="content">
                                <div class="view_initial"> <label>View Assessments</label>
                                    <a href="<?php echo CURRENT_URL; ?>?tab=my_teaching_plan&subtab=assessments">
                                        <span class="fa fa-angle-right right_arrow"></span>
                                    </a>
                                </div>
                                <div class="view_all">
                                    <label>View Courses</label>
                                    <a href="<?php echo CURRENT_URL; ?>?tab=my_teaching_plan&subtab=courses">
                                        <span class="fa fa-angle-right right_arrow"></span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="students_activity_graph students_activity_uniq">
                    <div class="graph_left">
                        <div class="time-spend">
                            <p>Average<br>Student Time<br>Spent on Lessons</p>
                        </div>
                        <div>
                            <label>Today</label>
                            <h4 class="activity-total-today"><?php echo ($whole_todays_average == 0) ? '0 seconds' : $whole_todays_average; ?></h4>
                        </div>
                        <div>
                            <label>This Week</label>
                            <h4 class="activity-total-week"><?php echo $whole_week_time; ?></h4>
                        </div>


                    </div>
                    <div class="custom_chart">
                        <div class="chart_top edu-d">
                            <div class="chart_top_left">
                                <h6>Students Activity</h6>
                                <label>See All</label>
                            </div>
                            <div class="chart_top_weeks-rit">
                                <div class="chart_top_weeks">
                                    <button <?php if (!isset($_GET['graph-type']) || $_GET['graph-type'] == 'week') {
                                                echo "style='background-color: #9abfde4d; color:var(--blue); font-weight:600;'";
                                                $active = 'graph_active';
                                            } ?> class="chart_top_only_week <?php echo $active; ?>" onclick="window.location.href='<?php echo CURRENT_URL . '?tab=home&graph-type=week'; ?>'">WEEK</button>
                                    <button <?php if (isset($_GET['graph-type']) && $_GET['graph-type'] == 'month') {
                                                echo "style='background-color: #9abfde4d; color:var(--blue); font-weight:600;'";
                                                $active = 'graph_active';
                                            } ?> class="chart_top_month <?php echo $active; ?>" onclick="window.location.href='<?php echo CURRENT_URL . '?tab=home&graph-type=month'; ?>'">MONTH</button>
                                    <button <?php if (isset($_GET['graph-type']) && $_GET['graph-type'] == 'year') {
                                                echo "style='background-color: #9abfde4d; color:var(--blue); font-weight:600;'";
                                                $active = 'graph_active';
                                            } ?> class="chart_top_year <?php echo $active; ?>" onclick="window.location.href='<?php echo CURRENT_URL . '?tab=home&graph-type=year'; ?>'">YEAR</button>
                                </div>
                                <div class="chart_top_parent">
                                    <div class="chart_top_right select_chart_date_range">
                                        <input type="text" placeholder="From" name="start_activity_date" id="start_activity_date" autocomplete="off" value="<?php echo $selected_from_date; ?>" />
                                        <input type="hidden" id="start_activity_date_unixtimestamp" value="" />
                                    </div>
                                    <?php
                                    if (!isset($_GET['graph-type']) || $_GET['graph-type'] == 'week') { ?>
                                        <div class="chart_top_right select_chart_date_range">
                                            <input type="text" placeholder="To" name="end_activity_date" id="end_activity_date" autocomplete="off" value="<?php echo $selected_to_date; ?>" />
                                            <input type="hidden" id="end_activity_date_unixtimestamp" value="" />
                                        </div>
                                    <?php
                                    } ?>
                                </div>
                            </div>
                        </div>
                        <div class="educator_dashboard_chart_box">
                            <?php
                            if (array_sum($total_attempted_questions) || array_sum($total_correct_answers) || array_sum($time_spent)) { ?>
                                <div class="educator_dashboard_chart_box_btns">
                                    <div class="educator_dashboard_chart_box_btns_inner">
                                        <div class="educator_dashboard_chart_box_colored"></div>
                                        <span>Attempted Questions</span>
                                    </div>
                                    <div class="educator_dashboard_chart_box_btns_inner">
                                        <div class="educator_dashboard_chart_box_colored educator_dashboard_chart_box_colored_blue"></div>
                                        <span>Total Correct Answers</span>
                                    </div>
                                    <div class="educator_dashboard_chart_box_btns_inner">
                                        <div class="educator_dashboard_chart_box_colored educator_dashboard_chart_box_colored_yellow"></div>
                                        <span>Minutes Spent</span>
                                    </div>
                                </div>
                                <div class="line-chart">
                                    <div class="aspect-ratio">
                                        <canvas id="educator_dashboard_detailed_chart"></canvas>
                                    </div>
                                </div>
                            <?php
                            } else { ?>
                                <div class="progress_report_assessment_err">
                                    <div class="progress_report_assessment_err_inner">
                                        <p>Waiting for Student Submissions</p>
                                        <div>Once students submit lessons, results will populate here for you to review.</div>
                                    </div>
                                </div>
                            <?php
                            } ?>
                        </div>

                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-12 mt-4">
                <div class="right_students_sidebar">
                    <div class="students_sidebar_top">
                        <h4>My Students</h4>
                        <div class="see_all">
                            <label>
                                <span class="tablinks see_all_students" onclick="location='<?php echo CURRENT_URL; ?>?tab=students'"> <span class="plus_icon fa fa-plus"></span> See All</span></label>
                        </div>
                    </div>
                    <div class="dashboard_students">
                        <?php
                        if (!empty($studentKeysArray)):
                            foreach ($studentKeysArray as $key => $single) {
                                $user = new WP_user($single);
                        ?>
                                <div class="dashboard_single_student">
                                    <?php
                                    $student_profile_img = get_user_meta($single, 'student_profile_img', true);
                                    if ($student_profile_img) { ?>
                                        <img class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . $student_profile_img; ?>' onclick="location='<?php echo CURRENT_URL; ?>?tab=students&student_id=<?php echo $single; ?>'">
                                    <?php
                                    } else { ?>
                                        <img class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH; ?>assets/studentIcons/<? getIcon(); ?>' onclick="location='<?php echo CURRENT_URL; ?>?tab=students&student_id=<?php echo $single; ?>'">
                                    <?php
                                    } ?>
                                    <div class="student_name"><?php echo $user->display_name; ?></div>
                                </div>
                            <?php }
                        else: ?>
                            <div class="no-student-error">No Students found! Click <a href="#" onclick="location='<?php echo CURRENT_URL . '?tab=students'; ?>'">here</a> to add your first student.</div>
                        <?php
                        endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <!-- MODAL QUESTION OF THE DAY -- EDIT QUESTION START -->
        <?php
        $get_current_month = date('F');

        $query = $wpdb->prepare(
            "SELECT DISTINCT a.content_id
            FROM {$wpdb->prefix}custom_h5p_questions_metadata a
            JOIN {$wpdb->prefix}custom_h5p_questions_metadata b ON a.content_id = b.content_id
            JOIN {$wpdb->prefix}h5p_contents_tags hct ON hct.content_id = a.content_id
            JOIN {$wpdb->prefix}h5p_tags ht ON ht.id = hct.tag_id
            WHERE (a.meta_key = 'assessment_type' AND a.meta_value = 'ques-of-day')
            AND (b.meta_key = 'grade' AND b.meta_value = %s)
            AND ht.name = %s",
            $educator_grade,
            $get_current_month
        );

        $class_based_query = $wpdb->prepare(
            "SELECT DISTINCT hc.id, hc.name
            FROM {$wpdb->prefix}custom_h5p_categories hc
            JOIN {$wpdb->prefix}h5p_contents_categories hcc ON hc.id = hcc.category_id
            JOIN {$wpdb->prefix}custom_h5p_questions_metadata a ON hcc.content_id = a.content_id
            JOIN {$wpdb->prefix}custom_h5p_questions_metadata b ON a.content_id = b.content_id
            WHERE (a.meta_key = 'assessment_type' AND a.meta_value = 'ques-of-day')
            AND (b.meta_key = 'grade' AND b.meta_value = %s)
            ORDER BY hc.name ASC",
            $educator_grade
        );

        $get_class_all_concepts = $wpdb->get_results($class_based_query);

        $get_all_content_ids = $wpdb->get_results($query);

        $content_ids = array();

        foreach ($get_all_content_ids as $result) {
            $content_ids[] = $result->content_id;
        }

        if (!empty($get_all_content_ids)):
            $content_ids_list = implode(',', $content_ids);
            $getallQuestions = $wpdb->get_results(
                "SELECT id, title FROM {$wpdb->prefix}h5p_contents WHERE id IN ($content_ids_list)"
            );
        endif; ?>

        <div class="modal fade edit_question_days" id="edit_question_days" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title"><strong>Select Question </strong></h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="create_classroom">
                            <div class="create_classroom_form" method="post">
                                <div class="classroom_data classroom_data_edu">
                                    <label>Select Concept</label>


                                    <div class="dropdown">
                                        <button class="dropdown-toggle custom-concept-wrapping" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            Select Concept
                                        </button>
                                        <ul class="dropdown-menu" id="showconcept_qotd">
                                            <?php
                                            if (empty($get_class_all_concepts)) { ?>
                                                <li>No questions found!</li>
                                            <?php } else { ?>
                                                <?php

                                                foreach ($get_class_all_concepts as $key => $single_content) { ?>
                                                    <li class='dropdown-item conpect-data' data-attribute-concept='<?php echo $single_content->id; ?>'><?php echo $single_content->name; ?></li>
                                            <?php }
                                            } ?>
                                        </ul>
                                    </div>

                                    <label class="w-100 mt-3">Select Question</label>

                                    <div class="dropdown">
                                        <button class="dropdown-toggle custom-wrapping-ques" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            Questions Populate Here
                                        </button>
                                        <ul class="dropdown-menu" id="show_questionday">
                                        </ul>

                                    </div>

                                </div>

                                <?php
                                if (empty($get_class_all_concepts)) { ?>
                                    <p>Question of the day not found.</p>
                                <?php } else { ?>

                                    <input type="hidden" id="selected_quesDay" value="">
                                    <button class="educator_quesDay" id="educator_quesDay">Submit</button>
                                <?php
                                } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- MODAL QUESTION OF THE DAY -- EDIT QUESTION END-->

        <!-- MODAL SEND NOW QUESTION OF THE DAY ERROR POPUP-->
        <div class="modal fade" id="send-now-error-pop-up" tabindex="-1" aria-labelledby="send-now-error-pop-upLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        Question of the Day already assigned.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const url = new URL(window.location.href);
    const params = new URLSearchParams(url.search);
    const graph_type = params.get('graph-type');

    var global_from_date = <?php echo ($from_date * 1000) + 1; ?>;
    var global_to_date = <?php echo ($to_date * 1000) + 1; ?>;

    const common_object = {
        timepicker: false,
        format: "m-d-Y",
        scrollMonth: false,
        scrollTime: false,
        scrollInput: false,
        maxDate: 0,
        defaultDate: new Date(global_from_date),
        onSelectDate: function(ct, $i) {
            var selected_date = new Date(ct);
            var get_time = Math.floor(selected_date.getTime() / 1000);
            jQuery('input[id="start_activity_date_unixtimestamp"]').val(get_time);
            var end_activity_date_unixtimestamp = jQuery('input[id="end_activity_date_unixtimestamp"]').val();
            if (end_activity_date_unixtimestamp) {
                jQuery('.loader_div').show();
                window.location.href = window.location.origin + window.location.pathname + '?tab=home&graph-type=week&from-date=' + start_activity_date_unixtimestamp + '&to-date=' + get_time;
            }
        },
        onGenerate: function(ct) {
            // Hide Saturdays (day = 6) and Sundays (day = 0)
            jQuery(this).find('.xdsoft_date.xdsoft_weekend:visible').css('display', 'none');
            jQuery(this).find('.xdsoft_calendar thead th:nth-child(1), .xdsoft_calendar thead th:nth-child(7)').css('display', 'none');
        },
        beforeShowDay: function(date) {
            var day = date.getDay();
            // Disable Saturdays (day = 6) and Sundays (day = 0)
            return [(day != 0 && day != 6)];
        }
    };

    if (graph_type === 'month' || graph_type === 'year') {

        const new_common_object = {
            ...common_object
        };

        // console.log('new_common_object', new_common_object);

        new_common_object.onSelectDate = '';
        new_common_object.beforeShowDay = function(date) {
            return [false, ''];
        };
        new_common_object.format = graph_type === 'month' ? 'M Y' : 'Y';
        new_common_object[graph_type === 'month' ? 'onChangeMonth' : 'onChangeYear'] = function(ct, $input) {
            const selected_date = new Date(ct);
            const get_time_unixtimestamp = Math.floor(selected_date.getTime() / 1000);
            const options = {
                year: 'numeric'
            };

            graph_type === 'month' ? options.month = 'short' : '';

            const formattedDate = selected_date.toLocaleDateString('en-US', options);
            jQuery('input[id="start_activity_date"]').val(formattedDate);
            jQuery('#start_activity_date').datetimepicker('hide');
            jQuery('.loader_div').show();
            window.location.href = window.location.origin + window.location.pathname + '?tab=home&graph-type=' + graph_type + '&from-date=' + get_time_unixtimestamp;
        };
        jQuery(`#start_activity_date`).datetimepicker(new_common_object);

    } else {
        jQuery(`#start_activity_date`).datetimepicker(common_object);
    }

    const end_common_object = {
        ...common_object
    };
    end_common_object.defaultDate = new Date(global_to_date);
    end_common_object.onSelectDate = function(ct, $i) {
        var selected_date = new Date(ct);
        var get_time = Math.floor(selected_date.getTime() / 1000);
        jQuery('input[id="end_activity_date_unixtimestamp"]').val(get_time);
        var start_activity_date_unixtimestamp = jQuery('input[id="start_activity_date_unixtimestamp"]').val();
        if (start_activity_date_unixtimestamp) {
            jQuery('.loader_div').show();
            window.location.href = window.location.origin + window.location.pathname + '?tab=home&graph-type=week&from-date=' + start_activity_date_unixtimestamp + '&to-date=' + get_time;
        }
    }
    jQuery(`#end_activity_date`).datetimepicker(end_common_object);

    const ctx = document.getElementById('educator_dashboard_detailed_chart');
    if (ctx) {
        const data = {
            labels: [<?php echo implode(',', $quotedData); ?>],
            datasets: [{
                    type: "line",
                    data: [<?php echo implode(',', $time_spent); ?>],
                    backgroundColor: "#FBCD0F",
                    fill: false,
                    borderColor: '#FBCD0F',
                    order: 0,
                    tension: 0
                },
                {
                    type: "bar",
                    data: [<?php echo implode(',', $total_attempted_questions); ?>],
                    backgroundColor: 'rgb(154, 191, 222)',
                    order: 1,
                    borderRadius: 10,
                    borderSkipped: false,
                },
                {
                    type: "bar",
                    data: [<?php echo implode(',', $total_correct_answers); ?>],
                    backgroundColor: 'rgb(68, 98, 172)',
                    order: 2,
                    borderRadius: 10,
                    borderSkipped: false,
                }
            ]
        };

        const config = {
            type: 'bar',
            data: data,
            options: {
                barPercentage: 0.6,
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        min: 0,
                        max: 7
                    },
                    y: {
                        beginAtZero: true,
                        min: 0,
                        ticks: {
                            stepSize: 5,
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

        var myChart = new Chart(ctx, config);

        myChart.canvas.addEventListener('wheel', (e) => {
            e.preventDefault();
            scroller(e, myChart);
        })
    }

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


    /** ON CHANGE THE CONCEPT **/
    jQuery(".conpect-data").on('click', function() {
        jQuery('.loader_div').show();
        var conceptitemId = jQuery(this).attr('data-attribute-concept');
        var selectedcat = conceptitemId;
        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "populate_educator_QOTD",
                "selectedCat": selectedcat,
                "educatorGrade": '<?php echo $educator_grade; ?>',
            },
            success: function(response) {
                response = JSON.parse(response);
                console.log('response.data', response.data);
                if (response.status == 'success') {
                    if (response.data) {
                        // Populate the dropdown with the returned list
                        jQuery('#show_questionday').html(response.data);
                    } else {
                        jQuery('#show_questionday').html('<li class="dropdown-item">No questions available</li>');
                    }

                } else {
                    alert('There are no questions for this concept!');

                }
                jQuery('.loader_div').hide();
            }
        });
    });
    // Handle the selection of an item from the dropdown
    jQuery('#show_questionday').on('click', 'li', function() {
        // Get the text of the selected item
        var selectedText = jQuery(this).text();
        var itemId = jQuery(this).attr('data-attribute');
        // Set the button's text to the selected item's text
        jQuery('.custom-wrapping-ques').text(selectedText);
        jQuery('#selected_quesDay').val(itemId);

        // Optionally, close the dropdown after selection
        jQuery('#show_questionday').removeClass('show');
    });

    // Handle the selection of an item from the dropdown
    jQuery('#showconcept_qotd').on('click', 'li', function() {
        // Get the text of the selected item
        var selectedconceptText = jQuery(this).text();
        // Set the button's text to the selected item's text
        jQuery('.custom-concept-wrapping').text(selectedconceptText);


        // Optionally, close the dropdown after selection
        jQuery('#showconcept_qotd').removeClass('show');
    });
</script>