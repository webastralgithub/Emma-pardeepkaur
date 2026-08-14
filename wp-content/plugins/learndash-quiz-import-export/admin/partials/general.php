<?php
/**
 * Abort if this file is accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

?>
<div id="ld_qie_general_options wn_wrap" class="ldqie-gencs-settngs">
    <form method="post">
        <table class="form-table">
            <tr>
                <th class="qst-mrk-tbl-ldqie"><label for="ld_qie_setting_quiz_post_id"><?php echo sprintf( esc_html__( 'Apply %s settings from:', 'wn-ld-quiz-import-export' ), esc_html( learndash_get_custom_label_lower('quiz') ) ); ?></label>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php echo sprintf( esc_html__('Selected %s settings will apply on all imported %s. Keep it blank to import %s with their default settings.','wn-ld-quiz-import-export'), esc_html( learndash_get_custom_label_lower('quiz') ), esc_html( learndash_get_custom_label_lower('quizzes') ), esc_html( learndash_get_custom_label_lower('quizzes') ) ); ?></p>
                </th>
                <td>
                    <select id="ld_qie_setting_quiz_select" data-placeholder="<?php echo sprintf( esc_attr__('Type %s title to search', 'wn-ld-quiz-import-export'), esc_attr( learndash_get_custom_label_lower('quiz') ) ); ?>" >
						<?php
						$selected_quiz_id = absint($this->options['setting_quiz_post_id']);
						if( !empty($selected_quiz_id) ): ?>
                            <option value="<?php echo esc_attr( $selected_quiz_id ); ?>" selected="selected"><?php echo esc_html( $selected_quiz_id ); ?> - <?php echo esc_html( get_the_title($selected_quiz_id) ); ?></option>
						<?php endif; ?>
                    </select>
                    <input type="hidden" id="ld_qie_setting_quiz_post_id" value="<?php echo esc_attr( $selected_quiz_id ); ?>" name="ld_qie_settings[setting_quiz_post_id]">
                </td>
            </tr>
			<?php if( current_user_can('manage_options') ): ?>
                <tr>
                    <th scope="row" class="qst-mrk-tbl-ldqie"><label for="ld_qie_required_capability">
                        <?php echo sprintf( esc_html__( 'Minimum role to import %s:', 'wn-ld-quiz-import-export' ), esc_html( learndash_get_custom_label_lower('quizzes') ) ); ?></label>
                        <i class="fas fa-question"></i>
                        <p class="description"><?php echo sprintf( esc_html__('Select the minimum user role which is allowed to imported %s.','wn-ld-quiz-import-export'), esc_html( learndash_get_custom_label_lower('quizzes') ) ); ?></p>
                    </th>
                    <td>
						<?php $selected_required_capability = $this->options['required_capability']; ?>
                        <select id="ld_qie_required_capability" name="ld_qie_settings[required_capability]">
                            <option value="manage_options" <?php selected( $selected_required_capability, 'manage_options' ); ?>><?php esc_html_e( 'Administrator' , 'wn-ld-quiz-import-export'); ?></option>
                            <option value="delete_others_posts" <?php selected( $selected_required_capability, 'delete_others_posts' ); ?>><?php esc_html_e( 'Editor', 'wn-ld-quiz-import-export' ); ?></option>
                            <option value="publish_posts" <?php selected( $selected_required_capability, 'publish_posts' ); ?>><?php esc_html_e( 'Author', 'wn-ld-quiz-import-export' ); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row" class="qst-mrk-tbl-ldqie">
                        <?php echo sprintf( esc_html__( 'Publish %s on import', 'wn-ld-quiz-import-export' ), esc_html( learndash_get_custom_label_lower('quiz') ) ); ?>
                        <i class="fas fa-question"></i>
                        <p class="description"><?php echo sprintf( esc_html__('If checked %s will be published immediately on import, uncheck will keep %s status as pending.', 'wn-ld-quiz-import-export'), esc_html( learndash_get_custom_label_lower('quizzes') ), esc_html( learndash_get_custom_label_lower('quiz') ) ); ?></p>
                    </th>
                    <td>
                        <fieldset>
                            <legend class="screen-reader-text">
                                <span><?php echo sprintf( esc_html__( 'Publish %s on import?', 'wn-ld-quiz-import-export' ), esc_html( learndash_get_custom_label_lower('quiz') ) ); ?></span>
                            </legend>
                            <label for="ld_qie_publish_quiz_on_import">
                                <input name="ld_qie_settings[publish_quiz_on_import]" type="checkbox" id="ld_qie_publish_quiz_on_import" value="1" <?php checked(true, !empty($this->options['publish_quiz_on_import']));?>>
								<?php esc_html_e('Yes', 'wn-ld-quiz-import-export'); ?>
                            </label>
                        </fieldset>
                    </td>
                </tr>
			<?php endif; ?>
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php echo sprintf( esc_html__( 'Remove existing %s', 'wn-ld-quiz-import-export' ), esc_html( learndash_get_custom_label_lower('questions') ) ); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php echo sprintf( esc_html__('If set, existing %s will be removed from the %s first, before importing new %s.', 'wn-ld-quiz-import-export'), esc_html( learndash_get_custom_label_lower('questions') ), esc_html( learndash_get_custom_label_lower('quiz') ), esc_html( learndash_get_custom_label_lower('questions') ) ); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php echo sprintf( esc_html__( 'Remove existing %s', 'wn-ld-quiz-import-export' ), esc_html( learndash_get_custom_label_lower('questions') ) ); ?></span>
                        </legend>
                        <label for="ld_qie_discard_old_questions">
                            <select name="ld_qie_settings[discard_old_questions]" id="ld_qie_discard_old_questions">
                                <option value="no" <?php selected('no', $this->options['discard_old_questions']);?>><?php esc_html_e('No', 'wn-ld-quiz-import-export'); ?></option>
                                <option value="quiz" <?php selected('quiz', $this->options['discard_old_questions']);?>><?php echo sprintf( esc_html__('Remove from %s only', 'wn-ld-quiz-import-export'), esc_html( learndash_get_custom_label_lower('quiz') ) ); ?></option>
                                <option value="db" <?php selected('db', $this->options['discard_old_questions']);?>><?php echo sprintf( esc_html__('Remove from %s and database', 'wn-ld-quiz-import-export'), esc_html( learndash_get_custom_label_lower('quiz') ) ); ?></option>
                            </select>
                        </label>
                    </fieldset>
                </td>
            </tr>
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php echo sprintf( esc_html__( 'Update duplicate %s', 'wn-ld-quiz-import-export' ), esc_html( learndash_get_custom_label_lower('questions') ) ); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php echo sprintf( esc_html__('Enable it to check, if %s with same title already exists in the %s then update it, instead of creating new.', 'wn-ld-quiz-import-export'), esc_html( learndash_get_custom_label_lower('question') ), esc_html( learndash_get_custom_label_lower('quiz') ) ); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php echo sprintf( esc_html__( 'Update duplicate %s', 'wn-ld-quiz-import-export' ), esc_html( learndash_get_custom_label_lower('questions') ) ); ?></span>
                        </legend>
                        <label for="ld_qie_update_duplicate_questions">
                            <input name="ld_qie_settings[update_duplicate_questions]" type="checkbox" id="ld_qie_update_duplicate_questions" value="1" <?php checked(true, !empty($this->options['update_duplicate_questions']));?>>
							<?php esc_html_e('Yes', 'wn-ld-quiz-import-export'); ?>
                        </label>
                    </fieldset>
                </td>
            </tr>
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php echo sprintf( esc_html__( 'Add existing questions', 'wn-ld-quiz-import-export' ), esc_html( learndash_get_custom_label_lower('quiz') ) ); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php echo sprintf( esc_html__('If enabled, an extra step will be displayed during import process to attach existing %s, to imported %s.', 'wn-ld-quiz-import-export'), esc_html( learndash_get_custom_label_lower('questions') ), esc_html( learndash_get_custom_label_lower('quiz') ) ); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php echo sprintf( esc_html__( 'Import existing questions', 'wn-ld-quiz-import-export' ), esc_html( learndash_get_custom_label_lower('quiz') ) ); ?></span>
                        </legend>
                        <label for="ld_qie_import_existing_questions">
                            <input name="ld_qie_settings[import_existing_questions]" type="checkbox" id="ld_qie_import_existing_questions" value="1" <?php checked(true, !empty($this->options['import_existing_questions']));?>>
							<?php esc_html_e('Yes', 'wn-ld-quiz-import-export'); ?>
                        </label>
                    </fieldset>
                </td>
            </tr>
            <!-- Activity Log -->
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e( 'Enable Activity Logs', 'wn-ld-quiz-import-export' ); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e( 'Enable this option to generate import activity logs and send to our support team.', 'wn-ld-quiz-import-export' ); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e( 'Enable Activity Logs', 'wn-ld-quiz-import-export' ); ?></span>
                        </legend>
                        <label for="ld_qie_activity_log">
                            <input name="ld_qie_settings[activity_log]" type="checkbox" id="ld_qie_activity_log" value="1" <?php checked(true, !empty($this->options['activity_log']));?>>
							<?php esc_html_e('Yes', 'wn-ld-quiz-import-export'); ?>
                        </label>
                    </fieldset>
                </td>
            </tr>
            <!-- Debug Log -->
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e( 'Enable Debug Logs', 'wn-ld-quiz-import-export' ); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e( 'Enable this option to generate import debug logs and send to our support team.', 'wn-ld-quiz-import-export' ); ?></p>
                    <p class="description" style="color: red;"><?php esc_html_e( 'Warning: Debug logs can increase rapidly and occupy lot of server storage, be sure to enable it only when needed.', 'wn-ld-quiz-import-export' ); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e( 'Enable Debug Logs', 'wn-ld-quiz-import-export' ); ?></span>
                        </legend>
                        <label for="ld_qie_debug_log">
                            <input name="ld_qie_settings[debug_log]" type="checkbox" id="ld_qie_debug_log" value="1" <?php checked(true, !empty($this->options['debug_log']));?>>
                            <?php esc_html_e('Yes', 'wn-ld-quiz-import-export'); ?>
                        </label>
                    </fieldset>
                </td>
            </tr>
            <!-- Google Sheet Import -->
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e( 'Enable Google Sheet Import', 'wn-ld-quiz-import-export' ); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e( 'Enable this option to import from google sheet.', 'wn-ld-quiz-import-export' ); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e( 'Enable Google Sheet Import', 'wn-ld-quiz-import-export' ); ?></span>
                        </legend>
                        <label for="ld_qie_google_sheet_import">
                            <input name="ld_qie_settings[google_sheet_import]" type="checkbox" id="ld_qie_google_sheet_import" value="1" <?php checked(true, !empty($this->options['google_sheet_import']));?>>
                            <?php esc_html_e('Yes', 'wn-ld-quiz-import-export'); ?>
                        </label>
                    </fieldset>
                </td>
            </tr>
            <!-- Google Sheet Schedule -->
            <tr class="google_sheet_schedule_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e( 'Google Sheet Schedule', 'wn-ld-quiz-import-export' ); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e( 'Select google sheet import schedule.', 'wn-ld-quiz-import-export' ); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e( 'Google Sheet Schedule', 'wn-ld-quiz-import-export' ); ?></span>
                        </legend>
                        <select id="ldqie_google_sheet_import_schedule" name="ld_qie_settings[google_sheet_import_schedule]">
                            <option value="">
                                <?php esc_html_e( 'Select schedule', 'wn-ld-quiz-import-export' ); ?>
                            </option>
                            <?php
                            // Get WordPress default and custom cron schedules.
                            $schedules = wp_get_schedules();
                            $saved_schedule = $this->options['google_sheet_import_schedule'];
                            if ( ! empty( $schedules ) ) :
                                foreach ( $schedules as $key => $schedule ) :
                                    ?>
                                    <option value="<?php echo esc_attr( $key ); ?>" 
                                        <?php selected( $saved_schedule, $key ); ?>>
                                        <?php echo esc_html( $schedule['display'] ); ?>
                                    </option>
                                    <?php
                                endforeach;
                            endif;
                            ?>
                        </select>
                    </fieldset>
                </td>
            </tr>
            <!-- Google Sheet link -->
            <tr class="google_sheet_schedule_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e( 'Google Sheet Import Link', 'wn-ld-quiz-import-export' ); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e( 'Enter the Google Sheet URL. Ensure the sheet is publicly accessible.', 'wn-ld-quiz-import-export' ); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e( 'Google Sheet Import Link', 'wn-ld-quiz-import-export' ); ?></span>
                        </legend>
                        <input type="text" id="google_sheet_import_link" name="ld_qie_settings[google_sheet_import_link]" value="<?php echo esc_attr( $this->options['google_sheet_import_link'] ); ?>" />
                    </fieldset>
                </td>
            </tr>
            <!-- Google Sheet Import Now -->
            <tr class="google_sheet_schedule_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e( 'Import Google Sheet Now', 'wn-ld-quiz-import-export' ); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e( 'Click this button to import courses from google sheet now.', 'wn-ld-quiz-import-export' ); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e( 'Import Google Sheet Now', 'wn-ld-quiz-import-export' ); ?></span>
                        </legend>
                        <p class="submit">
                            <input type="button" value="<?php echo esc_attr( esc_html__('Import Scheduled', 'wn-ld-quiz-import-export') . ' ' . learndash_get_custom_label('Quizzes') ); ?>" class="button button-primary ld_qie_import_google_sheet_quizzes_button"/>
                        </p>
                    </fieldset>
                </td>
            </tr>
            <!-- Google DOCX Import -->
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e('Enable Google DOCX Import', 'wn-ld-quiz-import-export'); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e('Enable this option to import from Google DOCX documents.', 'wn-ld-quiz-import-export'); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e('Enable Google DOCX Import', 'wn-ld-quiz-import-export'); ?></span>
                        </legend>
                        <label for="ld_qie_google_docs_import">
                            <input name="ld_qie_settings[google_docs_import]" type="checkbox" id="ld_qie_google_docs_import" value="1" <?php checked(true, !empty($this->options['google_docs_import'])); ?>>
                            <?php esc_html_e('Yes', 'wn-ld-quiz-import-export'); ?>
                        </label>
                    </fieldset>
                </td>
            </tr>
            <tr class="google_docs_import_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e('Google DOCX Schedule', 'wn-ld-quiz-import-export'); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e('Select Google DOCX import schedule.', 'wn-ld-quiz-import-export'); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e('Google DOCX Schedule', 'wn-ld-quiz-import-export'); ?></span>
                        </legend>
                        <select id="ldqie_google_docs_import_schedule" name="ld_qie_settings[google_docs_import_schedule]">
                            <option value=""><?php esc_html_e('Select schedule', 'wn-ld-quiz-import-export'); ?></option>
                            <?php foreach (wp_get_schedules() as $schedule_key => $schedule) : ?>
                                <option value="<?php echo esc_attr($schedule_key); ?>" <?php selected($this->options['google_docs_import_schedule'], $schedule_key); ?>>
                                    <?php echo esc_html($schedule['display']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </fieldset>
                </td>
            </tr>
            <tr class="google_docs_import_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e('Google DOCX Import Quiz', 'wn-ld-quiz-import-export'); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e('Select the quiz that scheduled Google DOCX questions and answers will be imported into.', 'wn-ld-quiz-import-export'); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e('Google DOCX Import Quiz', 'wn-ld-quiz-import-export'); ?></span>
                        </legend>
                        <select id="ldqie_google_docs_import_quiz" name="ld_qie_settings[google_docs_import_quiz]">
                            <option value=""><?php esc_html_e('Select quiz', 'wn-ld-quiz-import-export'); ?></option>
                            <?php
                            $google_docx_quizzes = get_posts([
                                'post_type'      => learndash_get_post_type_slug('quiz'),
                                'post_status'    => ['publish', 'draft', 'pending', 'private'],
                                'posts_per_page' => -1,
                                'orderby'        => 'title',
                                'order'          => 'ASC',
                            ]);
                            foreach ($google_docx_quizzes as $google_docx_quiz) :
                                ?>
                                <option value="<?php echo esc_attr($google_docx_quiz->ID); ?>" <?php selected(absint($this->options['google_docs_import_quiz']), $google_docx_quiz->ID); ?>>
                                    <?php echo esc_html($google_docx_quiz->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </fieldset>
                </td>
            </tr>
            <tr class="google_docs_import_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e('Google DOCX Questions Import Link', 'wn-ld-quiz-import-export'); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e('Enter the questions Google Document URL. Ensure the document is publicly accessible.', 'wn-ld-quiz-import-export'); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e('Google DOCX Questions Import Link', 'wn-ld-quiz-import-export'); ?></span>
                        </legend>
                        <input type="text" id="google_doc_question_url" name="ld_qie_settings[google_doc_question_url]" value="<?php echo esc_attr($this->options['google_doc_question_url']); ?>">
                    </fieldset>
                </td>
            </tr>
            <tr class="google_docs_import_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e('Google DOCX Answers Import Link', 'wn-ld-quiz-import-export'); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e('Enter the answers Google Document URL. Ensure the document is publicly accessible.', 'wn-ld-quiz-import-export'); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e('Google DOCX Answers Import Link', 'wn-ld-quiz-import-export'); ?></span>
                        </legend>
                        <input type="text" id="google_doc_answer_url" name="ld_qie_settings[google_doc_answer_url]" value="<?php echo esc_attr($this->options['google_doc_answer_url']); ?>">
                    </fieldset>
                </td>
            </tr>
            <tr class="google_docs_import_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e('Show the same message for incorrect answer', 'wn-ld-quiz-import-export'); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e('Use the correct-answer message when an imported DOCX question has no separate incorrect-answer message.', 'wn-ld-quiz-import-export'); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e('Show the same message for incorrect answer', 'wn-ld-quiz-import-export'); ?></span>
                        </legend>
                        <label for="google_docs_same_incorrect_message">
                            <input type="checkbox" id="google_docs_same_incorrect_message" name="ld_qie_settings[google_docs_same_incorrect_message]" value="1" <?php checked(true, !empty($this->options['google_docs_same_incorrect_message'])); ?>>
                            <?php esc_html_e('Yes', 'wn-ld-quiz-import-export'); ?>
                        </label>
                    </fieldset>
                </td>
            </tr>
            <tr class="google_docs_import_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e('Points for the correct answer', 'wn-ld-quiz-import-export'); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e('Default points used when the DOCX question does not define its own points.', 'wn-ld-quiz-import-export'); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e('Points for the correct answer', 'wn-ld-quiz-import-export'); ?></span>
                        </legend>
                        <input type="number" min="0" step="any" id="google_docs_correct_answer_points" name="ld_qie_settings[google_docs_correct_answer_points]" value="<?php echo esc_attr($this->options['google_docs_correct_answer_points']); ?>">
                    </fieldset>
                </td>
            </tr>
            <tr class="google_docs_import_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldqie">
                    <?php esc_html_e('Import Google DOCX Now', 'wn-ld-quiz-import-export'); ?>
                    <i class="fas fa-question"></i>
                    <p class="description"><?php esc_html_e('Click this button to import questions and answers from Google DOCX now.', 'wn-ld-quiz-import-export'); ?></p>
                </th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text">
                            <span><?php esc_html_e('Import Google DOCX Now', 'wn-ld-quiz-import-export'); ?></span>
                        </legend>
                        <p class="submit">
                            <input type="button" value="<?php echo esc_attr(esc_html__('Import Scheduled DOCX', 'wn-ld-quiz-import-export') . ' ' . learndash_get_custom_label('Quiz')); ?>" class="button button-primary ld_qie_import_google_docs_button">
                        </p>
                    </fieldset>
                </td>
            </tr>
        </table>
        <table class="form-table">
            <tr valign="top">
                <th class="qst-mrk-tbl-ldqie">
                    <br/>
                    <label for="ld_qie_setting_quiz_post_id"><?php esc_html_e( 'Shortcodes:', 'wn-ld-quiz-import-export' ); ?></label>
                </th>
                <td>
                    <br/>
                    <div class="ldpr-shortcode-box">
                        <code>[ld_quiz_docx_export]</code>
                        <br />
                        <p>
                            <?php esc_html_e('Attributes:', 'wn-ld-quiz-import-export'); ?><br />
                            <?php echo wp_kses_post(__('<strong>quiz_id</strong> (required) : Specify the quiz ID for which the docx export button will be displayed. By default, it will use the current quiz ID.', 'llms-qie')); ?><br />
                            <?php echo wp_kses_post(__('<strong>role</strong> (optional) : Specify the user role for which the docx export button will be displayed. Example values: editor, subscriber, etc.', 'wn-ld-quiz-import-export')); ?><br />
                            <?php echo wp_kses_post(__('<strong>button_text</strong> (optional) : Customize the text displayed on the docx export button. Default is "Export Quiz (DOCX)".', 'wn-ld-quiz-import-export')); ?><br />
                            <?php echo wp_kses_post(__('<strong>button_class</strong> (optional) : Add custom CSS classes to style the docx export button.', 'wn-ld-quiz-import-export')); ?>
                        </p>
                        <p>
                            <?php esc_html_e('Examples:', 'wn-ld-quiz-import-export'); ?><br />
                            <code>[ld_quiz_docx_export quiz_id="123"]</code><br />
                            <code>[ld_quiz_docx_export quiz_id="123" role="editor"]</code><br />
                            <code>[ld_quiz_docx_export quiz_id="123" role="author,subscriber"]</code><br />
                            <code>[ld_quiz_docx_export quiz_id="123" role="editor" button_text="<?php esc_attr_e('Export Quiz (DOCX)', 'wn-ld-quiz-import-export'); ?>" button_class="button button-primary ld-qie-docx-export-button"]</code>
                        </p>
                    </div>
                </td>
            </tr>
        </table>
        <p class="submit">
            <input type="submit" value="<?php esc_attr_e( 'Update Settings', 'wn-ld-quiz-import-export' ); ?>" class="button-primary"/>
        </p>
		<?php wp_nonce_field( 'ld_qie_settings_general', 'ld_qie_settings_general_field' ); ?>
    </form>
</div>
