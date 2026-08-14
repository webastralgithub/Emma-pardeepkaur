<?php

// namespace LDCIE;

if (!defined('ABSPATH')) {
    exit;
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * LearnDash_Course_Export Class.
 */
if (!class_exists('LearnDash_Course_Export_Manager')) {

    class LearnDash_Course_Export_Manager {

        private $plugin_settings;
        private $docx_image_path_cache = [];
        private $docx_temp_files = [];
        private $is_frontend_export = false;

        /**
         * Class Constructor
         */
        public function __construct() {
            add_filter('manage_sfwd-courses_posts_columns', [$this, 'course_post_columns']);
            add_action('manage_posts_custom_column', [$this, 'course_post_columns_data'], 10, 2);
            add_action('admin_init', [$this, 'export_course_from_link']);
            add_filter('bulk_actions-edit-sfwd-courses', [$this, 'ldcie_register_export_bulk_actions']);
            add_filter('handle_bulk_actions-edit-sfwd-courses', [$this, 'ldcie_export_bulk_action_handler'], 10, 3);
            add_shortcode('ldcie_course_export', [$this, 'frontend_export_shortcode']);
            add_action('admin_post_ldcie_frontend_course_export', [$this, 'handle_frontend_course_export']);
            add_action('restrict_manage_posts', [$this, 'render_export_all_courses_button'], 100, 2);
            add_action('admin_post_ldcie_export_all_courses', [$this, 'start_export_all_courses']);
            add_action('admin_post_ldcie_dismiss_all_courses_export', [$this, 'dismiss_export_all_courses_notice']);
            add_action('admin_post_ldcie_download_all_courses_export', [$this, 'download_export_all_courses_file']);
            add_action('admin_notices', [$this, 'render_export_all_courses_notice']);
            add_action('ldcie_export_all_courses_batch', [$this, 'process_export_all_courses_batch']);
            add_action('admin_footer-edit.php', [$this, 'position_export_all_courses_button']);

            // Retrieve and assign the 'ldcie_settings' option to $this->settings.
            $this->plugin_settings = get_option('__ldcie_plugin_global_settings', array());
        }

        /** Option containing the resumable all-courses export state. */
        const ALL_COURSES_EXPORT_OPTION = 'ldcie_all_courses_export_state';

        /** Cron hook used by the resumable all-courses export. */
        const ALL_COURSES_EXPORT_HOOK = 'ldcie_export_all_courses_batch';

        /** Add the all-courses export action to the LearnDash course filters. */
        public function render_export_all_courses_button($post_type, $which = 'top') {
            if ('sfwd-courses' !== $post_type || 'top' !== $which || !current_user_can('edit_courses')) {
                return;
            }

            $state = get_option(self::ALL_COURSES_EXPORT_OPTION, array());
            $running = isset($state['status']) && 'running' === $state['status'];
            $url = wp_nonce_url(
                admin_url('admin-post.php?action=ldcie_export_all_courses'),
                'ldcie_export_all_courses'
            );

            printf(
                '<a class="button ldcie-export-all-courses" style="margin-left:6px;%1$s" href="%2$s"%3$s>%4$s</a>',
                $running ? 'pointer-events:none;opacity:.65;' : '',
                esc_url($url),
                $running ? ' aria-disabled="true"' : '',
                esc_html($running ? __('Export in progress...', 'learndash-course-import-export') : __('Export All Courses', 'learndash-course-import-export'))
            );
        }

        /** Keep the button after WordPress/LearnDash has rendered its filter controls. */
        public function position_export_all_courses_button() {
            global $typenow;
            if ('sfwd-courses' !== $typenow) {
                return;
            }
            ?>
            <script>
                jQuery(function ($) {
                    var $button = $('.tablenav.top .ldcie-export-all-courses').first();
                    var $actions = $('.tablenav.top .actions').first();
                    if ($button.length && $actions.length) {
                        $button.appendTo($actions);
                    }
                });
            </script>
            <?php
        }

        /** Validate an administrator request and start a fresh background export. */
        public function start_export_all_courses() {
            if (!current_user_can('edit_courses')) {
                wp_die(esc_html__('You are not allowed to export courses.', 'learndash-course-import-export'), '', array('response' => 403));
            }

            check_admin_referer('ldcie_export_all_courses');
            $state = get_option(self::ALL_COURSES_EXPORT_OPTION, array());

            // Duplicate clicks must not restart or overwrite an active workbook.
            if (isset($state['status']) && 'running' === $state['status']) {
                wp_safe_redirect(admin_url('edit.php?post_type=sfwd-courses'));
                exit;
            }

            $uploads = wp_upload_dir();
            if (!empty($uploads['error'])) {
                $this->fail_export_all_courses($uploads['error']);
                wp_safe_redirect(admin_url('edit.php?post_type=sfwd-courses'));
                exit;
            }

            $directory = trailingslashit($uploads['basedir']) . 'ldcie-exports';
            if (!wp_mkdir_p($directory) || !is_writable($directory)) {
                $this->fail_export_all_courses(__('The export directory could not be created or is not writable.', 'learndash-course-import-export'));
                wp_safe_redirect(admin_url('edit.php?post_type=sfwd-courses'));
                exit;
            }

            $file_name = 'All LearnDash Courses.xlsx';
            $file_path = trailingslashit($directory) . $file_name;
            $file_url = trailingslashit($uploads['baseurl']) . 'ldcie-exports/' . rawurlencode($file_name);

            // A deliberately started new export replaces the previous completed/failed workbook.
            if (file_exists($file_path)) {
                wp_delete_file($file_path);
                if (file_exists($file_path)) {
                    $this->fail_export_all_courses(__('The previous export file could not be replaced.', 'learndash-course-import-export'));
                    wp_safe_redirect(admin_url('edit.php?post_type=sfwd-courses'));
                    exit;
                }
            }
            if (file_exists($file_path . '.tmp')) {
                wp_delete_file($file_path . '.tmp');
            }

            $state = array(
                'status'         => 'running',
                'file_path'      => $file_path,
                'file_url'       => $file_url,
                'last_course_id' => 0,
                'courses'        => 0,
                'lessons'        => 0,
                'topics'         => 0,
                'total'          => (int) wp_count_posts('sfwd-courses')->publish,
                'started_at'     => time(),
            );
            update_option(self::ALL_COURSES_EXPORT_OPTION, $state, false);
            wp_clear_scheduled_hook(self::ALL_COURSES_EXPORT_HOOK);
            wp_schedule_single_event(time() + 1, self::ALL_COURSES_EXPORT_HOOK);
            spawn_cron(time());

            wp_safe_redirect(admin_url('edit.php?post_type=sfwd-courses'));
            exit;
        }

        /** Process one resumable XLSX batch and schedule the next one when required. */
        public function process_export_all_courses_batch() {
            $state = get_option(self::ALL_COURSES_EXPORT_OPTION, array());
            if (empty($state) || 'running' !== ($state['status'] ?? '')) {
                return;
            }

            // add_option is atomic and prevents overlapping WP-Cron requests writing the same file.
            $lock_time = (int) get_option('ldcie_all_courses_export_lock', 0);
            if ($lock_time && $lock_time < (time() - 10 * MINUTE_IN_SECONDS)) {
                delete_option('ldcie_all_courses_export_lock');
            }
            if (!add_option('ldcie_all_courses_export_lock', time(), '', false)) {
                if (!wp_next_scheduled(self::ALL_COURSES_EXPORT_HOOK)) {
                    wp_schedule_single_event(time() + 30, self::ALL_COURSES_EXPORT_HOOK);
                }
                return;
            }

            try {
                global $wpdb;
                $last_id = (int) $state['last_course_id'];
                $limit = max(1, (int) apply_filters('ldcie_all_courses_export_batch_size', 5));
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Keyset pagination is required for a resumable export.
                $course_ids = array_map('intval', $wpdb->get_col($wpdb->prepare(
                    "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('trash','auto-draft','inherit') AND ID > %d ORDER BY ID ASC LIMIT %d",
                    'sfwd-courses', $last_id, $limit
                )));

                if (empty($course_ids)) {
                    if (!file_exists($state['file_path'])) {
                        $this->append_all_courses_workbook(array(), $state);
                    }
                    $state['status'] = 'complete';
                    $state['completed_at'] = time();
                    update_option(self::ALL_COURSES_EXPORT_OPTION, $state, false);
                    wp_clear_scheduled_hook(self::ALL_COURSES_EXPORT_HOOK);
                    return;
                }

                $this->append_all_courses_workbook($course_ids, $state);
                $state['last_course_id'] = max($course_ids);
                update_option(self::ALL_COURSES_EXPORT_OPTION, $state, false);

                if (!wp_next_scheduled(self::ALL_COURSES_EXPORT_HOOK)) {
                    wp_schedule_single_event(time() + 5, self::ALL_COURSES_EXPORT_HOOK);
                }
            } catch (\Throwable $exception) {
                $this->fail_export_all_courses($exception->getMessage());
            } finally {
                delete_option('ldcie_all_courses_export_lock');
            }
        }

        /** Append a course batch using the same rows and sheets as the normal XLSX export. */
        private function append_all_courses_workbook(array $course_ids, array &$state) {
            $file_path = $state['file_path'];
            $is_new = !file_exists($file_path);
            $spreadsheet = $is_new
                ? new Spreadsheet()
                : \PhpOffice\PhpSpreadsheet\IOFactory::load($file_path);

            if ($is_new) {
                $spreadsheet->getActiveSheet()->setTitle('Courses');
                $spreadsheet->addSheet(new Worksheet($spreadsheet, 'Lessons'));
                $spreadsheet->addSheet(new Worksheet($spreadsheet, 'Topics'));
            }

            $lesson_course_names = array();
            $topic_course_names = array();
            $topic_lesson_names = array();
            if (learndash_is_course_shared_steps_enabled()) {
                $shared = $this->get_shared_lesson_ids($course_ids);
                $lesson_ids = $shared['lesson_ids'];
                $topic_ids = $shared['topic_ids'];
                $lesson_course_names = $shared['lesson_course_names'];
                $topic_course_names = $shared['topic_course_names'];
                $topic_lesson_names = $shared['topic_lesson_names'];
            } else {
                $lesson_ids = $this->get_course_lesson_ids($course_ids);
                $topic_ids = $this->get_course_lesson_topic_ids($course_ids);
            }

            $rows = array(
                'Courses' => $this->get_course_data($course_ids),
                'Lessons' => $this->get_lesson_data($lesson_ids, $lesson_course_names),
                'Topics'  => $this->get_topic_data($topic_ids, $topic_course_names, $topic_lesson_names),
            );

            foreach ($rows as $sheet_name => $sheet_rows) {
                $sheet = $spreadsheet->getSheetByName($sheet_name);
                if ($is_new) {
                    $sheet->fromArray($sheet_rows, null, 'A1');
                    $added = max(0, count($sheet_rows) - 1);
                } else {
                    $existing_ids = array_filter($sheet->rangeToArray('B2:B' . max(2, $sheet->getHighestDataRow()), null, true, false, false));
                    $existing_ids = array_map('intval', array_column($existing_ids, 0));
                    $new_rows = array_values(array_filter(array_slice($sheet_rows, 1), function($row) use ($existing_ids) {
                        return isset($row['course_id'])
                            ? !in_array((int) $row['course_id'], $existing_ids, true)
                            : (isset($row['lesson_id'])
                                ? !in_array((int) $row['lesson_id'], $existing_ids, true)
                                : !in_array((int) ($row['topic_id'] ?? 0), $existing_ids, true));
                    }));
                    if ($new_rows) {
                        $sheet->fromArray($new_rows, null, 'A' . ($sheet->getHighestDataRow() + 1));
                    }
                    $added = count($new_rows);
                }

                $state[strtolower($sheet_name)] = (int) ($state[strtolower($sheet_name)] ?? 0) + $added;
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->setOffice2003Compatibility(true);
            $temporary_path = $file_path . '.tmp';
            $writer->save($temporary_path);
            if (!@copy($temporary_path, $file_path)) {
                @unlink($temporary_path);
                throw new \RuntimeException(__('The XLSX file could not be replaced after writing the current batch.', 'learndash-course-import-export'));
            }
            @unlink($temporary_path);
            $spreadsheet->disconnectWorksheets();
        }

        /** Store a dismissible failure state and stop further batches. */
        private function fail_export_all_courses($message) {
            $state = get_option(self::ALL_COURSES_EXPORT_OPTION, array());
            $state['status'] = 'failed';
            $state['error'] = sanitize_text_field($message);
            update_option(self::ALL_COURSES_EXPORT_OPTION, $state, false);
            wp_clear_scheduled_hook(self::ALL_COURSES_EXPORT_HOOK);
        }

        /** Render the non-dismissible running notice or dismissible terminal notice. */
        public function render_export_all_courses_notice() {
            $state = get_option(self::ALL_COURSES_EXPORT_OPTION, array());
            if (empty($state['status'])) {
                return;
            }

            if ('running' === $state['status']) {
                printf(
                    '<div class="notice notice-info"><p>%s</p></div>',
                    esc_html__('LearnDash courses are being exported in the background. You can continue doing your other actions on the site.', 'learndash-course-import-export')
                );
                return;
            }

            $dismiss_url = wp_nonce_url(
                admin_url('admin-post.php?action=ldcie_dismiss_all_courses_export'),
                'ldcie_dismiss_all_courses_export'
            );
            if ('complete' === $state['status']) {
                $download_url = wp_nonce_url(
                    admin_url('admin-post.php?action=ldcie_download_all_courses_export'),
                    'ldcie_download_all_courses_export'
                );
                $message = sprintf(
                    __('All LearnDash courses have been exported. <a href="%1$s">Download All LearnDash Courses.xlsx</a> <a href="%2$s" style="margin-left:10px">Dismiss</a>', 'learndash-course-import-export'),
                    esc_url($download_url),
                    esc_url($dismiss_url)
                );
                printf('<div class="notice notice-success"><p>%s</p></div>', wp_kses_post($message));
            } elseif ('failed' === $state['status']) {
                $message = sprintf(
                    __('The LearnDash courses export failed: %1$s <a href="%2$s" style="margin-left:10px">Dismiss</a>', 'learndash-course-import-export'),
                    esc_html($state['error'] ?? __('Unknown error.', 'learndash-course-import-export')),
                    esc_url($dismiss_url)
                );
                printf('<div class="notice notice-error"><p>%s</p></div>', wp_kses_post($message));
            }
        }

        /** Serve the completed workbook through an authenticated, nonce-protected request. */
        public function download_export_all_courses_file() {
            if (!current_user_can('edit_courses')) {
                wp_die(esc_html__('You are not allowed to download this export.', 'learndash-course-import-export'), '', array('response' => 403));
            }
            check_admin_referer('ldcie_download_all_courses_export');
            $state = get_option(self::ALL_COURSES_EXPORT_OPTION, array());
            $file_path = isset($state['file_path']) ? wp_normalize_path($state['file_path']) : '';
            $uploads = wp_upload_dir();
            $allowed_directory = trailingslashit(wp_normalize_path($uploads['basedir'])) . 'ldcie-exports/';

            if ('complete' !== ($state['status'] ?? '') ||
                0 !== strpos($file_path, $allowed_directory) ||
                'All LearnDash Courses.xlsx' !== basename($file_path) ||
                !is_readable($file_path)) {
                wp_die(esc_html__('The completed export file could not be found.', 'learndash-course-import-export'), '', array('response' => 404));
            }

            while (ob_get_level()) {
                ob_end_clean();
            }
            nocache_headers();
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="All LearnDash Courses.xlsx"');
            header('Content-Length: ' . filesize($file_path));
            readfile($file_path);

            // The completed download is the terminal step: remove the server file and notice state.
            wp_delete_file($file_path);
            wp_clear_scheduled_hook(self::ALL_COURSES_EXPORT_HOOK);
            delete_option(self::ALL_COURSES_EXPORT_OPTION);
            delete_option('ldcie_all_courses_export_lock');
            exit;
        }

        /** Dismiss a terminal notice and remove any leftover export cron/state. */
        public function dismiss_export_all_courses_notice() {
            if (!current_user_can('edit_courses')) {
                wp_die(esc_html__('You are not allowed to dismiss this notice.', 'learndash-course-import-export'), '', array('response' => 403));
            }
            check_admin_referer('ldcie_dismiss_all_courses_export');
            $state = get_option(self::ALL_COURSES_EXPORT_OPTION, array());
            if ('running' !== ($state['status'] ?? '')) {
                wp_clear_scheduled_hook(self::ALL_COURSES_EXPORT_HOOK);
                delete_option(self::ALL_COURSES_EXPORT_OPTION);
                delete_option('ldcie_all_courses_export_lock');
            }
            wp_safe_redirect(admin_url('edit.php?post_type=sfwd-courses'));
            exit;
        }

        /**
         * Render frontend DOCX course export buttons.
         *
         * Usage: [ldcie_course_export course_id="123" allowed_roles="subscriber,group_leader" docx_label="Export DOCX" class="custom-class"]
         * Administrators are always allowed, regardless of allowed_roles.
         *
         * @param array $atts Shortcode attributes.
         * @return string
         */
        public function frontend_export_shortcode($atts) {
            $atts = shortcode_atts(
				array(
					'course_id' => 0,
					'role'   => '',
					'button_text'   => __( 'Export Course (DOCX)', 'learndash-course-import-export' ),
					'button_class'   => 'ldcie-course-export-button',
				),
				$atts,
				'ldcie_course_export'
			);

			return render_block(
				array(
					'blockName' => 'wooninjas/ldcie-course-export',
					'attrs'     => array(
						'courseId'    => absint( $atts['course_id'] ),
						'roles'       => $atts['role'],
						'label'       => $atts['button_text'],
						'buttonClass' => $atts['button_class'],
					),
				)
			);
        }

        /** Handle a nonce-protected frontend export request. */
        public function handle_frontend_course_export() {
            $course_id = isset($_GET['course_id']) ? absint($_GET['course_id']) : 0;
            $format = isset($_GET['format']) ? sanitize_key(wp_unslash($_GET['format'])) : '';
            $roles_value = isset($_GET['allowed_roles']) ? sanitize_text_field(wp_unslash($_GET['allowed_roles'])) : '';
            $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';

            if (!in_array($format, ['docx'], true) || !$course_id || 'sfwd-courses' !== get_post_type($course_id)) {
                wp_die(esc_html__('Invalid course export request.', 'learndash-course-import-export'), '', ['response' => 400]);
            }

            if (!wp_verify_nonce($nonce, $this->get_frontend_export_nonce_action($course_id, $format, $roles_value))) {
                wp_die(esc_html__('This export link is invalid or has expired.', 'learndash-course-import-export'), '', ['response' => 403]);
            }

            $allowed_roles = $this->normalize_frontend_export_roles($roles_value);

            if (!$this->current_user_can_frontend_export($allowed_roles)) {
                wp_die(esc_html__('You are not allowed to export this course.', 'learndash-course-import-export'), '', ['response' => 403]);
            }

            $this->is_frontend_export = true;
            $this->export_course($format, [$course_id]);
            exit;
        }

        private function normalize_frontend_export_roles($roles) {
            $roles = is_array($roles) ? $roles : preg_split('/[\s,|]+/', (string) $roles, -1, PREG_SPLIT_NO_EMPTY);
            $roles = array_map('sanitize_key', $roles ?: []);
            $roles = array_values(array_unique(array_filter($roles)));
            sort($roles);

            return $roles;
        }

        private function current_user_can_frontend_export(array $allowed_roles) {
            if (!is_user_logged_in()) {
                return false;
            }

            $user = wp_get_current_user();

            if (in_array('administrator', (array) $user->roles, true) or empty(array_filter($allowed_roles))) {
                return true; // if allowed_roles is empty, allow all logged-in users
            }

            return !empty(array_intersect($allowed_roles, (array) $user->roles));
        }

        private function get_frontend_export_nonce_action($course_id, $format, $roles_value) {
            return 'ldcie_frontend_course_export|' . absint($course_id) . '|' . sanitize_key($format) . '|' . $roles_value;
        }

        /**
         * Log an event for importing a post of a specific type.
         *
         * @param string $post_type The post type being imported.
         * @param int    $post_id   The ID of the imported post.
         */
        public function log_event($post_type, $post_id) {
            // Get the title of the post being imported.
            $post = get_post($post_id);
            $post_title = $post->post_title;

            // Prepare the log message.
            $log_title = sprintf(__('Exporting %s', 'learndash-course-import-export'), ucfirst($post_type));
            $log_message = sprintf(__('Exporting %s: %s', 'learndash-course-import-export'), ucfirst($post_type), $post_title);

            // Log the event using LearnDash_Course_Import_Export_WP_Logging::add method.
            LearnDash_Course_Import_Export_WP_Logging::add(
                    $log_title, // Log title.
                    $log_message, // Log message.
                    $post_id, // Post parent.
                    'event'       // Log type.
            );
        }

        /**
         * Add Export column
         *
         * @param $columns
         * @return array
         */
        public function course_post_columns($columns) {
            if (isset($_GET['post_type']) && ( $_GET['post_type'] == 'sfwd-courses' )) {
                $new_columns = array(
                    'export_course' => __('Export Options', 'learndash-course-import-export')
                );
                return array_merge($columns, $new_columns);
            }
            return $columns;
        }

        /**
         * Add export button to Courses
         *
         * @param $column
         * @param $post_id
         */
        public function course_post_columns_data($column, $post_id) {
            if (isset($_GET['post_type']) && ( $_GET['post_type'] == 'sfwd-courses' )) {
                switch ($column) {
                    case 'export_course':
                        $this->get_export_button($post_id, 'xls');
                        $this->get_export_button($post_id, 'xlsx');
                        $this->get_export_button($post_id, 'json');
                        $this->get_export_button($post_id, 'docx');
                        break;
                }
            }
        }

        /**
         * Render Export Button
         *
         * @param int    $post_id
         * @param string $export_type
         */
        private function get_export_button($post_id, $export_type) {
            global $post;
            $query_arg = 'course_export_' . $export_type;
            $download_url = add_query_arg(array('post_type' => $post->post_type, $query_arg => true, 'c_post_id' => $post_id), admin_url());
            echo sprintf('<a href="%s" class="button button-primary" style="margin-right: 5px;">%s</a>', esc_url($download_url), esc_html(strtoupper($export_type)));
        }

        /**
         * Export XLS button HTML (deprecated/retained for safety)
         *
         * @param $post_id
         */
        public function get_export_xls_button($post_id) {
            $this->get_export_button($post_id, 'xls');
        }

        /**
         * Export XLSX button HTML (deprecated/retained for safety)
         *
         * @param $post_id
         */
        public function get_export_xlsx_button($post_id) {
            $this->get_export_button($post_id, 'xlsx');
        }

        /**
         * Export JSON button HTML (deprecated/retained for safety)
         *
         * @param $post_id
         */
        public function get_export_json_button($post_id) {
            $this->get_export_button($post_id, 'json');
        }

        /**
         * Add a new action button in bottom bar
         *
         * @param $which
         * @return none
         */
        public function admin_course_list_top_bar_button($which) {
            global $typenow;
            if ('sfwd-courses' === $typenow && 'bottom' === $which) {
                echo '<div class="alignleft actions"><a href="admin.php?page=ldcie-quiz-import" class="button action">' . esc_html__( 'Import Courses', 'learndash-course-import-export' ) . '</a></div>';
            }
        }

        /**
         * Add a new action in bulk export
         *
         * @param $bulk_actions
         * @return array
         */
        public function ldcie_register_export_bulk_actions($bulk_actions) {
            if (isset($_GET['post_type']) && ( $_GET['post_type'] == 'sfwd-courses' )) {
                $bulk_actions['ldcie_bulk_export_xls'] = __('Export course as XLS', 'learndash-course-import-export');
                $bulk_actions['ldcie_bulk_export_xlsx'] = __('Export course as XLSX', 'learndash-course-import-export');
                $bulk_actions['ldcie_bulk_export_json'] = __('Export course as JSON', 'learndash-course-import-export');
                $bulk_actions['ldcie_bulk_export_docx'] = __('Export course as DOCX', 'learndash-course-import-export');
                return $bulk_actions;
            }
            return $bulk_actions;
        }

        /**
         * Handle bulk export action for courses.
         *
         * @param string $redirect_to The URL to redirect to after the action.
         * @param string $doaction The action being performed.
         * @param array $post_ids The IDs of the posts to be exported.
         * @return string Updated URL to redirect to after the action.
         */
        public function ldcie_export_bulk_action_handler($redirect_to, $doaction, $post_ids) {
            // Check if the action is not related to bulk export.
            if ($doaction !== 'ldcie_bulk_export_xls' && $doaction !== 'ldcie_bulk_export_xlsx' && $doaction !== 'ldcie_bulk_export_json' && $doaction !== 'ldcie_bulk_export_docx') {
                return $redirect_to;
            }

            // Perform the appropriate export action.
            if ($doaction == 'ldcie_bulk_export_xls') {
                $this->export_course('xls', $post_ids);
            } elseif ($doaction == 'ldcie_bulk_export_xlsx') {
                $this->export_course('xlsx', $post_ids);
            } elseif ($doaction == 'ldcie_bulk_export_json') {
                $this->export_course('json', $post_ids);
            } elseif ($doaction == 'ldcie_bulk_export_docx') {
                $this->export_course('docx', $post_ids);
            }

            // Update the redirect URL with export information.
            $redirect_to = add_query_arg('bulk_courses_export', count($post_ids), $redirect_to);
            return $redirect_to;
        }

        /**
         * Handle course export based on query parameters.
         */
        public function export_course_from_link() {
            if (isset($_REQUEST['course_export_xls']) && $_REQUEST['course_export_xls'] == '1' && isset($_REQUEST['c_post_id'])) {
                $c_post_id = intval($_REQUEST['c_post_id']);
                $this->export_course('xls', array($c_post_id));
            } elseif (isset($_REQUEST['course_export_xlsx']) && $_REQUEST['course_export_xlsx'] == '1' && isset($_REQUEST['c_post_id'])) {
                $c_post_id = intval($_REQUEST['c_post_id']);
                $this->export_course('xlsx', array($c_post_id));
            } elseif (isset($_REQUEST['course_export_json']) && $_REQUEST['course_export_json'] == '1' && isset($_REQUEST['c_post_id'])) {
                $c_post_id = intval($_REQUEST['c_post_id']);
                $this->export_course('json', array($c_post_id));
            } elseif (isset($_REQUEST['course_export_docx']) && $_REQUEST['course_export_docx'] == '1' && isset($_REQUEST['c_post_id'])) {
                $c_post_id = intval($_REQUEST['c_post_id']);
                $this->export_course('docx', array($c_post_id));
            }
        }

        /**
         * Get categories associated with a post.
         *
         * @param int    $post_id   The ID of the post.
         * @param string $taxonomy  The taxonomy to retrieve categories from.
         * @return array|string  An array of category names or an empty string.
         */
        public function get_post_categories($post_id, $taxonomy) {
            if (false !== strpos($taxonomy, 'category') || 'category' === $taxonomy) {
                $taxonomies = array_unique(array($taxonomy, 'category'));
            } elseif (false !== strpos($taxonomy, 'tag') || 'post_tag' === $taxonomy) {
                $taxonomies = array_unique(array($taxonomy, 'post_tag'));
            } else {
                $taxonomies = array($taxonomy);
            }

            $term_ids = wp_get_object_terms($post_id, $taxonomies, array('fields' => 'ids'));

            if (empty($term_ids) || is_wp_error($term_ids)) {
                return '';
            }

            return Learndash_Course_Import_Export_Helper::ld_course_import_export_category_format_term_ids($term_ids, $taxonomy);
        }

        private function get_course_data($ids) {

            $header_row_courses = array(
                'post_type' => __('Type', 'learndash-course-import-export'),
                'course_id' => __('Course ID', 'learndash-course-import-export'),
                'category' => __('Category', 'learndash-course-import-export'),
                'tag' => __('Tag', 'learndash-course-import-export'),
                'course_title' => __('Title', 'learndash-course-import-export'),
                'course_content' => __('Content', 'learndash-course-import-export'),
                'course_image' => __('Course Image', 'learndash-course-import-export'),
                'course_sections' => __('Course Sections', 'learndash-course-import-export'),
            );

            $course_meta_keys = Learndash_Course_Import_Export_Helper::get_course_meta_keys();
            $elementer_meta_keys = $this->getElementorKeys();
            $merged_data = array_merge($header_row_courses, $course_meta_keys, $elementer_meta_keys);
            $data_rows_courses[] = $merged_data;

            foreach ($ids as $i => $course_id) {
                // Retrieve post object
                $post = get_post($course_id);
                $course_section = !empty(get_post_meta($course_id, 'course_sections', true)) ? get_post_meta($course_id, 'course_sections', true) : '';

                // Get course data
                $course_data = $this->get_learndash_course_price_format($course_id);
                $course_material = $this->get_learndash_course_material($course_id);
                $course_meta = get_post_meta($course_id, '_sfwd-courses', true);
                $elementor_meta_arr = $this->export_elementor_meta($course_id);
                $ld_post = 'sfwd-courses_';

                // Create an array to hold course-specific data
                $rows_courses_data = array(
                    'post_type' => learndash_get_post_type_key('sfwd-courses'),
                    'course_id' => $course_id,
                    'category' => $this->get_post_categories($course_id, 'ld_course_category'),
                    'tag' => $this->get_post_categories($course_id, 'ld_course_tag'),
                    'course_title' => $post->post_title,
                    'course_content' => $post->post_content,
                    'course_image' => get_the_post_thumbnail_url($course_id, 'post-thumbnail'),
                    'course_sections' => $course_section
                        // 'course_type' => $course_data,
                );

                // Get Course meta keys
                $rows_courses_meta_data = Learndash_Course_Import_Export_Helper::get_course_settings();

                // Extract and sanitize course-specific metadata
                $rows_courses_general_data = array();
                foreach ($rows_courses_meta_data as $key => $value) {
                    $meta_key = $ld_post . $value;
                    if (isset($course_meta[$meta_key])) {
                        if ('course_prerequisite' === $value) {
                            $rows_courses_general_data[$value] = $this->check_if_prerequisite($course_meta[$meta_key]);
                        } else {
                            $rows_courses_general_data[$value] = $this->sanitize_keys($course_meta[$meta_key]);
                        }
                    } else {
                        $rows_courses_general_data[$value] = '';
                    }
                }

                if ('1' === $this->plugin_settings['ldcie_wp_log']) {
                    $this->log_event('course', $course_id);
                }

                // Combine data and metadata into the final array

                $data_rows_courses[] = array_merge($rows_courses_data, $rows_courses_general_data, $elementor_meta_arr);
            }


            // Return Course data that will be exported
            return $data_rows_courses;
        }

        
        function export_elementor_meta($post_id) {
            if (!function_exists('is_plugin_active')) {
                include_once( ABSPATH . 'wp-admin/includes/plugin.php' );
            }

            global $wpdb;

            $new_arr = [];
            $e_new_arr = [];
            $b_new_arr = [];

            if (is_plugin_active('elementor/elementor.php')) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query needed for plugin compatibility.
                $data = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->postmeta} WHERE post_id = %d AND (meta_key LIKE %s)",
                        absint( $post_id ),
                        '%_elementor%'
                    )
                );
                
                if (empty($data)){
                    $keys = $this->getElementorKeys('elementor');

                    foreach ($keys as $key => $value) {
                        $e_new_arr[$key] = '';
                    }
                } else {
                    $arr = [];

                    foreach ($data as $key => $value) {
                        $arr[$value->meta_key] = $value->meta_value;
                    }

                    $keys = $this->getElementorKeys('elementor');
                    foreach ($keys as $key => $value) {
                        if(isset( $arr[$key]) ){
                            $e_new_arr[$key] = $arr[$key];
                        } else {
                            $e_new_arr[$key] = '';
                        }
                    }
                }

            }
            
            if (is_plugin_active( 'beaver-builder-lite-version/fl-builder.php' ) || is_plugin_active( 'bb-plugin/fl-builder.php' )) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query needed for plugin compatibility.
                $data1 = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->postmeta} WHERE post_id = %d AND (meta_key LIKE %s)",
                        absint( $post_id ),
                        '%_fl_builder%'
                    )
                );

                if(empty($data1)){
                    $keys = $this->getElementorKeys('beaver');

                    foreach ($keys as $key => $value) {
                        $b_new_arr[$key] = '';
                    }
                } else {
                    $arr = [];

                    foreach ($data1 as $key => $value) {

                        $arr[$value->meta_key] = $value->meta_value;
                    }

                    $keys = $this->getElementorKeys('beaver');

                    foreach ($keys as $key => $value) {
                        if(isset( $arr[$key]) ){
                            $meta_value = $arr[$key];
                            $meta_length = strlen($meta_value);
                            // Check if meta value exceeds 32,000 characters and split into chunks
                            if ($meta_length > 32000 && $key == '_fl_builder_data') {
                                $chunked_values = str_split($meta_value, 32000);
                                foreach ($chunked_values as $index => $chunk) {
                                    if($index == 0){
                                        $b_new_arr[$key] = $chunk;
                                    } else {
                                        $b_new_arr[$key . '_' . ($index)] = $chunk;
                                    }
                                }
                                // If fewer than 4 chunks, fill remaining parts with empty values
                                for ($i = count($chunked_values); $i <= 10; $i++) {
                                    $b_new_arr[$key . '_' . $i] = '';  // Fill remaining keys with empty strings
                                }
                            } else {
                                // If data is less than 32,000, no need to split
                                $b_new_arr[$key] = $meta_value;
                                if ($key == '_fl_builder_data'){
                                    // Fill other related keys with empty strings
                                    for ($i = 1; $i <= 10; $i++) {
                                        $b_new_arr[$key . '_' . $i] = '';  // Fill _1, _2, _3, _4 with empty strings
                                    }
                                }
                            }
                        } elseif ( $key == '_fl_builder_data_settings' ){
                            $b_new_arr[$key] = 'O:8:"stdClass":2:{s:3:"css";s:0:"";s:2:"js";s:0:"";}';
                        }
                    }
                }

            }

            $new_arr = array_merge($e_new_arr, $b_new_arr);
            return $new_arr;
        }

        
        function getElementorKeys($plugin = 'both') {
            if (!function_exists('is_plugin_active')) {
                include_once( ABSPATH . 'wp-admin/includes/plugin.php' );
            }
            $elementor_meta_keys = [];
            if ($plugin === 'both' || $plugin === 'elementor') {
                if (is_plugin_active('elementor/elementor.php')) {
                    $elementor_meta_keys = [
                        '_elementor_edit_mode' => __('_elementor_edit_mode', 'learndash-course-import-export'),
                        '_elementor_template_type' => __('_elementor_template_type', 'learndash-course-import-export'),
                        '_elementor_version' => __('_elementor_version', 'learndash-course-import-export'),
                        '_elementor_pro_version' => __('_elementor_pro_version', 'learndash-course-import-export'),
                        '_wp_page_template' => __('_wp_page_template', 'learndash-course-import-export'),
                        '_elementor_data' => __('_elementor_data', 'learndash-course-import-export'),
                        '_elementor_page_assets' => __('_elementor_page_assets', 'learndash-course-import-export'),
                        '_elementor_controls_usage' => __('_elementor_controls_usage', 'learndash-course-import-export'),
                    ];
                }
            }
            
            $beaver_builder_meta_keys = [];
            if ($plugin === 'both' || $plugin === 'beaver') {
                if (is_plugin_active( 'beaver-builder-lite-version/fl-builder.php' ) || is_plugin_active( 'bb-plugin/fl-builder.php' )) {
                    $beaver_builder_meta_keys = [
                        '_fl_builder_data' => __('_fl_builder_data', 'learndash-course-import-export'),
                        '_fl_builder_data_1' => __('_fl_builder_data_1', 'learndash-course-import-export'),
                        '_fl_builder_data_2' => __('_fl_builder_data_2', 'learndash-course-import-export'),
                        '_fl_builder_data_3' => __('_fl_builder_data_3', 'learndash-course-import-export'),
                        '_fl_builder_data_4' => __('_fl_builder_data_4', 'learndash-course-import-export'),
                        '_fl_builder_data_5' => __('_fl_builder_data_5', 'learndash-course-import-export'),
                        '_fl_builder_data_6' => __('_fl_builder_data_6', 'learndash-course-import-export'),
                        '_fl_builder_data_7' => __('_fl_builder_data_7', 'learndash-course-import-export'),
                        '_fl_builder_data_8' => __('_fl_builder_data_8', 'learndash-course-import-export'),
                        '_fl_builder_data_9' => __('_fl_builder_data_9', 'learndash-course-import-export'),
                        '_fl_builder_data_10' => __('_fl_builder_data_10', 'learndash-course-import-export'),
                        '_fl_builder_data_settings' => __('_fl_builder_data_settings', 'learndash-course-import-export'),
                        '_fl_builder_enabled' => __('_fl_builder_enabled', 'learndash-course-import-export'),
                        // '_fl_builder_history_position' => __('_fl_builder_history_position', 'learndash-course-import-export'),
                        // '_fl_builder_draft' => __('_fl_builder_draft', 'learndash-course-import-export'),
                        // '_fl_builder_draft_settings' => __('_fl_builder_draft_settings', 'learndash-course-import-export'),
                    ];
                }
            }

            // Return based on the plugin type
            if ($plugin === 'elementor') {
                return $elementor_meta_keys;
            } elseif ($plugin === 'beaver') {
                return $beaver_builder_meta_keys;
            } else {
                return array_merge($elementor_meta_keys, $beaver_builder_meta_keys);
            }
        }

        function elementormeta_decode($string) {
            $rows = explode("<!-elementormeta_row>", $string);
            foreach ($rows as $key => $value) {
                $cols = explode("<!-elementormeta_value>", $value);
            }
        }

        private function get_lesson_data($lesson_ids, $lesson_course_names) {
            $header_row_lessons = array(
                'post_type' => __('Type', 'learndash-course-import-export'),
                'lesson_id' => __('Lesson ID', 'learndash-course-import-export'),
                'category' => __('Category', 'learndash-course-import-export'),
                'tag' => __('Tag', 'learndash-course-import-export'),
                'lesson_title' => __('Title', 'learndash-course-import-export'),
                'lesson_content' => __('Content', 'learndash-course-import-export'),
                'lesson_image' => __('lesson Image', 'learndash-course-import-export'),
                'course_title' => __('Course', 'learndash-course-import-export'),
                'shared_course' => __('Shared Course', 'learndash-course-import-export'),
            );

            $lesson_meta = Learndash_Course_Import_Export_Helper::get_lesson_meta_keys();
            $elementer_meta_keys = $this->getElementorKeys();
            $merged_data = array_merge($header_row_lessons, $lesson_meta, $elementer_meta_keys);
            $data_rows_lessons[] = $merged_data;

            foreach ($lesson_ids as $key => $lesson_id) {

                $lesson_post = get_post($lesson_id);

                $lesson_data = get_post_meta($lesson_id, '_sfwd-lessons', true);

                $ld_post = 'sfwd-lessons_';

                $shared_course = '';
                if (learndash_is_course_shared_steps_enabled()) {
                    $shared_course = isset($lesson_course_names[$lesson_id]) ? $lesson_course_names[$lesson_id] : '';
                }

                $course_id = isset($lesson_data['sfwd-lessons_course']) ? $lesson_data['sfwd-lessons_course'] : '';
                
                if (!empty($course_id)) {
                    $course_post = get_post($course_id);
                    $course_title = $course_post->post_title;
                } else {
                    $course_title = $shared_course;
                }
                $elementor_meta_arr = $this->export_elementor_meta($lesson_id);
                $rows_lessons_data = array(
                    'post_type' => learndash_get_post_type_key('sfwd-lessons'),
                    'lesson_id' => $lesson_id,
                    'category' => $this->get_post_categories($lesson_id, 'ld_lesson_category'),
                    'tag' => $this->get_post_categories($lesson_id, 'ld_lesson_tag'),
                    'lesson_title' => $lesson_post->post_title,
                    'lesson_content' => $lesson_post->post_content,
                    'lesson_image' => get_the_post_thumbnail_url($lesson_post->ID, 'post-thumbnail'),
                    'course_title' => $course_title,
                    'shared_course' => learndash_is_course_shared_steps_enabled() ? $shared_course : '',
                );

                // Get Lesson meta keys
                $rows_lessons_meta_data = Learndash_Course_Import_Export_Helper::get_lesson_settings();

                // Extract and sanitize lesson-specific metadata
                $rows_lessons_general_data = array();
                foreach ($rows_lessons_meta_data as $key => $value) {
                    $meta_key = $ld_post . $value;
                    if (isset($lesson_data[$meta_key])) {
                        $rows_lessons_general_data[$value] = $this->sanitize_keys($lesson_data[$meta_key]);
                    } else {
                        $rows_lessons_general_data[$value] = '';
                    }
                }

                if ('1' === $this->plugin_settings['ldcie_wp_log']) {
                    $this->log_event('lesson', $lesson_id);
                }

                $data_rows_lessons[] = array_merge($rows_lessons_data, $rows_lessons_general_data, $elementor_meta_arr);
            }
            return $data_rows_lessons;
        }


        private function get_topic_data($topic_ids, $topic_course_names, $topic_lesson_names) {

            $header_row_topics = array(
                'post_type' => __('Type', 'learndash-course-import-export'),
                'topic_id' => __('Topic ID', 'learndash-course-import-export'),
                'category' => __('Category', 'learndash-course-import-export'),
                'tag' => __('Tag', 'learndash-course-import-export'),
                'topic_title' => __('Title', 'learndash-course-import-export'),
                'topic_content' => __('Content', 'learndash-course-import-export'),
                'topic_image' => __('Topic Image', 'learndash-course-import-export'),
                'course_title' => __('Course', 'learndash-course-import-export'),
                'lesson_title' => __('Lesson', 'learndash-course-import-export'),
                'shared_course' => __('Shared Course', 'learndash-course-import-export'),
                'shared_lesson' => __('Shared Lesson', 'learndash-course-import-export'),
            );

            $topic_meta = Learndash_Course_Import_Export_Helper::get_topic_meta_keys();
            $elementer_meta_keys = $this->getElementorKeys();
            $merged_data = array_merge($header_row_topics, $topic_meta, $elementer_meta_keys);
            $data_rows_topics[] = $merged_data;

            foreach ($topic_ids as $key => $topic_id) {

                $topic_post = get_post($topic_id);
                $topic_title = $topic_post->post_title;
                $topic_data = get_post_meta($topic_id, '_sfwd-topic', true);
                $ld_post = 'sfwd-topic_';

                if (learndash_is_course_shared_steps_enabled()) {
                    $shared_course_title = isset($topic_course_names[$topic_id]) ? $topic_course_names[$topic_id] : '';
                    $shared_lesson_title = isset($topic_lesson_names[$topic_id]) ? $topic_lesson_names[$topic_id] : '';
                }

                // $course_title = isset( $topic_data['sfwd-topic_course'] ) ? get_the_title($topic_data['sfwd-topic_course']) : '';
                // $lesson_title = isset( $topic_data['sfwd-topic_lesson'] ) ? get_the_title($topic_data['sfwd-topic_lesson']) : '';

                $course_id = isset($topic_data['sfwd-topic_course']) ? $topic_data['sfwd-topic_course'] : '';
                if (!empty($course_id)) {
                    $course_post = get_post($course_id);
                    $course_title = $course_post->post_title;
                } else {
                    $course_title = '';
                }

                $lesson_id = isset($topic_data['sfwd-topic_lesson']) ? $topic_data['sfwd-topic_lesson'] : '';
                if (!empty($lesson_id)) {
                    $lesson_post = get_post($lesson_id);
                    $lesson_title = $lesson_post->post_title;
                } else {
                    $lesson_title = '';
                }

                $elementor_meta_arr = $this->export_elementor_meta($topic_id);

                $rows_topics_data = array(
                    'post_type' => learndash_get_post_type_key('sfwd-topic'),
                    'topic_id' => $topic_id,
                    'category' => $this->get_post_categories($topic_id, 'ld_topic_category'),
                    'tag' => $this->get_post_categories($topic_id, 'ld_topic_tag'),
                    'topic_title' => $topic_title,
                    'topic_content' => $topic_post->post_content,
                    'topic_image' => get_the_post_thumbnail_url($topic_post->ID, 'post-thumbnail'),
                    'course_title' => $course_title,
                    'lesson_title' => $lesson_title,
                    'shared_course' => learndash_is_course_shared_steps_enabled() ? $shared_course_title : '',
                    'shared_lesson' => learndash_is_course_shared_steps_enabled() ? $shared_lesson_title : '',
                );

                // Get Lesson meta keys
                $rows_topics_meta_data = Learndash_Course_Import_Export_Helper::get_topic_settings();

                // Extract and sanitize topic-specific metadata
                $rows_topics_general_data = array();
                foreach ($rows_topics_meta_data as $key => $value) {
                    $meta_key = $ld_post . $value;
                    if (isset($topic_data[$meta_key])) {
                        $rows_topics_general_data[$value] = $this->sanitize_keys($topic_data[$meta_key]);
                    } else {
                        $rows_topics_general_data[$value] = '';
                    }
                }

                if ('1' === $this->plugin_settings['ldcie_wp_log']) {
                    $this->log_event('topic', $topic_id);
                }

                $data_rows_topics[] = array_merge($rows_topics_data, $rows_topics_general_data, $elementor_meta_arr);
            }
            return $data_rows_topics;
        }

        /**
         * Convert a 2D array (first row header mapping, subsequent rows data)
         * to a list of associative arrays matching importer expectations.
         *
         * @param array $data_2d The 2D array.
         * @return array List of associative arrays.
         */
        private function convert_2d_array_to_associative($data_2d) {
            if (!is_array($data_2d) || count($data_2d) <= 1) {
                return [];
            }
            
            $header_row = $data_2d[0];
            $result = [];
            
            $data_rows_count = count($data_2d);
            for ($i = 1; $i < $data_rows_count; $i++) {
                $row = $data_2d[$i];
                $assoc_row = [];
                foreach ($row as $internal_key => $val) {
                    if (isset($header_row[$internal_key])) {
                        $label = $header_row[$internal_key];
                        $json_key = strtolower(preg_replace('/\s+/', '_', trim($label)));
                        $assoc_row[$json_key] = $val;
                    } else {
                        $assoc_row[$internal_key] = $val;
                    }
                }
                $result[] = $assoc_row;
            }
            return $result;
        }

        /**
         * Export quiz in XLS/XLSX/JSON format
         */
        public function export_course($exp_type, $ids) {
            if (!isset($exp_type) || !isset($ids)) {
                return;
            }

            if ($exp_type === 'docx') {
                if (!class_exists('\PhpOffice\PhpWord\PhpWord')) {
                    wp_die('PHPWord library not found. Please run "composer require phpoffice/phpword" in the plugin directory.');
                }

                if (count($ids) > 1) {
                    $this->export_courses_docx_zip($ids);
                }

                \PhpOffice\PhpWord\Settings::setTempDir(get_temp_dir());
                $previous_output_escaping = method_exists('\PhpOffice\PhpWord\Settings', 'isOutputEscapingEnabled')
                    ? \PhpOffice\PhpWord\Settings::isOutputEscapingEnabled()
                    : false;

                if (method_exists('\PhpOffice\PhpWord\Settings', 'setOutputEscapingEnabled')) {
                    \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);
                }

                $phpWord = new \PhpOffice\PhpWord\PhpWord();
                $phpWord->setDefaultFontName('Calibri');
                $phpWord->setDefaultFontSize(11);

                $this->add_docx_base_styles($phpWord);

                $section = $phpWord->addSection([
                    'marginLeft'   => 900,
                    'marginRight'  => 900,
                    'marginTop'    => 700,
                    'marginBottom' => 700,
                ]);

                $this->add_courses_to_docx($phpWord, $section, $ids);

                $filename = $this->is_frontend_export
                    ? $this->get_course_export_filename($ids, 'docx')
                    : 'course-' . date('Y-m-d_H-i-s') . '.docx';

                while (ob_get_level()) {
                    ob_end_clean();
                }

                header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
                header(sprintf('Content-Disposition: attachment; filename="%s"', $filename));
                header('Cache-Control: max-age=0');
                header('Pragma: public');

                if (ob_get_length()) {
                    ob_clean();
                }

                try {
                    $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
                    $writer->save('php://output');
                } finally {
                    \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled($previous_output_escaping);
                    $this->cleanup_docx_temp_files();
                }
                exit;

                // header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
                // header(sprintf('Content-Disposition: attachment; filename="%s"', $filename));
                // header('Cache-Control: max-age=0');
                // header('Pragma: public');

                // if (ob_get_length()) {
                //     ob_clean();
                // }

                // $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
                // $writer->save('php://output');
                // exit;
            }

            if ($exp_type === 'json') {
                $data_rows_courses = $this->get_course_data($ids);
                
                $lesson_course_names = [];
                $topic_course_names = [];
                $topic_lesson_names = [];

                if (learndash_is_course_shared_steps_enabled()) {
                    $shared_post_data = $this->get_shared_lesson_ids($ids);
                    $lesson_ids = $shared_post_data['lesson_ids'];
                    $topic_ids = $shared_post_data['topic_ids'];
                    $lesson_course_names = $shared_post_data['lesson_course_names'];
                    $topic_course_names = $shared_post_data['topic_course_names'];
                    $topic_lesson_names = $shared_post_data['topic_lesson_names'];
                } else {
                    $lesson_ids = $this->get_course_lesson_ids($ids);
                    $topic_ids = $this->get_course_lesson_topic_ids($ids);
                }

                $data_rows_lessons = $this->get_lesson_data($lesson_ids, $lesson_course_names);
                $data_rows_topics = $this->get_topic_data($topic_ids, $topic_course_names, $topic_lesson_names);

                $courses_json = $this->convert_2d_array_to_associative($data_rows_courses);
                $lessons_json = $this->convert_2d_array_to_associative($data_rows_lessons);
                $topics_json = $this->convert_2d_array_to_associative($data_rows_topics);

                $output_data = [
                    'courses' => $courses_json,
                    'lessons' => $lessons_json,
                    'topics' => $topics_json,
                ];

                $filename = 'course-' . date('Y-m-d h-i-s') . '.json';
                
                header('Content-Type: application/json; charset=utf-8');
                header(sprintf('Content-Disposition: attachment; filename="%s"', $filename));
                header('Cache-Control: max-age=0');

                // Update exports total
                $exports_total = get_option('ld_course_exports_total');
                if (intval($exports_total) == 0 || empty($exports_total)) {
                    $exports_total = 1;
                } else {
                    $exports_total += count($ids);
                }
                update_option('ld_course_exports_total', $exports_total);

                ob_clean();
                echo json_encode($output_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }

            // Create a PHPExcel object
            $spreadsheet = new Spreadsheet();

            // Set active sheet
            $spreadsheet->setActiveSheetIndex(0);
            $spreadsheet->getActiveSheet()->setTitle(addslashes('Courses'));

            $data_rows_courses = array();
            $data_rows_lessons = array();
            $data_rows_topics = array();

            // Create sheets for Lessons and Topics
            $lesson_sheet = new Worksheet($spreadsheet, addslashes('Lessons'));
            $spreadsheet->addSheet($lesson_sheet);

            $topic_sheet = new Worksheet($spreadsheet, addslashes('Topics'));
            $spreadsheet->addSheet($topic_sheet);

            $lesson_course_names = [];
            $topic_course_names = [];
            $topic_lesson_names = [];

            // Determine whether shared steps are enabled
            if (learndash_is_course_shared_steps_enabled()) {
                $shared_post_data = $this->get_shared_lesson_ids($ids);
                $lesson_ids = $shared_post_data['lesson_ids'];

                $topic_ids = $shared_post_data['topic_ids'];
                $lesson_course_names = $shared_post_data['lesson_course_names'];

                $topic_course_names = $shared_post_data['topic_course_names'];
                $topic_lesson_names = $shared_post_data['topic_lesson_names'];
            } else {
                $lesson_ids = $this->get_course_lesson_ids($ids);

                $topic_ids = $this->get_course_lesson_topic_ids($ids);
            }

            // Retrieve data for Courses, Lessons, and Topics
            if (count($data_rows_courses) == 0) {
                $data_rows_courses = $this->get_course_data($ids);
            }

            if (count($data_rows_lessons) == 0) {
                $data_rows_lessons = $this->get_lesson_data($lesson_ids, $lesson_course_names);
            }

            if (count($data_rows_topics) == 0) {
                $data_rows_topics = $this->get_topic_data($topic_ids, $topic_course_names, $topic_lesson_names);
            }

            // Set data in the sheets
            $spreadsheet->setActiveSheetIndexByName('Courses');
            $spreadsheet->getActiveSheet()->fromArray($data_rows_courses);
            // Set each column size to auto
            for ($i = 'A'; $i != $spreadsheet->getActiveSheet()->getHighestColumn(); $i++) {
                $spreadsheet->getActiveSheet()->getColumnDimension($i)->setAutoSize(true);
            }

            $spreadsheet->setActiveSheetIndexByName('Lessons');
            $spreadsheet->getActiveSheet()->fromArray($data_rows_lessons);
            // Set each column size to auto
            for ($i = 'A'; $i != $spreadsheet->getActiveSheet()->getHighestColumn(); $i++) {
                $spreadsheet->getActiveSheet()->getColumnDimension($i)->setAutoSize(true);
            }

            $spreadsheet->setActiveSheetIndexByName('Topics');
            $spreadsheet->getActiveSheet()->fromArray($data_rows_topics);

            // Set each column size to auto
            for ($i = 'A'; $i != $spreadsheet->getActiveSheet()->getHighestColumn(); $i++) {
                $spreadsheet->getActiveSheet()->getColumnDimension($i)->setAutoSize(true);
            }

            // Save the workbook as a file
            $filename = 'course-' . date('Y-m-d h-i-s') . '.' . $exp_type;

            if (trim($exp_type) == 'xlsx') {
                $content_type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            } else {
                $content_type = 'application/vnd.ms-excel';
            }

            header('Content-Type: ' . $content_type);
            header(sprintf('Content-Disposition: attachment; filename="%s"', $filename));
            header('Cache-Control: max-age=0');

            // Create a writer based on the export type
            if (trim($exp_type) == 'xlsx') {
                $objWriter = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
                $objWriter->setOffice2003Compatibility(true);
            } else {
                $objWriter = new \PhpOffice\PhpSpreadsheet\Writer\Xls($spreadsheet);
            }

            // Update exports total
            $exports_total = get_option('ld_course_exports_total');
            if (intval($exports_total) == 0 || empty($exports_total)) {
                $exports_total = 1;
            } else {
                $exports_total += count($ids);
            }

            update_option('ld_course_exports_total', $exports_total);

            ob_clean();
            $objWriter->save('php://output');
            exit;
        }

        /**
         * Retrieve lesson and topic IDs for given course IDs.
         *
         * @param array $course_ids Array of course IDs.
         * @return array Associative array containing lesson and topic IDs, along with their corresponding course, lesson, and topic names.
         */
        function get_lesson_and_topic_ids($course_ids): array {
            $lesson_ids = [];
            $topic_ids = [];
            $lesson_course_names = [];
            $topic_course_names = [];
            $topic_lesson_names = [];

            // Iterate through each course ID.
            foreach ($course_ids as $course_id) {
                $data = get_post_meta($course_id, 'ld_course_steps', true);

                if (isset($data['steps']['h']['sfwd-lessons'])) {
                    // Iterate through each lesson within the course.
                    foreach ($data['steps']['h']['sfwd-lessons'] as $lesson_id => $lesson_data) {
                        $lesson_ids[] = $lesson_id;

                        // Get the title of the course.
                        $course_post = get_post($course_id);
                        $lesson_course_names[$lesson_id] = $course_post->post_title;

                        if (isset($lesson_data['sfwd-topic'])) {
                            // Iterate through each topic within the lesson.
                            foreach ($lesson_data['sfwd-topic'] as $topic_id => $topic_data) {
                                $topic_ids[] = $topic_id;

                                // Get the title of the course and lesson.
                                $topic_course_names[$topic_id] = $course_post->post_title;
                                $lesson_post = get_post($lesson_id);
                                $topic_lesson_names[$topic_id] = $lesson_post->post_title;
                            }
                        }
                    }
                }
            }

            return [
                'lesson_ids' => $lesson_ids,
                'topic_ids' => $topic_ids,
                'lesson_course_names' => $lesson_course_names,
                'topic_course_names' => $topic_course_names,
                'topic_lesson_names' => $topic_lesson_names,
            ];
        }

        /**
         * Get an array of lesson IDs associated with a course.
         *
         * @param int $course_id The ID of the course.
         *
         * @return array The array of lesson IDs.
         */
        private function get_course_lesson_ids($course_id) {
            $lesson_ids = array();
            $lesson_data = array();

            $args = array(
                'post_type' => 'sfwd-lessons',
                'post_status' => array('draft', 'pending', 'publish'),
                'numberposts' => -1,
                'orderby' => 'ID',
                'order' => 'ASC',
                'fields' => 'ids',
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Necessary for LearnDash course associations.
                'meta_query' => array(
                    array(
                        'key' => 'course_id',
                        'value' => $course_id,
                        'compare' => 'IN',
                    ),
                ),
            );

            $lesson_data = get_posts($args);

            foreach ($lesson_data as $key => $data) {
                $lesson_ids[] = $data;
            }

            return $lesson_ids;
        }

        /**
         * Get an array of lesson IDs associated with multiple course IDs.
         *
         * @param array $course_id The array of course IDs.
         *
         * @return array The array of lesson IDs.
         */
        private function get_course_builder_lesson_ids($course_id) {
            $lesson_ids = array();
            $lesson_data = array();

            foreach ($course_id as $id) {
                $args = array(
                    'post_type' => 'sfwd-lessons',
                    'post_status' => array('draft', 'pending', 'publish'),
                    'numberposts' => -1,
                    'orderby' => 'ID',
                    'order' => 'ASC',
                    'fields' => 'ids',
                    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Necessary for LearnDash course associations.
                    'meta_query' => array(
                        array(
                            'key' => 'ld_course_' . $id,
                            'value' => $id,
                            'compare' => '=',
                        ),
                    ),
                );

                $temp = get_posts($args);
                $lesson_data = array_merge($lesson_data, $temp);
            }

            foreach ($lesson_data as $key => $data) {
                $lesson_ids[] = $data;
            }

            return $lesson_ids;
        }

        /**
         * Get an array of topic IDs associated with multiple course IDs.
         *
         * @param array $course_id The array of course IDs.
         *
         * @return array The array of topic IDs.
         */
        private function get_course_builder_topic_ids($course_id) {
            $topic_ids = array();
            $topic_data = array();

            foreach ($course_id as $id) {
                $args = array(
                    'post_type' => 'sfwd-topic',
                    'post_status' => array('draft', 'pending', 'publish'),
                    'numberposts' => -1,
                    'orderby' => 'ID',
                    'order' => 'ASC',
                    'fields' => 'ids',
                    // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Necessary for LearnDash course associations.
                    'meta_query' => array(
                        array(
                            'key' => 'ld_course_' . $id,
                            'value' => $id,
                            'compare' => '=',
                        ),
                    ),
                );

                $temp = get_posts($args);
                $topic_data = array_merge($topic_data, $temp);
            }

            foreach ($topic_data as $key => $data) {
                $topic_ids[] = $data;
            }

            return $topic_ids;
        }

        /**
         * Get an array of topic IDs associated with a course ID.
         *
         * @param int $course_id The ID of the course.
         *
         * @return array The array of topic IDs.
         */
        private function get_course_lesson_topic_ids($course_id) {
            $topic_ids = array();
            $topic_data = array();
            $lesson_ids = $this->get_course_lesson_ids($course_id);

            $args = array(
                'post_type' => 'sfwd-topic',
                'post_status' => array('draft', 'pending', 'publish'),
                'numberposts' => -1,
                'orderby' => 'ID',
                'order' => 'ASC',
                'fields' => 'ids',
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Necessary for LearnDash course associations.
                'meta_query' => array(
                    'relation' => 'AND',
                    array(
                        'key' => 'course_id',
                        'value' => $course_id,
                        'compare' => 'IN',
                    ),
                    array(
                        'key' => 'lesson_id',
                        'value' => $lesson_ids,
                        'compare' => 'IN',
                    ),
                ),
            );

            $topic_data = get_posts($args);

            foreach ($topic_data as $key => $data) {
                $topic_ids[] = $data;
            }

            return $topic_ids;
        }

        /**
         * Retrieve the shared lesson IDs across multiple courses.
         *
         * @param array $course_ids Array of course IDs.
         * @return array $lesson_ids Array of shared lesson IDs.
         */
        private function get_shared_lesson_ids($course_ids) {
            $lesson_ids = array(); // Initialize an array to store shared lesson IDs.
            $topic_ids = array(); // Initialize an array to store shared lesson IDs.

            $lesson_course_names = array();
            $topic_course_names = array();
            $topic_lesson_names = array();

            // Loop through each course ID to retrieve lessons.
            foreach ($course_ids as $course_id) {  
                // Retrieve lessons for the current course and store them in the $lesson_posts array.
                $lesson_posts = learndash_course_get_lessons($course_id, array('return_type' => 'WP_Post', 'per_page' => 0,));
                if (!empty($lesson_posts)) {
                    $course_post = get_post($course_id);
                    $course_title = $course_post->post_title;
                    // Loop through each lesson post and extract the lesson ID.
                    foreach ($lesson_posts as $lesson_post) {
                        $lesson_id = $lesson_post->ID;
                        $lesson_ids[] = $lesson_id;
                        $lesson_course_names[$lesson_id] = $course_title;
                        $topic_posts = learndash_course_get_topics($course_id, $lesson_id, array('return_type' => 'WP_Post', 'per_page' => 0,));

                        foreach ($topic_posts as $topic_post) {
                            $topic_id = $topic_post->ID;
                            $topic_ids[] = $topic_id;
                            $lesson_post = get_post($lesson_id);
                            $lesson_title = $lesson_post->post_title;
                            $topic_course_names[$topic_id] = $course_title;
                            $topic_lesson_names[$topic_id] = $lesson_title;
                        }
                    }
                }
            }

            // Use array_unique to remove duplicate entries.
            $lesson_ids = !empty($lesson_ids) ? array_unique($lesson_ids) : $lesson_ids;
            $topic_ids = !empty($topic_ids) ? array_unique($topic_ids) : $topic_ids;
            
            // $lesson_course_names = !empty($lesson_course_names) ? array_unique($lesson_course_names) : $lesson_course_names;
            // $topic_course_names = !empty($topic_course_names) ? array_unique($topic_course_names) : $topic_course_names;
            // $topic_lesson_names = !empty($topic_lesson_names) ? array_unique($topic_lesson_names) : $topic_lesson_names;

            return [
                'lesson_ids' => $lesson_ids,
                'topic_ids' => $topic_ids,
                'lesson_course_names' => $lesson_course_names,
                'topic_course_names' => $topic_course_names,
                'topic_lesson_names' => $topic_lesson_names,
            ];
        }

        /**
         * Get the price format for a LearnDash course.
         *
         * @param int $course_id The ID of the course.
         *
         * @return string The price format.
         */
        private function get_learndash_course_price_format($course_id) {
            $data = get_post_meta($course_id, '_sfwd-courses', true);
            $billing_period = get_post_meta($course_id, 'course_price_billing_p3', true);
            $billing_period_type = get_post_meta($course_id, 'course_price_billing_t3', true);
            $type = isset($data['sfwd-courses_course_price_type']) ? $data['sfwd-courses_course_price_type'] : '';
            $type_str = '';

            $price = isset($data['sfwd-courses_course_price']) ? $data['sfwd-courses_course_price'] : 0;
            $button_url = isset($data['sfwd-courses_custom_button_url']) ? $data['sfwd-courses_custom_button_url'] : '';

            if ($type === 'open' || $type === 'free') {
                return $type;
            } elseif ($type === 'paynow') {
                $type_str = $type . '|' . $price;
                return $type_str;
            } elseif ($type === 'subscribe') {
                $type_str = 'recurring |' . $price . '|' . $billing_period . '|' . $billing_period_type;
                return $type_str;
            } elseif ($type === 'closed') {
                $type_str = $type . '|' . $price . '|' . $button_url;
                return $type_str;
            } else {
                return 'free';
            }
        }

        /**
         * Get the course material for a LearnDash course.
         *
         * @param int $course_id The ID of the course.
         *
         * @return string The course material.
         */
        private function get_learndash_course_material($course_id) {
            $data = get_post_meta($course_id, '_sfwd-courses', true);
            $material = '';

            if (isset($data['sfwd-courses_course_materials_enabled']) && $data['sfwd-courses_course_materials_enabled'] === 'on') {
                $material = isset($data['sfwd-courses_course_materials']) ? html_entity_decode($data['sfwd-courses_course_materials'], ENT_QUOTES, 'UTF-8') : '';
            }

            return $material;
        }

        /**
         * Check if a value is an array and convert it to a comma-separated string if necessary.
         *
         * @param mixed $value The value to check.
         *
         * @return string The converted string value.
         */
        private function check_if_array($value) {
            if (isset($value)) {
                if (is_array($value)) {
                    $string_value = implode(',', array_map('sanitize_text_field', $value));
                } else {
                    $string_value = sanitize_text_field($value);
                }

                return $string_value;
            }

            return '';
        }

        /**
         * Sanitize keys by converting arrays to comma-separated strings or using sanitize_text_field().
         *
         * @param mixed $value The value to sanitize.
         *
         * @return string The sanitized string value.
         */
        private function sanitize_keys($value) {
            if (isset($value)) {
                if (is_array($value)) {
                    $string_value = implode(',', array_map('sanitize_text_field', $value));
                } else {
                    $string_value = sanitize_text_field($value);
                }

                return $string_value;
            }

            return '';
        }

        /**
         * Check if a value is an array of prerequisite IDs and retrieve their titles as a comma-separated string.
         *
         * @param mixed $value The value to check.
         *
         * @return string The comma-separated string of prerequisite titles.
         */
        private function check_if_prerequisite($value) {
            $titles = [];

            if (isset($value) && is_array($value)) {
                foreach ($value as $id) {
                    $post = get_post(absint($id));
                    $titles[] = sanitize_text_field($post->post_title);
                }
            }

            return implode(',', $titles);
        }

        /**
         * Docx export helper functions
         */
        private function docx_safe_text($text): string
        {
            $text = html_entity_decode(
                wp_strip_all_tags((string) $text),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            );

            return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
        }

        private function build_docx_embed_link_html(string $url): string
        {
            $url = $this->normalize_docx_embed_url($url);

            if ($url === '') {
                return '';
            }

            return sprintf(
                '[embed]<a href="%1$s">%1$s</a>[/embed]',
                esc_url($url)
            );
        }

        private function normalize_docx_embed_url(string $url): string
        {
            $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $url = esc_url_raw($url);

            if ($url === '') {
                return '';
            }

            if (strpos($url, 'youtube.com/embed/') !== false) {
                $video_id = basename((string) parse_url($url, PHP_URL_PATH));

                if ($video_id !== '') {
                    $url = 'https://www.youtube.com/watch?v=' . $video_id;
                }
            }

            return esc_url_raw($url);
        }

        private function extract_docx_embed_url_from_content(string $content): string
        {
            if (preg_match('/href=["\']([^"\']+)["\']/i', $content, $href_match)) {
                return $this->normalize_docx_embed_url($href_match[1]);
            }

            $content = preg_replace('/<br\s*\/?>/i', '', $content);
            $content = html_entity_decode(wp_strip_all_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return $this->normalize_docx_embed_url(trim($content));
        }

        private function replace_docx_embed_shortcodes_with_links(string $content): string
        {
            return preg_replace_callback(
                '/\[embed(?:\s+[^\]]*)?\](.*?)\[\/embed\]/is',
                function ($matches) {
                    $link = $this->build_docx_embed_link_html(
                        $this->extract_docx_embed_url_from_content($matches[1] ?? '')
                    );

                    return $link !== '' ? $link : $matches[0];
                },
                $content
            );
        }

        private function convert_docx_embed_to_link(array $matches): string
        {
            $tag = $matches[0];
            $url = '';

            if (preg_match('/\b(?:src|data)\s*=\s*["\']([^"\']+)["\']/i', $tag, $src_match)) {
                $url = $src_match[1];
            } elseif (preg_match('/<source[^>]+src\s*=\s*["\']([^"\']+)["\']/i', $tag, $source_match)) {
                $url = $source_match[1];
            }

            $link = $this->build_docx_embed_link_html($url);

            if ($link === '') {
                return '';
            }

            return $link;
        }

        private function replace_unsupported_docx_embeds(string $html): string
        {
            $html = preg_replace_callback(
                '/<(iframe|video|audio|object)\b[^>]*>.*?<\/\1>/is',
                [$this, 'convert_docx_embed_to_link'],
                $html
            );

            $html = preg_replace_callback(
                '/<embed\b[^>]*\/?>/is',
                [$this, 'convert_docx_embed_to_link'],
                $html
            );

            return $html;
        }

        private function add_docx_base_styles(\PhpOffice\PhpWord\PhpWord $phpWord): void
        {
            $phpWord->addTitleStyle(1, ['bold' => true, 'size' => 18, 'color' => '2E75B6']);
            $phpWord->addTitleStyle(2, ['bold' => true, 'size' => 15, 'color' => '404040']);
            $phpWord->addTitleStyle(3, ['bold' => true, 'size' => 13, 'color' => '404040']);
            $phpWord->addTitleStyle(4, ['bold' => true, 'size' => 12, 'color' => '404040']);

            $phpWord->addNumberingStyle('docx_numbering', [
                'type' => 'multilevel',
                'levels' => [
                    [
                        'format'  => 'decimal',
                        'text'    => '%1.',
                        'left'    => 720,
                        'hanging' => 360,
                    ],
                ],
            ]);

            $phpWord->addNumberingStyle('docx_bullets', [
                'type' => 'multilevel',
                'levels' => [
                    [
                        'format'  => 'bullet',
                        'text'    => "\u{2022}",
                        'font'    => 'Calibri',
                        'left'    => 720,
                        'hanging' => 360,
                    ],
                    [
                        'format'  => 'bullet',
                        'text'    => "\u{25E6}",
                        'font'    => 'Calibri',
                        'left'    => 1080,
                        'hanging' => 360,
                    ],
                    [
                        'format'  => 'bullet',
                        'text'    => "\u{25AA}",
                        'font'    => 'Calibri',
                        'left'    => 1440,
                        'hanging' => 360,
                    ],
                    [
                        'format'  => 'bullet',
                        'text'    => "\u{2022}",
                        'font'    => 'Calibri',
                        'left'    => 1800,
                        'hanging' => 360,
                    ],
                    [
                        'format'  => 'bullet',
                        'text'    => "\u{25E6}",
                        'font'    => 'Calibri',
                        'left'    => 2160,
                        'hanging' => 360,
                    ],
                    [
                        'format'  => 'bullet',
                        'text'    => "\u{25AA}",
                        'font'    => 'Calibri',
                        'left'    => 2520,
                        'hanging' => 360,
                    ],
                    [
                        'format'  => 'bullet',
                        'text'    => "\u{2022}",
                        'font'    => 'Calibri',
                        'left'    => 2880,
                        'hanging' => 360,
                    ],
                    [
                        'format'  => 'bullet',
                        'text'    => "\u{25E6}",
                        'font'    => 'Calibri',
                        'left'    => 3240,
                        'hanging' => 360,
                    ],
                    [
                        'format'  => 'bullet',
                        'text'    => "\u{25AA}",
                        'font'    => 'Calibri',
                        'left'    => 3600,
                        'hanging' => 360,
                    ],
                ],
            ]);
        }

        /** Build a consistent course-name-date-time download filename. */
        private function get_course_export_filename(array $course_ids, string $extension): string {
            $course_ids = array_values(array_filter(array_map('absint', $course_ids)));
            $basename = count($course_ids) === 1
                ? sanitize_title(get_the_title($course_ids[0]))
                : 'courses';

            if ($basename === '') {
                $basename = count($course_ids) === 1 ? 'course' : 'courses';
            }

            return sanitize_file_name(
                $basename . '-' . wp_date('Y-m-d-H-i-s') . '.' . sanitize_key($extension)
            );
        }

        private function add_courses_to_docx(
            \PhpOffice\PhpWord\PhpWord $phpWord,
            \PhpOffice\PhpWord\Element\Section $section,
            array $course_ids
        ): void {
            foreach ($course_ids as $course_id) {
                $course = get_post($course_id);

                if (!$course) {
                    continue;
                }

                $section->addText('[LDCIE_COURSE]', ['bold' => true, 'color' => '2E75B6']);
                $section->addTitle($this->docx_safe_text(get_the_title($course_id)), 2);

                $this->add_tinymce_html_to_docx(
                    $section,
                    // $this->render_post_content_for_docx($course->post_content)
                    $this->normalize_raw_post_content_for_docx($course->post_content)
                );

                $lesson_ids = learndash_get_course_lessons_list($course_id);

                if (!empty($lesson_ids)) {
                    foreach ($lesson_ids as $lesson_item) {
                        $lesson_id = is_array($lesson_item) && isset($lesson_item['post']->ID)
                            ? $lesson_item['post']->ID
                            : 0;

                        if (!$lesson_id) {
                            continue;
                        }

                        $section->addText('[LDCIE_LESSON]', ['bold' => true, 'color' => '70AD47']);
                        $section->addTitle($this->docx_safe_text(get_the_title($lesson_id)), 3);

                        $lesson = get_post($lesson_id);

                        if ($lesson) {
                            $this->add_tinymce_html_to_docx(
                                $section,
                                $this->normalize_raw_post_content_for_docx($lesson->post_content)
                            );
                        }

                        $topic_ids = learndash_get_topic_list($lesson_id, $course_id);

                        if (!empty($topic_ids)) {
                            foreach ($topic_ids as $topic) {
                                $topic_id = $topic->ID ?? 0;

                                if (!$topic_id) {
                                    continue;
                                }

                                $section->addText('[LDCIE_TOPIC]', ['bold' => true, 'color' => 'ED7D31']);
                                $section->addTitle($this->docx_safe_text(get_the_title($topic_id)), 4);

                                $topic_post = get_post($topic_id);

                                if ($topic_post) {
                                    $this->add_tinymce_html_to_docx(
                                        $section,
                                        $this->normalize_raw_post_content_for_docx($topic_post->post_content)
                                    );
                                }
                            }
                        }
                    }
                }
            }
        }

        private function normalize_raw_post_content_for_docx(string $content): string
        {
            // Do not run do_shortcode().
            // Do not run do_blocks().
            // Do not run wp_embed.
            // We want raw editor content converted into readable DOCX HTML.

            $content = preg_replace('/<!--\s*wp:[^>]*-->/i', '', $content);
            $content = preg_replace('/<!--\s*\/wp:[^>]*-->/i', '', $content);

            if ($this->is_frontend_export) {
                // Keep enclosed shortcode content where applicable, but never
                // expose or execute shortcode tags in frontend downloads.
                $content = strip_shortcodes($content);
                $content = preg_replace('/\[\/?[A-Za-z][A-Za-z0-9_-]*(?:\s[^\]\r\n]*)?\]/', '', $content);
            } else {
                $content = $this->replace_docx_embed_shortcodes_with_links($content);
            }

            $content = shortcode_unautop($content);
            $content = wpautop($content);

            return $content;
        }

        private function docx_html_has_content(string $html): bool
        {
            if (trim(wp_strip_all_tags($html)) !== '') {
                return true;
            }

            return (bool) preg_match('/<(img|table|iframe|embed|video|audio|hr)\b/i', $html);
        }

        private function add_tinymce_html_to_docx(
            \PhpOffice\PhpWord\Element\Section $section,
            string $html
        ): void {
            $html = $this->prepare_tinymce_html_for_docx($html);

            if (!$this->docx_html_has_content($html)) {
                return;
            }

            $blocks = $this->split_html_into_docx_blocks($html);

            foreach ($blocks as $block) {
                if (!$this->docx_html_has_content($block)) {
                    continue;
                }

                // Always route lists through the addon's renderer. PHPWord's
                // generic HTML path emits Symbol/Wingdings markers that appear
                // as boxes or circled numbers in several DOCX viewers.
                if (preg_match('/^\s*<(ul|ol)\b/i', $block)) {
                    $this->add_frontend_list_to_docx($section, $block);
                    continue;
                }

                if (preg_match('/<img\b/i', $block)) {
                    $this->add_docx_image_block_to_section($section, $block);

                    $block_without_images = preg_replace('/<img\b[^>]*>/i', '', $block);

                    if ($this->docx_html_has_content($block_without_images)) {
                        try {
                            \PhpOffice\PhpWord\Shared\Html::addHtml($section, $block_without_images, false, false);
                        } catch (\Throwable $e) {
                            error_log('DOCX image text block failed: ' . $e->getMessage());
                        }
                    }

                    continue;
                }

                try {
                    \PhpOffice\PhpWord\Shared\Html::addHtml($section, $block, false, false);
                } catch (\Throwable $e) {
                    error_log('DOCX block failed: ' . $e->getMessage());
                    error_log('DOCX failed block: ' . substr($block, 0, 1000));

                    $plain_text = trim(wp_strip_all_tags($block));

                    if ($plain_text !== '') {
                        $section->addText($this->docx_safe_text($plain_text));
                    }
                }
            }

            $section->addTextBreak(1);
        }

        private function add_docx_image_block_to_section(
            \PhpOffice\PhpWord\Element\Section $section,
            string $html
        ): void {
            if (!preg_match_all('/<img\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>/i', $html, $matches)) {
                error_log('DOCX export: no image src found in block: ' . substr($html, 0, 500));
                return;
            }

            foreach ($matches[1] as $src) {
                $src = html_entity_decode($src, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $local_path = $this->get_docx_image_local_path($src);

                if (!$local_path || !file_exists($local_path)) {
                    error_log('DOCX export image missing or invalid path. SRC: ' . $src . ' PATH: ' . $local_path);
                    continue;
                }

                $image_size = @getimagesize($local_path);

                if (!$image_size) {
                    error_log('DOCX export invalid image file: ' . $local_path);
                    continue;
                }

                $width = min((int) $image_size[0], 600);
                $height = (int) round(((int) $image_size[1] / (int) $image_size[0]) * $width);

                try {
                    $image_options = [
                        'width'  => $width,
                        'height' => $height,
                    ];

                    $alignment = $this->get_docx_image_alignment_from_html($html);

                    if ($alignment) {
                        $image_options['alignment'] = $alignment;
                    }

                    $section->addImage($local_path, $image_options);

                    error_log('DOCX export image added: ' . $local_path);
                } catch (\Throwable $e) {
                    error_log('DOCX addImage failed: ' . $e->getMessage());
                    error_log('DOCX image path: ' . $local_path);
                }
            }
        }

        private function get_docx_image_alignment_from_html(string $html): string
        {
            $html_lower = strtolower($html);

            // WordPress image alignment classes.
            if (preg_match('/class=["\'][^"\']*\baligncenter\b[^"\']*["\']/i', $html)) {
                return \PhpOffice\PhpWord\SimpleType\Jc::CENTER;
            }

            if (preg_match('/class=["\'][^"\']*\balignright\b[^"\']*["\']/i', $html)) {
                return \PhpOffice\PhpWord\SimpleType\Jc::END;
            }

            if (preg_match('/class=["\'][^"\']*\balignleft\b[^"\']*["\']/i', $html)) {
                return \PhpOffice\PhpWord\SimpleType\Jc::START;
            }

            // Inline text-align styles.
            if (strpos($html_lower, 'text-align:center') !== false || strpos($html_lower, 'text-align: center') !== false) {
                return \PhpOffice\PhpWord\SimpleType\Jc::CENTER;
            }

            if (strpos($html_lower, 'text-align:right') !== false || strpos($html_lower, 'text-align: right') !== false) {
                return \PhpOffice\PhpWord\SimpleType\Jc::END;
            }

            if (strpos($html_lower, 'text-align:left') !== false || strpos($html_lower, 'text-align: left') !== false) {
                return \PhpOffice\PhpWord\SimpleType\Jc::START;
            }

            // Float styles.
            if (strpos($html_lower, 'float:right') !== false || strpos($html_lower, 'float: right') !== false) {
                return \PhpOffice\PhpWord\SimpleType\Jc::END;
            }

            if (strpos($html_lower, 'float:left') !== false || strpos($html_lower, 'float: left') !== false) {
                return \PhpOffice\PhpWord\SimpleType\Jc::START;
            }

            // No alignment should be applied by default.
            return '';
        }

        private function prepare_tinymce_html_for_docx(string $html): string
        {
            // Important: do NOT run do_shortcode() here.
            // LearnDash shortcodes should stay as plain text.

            if (!$this->is_frontend_export) {
                $html = $this->preserve_wp_shortcodes_for_docx($html);
            }

            $html = $this->normalize_docx_text_alignment($html);

            $html = preg_replace('/<figure[^>]*>/i', '<div>', $html);
            $html = preg_replace('/<\/figure>/i', '</div>', $html);
            $html = preg_replace('/<figcaption[^>]*>/i', '<p><em>', $html);
            $html = preg_replace('/<\/figcaption>/i', '</em></p>', $html);

            // Convert iframe embeds to clickable links for DOCX output.
            $html = preg_replace_callback('/<iframe[^>]+src=["\']([^"\']+)["\'][^>]*><\/iframe>/i', function ($matches) {
                $link = $this->build_docx_embed_link_html($matches[1]);

                return $link !== '' ? $link : '';
            }, $html);

            $allowed = [
                'h1' => ['style' => true, 'class' => true, 'id' => true],
                'h2' => ['style' => true, 'class' => true, 'id' => true],
                'h3' => ['style' => true, 'class' => true, 'id' => true],
                'h4' => ['style' => true, 'class' => true, 'id' => true],
                'h5' => ['style' => true, 'class' => true, 'id' => true],
                'h6' => ['style' => true, 'class' => true, 'id' => true],

                'p'  => ['style' => true, 'class' => true, 'id' => true],
                'br' => ['style' => true, 'class' => true],
                'hr' => ['style' => true, 'class' => true],

                'strong' => ['style' => true, 'class' => true, 'id' => true],
                'b' => ['style' => true, 'class' => true, 'id' => true],
                'em' => ['style' => true, 'class' => true, 'id' => true],
                'i' => ['style' => true, 'class' => true, 'id' => true],
                'u' => ['style' => true, 'class' => true, 'id' => true],
                'sup' => ['style' => true, 'class' => true, 'id' => true],
                'sub' => ['style' => true, 'class' => true, 'id' => true],
                's' => ['style' => true, 'class' => true, 'id' => true],
                'strike' => ['style' => true, 'class' => true, 'id' => true],
                'del' => ['style' => true, 'class' => true, 'id' => true],

                'ul' => ['style' => true, 'class' => true, 'id' => true],
                'ol' => ['style' => true, 'class' => true, 'id' => true],
                'li' => ['style' => true, 'class' => true, 'id' => true],

                'blockquote' => ['style' => true, 'class' => true, 'id' => true],
                'pre' => ['style' => true, 'class' => true, 'id' => true],
                'code' => ['style' => true, 'class' => true, 'id' => true],

                'a' => [
                    'href' => true,
                    'title' => true,
                    'target' => true,
                    'style' => true,
                    'class' => true,
                    'rel' => true,
                    'id' => true,
                ],

                'span' => ['style' => true, 'class' => true, 'id' => true],
                'div'  => ['style' => true, 'class' => true, 'id' => true],

                'img' => [
                    'src' => true,
                    'alt' => true,
                    'width' => true,
                    'height' => true,
                    'style' => true,
                    'class' => true,
                    'id' => true,
                ],
                'figure' => [
                    'style' => true,
                    'class' => true,
                    'id' => true,
                ],
                'figcaption' => ['style' => true, 'class' => true, 'id' => true],
                'iframe' => [
                    'src' => true,
                    'width' => true,
                    'height' => true,
                    'frameborder' => true,
                    'allow' => true,
                    'allowfullscreen' => true,
                    'style' => true,
                ],
            ];

            $html = $this->prepare_docx_images($html);

            $html = wp_kses($html, $allowed);
            $html = force_balance_tags($html);

            $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $html = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $html) ?? '';

            $html = preg_replace(
                '/&(?!amp;|lt;|gt;|quot;|apos;|#\d+;|#x[0-9A-Fa-f]+;)/',
                '&amp;',
                $html
            );

            return $html;
        }

        /** Render frontend lists without PHPWord's unavailable symbol fonts. */
        private function add_frontend_list_to_docx(
            \PhpOffice\PhpWord\Element\Section $section,
            string $html
        ): void {
            $previous_errors = libxml_use_internal_errors(true);
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $loaded = $dom->loadHTML(
                '<?xml encoding="utf-8" ?><body>' . $html . '</body>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
            );

            if ($loaded) {
                $body = $dom->getElementsByTagName('body')->item(0);

                if ($body) {
                    foreach ($body->childNodes as $node) {
                        if ($node instanceof \DOMElement && in_array(strtolower($node->tagName), ['ul', 'ol'], true)) {
                            $this->render_frontend_docx_list_node($section, $dom, $node, 0);
                        }
                    }
                }
            }

            libxml_clear_errors();
            libxml_use_internal_errors($previous_errors);
        }

        private function render_frontend_docx_list_node(
            \PhpOffice\PhpWord\Element\Section $section,
            \DOMDocument $dom,
            \DOMElement $list,
            int $depth
        ): void {
            $ordered = strtolower($list->tagName) === 'ol';
            $number = $list->hasAttribute('start') ? max(1, (int) $list->getAttribute('start')) : 1;

            foreach ($list->childNodes as $item) {
                if (!$item instanceof \DOMElement || strtolower($item->tagName) !== 'li') {
                    continue;
                }

                $nested_lists = [];
                $inline_html = '';

                foreach ($item->childNodes as $child) {
                    if ($child instanceof \DOMElement && in_array(strtolower($child->tagName), ['ul', 'ol'], true)) {
                        $nested_lists[] = $child;
                    } else {
                        $inline_html .= $dom->saveHTML($child);
                    }
                }

                if ($ordered) {
                    $text_run = $section->addTextRun([
                        'indentation' => [
                            'left'    => 540 * ($depth + 1),
                            'hanging' => 270,
                        ],
                        'spaceAfter' => 80,
                    ]);
                    $text_run->addText(
                        $this->get_frontend_ordered_list_marker($number, $depth) . '. ',
                        ['name' => 'Calibri']
                    );
                } else {
                    // Use a real Word list paragraph. Literal prefix glyphs are
                    // rendered as missing/incorrect symbols by some DOCX viewers.
                    $text_run = $section->addListItemRun($depth, 'docx_bullets', [
                        'spaceAfter' => 80,
                    ]);
                }

                try {
                    \PhpOffice\PhpWord\Shared\Html::addHtml($text_run, trim($inline_html), false, false);
                } catch (\Throwable $e) {
                    $text_run->addText($this->docx_safe_text($inline_html));
                }

                foreach ($nested_lists as $nested_list) {
                    $this->render_frontend_docx_list_node($section, $dom, $nested_list, $depth + 1);
                }

                $number++;
            }
        }

        private function get_frontend_ordered_list_marker(int $number, int $depth): string
        {
            if ($depth % 3 === 1) {
                return strtolower($this->number_to_letters($number));
            }

            if ($depth % 3 === 2) {
                return strtolower($this->number_to_roman($number));
            }

            return (string) $number;
        }

        private function number_to_letters(int $number): string
        {
            $letters = '';

            while ($number > 0) {
                $number--;
                $letters = chr(65 + ($number % 26)) . $letters;
                $number = intdiv($number, 26);
            }

            return $letters;
        }

        private function number_to_roman(int $number): string
        {
            $map = [1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD', 100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL', 10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'];
            $roman = '';

            foreach ($map as $value => $symbol) {
                while ($number >= $value) {
                    $roman .= $symbol;
                    $number -= $value;
                }
            }

            return $roman;
        }

        private function normalize_docx_text_alignment(string $html): string
        {
            return preg_replace_callback(
                '/<(p|div|h[1-6]|li|blockquote|td|th|figcaption)\b([^>]*)>/i',
                function ($matches) {
                    $tag = $matches[1];
                    $attributes = $matches[2];
                    $alignment = $this->get_docx_text_alignment_from_attributes($attributes);

                    if ($alignment === '') {
                        return $matches[0];
                    }

                    if (preg_match('/\bstyle=(["\'])(.*?)\1/i', $attributes, $style_match)) {
                        $style = trim($style_match[2]);

                        if (stripos($style, 'text-align') !== false) {
                            return $matches[0];
                        }

                        $style = rtrim($style, ';');

                        if ($style !== '') {
                            $style .= '; ';
                        }

                        $style .= 'text-align:' . $alignment . ';';

                        $attributes = preg_replace(
                            '/\bstyle=(["\'])(.*?)\1/i',
                            'style="' . esc_attr($style) . '"',
                            $attributes,
                            1
                        );
                    } else {
                        $attributes .= ' style="text-align:' . esc_attr($alignment) . ';"';
                    }

                    return '<' . $tag . $attributes . '>';
                },
                $html
            );
        }

        private function get_docx_text_alignment_from_attributes(string $attributes): string
        {
            if (preg_match('/\balign=(["\']?)(left|center|right|justify)\1/i', $attributes, $align_match)) {
                return strtolower($align_match[2]);
            }

            if (!preg_match('/\bclass=(["\'])(.*?)\1/i', $attributes, $class_match)) {
                return '';
            }

            $classes = strtolower($class_match[2]);

            if (strpos($classes, 'has-text-align-center') !== false || preg_match('/\baligncenter\b/', $classes)) {
                return 'center';
            }

            if (strpos($classes, 'has-text-align-right') !== false || preg_match('/\balignright\b/', $classes)) {
                return 'right';
            }

            if (strpos($classes, 'has-text-align-left') !== false || preg_match('/\balignleft\b/', $classes)) {
                return 'left';
            }

            if (strpos($classes, 'has-text-align-justify') !== false || preg_match('/\balignjustify\b/', $classes)) {
                return 'justify';
            }

            return '';
        }

        private function prepare_docx_images(string $html): string
        {
            return preg_replace_callback('/<img\b[^>]*>/i', function ($matches) {
                $img = $matches[0];

                if (!preg_match('/\bsrc=["\']([^"\']+)["\']/i', $img, $src_match)) {
                    return $img;
                }

                $src = html_entity_decode($src_match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $local_path = $this->get_docx_image_local_path($src);

                if (!$local_path || !file_exists($local_path)) {
                    error_log('DOCX image not found: ' . $src);
                    return $img;
                }

                // PHPWord works better with local filesystem paths.
                $img = preg_replace(
                    '/\bsrc=["\'][^"\']+["\']/i',
                    'src="' . htmlspecialchars($local_path, ENT_QUOTES | ENT_XML1, 'UTF-8') . '"',
                    $img
                );

                // Add safe default size if missing.
                if (!preg_match('/\bwidth=["\']?\d+/i', $img)) {
                    $image_size = @getimagesize($local_path);

                    if ($image_size) {
                        $width = min((int) $image_size[0], 600);
                        $img = preg_replace('/<img\b/i', '<img width="' . $width . '"', $img, 1);
                    }
                }

                return $img;
            }, $html);
        }

        /**
         * Resolve an <img> src (URL or path) to a local filesystem path usable by PHPWord.
         *
         * Resolution order:
         *  1. Local uploads directory (matches site upload baseurl)
         *  2. WordPress attachment lookup, including resized variants
         *  3. Local site URL (home_url) -> ABSPATH
         *  4. Absolute server path that already exists
         *  5. Path that is directly usable as-is
         *  6. Remote URL (CDN / offloaded media / external host) -> downloaded to a temp file
         *
         * @param string $src Image src attribute value.
         * @return string Local filesystem path, or '' if it cannot be resolved.
         */
        private function get_docx_image_local_path(string $src): string
        {
            $src = trim($src);

            // Decode encoded paths like %5Clocalsites%5C...
            $src = html_entity_decode($src, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $src = rawurldecode($src);

            // Normalize slashes.
            $src = str_replace('\\', '/', $src);
            $src = preg_replace('#/+#', '/', $src);

            // Remove query string.
            $src_without_query = strtok($src, '?') ?: $src;

            $upload_dir = wp_upload_dir();

            // 1. Normal WordPress uploads URL.
            if (strpos($src_without_query, $upload_dir['baseurl']) === 0) {
                $path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $src_without_query);
                $path = wp_normalize_path($path);

                return file_exists($path) ? $path : '';
            }

            // 2. Attachment URL.
            $attachment_id = attachment_url_to_postid($src_without_query);

            if ($attachment_id) {
                $path = get_attached_file($attachment_id);
                $path = $path ? wp_normalize_path($path) : '';

                return $path && file_exists($path) ? $path : '';
            }

            // 3. Full site URL.
            if (strpos($src_without_query, home_url('/')) === 0) {
                $relative = ltrim(str_replace(home_url('/'), '', $src_without_query), '/');
                $path = wp_normalize_path(ABSPATH . $relative);

                return file_exists($path) ? $path : '';
            }

            // 4. LocalWP / malformed path containing wp-content.
            // Example: /localsites/ldcie/app/public/wp-content/uploads/2026/06/image.png
            $wp_content_pos = strpos($src_without_query, '/wp-content/');

            if ($wp_content_pos !== false) {
                $relative_to_wp_content = substr($src_without_query, $wp_content_pos + strlen('/wp-content/'));

                $path = wp_normalize_path(trailingslashit(WP_CONTENT_DIR) . $relative_to_wp_content);

                if (file_exists($path)) {
                    return $path;
                }
            }

            // 5. Root-relative path.
            if (strpos($src_without_query, '/') === 0) {
                $path = wp_normalize_path(ABSPATH . ltrim($src_without_query, '/'));

                if (file_exists($path)) {
                    return $path;
                }
            }

            // 6. Already local path.
            $local_path = wp_normalize_path($src_without_query);

            if (file_exists($local_path)) {
                return $local_path;
            }

            error_log('DOCX export: could not resolve image src to a local path: ' . $src);

            return '';
        }

        /**
         * Download a remote image to a temp file so PHPWord can embed it.
         * The path is tracked so it can be removed after the DOCX is written.
         *
         * @param string $url Remote image URL.
         * @return string Local temp file path, or '' on failure.
         */
        private function download_remote_image_for_docx(string $url): string
        {
            if (!function_exists('download_url')) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }

            $tmp_path = download_url($url, 15);

            if (is_wp_error($tmp_path)) {
                error_log('DOCX export: failed to download remote image "' . $url . '": ' . $tmp_path->get_error_message());
                return '';
            }

            // Append the original extension if the temp file doesn't have one;
            // getimagesize()/addImage() can be picky without it.
            $ext = pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);

            if ($ext && !preg_match('/\.' . preg_quote($ext, '/') . '$/i', $tmp_path)) {
                $new_path = $tmp_path . '.' . $ext;

                if (@rename($tmp_path, $new_path)) {
                    $tmp_path = $new_path;
                }
            }

            $this->docx_temp_files[] = $tmp_path;

            return $tmp_path;
        }

        /**
         * Delete any temp files created while resolving remote images for DOCX export.
         */
        private function cleanup_docx_temp_files(): void
        {
            foreach ($this->docx_temp_files as $file) {
                if (file_exists($file)) {
                    @unlink($file);
                }
            }

            $this->docx_temp_files = [];
        }

        private function preserve_wp_shortcodes_for_docx(string $html): string
        {
            // Put standalone embed shortcodes into their own paragraph.
            $html = preg_replace(
                '/(?<!<p>)\s*(\[embed\].*?\[\/embed\])\s*(?!<\/p>)/is',
                '<p>$1</p>',
                $html
            );

            // Put LearnDash shortcodes into their own paragraph if they are standalone.
            $html = preg_replace(
                '/(?<!<p>)\s*(\[(ld_course_info|ld_profile|ld_lesson_list|ld_topic_list|ld_quiz_list)[^\]]*\])\s*(?!<\/p>)/i',
                '<p>$1</p>',
                $html
            );

            return $html;
        }

        private function split_html_into_docx_blocks(string $html): array
        {
            libxml_use_internal_errors(true);

            $dom = new \DOMDocument();
            $dom->loadHTML(
                '<?xml encoding="utf-8" ?><body>' . $html . '</body>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
            );

            $blocks = [];

            $body = $dom->getElementsByTagName('body')->item(0);

            if (!$body) {
                return [$html];
            }

            foreach ($body->childNodes as $child) {
                $block = $dom->saveHTML($child);

                if ($block) {
                    $blocks[] = $block;
                }
            }

            return !empty($blocks) ? $blocks : [$html];
        }

        private function export_courses_docx_zip(array $course_ids): void
        {
            if (!class_exists('\PhpOffice\PhpWord\PhpWord')) {
                wp_die('PHPWord library not found. Please run "composer require phpoffice/phpword" in the plugin directory.');
            }

            \PhpOffice\PhpWord\Settings::setTempDir(get_temp_dir());

            $previous_output_escaping = method_exists('\PhpOffice\PhpWord\Settings', 'isOutputEscapingEnabled')
                ? \PhpOffice\PhpWord\Settings::isOutputEscapingEnabled()
                : false;

            if (method_exists('\PhpOffice\PhpWord\Settings', 'setOutputEscapingEnabled')) {
                \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);
            }

            $upload_dir = wp_upload_dir();
            $export_dir = trailingslashit($upload_dir['basedir']) . 'ldcie-docx-exports/';

            if (!file_exists($export_dir)) {
                wp_mkdir_p($export_dir);
            }

            $zip_path = $export_dir . 'courses-docx-' . date('Y-m-d_H-i-s') . '.zip';

            $zip = new \ZipArchive();

            if ($zip->open($zip_path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                wp_die('Could not create DOCX ZIP file.');
            }

            $created_files = [];

            try {
                foreach ($course_ids as $course_id) {
                    $course_id = absint($course_id);

                    if (!$course_id || get_post_type($course_id) !== 'sfwd-courses') {
                        continue;
                    }

                    $docx_path = $this->create_single_course_docx_file($course_id, $export_dir);

                    if ($docx_path && file_exists($docx_path)) {
                        $zip->addFile($docx_path, basename($docx_path));
                        $created_files[] = $docx_path;
                    }
                }

                $zip->close();
            } finally {
                \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled($previous_output_escaping);
            }

            while (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="courses-docx-' . date('Y-m-d_H-i-s') . '.zip"');
            header('Content-Length: ' . filesize($zip_path));
            header('Cache-Control: max-age=0');
            header('Pragma: public');

            readfile($zip_path);

            foreach ($created_files as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }

            if (file_exists($zip_path)) {
                unlink($zip_path);
            }

            exit;
        }

        private function create_single_course_docx_file(int $course_id, string $export_dir): string
        {
            $phpWord = new \PhpOffice\PhpWord\PhpWord();
            $phpWord->setDefaultFontName('Calibri');
            $phpWord->setDefaultFontSize(11);

            $this->add_docx_base_styles($phpWord);

            $section = $phpWord->addSection([
                'marginLeft'   => 900,
                'marginRight'  => 900,
                'marginTop'    => 700,
                'marginBottom' => 700,
            ]);

            $this->add_courses_to_docx($phpWord, $section, [$course_id]);

            $course_title = sanitize_title(get_the_title($course_id));

            if (!$course_title) {
                $course_title = 'course-' . $course_id;
            }

            $filename = $course_title . '-' . $course_id . '.docx';
            $file_path = trailingslashit($export_dir) . $filename;

            $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($file_path);

            $this->cleanup_docx_temp_files();

            return $file_path;
        }
    }

    new LearnDash_Course_Export_Manager();
}
