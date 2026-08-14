<?php
if (! defined('ABSPATH')) exit;

/**
 * This class is responsible for importing quizzes from docx files.
 *
 * @link       https://wooninjas.com/
 * @since      1.1.0
 *
 * @package    WN_LD_Quiz_Import_Export
 * @subpackage WN_LD_Quiz_Import_Export/includes
 */

if (!class_exists('WN_LD_Quiz_Docx_Importer')) {

    require_once WN_LD_QUIZ_IMPORT_EXPORT_DIR . 'includes/traits/uploadFile.php';
    require_once WN_LD_QUIZ_IMPORT_EXPORT_DIR . 'includes/traits/docx_import_file.php';
    require_once WN_LD_QUIZ_IMPORT_EXPORT_DIR . 'includes/traits/OMMLtoLatex.php';
    class WN_LD_Quiz_Docx_Importer
    {
        use UploadFile, Quiz_Docx_Import, OMMLtoLatexConverter;
        public string $blanks_msg = 'Fill in the blank';
        public $file_uploaded = false;

        public array $question_ids = [];
        public array $zip_dir_paths = [];
        public array $mcqs = [];

        public bool $format_css_js = false;
        public string $file_path_transient_key = '';
        public function __construct()
        {
            $this->file_path_transient_key = 'wn_ld_quiz_docx_file_path_' . get_current_user_id();
            add_action('wp_ajax_ld_docx_quiz_start_import', [$this, 'startImport']);
            add_action('wp_ajax_ld_qie_import_docx', [$this, 'importFromDocx']);
            add_action('wp_ajax_ld_qie_import_google_docx_manual', [$this, 'importFromGoogleDocsManual']);
            add_action('ld_qie_google_docx_import', [$this, 'importFromGoogleDocsScheduled'], 10, 2);

            add_action('wp_ajax_ai_quiz_app_connect', [$this, 'ai_quiz_app_connect']);

            add_filter('learndash_content', [
                $this,
                'add_learndash_add_js'
            ], 10, 2);
            add_action(
                'rest_api_init',
                array($this, 'add_routes')
            );
            // parent::__construct();
            // Additional initialization if needed.
        }

        public function add_routes()
        {
            register_rest_route(
                'quiz-import-export/v1',
                '/import-quiz',
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'import_quizzes_by_api'),
                    'permission_callback' => fn() => true
                )
            );

            register_rest_route(
                'quiz-import-export/v1',
                '/is-active',
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'is_plugin_active'),
                    'permission_callback' => fn() => true
                )
            );
        }

        public function ai_quiz_app_connect()
        {

            // wp_send_json([
            //     'status' => true, 
            // ]);

            $this->verify_request('nonce', 'app-connection');
            $endpoint = 'https://ezquizzes.co/api/sites/verify';
            // $endpoint = 'https://ai-quiz.wooninjas.com/api/sites/connect';

            $payload = [
                'license' => trim(get_option("ld_qie_license_key", '')),
                'api_key'     => get_option('ld_qie_sc_ai_quiz_app_key', ''),
                'action' => $_POST['sub_action'],
                'email' => wp_get_current_user()->user_email,
                'domain' => wp_parse_url(get_site_url(), PHP_URL_HOST)
            ];
            //connect

            $curl = curl_init($endpoint);

            curl_setopt_array($curl, [
                CURLOPT_POST            => true,
                CURLOPT_RETURNTRANSFER  => true,
                CURLOPT_HTTPHEADER      => [
                    'Content-Type: application/json; charset=utf-8',
                ],
                CURLOPT_POSTFIELDS      => json_encode($payload),
                CURLOPT_TIMEOUT         => 30,
            ]);

            $response = curl_exec($curl);

            $error    = curl_error($curl);

            curl_close($curl);

            if ($error) {
                // Handle cURL error
                // error_log('Error occured in adding EzQuizzes app ' . $error);
                wp_send_json(['status' => false, 'message' => 'Unknown error occured.']);
            } else {
                try {

                    // var_dump($response);

                    $response = json_decode($response, true);

                    // if($response['success']){

                    // }
                    // print_r($payload);
                    // var_dump($response);
                    if ($response['success']) {
                        if ($_POST['sub_action'] == 'connect' && !empty($response['api_key'])) {
                            update_option('ld_qie_sc_ai_quiz_app_key', trim($response['api_key'] ?? ''));
                            update_option(
                                'wn_im_quiz_ai_author',
                                get_current_user_id()
                            );
                        } else if ($_POST['sub_action'] == 'disconnect') {
                            delete_option('ld_qie_sc_ai_quiz_app_key');
                            delete_option('wn_im_quiz_ai_author');
                        }
                    } else if ($_POST['sub_action'] == 'disconnect' && !empty($response['error_code']) && $response['error_code'] == 'site_not_found') {
                        delete_option('ld_qie_sc_ai_quiz_app_key');
                        delete_option('wn_im_quiz_ai_author');
                        wp_send_json([
                            'status' => true,
                            'message' => 'EzQuizzes app has been successfully disconnected.'
                        ]);
                    }

                    wp_send_json(['status' => $response['success'], 'message' => $response['message'] ?? '']);
                } catch (Exception $e) {
                    error_log('Error occured in adding EzQuizzes app Line:' . $e->getLine() . ' Message: ' . $e->getMessage() . ' file:' . $e->getFile());
                    wp_send_json(['status' => false]);
                }
            }
        }
        public function verify_license()
        {
            $license = trim(get_option("ld_qie_license_key", ''));

            if (empty($license)) {
                wp_send_json_error([
                    'status' => false,
                    'message' => 'Please activate the plugin license first. It seems to be empty.'
                ]);
            }

            $_POST = json_decode(file_get_contents('php://input'), true);
            // error_log('Verify license ' .var_export($_POST, true));

            if (
                empty($_POST['license'])
                || $license != trim($_POST['license'])
            ) {
                wp_send_json_error([
                    'status' => false,
                    'message' => 'Invalid license key is provided.'
                ]);
            }

            if (empty($_POST['api_key'])) {
                wp_send_json_error([
                    'status' => false,
                    'message' => 'The request is missing api key.'
                ]);
            }
        }

        public function import_quizzes_by_api()
        {

            //  error_log('import_quizzes_by_api ');
            //  error_log(var_export($_POST['quizzes'], true));

            $this->verify_license();


            $api_key = get_option('ld_qie_sc_ai_quiz_app_key');

            if (empty($api_key)) {
                wp_send_json_error([
                    'status' => false,
                    'message' => 'Your site is not connected.'
                ]);
            }

            if (empty($_POST['api_key']) || $api_key != trim($_POST['api_key'])) {
                wp_send_json_error([
                    'status' => false,
                    'message' => 'Valid api key is not provided.'
                ]);
            }

            if (empty($_POST['quizzes'])) {
                wp_send_json_error([
                    'status' => false,
                    'message' => 'No quiz data is provided.'
                ]);
            }


            // if(!is_array($_POST['quizzes'])){
            // $_POST['quizzes'] = json_decode($_POST['quizzes'], true);
            // }

            if (empty($_POST['quizzes']['questions'])) {
                wp_send_json_error([
                    'status' => false,
                    'message' => 'Your quiz doesn\'t contain any question.'
                ]);
            }
            if (empty($_POST['quizzes']['title'])) {
                wp_send_json_error([
                    'status' => false,
                    'message' => 'Your quiz is missing it\'s title.'
                ]);
            }

            $this->mcqs = $_POST['quizzes']['questions'];

            $user_id = get_option('wn_im_quiz_ai_author', 0);
            $response = $this->create_quiz(
                $_POST['quizzes']['title'],
                $user_id
            );

            if (is_wp_error($response['quiz_id'])) {
                wp_send_json_error(
                    [
                        'status' => false,
                        'message' => 'Error occured in creating quiz. ' . $response['quiz_id']->get_error_message()
                    ]
                );
            }

            if (!isset($_POST['show_points'])) {
                $_POST['show_points'] = 1;
            }

            $this->import_into_db($response['quiz_id'], $response['quiz_pro_id'], $user_id);

            $q =  count($this->mcqs);
            wp_send_json_success(
                [
                    'status' => true,
                    'message' => $q . ' question' . ($q > 1 ? 's have' : ' has ') . ' been successfully imported into ' . get_bloginfo('name') . '.',
                    'errors' => $this->errors
                ]
            );
        }

        public function is_plugin_active()
        {

            $this->verify_license();

            if (empty($_POST['api_key'])) {
                wp_send_json_error([
                    'status' => false,
                    'message' => 'No api key is provided.'
                ]);
            }

            if (empty($_POST['user_email'])) {
                wp_send_json_error([
                    'status' => false,
                    'message' => 'User email is missing.'
                ]);
            }

            $user = get_user_by( 'email', sanitize_email( $_POST['user_email'] ) );
            $user_id = $user ? $user->ID : null;

            $site_name = get_bloginfo('name');

            if (!empty($_POST['action']) && $_POST['action'] == 'disconnect') {

                $api_key = get_option('ld_qie_sc_ai_quiz_app_key');
                // $user_id = get_option('wn_im_quiz_ai_author');

                if (!empty($api_key) && $api_key !== sanitize_text_field($_POST['api_key'])) {
                    http_response_code(400);
                    wp_send_json(
                        [
                            'status' => false,
                            'message' => 'Invalid api key is provided.'
                        ]
                    );
                }

                delete_option('ld_qie_sc_ai_quiz_app_key');
                delete_option('wn_im_quiz_ai_author'); // We are not checking for user id for the case 
                // if the user who made the api connection maybe his account is deleted from the site.
                wp_send_json(
                    [
                        'status' => true,
                        'data' => [
                            'site_name' => $site_name
                        ],
                        'message' => $site_name . ' has been successfully disconnected.'
                    ]
                );
            } else {
                update_option(
                    'ld_qie_sc_ai_quiz_app_key',
                    sanitize_text_field($_POST['api_key'])
                );

                update_option(
                    'wn_im_quiz_ai_author',
                    $user_id
                );
                wp_send_json_success([
                    'status' => true,
                    'data' => [
                        'site_name' => $site_name
                    ],
                    'message' => $site_name . ' has been successfully connected.'
                ]);
            }
        }

        public function create_quiz($quiz_title, $user_id)
        {

            $quiz_post_type = learndash_get_post_type_slug('quiz');
            // Get the current user ID
            // Create the quiz
            $quiz_data = array(
                'post_title'   => $quiz_title,
                'post_status'  => 'publish',
                'post_type'    => $quiz_post_type,
                'post_author'  => $user_id,
                'post_content' => '',
            );

            $quiz_id = wp_insert_post($quiz_data);

            $response = ['quiz_id' => $quiz_id];

            if ($quiz_id) {
                // Create a quiz mapper instance
                $quiz_mapper = new WpProQuiz_Model_QuizMapper();
                $quiz_pro = new WpProQuiz_Model_Quiz();
                $quiz_pro->setName($quiz_title);
                $quiz_pro->setPostId($quiz_id);

                $quiz_data = array();
                $quiz_data['_quiz_content']                 = '';
                $quiz_data['_autostart']                     = false;
                $quiz_data['_quizModus']                     = 0; //3
                $quiz_data['_questionsPerPage']             = 1;
                $quiz_data['_btnRestartQuizHidden']       = false;
                /*
                if (!$show_result) {
					$quiz_data['_custom_answer_feedback'] 	  = true;
					$quiz_data['_btnViewQuestionHidden'] 	  = false;
                    
					// $quiz_data['_custom_result_data_display'] = '';
					// $quiz_data['_resultText'] 				  = '';
					// $quiz_data['_hideResultCorrectQuestion']  = true;
					// $quiz_data['_hideResultQuizTime'] 		  = true;
					// $quiz_data['_hideResultPoints'] 		  = true;
					// $quiz_data['_hideAnswerMessageBox'] 	  = true;
					// $quiz_data['_disabledAnswerMark'] 		  = true;
                    
				}
                */
                $quiz_data['_showAverageResult']           = '';
                $quiz_data['_showCategoryScore']           = '';
                $quiz_pro->set_array_to_object($quiz_data);
                $quiz_pro_object = $quiz_mapper->save($quiz_pro);


                if ($quiz_pro_object) {
                    $quiz_pro_id = $quiz_pro->getId();
                    learndash_update_setting($quiz_id, 'quiz_pro', $quiz_pro_id);

                    // Link the quiz to the course
                    update_post_meta($quiz_id, '_sfwd-quiz', array(
                        // 'sfwd-quiz_course' => $course_id,
                        // 'sfwd-quiz_passingpercentage' => 0, // 0% passing score
                        // 'sfwd-quiz_certificate' => '', // No certificate
                        'sfwd-quiz_attempts' => 0, // Unlimited attempts
                        // 'sfwd-quiz_time_limit' => 0, // No time limit
                        // 'sfwd-quiz_bypass_course_limits' => 'on', // Bypass course limits
                        // 'sfwd-quiz_autostart' => true,
                        // 'sfwd-quiz_quizModus' => 3,
                        // 'sfwd-quiz_quizModus_multiple_questionsPerPage' => 0,
                        'sfwd-quiz_quiz_pro' => $quiz_pro_id, // Link ProQuiz ID
                    ));

                    $response['quiz_pro_id'] = $quiz_pro_id;
                }
            }
            return $response;
        }

        public function add_learndash_add_js($content = '', $post = null)
        {
            if (!$this->format_css_js && is_object($post) && $post->post_type == learndash_get_post_type_slug('quiz')) {
                $this->format_css_js = true;
                wp_enqueue_style(
                    'wn-ld-format_css',
                    WN_LD_QUIZ_IMPORT_EXPORT_URL . 'admin/css/style-ld-quiz.css',
                    array(),
                    WN_LD_QUIZ_IMPORT_EXPORT_VERSION
                );
                wp_enqueue_script(
                    'wn-ld-format_js',
                    WN_LD_QUIZ_IMPORT_EXPORT_URL . 'admin/js/wn-ld-quiz-mathjax-format.js',
                    array(),
                    WN_LD_QUIZ_IMPORT_EXPORT_VERSION,
                    true
                );
            }
            return $content;
        }
        public function verify_request($request_key = 'ld_qie_ajax_nonce', $action = 'ld-qie-ajax-nonce')
        {
            if (! wp_doing_ajax()) {
                return;
            }

            if (!wp_verify_nonce($_REQUEST[$request_key], $action)) {
                wp_send_json_error([
                    'message' => __('Invalid nonce. Please refresh the page and try again.', 'wn-ld-quiz-import-export'),
                    'status' => false,
                ]);
            }
        }
        public function startImport()
        {
            $this->verify_request();

            if (empty($_POST['quiz_post_id'])) {
                wp_send_json_error(
                    [
                        'status' => false,
                        'message' => __('Please select a quiz to import your docx questions and answers files into it.', 'wn-ld-quiz-import-export')
                    ]
                );
            }

            $option = get_option($this->file_path_transient_key);

            if (!$option) {
                wp_send_json_error(
                    [
                        'status' => 'false',
                        'message' => __('It looks like you didn\'t select any files', 'wn-ld-quiz-import-export')
                    ]
                );
            }

            $this->set_memory_limit();
            $this->file_uploaded = $option;

            $this->import();

            $this->verify_mcqs_questions();

            // error_log(print_r($this->mcqs,true));

            // exit;

            /**
             * Now we have mcqs now do the db stuff
             */

            $this->import_into_db();

            $this->delete_docx();

            wp_send_json_success(
                [
                    'status' => true,
                    'message' => count($this->mcqs) . ' questions have been imported successfully.',
                    'errors' => $this->errors
                ]
            );
        }

        // for fill in the blanks answer are case-insensitive or not
        public function import_into_db($quiz_post_id = null, $quiz_id = null, $user_id = null, $show_quiz_incorrect_answer = null, $points = null)
        {
            if (empty($this->mcqs)) {
                wp_send_json_error([
                    'status' => false,
                    'message' => __('There are no mcqs present in your docx', 'wn-ld-quiz-import-export')
                ]);
            }
            // return;

            if (!$quiz_post_id)
                $quiz_post_id = (int) $_POST['quiz_post_id'];
            // $quiz_id = 8;

            if (!$quiz_id)
                $quiz_id = (int) get_post_meta($quiz_post_id, 'quiz_pro_id');

            if (!$quiz_id)
                wp_send_json_error(
                    [
                        'status' => false,
                        'message' => __('Your selected quiz doesn\'t exist.', 'wn-ld-quiz-import-export')
                    ]
                );

            if (null === $show_quiz_incorrect_answer) {
                $show_quiz_incorrect_answer = !empty($_POST['show_msg_for_incorrect']) ? (int) $_POST['show_msg_for_incorrect'] : 0;
            }
            if (null === $points) {
                $points = !empty($_POST['show_points']) ? (float) $_POST['show_points'] : 0;
            }

            if ($points < 0) {
                wp_send_json_error(
                    [
                        'status' => false,
                        'message' => __('Minimum points cannot be below 0.', 'wn-ld-quiz-import-export')
                    ]
                );
            }


            if (!class_exists('WpProQuiz_Model_Question')) {
                require_once ABSPATH . 'wp-content/plugins/sfwd-lms/includes/lib/wp-pro-quiz/lib/model/WpProQuiz_Model_Question.php';
            }
            if (!class_exists('WpProQuiz_Model_QuestionMapper')) {
                require_once ABSPATH . 'wp-content/plugins/sfwd-lms/includes/lib/wp-pro-quiz/lib/model/WpProQuiz_Model_QuestionMapper.php';
            }

            $questionMapper = new WpProQuiz_Model_QuestionMapper();
            $docx_settings = WN_LD_Quiz_Import_Export_Helper::get_settings();
            $update_duplicate_questions = !empty($docx_settings['update_duplicate_questions']);
            $existing_quiz_questions = get_post_meta($quiz_post_id, 'ld_quiz_questions', true);
            if (!is_array($existing_quiz_questions)) {
                $existing_quiz_questions = [];
            }

            if ($user_id === null)
                $user_id = get_current_user_id();

            $post_type_slug = learndash_get_post_type_slug('question');

            foreach ($this->mcqs as $key => $mcqs) {
                $question_title   = 'Question ' . ($key + 1);
                $question_post_id = 0;
                $question_pro_id  = 0;

                if ($update_duplicate_questions) {
                    foreach ($existing_quiz_questions as $existing_post_id => $existing_pro_id) {
                        if ($question_title === get_the_title($existing_post_id)) {
                            $question_post_id = absint($existing_post_id);
                            $question_pro_id  = absint($existing_pro_id);
                            break;
                        }
                    }
                }

                $questionModel = $question_pro_id ? $questionMapper->fetch($question_pro_id) : new WpProQuiz_Model_Question();
                if (!is_a($questionModel, 'WpProQuiz_Model_Question')) {
                    $questionModel = new WpProQuiz_Model_Question();
                    $question_post_id = 0;
                }

                $questionModel->setQuizId($quiz_id); // ID from wp_learndash_pro_quiz table
                $questionModel->setTitle($question_title); // ID from wp_learndash_pro_quiz table
                $questionModel->setSort($key + 1);


                // Messages. Set all values explicitly so duplicate updates do not
                // retain message settings from the previous question version.
                $questionModel->setCorrectMsg($mcqs['correct_message'] ?? '');
                $questionModel->setIncorrectMsg($mcqs['incorrect_message'] ?? '');
                $questionModel->setCorrectSameText(false);

                if (empty($mcqs['incorrect_message']) &&
                    (
                        $show_quiz_incorrect_answer
                        || !empty($mcqs['same_message'])
                    ) && !empty($mcqs['correct_message'])
                ) {
                    $questionModel->setCorrectSameText(true);
                }

                if (!empty($mcqs['hint'])) {
                    $questionModel->setTipMsg($mcqs['hint']);
                    $questionModel->setTipEnabled(true); // must be enabled separately
                }

                // points start here
                if (!empty($mcqs['correct_one'])) {
                    $has_points_per_option = !empty(array_filter($mcqs['correct_one'], function ($e) {
                        return !empty($e['points']);
                    }));
                } else {
                    $has_points_per_option = false;
                }

                if (!empty($mcqs['quiz_type'])) {
                    $questionModel->setAnswerType($this->docx_mcqs_format_bind[$mcqs['quiz_type']] ?? $mcqs['quiz_type']); // 'single', 'multiple', etc.

                    if ($mcqs['quiz_type'] == '[FB]') {
                        $this->fill_blanks_quiz($mcqs, !empty($mcqs['question_points']) ? $mcqs['question_points'] : $points, $has_points_per_option);
                    }
                }

                $questionModel->setQuestion($mcqs['q']); // ID from wp_learndash_pro_quiz table




                /**
                 * Either the quiz has only one correct option
                 * Or Question_points is set and Not defined 
                 * points per option
                 * 
                 * 3 correct option and only quiz has full points set. [FP:4]
                 * and also points 
                 * defined for 2 options so. [P:2] [P:2]
                 * 
                 * On that case either question_points won't be set or 
                 * correct option which didn't have point has full ponts assigned 
                 * as points.
                 * 
                 * question_points is not defined || $points is defined
                 * not has_points_per_option
                 * true
                 */

                if (
                    // (
                    /* count($mcqs['correct_one']) == 1 
                    // only one option in mcqs
                    || */(
                        /* (!empty($mcqs['question_points']) || $points)  && */
                        !$has_points_per_option)


                    // )
                    // 1 && !true
                    // 1 
                ) {

                    // granular points are disabled
                    $point_per_quiz_defined = true;
                    // means only one option has points so it would points would be on total options
                    $questionModel->setPoints($mcqs['question_points'] ?? $mcqs['correct_one'][0]['points'] ?? $points);
                } else {
                    $point_per_quiz_defined = false;
                    // per answer question logic
                    $questionModel->setAnswerPointsActivated(true);
                }

                $this->set_quiz_answer_data(
                    $questionModel,
                    $mcqs,
                    $mcqs['question_points'] ?? $points,
                    $point_per_quiz_defined,
                    $has_points_per_option
                );

                $questionMapper->save($questionModel);
                // Here we can further check for _categoryId, _answerPointsDiffModusActivated, _categoryName
                // wp_insert_post();

                $question_id = $questionModel->getId();
                // $question_pro_id = absint($question_id);

                $question_post_array = array(
                    'post_type' => $post_type_slug,
                    'post_title' => $questionModel->getTitle(),
                    'post_content' => $questionModel->getQuestion(),
                    'post_status' => 'publish',
                    'post_author' => $user_id,
                );

                $question_post_array = wp_slash($question_post_array);

                if ($question_post_id) {
                    $question_post_array['ID'] = $question_post_id;
                    $question_post_id = wp_update_post($question_post_array, true);
                } else {
                    $question_post_id = wp_insert_post($question_post_array, true);
                }

                if (!is_wp_error($question_post_id)) {
                    $this->question_ids[$question_post_id] = $question_id;
                    if(!empty($mcqs['term_ids'])){
                        wp_set_object_terms(
                            $question_post_id, 
                            array_keys($mcqs['term_ids']), 
                            'multi_question_category'
                        );
                    }
                    $this->attach_question_to_quiz(
                        $question_post_id,
                        $question_id,
                        $quiz_post_id
                    );
                }
            }

            /**
             * Fix quiz ordering
             */
            $question_ids = get_post_meta($quiz_post_id, 'ld_quiz_questions', true);

            if ($question_ids) {
                foreach ($this->question_ids as $key => $value) {
                    $question_ids[$key] = $value;
                }
                // was creating problem
                // $question_ids = array_merge($question_ids, $this->question_ids);

            } else {
                $question_ids = &$this->question_ids;
            }
            
            update_post_meta($quiz_post_id, 'ld_quiz_questions', $question_ids);
            $ld_qq = new LDLMS_Quiz_Questions($quiz_post_id);
            $ld_qq->set_questions($question_ids);
        }
        /**
         * Import quizzes from a docx file.
         */
        public function importFromDocx()
        {

            $this->verify_request();

            delete_option($this->file_path_transient_key);

            $import_source = isset($_POST['docx_import_source']) ? sanitize_key(wp_unslash($_POST['docx_import_source'])) : 'upload';

            if ('google_docs' === $import_source) {
                $result = $this->downloadGoogleDocxFiles();
                if (is_wp_error($result)) {
                    wp_send_json_error(['message' => $result->get_error_message(), 'status' => false]);
                }
            } else {
                $this->uploadDocxFiles();
            }

            // $this->set_memory_limit('128M');

            ob_start();
            include_once plugin_dir_path(WN_LD_QUIZ_IMPORT_EXPORT_FILE) . 'admin/partials/imported_docx_quizzes_table.php';
            $html = ob_get_clean();

            wp_send_json_success([
                // 'message' => __('Ple', 'wn-ld-quiz-import-export'),
                'status' => true,
                'html' => $html,
            ]);
            // Implement the logic to read and import quizzes from the docx file.
            // return true; // Placeholder return value.
        }

        /**
         * Download the question and answer Google Documents as DOCX files.
         */
        private function downloadGoogleDocxFiles($question_url = '', $answer_url = '')
        {
            if (!$question_url) {
                $question_url = isset($_POST['google_doc_question_url']) ? esc_url_raw(wp_unslash($_POST['google_doc_question_url'])) : '';
            }
            if (!$answer_url) {
                $answer_url = isset($_POST['google_doc_answer_url']) ? esc_url_raw(wp_unslash($_POST['google_doc_answer_url'])) : '';
            }

            if (!$question_url || !$answer_url) {
                return new WP_Error('missing_google_doc_urls', __('Please enter both the question and answer Google Document links.', 'wn-ld-quiz-import-export'));
            }

            $question_file = $this->downloadGoogleDocument($question_url, 'questions');
            if (is_wp_error($question_file)) {
                return $question_file;
            }

            $answer_file = $this->downloadGoogleDocument($answer_url, 'answers');
            if (is_wp_error($answer_file)) {
                wp_delete_file($question_file);
                return $answer_file;
            }

            $this->file_uploaded = [
                'question_file' => $question_file,
                'answer_file'   => $answer_file,
            ];

            set_transient($this->file_path_transient_key, $this->file_uploaded, HOUR_IN_SECONDS);
            update_option($this->file_path_transient_key, $this->file_uploaded);

            return $this->file_uploaded;
        }

        /**
         * Run the configured Google Docs import from WP-Cron.
         */
        public function importFromGoogleDocsScheduled($question_url = '', $answer_url = '')
        {
            $settings      = WN_LD_Quiz_Import_Export_Helper::get_settings();
            $question_url  = esc_url_raw($question_url);
            $answer_url    = esc_url_raw($answer_url);
            $quiz_post_id  = !empty($settings['google_docs_import_quiz']) ? absint($settings['google_docs_import_quiz']) : 0;
            $same_message  = !empty($settings['google_docs_same_incorrect_message']);
            $points        = isset($settings['google_docs_correct_answer_points']) ? max(0, (float) $settings['google_docs_correct_answer_points']) : 0;

            if (empty($settings['google_docs_import']) || !$question_url || !$answer_url || !$quiz_post_id || 'sfwd-quiz' !== get_post_type($quiz_post_id)) {
                error_log('LearnDash Quiz Import Export: Scheduled Google Docs import skipped because its settings are incomplete.');
                return;
            }

            $files = $this->downloadGoogleDocxFiles($question_url, $answer_url);
            if (is_wp_error($files)) {
                error_log('LearnDash Quiz Import Export: Scheduled Google Docs import failed. ' . $files->get_error_message());
                return;
            }

            $result = $this->processGoogleDocxImport($files, $quiz_post_id, $same_message, $points);
            if (is_wp_error($result)) {
                error_log('LearnDash Quiz Import Export: Scheduled Google Docs import failed. ' . $result->get_error_message());
            }
        }

        /**
         * Handle the General settings "Import Google DOCX Now" button.
         */
        public function importFromGoogleDocsManual()
        {
            $this->verify_request();

            $settings     = WN_LD_Quiz_Import_Export_Helper::get_settings();
            $question_url = !empty($settings['google_doc_question_url']) ? esc_url_raw($settings['google_doc_question_url']) : '';
            $answer_url   = !empty($settings['google_doc_answer_url']) ? esc_url_raw($settings['google_doc_answer_url']) : '';
            $quiz_post_id = !empty($settings['google_docs_import_quiz']) ? absint($settings['google_docs_import_quiz']) : 0;
            $same_message = !empty($settings['google_docs_same_incorrect_message']);
            $points       = isset($settings['google_docs_correct_answer_points']) ? max(0, (float) $settings['google_docs_correct_answer_points']) : 0;

            if (!$question_url || !$answer_url) {
                wp_send_json_error(['message' => __('Google DOCX question and answer links are not configured.', 'wn-ld-quiz-import-export')]);
            }

            if (!$quiz_post_id || learndash_get_post_type_slug('quiz') !== get_post_type($quiz_post_id)) {
                wp_send_json_error(['message' => __('Please configure a valid Google DOCX import quiz.', 'wn-ld-quiz-import-export')]);
            }

            $files = $this->downloadGoogleDocxFiles($question_url, $answer_url);
            if (is_wp_error($files)) {
                wp_send_json_error(['message' => $files->get_error_message()]);
            }

            $result = $this->processGoogleDocxImport($files, $quiz_post_id, $same_message, $points);
            if (is_wp_error($result)) {
                wp_send_json_error(['message' => $result->get_error_message()]);
            }

            wp_send_json_success($result);
        }

        /**
         * Parse downloaded Google DOCX files and import them into a quiz.
         *
         * @return array|WP_Error
         */
        private function processGoogleDocxImport($files, $quiz_post_id, $same_message = false, $points = 0)
        {
            try {
                $quiz_pro_id = (int) get_post_meta($quiz_post_id, 'quiz_pro_id', true);
                if (!$quiz_pro_id) {
                    throw new RuntimeException(__('The selected quiz does not have a valid LearnDash quiz record.', 'wn-ld-quiz-import-export'));
                }

                $this->set_memory_limit();
                $this->file_uploaded = $files;
                $this->question_ids  = [];
                $this->zip_dir_paths = [];
                $this->mcqs          = [];

                $this->import();
                $this->verify_mcqs_questions();

                if (empty($this->mcqs)) {
                    throw new RuntimeException(__('There are no questions present in the Google Documents.', 'wn-ld-quiz-import-export'));
                }

                $author_id = (int) get_post_field('post_author', $quiz_post_id);
                $this->import_into_db($quiz_post_id, $quiz_pro_id, $author_id, $same_message ? 1 : 0, $points);
                $count = count($this->mcqs);
                $this->delete_docx();

                return [
                    'status'  => true,
                    'message' => sprintf(_n('%d question has been imported successfully.', '%d questions have been imported successfully.', $count, 'wn-ld-quiz-import-export'), $count),
                    'errors'  => $this->errors,
                ];
            } catch (Throwable $exception) {
                $this->delete_docx();
                return new WP_Error('google_docx_import_failed', $exception->getMessage());
            }
        }

        /**
         * Export one public Google Document to a local DOCX file.
         *
         * @return string|WP_Error
         */
        private function downloadGoogleDocument($document_url, $file_label)
        {
            $host = wp_parse_url($document_url, PHP_URL_HOST);
            $path = wp_parse_url($document_url, PHP_URL_PATH);

            if ('docs.google.com' !== strtolower((string) $host) || !preg_match('~^/document/d/([a-zA-Z0-9_-]+)~', (string) $path, $matches)) {
                return new WP_Error('invalid_google_doc_url', __('Please enter a valid Google Document sharing link.', 'wn-ld-quiz-import-export'));
            }

            $user_dirname = $this->get_dir_path();
            if (!wp_mkdir_p($user_dirname)) {
                return new WP_Error('google_doc_directory', __('The Google Document import directory could not be created.', 'wn-ld-quiz-import-export'));
            }

            $destination = trailingslashit($user_dirname) . sanitize_file_name($file_label . '-' . wp_generate_uuid4() . '.docx');
            $export_url  = 'https://docs.google.com/document/d/' . rawurlencode($matches[1]) . '/export?format=docx';
            $response    = wp_safe_remote_get($export_url, [
                'timeout'  => 60,
                'stream'   => true,
                'filename' => $destination,
            ]);

            if (is_wp_error($response)) {
                wp_delete_file($destination);
                return new WP_Error('google_doc_download', sprintf(__('Google Document download failed: %s', 'wn-ld-quiz-import-export'), $response->get_error_message()));
            }

            if (200 !== wp_remote_retrieve_response_code($response) || !is_file($destination) || 0 === filesize($destination)) {
                wp_delete_file($destination);
                return new WP_Error('google_doc_download', __('Google Document download failed. Ensure the document is shared with anyone who has the link.', 'wn-ld-quiz-import-export'));
            }

            $validation = $this->is_file_format_accepted($destination, [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                'application/zip' => 'docx',
                'application/octet-stream' => 'docx',
            ]);
            if (!$validation['status']) {
                wp_delete_file($destination);
                return new WP_Error('invalid_google_doc_file', __('Google did not return a valid DOCX file. Check the document link and sharing permissions.', 'wn-ld-quiz-import-export'));
            }

            return $destination;
        }


        public function set_memory_limit($limit = '256M')
        {
            // Increase memory limit and execution time to avoid timeouts
            if ($this->convertToBytes(ini_get('memory_limit')) < $this->convertToBytes($limit)) {
                ini_set('memory_limit', $limit);
            }
            ini_set('max_execution_time', 15 * MINUTE_IN_SECONDS);
            ini_set('max_input_time', 15 * MINUTE_IN_SECONDS);
            ini_set('max_input_vars', 100 * 1000);
        }
        private function convertToBytes($val)
        {
            $val = trim($val);
            $unit = strtolower(substr($val, -1));
            $num = (int) $val;

            switch ($unit) {
                case 'g':
                    return $num * 1024 * 1024 * 1024;
                case 'm':
                    return $num * 1024 * 1024;
                case 'k':
                    return $num * 1024;
                default:
                    return $num;
            }
        }

        protected function attach_question_to_quiz($question_post_id, $question_pro_id, $quiz_post_id)
        {

            if (get_post_type($question_post_id) !== learndash_get_post_type_slug('question')) return; //Return if not question type post

            if (is_a($question_pro_id, 'WpProQuiz_Model_Question')) {
                $question = $question_pro_id;
            } else {
                $question_pro_mapper = new WpProQuiz_Model_QuestionMapper();
                $question = $question_pro_mapper->fetch(absint($question_pro_id));
            }

            //$quiz_pro_id = absint(learndash_get_setting($quiz_post_id, 'quiz_pro'));

            //Following code was working and tested.
            /*update_post_meta( $question_post_id, 'points', absint( $question->getPoints() ) );
			update_post_meta( $question_post_id, 'question_type', $question->getAnswerType() );
			update_post_meta( $question_post_id, 'question_pro_id', absint( $question->getId() ) );

			learndash_update_setting( $question_post_id, 'quiz', $quiz_post_id );
			add_post_meta( $question_post_id, 'ld_quiz_id', $quiz_post_id );*/

            //Used following LearnDash provided functions to update same details above, instead of doing it manually
            learndash_update_setting($question_post_id, 'quiz', $quiz_post_id);
            learndash_proquiz_sync_question_fields($question_post_id, $question);
            learndash_proquiz_sync_question_category($question_post_id, $question);
            learndash_set_question_quizzes_dirty($question_post_id);
        }

        /**
         * Summary of set_quiz_answer_data
         * @param mixed $questionModel
         * @param mixed $mcqs
         * @param mixed $points
         * @param bool $points_per_quiz_defined 
         * False When Granular points enabled.
         * True When Granular points disabled.
         * 
         * false when option of quiz doesn't have points defined. 
         * @param mixed $has_points_per_option
         * @return void
         */
        private function set_quiz_answer_data($questionModel, &$mcqs, $points, $points_per_quiz_defined, $has_points_per_option)
        {
            $answer_import_array = [];

            $key = $mcqs['quiz_type'] == '[MX]' || $mcqs['quiz_type'] == '[FB]' || $mcqs['quiz_type'] == '[FC]'
                ? 'alphabet'
                : 'option';

            if ($mcqs['quiz_type'] != '[FB]') {
                foreach ($mcqs['correct_one'] as $i => $row) {
                    $row['option_index'] = $i;
                    $mcqs['correct_one'][$row[$key]] = $row;
                    // Remove the old element
                    unset($mcqs['correct_one'][$i]);
                }
            }

            $total_point_for_q = 0;

            if ($mcqs['quiz_type'] == '[SC]' || $mcqs['quiz_type'] == '[MC]') {
                foreach ($mcqs['options'] as $letter => $option) {
                    $answer_import = new WpProQuiz_Model_AnswerTypes();
                    /**
                     *           [_mapper:protected] => 
                        [_answer:protected] => [latex]\frac{10}{3}[/latex]
                        [_html:protected] => 1
                        [_points:protected] => 0
                        [_correct:protected] => 
                        [_sortString:protected] => 
                        [_sortStringHtml:protected] => 
                        [_graded:protected] => 
                        [_gradingProgression:protected] => not-graded-none
                        [_gradedType:protected] => 
                     */
                            $option = $this->normalize_docx_answer_html($option);
                    $answer_import->setAnswer($option);
                    $answer_import->setHtml($this->is_docx_html_content($option) ? 1 : 0);
                    // $answer_import()
                    /**
                     * 1. This is a question.
                     *  A. 1
                     * B. 2
                     * C. 3
                     * D. 
                     */

                    if (isset($mcqs['correct_one'][$letter])) {

                        if (!isset($mcqs['correct_one'][$letter]['incorrect_answer']))
                            $answer_import->setCorrect(true);
                        // $answer_import->setGradingProgression('not-graded-none');
                        // if(!$points_per_quiz_defined){
                        if (!$points_per_quiz_defined) {

                            $choice_point = !empty($mcqs['correct_one'][$letter]['points'])
                                ? $mcqs['correct_one'][$letter]['points']
                                : $points;

                            $total_point_for_q += ($choice_point > 0 ? $choice_point : 0);

                            $answer_import->setPoints(
                                $choice_point
                            );
                        }

                        // }
                    } else {
                        $answer_import->setCorrect(false);
                        if (!$points_per_quiz_defined) {
                            $answer_import->setPoints(0);
                        }
                    }
                    $answer_import->setGradingProgression('not-graded-none');
                    $answer_import_array[] = $answer_import;
                }
            } else if ($mcqs['quiz_type'] == '[SR]') {
                /*
                foreach ($mcqs['options'] as $letter => $option) {

                    $answer_import = new WpProQuiz_Model_AnswerTypes();

                    $answer_import->setAnswer($option);
                    $answer_import->setHtml(1);

                    if (!empty($mcqs['correct_one'][$letter])) {
                        $answer_import->setSortString($mcqs['correct_one'][$letter]['option_index']);
                        $answer_import->setSortStringHtml(1);
                        $answer_import->setCorrect(true); // all are "correct", but order matters
                        // 

                        if(!$points_per_quiz_defined){
                            $total_point_for_q += $mcqs['correct_one'][$letter]['points'] ?? $points;
    
                            //4
                            //3
                            //-2
                            //-6
                            //-1=result
    
                            if ($letter === array_key_last($mcqs['correct_one'])) {
                                $option_value = $mcqs['correct_one'][$letter]['points'] ?? $points;
                                $last_point = $this->fix_last_point_sorting($option_value, $total_point_for_q);
    

                                //-4+-3=1
                                //-4-3=-7
                                // $total_point_for_q 
                                //-8
                                //-8+-4
                                //-12 is now total points
                                // and we want to go back to -12+-4
                                //
    
                                // -12 < 0
                                // 
    
                                $answer_import->setPoints(
                                    $last_point
                                );
                            } else {
                                $answer_import->setPoints($mcqs['correct_one'][$letter]['points'] ?? $points);
                            }

                        }
                    }

                    $answer_import->setGradingProgression('not-graded-none');
                    $answer_import_array[] = $answer_import;
                }
                */

                $last_key = array_key_last($mcqs['correct_one']);

                foreach ($mcqs['correct_one'] as $letter => $opt_data) {

                    $answer_import = new WpProQuiz_Model_AnswerTypes();

                    if (isset($mcqs['options'][$letter])) {
                        $answer_option = $this->normalize_docx_answer_html($mcqs['options'][$letter]);
                        $answer_import->setAnswer($answer_option);
                        $answer_import->setHtml($this->is_docx_html_content($answer_option) ? 1 : 0);
                    }

                    // if (!empty($mcqs['correct_one'][$letter])) {
                    $answer_import->setSortString($opt_data['option_index']);
                    $answer_import->setSortStringHtml(1);
                    $answer_import->setCorrect(true); // all are "correct", but order matters
                    // 

                    if (!$points_per_quiz_defined) {
                        $total_point_for_q += $opt_data['points'] ?? $points;

                        //4
                        //3
                        //-2
                        //-6
                        //-1=result

                        if ($letter === $last_key) {

                            $option_value = $opt_data['points'] ?? $points;
                            $last_point = $this->fix_last_point_sorting($option_value, $total_point_for_q);

                            /*
                                if ($total_point_for_q < 0) {
                                    $total_point_for_q = $option_value > 0 ?
                                        $total_point_for_q - $option_value
                                        : $total_point_for_q + $option_value;
    
                                    //-12 < 0
    
                                    $last_point = $total_point_for_q > 0
                                        ? -$total_point_for_q
                                        : abs($total_point_for_q);
    
                                    $total_point_for_q = 0;
                                }
                                */
                            //-4+-3=1
                            //-4-3=-7
                            // $total_point_for_q 
                            //-8
                            //-8+-4
                            //-12 is now total points
                            // and we want to go back to -12+-4
                            //

                            // -12 < 0
                            // 

                            $answer_import->setPoints(
                                $last_point
                            );
                        } else {
                            $answer_import->setPoints($opt_data['points'] ?? $points);
                        }
                    }
                    // }

                    $answer_import->setGradingProgression('not-graded-none');
                    $answer_import_array[] = $answer_import;
                }
            } else if ($mcqs['quiz_type'] == '[FC]') {
                $option_html = '';

                foreach ($mcqs['correct_one'] as $row) {
                    if (!$points_per_quiz_defined) {

                        if (
                            !empty($row['points']) &&
                            $total_point_for_q < $row['points']
                            // 12 < 15
                        ) {
                            $total_point_for_q = $row['points'];
                        }

                        $option_html .= $row['option'] . (
                            !str_contains($row['option'], '|')
                            ? (
                                !empty($row['points'])
                                ? '|' . $row['points']
                                : '|' .  $points
                            )
                            : ''
                        ) . '
';
                    } else {
                        $option_html .= $row['option'] . '
';
                    }
                }

                $option_html = $this->normalize_docx_free_answer($option_html);
                $answer_import = new WpProQuiz_Model_AnswerTypes();
                $answer_import->setAnswer($option_html); // text value
                $answer_import->setHtml($this->is_docx_html_content($option_html) ? 1 : 0);
                $answer_import->setCorrect(true);
                // $answer_import->setPoints($row['points'] ?? $points);
                $answer_import_array[] = $answer_import;
            } else if ($mcqs['quiz_type'] == '[MX]') {

                foreach ($mcqs['options'] as $letter => $option) {

                    $answer_import = new WpProQuiz_Model_AnswerTypes();

                    $answer_option = $this->normalize_docx_answer_html($option);
                    $answer_import->setHtml($this->is_docx_html_content($answer_option) ? 1 : 0);
                    $answer_import->setAnswer($answer_option);  // column B

                    if (isset($mcqs['correct_one'][$letter])) {

                        $answer_import->setSortString($mcqs['correct_one'][$letter]['option']);
                        $answer_import->setSortStringHtml(1);

                        if (!$points_per_quiz_defined) {

                            $total_point_for_q += $mcqs['correct_one'][$letter]['points'] ?? $points;

                            if ($letter === array_key_last($mcqs['correct_one'])) {
                                $option_value = $mcqs['correct_one'][$letter]['points'] ?? $points;
                                $last_point = $this->fix_last_point_sorting($option_value, $total_point_for_q);
                                $answer_import->setPoints(
                                    $last_point
                                );
                            } else {
                                $answer_import->setPoints($mcqs['correct_one'][$letter]['points'] ?? $points);
                            }
                        }
                        // $answer_import->setPoints($mcqs['correct_one'][$letter]['points'] ?? $points);  // column B
                        $answer_import->setCorrect(true);
                    }

                    $answer_import_array[] = $answer_import;
                }
            } else if ($mcqs['quiz_type'] == '[FB]') {

$answer = $this->normalize_docx_answer_html($mcqs['real_answer']);
            $answer_import = new WpProQuiz_Model_AnswerTypes();
            $answer_import->setAnswer($answer); // text value
            $answer_import->setHtml($this->is_docx_html_content($answer) ? 1 : 0);
                $answer_import->setCorrect(true);
                // $answer_import->setPoints($row['points'] ?? $points);
                $answer_import_array[] = $answer_import;

                if (!$points_per_quiz_defined) {
                    $total_point_for_q = $mcqs['total_points'];
                }
            } else if ($mcqs['quiz_type'] == 'essay') {

                $answer_import = new WpProQuiz_Model_AnswerTypes();
                $answer_import->setAnswer('');            // Essay questions don't need predefined answers
                $answer_import->setHtml('');
                $answer_import->setPoints($points);
                $answer_import->setCorrect(true);        // Essay answers are not auto-graded
                $answer_import->setGraded(true);        // Essay answers are not auto-graded
                $answer_import->setGradedType('text');
                $answer_import->setGradingProgression('not-graded-none');
                $answer_import_array[] = $answer_import;
                // $questionModel->se
            }

            $questionModel->setAnswerData(
                $answer_import_array
            );

            if (!$points_per_quiz_defined) {
                $questionModel->setPoints($total_point_for_q);
            }
        }

        private function fix_last_point_sorting($option_value, &$total_point_for_q)
        {
            $last_point = $option_value;

            if ($total_point_for_q < 0) {
                $total_point_for_q = $option_value > 0 ?
                    $total_point_for_q - $option_value
                    : $total_point_for_q + $option_value;

                //-12 < 0

                $last_point = $total_point_for_q > 0
                    ? -$total_point_for_q
                    : abs($total_point_for_q);

                $total_point_for_q = 0;
            }
            return $last_point;
        }

        public function fill_blanks_quiz(&$mcqs, $points, &$has_points_per_option)
        {
            $parts = preg_split('/_{4,}/', $mcqs['q']);
            $answer_len = count($mcqs['correct_one']);

            if (!$has_points_per_option) {
                $has_points_per_option =  $this->has_points_per_option($answer_len, $parts, $mcqs);
            }

            $result = '';

            $blank = 0;

            $mcqs['total_points'] = 0;


            foreach ($parts as $i => $part) {

                $result .= $part;
                $blank++;

                if ($i < $answer_len && !empty($mcqs['correct_one'][$i]['option'])) {
                    $mcqs['correct_one'][$i]['option'] = trim($mcqs['correct_one'][$i]['option']);

                    /**
                     * If you use this format then you
                     * with options defined per blanks for other blanks
                     * in same question.
                     * Then you must need to define points
                     * in [yellow|2] [green|11]
                     */

                    if (
                        $mcqs['correct_one'][$i]['option'][0] === '['
                        &&
                        str_ends_with($mcqs['correct_one'][$i]['option'], ']')
                    ) {
                        //
                        $result .= '{' . $mcqs['correct_one'][$i]['option'] . '}';
                        // here point logic or full points doesn't work
                        if ($has_points_per_option) {

                            // [25][34]
                            $max_point = 0;
                            //$has_points_per_option
                            $blanks = explode(']', $mcqs['correct_one'][$i]['option']);

                            $len = count($blanks);

                            for ($l = 0; $l < $len; $l++) {
                                if ($blanks[$l] = trim($blanks[$l])) {
                                    $point_logic = explode('|', $blanks[$l]);

                                    if (
                                        count($point_logic) == 2
                                        && ($point_logic[1] = trim($point_logic[1]))
                                        && is_numeric($point_logic[1])
                                    ) {
                                        $has_points_per_option = true;

                                        $blank_points = (int) $point_logic[1];
                                        if ($blank_points > $max_point) {
                                            $max_point = $blank_points;
                                        }
                                    }
                                }
                            }
                            $mcqs['total_points'] += $max_point;
                        }
                    } else {
                        $blank_points = !empty($mcqs['correct_one'][$i]['points'])
                            ? $mcqs['correct_one'][$i]['points']
                            : (
                                $has_points_per_option
                                ? $points
                                : 0
                            );
                        $result .= '{[' . $mcqs['correct_one'][$i]['option'] . (
                            $blank_points ? '|' . $blank_points : ''
                            // !empty($mcqs['correct_one'][$i]['points'])
                            // ? '|' . $mcqs['correct_one'][$i]['points']
                            // : (
                            //     $has_points_per_option
                            //     ? '|' . $points
                            //     : ''
                            // )
                        ) . ']}'; // insert answer

                        // It is a single fill in the blanks
                        if ($has_points_per_option)
                            $mcqs['total_points'] += $blank_points;
                    }
                }
            }

            $mcqs['real_answer'] = $result;

            $mcqs['q'] = $this->blanks_msg . ($blank > 1 ? 's.' : '.');
        }

        public function has_points_per_option($answer_len, &$parts, &$mcqs)
        {
            foreach ($parts as $i => $part) {

                if ($i < $answer_len && !empty($mcqs['correct_one'][$i]['option'])) {
                    $mcqs['correct_one'][$i]['option'] = trim($mcqs['correct_one'][$i]['option']);
                    if (
                        $mcqs['correct_one'][$i]['option'][0] === '['
                        &&
                        str_ends_with($mcqs['correct_one'][$i]['option'], ']')
                    ) {

                        $blanks = explode(']', $mcqs['correct_one'][$i]['option']);

                        $len = count($blanks);

                        for ($l = 0; $l < $len; $l++) {
                            if ($blanks[$l] = trim($blanks[$l])) {
                                $point_logic = explode('|', $blanks[$l]);

                                if (
                                    count($point_logic) == 2
                                    && ($point_logic[1] = trim($point_logic[1]))
                                    && is_numeric($point_logic[1])
                                ) {
                                    return true;
                                    // $blank_points = (int) $point_logic[1];
                                    // if($blank_points > $max_point){
                                    // $max_point = $blank_points;
                                    // }
                                }
                            }
                        }
                    }
                }
            }

            return false;
        }
        private function normalize_docx_answer_html($content)
        {
            if (! is_string($content) || $content === '') {
                return $content;
            }

            // Remove Word-style inline <span> formatting while preserving core HTML.
            $content = preg_replace(
                [
                    '/<span[^>]*>/i',
                    '/<\/span>/i',
                ],
                ['', ''],
                $content
            );

            // Normalise whitespace from DOCX-exported HTML segments.
            $content = preg_replace('/\s+/u', ' ', $content);
            $content = trim($content);

            return $content;
        }

        private function normalize_docx_free_answer($content)
        {
            if (!is_string($content) || $content === '') {
                return $content;
            }

            // Free-choice alternatives are stored by LearnDash as newline-
            // separated values. Word may represent those breaks as <br> tags.
            $content = preg_replace('/<br\s*\/?>/i', "\n", $content);
            $content = preg_replace(['/<span[^>]*>/i', '/<\/span>/i'], ['', ''], $content);
            $lines = preg_split('/\R/u', $content);
            $lines = array_map(static function ($line) {
                return trim(preg_replace('/[\t ]+/u', ' ', $line));
            }, $lines);
            $lines = array_values(array_filter($lines, static function ($line) {
                return $line !== '';
            }));

            return implode("\n", $lines);
        }

        private function is_docx_html_content($content)
        {
            return is_string($content) && $content !== '' && $content !== strip_tags($content);
        }

        public function delete_dir($dir_path)
        {
            if (! file_exists($dir_path)) {
                return false;
            }

            // Make sure it's a directory
            if (! is_dir($dir_path)) {
                return false;
            }

            // Loop through items in the directory
            $files = array_diff(scandir($dir_path), array('.', '..'));
            foreach ($files as $file) {
                $full_path = $dir_path . DIRECTORY_SEPARATOR . $file;

                if (is_dir($full_path)) {
                    $this->delete_dir($full_path); // Recursively delete subdirectories
                } else {
                    unlink($full_path); // Delete file
                }
            }

            // Delete the now-empty directory
            return rmdir($dir_path);
        }

        public function delete_docx()
        {
            if (!empty($this->file_uploaded)) {
                foreach ($this->file_uploaded as $file) {
                    @unlink($file);
                }
            }
        }
        public function __destruct()
        {
            foreach ($this->zip_dir_paths as $value) {
                $this->delete_dir($value);
            }
        }
    }
}
