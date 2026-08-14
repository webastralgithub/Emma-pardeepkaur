<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if(count($sheet_quizzes) > 10): ?>
<div class="form-group" style="float: right; margin: 10px;"><!-- Show Numbers Of Rows -->
    <label><?php esc_html_e('Number of rows to show', 'wn-ld-quiz-import-export'); ?> <select class="form-control" name="state" id="maxRows">
        <option value="5000"><?php esc_html_e('All', 'wn-ld-quiz-import-export'); ?></option>
        <option value="10">10</option>
        <option value="50">50</option>
        <option value="100">100</option>
    </select>
    </label>
</div>
<?php endif; ?>
<table class="table ld_qie_table" cellspacing="0" border="1">
    <tr>
        <th>#</th>
        <th><?php echo esc_html( sprintf('%s %s', learndash_get_custom_label('Quiz'), __('Title', 'wn-ld-quiz-import-export')) ); ?></th>
        <th><?php esc_html_e('Passing Percentage', 'wn-ld-quiz-import-export'); ?></th>
        <th><?php echo esc_html( learndash_get_custom_label('Course') ); ?></th>
        <th><?php echo esc_html( sprintf('%s/%s', learndash_get_custom_label('Lesson'),learndash_get_custom_label('Topic')) ); ?></th>
        <th><?php esc_html_e('Certificate', 'wn-ld-quiz-import-export'); ?></th>
        <th><?php esc_html_e('Certificate Percentage', 'wn-ld-quiz-import-export'); ?></th>
    </tr>
	<?php
    $i=0;
    foreach ($sheet_quizzes as $sheet => $quiz):

	    $i++;

        if( is_null($quiz['passing_percentage']) ) {

            if( isset( $setting_quiz_meta['sfwd-quiz_passingpercentage'] ) ) {
	            $quiz['passing_percentage'] = $setting_quiz_meta['sfwd-quiz_passingpercentage'];
            } else {
	            $quiz['passing_percentage'] = 80;
            }
        }

        if( is_null($quiz['certificate_awarded_for']) ) {

            if ( isset( $setting_quiz_meta['sfwd-quiz_threshold'] ) ) {

                if( empty($setting_quiz_meta['sfwd-quiz_threshold']) ) {
	                $setting_quiz_meta['sfwd-quiz_threshold'] = 0;
                }
		        $quiz['certificate_awarded_for'] = $setting_quiz_meta['sfwd-quiz_threshold'] * 100;
	        } else {
		        $quiz['certificate_awarded_for'] = 80;
	        }
        }
    ?>
		<tr>
			<td><?php echo esc_html( $i ); ?></td>
			<td><?php echo esc_html( $quiz['quiz_title'] ); ?></td>
			<td><input type="number" min="0" max="100" name="ld_qie_quiz_data[<?php echo esc_attr( $sheet ); ?>][passing_percentage]" value="<?php echo absint($quiz['passing_percentage']); ?>" class="ld_qie_admin_input"></td>
			<td><select name="ld_qie_quiz_data[<?php echo esc_attr( $sheet ); ?>][course]" data-placeholder="<?php echo esc_attr( sprintf(__('Type %s title to search', 'wn-ld-quiz-import-export'), learndash_get_custom_label_lower('course')) ); ?>" class="ld_qie_admin_input ld_qie_select2 ld_qie_courses_dropdown" style="width: 200px !important;">
					<?php
					$selected_course_id = (is_null($quiz['course']) && isset($setting_quiz_meta["sfwd-quiz_course"])) ? $setting_quiz_meta["sfwd-quiz_course"] : learndash_get_course_id($quiz['course']);
					if( !empty($selected_course_id) ): ?>
						<option value="<?php echo esc_attr( $selected_course_id ); ?>" selected="selected"><?php echo esc_html( $selected_course_id ); ?> - <?php echo esc_html( get_the_title($selected_course_id) ); ?></option>
					<?php endif; ?>
				</select>
			</td>
			<td><select name="ld_qie_quiz_data[<?php echo esc_attr( $sheet ); ?>][lesson_topic]" data-placeholder="<?php echo esc_attr( sprintf(__('Type %s/%s title to search', 'wn-ld-quiz-import-export'), learndash_get_custom_label_lower('lesson'), learndash_get_custom_label_lower('topic')) ); ?>" class="ld_qie_admin_input ld_qie_select2 ld_qie_lessons_topics_dropdown" style="width: 200px !important;">
					<?php
					// $selected_lesson_topic_id = (is_null($quiz['lesson_or_topic']) && isset($setting_quiz_meta["sfwd-quiz_lesson"])) ? $setting_quiz_meta["sfwd-quiz_lesson"] : $quiz['lesson_or_topic'];
					$selected_lesson_topic_id = ( (!isset($quiz['lesson_or_topic']) || is_null($quiz['lesson_or_topic'])) && isset($setting_quiz_meta["sfwd-quiz_lesson"]) ) ? $setting_quiz_meta["sfwd-quiz_lesson"] : ($quiz['lesson_or_topic'] ?? null);
                    $is_valid_post_type = in_array( get_post_type($selected_lesson_topic_id), [learndash_get_post_type_slug( 'lesson' ), learndash_get_post_type_slug( 'topic' )] );
					if( !empty($selected_lesson_topic_id) && $is_valid_post_type ): ?>
						<option value="<?php echo esc_attr( $selected_lesson_topic_id ); ?>" selected="selected"><?php echo esc_html( $selected_lesson_topic_id ); ?> - <?php echo esc_html( get_the_title($selected_lesson_topic_id) ); ?></option>
					<?php endif; ?>
				</select>
			</td>
			<td><select name="ld_qie_quiz_data[<?php echo esc_attr( $sheet ); ?>][certificate]" data-placeholder="<?php esc_attr_e('Type certificate title to search', 'wn-ld-quiz-import-export'); ?>" class="ld_qie_admin_input ld_qie_select2 ld_qie_certificates_dropdown"  style="width: 200px !important;">
					<?php
					$selected_certificate_id = (is_null($quiz['certificate']) && isset($setting_quiz_meta["sfwd-quiz_certificate"])) ? $setting_quiz_meta["sfwd-quiz_certificate"] : $quiz['certificate'];
					$is_valid_post_type = get_post_type($selected_certificate_id) === learndash_get_post_type_slug( 'certificate' );
					if( !empty($selected_certificate_id) && $is_valid_post_type ): ?>
						<option value="<?php echo esc_attr( $selected_certificate_id ); ?>" selected="selected"><?php echo esc_html( $selected_certificate_id ); ?> - <?php echo esc_html( get_the_title($selected_certificate_id) ); ?></option>
					<?php endif; ?>
				</select>
			</td>
			<td>
				<input type="number" min="0" name="ld_qie_quiz_data[<?php echo esc_attr( $sheet ); ?>][certificate_awarded_for]" value="<?php echo absint($quiz['certificate_awarded_for']); ?>" class="ld_qie_admin_input">
			</td>
		</tr>
	<?php endforeach; ?>
</table>
<?php if(count($sheet_quizzes) > 10): ?>
<!--		Start Pagination -->
<div class="pagination-container" >
    <nav>
        <ul class="ld_qie_pagination" style="display: none;">

            <li data-page="prev" style="display: none;" >
			<span class="dashicons dashicons-arrow-left-alt2"></span>
                 </li>
            <!--	Here the JS Function Will Add the Rows -->
            <li data-page="next" id="prev"  style="display: none;"> 
			<span class="dashicons dashicons-arrow-right-alt2"></span>
		 </li>
        </ul>
    </nav>
</div>
<?php endif; ?>