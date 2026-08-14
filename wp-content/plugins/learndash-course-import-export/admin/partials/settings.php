<?php

/**
 * Plugin Settings
 */

defined( "ABSPATH" ) || exit;

$ldcie_settings    = get_option( '__ldcie_plugin_global_settings', array() );

// Minimum role required to import courses.
$required_capability = isset( $ldcie_settings['required_capability'] ) ? $ldcie_settings['required_capability'] : 'manage_options';

// Publish courses on import.
$publish_course = isset( $ldcie_settings['publish_course'] ) ? $ldcie_settings['publish_course'] : '';

// Add existing lessons and topics
$update_duplicate = isset( $ldcie_settings['update_duplicate'] ) ? $ldcie_settings['update_duplicate'] : '1';

// Check for existing featured image in database
$reuse_existing_featured_image = isset( $ldcie_settings['reuse_existing_featured_image'] ) ? $ldcie_settings['reuse_existing_featured_image'] : '';

// Enable logs and systems information
$ldcie_wp_log = isset( $ldcie_settings['ldcie_wp_log'] ) ? $ldcie_settings['ldcie_wp_log'] : '';

// Enable Google Sheet Import Compatibility
$ldcie_gsi_compatibility = isset( $ldcie_settings['ldcie_gsi_compatibility'] ) ? $ldcie_settings['ldcie_gsi_compatibility'] : '';

// Google Sheet Import Schedule
$google_sheet_import_schedule = isset( $ldcie_settings['google_sheet_import_schedule'] ) ? $ldcie_settings['google_sheet_import_schedule'] : '';

// Google Sheet Import Link
$google_sheet_import_link = isset( $ldcie_settings['google_sheet_import_link'] ) ? $ldcie_settings['google_sheet_import_link'] : '';

// Enable Google Docs DOCX Import Compatibility
$ldcie_gdi_compatibility = isset( $ldcie_settings['ldcie_gdi_compatibility'] ) ? $ldcie_settings['ldcie_gdi_compatibility'] : '';

// Google Docs DOCX Import Schedule
$google_doc_import_schedule = isset( $ldcie_settings['google_doc_import_schedule'] ) ? $ldcie_settings['google_doc_import_schedule'] : '';

// Google Docs Import Link
$google_doc_import_link = isset( $ldcie_settings['google_doc_import_link'] ) ? $ldcie_settings['google_doc_import_link'] : '';

?>
<div class="wrap ldcie-setting wn_wrap ldcie-sttg-panel">
    <form method="post">
        <table class="form-table">
        <!-- ldcie nonce field -->
        <?php wp_nonce_field( "learndash_course_import_export_nonce", "learndash_course_import_export_nonce" ); ?>

            <!-- ldcie user roles allowed -->
            <tr>
                <th scope="row" class="cltb-pd qst-mrk-tbl-ldcie">
                    <label for="ldcie_required_capability"><?php echo esc_html( sprintf( __( 'Minimum role to import %s', 'learndash-course-import-export' ), learndash_get_custom_label_lower('courses') ) ); ?>
                    <i class="fas fa-question"></i>
                    </label>
                    <p class="description">
                        <?php echo esc_html( sprintf( __( 'Select the minimum user role which is allowed to import %s.', 'learndash-course-import-export' ), learndash_get_custom_label_lower('courses') ) ); ?>
                    </p>
                </th>
                <td class="cltb-pd">
                    <select id="ldcie_required_capability" name="required_capability">
                        <option value="manage_options" <?php selected( $required_capability, 'manage_options' ); ?>>
                            <?php esc_html_e( 'Administrator' , 'learndash-course-import-export'); ?>
                        </option>
                        <option value="delete_others_posts" <?php selected( $required_capability, 'delete_others_posts' ); ?>>
                            <?php esc_html_e( 'Editor', 'learndash-course-import-export' ); ?>
                        </option>
                        <option value="publish_posts" <?php selected( $required_capability, 'publish_posts' ); ?>>
                            <?php esc_html_e( 'Author', 'learndash-course-import-export' ); ?>
                        </option>
                    </select>
                </td>
            </tr>

            <!-- ldcie publish course on import -->
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_required_capability"><?php echo esc_html( sprintf( __( 'Publish %s on import', 'learndash-course-import-export' ), learndash_get_custom_label_lower('courses') ) ); ?>
                   <i class="fas fa-question"></i>
                    </label>
 
                    <p class="description">
                        <?php echo esc_html( sprintf( __( ' %s will be publish on importing otherwise the status will be pending.', 'learndash-course-import-export' ), ucfirst( learndash_get_custom_label_lower('courses') ) ) ); ?>
                    </p>
                </th>
                <td class="ldscie-flex-row">
                    <label for="ldcie_publish_course">
                        <input name="publish_course" type="checkbox" value="1" <?php checked(true, $publish_course ); ?> >
                    </label>
                    
                </td>
            </tr>

            <!-- ldcie add existing lesson or topic on import -->
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_required_capability">
                        <?php echo esc_html__( 'Update duplicate lessons or topics on import', 'learndash-course-import-export' ); ?>
                   <i class="fas fa-question"></i>
                    </label>
 
                    <p class="description">
                        <?php echo esc_html__( 'If enabled duplicate lessons or topics will be updated on import.', 'learndash-course-import-export' ); ?>
                    </p>
                </th>
                <td class="ldscie-flex-row">
                    <label for="ldcie_update_duplicate">
                        <input name="update_duplicate" type="checkbox" value="1" <?php checked(true, $update_duplicate ); ?> >
                    </label>
                    
                </td>
            </tr>

            <!-- ldcie search existing image in database on import -->
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_duplicate_featured_image">
                        <?php echo esc_html__( 'Check for existing featured images on Import', 'learndash-course-import-export' ); ?>
                   <i class="fas fa-question"></i>
                    </label>
 
                    <p class="description">
                        <?php echo wp_kses( __( 'Enable this option to check if the featured image already exists in the database from previous imports.<br>', 'learndash-course-import-export' ), array( 'br' => array() ) ); ?>
                        <span class="warning" style="color:red;"><?php echo esc_html__( 'Warning: ', 'learndash-course-import-export' ); ?></span>
                        <?php echo esc_html__( 'Enabling this may slow down the import process.', 'learndash-course-import-export' ); ?>
                    </p>
                </th>
                <td class="ldscie-flex-row">
                    <label for="ldcie_reuse_featured_image">
                        <input name="reuse_existing_featured_image" type="checkbox" value="1" <?php checked(true, $reuse_existing_featured_image ); ?> >
                    </label>
                    
                </td>
            </tr>

            <!-- ldcie enable logs and systems information -->
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_wp_log">
                        <?php echo esc_html__( 'Enable Debug Logs', 'learndash-course-import-export' ); ?>
                   <i class="fas fa-question"></i>
                    </label>
 
                    <p class="description">
                        <?php echo esc_html__( 'Enable this option to generate import debug logs and send to our support team.', 'learndash-course-import-export' ); ?>
                    </p>
                </th>
                <td class="ldscie-flex-row">
                    <label for="ldcie_wp_log">
                        <input name="ldcie_wp_log" type="checkbox" value="1" <?php checked( true, $ldcie_wp_log ); ?> >
                    </label>
                </td>
            </tr>

            <!-- ldcie enable Google Sheet Compatibility -->
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_gsi_compatibility">
                        <?php echo esc_html__( 'Enable Google Sheet Compatibility', 'learndash-course-import-export' ); ?>
                   <i class="fas fa-question"></i>
                    </label> 
                    <p class="description">
                        <?php echo esc_html__( 'Enable this option to import courses from Google Sheet.', 'learndash-course-import-export' ); ?>
                    </p>
                </th>
                <td class="ldscie-flex-row">
                    <label for="ldcie_gsi_compatibility">
                        <input name="ldcie_gsi_compatibility" type="checkbox" value="1" <?php checked( true, $ldcie_gsi_compatibility ); ?>>
                    </label>
                </td>
            </tr>

            <!-- ldcie Google Sheets Schedule -->
            <tr class="google_sheet_schedule_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_wp_log">
                        <?php echo esc_html__( 'Google Sheet Schedule', 'learndash-course-import-export' ); ?>
                   <i class="fas fa-question"></i>
                    </label>
                    <p class="description">
                        <?php echo esc_html__( 'Select google sheet import schedule.', 'learndash-course-import-export' ); ?>
                    </p>
                </th>
                <td class="ldscie-flex-row">
                    <select id="ldcie_google_sheet_import_schedule" name="google_sheet_import_schedule">
                        <option value="">
                            <?php esc_html_e( 'Select schedule', 'learndash-course-import-export' ); ?>
                        </option>
                        <?php
                        // Get WordPress default and custom cron schedules.
                        $schedules = wp_get_schedules();
                        $saved_schedule = $google_sheet_import_schedule;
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
                </td>
            </tr>

            <!-- ldcie Google Sheets link -->
            <tr class="google_sheet_schedule_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_wp_log">
                        <?php echo esc_html__( 'Google Sheet import', 'learndash-course-import-export' ); ?>
                   <i class="fas fa-question"></i>
                    </label>
                    <p class="description">
                        <?php echo esc_html__( 'Google sheet import link.', 'learndash-course-import-export' ); ?>
                    </p>
                </th>
                <td class="ldscie-flex-row">
                    <input type="text" id="google_sheet_import_link" name="google_sheet_import_link" value="<?php echo esc_url( $google_sheet_import_link ); ?>" />
                </td>
            </tr>

            <!-- ldcie import google sheet now -->
            <tr class="google_sheet_schedule_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_import_google_sheet_now">
                        <?php echo esc_html__( 'Import Google Sheet Now', 'learndash-course-import-export' ); ?>
                   <i class="fas fa-question"></i>
                    </label> 
                    <p class="description">
                        <?php echo esc_html__( 'Click this button to import courses from google sheet now.', 'learndash-course-import-export' ); ?>
                    </p>
                </th>
                <td class="ldscie-flex-row">
                    <div class="submit">
                        <input type="submit" name="ldcie_run_import_now" class="button-primary" value="<?php esc_attr_e( 'Import Now', 'learndash-course-import-export' ); ?>">
                    </div>
                </td>
            </tr>

            <!-- ldcie enable Google Docs DOCX Compatibility -->
            <tr>
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_gdi_compatibility">
                        <?php echo esc_html__( 'Enable Google DOCX Compatibility', 'learndash-course-import-export' ); ?>
                        <i class="fas fa-question"></i>
                    </label>
                    <p class="description">
                        <?php echo esc_html__( 'Enable scheduled course, lesson, and topic imports from a Google Doc using the DOCX import format.', 'learndash-course-import-export' ); ?>
                    </p>
                </th>
                <td class="ldscie-flex-row">
                    <label for="ldcie_gdi_compatibility">
                        <input id="ldcie_gdi_compatibility" name="ldcie_gdi_compatibility" type="checkbox" value="1" <?php checked( true, $ldcie_gdi_compatibility ); ?>>
                    </label>
                </td>
            </tr>

            <tr class="google_doc_schedule_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_google_doc_import_schedule">
                        <?php echo esc_html__( 'Google DOCX Schedule', 'learndash-course-import-export' ); ?>
                        <i class="fas fa-question"></i>
                    </label>
                    <p class="description"><?php echo esc_html__( 'Select the Google DOCX import schedule.', 'learndash-course-import-export' ); ?></p>
                </th>
                <td class="ldscie-flex-row">
                    <select id="ldcie_google_doc_import_schedule" name="google_doc_import_schedule">
                        <option value=""><?php esc_html_e( 'Select schedule', 'learndash-course-import-export' ); ?></option>
                        <?php foreach ( wp_get_schedules() as $key => $schedule ) : ?>
                            <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $google_doc_import_schedule, $key ); ?>>
                                <?php echo esc_html( $schedule['display'] ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>

            <tr class="google_doc_schedule_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="google_doc_import_link">
                        <?php echo esc_html__( 'Google DOCX Import', 'learndash-course-import-export' ); ?>
                        <i class="fas fa-question"></i>
                    </label>
                    <p class="description"><?php echo esc_html__( 'Paste a public Google Docs document link.', 'learndash-course-import-export' ); ?></p>
                </th>
                <td class="ldscie-flex-row">
                    <input type="url" id="google_doc_import_link" name="google_doc_import_link" value="<?php echo esc_url( $google_doc_import_link ); ?>" placeholder="https://docs.google.com/document/d/.../edit" />
                </td>
            </tr>

            <tr class="google_doc_schedule_row" style="display:none;">
                <th scope="row" class="qst-mrk-tbl-ldcie">
                    <label for="ldcie_import_google_doc_now">
                        <?php echo esc_html__( 'Import Google DOCX Now', 'learndash-course-import-export' ); ?>
                        <i class="fas fa-question"></i>
                    </label>
                    <p class="description"><?php echo esc_html__( 'Import courses, lessons, and topics from the Google Doc now.', 'learndash-course-import-export' ); ?></p>
                </th>
                <td class="ldscie-flex-row">
                    <div class="submit">
                        <input type="submit" id="ldcie_import_google_doc_now" name="ldcie_run_doc_import_now" class="button-primary" value="<?php esc_attr_e( 'Import Now', 'learndash-course-import-export' ); ?>">
                    </div>
                </td>
            </tr>
        </table>
        <table class="form-table">
            <tr valign="top">
                <th class="qst-mrk-tbl-ldcie">
                    <br/>
                    <label><?php esc_html_e( 'Shortcodes:', 'learndash-course-import-export' ); ?></label>
                </th>
                <td>
                    <br/>
                    <div class="ldcie-shortcode-box">
                        <code>[ldcie_course_export]</code>
                        <br />
                        <p>
                            <?php esc_html_e('Attributes:', 'learndash-course-import-export'); ?><br />
                            <?php echo wp_kses_post(__('<strong>course_id</strong> (required) : Specify the course ID for which the docx export button will be displayed. By default, it will use the current course ID.', 'llms-qie')); ?><br />
                            <?php echo wp_kses_post(__('<strong>role</strong> (optional) : Specify the user role for which the docx export button will be displayed. Example values: editor, subscriber, etc.', 'learndash-course-import-export')); ?><br />
                            <?php echo wp_kses_post(__('<strong>button_text</strong> (optional) : Customize the text displayed on the docx export button. Default is "Export Course (DOCX)".', 'learndash-course-import-export')); ?><br />
                            <?php echo wp_kses_post(__('<strong>button_class</strong> (optional) : Add custom CSS classes to style the docx export button.', 'learndash-course-import-export')); ?>
                        </p>
                        <p>
                            <?php esc_html_e('Examples:', 'learndash-course-import-export'); ?><br />
                            <code>[ldcie_course_export course_id="123"]</code><br />
                            <code>[ldcie_course_export course_id="123" role="editor"]</code><br />
                            <code>[ldcie_course_export course_id="123" role="author,subscriber"]</code><br />
                            <code>[ldcie_course_export course_id="123" role="editor" button_text="<?php esc_attr_e('Export Course (DOCX)', 'learndash-course-import-export'); ?>" button_class="ldcie-course-export-button"]</code>
                        </p>
                    </div>
                </td>
            </tr>
        </table>
        <div class="submit">
            <input type="submit" name="ldcie_save_settings_options" class="button-primary" value="<?php esc_attr_e( 'Update Settings', 'learndash-course-import-export' ); ?>">
        </div>
    </form>
</div>

<script>
    jQuery(document).ready(function($){
        // Show/Hide Google Sheet schedule settings.
        function toggleSchedule() {
            if ($('input[name="ldcie_gsi_compatibility"]').is(':checked')) {
                $('.google_sheet_schedule_row').show();
                $('#ldcie_google_sheet_import_schedule').attr('required', 'required');
                $('#google_sheet_import_link').attr('required', 'required');

            } else {
                $('.google_sheet_schedule_row').hide();
                $('#ldcie_google_sheet_import_schedule').removeAttr('required');
                $('#google_sheet_import_link').removeAttr('required');
            }
        }
        // Run on page load
        toggleSchedule();
        // Run when checkbox changes
        $('input[name="ldcie_gsi_compatibility"]').on('change', function() {
            toggleSchedule();
        });

        function toggleGoogleDocSchedule() {
            var enabled = $('input[name="ldcie_gdi_compatibility"]').is(':checked');
            $('.google_doc_schedule_row').toggle(enabled);
            $('#ldcie_google_doc_import_schedule, #google_doc_import_link').prop('required', enabled);
        }

        toggleGoogleDocSchedule();
        $('input[name="ldcie_gdi_compatibility"]').on('change', toggleGoogleDocSchedule);
    });
</script>
