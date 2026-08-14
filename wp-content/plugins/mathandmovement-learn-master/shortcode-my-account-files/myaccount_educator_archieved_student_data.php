<?php 
$educator_class_id = get_user_meta(get_current_user_id(), 'educator_classes', true);
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_class_id)));
$educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
?>

<div id="students" class="tabcontent">
    <div class="students_header_parent">
        <div class="students_header">
            <h2>Archived Students</h2>
            <div class="custom-mutiple-class-with-headiing cus-dashboard">
                <div class="multiple_classroom_data">
                    <select id="get_multi_class_id" data-page-type="students&subtab=archieved-students">
                        <option selected disabled>Change Classroom</option>
                        <?php 
                        foreach ($educator_class_ids as $class_id) {
                            $class = get_term($class_id);
                            $selected = ($educator_last_selected_class_id == $class->term_id) ? 'selected' : '';
                            echo "<option value='{$class->term_id}' $selected>{$class->name}</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="students_content">
        <?php
        global $wpdb;

        if (!empty($educator_last_selected_class_id)) {
            $archive_key = 'student_archive_status_' . $educator_last_selected_class_id;

            $students = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT user_id
                    FROM {$wpdb->prefix}usermeta
                    WHERE meta_key = %s AND meta_value = '1'
                    AND user_id IN (
                        SELECT user_id
                        FROM {$wpdb->prefix}usermeta
                        WHERE meta_key = 'classrooms' AND meta_value LIKE %s
                    )",
                    $archive_key,
                    '%' . $wpdb->esc_like($educator_last_selected_class_id) . '%'
                )
            );

            if (!empty($students)) {
                foreach ($students as $student) {
                    $user = get_userdata($student->user_id);
                    $profile_img = get_user_meta($student->user_id, 'student_profile_img', true);
                    $profile_src = $profile_img ? MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . $profile_img : MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . getIcon();
                    ?>
                    <div class="custom_square_box single_student test" data-user-id="<?php echo $student->user_id; ?>">
                        <div class="edit_student_links">
                            <span class="open_edit_student_links"><i class="fa fa-ellipsis-v"></i></span>
                            <div class="edit_links tooltip-hidden">
                                <ul>
                                    <li class="unarchieved-student" data-user-id="<?php echo $student->user_id; ?>" data-student-class="<?php echo $educator_last_selected_class_id; ?>">Unarchive Student</li>
                                    <li class="deleted-student" data-user-id="<?php echo $student->user_id; ?>" data-student-class="<?php echo $educator_last_selected_class_id; ?>">Delete Student</li>
                                </ul>
                            </div>
                        </div>
                        <div class="student_image" onclick="location='<?php echo CURRENT_URL . '/?tab=students&student_id=' . $student->user_id; ?>'">
                            <img id="user_profile_img" class='user_profile_img' src='<?php echo esc_url($profile_src); ?>'>
                            <div class="student_name"><?php echo esc_html($user->display_name); ?></div>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo "<div class='no-archived-found alert-danger'><i class='fa fa-info' aria-hidden='true'></i> No Students found in Archive</div>";
            }
        }
        ?>
    </div>

    <input type="button" class="btn btn-danger retrun_student_list" value="RETURN TO ACTIVE STUDENTS LIST" id="retrun_student_list_btn" onclick="window.location.href='<?php echo CURRENT_URL . '?tab=students'; ?>'">
</div>

<script type="text/javascript">
    document.querySelectorAll('.open_edit_student_links').forEach((el, index) => {
        el.addEventListener('click', (e) => {
            toggleTooltip(el.nextElementSibling);
            closeOtherTooltips(index);
        });
    });

    window.addEventListener('click', (e) => {
        if (!e.target.closest('.open_edit_student_links')) {
            closeAllTooltips();
        }
    });

    function toggleTooltip(tooltip) {
        tooltip.classList.toggle('tooltip-hidden');
    }

    function closeAllTooltips() {
        document.querySelectorAll('.edit_links').forEach(tooltip => tooltip.classList.add('tooltip-hidden'));
    }

    function closeOtherTooltips(indexToKeep) {
        document.querySelectorAll('.edit_links').forEach((tooltip, index) => {
            if (index !== indexToKeep) tooltip.classList.add('tooltip-hidden');
        });
    }

    jQuery(document).on('click', '.unarchieved-student', function (e) {
        e.preventDefault();
        jQuery('.loader_div').show();
        let student_id = jQuery(this).data('user-id');
        let archieve_class_id = jQuery(this).data('student-class');

        jQuery.post(mathandmovementAjaxScript, {
            action: 'archieve_student',
            student_id,
            archieve_class_id,
            type: 'unarchieved'
        }, function (response) {
            jQuery('.loader_div').hide();
            response = JSON.parse(response);
            jQuery('#errassessmentkModal').modal('show');
            jQuery('#modal-err-text-body').text(response.message || 'Student unarchived successfully!');
            if (response.status === 'success') location.reload();
        });
    });

    jQuery(document).on('click', '.deleted-student', function (e) {
        e.preventDefault();
        jQuery('.loader_div').show();
        let student_delete_id = jQuery(this).data('user-id');
        let stu_dlt_cls_id = jQuery(this).data('student-class');

        jQuery.post(mathandmovementAjaxScript, {
            action: 'delete_student',
            student_delete_id,
            stu_dlt_cls_id,
            type: 'delete_type'
        }, function (response) {
            jQuery('.loader_div').hide();
            response = JSON.parse(response);
            jQuery('#errassessmentkModal').modal('show');
            jQuery('#modal-err-text-body').text(response.message);
            if (response.status === 'success') location.reload();
        });
    });
</script>

<style>
    .tooltip-hidden {
        display: none !important;
    }
</style>
