<?php
global $wpdb;
if(isset($_GET['curr-class'])){
    $educator_class_id = $_GET['curr-class'];
     update_user_meta(get_current_user_id(), 'last_selected_class_id', $educator_class_id);
}else{
    $educator_class_id = get_user_meta(get_current_user_id(), 'last_selected_class_id', true);
}

$educator_classes_raw = get_user_meta(get_current_user_id(), 'educator_classes', true); 
$educator_class_ids = array_filter(array_map('trim', explode(',', $educator_classes_raw))); 
$educator_class_data = get_term($educator_class_id);

if (is_wp_error($educator_class_data) || !$educator_class_data) {
   // echo "Invalid educator class data.";
} else {
    if (isset($educator_class_data->term_id) && isset($educator_class_data->taxonomy)) {
        $sub_terms = get_term_children($educator_class_data->term_id, $educator_class_data->taxonomy);

        if (!empty($sub_terms)) {
            $sub_term = get_term($sub_terms[0], $educator_class_data->taxonomy);

            if (!is_wp_error($sub_term) && $sub_term) {
                $class_grade = $sub_term->name;
            }
        }
    }
}


$get_multiples_classes_teaching_plan_courses = get_multiples_classes_teaching_plan_courses(get_current_user_id(), $educator_class_id);
$myteachingplan_courses = explode(',', $get_multiples_classes_teaching_plan_courses);

$args = array(
    'post_type' => 'sfwd-courses', 
    'posts_per_page' => -1,
    'tax_query' => array(
        array(
            'taxonomy' => 'ld_course_category',
            'field' => 'slug',
            'terms' => 'student_course'
        ),
    ),
    'meta_query' => array(
        array(
            'key' => 'custom_course_grade_level', 
            'value' => $class_grade,
            'compare' => '=',
        ),
    ),
);

$all_courses = new WP_Query($args);
?>

<div id="find_activities" class="tabcontent">
    <div class="find_activities_header">
        <div class="find_activities_header">
            <div class="custom-mutiple-class-with-headiing">
                <h2>Find Courses</h2>
                    <div class="multiple_classroom_data">
                        <select id="get_multi_class_id" data-page-type="find-courses">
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
            <span class="find-courses-help">Need Help <i class="fa fa-question-circle" aria-hidden="true"></i></span>
        </div>
    </div>
    <div class="find-courses-need-help-block" style="display:none">
        <p>Use this page to <i><b>enroll</b></i> in courses <i><b>that match your materials</i></b>. Each course name mentions the material used, and the material is also in the chart below.</p>
        <p>By checking the course and clicking the "Add to My Teaching Plan" button, you are adding the course to your teaching plan and enrolling yourself in the course. Your students will also receive a copy of the course that you can follow along with. Throughout the course, students will complete practice problems so you can see how they are engaging with and understanding the course content.</p>
        <p>Before each course, there is a material pre-test for students. After a student completes the course, you can assign a material post-test. These tests will help you understand which concepts your students learned and the areas that need improvement. </p>
    </div>
    <?php             
    if ($all_courses->have_posts()): ?>
        <div class="find_activities_body">
            <div class="all_courses_table_main">
                <div class="courses_heading">
                    <span>Courses</span>
                    <div class="add_to_teaching_plan">
                        <button class="add_to_plan_btn">Add to My Teaching Plan <i class="fa fa-plus"></i></button>
                    </div>
                </div>

            <div class="addTo_teachingPlan">
                    <input type="text" id="search-material" name="search-courses" class="find-courses-search" placeholder="Search Material">
                </div>
                
                <table class="all_courses_table">
                    <thead>
                        <tr>
                            <th><input type="checkbox" name="select_course" class="select_all_courses"></th>
                            <th>Course Name</th>
                            <th>Short Description</th>
                            <th>Material Used</th>
                            <th>Grade Level</th>
                        </tr>
                    </thead>
                    <tbody class="course-table-body" >
                        <?php
                        if ($all_courses->have_posts()):
                            while ($all_courses->have_posts()):
                                $all_courses->the_post();
                                if (in_array(get_the_id(), $myteachingplan_courses)) $checked = "checked";
                                else $checked = "";

                                $excerpt = get_the_excerpt();
                                $clean_excerpt = strip_tags($excerpt);

                                $mat_name = get_field("mat_name",get_the_id());

                                ?>

                                <tr course_id="<?php echo get_the_id(); ?>" data-duplicate = "<?php echo get_post_meta(get_the_id(), 'duplicate_course_for_teacher',true);?>" data-class-id="<?php echo $educator_class_id;?>">
                                    <td><input <?php echo $checked; ?> type="checkbox" name="select_course" class="select_course"></td>
                                    <td class="data-block"><?php echo $mat_name; ?></td>
                                    <td class="data-block"><?php echo $clean_excerpt != "" ? $clean_excerpt : "---" ?></td>
                                    <td class="data-block"><?php echo $mat_name; ?></td>
                                    <td class="data-block"><?php echo ucwords($class_grade); ?></td>
                                </tr>

                                <?php
                            endwhile;
                        endif;
                        wp_reset_postdata();
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php 
    else:
        echo '<div class="student_material_not_found" style="margin-top: 1rem;"> <i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <p>Material not found. Please contact an admin. </p></div>';
    endif; 
    ?>
</div> 
<script>
    jQuery('.find-courses-help').click(function(){
        jQuery('.find-courses-need-help-block').fadeToggle(500);
    })

    /*****************************JS FOR FILTER COURSES***********************************/
    jQuery('#search-material').on('keyup', function() {
            const filterText = jQuery('#search-material').val().toLowerCase().trim();
            jQuery('.course-table-body tr').each(function() {
                    var dataText = jQuery(this).children('.data-block').text().toLowerCase();
                    if (dataText.includes(filterText)) {
                        jQuery(this).closest('tr').show();
                    } else {
                        jQuery(this).closest('tr').hide();
                    }
            });
    });

    /*********** add to my teaching plan ***************/

	jQuery("button.add_to_plan_btn").click(function () { 
        jQuery('.loader_div').show();
		var courses = [];
		var self_enroll_courses = [];
        var unchecked_courses = [];
        var unchecked_self_enroll_courses = [];
        var single_class_id = jQuery('.course-table-body tr').first().attr("data-class-id");
        jQuery("input.select_course").each(function () {
            var singleCourse = jQuery(this).parents("tr").attr("course_id");
            var single_self_enroll = jQuery(this).parents("tr").attr("data-duplicate");
           

            if (jQuery(this).is(":checked")) {
                // If checked, add to the courses arrays
                courses.push(singleCourse);
                self_enroll_courses.push(single_self_enroll);
              
            } else {
                // If unchecked, add to the unchecked arrays
                unchecked_courses.push(singleCourse);
                unchecked_self_enroll_courses.push(single_self_enroll);
               
            }
        });
      
		jQuery.ajax({
			type: "post",
			url: mathandmovementAjaxScript,
			data: {
				action: "add_course_toMyTeachingPlan",
				"courses_toAssign": courses,
                "self_enroll_courses" : self_enroll_courses,
                "unchecked_courses": unchecked_courses,
                "unchecked_self_enroll_courses": unchecked_self_enroll_courses,
                "class_ids": single_class_id
			},
			success: function (html) {
                var response =JSON.parse(html);
                jQuery('.loader_div').hide();
			}
		});
	});

    jQuery("input.select_all_courses").change(function () {
        var isChecked = jQuery(this).prop("checked");
        jQuery(".course-table-body input.select_course").prop("checked", isChecked);
    });
    jQuery(".course-table-body input.select_course").change(function () {
        var isChecked = jQuery(this).prop("checked");
        if(!isChecked) jQuery("input.select_all_courses").prop("checked", false);
    });
</script>