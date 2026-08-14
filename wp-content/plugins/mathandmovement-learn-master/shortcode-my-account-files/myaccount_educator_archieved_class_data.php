<div id="students" class="tabcontent">
    <div class="students_header_parent">
        <div class="students_header">
            <h2>Archived Classes</h2>
        </div>
    </div>

    <div class="students_content">
        <?php
        $educator_id = get_current_user_id();
        $educator_class_id = get_user_meta(get_current_user_id(), 'archived_classes', true);
        $educator_class_ids = array_filter(array_map('trim', explode(',', $educator_class_id))); 
        if (!empty($educator_class_ids)) {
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
                }
            }

    
        $get_class_users = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT user_id 
                    FROM {$wpdb->prefix}usermeta
                        WHERE 
                        meta_key = %s AND 
                        meta_value = %d AND 
                        user_id IN 
                        (
                            SELECT user_id
                            FROM {$wpdb->prefix}usermeta
                            WHERE meta_key = 'student_archive_status' AND meta_value = '1'
                        )",
                'classrooms',
                $wpdb->esc_like($educator_class_id)
            )
        );
        ?>

                <div class="custom_square_box single_student test" data-user-id="<?php echo $educator_class_id; ?>">
                    <div class="edit_student_links">
                        <span class="open_edit_student_links"><i class="fa fa-ellipsis-v"></i></span>
                        <div class="edit_links tooltip-hidden">
                            <ul>
                                <li class="unarchieved-class" data-student-class="<?php echo $educator_class_id;?>">Unarchive Class</li>
                                <li class="deleted-class" data-single-delete-class="<?php echo $educator_class_id;?>" data-terms-id="<?php echo $sub_terms[0] ? $sub_terms[0] : ''; ?>">Delete Class</li>
                            </ul>
                        </div>
                    </div>
                    <div class="student_image" onclick="location='<?php echo CURRENT_URL.'?tab=allclassrooms&class_id='.$educator_class_id;?>'">
                    <?php
                        $class_profile_img = get_term_meta($educator_class_id,'class_profile_img',true);
                        if($class_profile_img){ ?>
                            <img id="user_profile_img" class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/classroomIcons/'.$class_profile_img; ?>'>
                        <?php 
                        }else{ ?>
                            <img id="user_profile_img" class='user_profile_img' src='<?php echo MATHANDMOVEMENT_DIR_PATH.'assets/classroomIcons/'. getIcon(); ?>'>
                        <?php 
                        } ?>
                        <div class="student_name"><?php echo $class_name; ?></div>
                    </div>
                </div>

                <script type="text/javascript">
                    function open_student_tab_<?php echo $educator_class_id; ?>(evt, tab_name) {
                        var i, tabcontent, tablinks;
                        tabcontent = document.getElementsByClassName("students_tabcontent<?php echo $educator_class_id; ?>");
                        for (i = 0; i < tabcontent.length; i++) {
                            tabcontent[i].style.display = "none";
                        }
                        tablinks = document.getElementsByClassName("students_tablinks<?php echo $educator_class_id; ?>");
                        for (i = 0; i < tablinks.length; i++) {
                            tablinks[i].className = tablinks[i].className.replace(" active", "");
                        }
                        document.getElementById(tab_name).style.display = "block";
                        evt.currentTarget.className += " active";
                    }
                </script>
            <?php

      }
    }else{
            echo "<div class='no-archived-found alert-danger'> <i class='fa fa-info' aria-hidden='true'></i> No Classes found in Archive</div>";
        } ?>
    </div>

    <input type="button" class="btn btn-danger retrun_student_list" value="RETURN TO ACTIVE CLASSES LIST" id="retrun_student_list_btn" onclick="window.location.href='<?php echo CURRENT_URL.'?tab=allclassrooms';?>'">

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

<script type="text/javascript">
	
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



    /*** UNARCHIEVED STUDENT FUNCTIOANLITY ***/
    jQuery(".unarchieved-class").click(function (e) {
        e.preventDefault();
        jQuery('.loader_div').show();

        var class_id = jQuery(this).data('student-class');

        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "unarchive_class",
                "unarchived_class_id": class_id,
                "type": "unarchieved"
            },
            success: function (response) {
                jQuery('.loader_div').hide();

                if(response.data.status == 'success'){
                    
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text('Class Unarchieved successfully!');
                     window.location.reload();
                }else{
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text(response.data.message);
                }
            }
        });
    });

    /*** UNARCHIEVED STUDENT FUNCTIOANLITY ***/
        jQuery(".deleted-class").click(function (e) {
        e.preventDefault();
        jQuery('.loader_div').show();

        var delete_class_id = jQuery(this).data('single-delete-class');
        var delete_terms_id = jQuery(this).data('terms-id');

        jQuery.ajax({
            type: "post",
            url: mathandmovementAjaxScript,
            data: {
                action: "delete_class",
                "delete_class_id": delete_class_id,
                "delete_terms_id": delete_terms_id
            },
            success: function (response) {
                jQuery('.loader_div').hide();
            //    window.location.reload();
                 if(response.data.status == 'success'){
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text(response.data.message);
                     window.location.reload();
                }else{
                    jQuery('#errassessmentkModal').modal('show');
                    jQuery("#modal-err-text-body").text(response.data.message);
                }
            }
        });
    });

</script>


<style>
    .tooltip-hidden{
        display: none !important;
    }
</style>