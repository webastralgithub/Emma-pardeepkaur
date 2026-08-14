<?php

/**
 * LearnDash LD30 Displays a course
 *
 * Available Variables:
 * $course_id                   : (int) ID of the course
 * $course                      : (object) Post object of the course
 * $course_settings             : (array) Settings specific to current course
 *
 * $courses_options             : Options/Settings as configured on Course Options page
 * $lessons_options             : Options/Settings as configured on Lessons Options page
 * $quizzes_options             : Options/Settings as configured on Quiz Options page
 *
 * $user_id                     : Current User ID
 * $logged_in                   : User is logged in
 * $current_user                : (object) Currently logged in user object
 *
 * $course_status               : Course Status
 * $has_access                  : User has access to course or is enrolled.
 * $materials                   : Course Materials
 * $has_course_content          : Course has course content
 * $lessons                     : Lessons Array
 * $quizzes                     : Quizzes Array
 * $lesson_progression_enabled  : (true/false)
 * $has_topics                  : (true/false)
 * $lesson_topics               : (array) lessons topics
 *
 * @since 3.0.0
 *
 * @package LearnDash\Templates\LD30
 */

if (!defined('ABSPATH')) {
	exit;
}

$has_lesson_quizzes = learndash_30_has_lesson_quizzes($course_id, $lessons); ?>

<div class="<?php echo esc_attr(learndash_the_wrapper_class()); ?> main-course-single-custom">

	<?php
	global $course_pager_results;

	/**
	 * Fires before the topic.
	 *
	 * @since 3.0.0
	 *
	 * @param int $post_id   Post ID.
	 * @param int $course_id Course ID.
	 * @param int $user_id   User ID.
	 */
	do_action('learndash-course-before', get_the_ID(), $course_id, $user_id);

	/**
	 * Fires before the course certificate link.
	 *
	 * @since 3.0.0
	 *
	 * @param int $course_id Course ID.
	 * @param int $user_id   User ID.
	 */
	do_action('learndash-course-certificate-link-before', $course_id, $user_id);

	/**
	 * Certificate link
	 */

	if ((defined('LEARNDASH_TEMPLATE_CONTENT_METHOD')) && ('shortcode' === LEARNDASH_TEMPLATE_CONTENT_METHOD)) {
		$shown_content_key = 'learndash-shortcode-wrap-ld_certificate-' . absint($course_id) . '_' . absint($user_id);
		if (false === strstr($content, $shown_content_key)) {
			$shortcode_out = do_shortcode('[ld_certificate course_id="' . $course_id . '" user_id="' . $user_id . '" display_as="banner"]');
			if (!empty($shortcode_out)) {
				echo $shortcode_out;
			}
		}
	} else {
		if (!empty($course_certficate_link)) :
			learndash_get_template_part(
				'modules/alert.php',
				array(
					'type'    => 'success ld-alert-certificate',
					'icon'    => 'certificate',
					'message' => __('You\'ve earned a certificate!', 'learndash'),
					'button'  => array(
						'url'    => $course_certficate_link,
						'icon'   => 'download',
						'label'  => __('Download Certificate', 'learndash'),
						'target' => '_new',
					),
				),
				true
			);
		endif;
	}

	/**
	 * Fires after the course certificate link.
	 *
	 * @since 3.0.0
	 *
	 * @param int $course_id Course ID.
	 * @param int $user_id   User ID.
	 */
	do_action('learndash-course-certificate-link-after', $course_id, $user_id);

	?>

	<div class="row">
		<div class="col-5">
			<?php

			/**
			 * Sidebar Focus
			 */
			learndash_get_template_part(
				'focus/sidebar.php',
				array(
					'course_id' => $course_id,
					'post_id'   => get_the_ID(),
					'user_id'   => $user_id,
					'content'   => $content,
					'materials' => $materials,
					'context'   => 'course',
				),
				true
			);
			?>

		</div>


		<div class="col-7 single-lesson-preview">
			<?php
			/**
			 * Content tabs
			 */
			// learndash_get_template_part(
			// 	'modules/tabs.php',
			// 	array(
			// 		'course_id' => $course_id,
			// 		'post_id'   => get_the_ID(),
			// 		'user_id'   => $user_id,
			// 		'content'   => $content,
			// 		'materials' => $materials,
			// 		'context'   => 'course',
			// 	),
			// 	true
			// );


			$post_thumbnail_url = get_the_post_thumbnail_url($course_id, 'full');

			?>

			<div class="course-main-header-section row">
				<div class="course-image col-4">
					<img src="<?= $post_thumbnail_url ?>" class="image-section" />
				</div>

				<div class="course-overview col-8">
					<div class="over-header">Course Overview</div>

					<h3>
						<a href="<?php echo esc_url(get_the_permalink($course_id)); ?>" id="ld-focus-mode-course-heading">
							<?php echo get_field( "mat_name", $course_id)/*esc_html(get_the_title($course_id))*/; ?>
						</a>
					</h3>
				</div>

			</div>

			<?php
			if ((defined('LEARNDASH_TEMPLATE_CONTENT_METHOD')) && ('shortcode' === LEARNDASH_TEMPLATE_CONTENT_METHOD)) {
				$shown_content_key = 'learndash-shortcode-wrap-ld_infobar-' . absint($course_id) . '_' . (int) get_the_ID() . '_' . absint($user_id);
				if (false === strstr($content, $shown_content_key)) {
					$shortcode_out = do_shortcode('[ld_infobar course_id="' . $course_id . '" user_id="' . $user_id . '" post_id="' . get_the_ID() . '"]');
					if (!empty($shortcode_out)) {
						echo $shortcode_out;
					}
				}
			} else {
				/**
				 * Course info bar
				 */
				learndash_get_template_part(
					'modules/infobar.php',
					array(
						'context'       => 'course',
						'course_id'     => $course_id,
						'user_id'       => $user_id,
						'has_access'    => $has_access,
						'course_status' => $course_status,
						'post'          => $post,
					),
					true
				);
			}

			/** This filter is documented in themes/legacy/templates/course.php */
			echo apply_filters('ld_after_course_status_template_container', '', learndash_course_status_idx($course_status), $course_id, $user_id);
			echo '<p>' . wp_kses_post(get_the_content($course_id)) . '</p>';
			?>


			<?php //echo apply_filters('the_content', get_post_field('post_content', $course_id)); 
			?>
			<?php
			$lessons = learndash_get_course_lessons_list($course_id);

			$first_lesson_id = $lessons[1]['id'];

			if($has_access){
				echo '<div class="ld-content-action ' . $first_lesson_id . ' "><a href="' . get_permalink($first_lesson_id) . '" class="ld-button "> <span class="ld-text">Lesson 1</span>
				<span class="ld-icon ld-icon-arrow-right"></span></a> </div>';
			}
			?>



		</div>
	</div>
	<?php

	/**
	 * Fires before the topic.
	 *
	 * @since 3.0.0
	 *
	 * @param int $post_id   Post ID.
	 * @param int $course_id Course ID.
	 * @param int $user_id   User ID.
	 */
	do_action('learndash-course-after', get_the_ID(), $course_id, $user_id);
	learndash_load_login_modal_html();
	?>
</div>