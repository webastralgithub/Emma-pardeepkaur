<?php
$current_user_id = get_current_user_id();
$get_user_top_menu_items = new WP_user($current_user_id);
$user_roles_top_menu_items = $get_user_top_menu_items->roles; 
?>


<div class="custom_header_bar_main">
    <div class="custom_header_bar custom_header_bar_header <?php if(in_array("student", $user_roles_top_menu_items)){ echo "custom_header_student_bar_header";} ?>">
        <div class="custom_header_bar_img custom_header_bar_img_header">
          

<button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar2" aria-controls="offcanvasNavbar2" aria-label="Toggle navigation">
        <i class="fa fa-navicon"></i>
      </button>


            <a href="<?php echo site_url();?>">
                <img alt src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/img/mathandmovement-front-dashboard.svg';?>" class="image_attachment image_attachment_custom">
            </a> 



        </div>
        <div class="custom_header_bar_links custom_header_bar_top_links <?php if(in_array("student", $user_roles_top_menu_items)){ echo "custom_header_student_dashboard_top_links";} ?>">
            <div class="top_menus_links">
                <ul class="links">
                    <?php
                    if(in_array("student", $user_roles_top_menu_items)){ ?>
                        <li><span class="tablinks home  <?php if(!isset($_GET['tab']) || $_GET['tab'] == 'home'){ echo 'active'; }?>" onclick="handleChangeTab('home')"><span>Home</span></span></li>
                        <li><span class="tablinks daily_affirmation <?php if(isset($_GET['tab']) && $_GET['tab'] == 'movement-break'){ echo 'active'; }?>" onclick="handleChangeTab('movement-break')"><span>Movement Break</span></span></li>
                        <li><span class="tablinks help <?php if(isset($_GET['tab']) && $_GET['tab'] == 'student_help'){ echo 'active'; }?>" onclick="handleChangeTab('student_help')"><span>Help</span></span></li>
                    <?php }
            
                    if(in_array("educator", $user_roles_top_menu_items)){ ?>
                        <li><span class="tablinks find_courses <?php if(isset($_GET['tab']) && $_GET['tab'] == 'find-courses'){ echo 'active'; }?>" onclick="handleChangeTab('find-courses')"><span>Find Courses</span></span></li>
                        <li><span class="tablinks online_training <?php if(isset($_GET['tab']) && $_GET['tab'] == 'traning'){ echo 'active'; }?>" onclick="handleChangeTab('traning')"><span>Online Training</span></span></li>
                        <li><span class="tablinks resources <?php if(isset($_GET['tab']) && $_GET['tab'] == 'resources'){ echo 'active'; }?>" onclick="handleChangeTab('resources')"><span>Resources</span></span></li>
                    <?php } ?>
                </ul>
            </div>
        </div>
        <div class="custom_header_bar_srch_n_prof <?php if(in_array("student", $user_roles_top_menu_items)){ echo "custom_header_student_dashboard";} ?>">
            <div class='custom_header_search_And_profile'>
                <?php if(in_array("educator", $user_roles_top_menu_items)): ?>
                   <!--  <div class='search_head'>
                        <input type='text' name='custom_search_input' class='custom_search_input form-control' placeholder='SEARCH'>
                        <button class='custom_top_search'><i class='custom fa fa-search'></i></button>
                    </div> -->
                <?php 
                endif;?>

                <a href="<?php if(in_array("educator", $user_roles_top_menu_items)){ echo CURRENT_URL.'/?tab=account'; }else{ echo '#' ;}?>">
                    <div class='user_profile_icon'>
                    <?php
                        if(in_array("educator", $user_roles_top_menu_items)){
                            $profile_image = get_user_meta(get_current_user_id(), 'educator_class_profile_icon', true);
                            if ($profile_image) {
                                $profile_image_url =  MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . $profile_image; 
                                echo '<img id="educator-profile-image" class="user_profile" src="' . $profile_image_url . '">';
                            }else{
                                    echo '<img id="educator-profile-image" class="user_profile" src="' . MATHANDMOVEMENT_DIR_PATH . 'assets/default-icon/default-profile-educator.png">';
                            }
                            
                        }else{
                            $student_profile_img = get_user_meta(get_current_user_id(),'student_profile_img',true);
                            if($student_profile_img){ ?>
                                <img id="student-profile-image" class='user_profile' src="<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.$student_profile_img; ?>">
                            <?php 
                            }else{ ?>
                                <img id="student-profile-image" class='user_profile' src="<?php echo MATHANDMOVEMENT_LEARNMASTER_PATH.'assets/default-icon/default-profile-student.png'; ?>">
                            <?php 
                            }
                        }
                    ?>
                    </div>
                </a>
                
                <?php 
           
                if (isset($user_roles_top_menu_items) && is_array($user_roles_top_menu_items)) { 
                    if (in_array("student", $user_roles_top_menu_items)) {
                            $all_notifications = get_all_notifications('educator', 'student');

                            
                    } else {
                        $all_notifications = get_all_notifications(['student', 'admin'], 'educator');
                    } 
                } 
                $notification_ids = [];
                if (!empty($all_notifications)) {
                    foreach ($all_notifications as $notif) {
                        $notification_ids[] = $notif->id; 
                    }
                }
                ?>
                <div id="dashboard_bell_tooltip_btn"  class="bell-icon <?php echo !empty($all_notifications) ? 'has_notifications' : '';?>">
				<svg xmlns="http://www.w3.org/2000/svg" width="24" height="29.25" viewBox="0 0 24 29.25">
  <path id="Icon_material-notifications-none" data-name="Icon material-notifications-none" d="M18,33a3.009,3.009,0,0,0,3-3H15A3.009,3.009,0,0,0,18,33Zm9-9V16.5c0-4.6-2.445-8.46-6.75-9.48V6a2.25,2.25,0,0,0-4.5,0V7.02C11.46,8.04,9,11.88,9,16.5V24L6,27v1.5H30V27Zm-3,1.5H12v-9c0-3.72,2.265-6.75,6-6.75s6,3.03,6,6.75Z" transform="translate(-6 -3.75)" fill="rgba(46,71,101,0.8)"/>
</svg>
                   
                    <div id="dashboard_bell_tooltip" class="user_profile_absolute">
                        <div class="user_notification">
                            <p>Notifications</p>
                            
                            <a href="#" id="clear_all_notification"  class="stu-edu-clearall-notification">Clear All </a>
                        </div>
                        <?php

                            $default_profile_url = MATHANDMOVEMENT_DIR_PATH.'assets/img/notification-logo.png';

                            
                            if (!empty($all_notifications)):

                                usort($all_notifications, function($a, $b) {                                    
                                    $date_a = strtotime($a->created_at);
                                    $date_b = strtotime($b->created_at);
                            
                                    return $date_b - $date_a; 
                                });
                                // Handle Notifications First
                                foreach ($all_notifications as $notification) :

                                    if($notification->notification_type == 'mat-pre-post'):

                                        $content_id = $notification->notification_content_id; 
                                        $meta_key = 'course_id';
                                        $table_name = $wpdb->prefix . 'custom_h5p_questions_metadata';
                                        $meta_value = $wpdb->get_var( $wpdb->prepare(
                                            "SELECT meta_value FROM $table_name WHERE meta_key = %s AND content_id = %d",
                                            $meta_key, $content_id
                                        ) );
                                        $notification->course_id = $meta_value;

                                    endif;
                                    // Retrieve sender's user information
                                    $sender_user_id = $notification->sender_id;
                                  
                                    $user_meta_data = get_userdata($sender_user_id);
                                    if ($user_meta_data) {
                                        $user_meta_data_roles = $user_meta_data->roles;
                                         
                                       if (in_array('student', $user_meta_data_roles)) {
                                            $student_profile_img = get_user_meta($sender_user_id, 'student_profile_img', true);
                                            $profile_url = $student_profile_img ? MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . $student_profile_img : $default_profile_url;
                                           
                                            if($notification->notification_type == 'new_message'):
                                                $notification->receiver = 'educator';
                                            endif;

                                        } elseif (in_array('educator', $user_meta_data_roles)) {
                                 
                                            $educator_profile_image_url = get_user_meta($sender_user_id, 'educator_class_profile_icon', true);
                                            $profile_url =  MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . $educator_profile_image_url; 
                                            
                                            if($notification->notification_type == 'new_message'):
                                                $notification->receiver = 'student';
                                            endif;

                                            if($notification->notification_type == 'new_material_added_by_admin'):
                                                $notification->receiver = 'educator';
                                            endif;

                                            if($notification->notification_type == 'assement_assign'):
                                                $educator_last_selected_class_id = get_user_meta($sender_user_id, 'last_selected_class_id', true);
                                                $student_courses_str_check = get_multiples_classes_teaching_plan_courses($sender_user_id, $educator_last_selected_class_id);
                                               
                                                $student_courses = explode(',',$student_courses_str_check);

                                                if(isset($_GET['curr-course'])){
                                                    $selected_student_course = $_GET['curr-course'];
                                                }else{
                                                    $selected_student_course = $student_courses[0];
                                                }

                                                $student_class = get_user_meta(get_current_user_id(), 'classrooms', true);
                                                $student_class_data = get_term($student_class);

                                                $sub_terms = get_term_children($student_class_data->term_id,$student_class_data->taxonomy);
                                                $student_grade = strtolower(get_term( $sub_terms[0], $student_class_data->taxonomy)->name);

                                                $course_beg_mid_end_content_ids = single_student_get_content_ids_by_assessment('beg-mid-end','',$student_grade);

                                                $first_content_id = $course_beg_mid_end_content_ids[0];

                                                $notification->notification_content_id = $first_content_id;
                                                $notification->course_id = $selected_student_course;


                                                if ($notification->notification_result_type == 'Beginning') {
                                                    $notification->notification_result_type = 'beg_year';
                                                    $profile_url = MATHANDMOVEMENT_DIR_PATH.'/assets/img/magnifying-glass.png';
                                                } elseif ($notification->notification_result_type == 'End') {
                                                    $notification->notification_result_type = 'end_year';
                                                    $profile_url = MATHANDMOVEMENT_DIR_PATH.'/assets/img/magnifying-glass.png';
                                                } elseif ($notification->notification_result_type == 'Middle') {
                                                    $notification->notification_result_type = 'mid_year';
                                                    $profile_url = MATHANDMOVEMENT_DIR_PATH.'/assets/img/magnifying-glass.png';
                                                }

                                            endif;

                                        } else {
                                            $profile_url = $default_profile_url;
                                        }
                                   
                                        if (strpos($notification->message, "left feedback") !== false) {
                                            $profile_url = MATHANDMOVEMENT_DIR_PATH.'/assets/img/hypen-mark.png';
                                        } 
                                        if (strpos($notification->message, "Question of the Day has been assigned") !== false) {
                                            $profile_url = MATHANDMOVEMENT_DIR_PATH.'/assets/img/question-mark.png';
                                        } 

                                        if (strpos($notification->message, "New movement has been added") !== false) {
                                            $profile_url = MATHANDMOVEMENT_DIR_PATH.'/assets/img/movement-videos.png';
                                        } 
                     
                                        // Output Notification HTML
                                        ?>
                                        <div class="main-custom-parent-noti">
                                        <div class="user_profile_absolute_info" data-id="<?php echo esc_attr($notification->id); ?>" onclick="handleClicknotifications(<?php echo htmlspecialchars(json_encode($notification), ENT_QUOTES, 'UTF-8'); ?>)">
                                            <div class="user_profile_notification_img">
                                                <img src="<?php echo esc_url($profile_url); ?>" alt="">
                                            </div>
                                            <div class="user_profile_notification_text">
                                                <p><?php echo esc_html($notification->message); ?></p>
                                                <span><?php echo date('M j, Y', strtotime($notification->created_at)); ?></span>
                                            </div>
                                        </div>
                                        <div class="testing-user-profile" id="<?php echo esc_attr($notification->id); ?>">
                                           <i class="fa-solid fa-circle-xmark fa-xs remove-notification" style="color: #ef6771; cursor:pointer;"></i> 
                                        </div>
                                        </div> 
                                        <?php
                                    }
                                endforeach;
                            else:
                                echo '<div class="user_profile_absolute_info">
                                        <div class="user_profile_notification_text">
                                            <p>No notifications or feedback found!</p>
                                        </div>
                                    </div>';
                            endif;
                        ?>

                    </div>
                </div>

                <div id="dashboard_threeDot_tooltip_btn" class="three_menu_dots">
                    <i style="cursor:pointer;" class="fa fa-ellipsis-h" aria-hidden="true"></i>
                    <ul class="menu_list" id="dashboard_threeDot_tooltip">
                        <?php 
                        if(in_array("educator", $user_roles_top_menu_items)){ 
                            echo '<li><a href="'.CURRENT_URL.'/?tab=my_account" >Account Settings</a></li>';
                        } ?>
                        <li><a href="<?php echo wp_logout_url( CURRENT_URL ); ?>">Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    var mathandmovementAjaxScript = '<?php echo site_url();?>'+'/wp-admin/admin-ajax.php';
   
    function handleClicknotifications(record) {
        jQuery('.loader_div').show();
        const siteUrl = '<?php echo site_url(); ?>';
        const urlParams = new URLSearchParams();
        urlParams.set('tab', 'feedback');

        switch (record.notification_type) {
            case 'assessment':
                urlParams.set('assessment-result-type', record.notification_result_type);
                urlParams.set('selected_content_id', record.notification_content_id);
                urlParams.set('curr-class', record.class_id); 
                break;
            case 'course':
                urlParams.set('result-type', 'course');
                urlParams.set('curr-quiz', record.quiz_post_id);
                urlParams.set('curr-question', record.question_post_id);
                urlParams.set('curr-course-type', record.course_id);
                urlParams.set('curr-class', record.class_id);
                break;
            case 'mat-pre-post':
                urlParams.set('result-type', 'mat-pre-post');
                urlParams.set('curr-course-type', record.course_id);
                urlParams.set('assessment-result-type', record.notification_result_type);
                urlParams.set('selected_content_id', record.notification_content_id);  
                urlParams.set('curr-class', record.class_id); 
                break;
            case 'assement_assign':
                urlParams.set('tab', 'single-assessment-tab');
                urlParams.set('selected-assessment-type', record.notification_result_type);                
                urlParams.set('selected_content_id', record.notification_content_id);
                urlParams.set('question_number', 1);
                urlParams.set('curr-class', record.class_id);   
                urlParams.set('curr-course', record.course_id);
                break;
            case 'new_message':
                if (record.receiver === 'student') {
                    urlParams.set('tab', 'student_help');
                } else if (record.receiver === 'educator') {
                    urlParams.set('tab', 'messages');
                    urlParams.set('selected-student',record.sender_id);
                    urlParams.set('curr-class', record.class_id);   
                } else {
                    urlParams.set('tab', 'home');
                }
                break;
                case 'new_movement_assigned':
                urlParams.set('tab', 'movement-break');                
                break;

                case 'new_material_added_by_admin':
                urlParams.set('tab', 'find-courses');
                urlParams.set('curr-class', record.class_id); // <-- yeh line add karein
                break;

                case 'qotd_assign':
                urlParams.set('tab', 'home');
                urlParams.set('curr-class', record.class_id);                
                break;

                case 'new_material':
                urlParams.set('tab', 'home');         
                urlParams.set('curr-class', record.class_id); 
                urlParams.set('curr-course', record.course_id);           
                break;

                
            default:
            console.error('Unknown assessment type:', record.notification_type);
            return;
        }

        window.location.href = `${siteUrl}?${urlParams.toString()}`;
    }
</script>
<script>
jQuery(document).ready(function($) {
    $('#dashboard_bell_tooltip_btn').click(function(event) {
        event.stopPropagation();
        $('#dashboard_bell_tooltip').toggle();

        if ($('#dashboard_threeDot_tooltip').is(':visible')) {
            $('#dashboard_threeDot_tooltip').hide();
        }
    });

    $('#dashboard_threeDot_tooltip_btn').click(function(event) {
        event.stopPropagation();
        $('#dashboard_threeDot_tooltip').toggle();

        if ($('#dashboard_bell_tooltip').is(':visible')) {
            $('#dashboard_bell_tooltip').hide();
        }
    });

    $(document).click(function(event) {
        if (!$(event.target).closest('#dashboard_bell_tooltip_btn, #dashboard_bell_tooltip').length) {
            $('#dashboard_bell_tooltip').hide();
        }

        if (!$(event.target).closest('#dashboard_threeDot_tooltip_btn, #dashboard_threeDot_tooltip').length) {
            $('#dashboard_threeDot_tooltip').hide();
        }
    });

    $('#dashboard_bell_tooltip, #dashboard_threeDot_tooltip').click(function(event) {
        event.stopPropagation();
    });
});

jQuery('i.remove-notification').click(function (e){
    e.preventDefault(); 
     var getId = jQuery(this).closest('.testing-user-profile').attr('id');

    if(getId){
        jQuery('.loader_div').show();
        jQuery.ajax({
            type: "POST",
            url: mathandmovementAjaxScript,
            data: {
                action: "notification_set_seen",
                id:getId
            },
            success: function(response) {
                window.location.reload();
                
                if(!jQuery('.user_profile_absolute_info').length){
                    jQuery('#dashboard_bell_tooltip_btn').removeClass('has_notifications');
                    jQuery('#dashboard_bell_tooltip').append('<div class="user_profile_absolute_info"><div class="user_profile_notification_text"><p>No notifications or feedback found!</p></div></div>');
                }

               
            },
            complete: function() {
                jQuery('.loader_div').hide();
            }
        });
    }
});

jQuery('#clear_all_notification').click(function (e){
    e.preventDefault(); 

var notification_ids = <?php echo json_encode($notification_ids); ?>;

   if (notification_ids && notification_ids.length > 0) {
        jQuery('.loader_div').show();
        jQuery.ajax({
            type: "POST",
            url: mathandmovementAjaxScript,
            data: {
                action: "all_clear_notification",
                notification_ids: notification_ids
            },
            success: function(response) {
                if(response.success) {

                    jQuery('#dashboard_bell_tooltip_btn').removeClass('has_notifications');
                    jQuery('#dashboard_bell_tooltip').append('<div class="user_profile_absolute_info"><div class="user_profile_notification_text"><p>No notifications or feedback found!</p></div></div>');
                    jQuery('.main-custom-parent-noti').remove();

                } else {
                    alert('Error clearing notifications.');
                }

               
            },
            complete: function() {
                jQuery('.loader_div').hide();
            }
        });
    }
});

function handleChangeTab(tab) {
    const currentUrl = window.location.href;
    const url = new URL(currentUrl);
    url.searchParams.set('tab', tab);
    window.location.href = url.toString();
}
</script>