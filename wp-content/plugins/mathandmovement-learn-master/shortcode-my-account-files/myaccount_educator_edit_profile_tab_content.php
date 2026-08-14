<?php
	global $wpdb;
	$grade_levels = $grades = array(
		'kindergarten',
		'first grade',
		'second grade',
		'third grade',
		'fourth grade',
		'fifth grade',
		'sixth grade',
		'seventh grade',
		'eighth grade'
	);

	$current_user_id = get_current_user_id();

	$user = new WP_User($current_user_id);

	$first_name = get_user_meta($current_user_id, "first_name")[0];
	$last_name = get_user_meta($current_user_id, "last_name")[0];
	$user_email = $user->user_email;
 

	$educator_salutation = get_user_meta($current_user_id, "educator_salutation")[0]; 

	$educator_school_id = get_user_meta($current_user_id, "educator_school",true); 

	$user_school = get_the_title( $educator_school_id ); 

	$user_address = get_post_meta($educator_school_id, 'address', true);
	$user_city = get_post_meta($educator_school_id, 'city', true);
	$user_state = get_post_meta($educator_school_id, 'state', true);
	$user_country = get_post_meta($educator_school_id, 'country', true); 
	
	$profile_image = get_user_meta($current_user_id, 'educator_profile_image', true);

	$attachment_url = wp_get_attachment_url($profile_image);

	$class_profile_img = get_user_meta($current_user_id, 'educator_class_profile_icon', true);
	$educator_last_selected_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
	$educator_class_id = $educator_last_selected_class_id;
	$educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
    $educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw)));

	$view_class_data = get_term($educator_class_id);
	$educator_classroom_name = $view_class_data->name;

if (is_wp_error($view_class_data) || !$view_class_data) {
} else {
    if (isset($view_class_data->term_id) && isset($view_class_data->taxonomy)) {
        $sub_terms = get_term_children($view_class_data->term_id, $view_class_data->taxonomy);

        if (!empty($sub_terms)) {
            $sub_term = get_term($sub_terms[0], $view_class_data->taxonomy);
            
            if (!is_wp_error($sub_term) && $sub_term) {
                $educator_grade_level = $sub_term->name;

            }
        }
    }
}


	?>

<h2 class="edit_account_heading">My Account</h2>
<div class="my_account_inner">
	<div class="top_heading">
		<h3>User Information</h3>
		<p>Update your account details here.</p>
	</div>
	<div class="edit_profile">
		<form class="edit_profile_form">
			<div class="left_side">
				<div class="user_info_fields">
				    <div class="row">
						<div class="col-md-12">
							<label><strong>Salutation</strong></label>
							<select name="edit_educator_salutation" id="edit_educator_salutation">
								<option value="Mr." <?php selected($educator_salutation, 'Mr.'); ?>>Mr.</option>
								<option value="Mrs." <?php selected($educator_salutation, 'Mrs.'); ?>>Mrs.</option>
								<option value="Miss" <?php selected($educator_salutation, 'Miss'); ?>>Miss</option>
								<option value="Ms." <?php selected($educator_salutation, 'Ms.'); ?>>Ms.</option>
								<option value="Mx." <?php selected($educator_salutation, 'Mx.'); ?>>Mx.</option>
								<option value="Dr." <?php selected($educator_salutation, 'Dr.'); ?>>Dr.</option>
								<option value="Tr." <?php selected($educator_salutation, 'Tr.'); ?>>Tr.</option>
							</select>
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
							<label><strong>First Name</strong></label>
							<input type="text" name="edit_first_name" id="edit_first_name" value="<?php echo $first_name; ?>" placeholder="Enter your First Name">
						</div>
						<div class="col-md-6">
							<label><strong>Last Name</strong></label>
							<input type="text" name="edit_last_name" id="edit_last_name" value="<?php echo $last_name; ?>"  placeholder="Enter your Last Name">
						</div>
					</div>
					<div class="row">
						<div class="col-md-12">
							<label><strong>Email Address</strong> </label>
							<input type="email" name="edit_email" id="edit_email" value="<?php echo $user_email; ?>"  placeholder="Enter your E-mail">
						</div>
					</div>
					<div class="row">
						<div class="col-md-12">
							<label><strong>My School</strong></label>
							<input type="text" id="edit_school_name" class="schools-fields" placeholder="School Name" value="<?php echo $user_school;?>">
							<input type="hidden" class="schools-fields-hidden" value="<?php echo $user_school;?>">
						</div>
					</div>
					<div class="row">
						<div class="col-md-12">
							<input type="text" id="edit_address" class="schools-fields" placeholder="Address" value="<?php echo $user_address;?>">
							<input type="hidden" class="schools-fields-hidden" value="<?php echo $user_address;?>">
						</div>
					</div>

					<div class="row">
						<div class="col-md-6">
							<input type="text" id="edit_city_name" class="schools-fields" placeholder="City" value="<?php echo $user_city;?>">
							<input type="hidden" class="schools-fields-hidden" value="<?php echo $user_city;?>">
						</div>
						<div class="col-md-6">
							<input type="text" id="edit_state_name" class="schools-fields" placeholder="State" value="<?php echo $user_state;?>">
							<input type="hidden" class="schools-fields-hidden" value="<?php echo $user_state;?>">
						</div>
					</div>

					<div class="row">
						<div class="col-md-12">
							<select id="edit_country_name" name="educator-school-country" id="educator-school-country" class="schools-fields">
								<option disabled value="" selected="selected">Country</option>
								<option <?php echo $user_country == 'usa' ? "selected": '';?> value="usa">USA</option>
								<option <?php echo $user_country == 'canada'  ? "selected": '';?> value="canada">Canada</option>
							</select>
							<input type="hidden" class="schools-fields-hidden" value="<?php echo $user_country;?>">
						</div>
					</div>
					<input type="submit" name="edit_educator_profile_btn" class="btn btn-danger edit_profile_btn" value="SAVE CHANGES" id="edit_educator_profile_btn">
				</div>
				<div class="my_classroom_fields">
					<div class="row">
						<div class="col-md-12">
							<label><h4>My Classroom</h4>
						<div class="single_classroom profile_my_classroom" style="display: none;">
						   <?php //echo render_add_classroom_modal(get_current_user_id(), $selected_class_grades); ?>
						</div>
						</label>
						<div class="classroom_dropdown_block">
						<?php
						// $class_names = []; // array to store class names

						// foreach ($educator_class_ids as $educator_class_info) {
						// 	$single_class_data = get_term($educator_class_info);
						// 	if (!is_wp_error($single_class_data)) {
						// 		$class_names[] = $single_class_data->name;
						// 	}
						// }

						// $classroom_names_string = implode(', ', $class_names); // comma separated names
						?>

							<ul class="multiple_classes_option_ul">
								<?php 
								foreach ($educator_class_ids as $educator_class_info) {
									$single_class_data = get_term($educator_class_info);
								?>
									<li data-id="<?php echo $single_class_data->term_id; ?>">
										<?php echo esc_html($single_class_data->name); ?>
									</li>
								<?php } ?>
							</ul>
							<input type="text" class="educator_classroom_fields" name="classroom_name" id="classroom_name" placeholder="Classroom Name" data-id="<?php echo $educator_class_id;?>" value="<?php echo $educator_classroom_name;?>">
							<input type="hidden" class="educator_classroom_fields_hidden" value="<?php echo $educator_classroom_name;?>">
				
						</div>
						</div>
					</div>
					<div class="row">
						<!-- <div class="col-md-12">
							<select id="grade_level" name="grade_level" class="educator_classroom_fields">
								<option disabled="">Select Your Grade</option>
								<?php 
								// foreach($grade_levels as $grade){
								// 	$selected = "";

								// 	echo $grade;
								// 	if($grade === $educator_grade_level) $selected = "selected";
								// 	echo '<option '.$selected.' value="'.$grade.'">'.ucwords($grade).'</option>';
								// }
								?>
							</select>
							<input type="hidden" class="educator_classroom_fields_hidden" value="<?php //echo $educator_grade_level;?>">
						</div> -->
					</div>
					<!--span>Note: Changing the grade level will delete your existing grade relevant content</span-->
					<input type="submit" name="edit_classroom_btn" class="btn btn-danger edit_profile_btn" value="SAVE CHANGES" id="edit_classroom_btn">
				</div>

				<div class="change_password_fields">
					<label><strong>Password Change</strong></label>
					<div class="row">
						<div class="col-md-12">
							<label><strong>Current password (leave blank to leave unchanged)</strong></label>
							<input type="password" name="current_password" id="current_password">
						</div>
					</div>
					<div class="row">
						<div class="col-md-12">
							<label><strong>New password (leave blank to leave unchanged)</strong></label>
							<input type="password" name="new_password" id="new_password">
						</div>
					</div>
					<div class="row">
						<div class="col-md-12">
							<label><strong>Confirm new password</strong></label>
							<input type="password" name="confirm_password"  id="confirm_password">
						</div>
					</div>
					<input type="submit" name="edit_password_btn" class="btn btn-danger edit_profile_btn" value="SAVE CHANGES" id="edit_password_btn">
				</div>
			</div>

			<div class="view_user_top">
                

			<div class="right_side">
				<label><strong>Profile Photo</strong></label>

				<div class="edit_image_div">
					<?php 
				    if ($class_profile_img) {
					?>
						<img id="single-class-profile-img" src='<?php echo MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . $class_profile_img; ?>'>
					<?php 
					} else { ?>
						<img id="educator-profile-image-account" width="100" src='<?php echo MATHANDMOVEMENT_DIR_PATH . 'assets/default-icon/default-profile-educator.png'; ?>'>
					<?php
				   }
					?>

					 <p  class="single-class-content_profile_btn"><i class="fa fa-caret-right" aria-hidden="true"></i></p>
					<input type="hidden" id="get_educator_profile_icon" name="get_educator_profile_icon" value='<?php echo $class_profile_img; ?>'>
					<input type="file" name="edit_profile_image" id="edit_profile_image" accept="image/*" style="display: none;">
				</div>

				<div class="profile-image-list" style="display:none;">
						<?php
						$image_folder_path = MATHANDMOVEMENT_LEARNMASTER_PATH .'assets/studentIcons/';
						$image_urls = array();

						$image_files = glob($image_folder_path . '/*.jpg');

						foreach ($image_files as $image_file) {
						$image_urls[] = MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/' . basename($image_file);
						}
						?>
						<div class="profile-image-gallery">
						<?php foreach ($image_urls as $image_url): ?>
						<img data-bs-toggle="modal" data-bs-target="#verify-student-icon-change" class="profile-gallery-single-image" width="40" src="<?php echo $image_url; ?>" alt="Gallery Image">
						<?php endforeach; ?>
					</div>
				</div>

				<!-- VERIFY STUDENT ICON CHANGE -->
				<div class="modal fade" id="verify-student-icon-change" tabindex="-1" aria-labelledby="verify-student-icon-change-Label" aria-hidden="true">
					<div class="modal-dialog">
						<div class="modal-content">
							<div class="modal-header">
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
							</div>
							<div class="modal-body">Are you sure you want to make this change?</div>
							<input type="hidden" value="" id="hidden-icon-name" >
							<div class="modal-footer">
								<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">NO</button>
								<button type="button" class="btn btn-primary verify-icon-change">Yes</button>
							</div>
						</div>
					</div>
				</div>

			</div>
			</div>
		</form>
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

<div id="my_account_popup">
	<div class="modal fade" id="gradeChangepopUp" aria-hidden="true" aria-labelledby="gradeChangepopUpLabel" tabindex="-1">
		<div class="modal-dialog modal-dialog-centered">
			<div class="my_account_popup_inner">
				<div class="modal-content">
					<div class="modal-header">
						<h2 class="modal-title" id="gradeChangepopUpLabel">Are you sure you want to change your classroom grade level</h2>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<p>Note: Changing the grade level will delete your existing grade relevant content.</p>
					</div>
					<div class="modal-footer">
						<button class="first_btn" data-bs-dismiss="modal">DO NOT UPDATE</button>
						<button class="second_btn" id="upgrade_grade_btn">I AM SURE,<br> UPDATE GRADE</button>
					</div>
				</div>
			</div>	
		</div>
	</div>
</div>


    <!--------------------------PROFILE IMAGE SAVE INDICATION MODAL------------------------->
    <div class="modal fade" id="profile_image_error_msg_modal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
				Your profile picture has been uploaded! Please make sure to save your changes.
                </div>
            </div>
        </div>
    </div>

<script>
	jQuery("input[name='edit_educator_profile_btn']").click(function (event) {
		event.preventDefault();
		jQuery('.loader_div').show();

		var schoolFieldsHasChange = 0;
		jQuery(".schools-fields").each(function() {
		    var currentValue = jQuery(this).val();
		    var hiddenValue = jQuery(this).next('.schools-fields-hidden').val();

		    
		    if (currentValue === null || currentValue === undefined || hiddenValue === null || hiddenValue === undefined) {
		        return;
		    }

		    // Trim the values
		    currentValue = currentValue.trim();
		    hiddenValue = hiddenValue.trim();

		    
		    if (currentValue === '' || hiddenValue === '') {
		        return;
		    }
		    
		    if (currentValue.toLowerCase() !== hiddenValue.toLowerCase()) {
		        schoolFieldsHasChange = 1;
		    }
		});

		var formData = new FormData(); 
		formData.append("action", 'edit_educator_profile');
		formData.append('schoolFieldsHasChange', schoolFieldsHasChange);

		formData.append('first_name', jQuery("#edit_first_name").val());
		formData.append('last_name', jQuery("#edit_last_name").val());
		formData.append('email', jQuery("#edit_email").val());
		formData.append('educator_salutation', jQuery("#edit_educator_salutation").val());

		if(schoolFieldsHasChange){
			formData.append('school_name', jQuery("#edit_school_name").val());
			formData.append('address', jQuery("#edit_address").val());
			formData.append('city', jQuery("#edit_city_name").val());
			formData.append('state', jQuery("#edit_state_name").val());
			formData.append('country', jQuery("#edit_country_name").val());
		}

		var get_educator_profile_icon = jQuery("#get_educator_profile_icon").val();
		formData.append('isProfileImageHasChange', get_educator_profile_icon);

		var isProfileImageHasChange = 0;
		if(jQuery('#edit_profile_image')[0].files[0]){
			isProfileImageHasChange = 1;
			formData.append("edit_profile_image", jQuery('#edit_profile_image')[0].files[0]);
		} else {
			formData.append('isProfileImageHasChange', 0); // No change if no file uploaded
			if(get_educator_profile_icon) {
				formData.append('get_educator_profile_icon', get_educator_profile_icon); // Add the value of current profile icon
			}
		}

		formData.append('isProfileImageHasChange', isProfileImageHasChange);

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			processData: false,
			contentType: false,
			data: formData,
			success: function (response) {
				response =JSON.parse(response);
				if(response.attachment_src){
					jQuery('#educator-profile-image').attr('src', response.attachment_src);
					jQuery('#educator-profile-image-account').attr('src', response.attachment_src);
				}
				jQuery('.loader_div').hide();
				jQuery('#modal-err-text-body').text(response.message);
				jQuery('#errassessmentkModal').modal('show');
			}
		});
	});

	jQuery('.profile-gallery-single-image').click(function(e){
        let iconSrc = jQuery(this).attr('src');
        iconSrc = iconSrc.split("/");
        var iconName = iconSrc[iconSrc.length-1];
        jQuery('#hidden-icon-name').val(iconName);
    });
	
	jQuery('.single-class-content_profile_btn').click(function(e){
        jQuery('.profile-image-list').toggle();
    });

    jQuery(document).on('click',function(event){
        if(!event.target.closest('.single-class-content_profile_btn') && !event.target.closest('.profile-image-list')  ){
            jQuery('.profile-image-list').hide();
        }
    });

	jQuery('.verify-icon-change').click(function(e){
    var iconName = jQuery('#hidden-icon-name').val();
    jQuery('.loader_div').show();

    jQuery.ajax({
        type: "post",
        url: mathandmovementAjaxScript,
        data: {
            action: "educator_profile_save_class_icon",
            'profile-eductor-icon-name': iconName,
            'profile-eductor-user-id': <?php echo (int)$current_user_id;?>
        },
        success: function (response) {
            parsedData = JSON.parse(response);
            iconUrl = "<?php echo MATHANDMOVEMENT_DIR_PATH . 'assets/studentIcons/';?>"+iconName;
            jQuery("#single-class-profile-img").attr('src',iconUrl);

			jQuery("#get_educator_profile_icon").val(iconUrl);
			jQuery("#educator-profile-image-account").attr('src',iconUrl);
			
            jQuery("#verify-student-icon-change").modal('hide');
            jQuery('.loader_div').hide();
        }
    })
    });

	jQuery('#edit_profile_image').on('change', function(event) {
		var file = event.target.files[0];
		var reader = new FileReader();

		reader.onload = function(e) {
			jQuery('#educator-profile-image-account').attr('src', e.target.result);
		};
		jQuery('#profile_image_error_msg_modal').modal('show');
    
		reader.readAsDataURL(file);
	});

	jQuery("input[name='edit_classroom_btn']").click(function (event) {
		event.preventDefault();

		var anyChangesMade = 0;
		jQuery(".educator_classroom_fields").each(function() {
			var currentValue = jQuery(this).val().toLowerCase().trim();
			var hiddenValue = jQuery(this).next('.educator_classroom_fields_hidden').val().toLowerCase().trim();

			if (currentValue !== hiddenValue) {
				anyChangesMade = 1;
			}
		});
		if(anyChangesMade){
				jQuery('.loader_div').show();
				var classHasChanges = 1;
				var gradeHasChanges = 0;
				var classroom_name =jQuery('#classroom_name').val();
				var classroom_id =jQuery('#classroom_name').attr('data-id');

				var formData = new FormData(); 
				formData.append("action", 'educator_class_grade_changes');
				formData.append('classroom_name', classroom_name);
				formData.append('classroom_id', classroom_id);
				formData.append('classHasChanges', classHasChanges);
				formData.append('gradeHasChanges', gradeHasChanges);

				jQuery.ajax({
					type: "post",
					url: mathandmovementAjaxScript,
					processData: false,
					contentType: false,
					data: formData,
					success: function (response) {
						response =JSON.parse(response);
						jQuery('.loader_div').hide();
						jQuery('#modal-err-text-body').text(response.message);
						jQuery('#errassessmentkModal').modal('show');
					}
				});
		}else{
			jQuery('#modal-err-text-body').text("You have made no changes!");
			jQuery('#errassessmentkModal').modal('show');
		}
	});

	jQuery("#upgrade_grade_btn").click(function (event) {
		event.preventDefault();
		jQuery('.loader_div').show();

		var classHasChanges = 0;
		var gradeHasChanges = 1;
		var gradeName = jQuery('#grade_level').val().trim();
		var classroom_id =jQuery('#classroom_name').attr('data-id');

		var classcurrentValue = jQuery('#classroom_name').val().toLowerCase().trim();
		var classhiddenValue = jQuery('#classroom_name').next('.educator_classroom_fields_hidden').val().toLowerCase().trim();
		if(classcurrentValue !== classhiddenValue ){
			classHasChanges = 1;
		}

		var formData = new FormData(); 
		formData.append("action", 'educator_class_grade_changes');
		formData.append('classroom_id', classroom_id);

		if(classHasChanges){
			var classroom_name =jQuery('#classroom_name').val();
			formData.append('classroom_name', classroom_name);
		}

		formData.append('classHasChanges', classHasChanges);
		formData.append('gradeHasChanges', gradeHasChanges);
		formData.append('gradeName', gradeName);

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			processData: false,
			contentType: false,
			data: formData,
			success: function (response) {
				response =JSON.parse(response);
				jQuery('.loader_div').hide();
				jQuery('#gradeChangepopUp').modal('hide');

				jQuery('#modal-err-text-body').text(response.message);
				jQuery('#errassessmentkModal').modal('show');
			}
		});
	});
	
	jQuery(".multiple_classes_option_ul li").on("click", function () {
        var selectedClassName = jQuery(this).text().trim();
        var selectedClassId = jQuery(this).data("id");

        // Get the parent container to isolate input fields within this block
        var container = jQuery(this).closest(".classroom_dropdown_block");

        // Set values in this specific block only
        container.find(".educator_classroom_fields").val(selectedClassName).attr("data-id", selectedClassId);
        container.find(".educator_classroom_fields_hidden").val(selectedClassName);

        // Optional: highlight selected li
        container.find("li").removeClass("selected");
        jQuery(this).addClass("selected");
		jQuery('.multiple_classes_option_ul').hide();
    });

	jQuery('#classroom_name').click(function(){
		jQuery('.multiple_classes_option_ul').toggle();
	});

	jQuery("#edit_password_btn").click(function (event) {
		event.preventDefault();

		var current_password = jQuery('#current_password').val().trim();
		var new_password = jQuery('#new_password').val().trim();
		var confirm_password = jQuery('#confirm_password').val().trim();

		if(current_password && new_password && confirm_password){
			if(new_password.toLowerCase() !== confirm_password.toLowerCase()){
				jQuery('#modal-err-text-body').text('Confirm Password and New password are not Same!');
				jQuery('#errassessmentkModal').modal('show');
			}else{
				jQuery.ajax({
					type: "post",
					url: mathandmovementAjaxScript,
					data: {
						action: "educator_update_password",
						"current_password": current_password,
						"new_password": new_password,
					},
					beforeSend:function () {
						jQuery('.loader_div').show();
					},
					success: function (response) {
						response = JSON.parse(response);
						jQuery('.loader_div').hide();
						jQuery('#modal-err-text-body').text(response.message);
						jQuery('#errassessmentkModal').modal('show');
					}
				});
			}
		}else{
			jQuery('#modal-err-text-body').text('Please fill all the fields!');
			jQuery('#errassessmentkModal').modal('show');
		}
	});
</script>