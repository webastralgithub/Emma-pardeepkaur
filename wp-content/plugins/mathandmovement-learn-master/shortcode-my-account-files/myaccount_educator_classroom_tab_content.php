<?php
global $wpdb;
$user_meta_table = $wpdb->prefix . "usermeta";

$current_user_id = get_current_user_id();
$educator_classes_raw = get_user_meta($current_user_id, 'educator_classes', true); 
$educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);

// Convert comma-separated string to array
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));
$grades = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}grades_shown");

?>

<div id="classrooms" class="tabcontent">
    <div class="custom-mutiple-class-with-headiing">
       <h2>My Classrooms</h2>

        
        <button class="archive-students-btn" onclick="window.location.href='<?php echo CURRENT_URL.'?tab=archieved-classes';?>'">View Archived Classes</button>
    </div>


    <div class="all_classrooms">
        <?php 
            $students_with_grades = [];
            foreach ($educator_class_ids as $educator_class_id) {
                $view_class_data = get_term($educator_class_id);
                
                if (is_wp_error($view_class_data) || !$view_class_data) {
                    continue;
                }
                
                // Get students assigned to this class
                $educator_all_students = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT user_id 
                        FROM {$wpdb->prefix}usermeta 
                        WHERE meta_key = %s 
                        AND meta_value LIKE %s 
                        AND user_id NOT IN (
                            SELECT user_id 
                            FROM {$wpdb->prefix}usermeta 
                            WHERE meta_key = 'student_archive_status' 
                            AND meta_value = '1'
                        )",
                        'classrooms',
                        '%' . $wpdb->esc_like($educator_class_id) . '%'
                    )
                );

                // Loop through each student and check if they have a grade
                foreach ($educator_all_students as $student) {
                    $student_id = $student->user_id;

                    // Check if the student has a grade assigned

                    $stu_classroom_grade_key = 'classroom_grade_'. $educator_class_id;
                    $student_grade = get_user_meta($student_id, $stu_classroom_grade_key, $stu_classroom_grade_key);            
                    if (!empty($student_grade)) {
                        // If grade exists, mark the student as having a grade
                        $students_with_grades[] = [
                            'student_id' => $student_id,
                            'class_id' => $educator_class_id,
                            'grade' => $student_grade
                        ];
                    }
                }
            }

             $studentKey_all =[];
             foreach ($educator_class_ids as $educator_class_id) {
             $educator_all_students = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT user_id 
                        FROM {$wpdb->prefix}usermeta 
                        WHERE meta_key = %s 
                        AND meta_value LIKE %s 
                        AND user_id NOT IN (
                            SELECT user_id 
                            FROM {$wpdb->prefix}usermeta 
                            WHERE meta_key = 'student_archive_status' 
                            AND meta_value = '1'
                        )",
                        'classrooms',
                        '%' . $wpdb->esc_like($educator_class_id) . '%'
                    )
                );

                 $studentKey_all[] = array_map(function ($item) {
                    return $item->user_id;
                }, $educator_all_students);

                
            }
            $flat = array_merge(...$studentKey_all);
           
            $selected_class_grades = [];
          
            foreach ($educator_class_ids as $educator_class_id) {
               

                $view_class_data = get_term($educator_class_id);
               

                if (is_wp_error($view_class_data) || !$view_class_data) {
                    continue;
                }

                $class_name = $view_class_data->name;
                $sub_terms = get_term_children($view_class_data->term_id, $view_class_data->taxonomy);
 
                $student_grade = '';
                if (!empty($sub_terms)) {
                    $sub_term = get_term($sub_terms[0], $view_class_data->taxonomy);
                    if (!is_wp_error($sub_term)) {
                        $student_grade = strtolower($sub_term->name);
                        $selected_class_grades[] = $student_grade; 
                    }
                }
       
                $studentKeysArray = get_all_educator_students_multiple_classes(get_current_user_id(), $educator_class_id, true);
               
                $Nostudents = count($studentKeysArray);
    
                ?>
                <div class="single_classroom custom_square_box tested">
                    <div class="edit_class_links" data-class-id='<?php echo $educator_class_id; ?>'>
                        <span onclick="toggle_classroom(this,'currentTab<?= $educator_class_id; ?>')" class="open_edit_class_links"><i class="fa fa-ellipsis-v"></i></span>
                        <div class="edit_links" id="currentTab<?= $educator_class_id; ?>" style="display: none;">
                            <ul>
                                <li class="open_single_class_modal" data-toggle="modal" data-target="edit_class_modal_<?php echo $educator_class_id; ?>">Edit Class</li>
                                <li class="open_single_class_modal" data-toggle="modal" data-target="new_student_add_tab_classroom_<?php echo $educator_class_id; ?>">Add Students</li>
                                <li class="archieved-class" data-archive-class-id="<?php echo $educator_class_id; ?>">Archive Class</li>
                            </ul>
                        </div>
                    </div>
                    <div class="classroom_image_main" data-class-id="<?php echo $educator_class_id; ?>">
                        <?php 
                        $class_profile_img = get_term_meta($educator_class_id, 'class_profile_img', true); 
                        if ($class_profile_img) { ?>
                            <img src='<?php echo MATHANDMOVEMENT_DIR_PATH . 'assets/classroomIcons/' . $class_profile_img; ?>'>
                        <?php } else { ?>
                            <img src='<?php echo MATHANDMOVEMENT_DIR_PATH . 'assets/classroomIcons/' . getClassRoomIcon(); ?>'>
                        <?php } ?>
                        <div class="classroom_name"><?php echo esc_html($class_name); ?></div>
                        <div class="students_class"><?php echo $Nostudents . " Students"; ?></div>
                    </div>
                </div>
    
            <div class="modal fade classroom_modal" id="add_class_modal_<?php echo $educator_class_id; ?>" tabindex="-1" aria-labelledby="add_class_modal_<?php echo $educator_class_id; ?>Label" aria-modal="true" role="dialog">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title"><strong>Edit</strong> <?php echo $class_name; ?></h4>
                            <button type="button" class="btn-close classroom_modal_close_btn" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="students_content student_add_data classroom_tabcontent">
                                <input type="hidden" name="add_students_classID" class="add_students_classID" data-class_id="<?php echo $educator_class_id; ?>" value="<?php echo $class_name; ?>">
                                <span class="add_students" id="add_students"><i class="fa fa-plus"></i>
                                    Add Students</span>
                                <?php
                                $args = array(
                                    'role' => 'student',
                                    'orderby' => 'user_nicename',
                                    'order' => 'ASC'
                                );
                                $users = get_users($args); ?>
                                <div id="add_student_in_classroom_<?php echo $educator_class_id; ?>" class="add_student_in_classroom_<?php echo $educator_class_id; ?>" style="display:none">
                                    <div class="addStudentBlock">
                                        <select class="users_select" id="users_select_classroom<?php echo $educator_class_id; ?>">
                                            <?php foreach ($users as $user) { ?>
                                                    <option class="single_grade" value="<?php echo $user->id ?>"> <?php echo $user->display_name ?></option>
                                            <?php } ?>
                                        </select>
                                        <input type="hidden" name="className" id="AddclassID<?php echo $educator_class_id; ?>" value="<?php echo $educator_class_id; ?>">
                                        <button type="button" class="add_student_classroom" data-class_id="<?php echo $educator_class_id; ?>">Submit</button>
                                    </div>
                                </div>
                                <table class="students_data" id="studentData<?php echo $educator_class_id; ?>">
                                    <?php
                                    if (!empty($studentKeysArray)) {


                                        foreach ($studentKeysArray as $key => $single_user_id) {
                                            $user = new WP_user($single_user_id); ?>
                                                <tr class="single_student">
                                                    <td><?php echo $user->display_name; ?></td>
                                                </tr>
                                        <?php }
                                    }
                                    ?>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal fade classroom_modal" id="edit_class_modal_<?php echo $educator_class_id; ?>" tabindex="-1" aria-labelledby="edit_class_modal_<?php echo $educator_class_id; ?>Label" aria-modal="true" role="dialog">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title"><strong>Edit</strong> <?php echo $class_name; ?></h4>
                            <button type="button" class="btn-close classroom_modal_close_btn" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="single_class_content">
                                <ul class="links">
                                    <li><span class="classroom_tablinks classroom_tablinks<?php echo $educator_class_id; ?> active" onclick="open_class_tab_<?php echo $educator_class_id; ?>(event, 'info_tab_<?php echo $educator_class_id; ?>')" id="defaultOpen">Info</span></li>
                                    <li><span class="classroom_tablinks classroom_tablinks<?php echo $educator_class_id; ?>" onclick="open_class_tab_<?php echo $educator_class_id; ?>(event, 'students_tab_<?php echo $educator_class_id; ?>')">Students</span></li>
                                    <li><span class="classroom_tablinks classroom_tablinks<?php echo $educator_class_id; ?>" onclick="open_class_tab_<?php echo $educator_class_id; ?>(event, 'exiting_students_tab_<?php echo $educator_class_id; ?>')">Educator All Students</span></li>
                                </ul>
                            </div>
                            <div id="info_tab_<?php echo $educator_class_id; ?>" class="classroom_tabcontent<?php echo $educator_class_id; ?> classroom_tabcontent">
                                <form action="#" method="post" enctype="multipart/form-data" data-class_id="<?php echo $educator_class_id; ?>">
                                    <div class="single_tab_content">
                                        <div class="classroom_image">
                                        <?php 
                                        if($class_profile_img){ ?>
                                            <img src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/classroomIcons/'.$class_profile_img; ?>'>
                                        <?php 
                                        }else{ ?>
                                            <img src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/classroomIcons/'. getClassRoomIcon(); ?>'>
                                        <?php 
                                        } ?>
                                        </div>
                                        <div class="classroom_data">
                                            <div class="classroom_name_field">
                                                <label class="classroom_name_label">Classroom Name</label>
                                                <input type="text" name="classroom_name_input" class="class_name" id="class_name<?php echo $educator_class_id; ?>" data-class_id="<?php echo $educator_class_id; ?>" value="<?php echo $class_name; ?>"><br>
                                            </div>
                                            <div class="classroom_grade_field">
                                                <label class="classroom_name_label">Grade</label>
                                       
                                              <select disabled name="grade_select" id="grade_select<?php echo $educator_class_id; ?>">
                                                <?php foreach ($grades as $row) {
                                                    $grade_name = ucwords($row->grade_name);
                                                    $selected = ($grade_name === ucwords($student_grade)) ? 'selected' : '';
                                                    echo '<option value="' . esc_attr($row->id) . '" ' . $selected . '>' . esc_html($grade_name) . '</option>';
                                                } ?>
                                            </select>

                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-danger save_classroom" data-class_id="<?php echo $educator_class_id; ?>">SAVE CHANGES</button>
                                </form>
                            </div>
                            <div id="students_tab_<?php echo $educator_class_id; ?>" class="classroom_tabcontent<?php echo $educator_class_id; ?> classroom_tabcontent students_tab" style="display: none;">
                                <div class="students_content grid_none">
                                    <div class="cus-add-stn">
                                    <button class="add-students-pop-btn"><i class="fa fa-plus" aria-hidden="true"></i> Add Students</button>
                                    <input type="hidden" name="add_students_classID_edit" class="add_students_classID_edit" data-class_id="<?php echo $educator_class_id; ?>" value="<?php echo $class_name; ?>">
                                     </div> 
                                    <table class="students_data" id="studentData<?php echo $educator_class_id; ?>">
                                        <?php
                                        if (!empty($studentKeysArray)) {
                                            foreach ($studentKeysArray as $key => $single_user_id) {
                                                $user = new WP_user($single_user_id); ?>
                                                    <tr class="single_student">
                                                        <td><?php echo $user->display_name; ?></td>
                                                    </tr>
                                            <?php }
                                        } ?>
                                    </table>
                                </div>
                            </div>
              

                            <div id="exiting_students_tab_<?php echo $educator_class_id; ?>" class="classroom_tabcontent<?php echo $educator_class_id; ?> classroom_tabcontent" style="display: none;">
                            <div class="selected-tags" data-class-id="<?php echo $educator_class_id; ?>"></div>
                            <input type="text" class="student-search" placeholder="Search student by name..." style="margin-bottom: 10px; padding: 5px; width: 100%; max-width: 400px;">
                            <ul class="all-student-list">
                            <?php
                            
                            
                           if (!empty($flat)) {
                                $educator_student_ids = array_map(function($s) {
                                    return $s;
                                }, $studentKeysArray);

                                $unique_flat_users = array_unique($flat);

                                foreach ($unique_flat_users as $flat_user) {
                                    

                                    if (in_array($flat_user, $educator_student_ids)) {
                                        continue;
                                    }

                                    if (has_student_same_grade_in_another_class($flat_user, $educator_class_id, $student_grade, $students_with_grades)) {
                                        continue;
                                    }

                                    $user = new WP_User($flat_user);
                                    echo '<li data-id="' . esc_attr($flat_user) . '">' . esc_html($user->display_name) . '</li>';
                                }
                            }
                            ?>

                            </ul>

                            <button type="button" class="btn btn-danger exiting_students_selected" data-class_id="<?php echo $educator_class_id; ?>" style="margin-top: 15px;">Submit Selected Students</button>

                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <div class="modal fade" id="new_student_add_tab_classroom_<?php echo $educator_class_id; ?>" aria-labelledby="new_student_add_tab_classroomLabel"  tabindex="-1" aria-modal="true" role="dialog">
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
                                    <input type="text" name="stu_first_name">
                                </div>
                                <div class="classroom_data classroom_data_edu">
                                    <label>Last Name</label>
                                    <input type="text" name="stu_last_name">
                                </div>
                                <div class="classroom_data classroom_data_edu">
                                    <label> Username </label>
                                    <input type="text" name="stu_email">
                                </div>
                                <div class="classroom_data classroom_data_edu">
                                    <label> Password </label>
                                    <input type="password" name="stu_password">
                                </div>
                                <div class="classroom_data classroom_data_edu">
                                    <label>Classroom</label>
                                    <select name="stu_classroom" disabled>
                                        <option selected value='<?php echo $educator_class_id; ?>'><?php echo $class_name; ?></option>
                                    </select>
                                </div>
                                <button id="create_student_educator" data-class-id="<?php echo $educator_class_id; ?>">Submit</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    <script>
        function open_class_tab_<?php echo $educator_class_id; ?>(evt, tab_name) {
            var i, tabcontent, tablinks;
            tabcontent = document.getElementsByClassName("classroom_tabcontent<?php echo $educator_class_id; ?>");
            for (i = 0; i < tabcontent.length; i++) {
                tabcontent[i].style.display = "none";
            }
            tablinks = document.getElementsByClassName("classroom_tablinks<?php echo $educator_class_id; ?>");
            for (i = 0; i < tablinks.length; i++) {
                tablinks[i].className = tablinks[i].className.replace(" active", "");
            }
            document.getElementById(tab_name).style.display = "block";
            evt.currentTarget.className += " active";
        }
    </script>   
    
    
    <?php
        }
    ?>
      

        <div class="single_classroom custom_square_box add_new_bx">
           <?php echo render_add_classroom_modal(get_current_user_id(), $selected_class_grades); ?>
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



<!-- ERROR POP UP HTML -->
<div class="modal fade remarks_model show" id="exitingclassModal" tabindex="-1" aria-labelledby="exitingclassModalLabel" aria-modal="true" role="dialog">
    <div class="modal-dialog asssesment_modal_dialog_popup exitingclassModal">
        <div class="modal-content modal-content_assessment_popup">
            <div class="assesmeny_by_year_popup_outer">
                <button type="button" class="btn-close remarks_close_btn extingcls_close_btn_assessment" data-bs-dismiss="modal" aria-label="Close"></button>
                <div class="assesmeny_by_year_popup">
                    <p id="modal-extingcls-err-text-body" ></p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.exitingclassModal {
    width: 350px !important;
}

.error-msg {
    font-size: 14px;
    margin-top: 4px;
    display: block;
}
.selected-tag {
    display: inline-block;
    padding: 5px 25px 5px 10px;
    margin: 5px;
    background-color: #e0e0e0;
    border-radius: 20px;
    position: relative;
    font-size: 14px;
}

.selected-tag .remove-tag {
    position: absolute;
    top: 50%;
    right: 6px;
    cursor: pointer;
    color: red;
    padding: 3px;
    font-weight: bold;
    transform: translate(0, -50%);
}

.all-student-list {
    list-style: none;
    padding: 0;
    max-height: 200px;
    overflow-y: auto;
    border: 1px solid #ccc;
}

.all-student-list li {
    padding: 8px 12px;
    border-bottom: 1px solid #eee;
    cursor: pointer;
    text-transform: capitalize;
}

.all-student-list li:hover {
    background-color: #f0f0f0;
}

.all-student-list li.disabled {
    background-color: #D7E5F2;
    cursor: not-allowed;
}

#select_grade_edu option.disabled-option {
    color: #999;
    background-color: #f0f0f0;
}

</style>


<script>
window.clearModalState = function() {
    jQuery('.selected-tags').empty();
    
    jQuery('.all-student-list li').removeClass('already-selected');
    jQuery('.student-search').val('');
    jQuery('.all-student-list li').show();
}


jQuery(document).ready(function() {

    jQuery('.all-student-list').on('click', 'li', function () {
        var $this = jQuery(this);
        var studentId = $this.data('id');
        var studentName = $this.text();

        if (!$this.hasClass('already-selected')) {
            jQuery('.selected-tags').append(
                '<div class="selected-tag" data-student-id="' + studentId + '">' +
                studentName +
                ' <span class="remove-tag">&times;</span>' +
                '</div>'
            );
            $this.addClass('already-selected');
        }
    });

    jQuery('.selected-tags').on('click', '.remove-tag', function () {
        var $tag = jQuery(this).parent('.selected-tag');
        var studentId = $tag.data('student-id');
        $tag.remove();

        jQuery('.all-student-list li[data-id="' + studentId + '"]').removeClass('already-selected');
    });

    jQuery('.student-search').on('keyup', function() {
        var searchText = jQuery(this).val().toLowerCase();
        jQuery('.all-student-list li').each(function() {
            var name = jQuery(this).text().toLowerCase();
            jQuery(this).toggle(name.includes(searchText));
        });
    });

    jQuery('.exiting_students_selected').on('click', function() {
        var selectedIds = [];
        var student_class_id = jQuery(this).data('class_id');

        jQuery('.selected-tag').each(function() {
            var sid = jQuery(this).data('student-id');
            if (sid && !selectedIds.includes(sid)) {
                selectedIds.push(sid);
            }
        });

        if (selectedIds.length === 0) {
            alert('Please select at least one student.');
            return;
        }
        jQuery('.loader_div').show();
        jQuery.ajax({
            url: mathandmovementAjaxScript, 
            method: 'post',
            data: {
                action: 'mutplie_classes_single_students',
                student_ids: selectedIds,
                exiting_class_id: student_class_id
            },
            success: function(responseText) {
                try {
                    const response = JSON.parse(responseText);

                    if (response.status === 'success') {
                        window.location.reload();
                    } else {

                        jQuery('.loader_div').hide();
                    }

                } catch (e) {
                    console.error("Invalid JSON format", e);
                    jQuery('.loader_div').hide();
                }
            },
            error: function() {
                jQuery('.loader_div').hide();
            }
        });

    });

});

    jQuery(document).on('click', '#create_student_educator', function(e) {
        e.preventDefault();
        jQuery('.loader_div').show();

          var $modal = jQuery(this).closest('.modal');

        var get_class_student_data = {
            action: "educator_add_student",
            stu_first_name: $modal.find('input[name="stu_first_name"]').val(),
            stu_last_name:  $modal.find('input[name="stu_last_name"]').val(),
            stu_username:     $modal.find('input[name="stu_email"]').val(),
            stu_password:  $modal.find('input[name="stu_password"]').val(),
            stu_classroom: $modal.find('select[name="stu_classroom"]').val(),
        };

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			data: get_class_student_data,
			success: function (response) {
                response =JSON.parse(response);
                if(response.status == 'success'){
                    window.location.reload();
                }else{
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text(response.message);
                }
                jQuery('.loader_div').hide();
			}
		});
	});
    
    /* If click on the close button reload the page when archieved successful popup opens */
    jQuery('.remarks_close_btn_assessment').click(function(){
    	window.location.reload();
    });


     jQuery('.extingcls_close_btn_assessment').click(function(){
        
    	jQuery('#exitingclassModal').modal('hide');
    });

    /* If click outside the popup archieved successful realod the page */
    jQuery('#errassessmentkModal').on('hidden.bs.modal', function (e) {
    // Check if modal was closed by clicking outside
	    if (e.target === this) {
	        window.location.reload();
	    }
	});

    /* Clear selected tags when edit class modal is closed */
    jQuery('.classroom_modal').on('hidden.bs.modal', function (e) {
        clearModalState();
    });

      /*** ARCHIEVED STUDENT FUNCTIOANLITY ***/
    jQuery(".archieved-class").click(function (e) {
        e.preventDefault();
        jQuery('.loader_div').show();

        var archive_class_id = jQuery(this).data('archive-class-id');

        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "archive_class",
                "classID": archive_class_id,
                "type": "archived"
            },
            success: function (response) {
               jQuery('.loader_div').hide();
               console.log('response', response);
                if(response.data.status == 'success'){
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text('Class archived successfully.');
                     window.location.reload();
                }else{
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text('Class ID is missing.');
                }
            }
        });
    });
    

    jQuery(".save_classroom").on('click', function (event) {
		event.preventDefault();
		jQuery('.loader_div').show();
		var class_id = jQuery(this).attr("data-class_id");
		var className = jQuery('#class_name' + class_id).val();
		var fd = new FormData();
		fd.append("class_id", class_id);
		fd.append("className", className);
		fd.append("action", 'update_classroom');

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			processData: false,
			contentType: false,
			data: fd,
			success: function (response) {
				response = JSON.parse(response);
                if(response.status == 'success'){
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text(response.message);
                    // window.location.reload();
                }else{
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text('Error While Updating Class!');
                }
				jQuery('.loader_div').hide();
			}
		});
	});

    jQuery('.add-students-pop-btn').click(function(){
        var id = jQuery(this).next().attr('data-class_id');
        jQuery('#edit_class_modal_'+id).modal('hide');
        jQuery('#new_student_add_tab_classroom_'+id).modal('show');
    });


    jQuery(".classroom_image_main").click(function () {
        jQuery('.loader_div').show();
        var class_id = jQuery(this).attr("data-class-id");
        window.location.href = "<?php echo CURRENT_URL;?>"+"?tab=allclassrooms&class_id=" + class_id;
	});

    jQuery(document).on('click',function(e){
        if(!event.target.closest('.open_edit_class_links')){
            jQuery('.edit_links').hide();
        }
    })
</script>