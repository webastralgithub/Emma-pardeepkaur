function open_main_tab(evt, tab_name) { 
	console.log("open tab::", tab_name);
	var i, tabcontent, tablinks, my_teaching_plan_tab;
	tabcontent = document.getElementsByClassName("tabcontent");
	my_teaching_plan_tab = document.getElementById("my_teaching_plan_sublinks"); 

	jQuery("#my_teaching_plan_sublinks").removeClass("active");
	jQuery(".my_teaching_plan_tablinks").removeClass("active");
	jQuery(".my_teaching_plan_tabcontent").css({ "display": "none" }); 

	my_teaching_plan_tab.className.replace(" active", "");

	for (i = 0; i < tabcontent.length; i++) {
		tabcontent[i].style.display = "none";
	}
	tablinks = document.getElementsByClassName("tablinks");
	for (i = 0; i < tablinks.length; i++) {
		tablinks[i].className = tablinks[i].className.replace(" active", "");
	}
	document.getElementById(tab_name).style.display = "block";
	evt.currentTarget.className += " active";

	if (tab_name == "my_teaching_plan") {
		my_teaching_plan_tab.className += " active";
	} else {
		my_teaching_plan_tab.className.replace(" active", "");
	}

}

jQuery(document).ready(function () {

  jQuery("#get_multi_class_id").change(function () {
    jQuery('.loader_div').show();

    var selectedClassId = jQuery(this).val();
    var page_type = jQuery(this).data("page-type");

    if (selectedClassId) {
        jQuery.ajax({
            url: mathandmovementAjaxScript,
            method: "post",
            data: {
                action: "save_last_selected_class_to_usermeta",
                class_id: selectedClassId,
            },
            success: function(responseText) {
                try {
                    var response = JSON.parse(responseText);

                    if (response.status === 'success') {
                        if (page_type === 'dashboard') {
                            window.location.href = window.location.origin + "/";
                        } else {
                            window.location.replace(window.location.origin + "/?tab=" + page_type);
                        }

                    } else {
                    
                        jQuery('.loader_div').hide();
                    }
                } catch (e) {
                    jQuery('.loader_div').hide();
                    console.error("Invalid JSON response", e);
                }
            },
            error: function() {
                jQuery('.loader_div').hide();
            }
        });
    }
    });



	jQuery('.assessment__label-wrapper i').click(function(event) {
        event.stopPropagation();
        jQuery('.assessment__label-wrapper p').toggle();
    });

    jQuery(document).click(function() {
        jQuery('.assessment__label-wrapper p').hide();
    });

    jQuery('.assessment__label-wrapper').click(function(event) {
        event.stopPropagation();
    });


	if (document.getElementById("student-chatIcon")) {
		document.getElementById("student-chatIcon").addEventListener("click", function () {
			document.getElementById("student-chatBox").classList.toggle("show-student-chat-box");
			let student_educator_chat_popup = document.getElementById('student_educator_chat_popup');
			student_educator_chat_popup.scrollTop = student_educator_chat_popup.scrollHeight;
			jQuery('.bulletin_chat').slick({
				infinite: false,
				vertical: true,
				verticalSwiping: true,
				speed: 300,
				slidesToShow: 3,
				slidesToScroll: 3,
				arrows : false,
				dots: true,
			});
			jQuery('.slick-slider').slick('setPosition');
		});
	}
	
	/***************** on change student course on student dashboard *****************/
	jQuery("select#student_dash_change_course").change(function () {
		var course_id = jQuery(this).val();
		window.location.replace("https://mathandmovementonlinelearning.com/?curr-course=" + course_id);
	});

	if (jQuery('.showing_tags').length > 0) {
		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript.ajax_url,
			data: {
				action: "getting_tags_values"
			},
			success: function (response) {
				jQuery('.showing_tags').html(response);
			}
		});
	}

	function callStudentActivityGraph(start_date = '', end_date = '') {
		jQuery.ajax({
			type: "POST",
			url: mathandmovementAjaxScript.ajax_url,
			data: {
				action: "students_activity_graph",
				"start_date": start_date,
				"end_date": end_date
			},
			success: function (msg) {
				console.log("students_activity_graph::", msg);
			}
		});
	}

	//end chart  

	jQuery(".add_student_in_classroom").css('display', 'none');

	jQuery(".add_students").click(function () {
		var class_id = jQuery(this).parent().find(".add_students_classID").attr("data-class_id");
		jQuery("#add_student_in_classroom_" + class_id).css('display', 'block');
	});

	jQuery(".upload_new_image").click(function () {
		jQuery("#edit_profile_image").trigger('click');
		jQuery("#user_image_update").submit();
	});


	jQuery(".add_single_students").click(function () {
		var class_id = jQuery(this).parent().find(".add_single_students_classID").attr("data-class_id");
		jQuery("#add_single_student_in_classroom_" + class_id).css('display', 'block');
	});
	//**********************************Delete category*********************************************************

	jQuery(".open_single_class_modal_delete").click(function () {
		var classroom_modal_id = jQuery(this).attr("data-cat");

		const isExecuted = confirm("Are you sure to execute this action?");

		if (isExecuted) {
			//console.log(classroom_modal_id);
			jQuery.ajax({
				url: mathandmovementAjaxScript.ajax_url,
				type: "POST",
				data: {
					action: "delete_category",
					data: classroom_modal_id
				},
				success: function (reply) {
					console.log(reply);
					window.location.replace(window.location.origin + "/account/?tab=assessments");
				}

			});
		}
	});


	jQuery(".plan_initial_assessment_btn").click(function () {
		window.location.replace(window.location.origin + '/account/?tab=allassessments');
	});

	jQuery(".add_students_edit").click(function () {
		var class_id = jQuery(this).parent().find(".add_students_classID_edit").attr("data-class_id");
		jQuery("#edit_add_student_in_classroom_" + class_id).css('display', 'block');
	});

	jQuery(".add_single_students_edit").click(function () {
		var class_id = jQuery(this).parent().find(".add_single_students_classID_edit").attr("data-class_id");
		jQuery("#edit_single_add_student_in_classroom_" + class_id).css('display', 'block');
	});

	/********** show/hide classroom popup *****************/
	jQuery(".open_single_class_modal").click(function () {
		var classroom_modal_id = jQuery(this).attr("data-target");
		console.log(classroom_modal_id);
		jQuery(this).addClass("active");
		var classroom_modal = new bootstrap.Modal(document.getElementById(classroom_modal_id), {
			keyboard: false
		});

		classroom_modal.show();
		// jQuery(".selected-tags .selected-tag").remove();
	});

	// Function to clear modal state
	function clearClassroomModalState() {
		// Clear all selected tags
		jQuery('.selected-tags').empty();
		
		// Remove 'already-selected' class from all list items
		jQuery('.all-student-list li').removeClass('already-selected');
		
		// Clear search input
		jQuery('.student-search').val('');
		
		// Show all students in the list (in case they were hidden by search)
		jQuery('.all-student-list li').show();
	}

	jQuery("button.close.classroom_modal_close_btn").click(function () {
		var classroom_modal_id = jQuery(".open_single_class_modal.active").attr("data-target");

		jQuery("#" + classroom_modal_id).removeClass("show");
		jQuery(".modal-backdrop.fade").remove();
		jQuery("#" + classroom_modal_id).css({ "display": "none" });
		jQuery(".open_single_class_modal").removeClass("active");
		
		// Clear selected tags when modal is closed
		clearClassroomModalState();
	});

	// Also clear modal state when modal is hidden via Bootstrap events
	jQuery('.classroom_modal').on('hidden.bs.modal', function (e) {
		clearClassroomModalState();
	});

	/********** show/hide student popup *****************/
	jQuery(".open_single_student_modal").click(function () {
		var student_modal_id = jQuery(this).attr("data-target");
		jQuery(this).addClass("active");
		var student_modal = new bootstrap.Modal(document.getElementById(student_modal_id), {
			keyboard: false
		});

		student_modal.show();
	});

	jQuery("button.close.students_modal_close_btn").click(function () {
		var student_modal_id = jQuery(".open_single_student_modal.active").attr("data-target");

		jQuery("#" + student_modal_id).removeClass("show");
		jQuery(".modal-backdrop.fade").remove();
		jQuery("#" + student_modal_id).css({ "display": "none" });
		jQuery(".open_single_student_modal").removeClass("active");

	});

	// Edit  question of the day

	jQuery(".educator_quesDay").click(function () {
		var selected_quesDay = jQuery("#selected_quesDay").val();
		//alert(selected_quesDay);
		var date = new Date().getTime();
		var timestamp = Math.floor(date / 1000);
		var numberString = timestamp.toString();
		
		jQuery('#questionDay').attr({'data-quesid':selected_quesDay,'data-quesdate':numberString,'data-assignprev':0 });

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			data: {
				action: "show_educator_quesDay",
				"selected_quesDay": selected_quesDay
			},
			success: function (data) {
				data = JSON.parse(data);
				if(data.status == 'success'){
					jQuery("#questionDay span").html(`Question: ${data.question_tiltle.replace(/\*/g,'')} </br> Answer: ${data.question_answer}`);
				}else{
					jQuery("#send-now-error-pop-up .modal-body").text(data.message);
					jQuery("#send-now-error-pop-up").modal('show');
				}
				
			}
		});
		jQuery('#edit_question_days').modal('hide');

	});

	// send questions  to student 
	jQuery("#send_question_day_all").click(function (event) {
		if(jQuery(this).hasClass('send_educator_quesDay_sent')) return false;

		var selected_class_id = jQuery("#questionDay").attr('data-classid');
		var assign_rev = jQuery("#questionDay").attr('data-assignprev');
		var selected_quesDay = jQuery("#questionDay").attr('data-quesid');
		var selected_date = jQuery("#questionDay").attr('data-quesdate');

		if(!selected_quesDay){
			alert("Please select any question first!");
			return false;
		}
		if(assign_rev!= '0'){
			let text = "Do you want to assign the previous question sent to your class?";
			if(confirm(text) == false){
				return false;
			}else{
				var date = new Date().getTime();
				var timestamp = Math.floor(date / 1000);
				var numberString = timestamp.toString();
				selected_date = numberString;
				jQuery('#questionDay').attr({'data-quesDate':numberString });
			}
		}

		jQuery('.loader_div').show();
		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			data: {
				action: "send_educator_quesDay",
				"selected_quesDay": selected_quesDay,
				"selected_date": selected_date,
				"selected_class_id": selected_class_id
			},
			success: function (data) {
				console.log('Function: a success.');
				data = JSON.parse(data);
				if(data.status == 'success'){
					jQuery("#send_question_day_all").removeClass("send_educator_quesDay");
					jQuery("#send_question_day_all").addClass("send_educator_quesDay_sent");
					jQuery("#ques_of_day__inner-main").addClass("send_educator_quesDay_sent");
					jQuery("#send_question_day_all").text("QUESTION SENT");
					jQuery("#send_question_day_all").attr({'data-bs-toggle':'modal', 'data-bs-target' : '#send-now-error-pop-up'});
					jQuery("#questionDay span").html(`Question: ${data.question.replace(/\*/g, '')} </br> Answer: ${data.question_answer}`);
				}else{
					jQuery("#send-now-error-pop-up .modal-body").text(data.message);
					jQuery("#send-now-error-pop-up").modal('show');
				}
				jQuery('.loader_div').hide();
			}
		});

	});

	/*********** ON HIDE ERROR POPUP MODAL BODY TEXT CHANGE TO DEFAULT ( WE ARE USING IT ON TWO ACTION ) ***************/
	jQuery("#send-now-error-pop-up").on('hide.bs.modal', function(){
		jQuery("#send-now-error-pop-up .modal-body").text('Question of the Day Already Assigned!');
	});

	/*********** select course assessments on my teaching plan ***************/

	jQuery("select.change_course_assignment").change(function () {
		var change_course_assignment = jQuery(this).val();

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript.ajax_url,
			data: {
				action: "select_course_materials",
				"change_course_assignment": change_course_assignment,
			},
			beforeSend: function () {
				jQuery("div#my_teaching_plan").append('<div class="spinner-border"></div>');
			},
			success: function (html) {
				jQuery('.spinner-border').remove();
				var pre_assessment = jQuery(html).find(".pre_assessment_name").html();
				var post_assessment_name = jQuery(html).find(".post_assessment_name").html();

				jQuery(".pre_assessment_name").html(pre_assessment);
				jQuery(".post_assessment_name").html(post_assessment_name);
			}
		});
	});


	jQuery(".course_filter, .standard_filter, .concept_filter, .grade_filter").change(function () {
		var course_id = jQuery(".course_filter").val();
		var standard_id = jQuery(".standard_filter").val();
		var concept_id = jQuery(".concept_filter").val();
		var grade_id = jQuery(".grade_filter").val();

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript.ajax_url,
			data: {
				action: "find_activities_search",
				"searched_course_cat_id": course_id,
				"searched_standard_id": standard_id,
				"searched_concept_id": concept_id,
				"searched_grade_id": grade_id,
			},
			beforeSend: function () {
				jQuery(".searched_course_data").html('<div class="spinner-border"></div>');
			},
			success: function (html) {
				jQuery('.spinner-border').remove();
				var searched_course_data = jQuery(html).find(".searched_course_data").html();
				jQuery(".searched_course_data").html(searched_course_data);
				jQuery(".all_courses_table_main").css({ "display": "flex" });
			}
		});
	});

	jQuery(".sfwd-lessons-template-default.single.single-sfwd-lessons").append("<style> html::-webkit-scrollbar{ display: none; } </style>");

	var isLoggedIn = jQuery('body').hasClass('logged-in');
	jQuery.ajax({
		type: "post",
		url: mathandmovementAjaxScript.ajax_url,
		data: { action: "current_user_data" },
		success: function (msg) {
			//console.log("response=> " + msg);
		}
	});

	jQuery("#students .select_classroom select").change(function () {
		var selected_class = jQuery(this).val();
		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript.ajax_url,
			data: {
				action: "get_class_students",
				"selected_class": selected_class
			},
			beforeSend: function () {
				jQuery("div#students .students_content").html('<div class="spinner-border"></div>');
			},
			success: function (msg) {
				console.log("response=> " + msg);

				window.location.replace(window.location.origin + "/account/?tab=students&selected_class=" + msg);
			}
		});
	});

	jQuery(".save_single_classroom").on('click', function (event) {
		event.preventDefault();

		var class_id = jQuery(this).attr("data-class_id");
		console.log(class_id);
		var image = jQuery('#class_single_image_upload' + class_id)[0].files[0];
		console.log(image);
		var className = jQuery('#class_single_name' + class_id).val();
		console.log(className);
		var grade_select = jQuery('#grade_single_select' + class_id).val();

		var fd = new FormData();
		fd.append("class_image_upload", jQuery('#class_single_image_upload' + class_id)[0].files[0]);
		fd.append("class_id", class_id);
		fd.append("className", className);
		fd.append("grade_select", grade_select);
		fd.append("action", 'update_classroom');

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript.ajax_url,
			processData: false,
			contentType: false,
			data: fd,
			beforeSend: function () {
				jQuery("div#classrooms .all_classrooms").html('<div class="spinner-border"></div>');
			},
			success: function (msg) {
				console.log("response=> " + msg);
				window.location.replace(window.location.origin + "/account/?tab=classrooms&class_id=" + msg);
			}
		});

	});

	jQuery("#create_student_educator_das").click(function () {
		var stu_first_name = jQuery("#stu_first_name_das").val();
		var stu_last_name = jQuery("#stu_last_name_das").val();
		var stu_email = jQuery("#stu_email_das").val();
		var stu_password = jQuery("#stu_password_das").val();
		var stu_classroom = jQuery("#stu_classroom_das").val();

		console.log(stu_first_name);

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript.ajax_url,
			data: {
				action: "educator_add_student",
				"stu_first_name": stu_first_name,
				"stu_last_name": stu_last_name,
				"stu_email": stu_email,
				"stu_password": stu_password,
				"stu_classroom": stu_classroom
			},
			success: function (msg) {
				console.log("response=> " + msg);
				window.location.replace(window.location.origin + "/account/?tab=students");
			}
		});
	});

	jQuery(".add_student_classroom").click(function () {

		var class_id = jQuery(this).attr("data-class_id");

		console.log(class_id);

		var users_select_classroom = jQuery("#users_select_classroom" + class_id).val();

		var AddclassID = jQuery("#AddclassID" + class_id).val();

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript.ajax_url,
			data: {
				action: "add_student_classroom",
				"users_select_classroom": users_select_classroom,
				"AddclassID": AddclassID
			},
			success: function (msg) {
				var obj = jQuery.parseJSON(msg);
				window.location.replace(window.location.origin + "/account/?tab=classrooms&class_id=" + obj.class_id);

			}
		});

	});

	jQuery(".add_single_student_classroom").click(function () {

		var class_id = jQuery(this).attr("data-class_id");

		console.log(class_id);

		var users_select_classroom = jQuery("#users_single_select_classroom" + class_id).val();

		var AddclassID = jQuery("#Add_single_classID" + class_id).val();

		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript.ajax_url,
			data: {
				action: "add_student_classroom",
				"users_select_classroom": users_select_classroom,
				"AddclassID": AddclassID
			},
			success: function (msg) {
				var obj = jQuery.parseJSON(msg);
				window.location.replace(window.location.origin + "/account/?tab=classrooms&class_id=" + obj.class_id);

			}
		});

	});

	jQuery(".create_class_btn_educator").click(function () {
		var class_name = jQuery("#class_name_edu").val();
		var selected_grade = jQuery("#select_grade_edu").val();
		var school_id = jQuery("#school_id_edu").val();
		var students = jQuery("#users_select_classroom_addclass").val();

		// Remove previous errors
		jQuery(".error-msg").remove();

		// Validation
		var hasError = false;

		if (!class_name) {
			jQuery("#class_name_edu").after('<span class="error-msg" style="color:red;">Required</span>');
			hasError = true;
		}

		if (!selected_grade) {
			jQuery("#select_grade_edu").after('<span class="error-msg" style="color:red;">Required</span>');
			hasError = true;
		}

		if (hasError) return;
        jQuery('.loader_div').show();
		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			data: {
				action: "create_classroom",
				"class_name": class_name,
				"selected_grade": selected_grade,
				"school_id": school_id,
				"students": students
			},
		    success: function (response) {
                response =JSON.parse(response);
                if(response.status == 'success'){
					//jQuery("#class_succeess_msg").text(response.message);
                  window.location.replace(window.location.origin + "/?tab=allclassrooms");
                }else{
                    jQuery('#exitingclassModal').modal('show');
                    jQuery("#modal-extingcls-err-text-body").text(response.message);
                }
                jQuery('.loader_div').hide();
			}
		});
	});

	jQuery(".single_class_view.select_classroom select").change(function () {
		var class_id = jQuery(this).val();
		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript.ajax_url,
			data: {
				action: "view_single_classroom",
				"class_id": class_id
			},
			beforeSend: function () {
				jQuery("div#single-class-content").html('<div class="spinner-border"></div>');
			},
			success: function (html) {
				if (html == 0) {
					window.location.replace(window.location.origin + "/account/?tab=allclassrooms");

				} else {
					window.location.replace(window.location.origin + "/account/?tab=classrooms&class_id=" + html);
				}
			}
		});
	});

});

function search_school() {
	var input, filter, ul, li, a, i, txtValue;
	input = document.getElementById("schools_search_input");
	filter = input.value.toUpperCase();
	li = document.getElementsByClassName("single_school_data");
	for (i = 0; i < li.length; i++) {
		a = li[i].getElementsByTagName("a")[0];
		txtValue = a.textContent || a.innerText;
		if (txtValue.toUpperCase().indexOf(filter) > -1) {
			li[i].style.display = "";
		} else {
			li[i].style.display = "none";
		}
	}
}

function addUsernameValidation(inputId) {
  const usernameInput = document.getElementById(inputId);
  if (!usernameInput) return;

  usernameInput.addEventListener("keyup", function () {
    const username = this.value;

    const hasAtSymbol = username.includes('@');
    const hasDomain = /\.[a-zA-Z]{2,}$/.test(username); // .com, .in, etc.

    const warningId = inputId + "_username_warning";

    if (hasAtSymbol || hasDomain) {
      this.style.border = "2px solid red";

      // Show warning message once per input field
      if (!document.getElementById(warningId)) {
        const warning = document.createElement("div");
        warning.id = warningId;
        warning.style.color = "red";
        warning.style.fontSize = "12px";
        warning.innerText = "Email address is not allowed in username.";
        this.parentNode.appendChild(warning);
      }
    } else {

      const existingWarning = document.getElementById(warningId);
      if (existingWarning) {
        existingWarning.remove();
      }
    }
  });
}


function open_top_menus(evt, tab_name) {
	var i, tabcontent, tablinks, my_teaching_plan_tab;
	tabcontent = document.getElementsByClassName("tabcontent");

	for (i = 0; i < tabcontent.length; i++) {
		tabcontent[i].style.display = "none";
	}
	tablinks = document.getElementsByClassName("tablinks");
	for (i = 0; i < tablinks.length; i++) {
		tablinks[i].className = tablinks[i].className.replace(" active", "");
	}
	document.getElementById(tab_name).style.display = "block";
	evt.currentTarget.className += " active";
}

function my_teaching_plan_tabs(evt, tab_name) {
	var i, tabcontent, tablinks;
	tabcontent = document.getElementsByClassName("my_teaching_plan_tabcontent");
	jQuery("#my_teaching_plan").css({ "display": "none" });
	for (i = 0; i < tabcontent.length; i++) {
		tabcontent[i].style.display = "none";
	}
	tablinks = document.getElementsByClassName("my_teaching_plan_tablinks");
	for (i = 0; i < tablinks.length; i++) {
		tablinks[i].className = tablinks[i].className.replace(" active", "");
	}
	document.getElementById(tab_name).style.display = "block";
	evt.currentTarget.className += " active";
}

function toggle_classroom(data, id) {

	var classList = document.querySelectorAll('.edit_links');
	var thisElem = document.getElementById(id);
	var wasShown = (thisElem.style.display == "block");

	var i = -1;
	while (node = classList[++i]) {
		node.style.display = "none";
	};

	if (!wasShown) {
		thisElem.style.display = "block";
	}
}

function toggle_classroom_single(data) {
	jQuery(data).parent().find(".edit_links").toggle();
}

function close_course_frame_data() {
	jQuery(".single_course_focus_mode_data .iframe_data").html("");
	jQuery(".single_course_focus_mode_data").hide();
	jQuery(".close_iframe_data").hide();
}
