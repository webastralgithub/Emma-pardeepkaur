<?php

/**
 * LearnDash Course Import/Export Add-on Importer
 */
defined('ABSPATH') || exit;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

/**
 * LearnDash_Course_Import_Manager Class.
 */
if (!class_exists('LearnDash_Course_Import_Manager')) {

    class LearnDash_Course_Import_Manager
    {

        public $plugin_settings = [];

        private $file_loaded;

        private array $docx_import_markers = [
            '[LDCIE_COURSE]' => 'course',
            '[LDCIE_LESSON]' => 'lesson',
            '[LDCIE_TOPIC]'  => 'topic',
        ];

        /**
         * Class constructor.
         */
        public function __construct()
        {
            $this->file_loaded = false;
            // Add AJAX action for uploading Excel file.
            add_action('wp_ajax_ld_cie_upload_excel_file', [$this, 'ld_cie_upload_excel_file_cb']);
            // Add action to filter post type order.
            add_action('pre_get_posts', [$this, 'ld_cie_filter_post_type_order'], 10, 1);
            // Retrieve and assign the 'ldcie_settings' option to $this->settings.
            $this->plugin_settings = get_option('__ldcie_plugin_global_settings', array());
            add_action('ldcie_google_sheet_import', [$this, 'ldcie_import_from_google_sheet'], 10, 1);
            add_action('ldcie_google_doc_import', [$this, 'ldcie_import_from_google_doc'], 10, 1);
        }


        /**
         * Filters the post type order in the admin area.
         *
         * @param WP_Query $query The WP_Query object.
         */
        public function ld_cie_filter_post_type_order($query)
        {
            // Check if the current context is in the admin area and the post type is 'sfwd-courses', 'sfwd-lessons', or 'sfwd-topic'.
            if (is_admin() && in_array($query->get('post_type'), array('sfwd-courses', 'sfwd-lessons', 'sfwd-topic'))) {
                // Set the orderby parameter to 'ID' for the query.
                $query->set('orderby', 'ID');

                // Set the order parameter to 'ASC' (ascending) for the query.
                // $query->set('order', 'ASC');
            }
        }

        /**
         * Log an event for importing a post of a specific type.
         *
         * @param string $post_type The post type being imported.
         * @param int    $post_id   The ID of the imported post.
         */
        public function log_event($post_type, $post_id)
        {
            // Get the title of the post being imported.
            $post_title = get_the_title($post_id);

            // Prepare the log message.
            $log_title = sprintf(__('Importing %s', 'learndash-course-import-export'), ucfirst($post_type));
            $log_message = sprintf(__('Importing %s: %s', 'learndash-course-import-export'), ucfirst($post_type), $post_title);

            // Log the event using LearnDash_Course_Import_Export_WP_Logging::add method.
            LearnDash_Course_Import_Export_WP_Logging::add(
                $log_title, // Log title.
                $log_message, // Log message.
                $post_id, // Post parent.
                'event'       // Log type.
            );
        }

        /**
         * Log an event for importing a post of a specific type.
         *
         * @param string $log_message The post type being imported.
         */
        public function google_sheet_log_event($log_message)
        {
            // Log the event using LearnDash_Course_Import_Export_WP_Logging::add method.
            LearnDash_Course_Import_Export_WP_Logging::add(
                'Google Sheet Import', // Log title.
                $log_message, // Log message.
                0, // Post parent.
                'event'       // Log type.
            );
        }

        /**
         * Log a Google Docs DOCX import event.
         *
         * @param string $log_message Log message.
         */
        public function google_doc_log_event($log_message)
        {
            LearnDash_Course_Import_Export_WP_Logging::add(
                'Google DOCX Import',
                $log_message,
                0,
                'event'
            );
        }

        /**
         * Retrieves the status of a course.
         *
         * @return string The course status ('publish' or 'pending').
         */
        public function get_course_status()
        {
            // Retrieve the global plugin settings.
            $settings = $this->plugin_settings;

            // Check if the 'publish_course' setting exists and assign its value to $publish_course_on_import.
            $publish_course_on_import = isset($settings['publish_course']) ? $settings['publish_course'] : '';

            // Check if the 'publish_course' value is "1" and return 'publish' if true.
            if ("1" === $publish_course_on_import) {
                return 'publish';
            } else {
                // Return 'pending' if 'publish_course' value is not "1".
                return 'pending';
            }
        }

        /**
         * Checks if update duplicates is enabled.
         *
         * @return bool Whether update duplicates is enabled or not.
         */
        public function is_update_duplicate()
        {
            // Retrieve the global plugin settings.
            $settings = $this->plugin_settings;

            // Check if the 'update_duplicate' setting exists and assign its value to $update_duplicate_on_import.
            $update_duplicate_on_import = isset($settings['update_duplicate']) ? $settings['update_duplicate'] : '1';

            // Check if the 'update_duplicate' value is "1" and return true if true.
            if ("1" === $update_duplicate_on_import) {
                return true;
            } else {
                // Return false if 'update_duplicate' value is not "1".
                return false;
            }
        }

        /**
         * Callback function for uploading Excel file.
         *
         * @return int 1 if the file format is invalid, 0 if the file is invalid.
         */
        public function ld_cie_upload_excel_file_cb()
        {
            $file_formats = ['xls', 'xlsx', 'json', 'docx'];

            $file = isset($_FILES['ldcie_import_file']) ? $_FILES['ldcie_import_file'] : null;
            if (!empty($file)) {
                $ext = strtolower(pathinfo(sanitize_text_field($_FILES['ldcie_import_file']['name']), PATHINFO_EXTENSION));

                $import_type = isset($_POST['import_type']) ? sanitize_text_field($_POST['import_type']) : 'excel';
                if ($import_type === 'json' && $ext !== 'json') {
                    wp_send_json(['success' => false, 'message' => __('Invalid format! Please upload JSON file only.', 'learndash-course-import-export')], 400);
                    return;
                }
                if ($import_type === 'excel' && !in_array($ext, ['xls', 'xlsx'])) {
                    wp_send_json(['success' => false, 'message' => __('Invalid format! Please upload XLS/XLSX file only.', 'learndash-course-import-export')], 400);
                    return;
                }
                if ($import_type === 'docx' && $ext !== 'docx') {
                    wp_send_json(['success' => false, 'message' => __('Invalid format! Please upload DOCX file only.', 'learndash-course-import-export')], 400);
                    return;
                }

                if (in_array($ext, $file_formats)) {
                    global $current_user;
                    $upload_dir = wp_upload_dir();
                    $user_dirname = $upload_dir['basedir'] . '/ld_cie_uploads/' . $current_user->ID;
                    if (!file_exists($user_dirname)) {
                        wp_mkdir_p($user_dirname);
                    }

                    $file_path = trailingslashit($user_dirname) . $file['name'];
                    move_uploaded_file($file["tmp_name"], $file_path);

                    $this->file_loaded = true;
                    $this->start_import($file_path, $ext);
                }
                return 1; // Invalid file format
            }
            return 0; // Invalid file
        }

        /**
         * Import from Google Sheet URL for scheduled events.
         * Returns array with success status and logs all errors for debugging.
         *
         * @param string|array $args Google Sheet URL or array containing URL
         * @return array Returns array with 'success' (bool), 'data' (array), and 'errors' (array)
         */
        public function ldcie_import_from_google_sheet($args)
        {
            $log_prefix = '[LearnDash Google Sheet Import]';
            $result = [
                'success' => false,
                'data' => [
                    'c_ids' => [],
                    'l_ids' => [],
                    't_ids' => []
                ],
                'errors' => []
            ];

            $this->google_sheet_log_event("$log_prefix Starting Google Sheet import...");
            $this->google_sheet_log_event("$log_prefix Args received: " . print_r($args, true));

            // Handle both string and array arguments
            $sheet_url = is_array($args) ? ($args['url'] ?? $args[0] ?? '') : $args;

            if (empty($sheet_url)) {
                $error = 'Google Sheet URL is empty.';
                $this->google_sheet_log_event("$log_prefix ERROR: $error");
                $result['errors'][] = $error;
                return $result;
            }

            $ldcie_settings = get_option('__ldcie_plugin_global_settings', array());
            if ($ldcie_settings['ldcie_gsi_compatibility'] != 1) {
                $this->google_sheet_log_event("$log_prefix ERROR: Google Sheet Import compatibility mode is not enabled in settings.");
            }

            $this->google_sheet_log_event("$log_prefix Original URL: $sheet_url");

            // Convert Google Sheets URL to export format if needed
            $sheet_url = $this->convert_google_sheet_url_to_export($sheet_url);

            if ($sheet_url === false) {
                $error = 'Invalid Google Sheet URL format. Please provide a valid Google Sheets URL.';
                $this->google_sheet_log_event("$log_prefix ERROR: $error");
                $result['errors'][] = $error;
                return $result;
            }

            $this->google_sheet_log_event("$log_prefix Export URL: $sheet_url");

            $this->google_sheet_log_event("$log_prefix Fetching Google Sheet...");

            // Fetch the sheet content
            $response = wp_remote_get($sheet_url, [
                'timeout' => 60,
                'sslverify' => false
            ]);

            if (is_wp_error($response)) {
                $error = 'Google Sheet fetch error: ' . $response->get_error_message();
                $this->google_sheet_log_event("$log_prefix ERROR: $error");
                $result['errors'][] = $error;
                return $result;
            }

            $response_code = wp_remote_retrieve_response_code($response);
            $this->google_sheet_log_event("$log_prefix HTTP Response Code: $response_code");

            if ($response_code !== 200) {
                $error = "Failed to fetch Google Sheet. HTTP Status: $response_code";
                $this->google_sheet_log_event("$log_prefix ERROR: $error");
                $result['errors'][] = $error;
                return $result;
            }

            $body = wp_remote_retrieve_body($response);
            if (empty($body)) {
                $error = 'Google Sheet returned empty content.';
                $this->google_sheet_log_event("$log_prefix ERROR: $error");
                $result['errors'][] = $error;
                return $result;
            }

            // Verify we got actual file content, not HTML
            $content_type = wp_remote_retrieve_header($response, 'content-type');
            $this->google_sheet_log_event("$log_prefix Content-Type: $content_type");

            // Check if we got HTML instead of a file (often happens with permission issues)
            if (stripos($content_type, 'text/html') !== false) {
                $error = 'Received HTML instead of Excel file. Please check: 1) The spreadsheet is publicly accessible, 2) The URL is correct, 3) You have "Anyone with the link can view" permissions.';
                $this->google_sheet_log_event("$log_prefix ERROR: $error");
                $this->google_sheet_log_event("$log_prefix First 500 chars of response: " . substr($body, 0, 500));
                $result['errors'][] = $error;
                return $result;
            }

            $content_length = strlen($body);
            $this->google_sheet_log_event("$log_prefix Successfully fetched content. Size: " . size_format($content_length));

            // Validate it's actually an Excel file by checking file signature (magic bytes)
            // XLSX files start with PK (ZIP signature: 50 4B)
            if (substr($body, 0, 2) !== 'PK') {
                $error = 'Downloaded content is not a valid Excel file. File signature check failed. The spreadsheet might not be publicly accessible or the link format is incorrect.';
                $this->google_sheet_log_event("$log_prefix ERROR: $error");
                $this->google_sheet_log_event("$log_prefix File starts with: " . bin2hex(substr($body, 0, 10)));
                $this->google_sheet_log_event("$log_prefix First 200 chars: " . substr($body, 0, 200));
                $result['errors'][] = $error;
                return $result;
            }

            $this->google_sheet_log_event("$log_prefix File signature validation passed (valid ZIP/XLSX file).");

            // Detect file type from content or URL
            $ext = 'xlsx'; // Default to xlsx
            if (
                strpos($sheet_url, 'export?format=xlsx') !== false ||
                strpos($sheet_url, '/export/xlsx') !== false
            ) {
                $ext = 'xlsx';
            } elseif (
                strpos($sheet_url, 'export?format=xls') !== false ||
                strpos($sheet_url, '/export/xls') !== false
            ) {
                $ext = 'xls';
            }

            $this->google_sheet_log_event("$log_prefix Detected file extension: $ext");

            // Create temporary directory if it doesn't exist
            $upload_dir = wp_upload_dir();
            $temp_dir = $upload_dir['basedir'] . '/ld_cie_imports';

            if (!file_exists($temp_dir)) {
                if (!wp_mkdir_p($temp_dir)) {
                    $error = 'Failed to create temporary directory: ' . $temp_dir;
                    $this->google_sheet_log_event("$log_prefix ERROR: $error");
                    $result['errors'][] = $error;
                    return $result;
                }
                $this->google_sheet_log_event("$log_prefix Created temporary directory: $temp_dir");
            }

            // Save temporarily for import
            $timestamp = time();
            $file_path = trailingslashit($temp_dir) . 'google_sheet_import_' . $timestamp . '.' . $ext;

            $this->google_sheet_log_event("$log_prefix Saving content to temporary file: $file_path");

            $bytes_written = file_put_contents($file_path, $body);

            if ($bytes_written === false) {
                $error = 'Failed to write temporary file: ' . $file_path;
                $this->google_sheet_log_event("$log_prefix ERROR: $error");
                $result['errors'][] = $error;
                return $result;
            }

            $this->google_sheet_log_event("$log_prefix Successfully wrote $bytes_written bytes to temporary file.");

            // Verify file was created
            if (!file_exists($file_path)) {
                $error = 'Temporary file was not created: ' . $file_path;
                $this->google_sheet_log_event("$log_prefix ERROR: $error");
                $result['errors'][] = $error;
                return $result;
            }

            $file_size = filesize($file_path);
            $this->google_sheet_log_event("$log_prefix File created successfully. Size: " . size_format($file_size));

            // Call the scheduled import function
            $this->google_sheet_log_event("$log_prefix Calling start_import_scheduled...");
            $this->file_loaded = true;
            $import_result = $this->start_import_scheduled($file_path, $ext);

            $this->google_sheet_log_event("$log_prefix Import result: " . ($import_result['success'] ? 'SUCCESS' : 'FAILED'));

            if (!empty($import_result['errors'])) {
                $this->google_sheet_log_event("$log_prefix Import errors: " . implode('; ', $import_result['errors']));
            }

            return $import_result;
        }

        /**
         * Convert Google Sheets URL to export format
         * 
         * @param string $url The Google Sheets URL
         * @return string|false The export URL or false if invalid
         */
        private function convert_google_sheet_url_to_export($url)
        {
            $log_prefix = '[LearnDash Google Sheet Import]';

            // If already an export URL, return as is
            if (strpos($url, '/export') !== false) {
                $this->google_sheet_log_event("$log_prefix URL already in export format.");
                return $url;
            }

            // Extract spreadsheet ID from various Google Sheets URL formats
            $patterns = [
                '/\/spreadsheets\/d\/([a-zA-Z0-9-_]+)/',  // Standard format
                '/spreadsheets\/d\/([a-zA-Z0-9-_]+)/',    // Without leading slash
            ];

            $sheet_id = null;
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $url, $matches)) {
                    $sheet_id = $matches[1];
                    break;
                }
            }

            if (!$sheet_id) {
                $this->google_sheet_log_event("$log_prefix Could not extract spreadsheet ID from URL: $url");
                return false;
            }

            $this->google_sheet_log_event("$log_prefix Extracted spreadsheet ID: $sheet_id");

            // Check if there's a specific gid (sheet/tab ID) in the URL
            $gid = null;
            if (preg_match('/[?&]gid=([0-9]+)/', $url, $matches)) {
                $gid = $matches[1];
                $this->google_sheet_log_event("$log_prefix Detected specific sheet GID: $gid");
            }

            // Build export URL
            $export_url = "https://docs.google.com/spreadsheets/d/{$sheet_id}/export?format=xlsx";

            // Add gid if present (exports specific sheet)
            if ($gid !== null) {
                $export_url .= "&gid={$gid}";
            }

            $this->google_sheet_log_event("$log_prefix Converted to export URL: $export_url");

            return $export_url;
        }

        /**
         * Import courses, lessons and topics from a public Google Doc as DOCX.
         * This deliberately uses the existing DOCX parser instead of the spreadsheet flow.
         *
         * @param string|array $args Google Doc URL or an array containing the URL.
         * @return array Import result.
         */
        public function ldcie_import_from_google_doc($args)
        {
            $log_prefix = '[LearnDash Google DOCX Import]';
            $result = [
                'success' => false,
                'data' => ['c_ids' => [], 'l_ids' => [], 't_ids' => []],
                'errors' => [],
            ];

            $doc_url = is_array($args) ? ($args['url'] ?? $args[0] ?? '') : $args;
            $doc_url = is_string($doc_url) ? trim($doc_url) : '';

            if ($doc_url === '') {
                $result['errors'][] = 'Google Doc URL is empty.';
                $this->google_doc_log_event("$log_prefix ERROR: Google Doc URL is empty.");
                return $result;
            }

            $settings = get_option('__ldcie_plugin_global_settings', []);
            if (empty($settings['ldcie_gdi_compatibility'])) {
                // Match the Google Sheets "Import Now" behavior: allow an explicit
                // administrator request, while cron remains gated by the setting.
                $this->google_doc_log_event("$log_prefix NOTICE: Google DOCX compatibility is not currently enabled in saved settings.");
            }

            $export_url = $this->convert_google_doc_url_to_export($doc_url);
            if ($export_url === false) {
                $result['errors'][] = 'Invalid Google Doc URL. Please use a docs.google.com/document link.';
                $this->google_doc_log_event("$log_prefix ERROR: Invalid Google Doc URL: $doc_url");
                return $result;
            }

            $this->google_doc_log_event("$log_prefix Fetching Google Doc as DOCX.");
            $response = wp_remote_get($export_url, ['timeout' => 60]);
            if (is_wp_error($response)) {
                $result['errors'][] = 'Google Doc fetch error: ' . $response->get_error_message();
                $this->google_doc_log_event("$log_prefix ERROR: " . end($result['errors']));
                return $result;
            }

            $response_code = (int) wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            $content_type = (string) wp_remote_retrieve_header($response, 'content-type');

            if ($response_code !== 200) {
                $result['errors'][] = "Failed to fetch Google Doc. HTTP Status: $response_code";
            } elseif ($body === '') {
                $result['errors'][] = 'Google Doc returned empty content.';
            } elseif (stripos($content_type, 'text/html') !== false) {
                $result['errors'][] = 'Received HTML instead of DOCX. Make sure the Google Doc is shared with "Anyone with the link" as a viewer.';
            } elseif (substr($body, 0, 2) !== 'PK') {
                $result['errors'][] = 'Downloaded content is not a valid DOCX file.';
            }

            if (!empty($result['errors'])) {
                $this->google_doc_log_event("$log_prefix ERROR: " . implode(' ', $result['errors']));
                return $result;
            }

            $upload_dir = wp_upload_dir();
            if (!empty($upload_dir['error'])) {
                $result['errors'][] = 'WordPress upload directory is unavailable: ' . $upload_dir['error'];
                return $result;
            }

            $temp_dir = trailingslashit($upload_dir['basedir']) . 'ld_cie_imports';
            if (!wp_mkdir_p($temp_dir)) {
                $result['errors'][] = 'Failed to create the DOCX import directory.';
                return $result;
            }

            $filename = wp_unique_filename($temp_dir, 'google-doc-import.docx');
            $file_path = trailingslashit($temp_dir) . $filename;
            if (file_put_contents($file_path, $body) === false) {
                $result['errors'][] = 'Failed to save the downloaded Google DOCX file.';
                return $result;
            }

            try {
                $parsed = $this->parse_docx_course_import_file($file_path);
                if (empty($parsed['courses']) || count($parsed['courses']) <= 1) {
                    throw new Exception('Google DOCX does not contain valid course content.');
                }

                // Keep the same import order as the normal DOCX upload flow.
                $course_ids = $this->save_courses($parsed['courses']);
                $lesson_ids = $this->save_lessons($parsed['lessons']);
                $topic_ids = $this->save_topics($parsed['topics']);

                $result['data'] = [
                    'c_ids' => $course_ids ?: [],
                    'l_ids' => $lesson_ids ?: [],
                    't_ids' => $topic_ids ?: [],
                ];
                $result['success'] = true;
                $this->google_doc_log_event(sprintf(
                    '%s Imported %d course(s), %d lesson(s), and %d topic(s).',
                    $log_prefix,
                    count($result['data']['c_ids']),
                    count($result['data']['l_ids']),
                    count($result['data']['t_ids'])
                ));
            } catch (Throwable $e) {
                $result['errors'][] = 'Google DOCX import failed: ' . $e->getMessage();
                $this->google_doc_log_event("$log_prefix ERROR: " . $e->getMessage());
            } finally {
                if (file_exists($file_path)) {
                    wp_delete_file($file_path);
                }
            }

            return $result;
        }

        /**
         * Convert a standard Google Docs URL to its DOCX export endpoint.
         *
         * @param string $url Google Docs URL.
         * @return string|false Export URL, or false for an unsupported URL.
         */
        private function convert_google_doc_url_to_export($url)
        {
            $parts = wp_parse_url($url);
            if (empty($parts['host']) || strtolower($parts['host']) !== 'docs.google.com') {
                return false;
            }

            if (!preg_match('#/document/(?:u/\d+/)?d/([a-zA-Z0-9_-]+)#', $parts['path'] ?? '', $matches)) {
                return false;
            }

            return 'https://docs.google.com/document/d/' . rawurlencode($matches[1]) . '/export?format=docx';
        }

        /**
         * Starts the import process for scheduled events/background processing
         * Returns boolean success status and logs all errors for debugging
         *
         * @param string $filepath The path of the file to import
         * @param string $ext The file extension
         * @return array Returns array with 'success' (bool), 'data' (array), and 'errors' (array)
         */
        private function start_import_scheduled($filepath, $ext)
        {
            // Increase memory limit and execution time to avoid timeouts
            ini_set('memory_limit ', '512M');
            ini_set('max_execution_time', 25 * MINUTE_IN_SECONDS);
            ini_set('max_input_time', 15 * MINUTE_IN_SECONDS);
            ini_set('max_input_vars', 100 * 1000);
            $log_prefix = '[LearnDash Scheduled Import]';
            $result = [
                'success' => false,
                'data' => [
                    'c_ids' => [],
                    'l_ids' => [],
                    't_ids' => []
                ],
                'errors' => []
            ];

            try {
                $this->google_sheet_log_event("$log_prefix Starting import process for file: $filepath");

                // Validate input parameters
                if (empty($filepath)) {
                    $error = 'File path is empty.';
                    $this->google_sheet_log_event("$log_prefix ERROR: $error");
                    $result['errors'][] = $error;
                    return $result;
                }

                if (!file_exists($filepath)) {
                    $error = "File does not exist: $filepath";
                    $this->google_sheet_log_event("$log_prefix ERROR: $error");
                    $result['errors'][] = $error;
                    return $result;
                }

                // Get actual file size for logging
                $file_size = filesize($filepath);
                $this->google_sheet_log_event("$log_prefix File exists. Size: " . size_format($file_size));

                if (!in_array($ext, ['xls', 'xlsx'])) {
                    $error = "Unsupported file extension: $ext. Supported: xls, xlsx";
                    $this->google_sheet_log_event("$log_prefix ERROR: $error");
                    $result['errors'][] = $error;

                    // Clean up invalid file
                    if (file_exists($filepath)) {
                        unlink($filepath);
                        $this->google_sheet_log_event("$log_prefix Cleaned up invalid file.");
                    }
                    return $result;
                }

                $this->google_sheet_log_event("$log_prefix File validation passed. Extension: $ext");

                // Check if PhpSpreadsheet is available
                if (
                    !class_exists('\PhpOffice\PhpSpreadsheet\Reader\Xlsx') ||
                    !class_exists('\PhpOffice\PhpSpreadsheet\Reader\Xls')
                ) {
                    $error = 'PhpSpreadsheet library is not available. Please ensure the library is installed.';
                    $this->google_sheet_log_event("$log_prefix ERROR: $error");
                    $result['errors'][] = $error;

                    // Clean up file
                    if (file_exists($filepath)) {
                        unlink($filepath);
                        $this->google_sheet_log_event("$log_prefix Cleaned up file.");
                    }
                    return $result;
                }

                $this->google_sheet_log_event("$log_prefix PhpSpreadsheet library check passed.");

                // VALIDATE FILE STRUCTURE BEFORE IMPORT
                $spreadsheet = null;
                try {
                    $this->google_sheet_log_event("$log_prefix Starting file structure validation...");

                    // Create a reader based on the file extension
                    if ($ext === 'xlsx') {
                        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                        $this->google_sheet_log_event("$log_prefix Using XLSX reader.");
                    } else {
                        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xls();
                        $this->google_sheet_log_event("$log_prefix Using XLS reader.");
                    }

                    $reader->setReadDataOnly(true);

                    $this->google_sheet_log_event("$log_prefix Loading spreadsheet...");
                    $spreadsheet = $reader->load($filepath);

                    if (!$spreadsheet) {
                        throw new Exception('Failed to load spreadsheet data.');
                    }

                    $this->google_sheet_log_event("$log_prefix Spreadsheet loaded successfully.");

                    // Validate sheet structure
                    $sheetCount = $spreadsheet->getSheetCount();
                    $this->google_sheet_log_event("$log_prefix Found $sheetCount sheets in spreadsheet.");

                    if ($sheetCount != 3) {
                        throw new Exception(sprintf(
                            'Invalid spreadsheet format. Expected exactly 3 sheets (Courses, Lessons, Topics). Found %d sheets.',
                            $sheetCount
                        ));
                    }

                    // Check required sheets exist and are not empty
                    $required_sheets = ['Courses', 'Lessons', 'Topics'];
                    $available_sheets = [];

                    for ($i = 0; $i < $sheetCount; $i++) {
                        $sheet_title = $spreadsheet->getSheet($i)->getTitle();
                        $available_sheets[] = $sheet_title;
                        $this->google_sheet_log_event("$log_prefix Sheet $i: '$sheet_title'");
                    }

                    $missing_sheets = array_diff($required_sheets, $available_sheets);
                    if (!empty($missing_sheets)) {
                        throw new Exception(sprintf(
                            'Missing required sheets: %s. Available sheets: %s. Please ensure your spreadsheet contains Courses, Lessons, and Topics sheets.',
                            implode(', ', $missing_sheets),
                            implode(', ', $available_sheets)
                        ));
                    }

                    $this->google_sheet_log_event("$log_prefix All required sheets found: " . implode(', ', $available_sheets));

                    // Validate sheets are not empty
                    foreach ($required_sheets as $sheet_name) {
                        $this->google_sheet_log_event("$log_prefix Validating '$sheet_name' sheet...");
                        $spreadsheet->setActiveSheetIndexByName($sheet_name);
                        $sheet_data = $spreadsheet->getActiveSheet()->toArray();
                        $row_count = count($sheet_data);
                        $this->google_sheet_log_event("$log_prefix '$sheet_name' sheet has $row_count rows (including header).");

                        // Check if Courses sheet has data beyond header
                        if ($sheet_name === 'Courses') {
                            if (empty($sheet_data) || count($sheet_data) <= 1) {
                                throw new Exception(sprintf(
                                    '%s sheet is empty or contains only headers. At least one data row is required.',
                                    $sheet_name
                                ));
                            }
                            $this->google_sheet_log_event("$log_prefix '$sheet_name' sheet has " . (count($sheet_data) - 1) . " data rows.");
                        }
                    }

                    $this->google_sheet_log_event("$log_prefix File structure validation completed successfully.");

                } catch (Exception $e) {
                    $error = 'Validation failed: ' . $e->getMessage();
                    $this->google_sheet_log_event("$log_prefix ERROR: $error");
                    $this->google_sheet_log_event("$log_prefix Validation exception trace: " . $e->getTraceAsString());
                    $result['errors'][] = $error;

                    // Clean up file on validation failure
                    if (file_exists($filepath)) {
                        unlink($filepath);
                        $this->google_sheet_log_event("$log_prefix Cleaned up file after validation failure.");
                    }
                    return $result;
                }

                // PROCEED WITH IMPORT ONLY IF VALIDATION PASSED
                $this->google_sheet_log_event("$log_prefix ========== Starting Import Process ==========");
                $imported_course_ids = [];
                $imported_lesson_ids = [];
                $imported_topic_ids = [];
                $import_errors = [];

                // Import courses
                try {
                    $this->google_sheet_log_event("$log_prefix [1/3] Importing COURSES...");
                    $spreadsheet->setActiveSheetIndexByName('Courses');
                    $course_data = $spreadsheet->getActiveSheet()->toArray();
                    $course_data_rows = count($course_data) - 1; // Exclude header
                    $this->google_sheet_log_event("$log_prefix Processing $course_data_rows course(s)...");

                    $imported_course_ids = $this->save_courses($course_data);

                    if ($imported_course_ids === false) {
                        $error = 'Failed to import courses. Check save_courses() method.';
                        $this->google_sheet_log_event("$log_prefix ERROR: $error");
                        $import_errors[] = $error;
                    } else {
                        $course_count = is_array($imported_course_ids) ? count($imported_course_ids) : 0;
                        $this->google_sheet_log_event("$log_prefix ✓ Successfully imported $course_count course(s).");
                        if ($course_count > 0) {
                            $this->google_sheet_log_event("$log_prefix Course IDs: " . var_export($imported_course_ids, true));
                        }
                    }
                } catch (Exception $e) {
                    $error = 'Exception while importing courses: ' . $e->getMessage();
                    $this->google_sheet_log_event("$log_prefix ERROR: $error");
                    $this->google_sheet_log_event("$log_prefix Course import stack trace: " . $e->getTraceAsString());
                    $import_errors[] = 'Failed to import courses due to exception.';
                }

                // Import lessons and topics only if courses imported successfully
                if (!empty($imported_course_ids) && empty($import_errors)) {
                    // Import lessons
                    try {
                        $this->google_sheet_log_event("$log_prefix [2/3] Importing LESSONS...");
                        $spreadsheet->setActiveSheetIndexByName('Lessons');
                        $lesson_data = $spreadsheet->getActiveSheet()->toArray();
                        $lesson_data_rows = count($lesson_data) - 1; // Exclude header
                        $this->google_sheet_log_event("$log_prefix Processing $lesson_data_rows lesson(s)...");

                        $imported_lesson_ids = $this->save_lessons($lesson_data);

                        if ($imported_lesson_ids === false) {
                            $error = 'Failed to import lessons. Check save_lessons() method.';
                            $this->google_sheet_log_event("$log_prefix ERROR: $error");
                            $import_errors[] = $error;
                        } else {
                            $lesson_count = is_array($imported_lesson_ids) ? count($imported_lesson_ids) : 0;
                            $this->google_sheet_log_event("$log_prefix ✓ Successfully imported $lesson_count lesson(s).");
                            if ($lesson_count > 0) {
                                $this->google_sheet_log_event("$log_prefix Lesson IDs: " . implode(', ', (array) $imported_lesson_ids));
                            }
                        }
                    } catch (Exception $e) {
                        $error = 'Exception while importing lessons: ' . $e->getMessage();
                        $this->google_sheet_log_event("$log_prefix ERROR: $error");
                        $this->google_sheet_log_event("$log_prefix Lesson import stack trace: " . $e->getTraceAsString());
                        $import_errors[] = 'Failed to import lessons due to exception.';
                    }

                    // Import topics
                    try {
                        $this->google_sheet_log_event("$log_prefix [3/3] Importing TOPICS...");
                        $spreadsheet->setActiveSheetIndexByName('Topics');
                        $topic_data = $spreadsheet->getActiveSheet()->toArray();
                        $topic_data_rows = count($topic_data) - 1; // Exclude header
                        $this->google_sheet_log_event("$log_prefix Processing $topic_data_rows topic(s)...");

                        $imported_topic_ids = $this->save_topics($topic_data);

                        if ($imported_topic_ids === false) {
                            $error = 'Failed to import topics. Check save_topics() method.';
                            $this->google_sheet_log_event("$log_prefix ERROR: $error");
                            $import_errors[] = $error;
                        } else {
                            $topic_count = is_array($imported_topic_ids) ? count($imported_topic_ids) : 0;
                            $this->google_sheet_log_event("$log_prefix ✓ Successfully imported $topic_count topic(s).");
                            if ($topic_count > 0) {
                                $this->google_sheet_log_event("$log_prefix Topic IDs: " . implode(', ', (array) $imported_topic_ids));
                            }
                        }
                    } catch (Exception $e) {
                        $error = 'Exception while importing topics: ' . $e->getMessage();
                        $this->google_sheet_log_event("$log_prefix ERROR: $error");
                        $this->google_sheet_log_event("$log_prefix Topic import stack trace: " . $e->getTraceAsString());
                        $import_errors[] = 'Failed to import topics due to exception.';
                    }
                } else if (!empty($import_errors)) {
                    $this->google_sheet_log_event("$log_prefix ⚠ Skipping lessons and topics import due to course import errors.");
                } else {
                    $this->google_sheet_log_event("$log_prefix ⚠ Skipping lessons and topics import - no courses were imported.");
                }

                $this->google_sheet_log_event("$log_prefix ========== Import Process Complete ==========");

                // Clean up uploaded file
                if (file_exists($filepath)) {
                    unlink($filepath);
                    $this->google_sheet_log_event("$log_prefix Cleaned up temporary file: $filepath");
                }

                // Prepare result
                $result['data']['c_ids'] = $imported_course_ids ?: [];
                $result['data']['l_ids'] = $imported_lesson_ids ?: [];
                $result['data']['t_ids'] = $imported_topic_ids ?: [];
                $result['errors'] = $import_errors;
                $result['success'] = empty($import_errors);

                if ($result['success']) {
                    $this->google_sheet_log_event("$log_prefix ✓✓✓ IMPORT COMPLETED SUCCESSFULLY! ✓✓✓");
                    $this->google_sheet_log_event("$log_prefix Summary:");
                    $this->google_sheet_log_event("$log_prefix   - Courses:  " . count($result['data']['c_ids']));
                    $this->google_sheet_log_event("$log_prefix   - Lessons:  " . count($result['data']['l_ids']));
                    $this->google_sheet_log_event("$log_prefix   - Topics:   " . count($result['data']['t_ids']));
                } else {
                    $this->google_sheet_log_event("$log_prefix ✗✗✗ IMPORT COMPLETED WITH ERRORS ✗✗✗");
                    $this->google_sheet_log_event("$log_prefix Errors encountered: " . implode(' | ', $import_errors));
                }

                return $result;

            } catch (Exception $e) {
                // Clean up on critical error
                if (isset($filepath) && file_exists($filepath)) {
                    unlink($filepath);
                    $this->google_sheet_log_event("$log_prefix Cleaned up file after critical error.");
                }

                $error = 'Critical error: ' . $e->getMessage();
                $this->google_sheet_log_event("$log_prefix ✗✗✗ CRITICAL ERROR ✗✗✗: $error");
                $this->google_sheet_log_event("$log_prefix Critical error stack trace: " . $e->getTraceAsString());

                $result['errors'][] = $error;
                $result['success'] = false;
                return $result;
            }
        }

        /**
         * Import post type categories from Excel.
         *
         * @param string   $categories The categories string.
         * @param int      $post_id    The ID of the post.
         * @param string   $taxonomy   The taxonomy name.
         */
        public function learndash_course_import_export_post_categories($categories, $post_id, $taxonomy)
        {
            Learndash_Course_Import_Export_Helper::ld_course_import_export_category_parse_categories_field($categories, $post_id, $taxonomy);
        }

        /**
         * Import the featured image for a post from a given URL.
         *
         * @param int    $post_id Post ID.
         * @param string $url     URL of the image to import.
         */
        public function import_feature_image($post_id, $url)
        {
            $reuse_existing_featured_image = isset($this->plugin_settings['reuse_existing_featured_image']) ? $this->plugin_settings['reuse_existing_featured_image'] : '';

            if ($reuse_existing_featured_image == 1) {
                // Check if the image already exists for this post
                if ($this->check_if_image_exist($post_id, $url) === true) {
                    return true;
                }

                // Search for a match in the database
                $existing_post_id = $this->find_post_with_image_url($url);
                if ($existing_post_id) {
                    // Attach the existing thumbnail to the new post
                    $existing_thumbnail_id = get_post_thumbnail_id($existing_post_id);
                    if ($existing_thumbnail_id) {
                        set_post_thumbnail($post_id, $existing_thumbnail_id);
                        update_post_meta($post_id, 'image_url', $url);
                        return true;
                    }
                }
            }

            // If no existing image found, download it
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/image.php');

            $attach_id = media_sideload_image($url, $post_id, null, 'id');
            if (is_wp_error($attach_id)) {
                return false;
            }

            set_post_thumbnail($post_id, $attach_id);
            update_post_meta($post_id, 'image_url', $url);
            return true;
        }

        private function check_if_image_exist($post_id, $image_url)
        {
            $return = false;
            $normalized_url = preg_replace('#^https:#i', 'http:', trim($image_url));
            $existing_image_url = get_post_meta($post_id, 'image_url', true);
            $existing_image_url = preg_replace('#^https:#i', 'http:', trim($existing_image_url));

            if (!empty($existing_image_url) && $existing_image_url === $normalized_url) {
                // The image URL already exists for this post
                $return = true;
            }

            //Check if post has a featured image
            if (has_post_thumbnail($post_id)) {
                $thumbnail_id = get_post_thumbnail_id($post_id);
                $featured_image_url = wp_get_attachment_url($thumbnail_id);
                $featured_image_url = preg_replace('#^https:#i', 'http:', trim($featured_image_url));

                if (!empty($featured_image_url) && $featured_image_url === $normalized_url) {
                    $return = true;
                }
            }

            // No match found
            return $return;
        }

        private function find_post_with_image_url($url)
        {
            global $wpdb;

            // Query the database for a post with the specified image URL in post meta
            $query = $wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s",
                'image_url',
                $url
            );

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query needed for image lookup.
            $result = $wpdb->get_var($query);

            return intval($result);
        }

        /**
         * Convert list of JSON objects (or 2D arrays) to a 2D array format.
         *
         * @param array $json_list Decoded JSON data list.
         * @return array 2D array representation.
         */
        private function convert_json_to_2d_array($json_list)
        {
            if (!is_array($json_list) || empty($json_list)) {
                return [];
            }

            // Check if it's already a 2D array (list of lists)
            $first_item = reset($json_list);
            if (is_array($first_item) && (empty($first_item) || array_values($first_item) === $first_item)) {
                return $json_list;
            }

            // Otherwise, assume it's a list of associative arrays (objects)
            $all_keys = [];
            foreach ($json_list as $item) {
                if (is_array($item)) {
                    $all_keys = array_merge($all_keys, array_keys($item));
                }
            }
            $headers = array_values(array_unique($all_keys));
            if (empty($headers)) {
                return [];
            }

            $rows = [];
            $rows[] = $headers;
            foreach ($json_list as $item) {
                $row = [];
                foreach ($headers as $header) {
                    $row[] = isset($item[$header]) ? $item[$header] : '';
                }
                $rows[] = $row;
            }
            return $rows;
        }

        /**
         * Starts the import process
         *
         * @param string $filepath The path of the file to import
         * @param string $ext The file extension
         */
        private function start_import($filepath, $ext)
        {
            // Increase memory limit and execution time to avoid timeouts
            ini_set('memory_limit', '512M');
            ini_set('max_execution_time', 25 * MINUTE_IN_SECONDS);
            ini_set('max_input_time', 15 * MINUTE_IN_SECONDS);
            ini_set('max_input_vars', 100 * 1000);

            $course_data = [];
            $lesson_data = [];
            $topic_data = [];

            try {
                // Validate input parameters
                if (empty($filepath) || !file_exists($filepath)) {
                    wp_send_json(['success' => false, 'message' => __('File path is invalid or file does not exist.', 'learndash-course-import-export')], 400);
                    return;
                }
                if (!in_array($ext, ['xls', 'xlsx', 'json', 'docx'])) {
                    wp_send_json(['success' => false, 'message' => __('Unsupported file extension.', 'learndash-course-import-export')], 400);
                    return;
                }

                // Check if PhpSpreadsheet is available (only for Excel files)
                if ($ext !== 'json' && $ext !== 'docx' && (!class_exists('\PhpOffice\PhpSpreadsheet\Reader\Xlsx') || !class_exists('\PhpOffice\PhpSpreadsheet\Reader\Xls'))) {
                    wp_send_json(['success' => false, 'message' => __('PhpSpreadsheet library is not available. Please contact administrator.', 'learndash-course-import-export')], 500);
                    return;
                }

                // VALIDATE FILE STRUCTURE BEFORE IMPORT
                try {
                    if ($ext === 'docx') {
                        $parsed = $this->parse_docx_course_import_file($filepath);

                        if (empty($parsed['courses']) || count($parsed['courses']) <= 1) {
                            throw new Exception('DOCX file does not contain valid course content.');
                        }

                        $course_ids = $this->save_courses($parsed['courses']);
                        $lesson_ids = $this->save_lessons($parsed['lessons']);
                        $topic_ids  = $this->save_topics($parsed['topics']);

                        wp_send_json([
                            'success' => true,
                            'message' => __('DOCX imported successfully.', 'learndash-course-import-export'),
                            'c_ids' => $course_ids ?: [],
                            'l_ids' => $lesson_ids ?: [],
                            't_ids' => $topic_ids ?: [],
                            'data' => [
                                'courses' => $course_ids,
                                'lessons' => $lesson_ids,
                                'topics' => $topic_ids,
                            ],
                        ]);

                        return;
                    } elseif ($ext === 'json') {
                        $json_content = file_get_contents($filepath);
                        $json_data = json_decode($json_content, true);
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            throw new Exception(sprintf('Invalid JSON file format: %s', json_last_error_msg()));
                        }
                        if (!is_array($json_data)) {
                            throw new Exception('Invalid JSON structure: Root must be a JSON object.');
                        }
                        if (empty($json_data['courses']) && empty($json_data['lessons']) && empty($json_data['topics'])) {
                            throw new Exception('Invalid JSON structure: Must contain at least one of "courses", "lessons", or "topics" keys.');
                        }

                        $course_data = isset($json_data['courses']) ? $this->convert_json_to_2d_array($json_data['courses']) : [];
                        $lesson_data = isset($json_data['lessons']) ? $this->convert_json_to_2d_array($json_data['lessons']) : [];
                        $topic_data = isset($json_data['topics']) ? $this->convert_json_to_2d_array($json_data['topics']) : [];

                        if (empty($course_data) || count($course_data) <= 1) {
                            throw new Exception('Courses sheet/data is empty or contains only headers.');
                        }
                    } else {
                        // Create a reader based on the file extension
                        $reader = ($ext == 'xlsx') ? new \PhpOffice\PhpSpreadsheet\Reader\Xlsx() : new \PhpOffice\PhpSpreadsheet\Reader\Xls();
                        $reader->setReadDataOnly(true);
                        $spreadsheet = $reader->load($filepath);

                        if (!$spreadsheet) {
                            throw new Exception('Failed to load spreadsheet data.');
                        }

                        // Validate sheet structure
                        $sheetCount = $spreadsheet->getSheetCount();
                        if ($sheetCount != 3) {
                            throw new Exception(sprintf('Invalid spreadsheet format. Expected exactly 3 sheets (Courses, Lessons, Topics). Found %d sheets.', $sheetCount));
                        }

                        // Check required sheets exist and are not empty
                        $required_sheets = ['Courses', 'Lessons', 'Topics'];
                        $available_sheets = [];
                        for ($i = 0; $i < $sheetCount; $i++) {
                            $available_sheets[] = $spreadsheet->getSheet($i)->getTitle();
                        }

                        $missing_sheets = array_diff($required_sheets, $available_sheets);
                        if (!empty($missing_sheets)) {
                            throw new Exception(sprintf('Missing required sheets: %s. Please ensure your spreadsheet contains Courses, Lessons, and Topics sheets.', implode(', ', $missing_sheets)));
                        }

                        // Validate sheets are not empty
                        foreach ($required_sheets as $sheet_name) {
                            $spreadsheet->setActiveSheetIndexByName($sheet_name);
                            $sheet_data = $spreadsheet->getActiveSheet()->toArray();
                            // Check if Courses sheet has data (the original had a typo checking for 'course' instead of 'Courses')
                            if ($sheet_name == 'Courses') {
                                if (empty($sheet_data) || count($sheet_data) <= 1) {
                                    throw new Exception(sprintf('%s sheet is empty or contains only headers.', $sheet_name));
                                }
                            }
                        }
                    }

                } catch (Exception $e) {
                    // Clean up file on validation failure
                    if (file_exists($filepath)) {
                        unlink($filepath);
                    }
                    wp_send_json(['success' => false, 'message' => $e->getMessage()], 400);
                    return;
                }

                // PROCEED WITH IMPORT ONLY IF VALIDATION PASSED
                $imported_course_ids = [];
                $imported_lesson_ids = [];
                $imported_topic_ids = [];
                $import_errors = [];

                // Import courses
                try {
                    if ($ext !== 'json') {
                        $spreadsheet->setActiveSheetIndexByName('Courses');
                        $course_data = $spreadsheet->getActiveSheet()->toArray();
                    }
                    $imported_course_ids = $this->save_courses($course_data);
                    if ($imported_course_ids === false) {
                        $import_errors[] = __('Failed to import courses.', 'learndash-course-import-export');
                    }
                } catch (Exception $e) {
                    error_log('LearnDash Import Error importing courses: ' . $e->getMessage());
                    $import_errors[] = __('Failed to import courses.', 'learndash-course-import-export');
                }

                // Import lessons and topics only if courses imported successfully
                if (!empty($imported_course_ids) && empty($import_errors)) {
                    try {
                        if ($ext !== 'json') {
                            $spreadsheet->setActiveSheetIndexByName('Lessons');
                            $lesson_data = $spreadsheet->getActiveSheet()->toArray();
                        }
                        $imported_lesson_ids = $this->save_lessons($lesson_data);
                    } catch (Exception $e) {
                        error_log('LearnDash Import Error importing lessons: ' . $e->getMessage());
                        $import_errors[] = __('Failed to import lessons.', 'learndash-course-import-export');
                    }

                    try {
                        if ($ext !== 'json') {
                            $spreadsheet->setActiveSheetIndexByName('Topics');
                            $topic_data = $spreadsheet->getActiveSheet()->toArray();
                        }
                        $imported_topic_ids = $this->save_topics($topic_data);
                    } catch (Exception $e) {
                        error_log('LearnDash Import Error importing topics: ' . $e->getMessage());
                        $import_errors[] = __('Failed to import topics.', 'learndash-course-import-export');
                    }
                }

                // Clean up uploaded file
                if (file_exists($filepath)) {
                    unlink($filepath);
                }

                // Send response
                $response_data = [
                    'success' => empty($import_errors),
                    'c_ids' => $imported_course_ids ?: [],
                    'l_ids' => $imported_lesson_ids ?: [],
                    't_ids' => $imported_topic_ids ?: []
                ];

                if (empty($import_errors)) {
                    $response_data['message'] = __('Import completed successfully.', 'learndash-course-import-export');
                    wp_send_json($response_data, 200);
                } else {
                    $response_data['message'] = implode(' ', $import_errors);
                    $response_data['errors'] = $import_errors;
                    wp_send_json($response_data, 206);
                }

            } catch (Exception $e) {
                // Clean up on critical error
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
                error_log('LearnDash Import Critical Error: ' . $e->getMessage());
                wp_send_json(['success' => false, 'message' => __('A critical error occurred during import. Please check the server logs and try again.', 'learndash-course-import-export')], 500);
            }
        }

        private function get_docx_paragraph_list_info(DOMNode $p, DOMXPath $xpath, array $numbering): array
        {
            $num_pr = $xpath->query('./w:pPr/w:numPr', $p)->item(0);

            if (!$num_pr) {
                return [
                    'type'  => '',
                    'level' => 0,
                ];
            }

            $num_id = $xpath->evaluate('string(./w:numId/@w:val)', $num_pr);
            $ilvl   = $xpath->evaluate('string(./w:ilvl/@w:val)', $num_pr);

            if ($ilvl === '') {
                $ilvl = '0';
            }

            $level_definition = $numbering[$num_id][$ilvl] ?? [];
            $format = is_array($level_definition)
                ? ($level_definition['format'] ?? '')
                : $level_definition;
            $level_text = is_array($level_definition)
                ? ($level_definition['text'] ?? '')
                : '';
            $level_font = is_array($level_definition)
                ? ($level_definition['font'] ?? '')
                : '';
            $start = is_array($level_definition)
                ? max(1, (int) ($level_definition['start'] ?? 1))
                : 1;

            if (in_array($format, ['bullet', 'bulletText'], true)) {
                $list_style = $this->get_docx_bullet_list_style($level_text, $level_font, (int) $ilvl);

                return [
                    'type'       => 'ul',
                    'level'      => (int) $ilvl,
                    'attributes' => ' class="ldcie-imported-list ldcie-list-style-' . esc_attr($list_style) . '" style="list-style-type: ' . esc_attr($list_style) . ' !important;"',
                    'signature'  => $num_id . ':' . $list_style,
                ];
            }

            $ordered_styles = [
                'decimal'    => 'decimal',
                'decimalZero' => 'decimal-leading-zero',
                'lowerLetter' => 'lower-alpha',
                'upperLetter' => 'upper-alpha',
                'lowerRoman'  => 'lower-roman',
                'upperRoman'  => 'upper-roman',
            ];

            if (isset($ordered_styles[$format])) {
                $style_name = $ordered_styles[$format];
                $attributes = ' class="ldcie-imported-list ldcie-list-style-' . esc_attr($style_name) . '" style="list-style-type: ' . esc_attr($style_name) . ' !important;"';

                if ($start !== 1) {
                    $attributes .= ' start="' . $start . '"';
                }

                return [
                    'type'       => 'ol',
                    'level'      => (int) $ilvl,
                    'attributes' => $attributes,
                    'signature'  => $num_id . ':' . $format . ':' . $start,
                ];
            }

            return [
                'type'  => '',
                'level' => 0,
            ];
        }

        /** Map common Word bullet glyphs to browser-supported list marker styles. */
        private function get_docx_bullet_list_style(string $level_text, string $level_font, int $level): string
        {
            $glyph = html_entity_decode(trim($level_text), ENT_QUOTES | ENT_XML1, 'UTF-8');
            $font = strtolower(trim($level_font));

            // Google Docs exports its square marker as U+2022 in Wingdings.
            // The glyph alone is therefore insufficient to identify its style.
            if (strpos($font, 'wingdings') !== false || strpos($font, 'webdings') !== false) {
                return 'square';
            }

            // Word commonly stores these as Symbol/Wingdings private-use glyphs.
            if (in_array($glyph, ["\u{F0A7}", "\u{25A0}", "\u{25AA}", "\u{25AB}", "\u{25A1}"], true)) {
                return 'square';
            }

            if (in_array($glyph, ['o', 'O', "\u{25CB}", "\u{25E6}", "\u{F0A1}"], true)) {
                return 'circle';
            }

            if (in_array($glyph, ["\u{2022}", "\u{F0B7}", "\u{25CF}"], true)) {
                return 'disc';
            }

            $fallbacks = ['disc', 'circle', 'square'];

            return $fallbacks[$level % count($fallbacks)];
        }

        private function append_docx_nested_list_item(
            string &$html,
            array &$list_stack,
            string $list_type,
            int $level,
            string $li_content,
            string $li_attributes = '',
            string $list_attributes = '',
            string $list_signature = ''
        ): void {
            // Close deeper levels when moving back up.
            while (count($list_stack) > $level + 1) {
                $closing_list = array_pop($list_stack);
                $html .= '</li></' . $closing_list['type'] . '>';
            }

            // Same level, close previous item first.
            if (count($list_stack) === $level + 1) {
                $html .= '</li>';
            }

            // Open missing parent levels.
            while (count($list_stack) < $level + 1) {
                $html .= '<' . $list_type . $list_attributes . '>';
                $list_stack[] = [
                    'type'      => $list_type,
                    'signature' => $list_signature,
                ];
            }

            // If same level changed from ul to ol or ol to ul, close and reopen.
            $current_index = count($list_stack) - 1;

            $current_list = $list_stack[$current_index] ?? [];

            if (($current_list['type'] ?? '') !== $list_type || ($current_list['signature'] ?? '') !== $list_signature) {
                $old_list = array_pop($list_stack);
                $html .= '</' . $old_list['type'] . '>';
                $html .= '<' . $list_type . $list_attributes . '>';
                $list_stack[] = [
                    'type'      => $list_type,
                    'signature' => $list_signature,
                ];
            }

            $html .= '<li' . $li_attributes . '>' . $li_content;
        }

        private function close_docx_nested_lists(string &$html, array &$list_stack): void
        {
            while (!empty($list_stack)) {
                $list = array_pop($list_stack);
                $html .= '</li></' . $list['type'] . '>';
            }
        }

        private function parse_docx_relationships(string $rels_path, string $extract_path): array
        {
            $dom = new DOMDocument();
            $dom->load($rels_path);

            $map = [
                'links' => [],
                'images' => [],
            ];

            foreach ($dom->getElementsByTagName('Relationship') as $rel) {
                $id = $rel->getAttribute('Id');
                $target = $rel->getAttribute('Target');
                $type = $rel->getAttribute('Type');

                if (strpos($type, '/hyperlink') !== false) {
                    $map['links'][$id] = $target;
                }

                if (strpos($type, '/image') !== false) {
                    $map['images'][$id] = trailingslashit($extract_path) . 'word/' . $target;
                }
            }

            return $map;
        }

        private function parse_docx_course_document_xml(
            string $document_xml,
            array $rels,
            array $numbering = [],
            array $style_alignments = []
        ): array
        {
            $dom = new DOMDocument();
            $dom->load($document_xml);

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
            $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
            $xpath->registerNamespace('wp', 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing');
            $xpath->registerNamespace('pic', 'http://schemas.openxmlformats.org/drawingml/2006/picture');

            $courses = [['title', 'content']];
            $lessons = [['title', 'content', 'course', 'shared_course']];
            $topics  = [['title', 'content', 'course', 'lesson', 'shared_course', 'shared_lesson']];

            $current_type = '';
            $current_course = '';
            $current_lesson = '';
            $current_title = '';
            $current_content = '';
            $pending_type = '';
            $list_stack = [];

            foreach ($xpath->query('//w:body/*') as $node) {
                if ($node->nodeName === 'w:tbl') {
                    if ($current_type) {
                        $this->close_docx_nested_lists($current_content, $list_stack);
                        $current_content .= $this->docx_table_to_html($node, $xpath, $rels, $style_alignments);
                    }

                    continue;
                }

                if ($node->nodeName !== 'w:p') {
                    continue;
                }

                $paragraph_text = $this->docx_paragraph_to_plain_text($node, $xpath);
                $normalized_text = strtoupper(trim($paragraph_text));

                // Detect [LDCIE_COURSE], [LDCIE_LESSON], [LDCIE_TOPIC].
                if (isset($this->docx_import_markers[$normalized_text])) {
                    $this->close_docx_nested_lists($current_content, $list_stack);

                    $this->push_docx_import_item(
                        $courses,
                        $lessons,
                        $topics,
                        $current_type,
                        $current_title,
                        $current_content,
                        $current_course,
                        $current_lesson
                    );

                    $pending_type = $this->docx_import_markers[$normalized_text];

                    $current_type = '';
                    $current_title = '';
                    $current_content = '';

                    continue;
                }

                // First non-empty paragraph after marker is title.
                if ($pending_type) {
                    if ($paragraph_text === '') {
                        continue;
                    }

                    $current_type = $pending_type;
                    $current_title = $paragraph_text;
                    $current_content = '';

                    if ($current_type === 'course') {
                        $current_course = $current_title;
                        $current_lesson = '';
                    } elseif ($current_type === 'lesson') {
                        $current_lesson = $current_title;
                    }

                    $pending_type = '';

                    continue;
                }

                if (!$current_type) {
                    continue;
                }

                $list_info = $this->get_docx_paragraph_list_info($node, $xpath, $numbering);

                if (!empty($list_info['type'])) {
                    $li_content = $this->docx_paragraph_inner_html($node, $xpath, $rels);

                    if (!$this->docx_html_has_content($li_content)) {
                        continue;
                    }

                    $li_attributes = $this->get_docx_alignment_html_attributes(
                        $this->get_docx_paragraph_alignment($node, $xpath, $style_alignments)
                    );

                    $this->append_docx_nested_list_item(
                        $current_content,
                        $list_stack,
                        $list_info['type'],
                        $list_info['level'],
                        $li_content,
                        $li_attributes,
                        $list_info['attributes'] ?? '',
                        $list_info['signature'] ?? ''
                    );

                    continue;
                }

                $this->close_docx_nested_lists($current_content, $list_stack);

                $paragraph_html = $this->docx_paragraph_to_html($node, $xpath, $rels, $style_alignments);

                if ($this->docx_html_has_content($paragraph_html)) {
                    $current_content .= $paragraph_html;
                }
            }

            $this->close_docx_nested_lists($current_content, $list_stack);

            $this->push_docx_import_item(
                $courses,
                $lessons,
                $topics,
                $current_type,
                $current_title,
                $current_content,
                $current_course,
                $current_lesson
            );

            return [
                'courses' => $courses,
                'lessons' => $lessons,
                'topics' => $topics,
            ];
        }

        private function close_docx_open_list(string &$html, string &$open_list): void
        {
            if ($open_list) {
                $html .= '</' . $open_list . '>';
                $open_list = '';
            }
        }

        private function push_docx_import_item(
            array &$courses,
            array &$lessons,
            array &$topics,
            string $type,
            string $title,
            string $content,
            string $course_title,
            string $lesson_title
        ): void {
            if (!$type || !$title) {
                return;
            }

            $content = trim($content);

            if ($type === 'course') {
                $courses[] = [
                    $title,
                    $content,
                ];
            }

            if ($type === 'lesson') {
                $lessons[] = [
                    $title,
                    $content,
                    $course_title,
                    $course_title,
                ];
            }

            if ($type === 'topic') {
                $topics[] = [
                    $title,
                    $content,
                    $course_title,
                    $lesson_title,
                    $course_title,
                    $lesson_title,
                ];
            }
        }

        private function get_docx_heading_level_from_paragraph(DOMNode $p, DOMXPath $xpath): int
        {
            $style = $xpath->evaluate('string(.//w:pStyle/@w:val)', $p);

            if (!$style) {
                return 0;
            }

            if (preg_match('/Heading([1-6])|heading([1-6])/i', $style, $matches)) {
                foreach ($matches as $match) {
                    if (is_numeric($match)) {
                        return (int) $match;
                    }
                }
            }

            return 0;
        }

        private function docx_paragraph_to_html(
            DOMNode $p,
            DOMXPath $xpath,
            array $rels,
            array $style_alignments = []
        ): string
        {
            $content = $this->docx_paragraph_inner_html($p, $xpath, $rels);

            if (!$this->docx_html_has_content($content)) {
                return '';
            }

            $attributes = $this->get_docx_alignment_html_attributes(
                $this->get_docx_paragraph_alignment($p, $xpath, $style_alignments)
            );

            $heading_level = $this->get_docx_heading_level_from_paragraph($p, $xpath);

            if ($heading_level >= 1 && $heading_level <= 6) {
                return '<h' . $heading_level . $attributes . '>' . $content . '</h' . $heading_level . '>';
            }

            if ($this->is_docx_blockquote_paragraph($p, $xpath)) {
                return '<blockquote><p' . $attributes . '>' . $content . '</p></blockquote>';
            }

            return '<p' . $attributes . '>' . $content . '</p>';
        }

        private function map_docx_alignment_value_to_css(string $align): string
        {
            $align = strtolower(trim($align));

            if ($align === '') {
                return '';
            }

            if (in_array($align, ['left', 'start'], true)) {
                return 'left';
            }

            if ($align === 'center') {
                return 'center';
            }

            if (in_array($align, ['right', 'end'], true)) {
                return 'right';
            }

            if (in_array($align, ['both', 'justify', 'distribute', 'thaidistribute', 'mediumkashida', 'highkashida', 'lowkashida'], true)) {
                return 'justify';
            }

            return '';
        }

        private function get_docx_paragraph_alignment(DOMNode $p, DOMXPath $xpath, array $style_alignments = []): string
        {
            $align = $this->map_docx_alignment_value_to_css(
                $xpath->evaluate('string(./w:pPr/w:jc/@w:val)', $p)
            );

            if ($align !== '') {
                return $align;
            }

            $style_id = trim($xpath->evaluate('string(./w:pPr/w:pStyle/@w:val)', $p));

            if ($style_id !== '' && isset($style_alignments[$style_id])) {
                return $this->map_docx_alignment_value_to_css($style_alignments[$style_id]);
            }

            return '';
        }

        private function get_docx_alignment_html_attributes(string $alignment): string
        {
            if ($alignment === '') {
                return '';
            }

            return sprintf(
                ' class="%s" style="text-align:%s;"',
                esc_attr('has-text-align-' . $alignment),
                esc_attr($alignment)
            );
        }

        private function docx_paragraph_inner_html(DOMNode $p, DOMXPath $xpath, array $rels): string
        {
            $content = '';

            foreach ($p->childNodes as $child) {
                if ($child->nodeName === 'w:r') {
                    $content .= $this->docx_run_to_html($child, $xpath, $rels);
                }

                if ($child->nodeName === 'w:hyperlink') {
                    $r_id = $child->getAttribute('r:id');
                    $href = $rels['links'][$r_id] ?? '';
                    $link_text = '';
                    $link_text_plain = '';

                    foreach ($child->childNodes as $link_child) {
                        if ($link_child->nodeName === 'w:r') {
                            $link_text .= $this->docx_run_to_html($link_child, $xpath, $rels);
                            $link_text_plain .= $this->docx_paragraph_to_plain_text($link_child, $xpath);
                        }
                    }

                    if ($href) {
                        // If the visible text is just the URL (e.g. Word auto-linked a bare URL),
                        // output the raw URL so WordPress [embed] shortcodes work correctly.
                        $plain_trimmed = trim(html_entity_decode(wp_strip_all_tags($link_text_plain), ENT_QUOTES, 'UTF-8'));
                        $href_trimmed  = rtrim($href, '/');
                        $plain_no_slash = rtrim($plain_trimmed, '/');

                        if ($plain_trimmed === '' || $plain_no_slash === $href_trimmed || $plain_trimmed === $href) {
                            $content .= esc_url($href);
                        } else {
                            $content .= '<a href="' . esc_url($href) . '">' . $link_text . '</a>';
                        }
                        // $content .= '<a href="' . esc_url($href) . '">' . $link_text . '</a>';
                    } else {
                        $content .= $link_text;
                    }
                }
            }

            return $content;
        }

        private function is_docx_blockquote_paragraph(DOMNode $p, DOMXPath $xpath): bool
        {
            $style = strtolower($xpath->evaluate('string(./w:pPr/w:pStyle/@w:val)', $p));

            if (strpos($style, 'quote') !== false) {
                return true;
            }

            $left_indent = $xpath->evaluate('string(./w:pPr/w:ind/@w:left)', $p);

            return is_numeric($left_indent) && (int) $left_indent >= 720;
        }

        private function docx_run_to_html(DOMNode $run, DOMXPath $xpath, array $rels): string
        {
            $text = '';

            foreach ($xpath->query('./w:t', $run) as $t) {
                $text .= esc_html($t->nodeValue);
            }

            foreach ($xpath->query('./w:tab', $run) as $tab) {
                $text .= '&nbsp;&nbsp;&nbsp;&nbsp;';
            }

            foreach ($xpath->query('./w:br | ./w:cr', $run) as $br) {
                $text .= '<br>';
            }

            $text .= $this->docx_images_in_node_to_html($run, $xpath, $rels);

            if ($text === '') {
                return '';
            }

            $rpr = $xpath->query('./w:rPr', $run)->item(0);

            if ($rpr) {
                if ($xpath->query('./w:b', $rpr)->length) {
                    $text = '<strong>' . $text . '</strong>';
                }

                if ($xpath->query('./w:i', $rpr)->length) {
                    $text = '<em>' . $text . '</em>';
                }

                if ($xpath->query('./w:u', $rpr)->length) {
                    $text = '<u>' . $text . '</u>';
                }

                if ($xpath->query('./w:strike', $rpr)->length || $xpath->query('./w:dstrike', $rpr)->length) {
                    $text = '<s>' . $text . '</s>';
                }

                $vert_align = $xpath->evaluate('string(./w:vertAlign/@w:val)', $rpr);

                if ($vert_align === 'superscript') {
                    $text = '<sup>' . $text . '</sup>';
                } elseif ($vert_align === 'subscript') {
                    $text = '<sub>' . $text . '</sub>';
                }

                $styles = [];

                $color = $xpath->evaluate('string(./w:color/@w:val)', $rpr);
                if ($color && strtolower($color) !== 'auto' && preg_match('/^[0-9A-Fa-f]{6}$/', $color)) {
                    $styles[] = 'color:#' . $color;
                }

                $highlight = $xpath->evaluate('string(./w:highlight/@w:val)', $rpr);
                if ($highlight && strtolower($highlight) !== 'none') {
                    $styles[] = 'background-color:' . esc_attr($highlight);
                }

                $size = $xpath->evaluate('string(./w:sz/@w:val)', $rpr);
                if ($size && is_numeric($size)) {
                    $styles[] = 'font-size:' . ((int) $size / 2) . 'pt';
                }

                if (!empty($styles)) {
                    $text = '<span style="' . esc_attr(implode(';', $styles)) . '">' . $text . '</span>';
                }
            }

            return $text;
        }

        private function docx_images_in_node_to_html(DOMNode $node, DOMXPath $xpath, array $rels): string
        {
            $html = '';

            // Modern DOCX images: <a:blip r:embed="rId...">
            foreach ($xpath->query('.//a:blip', $node) as $blip) {
                $embed_id = $blip->getAttribute('r:embed');

                if (!$embed_id) {
                    $embed_id = $blip->getAttributeNS(
                        'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
                        'embed'
                    );
                }

                if (!$embed_id || empty($rels['images'][$embed_id])) {
                    continue;
                }

                $html .= $this->move_docx_import_image_to_uploads($rels['images'][$embed_id]);
            }

            // Legacy/VML DOCX images: <v:imagedata r:id="rId...">
            foreach ($xpath->query('.//*[local-name()="imagedata"]', $node) as $image_data) {
                $embed_id = $image_data->getAttribute('r:id');

                if (!$embed_id) {
                    $embed_id = $image_data->getAttributeNS(
                        'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
                        'id'
                    );
                }

                if (!$embed_id || empty($rels['images'][$embed_id])) {
                    continue;
                }

                $html .= $this->move_docx_import_image_to_uploads($rels['images'][$embed_id]);
            }

            return $html;
        }

        private function move_docx_import_image_to_uploads(string $source_path): string
        {
            if (!file_exists($source_path)) {
                error_log('DOCX import image source missing: ' . $source_path);
                return '';
            }

            $upload_dir = wp_upload_dir();

            $filename = wp_unique_filename($upload_dir['path'], basename($source_path));
            $target = trailingslashit($upload_dir['path']) . $filename;

            if (!copy($source_path, $target)) {
                error_log('DOCX import image copy failed. Source: ' . $source_path . ' Target: ' . $target);
                return '';
            }

            $url = trailingslashit($upload_dir['url']) . $filename;

            error_log('DOCX import image copied: ' . $url);

            return '<img src="' . esc_url($url) . '" alt="" style="max-width:100%;height:auto;" />';
        }

        private function docx_table_to_html(
            DOMNode $table,
            DOMXPath $xpath,
            array $rels,
            array $style_alignments = []
        ): string
        {
            $html = '<table border="1" cellpadding="6" cellspacing="0"><tbody>';

            foreach ($xpath->query('./w:tr', $table) as $tr) {
                $html .= '<tr>';

                foreach ($xpath->query('./w:tc', $tr) as $tc) {
                    $cell_html = '';

                    foreach ($xpath->query('./w:p', $tc) as $p) {
                        $paragraph_html = $this->docx_paragraph_to_html($p, $xpath, $rels, $style_alignments);

                        if ($this->docx_html_has_content($paragraph_html)) {
                            $cell_html .= $paragraph_html;
                        }
                    }

                    $html .= '<td>' . $cell_html . '</td>';
                }

                $html .= '</tr>';
            }

            $html .= '</tbody></table>';

            return $html;
        }

        private function docx_paragraph_to_plain_text(DOMNode $p, DOMXPath $xpath): string
        {
            $text = '';

            foreach ($xpath->query('.//w:t', $p) as $t) {
                $text .= $t->nodeValue;
            }

            $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
            $text = preg_replace('/\s+/u', ' ', $text);

            return trim($text);
        }

        private function docx_html_has_content(string $html): bool
        {
            if (trim(wp_strip_all_tags($html)) !== '') {
                return true;
            }

            return (bool) preg_match('/<(img|table|iframe|embed|video|audio|hr)\b/i', $html);
        }

        /**
         * Save the imported courses.
         *
         * @param array $courses Array of courses to save.
         * @return array|integer Array of saved courses or 0 if no courses to save.
         */
        private function save_courses($courses)
        {
            try {
                $course_ids = array();
                // Validate input
                if (!is_array($courses) || count($courses) <= 1) {
                    error_log('LearnDash Import: Invalid courses data provided');
                    return false;
                }
                $header_row = [];
                $row_data = [];
                $processed_count = 0;
                $error_count = 0;
                // Loop through each course row
                foreach ($courses as $row => $columns) {
                    try {
                        if ($row === 0) {
                            // Process header row to get column names
                            if (!is_array($columns)) {
                                error_log('LearnDash Import: Invalid header row format');
                                return false;
                            }
                            foreach ($columns as $column) {
                                $col_name = strtolower(preg_replace('/\s+/', '_', trim($column)));
                                $header_row[] = $col_name;
                            }
                            // Validate required columns exist
                            if (!in_array('title', $header_row)) {
                                error_log('LearnDash Import: Missing required "title" column in courses');
                                return false;
                            }
                        } else {
                            // Validate row data
                            if (!is_array($columns) || count($columns) !== count($header_row)) {
                                error_log("LearnDash Import: Row $row has mismatched column count");
                                $error_count++;
                                continue;
                            }
                            // Combine header row with current row data
                            $row_data = array_combine($header_row, $columns);

                            if ($row_data === false) {
                                error_log("LearnDash Import: Failed to combine header with row $row");
                                $error_count++;
                                continue;
                            }
                            // Check if the title is provided and valid
                            if (empty($row_data['title']) || !is_string($row_data['title'])) {
                                error_log("LearnDash Import: Row $row missing or invalid title");
                                $error_count++;
                                continue;
                            }
                            // Prepare post data for insertion
                            $post = array(
                                'post_title' => trim(html_entity_decode($row_data['title'], ENT_QUOTES, 'UTF-8')),
                                'post_type' => 'sfwd-courses',
                                'post_content' => isset($row_data['content']) ?
                                    html_entity_decode($row_data['content'], ENT_QUOTES, 'UTF-8') : '',
                                'post_status' => $this->get_course_status(),
                                'post_author' => get_current_user_id(),
                            );
                            // Validate post data
                            if (empty($post['post_title'])) {
                                error_log("LearnDash Import: Row $row has empty title after sanitization");
                                $error_count++;
                                continue;
                            }
                            // Check if course already exists
                            $course_exist = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title(
                                $row_data['title'],
                                OBJECT,
                                'sfwd-courses'
                            );
                            // Insert or update the course
                            if ($course_exist !== null) {
                                $post['ID'] = $course_exist->ID;
                                $course_id = wp_update_post($post);
                            } else {
                                $course_id = wp_insert_post($post);
                            }
                            // Validate course creation/update
                            if (is_wp_error($course_id) || !$course_id) {
                                $error_message = is_wp_error($course_id) ? $course_id->get_error_message() : __('Unknown error', 'learndash-course-import-export');
                                error_log("LearnDash Import: Failed to save course '{$row_data['title']}': $error_message");
                                $error_count++;
                                continue;
                            }
                            // Process additional course data
                            try {
                                $this->elementormeta_decode($row_data, $course_id);

                                // Log course import event
                                if ('1' === $this->plugin_settings['ldcie_wp_log']) {
                                    $this->log_event('course', $course_id);
                                }
                                // Link course to a Quiz if needed
                                if (isset($row_data['course_id'])) {
                                    set_transient('ld_cie_course_' . $row_data['course_id'], $course_id, DAY_IN_SECONDS);
                                }
                                // Process course settings
                                $this->process_course_settings($course_id, $row_data);
                                // Import featured image
                                if (!empty($row_data['course_image'])) {
                                    $this->import_feature_image($course_id, $row_data['course_image']);
                                }
                                // Import post categories and tags
                                if (!empty($row_data['category'])) {
                                    $this->learndash_course_import_export_post_categories(
                                        $row_data['category'],
                                        $course_id,
                                        'ld_course_category'
                                    );
                                }
                                if (!empty($row_data['tag'])) {
                                    $this->learndash_course_import_export_post_categories(
                                        $row_data['tag'],
                                        $course_id,
                                        'ld_course_tag'
                                    );
                                }
                                // Build course link
                                $link = add_query_arg(
                                    array('post' => $course_id, 'action' => 'edit'),
                                    esc_url(admin_url('post.php'))
                                );
                                // Add course data to the list
                                $course_ids[] = array(
                                    'id' => $course_id,
                                    'name' => html_entity_decode($row_data['title'], ENT_QUOTES, 'UTF-8'),
                                    'link' => $link
                                );
                                $processed_count++;
                            } catch (Exception $e) {
                                error_log("LearnDash Import: Error processing course metadata for '{$row_data['title']}': " . $e->getMessage());
                                $error_count++;
                            }
                        }
                    } catch (Exception $e) {
                        error_log("LearnDash Import: Error processing course row $row: " . $e->getMessage());
                        $error_count++;
                        continue;
                    }
                }
                // Set course prerequisites with error handling
                try {
                    if (!empty($course_ids)) {
                        $this->set_course_prerequisite($course_ids);
                    }
                } catch (Exception $e) {
                    error_log('LearnDash Import: Error setting course prerequisites: ' . $e->getMessage());
                }
                // Log import summary
                error_log("LearnDash Import: Courses processed: $processed_count, errors: $error_count");
                return !empty($course_ids) ? $course_ids : false;
            } catch (Exception $e) {
                error_log('LearnDash Import: Critical error in save_courses: ' . $e->getMessage());
                return false;
            }
        }

        /**
         * Process course settings with error handling
         * 
         * @param int $course_id The course ID
         * @param array $row_data The course data
         */
        private function process_course_settings($course_id, $row_data)
        {
            try {
                $course_settings = array();
                // Get available course settings
                $settings = Learndash_Course_Import_Export_Helper::get_course_settings();
                if (!is_array($settings)) {
                    error_log('LearnDash Import: Failed to get course settings');
                    return;
                }
                // Loop through settings and update metadata
                foreach ($settings as $setting) {
                    // if (!isset($row_data[$setting])) {
                    //     continue;
                    // }
                    if (!array_key_exists($setting, $row_data)) {
                        continue; // ✅ Only skip if column doesn't exist
                    }
                    $value = $row_data[$setting];
                    // Normalize Google Sheets empty values
                    if (null === $value || '' === trim((string) $value)) {
                        // Remove from LearnDash settings array
                        unset($course_settings['sfwd-courses_' . $setting]);
                        // Remove setting via LearnDash API
                        learndash_update_setting($course_id, $setting, '');
                        // Remove known meta keys
                        delete_post_meta($course_id, 'sfwd-courses_' . $setting);
                        delete_post_meta($course_id, $setting);
                        // Special case
                        if ('course_prerequisite' === $setting) {
                            delete_post_meta($course_id, '_course_prerequisite');
                        }
                        continue; // ⛔ Do not apply this setting
                    }
                    try {
                        if ('course_prerequisite' === $setting) {
                            update_post_meta($course_id, '_course_prerequisite', $row_data[$setting]);
                        } else {
                            $course_settings['sfwd-courses_' . $setting] = $row_data[$setting];
                        }
                        // Handle specific settings
                        $specific_settings = array(
                            'course_price_billing_p3',
                            'course_price_billing_t3',
                            'course_trial_duration_t1',
                            'course_trial_duration_p1',
                            'course_price_type',
                            '_ld_price_type',
                        );
                        if (in_array($setting, $specific_settings, true)) {
                            update_post_meta($course_id, $setting, $row_data[$setting]);
                        }
                        learndash_update_setting($course_id, $setting, $row_data[$setting]);
                    } catch (Exception $e) {
                        error_log("LearnDash Import: Error processing setting '$setting' for course $course_id: " . $e->getMessage());
                    }
                }
                // Update course settings metadata
                if (!empty($course_settings)) {
                    // error_log('$course_settings ' . var_export($course_settings,true));
                    update_post_meta($course_id, '_sfwd-courses', $course_settings, true);
                }
                // Update course sections
                if (isset($row_data['course_sections'])) {
                    update_post_meta($course_id, 'course_sections', $row_data['course_sections']);
                }
            } catch (Exception $e) {
                error_log("LearnDash Import: Error in process_course_settings for course $course_id: " . $e->getMessage());
            }
        }

        function elementormeta_decode($data, $post_id)
        {
            global $wpdb;
            if (!function_exists('is_plugin_active')) {
                include_once(ABSPATH . 'wp-admin/includes/plugin.php');
            }
            if (is_plugin_active('elementor/elementor.php') || is_plugin_active('beaver-builder-lite-version/fl-builder.php') || is_plugin_active('bb-plugin/fl-builder.php')) {

                $combined_data = '';
                $combined_key = '';
                $post_id = absint($post_id);

                foreach ($data as $key => $value) {

                    if (strpos($key, "_elementor") > -1) {
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query needed for plugin compatibility.
                        $dd = $wpdb->get_row(
                            $wpdb->prepare(
                                "SELECT * FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s",
                                $post_id,
                                $key
                            )
                        );
                        if ($dd) {
                            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                            $wpdb->update($wpdb->postmeta, ['post_id' => $post_id, 'meta_key' => $key, 'meta_value' => $value], ['meta_id' => $dd->meta_id]);
                        } else {
                            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                            $wpdb->insert($wpdb->postmeta, ['post_id' => $post_id, 'meta_key' => $key, 'meta_value' => $value]);
                        }
                    } elseif (strpos($key, "_fl_builder_data") !== false && strpos($key, "_fl_builder_data_settings") == false) {
                        $combined_key = "_fl_builder_data";
                        // Collect all parts of _fl_builder_data (including _fl_builder_data_1, _fl_builder_data_2, etc.)
                        if (!empty($value)) {
                            $combined_data .= $value;
                        }
                    } elseif (strpos($key, "_fl_builder") > -1) {
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query needed for plugin compatibility.
                        $dd = $wpdb->get_row(
                            $wpdb->prepare(
                                "SELECT * FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s",
                                $post_id,
                                $key
                            )
                        );
                        if ($dd) {
                            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                            $wpdb->update($wpdb->postmeta, ['post_id' => $post_id, 'meta_key' => $key, 'meta_value' => $value], ['meta_id' => $dd->meta_id]);
                        } else {
                            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                            $wpdb->insert($wpdb->postmeta, ['post_id' => $post_id, 'meta_key' => $key, 'meta_value' => $value]);
                        }
                    }
                }

                // Now handle the combined _fl_builder_data
                if (!empty($combined_data)) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query needed for plugin compatibility.
                    $dd = $wpdb->get_row(
                        $wpdb->prepare(
                            "SELECT * FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = '_fl_builder_data'",
                            $post_id
                        )
                    );
                    if ($dd) {
                        // Update the combined _fl_builder_data
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                        $wpdb->update($wpdb->postmeta, ['post_id' => $post_id, 'meta_key' => $combined_key, 'meta_value' => $combined_data], ['meta_id' => $dd->meta_id]);
                    } else {
                        // Insert the combined _fl_builder_data if it doesn't exist
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                        $wpdb->insert($wpdb->postmeta, ['post_id' => $post_id, 'meta_key' => $combined_key, 'meta_value' => $combined_data]);
                    }
                }

            }
        }

        /**
         * Save the imported lessons.
         *
         * @param array $lessons Array of lessons to save.
         */
        private function save_lessons($lessons)
        {
            $lesson_ids = [];
            if (count($lessons) > 1) {
                $header_row = [];
                $row_data = [];

                foreach ($lessons as $row => $columns) {
                    if ($row === 0) {
                        foreach ($columns as $column) {
                            $col_name = strtolower(preg_replace('/\s+/', '_', trim($column)));
                            $header_row[] = $col_name;
                        }
                    } else {
                        $row_data = array_combine($header_row, $columns);

                        if (!empty($row_data['title'])) {
                            $lesson_post = array(
                                'post_title' => html_entity_decode($row_data['title'], ENT_QUOTES, 'UTF-8'),
                                'post_type' => 'sfwd-lessons',
                                'post_content' => isset($row_data['content']) ? html_entity_decode($row_data['content'], ENT_QUOTES, 'UTF-8') : 'content',
                                'post_status' => $this->get_course_status(),
                                'post_author' => get_current_user_id(),
                            );

                            $lesson_exist = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data['title'], OBJECT, 'sfwd-lessons');
                            $should_update_content = true;
                            if ($lesson_exist !== null) {
                                if ($this->is_update_duplicate()) {
                                    $lesson_post['ID'] = $lesson_exist->ID;
                                    $lesson_id = wp_update_post($lesson_post);
                                    $old_lesson_id = $lesson_id;
                                } else {
                                    $lesson_id = wp_insert_post($lesson_post);
                                }
                            } else {
                                $lesson_id = wp_insert_post($lesson_post);
                            }

                            if ($should_update_content) {
                                $this->elementormeta_decode($row_data, $lesson_id);
                            }

                            if (!empty($lesson_id)) {
                                $lesson_ids[] = $lesson_id;
                                // Log lesson import event.
                                if ('1' === $this->plugin_settings['ldcie_wp_log']) {
                                    $this->log_event('Lesson', $lesson_id);
                                }

                                // Link lesson to a Quiz if needed.
                                if (isset($row_data['lesson_id'])) {
                                    set_transient('ld_cie_lesson_' . $row_data['lesson_id'], $lesson_id, DAY_IN_SECONDS);
                                }

                                // Get course object based on shared steps setting.
                                $course_title_key = learndash_is_course_shared_steps_enabled() ? 'shared_course' : 'course';
                                $post = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data[$course_title_key], OBJECT, 'sfwd-courses');

                                if (empty($post)) {
                                    // If the initial lookup failed, use the other course title key
                                    $alternate_course_title_key = $course_title_key === 'shared_course' ? 'course' : 'shared_course';
                                    $post = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data[$alternate_course_title_key], OBJECT, 'sfwd-courses');
                                }

                                if ($should_update_content) {
                                    $lesson_settings = array();
                                    $settings = Learndash_Course_Import_Export_Helper::get_lesson_settings();

                                    foreach ($settings as $setting) {
                                        $value = $row_data[$setting] ?? '';
                                        $lesson_settings['sfwd-lessons_' . $setting] = $value;
                                        learndash_update_setting($lesson_id, $setting, $value);

                                        // $lesson_settings['sfwd-lessons_' . $setting] = $row_data[$setting];
                                        // learndash_update_setting($lesson_id, $setting, $row_data[$setting]);
                                    }

                                    // if (!empty($post->ID) && isset($old_lesson_id) && !$old_lesson_id) {
                                    $lesson_settings['sfwd-lessons_course'] = $post->ID;
                                    update_post_meta($lesson_id, 'course_id', $post->ID);
                                    // }

                                    // Import & Set featured image.
                                    if (!empty($row_data['lesson_image'])) {
                                        $this->import_feature_image($lesson_id, $row_data['lesson_image']);
                                    }

                                    // Import post categories and tags.
                                    if (!empty($row_data['category'])) {
                                        $this->learndash_course_import_export_post_categories($row_data['category'], $lesson_id, 'ld_lesson_category');
                                    }
                                    if (!empty($row_data['tag'])) {
                                        $this->learndash_course_import_export_post_categories($row_data['tag'], $lesson_id, 'ld_lesson_tag');
                                    }

                                    // Update lesson settings metadata.
                                    update_post_meta($lesson_id, '_sfwd-lessons', $lesson_settings);
                                } else {
                                    if (!empty($post->ID)) {
                                        update_post_meta($lesson_id, 'course_id', $post->ID);
                                        $lesson_settings = get_post_meta($lesson_id, '_sfwd-lessons', true);
                                        if (!is_array($lesson_settings)) {
                                            $lesson_settings = [];
                                        }
                                        $lesson_settings['sfwd-lessons_course'] = $post->ID;
                                        update_post_meta($lesson_id, '_sfwd-lessons', $lesson_settings);
                                    }
                                }

                                // Update course-specific settings.
                                if (!empty($post->ID)) {
                                    if (learndash_is_course_shared_steps_enabled()) {

                                        // if(isset($old_lesson_id) && !$old_lesson_id){
                                        update_post_meta($lesson_id, 'ld_course_' . $post->ID, $post->ID);
                                        // }

                                        $course_id = $post->ID;
                                        $course_steps_meta = get_post_meta($course_id, 'ld_course_steps', true);
                                        if ($course_steps_meta) {
                                            if (!isset($course_steps_meta['steps']['h']['sfwd-lessons'][$lesson_id])) {
                                                $course_steps_meta['steps']['h']['sfwd-lessons'][$lesson_id] = array(
                                                    'sfwd-topic' => array(),
                                                    'sfwd-quiz' => array()
                                                );
                                                // Increment steps count
                                                if (isset($course_steps_meta['steps_count'])) {
                                                    $course_steps_meta['steps_count'] += 1;
                                                } else {
                                                    $course_steps_meta['steps_count'] = 1; // Set to 1 if steps_count is not set
                                                }

                                                update_post_meta($course_id, 'ld_course_steps', $course_steps_meta);
                                            }
                                        } else {
                                            // Initialize course steps meta with the new lesson
                                            $course_steps_meta = array(
                                                'steps' => array(
                                                    'h' => array(
                                                        'sfwd-lessons' => array(
                                                            $lesson_id => array(
                                                                'sfwd-topic' => array(),
                                                                'sfwd-quiz' => array()
                                                            )
                                                        ),
                                                        'sfwd-quiz' => array()
                                                    )
                                                ),
                                                'course_id' => $course_id,
                                                'course_builder_enabled' => 1,
                                                'course_shared_steps_enabled' => 1,
                                                'steps_count' => 1 // Initialize steps count to 1
                                            );

                                            // Add the new course steps meta
                                            update_post_meta($course_id, 'ld_course_steps', $course_steps_meta);
                                        }

                                    }
                                }
                            }
                        }
                    }
                }
            }
            return $lesson_ids;
        }

        /**
         * Save the imported topics.
         *
         * @param array $topics Array of topics to save.
         */
        private function save_topics($topics)
        {
            $topic_ids = [];
            if (count($topics) > 1) {
                $header_row = [];
                $row_data = [];

                foreach ($topics as $row => $columns) {
                    if ($row === 0) {
                        foreach ($columns as $column) {
                            $col_name = strtolower(preg_replace('/\s+/', '_', trim($column)));
                            $header_row[] = $col_name;
                        }
                    } else {
                        $row_data = array_combine($header_row, $columns);

                        if (!empty($row_data['title'])) {
                            $topic_post = array(
                                'post_title' => html_entity_decode($row_data['title'], ENT_QUOTES, 'UTF-8'),
                                'post_type' => 'sfwd-topic',
                                'post_content' => isset($row_data['content']) ? html_entity_decode($row_data['content'], ENT_QUOTES, 'UTF-8') : 'content',
                                'post_status' => $this->get_course_status(),
                                'post_author' => get_current_user_id(),
                            );

                            $topic_exist = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data['title'], OBJECT, 'sfwd-topic');

                            $should_update_content = true;
                            if ($topic_exist !== null) {
                                if ($this->is_update_duplicate()) {
                                    $topic_post['ID'] = $topic_exist->ID;
                                    $topic_id = wp_update_post($topic_post);
                                    $old_topic_id = $topic_id;
                                } else {
                                    $topic_id = wp_insert_post($topic_post);
                                }
                            } else {
                                $topic_id = wp_insert_post($topic_post);
                            }

                            if ($should_update_content) {
                                $this->elementormeta_decode($row_data, $topic_id);
                            }

                            if (!empty($topic_id)) {
                                $topic_ids[] = $topic_id;
                                // Log topic import event.
                                if ('1' === $this->plugin_settings['ldcie_wp_log']) {
                                    $this->log_event('Topic', $topic_id);
                                }

                                // Link topic to a Quiz if needed.
                                if (isset($row_data['topic_id'])) {
                                    set_transient('ld_cie_topic_' . $row_data['topic_id'], $topic_id, DAY_IN_SECONDS);
                                }

                                if (!empty($topic_id)) {
                                    $c_post = null;
                                    $l_post = null;
                                    // Get course and lesson objects based on shared steps setting.

                                    if (learndash_is_course_shared_steps_enabled()) {

                                        $c_post = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data['shared_course'], OBJECT, 'sfwd-courses');
                                        if (empty($c_post)) {
                                            // If the initial lookup failed, use the other course title key
                                            $c_post = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data['course'], OBJECT, 'sfwd-courses');
                                        }

                                        $l_post = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data['shared_lesson'], OBJECT, 'sfwd-lessons');
                                        if (empty($l_post)) {
                                            // If the initial lookup failed, use the other lesson title key
                                            $l_post = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data['lesson'], OBJECT, 'sfwd-lessons');
                                        }

                                    } elseif (isset($row_data['course'])) {

                                        $c_post = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data['course'], OBJECT, 'sfwd-courses');
                                        if (empty($c_post)) {
                                            // If the initial lookup failed, use the other course title key
                                            $c_post = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data['shared_course'], OBJECT, 'sfwd-courses');
                                        }

                                        $l_post = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data['lesson'], OBJECT, 'sfwd-lessons');
                                        if (empty($l_post)) {
                                            // If the initial lookup failed, use the other lesson title key
                                            $l_post = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($row_data['shared_lesson'], OBJECT, 'sfwd-lessons');
                                        }

                                    }

                                    if ($should_update_content) {
                                        $topic_settings = array();

                                        $settings = Learndash_Course_Import_Export_Helper::get_topic_settings();

                                        foreach ($settings as $setting) {
                                            $value = $row_data[$setting] ?? '';
                                            $topic_settings['sfwd-topic_' . $setting] = $value;
                                            learndash_update_setting($topic_id, $setting, $value);

                                            // $topic_settings['sfwd-topic_' . $setting] = $row_data[$setting];
                                            // learndash_update_setting($topic_id, $setting, $row_data[$setting]);
                                        }

                                        // Save course and lesson IDs to topic metadata.
                                        $topic_settings['sfwd-topic_course'] = !empty($c_post) ? $c_post->ID : '';
                                        $topic_settings['sfwd-topic_lesson'] = !empty($l_post) ? $l_post->ID : '';

                                        // Import & Set featured image.
                                        if (!empty($row_data['topic_image'])) {
                                            $this->import_feature_image($topic_id, $row_data['topic_image']);
                                        }

                                        // Import post categories and tags.
                                        if (!empty($row_data['category'])) {
                                            $this->learndash_course_import_export_post_categories($row_data['category'], $topic_id, 'ld_topic_category');
                                        }
                                        if (!empty($row_data['tag'])) {
                                            $this->learndash_course_import_export_post_categories($row_data['tag'], $topic_id, 'ld_topic_tag');
                                        }

                                        // Update course and lesson settings metadata.
                                        update_post_meta($topic_id, '_sfwd-topic', $topic_settings);

                                        // Update course and lesson specific settings.
                                        if (!empty($c_post->ID)) {
                                            if (learndash_is_course_shared_steps_enabled()) {
                                                update_post_meta($topic_id, 'ld_course_' . $c_post->ID, $c_post->ID);
                                            }
                                            update_post_meta($topic_id, 'course_id', $c_post->ID);
                                        }

                                        if (!empty($l_post->ID)) {
                                            if (learndash_is_course_shared_steps_enabled()) {
                                                update_post_meta($topic_id, 'ld_lesson_' . $l_post->ID, $l_post->ID);
                                            }
                                            update_post_meta($topic_id, 'lesson_id', $l_post->ID);
                                        }
                                    } else {
                                        if (!empty($c_post->ID) || !empty($l_post->ID)) {
                                            $topic_settings = get_post_meta($topic_id, '_sfwd-topic', true);
                                            if (!is_array($topic_settings)) {
                                                $topic_settings = [];
                                            }
                                            if (!empty($c_post->ID)) {
                                                $topic_settings['sfwd-topic_course'] = $c_post->ID;
                                                if (learndash_is_course_shared_steps_enabled()) {
                                                    update_post_meta($topic_id, 'ld_course_' . $c_post->ID, $c_post->ID);
                                                }
                                                update_post_meta($topic_id, 'course_id', $c_post->ID);
                                            }
                                            if (!empty($l_post->ID)) {
                                                $topic_settings['sfwd-topic_lesson'] = $l_post->ID;
                                                if (learndash_is_course_shared_steps_enabled()) {
                                                    update_post_meta($topic_id, 'ld_lesson_' . $l_post->ID, $l_post->ID);
                                                }
                                                update_post_meta($topic_id, 'lesson_id', $l_post->ID);
                                            }
                                            update_post_meta($topic_id, '_sfwd-topic', $topic_settings);
                                        }
                                    }

                                    if (!empty($c_post->ID) && !empty($l_post->ID) && learndash_is_course_shared_steps_enabled()) {
                                        $course_id = $c_post->ID;
                                        $lesson_id = $l_post->ID;
                                        $course_steps_meta = get_post_meta($course_id, 'ld_course_steps', true);
                                        if ($course_steps_meta) {
                                            if (isset($course_steps_meta['steps']['h']['sfwd-lessons'][$lesson_id]) && !isset($course_steps_meta['steps']['h']['sfwd-lessons'][$lesson_id]['sfwd-topic'][$topic_id])) {

                                                $course_steps_meta['steps']['h']['sfwd-lessons'][$lesson_id]['sfwd-topic'][$topic_id] = array(
                                                    'sfwd-quiz' => array()
                                                );

                                                // Increment steps count
                                                if (isset($course_steps_meta['steps_count'])) {
                                                    $course_steps_meta['steps_count'] += 1;
                                                } else {
                                                    $course_steps_meta['steps_count'] = 1; // Set to 1 if steps_count is not set
                                                }

                                                update_post_meta($course_id, 'ld_course_steps', $course_steps_meta);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            return $topic_ids;
        }

        /**
         * Set the course prerequisites for given course IDs
         *
         * @param array $course_ids The array of course IDs
         */
        private function set_course_prerequisite($course_ids)
        {

            // Loop through each course ID in the array
            foreach ($course_ids as $id) {

                // Get the metadata for the current course
                $meta = get_post_meta($id['id'], '_sfwd-courses', true);

                // Get the course prerequisite from metadata
                $prerequisite = get_post_meta($id['id'], '_course_prerequisite', true);

                // Initialize an empty array to store prerequisite course IDs
                $prerequisite_ids = [];

                // If the prerequisite is not empty, process the names and get their corresponding IDs
                if (!empty($prerequisite)) {

                    // Split the prerequisite course names by comma
                    $prerequisite_names = explode(',', $prerequisite);

                    // Loop through each prerequisite course name
                    foreach ($prerequisite_names as $p_name) {

                        // Get the prerequisite course object by title
                        $p_obj = Learndash_Course_Import_Export_Helper::wn_ldcie_get_page_by_title($p_name, OBJECT, 'sfwd-courses');

                        // If the prerequisite course object exists and is of type 'sfwd-courses', add its ID to the array
                        if (!empty($p_obj) && $p_obj->post_type === 'sfwd-courses') {
                            $prerequisite_ids[] = $p_obj->ID;
                        }
                    }

                    // Update the course prerequisite IDs in the metadata array
                    $meta['sfwd-courses_course_prerequisite'] = $prerequisite_ids;
                }

                // Update the course metadata with the new prerequisite IDs
                update_post_meta($id['id'], '_sfwd-courses', $meta);
            }
        }

        private function parse_docx_course_import_file(string $filepath): array
        {
            $extract_path = trailingslashit(wp_upload_dir()['basedir']) . 'ldcie-docx-import-' . time();

            if (!file_exists($extract_path)) {
                wp_mkdir_p($extract_path);
            }

            $zip = new ZipArchive();

            if ($zip->open($filepath) !== true) {
                throw new Exception('Could not open DOCX file.');
            }

            $zip->extractTo($extract_path);
            $zip->close();

            try {
                $document_xml = $extract_path . '/word/document.xml';

                if (!file_exists($document_xml)) {
                    throw new Exception('Invalid DOCX file. document.xml not found.');
                }

                $rels = [];
                $rels_path = $extract_path . '/word/_rels/document.xml.rels';

                if (file_exists($rels_path)) {
                    $rels = $this->parse_docx_relationships($rels_path, $extract_path);
                }

                $numbering = [];
                $numbering_path = $extract_path . '/word/numbering.xml';

                if (file_exists($numbering_path)) {
                    $numbering = $this->parse_docx_numbering_formats($numbering_path);
                }

                $style_alignments = [];
                $styles_path = $extract_path . '/word/styles.xml';

                if (file_exists($styles_path)) {
                    $style_alignments = $this->parse_docx_paragraph_style_alignments($styles_path);
                }

                return $this->parse_docx_course_document_xml($document_xml, $rels, $numbering, $style_alignments);
            } finally {
                $this->delete_docx_temp_dir($extract_path);
            }
        }

        private function parse_docx_paragraph_style_alignments(string $styles_path): array
        {
            $dom = new DOMDocument();
            $dom->load($styles_path);

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

            $styles = [];

            foreach ($xpath->query('//w:style[@w:type="paragraph"]') as $style) {
                $style_id = $style->getAttribute('w:styleId');

                if ($style_id === '') {
                    continue;
                }

                $styles[$style_id] = [
                    'align'   => trim($xpath->evaluate('string(./w:pPr/w:jc/@w:val)', $style)),
                    'basedOn' => trim($xpath->evaluate('string(./w:basedOn/@w:val)', $style)),
                ];
            }

            $resolved = [];
            $resolving = [];

            foreach (array_keys($styles) as $style_id) {
                $resolved[$style_id] = $this->resolve_docx_paragraph_style_alignment(
                    $style_id,
                    $styles,
                    $resolved,
                    $resolving
                );
            }

            return array_filter($resolved);
        }

        private function resolve_docx_paragraph_style_alignment(
            string $style_id,
            array $styles,
            array &$resolved,
            array &$resolving
        ): string {
            if (isset($resolved[$style_id])) {
                return $resolved[$style_id];
            }

            if (isset($resolving[$style_id]) || empty($styles[$style_id])) {
                return '';
            }

            $resolving[$style_id] = true;

            $align = trim($styles[$style_id]['align'] ?? '');

            if ($align === '') {
                $based_on = trim($styles[$style_id]['basedOn'] ?? '');

                if ($based_on !== '') {
                    $align = $this->resolve_docx_paragraph_style_alignment($based_on, $styles, $resolved, $resolving);
                }
            }

            unset($resolving[$style_id]);

            $resolved[$style_id] = $align;

            return $align;
        }

        private function parse_docx_numbering_formats(string $numbering_path): array
        {
            $dom = new DOMDocument();
            $dom->load($numbering_path);

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

            $abstract_formats = [];

            foreach ($xpath->query('//w:abstractNum') as $abstract) {
                $abstract_id = $abstract->getAttribute('w:abstractNumId');
                $abstract_formats[$abstract_id] = [];

                foreach ($xpath->query('./w:lvl', $abstract) as $lvl) {
                    $ilvl = $lvl->getAttribute('w:ilvl');
                    $format = $xpath->evaluate('string(./w:numFmt/@w:val)', $lvl);

                    $abstract_formats[$abstract_id][$ilvl] = [
                        'format' => $format,
                        'text'   => $xpath->evaluate('string(./w:lvlText/@w:val)', $lvl),
                        'font'   => $xpath->evaluate('string(./w:rPr/w:rFonts/@w:ascii)', $lvl)
                            ?: $xpath->evaluate('string(./w:rPr/w:rFonts/@w:hAnsi)', $lvl),
                        'start'  => (int) ($xpath->evaluate('string(./w:start/@w:val)', $lvl) ?: 1),
                    ];
                }
            }

            $num_formats = [];

            foreach ($xpath->query('//w:num') as $num) {
                $num_id = $num->getAttribute('w:numId');
                $abstract_id = $xpath->evaluate('string(./w:abstractNumId/@w:val)', $num);

                $num_formats[$num_id] = $abstract_formats[$abstract_id] ?? [];

                // A concrete numbering instance can override the abstract level,
                // most commonly to restart an ordered list at a specific value.
                foreach ($xpath->query('./w:lvlOverride', $num) as $override) {
                    $ilvl = $override->getAttribute('w:ilvl');

                    if (!isset($num_formats[$num_id][$ilvl])) {
                        $num_formats[$num_id][$ilvl] = [
                            'format' => '',
                            'text'   => '',
                            'font'   => '',
                            'start'  => 1,
                        ];
                    }

                    $start_override = $xpath->evaluate('string(./w:startOverride/@w:val)', $override);

                    if ($start_override !== '') {
                        $num_formats[$num_id][$ilvl]['start'] = max(1, (int) $start_override);
                    }

                    $level = $xpath->query('./w:lvl', $override)->item(0);

                    if ($level) {
                        $format = $xpath->evaluate('string(./w:numFmt/@w:val)', $level);
                        $text = $xpath->evaluate('string(./w:lvlText/@w:val)', $level);
                        $font = $xpath->evaluate('string(./w:rPr/w:rFonts/@w:ascii)', $level)
                            ?: $xpath->evaluate('string(./w:rPr/w:rFonts/@w:hAnsi)', $level);
                        $start = $xpath->evaluate('string(./w:start/@w:val)', $level);

                        if ($format !== '') {
                            $num_formats[$num_id][$ilvl]['format'] = $format;
                        }

                        if ($text !== '') {
                            $num_formats[$num_id][$ilvl]['text'] = $text;
                        }

                        if ($font !== '') {
                            $num_formats[$num_id][$ilvl]['font'] = $font;
                        }

                        if ($start !== '') {
                            $num_formats[$num_id][$ilvl]['start'] = max(1, (int) $start);
                        }
                    }
                }
            }

            return $num_formats;
        }

        private function delete_docx_temp_dir(string $dir): void
        {
            if (!is_dir($dir)) {
                return;
            }

            $items = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($items as $item) {
                $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
            }

            rmdir($dir);
        }
    }

    new LearnDash_Course_Import_Manager();
}
