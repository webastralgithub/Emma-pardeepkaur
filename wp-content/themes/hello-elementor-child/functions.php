<?php
// Exit if accessed directly
if ( !defined( 'ABSPATH' ) ) exit;

// BEGIN ENQUEUE PARENT ACTION
// AUTO GENERATED - Do not modify or remove comment markers above or below:

if ( !function_exists( 'chld_thm_cfg_locale_css' ) ):
    function chld_thm_cfg_locale_css( $uri ){
        if ( empty( $uri ) && is_rtl() && file_exists( get_template_directory() . '/rtl.css' ) )
            $uri = get_template_directory_uri() . '/rtl.css';
        return $uri;
    }
endif;
add_filter( 'locale_stylesheet_uri', 'chld_thm_cfg_locale_css' );
         
if ( !function_exists( 'child_theme_configurator_css' ) ):
    function child_theme_configurator_css() {
        wp_enqueue_style( 'chld_thm_cfg_child', trailingslashit( get_stylesheet_directory_uri() ) . 'style.css', array( 'hello-elementor','hello-elementor','hello-elementor-theme-style' ) );
    }
endif;
add_action( 'wp_enqueue_scripts', 'child_theme_configurator_css', 10 );


// END ENQUEUE PARENT ACTION

function enqueue_h5p_admin_script()
{

	// Enqueue script only on the admin side and on the H5P page
	if (is_admin() && isset($_GET['page']) && $_GET['page'] === 'h5p') {
		// wp_enqueue_script('h5p-admin-script', 'https://funmathcamp.com/wp-content/themes/hello-theme-child-master/funmath-portal/assets/js/admin-content.js', array('jquery'), '1.0', true);
		?>
		<script>
			document.addEventListener('DOMContentLoaded', function() {

				setInterval(function() {


					show_checkbox_for_delete();
					add_select_all_checkbox();

					const nextButton = document.querySelector('.h5p-pagination button');
					// Event listener for the next button click
					nextButton.addEventListener('click', function() {
						setTimeout(function() {
							show_checkbox_for_delete();
						}, 2000);
					});

				}, 2000);

				setInterval(function() {
					const searchBar = document.querySelector('.h5p-data-view input[type="text"]');
					searchBar.addEventListener('keyup', function(event) {
						setTimeout(function() {
							show_checkbox_for_delete();
						}, 3000);
					});
				}, 2000);
			});



			function show_checkbox_for_delete() {

				const existingButton = document.querySelector('.h5p-data-view .bulk-delete-contents');

				if (!existingButton) {
					const newButton = document.createElement('button');
					newButton.textContent = 'Bulk delete';
					newButton.classList.add('button');
					newButton.classList.add('bulk-delete-contents');

					// Find the table element
					const contentLists = document.querySelector('.h5p-data-view table');

					// Insert the button before the table
					contentLists.parentNode.insertBefore(newButton, contentLists);

				}
				// Find the H5P content list container
				const contentList = document.querySelector('.h5p-data-view table.wp-list-table tbody');

				// Get all content list items
				const contentItems = contentList.querySelectorAll('tr');

				// Loop through each content item
				contentItems.forEach(function(item) {
					// Get the ID from the table row
					const id = item.querySelector('td:nth-child(6)').innerText;

					// Create a checkbox element
					const alreadycheckbox = item.querySelector('input[type="checkbox"]');
					if (!alreadycheckbox) {
						const checkbox = document.createElement('input');
						checkbox.type = 'checkbox';
						checkbox.name = 'h5p-content-checkbox'; // Set a name for the checkbox
						checkbox.dataset.id = id; // Store the ID as a data attribute

						// Create a cell for the checkbox
						const checkboxCell = document.createElement('td');
						checkboxCell.appendChild(checkbox);

						// Insert the checkbox cell as the first cell in the row
						item.insertBefore(checkboxCell, item.firstElementChild);
					}

				});

				const existingButtonnew = document.querySelector('.h5p-data-view .bulk-delete-contents');

				//delete button functionality 
				existingButtonnew.addEventListener('click', function() {

					const checkedIds = [];
					// Find all checkboxes that are checked
					const checkedCheckboxes = document.querySelectorAll('input[name="h5p-content-checkbox"]:checked');

					// Loop through the checked checkboxes and delete their respective rows
					checkedCheckboxes.forEach(function(checkbox) {
						const row = checkbox.closest('tr');
						if (row) {
							row.remove(); // Remove the row from the table

							// Retrieve the data-id attribute and store it in the array
							const dataId = checkbox.dataset.id;
							checkedIds.push(dataId);
						}
					});

					jQuery.ajax({
						type: "Post",
						dataType: "json",
						url: "/wp-admin/admin-ajax.php",
						data: {
							action: "delete_content",
							"delete_id": checkedIds
						},
						success: function(response) {
							alert('Seleted data Deleted Successfully');
							window.location.reload();
						}
					});
				});
			}


			function add_select_all_checkbox() {

				const existingButton = document.querySelector('.h5p-data-view table.wp-list-table thead tr #selectAllCheckbox');

				if (!existingButton) {
					const headerRow = document.querySelector('.h5p-data-view table.wp-list-table thead tr');

					// Create a checkbox element
					const checkbox = document.createElement('input');
					checkbox.setAttribute('type', 'checkbox');
					checkbox.setAttribute('id', 'selectAllCheckbox');

					// Create a label for the checkbox
					const label = document.createElement('label');
					label.setAttribute('for', 'selectAllCheckbox');

					// Create a table cell for the checkbox
					const checkboxCell = document.createElement('th');
					checkboxCell.appendChild(checkbox);

					// Add the checkbox cell to the header row
					headerRow.insertBefore(checkboxCell, headerRow.firstElementChild);

				}

				const selectButton = document.querySelector('.h5p-data-view table.wp-list-table thead tr #selectAllCheckbox');
				// Function to handle the 'Select All' functionality
				selectButton.addEventListener('change', function() {
					const checkboxes = document.querySelectorAll('table tbody input[type="checkbox"]');
					checkboxes.forEach((cb) => {
						cb.checked = this.checked;
					});
				});

			}
		</script>
<?php }
}
add_action('admin_enqueue_scripts', 'enqueue_h5p_admin_script');

function delete_content()
{
	global $wpdb;
	$questableName = $wpdb->prefix . 'question_of_day_history';
	$h5p_contents_libraries_table = $wpdb->prefix . 'h5p_contents_libraries'; 
	$custom_h5p_questions_meta = $wpdb->prefix . 'custom_h5p_questions_metadata';
	$flnb_funmath_questions_results = $wpdb->prefix . 'funmath_questions_results';
	

	foreach ($_POST['delete_id'] as $id) {
		$table = $wpdb->prefix . 'h5p_contents';
		
		$wpdb->delete($table, array('id' => $id));
		$wpdb->delete($questableName, array('content_id' => $id));
		$wpdb->delete($h5p_contents_libraries_table, array('content_id' => $id));
		$wpdb->delete($custom_h5p_questions_meta, array('content_id' => $id));
		$wpdb->delete($flnb_funmath_questions_results, array('content_id' => $id));
	}
	return json_encode(['message' => 'Seleted data Deleted Successfully', 'status' => true]);
}

add_action('wp_ajax_nopriv_delete_content', 'delete_content');
add_action('wp_ajax_delete_content', 'delete_content');


function encrypt_student_data_on_save($user_id) {

    $user = get_userdata($user_id);

    if (in_array('student', $user->roles)) {
        $first_name = get_user_meta($user_id, 'first_name', true);
        $last_name = get_user_meta($user_id, 'last_name', true);

        if (!empty($first_name)) {
            $encrypted_first = encrypt_data($first_name);
            if (strlen($encrypted_first) <= 64) {
                update_user_meta($user_id, 'first_name', $encrypted_first);
            }
        }

        if (!empty($last_name)) {
            $encrypted_last = encrypt_data($last_name);
            if (strlen($encrypted_last) <= 64) {
                update_user_meta($user_id, 'last_name', $encrypted_last);
            }
        }
    }
}


add_action('profile_update', 'encrypt_student_data_on_save');
add_action('user_register', 'encrypt_student_data_on_save');




function encrypt_data($data) {
    $encryption_key = ENCRYPTION_KEY;
    $iv_length = openssl_cipher_iv_length('AES-256-CBC');
    $iv = openssl_random_pseudo_bytes($iv_length);
    $encrypted = openssl_encrypt($data, 'AES-256-CBC', $encryption_key, 0, $iv);
    return base64_encode($iv . $encrypted);
}




add_action('delete_user', 'delete_educator_and_students', 10, 2);

function delete_educator_and_students($user_id, $reassign) {
    global $wpdb;

    // Get user object
    $user = get_userdata($user_id);

    // Check if user has 'educator' role
    if (in_array('educator', $user->roles)) {
        // Get educator's class IDs
        $educator_class_id = get_user_meta($user_id, 'educator_classes', true);
        $educator_class_ids = array_filter(array_map('trim', explode(',', $educator_class_id)));

        if (!empty($educator_class_ids)) {
            $studentKey_all = [];
            foreach ($educator_class_ids as $educator_class_id) {
                // Get students associated with the educator's class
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

                // Add each student's user_id to the list
                $studentKey_all[] = array_map(function ($item) {
                    return $item->user_id;
                }, $educator_all_students);
            }

            // Flatten the array of students
            $flat_students = array_merge(...$studentKey_all);

            // Delete each student
            if (!empty($flat_students)) {
                foreach ($flat_students as $student_id) {
                    wp_delete_user($student_id);
                }
            }


            // Delete the educator's classes and all child terms in the 'classrooms' taxonomy
            foreach ($educator_class_ids as $class_id) {
                // Delete the class term itself
                wp_delete_term($class_id, 'classrooms');

                // Optionally, delete child terms of the class term
                delete_term_children_recursive($class_id, 'classrooms');
            }
        }
    }
}

// Function to recursively delete child terms of a given term
function delete_term_children_recursive($parent_term_id, $taxonomy) {
    // Get child terms of the parent term
    $child_terms = get_term_children($parent_term_id, $taxonomy);

    // If there are child terms, delete them
    if (!empty($child_terms)) {
        foreach ($child_terms as $child_term_id) {
            // Delete the child term
            wp_delete_term($child_term_id, $taxonomy);

            // Recursively delete any child terms of this term
            delete_term_children_recursive($child_term_id, $taxonomy);
        }
    }
}


add_action('template_redirect', 'protect_homepage_with_password');


function protect_homepage_with_password() {
    if (is_front_page()) {
	//if (session_status() === PHP_SESSION_NONE) {
		session_start();
	//}


        $correct_password = 'Nz0(er}E=osB'; // Set your password here

        // Handle form submission
        if (isset($_POST['homepage_password'])) {
            if ($_POST['homepage_password'] === $correct_password) {
                $_SESSION['homepage_unlocked'] = true;
            } else {
                $_SESSION['homepage_error'] = 'Incorrect password!';
            }
        }

        // If not unlocked, show password form
        if (empty($_SESSION['homepage_unlocked'])) {
            get_header(); ?>
            
            <div style="max-width: 400px; margin: 50px auto; padding: 20px; border: 1px solid #ccc; text-align: center;">
                <?php
                if (!empty($_SESSION['homepage_error'])) {
                    echo '<p style="color:red;">' . esc_html($_SESSION['homepage_error']) . '</p>';
                    unset($_SESSION['homepage_error']);
                }
                ?>
                <form method="post">
                    <input type="password" name="homepage_password" placeholder="Enter Password" required>
                    <br><br>
                    <button type="submit">Submit</button>
                </form>
            </div>

            <?php get_footer();
            exit; // prevent homepage from loading
        }
    }
}



add_action('user_profile_update_errors', 'make_email_optional_for_students', 10, 3);
function make_email_optional_for_students($errors, $update, $user) {
	//echo"<pre>"; print_r($_POST); echo"</pre>"; die('test');
    if (!current_user_can('edit_users')) {
        return;
    }

    if (isset($_POST['role']) && $_POST['role'] === 'student') {
        // Remove email required error
        $errors->remove('empty_email');

        // Optional: If you want to allow empty email, unset it
        if (isset($_POST['email']) && empty($_POST['email'])) {
            $_POST['email'] = ''; // Avoid triggering duplicate email or format validation
            $user->user_email = '';
        }
    }
}

// Add custom column to the lesson list table
add_filter('manage_sfwd-lessons_posts_columns', 'add_lesson_id_column');
function add_lesson_id_column($columns) {
    $new_columns = [];

    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key === 'title') {
            // Add Lesson ID column right after the title column
            $new_columns['lesson_id'] = 'Lesson ID';
        }
    }

    return $new_columns;
}


// Display the Lesson ID in the custom column
add_action('manage_sfwd-lessons_posts_custom_column', 'show_lesson_id_column_content', 10, 2);
function show_lesson_id_column_content($column_name, $post_id) {
    if ($column_name === 'lesson_id') {
        echo $post_id;
    }
}

add_action('learndash_course_completed', 'mark_educator_for_redirect', 10, 1);

function mark_educator_for_redirect($data) {
    $user_id = $data['user']->ID ?? null;
    $course_id = $data['course']->ID ?? null;

    $class_id = get_user_meta($user_id, 'multiples_classrooms', true);


    if ($user_id) {
        // Optional: flag for redirection
        update_user_meta($user_id, '_ld_redirect_after_course', true);
        update_user_meta($user_id, 'student_completed_course', $course_id);
    }

    if($course_id && $class_id){
        global $wpdb;
        $table = $wpdb->prefix . 'custom_classroom_course_progress';

        // Update or insert
        $wpdb->replace(
            $table,
            [
                'user_id' => $user_id,
                'class_id' => $class_id,
                'course_id' => $course_id,
                'status' => 'completed',
            ],
            ['%d', '%d', '%d', '%s']
        ); 
    }
}


add_action('template_redirect', 'redirect_after_course_completion');
function redirect_after_course_completion() {
    if (is_user_logged_in()) {
        $user_id = get_current_user_id();
        $should_redirect = get_user_meta($user_id, '_ld_redirect_after_course', true);

        if ($should_redirect) {
            delete_user_meta($user_id, '_ld_redirect_after_course'); // Prevent repeat redirects
            $completed_course_redirect_url = site_url('/completed-courses');
            wp_redirect($completed_course_redirect_url);
            exit;
        }
    }

}



add_action('before_delete_post', 'handle_ld_course_permanent_delete');
function handle_ld_course_permanent_delete($post_id) {
    // Make sure it's a LearnDash course
    if (get_post_type($post_id) !== 'sfwd-courses') {
        return;
    }

    // Get users with 'educator' role only
    $educators = get_users(array(
        'role' => 'educator'
    ));

    global $wpdb;
    $table_name = $wpdb->prefix . 'multiples_classes_teaching_plan_courses';
    $notification_table = $wpdb->prefix . 'educator_student_notification';

    foreach ($educators as $user) {
        $user_id = $user->ID;

        // Get the course list from user meta
        // $courses_string = get_user_meta($user_id, 'my_teaching_plan_courses', true);

        // if (!empty($courses_string)) {
        //     // Convert comma-separated string to array
        //     $courses_array = explode(',', $courses_string);

        //     // Remove the deleted course ID
        //     $updated_array = array_diff($courses_array, array($post_id));

        //     // Re-save the updated list as comma-separated string
        //     $updated_string = implode(',', $updated_array);

        //     update_user_meta($user_id, 'my_teaching_plan_courses', $updated_string);
        // }

        // Remove course from multiples_classes_teaching_plan_courses for all classes of this educator
        $class_rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name WHERE user_id = %d", $user_id));
        foreach ($class_rows as $row) {
            $teaching_plan_courses = $row->teaching_plan_courses;
            $courses = array_filter(explode(',', $teaching_plan_courses));
            $updated_courses = array_diff($courses, array($post_id));
            $updated_courses_string = implode(',', $updated_courses);
            if ($updated_courses_string !== $teaching_plan_courses) {
                // Update the row if course was present
                $wpdb->update(
                    $table_name,
                    ['teaching_plan_courses' => $updated_courses_string],
                    ['id' => $row->id],
                    ['%s'],
                    ['%d']
                );
                // Delete notifications for this course/class/educator
                $wpdb->delete(
                    $notification_table,
                    [
                        'sender_id' => $user_id,
                        'class_id' => $row->class_id,
                        'course_id' => $post_id
                    ]
                );
            }
        }
    }
}


// custom dev files 
//require_once get_stylesheet_directory() . '/custom-dev/custom_grades.php';


$reset_file = get_stylesheet_directory() . '/custom-reset-password.php';

if (file_exists($reset_file)) {
    require_once $reset_file;
}



function hide_color_from_helpers_in_learndash()
{
?>

    <script>
        jQuery(document).ready(function($) {
            $('<style>')
                .prop('type', 'text/css')
                .html(`
            .learndash-wrapper .ld-button,
            #learndash-tooltips .ld-tooltip,
            .ld-tooltip:not(.ld-tooltip--modern) [role="tooltip"],
            .learndash-wrapper .ld-primary-background,
            .learndash-wrapper .btn-join,
            .learndash-wrapper #btn-join,
            .learndash-wrapper .ld-expand-button,
            .learndash-wrapper .wpProQuiz_content .wpProQuiz_button,
            .learndash-wrapper .wpProQuiz_content .wpProQuiz_button2,
            .learndash-wrapper .ld-focus .ld-focus-sidebar .ld-course-navigation-heading,
            .learndash-wrapper .ld-focus-comments .form-submit #submit,
            .learndash-wrapper .ld-login-modal input[type='submit'],
            .learndash-wrapper .ld-login-modal .ld-login-modal-register,
            .learndash-wrapper .wpProQuiz_content .wpProQuiz_certificate a.btn-blue,
            .learndash-wrapper .ld-focus .ld-focus-header .ld-user-menu .ld-user-menu-items a,
            #wpProQuiz_user_content table.wp-list-table thead th,
            #wpProQuiz_overlay_close,
            .learndash-wrapper .ld-expand-button.ld-button-alternate,
            .learndash-wrapper .ld-button * {
                color: #ffffff !important;
            }
            `)
                .appendTo('head');
        });
    </script>
    <?php
}

add_action('wp_head', 'hide_color_from_helpers_in_learndash');