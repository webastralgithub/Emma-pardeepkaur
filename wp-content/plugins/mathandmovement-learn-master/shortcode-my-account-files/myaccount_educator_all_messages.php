<?php 
global $wpdb;
$user_query = new WP_User_Query(array(
    'meta_key' => 'session_tokens',
    'meta_compare' => 'EXISTS',
    'fields' => 'ID',
    'role' => 'student'
));
$logged_in_user_ids = $user_query->get_results();


$user_meta_table = $wpdb->prefix . "usermeta";
$educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));


$educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
if(isset($_GET['curr-classid'])){
   $educator_class_id = $_GET['curr-classid']; 
}else{
    $educator_class_id = $educator_last_selected_class_id;
}


$educator_all_students = get_all_educator_students_multiple_classes(get_current_user_id(), $educator_class_id, true);

$users_data_array = array();
foreach($educator_all_students as $key => $user){
    $users_data_array[] = get_userdata((int)$user);
    $query = "
            SELECT COUNT(*)
            FROM {$wpdb->prefix}funmath_chat
            WHERE sender_id = %d AND receiver_id = %d AND receiver_seen = %d;
        ";

        $not_seen = $wpdb->get_var(
            $wpdb->prepare($query, (int)$user, (int)get_current_user_id(), 0)
        );

        $users_data_array[count($users_data_array)-1]->data->not_seen = $not_seen;

}

if(isset($_GET['selected-student'])){
    $selected_student = $_GET['selected-student'];
}else{
    $selected_student = $users_data_array[0]->data->ID;
}

$selected_student_name = get_userdata($selected_student)->display_name;

$educator_profile_image = get_user_meta($current_user_id, 'educator_class_profile_icon', true);

$attachment_url = MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . $educator_profile_image;

if(!$attachment_url) {
    $attachment_url = MATHANDMOVEMENT_DIR_PATH.'assets/default-icon/default-profile-educator.png';
}

 ?>
<div id="messages" class="tabcontent">
    
    <div class="custom-mutiple-class-with-headiing">
        <h2>Messages</h2>
                <div class="multiple_classroom_data">
                <select id="get_multi_class_id" data-page-type="messages">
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
    <div id="frame" class="frame_message">
        <?php 
        if(!empty($users_data_array)){ ?>
        <div id="sidepanel" class="frame_message_inner">

            <div id="search" class="frame_message_search">
                <input id="search-students" type="text" placeholder="Search People" />
                <label for=""><i class="fa fa-search" aria-hidden="true"></i></label>
            </div>
            <div id="contacts" class="frame_message_contact">
                <ul class="frame_message_contact_ul">
                    <?php 
                    foreach($users_data_array as $key => $value){ 

                        ?>
                        <li onclick="location='<?php echo CURRENT_URL.'/?tab=messages&selected-student='.$value->data->ID;?>'" class="contact" <?php if($selected_student == $value->data->ID){ echo "style='border: 1px solid #8080804f;background-color: #f9fafc;'";}?>>
                            <div class="wrap frame_message_wrap">
                                <div class="frame_message_wrap_inner">
                                    <?php 
                                    if(in_array($value->data->ID,$logged_in_user_ids)){?>
                                        <span class="contact-status online"></span>
                                    <?php 
                                    } ?>
                                    <?php
                                    $student_profile_img = get_user_meta($value->data->ID,'student_profile_img',true);
                                    if($student_profile_img){ ?>
                                        <img src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.$student_profile_img; ?>' alt="profile_icon">
                                    <?php 
                                    }else{ ?>
                                        <img src='<?php echo CURRENT_URL;?>/assets/studentIcons/<?php getIcon(); ?>' alt="profile_icon">
                                    <?php 
                                    } ?>
                                </div>
                                <div class="meta frame_message_meta">
                                    <p class="name"><?php echo ucwords($value->data->display_name);?></p>
                                </div>
                                <?php
                                if($value->data->not_seen){ ?>
                                <span class="number_of_messages"><?php echo $value->data->not_seen; ?></span>
                                <?php 
                                } ?>
                            </div>
                        </li>
                    <?php 
                    } ?>
                    <?php
                    $result = $wpdb->query(
                        $wpdb->prepare(
                            "UPDATE {$wpdb->prefix}funmath_chat SET receiver_seen = 1 WHERE sender_id = %d AND receiver_id = %d;",
                            (int)$selected_student, (int)get_current_user_id()
                        )
                    ); ?>
                </ul>
            </div>
        </div>
        <?php
        }else{ ?>
            <div class="student_material_not_found" style="margin-top: 1rem;"> <i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <p>No student found! <span onclick="window.location.href='<?php echo CURRENT_URL.'?tab=students';?>'">Click here</span> to add students.</p></div>
        <?php 
        }

        $current_student_id = $selected_student;
        $educator_id = get_current_user_id();

        $chat_table = $wpdb->prefix . 'funmath_chat';

        $query = "
            SELECT *
            FROM $chat_table
            WHERE (sender_id = %d AND receiver_id = %d)
            OR (sender_id = %d AND receiver_id = %d)
            ORDER BY timestamp DESC LIMIT 5;
        ";

        $chat_history = $wpdb->get_results(
            $wpdb->prepare($query, (int)$educator_id, (int)$current_student_id, (int)$current_student_id, (int)$educator_id),
            ARRAY_A
        );  ?>

        <?php 
        if(!empty($users_data_array)){ ?>
            <div class="content frame_message_content">
                <div class="contact-profile frame_message_profile">
                    <p class="frame_message_profile_chat">Chat with <?php echo ucwords($selected_student_name);?> </p>
                </div>
                <div class="messages frame_message_right" id="educator-message-screen" >
                    <?php 
                    if(count($chat_history)>=5):
                        echo '<div class="load-more-msgs" id="load-more-msgs-block"> 
                            <span>
                                <i class="fa fa-refresh" aria-hidden="true"></i> Fetch older messages
                            </span>
                        </div>';
                    endif; ?>
                    <div class="chats_of_students">
                        <?php
                        for($i=count($chat_history)-1;$i>=0;$i--) {
                            if($chat_history[$i]['sender_id'] == $current_student_id){ ?>
                                <div class="fisrt_chat">
                                    <div class="fisrt_chat_img">
                                        <?php
                                        $student_profile_img = get_user_meta($current_student_id,'student_profile_img',true);
                                        if($student_profile_img){ ?>
                                            <img src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/studentIcons/'.$student_profile_img; ?>' alt="profile_icon">
                                        <?php 
                                        }else{ ?>
                                            <img src='<?php echo CURRENT_URL; ?>assets/studentIcons/<? getIcon(); ?>' alt="profile_icon">
                                        <?php 
                                        } ?>
                                    </div>
                                    <div class="second_person_msg">
                                        <p><?php echo $chat_history[$i]['message_content'];?></p>
                                    </div>
                                    <span class="second_person_chat_time"><?php echo formatTimestamp($chat_history[$i]['timestamp']);?></span>
                                </div>
                            <?php 
                            }elseif($chat_history[$i]['sender_id'] == $educator_id){ ?>
                                <div class=" second_chat">
                                    <div class="second_chat_inner">
                                        <div class="first_person_msg">
                                            <p><?php echo $chat_history[$i]['message_content']; ?></p>
                                        </div>
                                        <div class="second_chat_img">
                                            <img src="<?php echo $attachment_url;?>" alt="">
                                        </div>
                                        <span class="first_person_chat_time"><?php echo formatTimestamp($chat_history[$i]['timestamp']);?></span>
                                    </div>
                                </div>
                            <?php }
                        } ?>
                    </div>
                </div>
                <div class="message-input frame_message-input">
                    <div class="wrap frame_message-input_wrap">
                        <input id="educator_student_help_msg" type="text" placeholder="Write your message..." />
                        <button id="educator_help_msg_send_button" class="submit"><i class="fa fa-paper-plane" aria-hidden="true"></i></button>
                    </div>
                </div>
            </div>
        <?php 
        }?>
    </div>
</div>

<script>
let chatContainer = document.getElementById('educator-message-screen');
if(chatContainer){
    chatContainer.scrollTop =chatContainer.scrollHeight;
}

/*****************************JS FOR LOAD MORE MESSAGES***********************************/
var load_more_msgs_offset = 0;
jQuery('#load-more-msgs-block span').on('click', function (event) {
    jQuery('#load-more-msgs-block span').css({'pointer-events':'none'});
    load_more_msgs_offset +=5;

    jQuery('#load-more-msgs-block span i').removeClass();
    jQuery('#load-more-msgs-block span i').addClass('fa fa-spinner fa-spin');

    jQuery.ajax({
        type: "post",
        url: mathandmovementAjaxScript,
        data: {
            action: "load_more_messages",
            offset : load_more_msgs_offset,
            currentId : <?php echo $current_student_id;?>,
            classId : <?php echo $educator_class_id;?>,
            educatorId : <?php echo $educator_id;?>
        },
        success: function (response) {
            parsedData = JSON.parse(response);

            if(parsedData.status == 'success'){
                let chat_history = parsedData.message;
                let data = '';

                for(let i=chat_history.length-1;i>=0;i--) {
                    if(chat_history[i].sender_id == <?php echo $current_student_id;?>){
                        data += `<div class=" fisrt_chat">
                                    <div class="fisrt_chat_img">
                                        <?php
                                        $student_profile_img = get_user_meta($current_student_id,'student_profile_img',true);
                                        if($student_profile_img){ ?>
                                            <img src='<?php echo CURRENT_URL.'assets/studentIcons/'.$student_profile_img; ?>' alt="profile_icon">
                                        <?php 
                                        }else{ ?>
                                            <img src='<?php echo CURRENT_URL.'assets/studentIcons/'.getIcon(); ?>' alt="profile_icon">
                                        <?php 
                                        } ?>
                                    </div>
                                    <div class="second_person_msg">
                                        <p>${chat_history[i].message_content}</p>
                                    </div>
                                    <span class="second_person_chat_time">${chat_history[i].timestamp}</span>
                                </div>`;
                    }else if(chat_history[i]['sender_id'] == <?php echo $educator_id; ?>){
                        data += `<div class=" second_chat">
                                    <div class="second_chat_inner">
                                    
                                        <div class="first_person_msg">
                                            <p>${chat_history[i].message_content}</p>
                                        </div>
                                        <div class="second_chat_img">
                                            <img src="<?php echo $attachment_url;?>" alt="">
                                        </div>
                                        <span class="first_person_chat_time">${chat_history[i].timestamp}</span>
                                    </div>
                                </div>`;
                    }
                }
                jQuery('#educator-message-screen div:first').after(data);
                jQuery('#load-more-msgs-block span').css({'pointer-events':'all'});

                jQuery('#load-more-msgs-block span i').removeClass();
                jQuery('#load-more-msgs-block span i').addClass('fa fa-refresh');

            }else{
                jQuery('#load-more-msgs-block').remove();
                var html = '<div class="custom-msg-response alert alert-danger d-flex align-items-center alert-dismissible fade show" role="alert"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-exclamation-triangle-fill flex-shrink-0 me-2" viewBox="0 0 16 16" role="img" aria-label="Warning:"><path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>'+parsedData.message+'<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';

                jQuery('#educator-message-screen').prepend(html);
            }
        }
    });
});


/*****************************JS FOR SEND MESSAGES***********************************/
let send_help_msg = document.getElementById('educator_student_help_msg');
    if(send_help_msg){
        let send_help_msg_submit = document.getElementById('educator_help_msg_send_button');
        send_help_msg_submit.addEventListener('click',(event)=>{
            event.preventDefault();
            let msg = send_help_msg.value.trim();
            if(msg){
                jQuery.ajax({
                    type: "post",
                    url: mathandmovementAjaxScript,
                    data: {
                        action: "send_msgs_to_educator",
                        senderId: <?php echo $educator_id;?>,
                        receiverId: <?php echo $current_student_id;?>,
                        classId: <?php echo $educator_class_id;?>,
                        msg: msg,
                    },
                    success: function (response) {
                        parsedData = JSON.parse(response);
                        console.log(parsedData);

                        let chatElement = document.querySelector('.frame_message_right');
                        let appendElement = document.createElement('div');
                        appendElement.className = 'second_chat';

                        appendElement.innerHTML = `
                        <div class="second_chat_inner">
                            <div class="first_person_msg">
                                <p>${parsedData.data.message}</p>
                            </div>
                            <div class="second_chat_img">
                                <img src="<?php echo $attachment_url;?>" alt="">
                            </div>
                            <span class="first_person_chat_time">${parsedData.data.timestamp}</span>
                        </div>
                        `;

                        chatElement.appendChild(appendElement); 
                        send_help_msg.value = "";

                        let chatContainer = document.querySelector('#educator-message-screen');
                        if(chatContainer){
                            chatContainer.scrollTop =chatContainer.scrollHeight;
                        }
                    }
                });
            }
        })
    }

/*****************************JS FOR FILTER STUDENTS***********************************/
    jQuery('#search-students').on('keyup', function() {
        const filterText = jQuery('#search-students').val().toLowerCase().trim();
        jQuery('#contacts .name').each(function() {
            var contactName = jQuery(this).text().toLowerCase();
            if (contactName.includes(filterText)) {
                jQuery(this).closest('li').show();
            } else {
                jQuery(this).closest('li').hide();
            }
        });
    });
</script>