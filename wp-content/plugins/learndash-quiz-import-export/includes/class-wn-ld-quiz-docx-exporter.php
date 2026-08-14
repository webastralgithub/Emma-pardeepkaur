<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Shared\Html;
use PhpOffice\PhpWord\Element\ListItem;

// use PhpOffice\PhpWord\Reader\HTML;

if (!class_exists('LD_Quiz_Docx_Exporter')) {
    require_once WN_LD_QUIZ_IMPORT_EXPORT_DIR . 'includes/traits/MathMLToLatex.php';
    class LD_Quiz_Docx_Exporter
    {
        use MathMLtoLatexConverter;
        // use OMMLtoLatexConverter;
        public array $upload_dir;
        public DOMDocument $dom;

        public array $answer_docx_data = [];
        public array $remote_conv_images = [];

		/** @var bool Remove embedded WordPress shortcodes from frontend exports. */
		private $strip_embedded_shortcodes = false;

        public array $question_type_bind = [
            'single' => '[SC]',
            'matrix_sorting' => '[MX]',
            'matrix_sort_answer' => '[MX]',
            'multiple' => '[MC]',
            'free_answer' => '[FC]',
            'gap' => '[FB]',
            'sorting' => '[SR]',
            'cloze_answer' => '[FB]',
            'sort_answer' => '[SR]',
        ];

        public array $category_hierarchical_map = [];
        public function __construct($strip_embedded_shortcodes = false)
        {
			$this->strip_embedded_shortcodes = (bool) $strip_embedded_shortcodes;

            $this->upload_dir = wp_upload_dir();
            libxml_use_internal_errors(true); // avoid HTML warnings

            $this->dom = new DOMDocument();
            // $this->dom->preserveWhiteSpace = true;
        }

		private function maybe_strip_shortcodes($content)
		{
			if (!$this->strip_embedded_shortcodes || !is_string($content)) {
				return $content;
			}

			return strip_shortcodes($content);
		}

        public function startExport($quiz_ids, \WN_LD_Quiz_Import_Export_Exporter $quiz_exporter, $content_type, $file_name)
        {

            $this->mathmlInit();

            require_once plugin_dir_path(dirname(__FILE__)) . 'includes/library/vendor/autoload.php';

            // Set temporary directory to avoid "Access is denied" on Windows
            \PhpOffice\PhpWord\Settings::setTempDir(get_temp_dir());

            // Create new Word document
            $phpWord = new PhpWord();

            // Add a section
            $section = $phpWord->addSection();

            $this->add_quiz_title($section, $quiz_ids[0]);
            $this->add_bullet_list_style($phpWord);

            $this->add_quiz_questions($phpWord, $section, $quiz_ids[0], $quiz_exporter);

            // Save file
            $writer = IOFactory::createWriter($phpWord, 'Word2007');

            $exporter_dir = WN_LD_QUIZ_IMPORT_EXPORT_DIR . 'exporter';
            if (! file_exists($exporter_dir)) {
                wp_mkdir_p($exporter_dir);
            }

            $question_file = $exporter_dir . '/question-' . time() . '.docx';
            $answer_file = $exporter_dir . '/answer-' . time() . '.docx';

            $writer->save($question_file);

            $phpWordAnswerDocx = new PhpWord();
            $answerSection = $phpWordAnswerDocx->addSection();

            $this->add_bullet_list_style($phpWordAnswerDocx);

            $this->answer_docx($phpWordAnswerDocx, $answerSection, $quiz_ids[0]);

            $writer = IOFactory::createWriter($phpWordAnswerDocx, 'Word2007');
            $writer->save($answer_file);
            // exit;
            $this->download_zip(
                $question_file,
                $answer_file,
                $quiz_exporter,
                $content_type,
                $file_name
            );
            // echo "DOCX file created successfully!";
        }

        public function add_bullet_list_style($phpWord)
        {
            $phpWord->addNumberingStyle(
                'numbering',
                [
                    'type'   => 'multilevel',
                    'levels' => [
                        [
                            'format' => 'decimal',
                            'text'   => '%1.',
                            'left'   => 720,
                            'hanging' => 360
                        ],
                    ],
                ]
            );
            $phpWord->addNumberingStyle(
                'bullet_p',
                [
                    'type'   => 'multilevel',
                    'levels' => [
                        [
                            'format' => 'bullet',
                            'text'   => '•',
                            'left'   => 720,
                            'hanging' => 360
                        ],
                    ],
                ]
            );
        }
        public function answer_docx(
            PhpOffice\PhpWord\PhpWord $phpWordAnswerDocx,
            PhpOffice\PhpWord\Element\Section $answerSection,
            $quiz_id
        ) {
            // $answerSection->add
            $this->add_quiz_title($answerSection, $quiz_id, ' - Answer File');

            $property = [
                'correct_msg' => 'Correct message:',
                'incorrect_msg' => 'Incorrect message:',
                'tip_msg' => 'Hint:'
            ];

            $phpWordAnswerDocx->addNumberingStyle(
                'questionList',
                [
                    'type'   => 'multilevel',
                    'levels' => [
                        [
                            'format' => 'decimal',
                            'text'   => '%1.',
                            'left'   => 360,
                            'hanging' => 360
                        ],
                    ],
                ]
            );

            // $addedTextBreak = false;
            if (!empty($this->answer_docx_data)) {
                $index = -1;
                foreach ($this->answer_docx_data as $quiz) {
                    $index++;
                    if (
                        !empty($quiz['correct_options'])
                    ) {
                        if (count($quiz['correct_options']) > 1) {
                            // $answerSection->addListItem(' ', 1, null, 'questionList');
                            $question_list_item = $answerSection->addListItemRun(
                                0,
                                'questionList',
                            );

                            $question_list_item->addText(' ');

                            $last_key = array_key_last($quiz['correct_options']);

                            $list_name = 'optionList_' . $index;

                            $phpWordAnswerDocx->addNumberingStyle(
                                $list_name,
                                [
                                    'type'   => 'multilevel',
                                    'levels' => [
                                        [
                                            'format' => 'lowerRoman',
                                            'text'   => '%1.',
                                            'left'   => 720,
                                            'hanging' => 360
                                        ],
                                    ],
                                ]
                            );

                            // (new WpProQuiz_Model_AnswerTypes())->getso
                            $is_matrix = ($quiz['question']->answer_type == 'matrix_sort_answer' || $quiz['question']->answer_type == 'matrix_sort')
                                ? 1
                                : (($quiz['question']->answer_type == 'sorting' || $quiz['question']->answer_type == 'sort_answer')
                                    ? 2
                                    : 0);

                            $method = 'getAnswer';

                            $option_string = '';
                            foreach ($quiz['correct_options'] as $k => $opt_data) {

                                $option = $opt_data['option'];

                                if ($is_matrix == 1) {
                                    $option_string = trim($option->getSortString());
                                    if (isset($this->answer_docx_data[$index]['matrix_letters'][$option_string])) {
                                        $opt_data = [
                                            'letter' => $this->answer_docx_data[$index]['matrix_letters'][$option_string]
                                        ];
                                    }
                                } else if ($is_matrix == 2) {
                                    $number = $option->getSortString();
                                    if (is_numeric($number)) {
                                        $opt_data = [
                                            'letter' => chr(65 + $number)
                                        ];
                                    }
                                }


                                $listItem = $answerSection->addListItemRun(
                                    0,
                                    $list_name,
                                );
                                $this->add_option(
                                    $listItem,
                                    $answerSection,
                                    $last_key,
                                    $k,
                                    $is_matrix == 1 ? $option_string : $option->{$method}(),
                                    $option->getPoints(),
                                    $quiz,
                                    $opt_data
                                );
                            }
                            /*
                            $this->add_question(
                                $quiz['correct_options'][0]['option']->getAnswer(),
                                $listItem,
                                $answerSection,
                                $this->question_type_bind[$quiz['question']->answer_type].(
                                    $quiz['question']->correct_same_text == '1'
                                            ? '[SM]'
                                            : ''
                                    ).' [P:'.$quiz['question']->points.']'
                            ); 
                            */
                        } else {
                            $listItem = $answerSection->addListItemRun(0, 'questionList');

                            $this->add_option(
                                $listItem,
                                $answerSection,
                                0,
                                0,
                                $quiz['correct_options'][0]['option']->getAnswer(),
                                $quiz['correct_options'][0]['option']->getPoints(),
                                $quiz,
                                $quiz['correct_options'][0]
                            );
                            /*
                            $this->add_question(
                                $this->fix_image_path(
                                    $quiz['correct_options'][0]['option']->getAnswer()
                                ),
                                $listItem,
                                $answerSection,
                                 '                   '.(
                                        $quiz['question']->correct_same_text
                                        ? '[SM]'
                                        : ''
                                )  . 
                                            (
                                                !$quiz['question']->answer_points_activated 
                                                    ? ' [FP:'. $quiz['question']->points 
                                                    : ' [P:'. $quiz['correct_options'][0]['option']->getPoints()
                                            )
                                    . '] '
                                    . $this->question_type_bind[$quiz['question']->answer_type],
                            $quiz['correct_options'][0]['letter'].'.'
                            );
                            */
                        }
                    } else if (!empty($quiz['options'])) {

                        $listItem = $answerSection->addListItemRun(
                            0,
                            'questionList',
                        );

                        if (!is_int($option_count = $this->is_single_blank($quiz['options']))) {

                            [$blank_answer, $blank_points] = $this->get_cloze_export_option($quiz['options'][0]);
                            // $listItem = $answerSection->addListItemRun(0, 'questionList');

                            $this->add_option(
                                $listItem,
                                $answerSection,
                                0,
                                0,
                                $blank_answer,
                                $blank_points,
                                $quiz,
                                [
                                    'letter' => 'A'
                                ]
                            );
                        } else {
                            $listItem->addText(' ');

                            $list_name = 'optionList_' . $index;

                            $phpWordAnswerDocx->addNumberingStyle(
                                $list_name,
                                [
                                    'type'   => 'multilevel',
                                    'levels' => [
                                        [
                                            'format' => 'lowerRoman',
                                            'text'   => '%1.',
                                            'left'   => 720,
                                            'hanging' => 360
                                        ],
                                    ],
                                ]
                            );

                            $b_index = -1;
                            $chr_count = 64;
                            foreach ($quiz['options'] as $opt) {
                                $chr_count++;
                                $b_index++;
                                // $opt_data = array_filter(explode(']', $opt), function($e){
                                //     return trim($e);
                                // });

                                $listItem = $answerSection->addListItemRun(
                                    0,
                                    $list_name,
                                );

                                [$blank_answer, $blank_points] = $this->get_cloze_export_option($opt);
                                $this->add_option(
                                    $listItem,
                                    $answerSection,
                                    $option_count,
                                    $b_index,
                                    $blank_answer,
                                    $blank_points,
                                    $quiz,
                                    [
                                        'letter' => chr($chr_count)
                                    ]
                                );


                                /*
                                foreach ($opt_data as $op) {
                                    $b_index++;
                                    // error_log($op);
                                    // error_log('Index for blank '.$b_index);
                                   
                                    if (!empty(trim($op))) {
                                        $chr_count++;

                                        $listItem = $answerSection->addListItemRun(
                                            0,
                                            $list_name,
                                        );

                                        $point_data = explode('|', $op);


                                        $this->add_option(
                                            $listItem,
                                            $answerSection,
                                            $option_count,
                                            $b_index,
                                            substr(ltrim($point_data[0]), 1),
                                            $point_data[1] ?? '',
                                            $quiz,
                                            [
                                                'letter' => chr($chr_count)
                                            ]
                                        );
                                    }
                                }

                                */
                            }
                        }
                    } else if (!empty($quiz['free_options'])) {
                        $listItem = $answerSection->addListItemRun(
                            0,
                            'questionList',
                        );

                        if (($option_count = count($quiz['free_options']['options'])) === 1) {

                            $opt_data = explode('|', $quiz['free_options']['options'][0]);

                            $this->add_option(
                                $listItem,
                                $answerSection,
                                0,
                                0,
                                $opt_data[0],
                                $opt_data[1] ?? '',
                                $quiz,
                                [
                                    'letter' => 'A'
                                ]
                            );
                        } else {

                            $listItem->addText(' ');

                            $list_name = 'optionList_' . $index;

                            $phpWordAnswerDocx->addNumberingStyle(
                                $list_name,
                                [
                                    'type'   => 'multilevel',
                                    'levels' => [
                                        [
                                            'format' => 'lowerRoman',
                                            'text'   => '%1.',
                                            'left'   => 720,
                                            'hanging' => 360
                                        ],
                                    ],
                                ]
                            );

                            $option_count -= 1;
                            $b_index = -1;
                            $chr_count = 64;

                            foreach ($quiz['free_options']['options'] as $ind_option) {
                                $b_index++;
                                $chr_count++;

                                $listItem = $answerSection->addListItemRun(
                                    0,
                                    $list_name,
                                );
                                $point_data = explode('|', $ind_option);

                                $this->add_option(
                                    $listItem,
                                    $answerSection,
                                    $option_count,
                                    $b_index,
                                    $point_data[0],
                                    $point_data[1] ?? '',
                                    $quiz,
                                    [
                                        'letter' => chr($chr_count)
                                    ]
                                );
                            }
                        }
                    }

                    $answerSection->addTextBreak();
                    // $addedTextBreak = true;
                    // Now start with the main correct message, 
                    // incorrect message and hint logic
                    $msg_list_name = '';
                    if (
                        !empty($quiz['question']->correct_msg) ||
                        !empty($quiz['question']->incorrect_msg) ||
                        !empty($quiz['question']->tip_msg)
                    ) {

                        $msg_list_name = 'messageList_' . $index;

                        $phpWordAnswerDocx->addNumberingStyle(
                            $msg_list_name,
                            [
                                'type'   => 'multilevel',
                                'levels' => [
                                    [
                                        'format' => 'upperRoman',
                                        'text'   => '%1.',
                                        'left'   => 400,
                                        'hanging' => 400
                                    ],
                                ],
                            ]
                        );
                    }

                    foreach ($property as $key => $value) {
                        # code...
                        if (
                            !empty($quiz['question']->{$key})

                        ) {
                            if ($key === 'incorrect_msg' && $quiz['question']->correct_same_text) {
                                continue;
                            }

                            // $listItem = $answerSection->addListItemRun(0, $msg_list_name);

                            $listItem = $answerSection->addListItem($value, 0, null, $msg_list_name);
                            // $answerSection->addTextBreak();
                            // $listItem->addText($value, ['bold' => true]);
                            // Force a line break after the label
                            // $textRun = $listItem->();

                            $this->add_question(
                                $this->normalizeHtml(
                                    $this->fix_image_path($quiz['question']->{$key})
                                ),
                                $answerSection,
                                $answerSection,
                                '',
                                '',
                                // 'new_line'
                            );
                            $answerSection->addTextBreak();
                        }
                    }
                }
            }
        }

        public function download_zip($file1, $file2, \WN_LD_Quiz_Import_Export_Exporter $quiz_exporter, $content_type, $file_name)
        {
            $exporter_dir = WN_LD_QUIZ_IMPORT_EXPORT_DIR . 'exporter';
            if (! file_exists($exporter_dir)) {
                wp_mkdir_p($exporter_dir);
            }
            $tmpFile = $exporter_dir . '/docx-' . time() . '.zip';
            // $tmpFile = tempnam(sys_get_temp_dir(), 'zip');

            $zip = new ZipArchive();
            if ($zip->open($tmpFile, ZipArchive::CREATE) !== TRUE) {
                exit("Cannot open zip stream\n");
            }
            // ('adding file');
            // Add files (second param is the name inside zip)
            $zip->addFile($file1, basename($file1));
            $zip->addFile($file2, basename($file2));

            $zip->close();
            $quiz_exporter->sent_header($content_type, $file_name);
            header('Content-Length: ' . filesize($tmpFile));

            readfile($tmpFile);
            unlink($tmpFile);
            unlink($file1);
            unlink($file2);
            exit;
        }

        public function is_single_blank($option)
        {
            $options_count = count($option);
            return $options_count > 1 ? $options_count - 1 : true;
            /*
            if (count($option) > 1) {
                $option_count = 0;
                foreach ($option as $op) {
                    $option_count += count(array_filter(explode(']', $op), function ($e) {
                        return trim($e);
                    }));
                }
                return $option_count;
            }
            $option_count = count(explode(']', $option[0])) - 1;
            return $option_count > 1 ? $option_count : true;
            */
        }

        private function get_cloze_export_option($option)
        {
            $option = trim((string) $option);

            // Alternative answers (including their individual points) are part
            // of LearnDash's cloze syntax and must remain a single value.
            if ($option !== '' && $option[0] === '[' && str_ends_with($option, ']')) {
                return [$option, ''];
            }

            if (preg_match('/^(.*)\|(-?(?:\d+(?:\.\d+)?|\.\d+))$/s', $option, $matches)) {
                return [trim($matches[1]), $matches[2]];
            }

            return [$option, ''];
        }

        public function add_option($listItem, $answerSection, $last_key, $index, $option_answer, $option_points, &$quiz, $opt_data)
        {
			$option_answer = $this->maybe_strip_shortcodes($option_answer);
            $this->add_question(
                $this->fix_image_path($this->normalizeHtml($option_answer)),
                $listItem,
                $answerSection,
                '                 ' .
                    (
                        $last_key == $index
                        ? (
                            (
                                $quiz['question']->correct_same_text
                                ? ' [SM] '
                                : ''
                            ) .
                            (
                             !empty( $quiz['question']->term_ids )
                                ? ' [SQB="'.$this->get_category_str(
                                    $quiz['question']->term_ids 
                                ).'"] '
                                : ''  
                            ) .
                            (
                                isset($opt_data['incorrect_answer'])
                                ? ' [IA] '
                                : ''
                            ) .
                            (
                                $quiz['question']->answer_points_activated
                                ? (
                                    ($option_points = trim($option_points))
                                    ? ' [P:' . $option_points . '] '
                                    : ''
                                )
                                : ' [FP:' . $quiz['question']->points . '] '
                            )
                            .   $this->question_type_bind[$quiz['question']->answer_type]
                        )
                        : (
                            (
                                isset($opt_data['incorrect_answer'])
                                ? ' [IA] '
                                : ''
                            ) .
                            (
                                ($option_points = trim($option_points))
                                ?
                                (
                                    $quiz['question']->answer_points_activated
                                    ? '[P:' . $option_points . ']'
                                    : ''
                                )
                                : ''
                            )
                        )
                    ),
                $opt_data['letter'] . '. '
            );
        }
        // public function create_info_for_quiz() {}

        public function add_quiz_title(\PhpOffice\PhpWord\Element\Section $section, $quiz_id, $extra = '')
        {
            $section->addText(
                sanitize_text_field(get_the_title($quiz_id) . $extra),
                ['bold' => true, 'size' => 18],               // font style
                ['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER] // paragraph style
            );
            $section->addTextBreak();
        }

        public function add_quiz_questions(PhpOffice\PhpWord\PhpWord $phpWord, \PhpOffice\PhpWord\Element\Section $section, $quiz_post_id, \WN_LD_Quiz_Import_Export_Exporter $quiz_exporter)
        {
            /**
             * DB Structure is like this:
             * Post table first select the quiz title
             * Then we select the questions ids by
             * selecting 'ld_quiz_questions' meta_key 
             * meta_value.
             * 
             * Then we unserialize that array to get the 
             * question ids.
             * 
             * Then we select the 'question_pro_id' for each question
             * id.
             * 
             * and then with this id we will select questions
             * and everything from 'wp_learndash_pro_quiz_question'
             * column is id.
             * 
             * So, let's start
             */

            $question_ids = get_post_meta($quiz_post_id, 'ld_quiz_questions', true);
            if (!empty($question_ids)) {
                global $wpdb;
                // LearnDash stores this as question post ID => ProQuiz question ID.
                // The array insertion order is the order shown in Quiz Builder.
                $quiz_ids = array_values(array_filter(array_map('absint', $question_ids)));

                if (!empty($quiz_ids)) {


                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- LearnDash quiz questions table with prepared placeholders
                    $questions = $wpdb->get_results(
                        $wpdb->prepare("SELECT
            q.*,
            pm.post_id AS question_post_id,
            GROUP_CONCAT(DISTINCT tt.term_id ORDER BY tt.term_id SEPARATOR ',') AS term_ids

        FROM {$wpdb->prefix}learndash_pro_quiz_question q

        LEFT JOIN {$wpdb->postmeta} pm
            ON pm.meta_key = 'question_pro_id'
            AND pm.meta_value = q.id

        LEFT JOIN {$wpdb->term_relationships} tr
            ON tr.object_id = pm.post_id

        LEFT JOIN {$wpdb->term_taxonomy} tt
            ON tt.term_taxonomy_id = tr.term_taxonomy_id
            AND tt.taxonomy = 'multi_question_category'

        WHERE q.id IN (". str_repeat( '%d, ',  count($quiz_ids) - 1 )." %d)
         GROUP BY q.id, pm.post_id",
        ...$quiz_ids
    ),
    OBJECT
);


                    // SQL IN() does not retain input order. Rebuild the result in
                    // the exact sequence stored by the LearnDash Quiz Builder.
                    $questions_by_id = [];
                    foreach ($questions as $question) {
                        $questions_by_id[(int) $question->id] = $question;
                    }
                    $questions = array_values(array_filter(array_map(
                        static function ($question_pro_id) use ($questions_by_id) {
                            return $questions_by_id[$question_pro_id] ?? null;
                        },
                        $quiz_ids
                    )));

                    // Now, we have questions

                    if (!empty($questions)) {
                        
                        $this->load_category_map();

                        // Define numbering for Questions (1., 2., 3.)
                        $phpWord->addNumberingStyle(
                            'questionList',
                            [
                                'type'   => 'multilevel',
                                'levels' => [
                                    [
                                        'format' => 'decimal',
                                        'text'   => '%1.',
                                        'left'   => 360,
                                        'hanging' => 360
                                    ],
                                ],
                            ]
                        );

                        // Define numbering for Options (A., B., C.…)
                        $index = 0;

                        foreach ($questions as $q) {

                            if (!isset($this->question_type_bind[$q->answer_type])) {
                                continue;
                            }
                            $index++;
                            // $section->addListItem('', 0, null, 'questionList');

                            $listItem = $section->addListItemRun(0, 'questionList');

                            // if ($q->answer_type != 'cloze_answer') {
                            //     $xpath = new DOMXPath($dom);

                            //     // Get <p> as question text
                            //     $questionText = trim($dom->saveHTML($xpath->query('//p')->item(0)));
                            // }

                            if ($q->answer_type == 'cloze_answer') {

                                $q->answer_data = unserialize($q->answer_data);

                                $question = $q->answer_data[0]->getAnswer();

                                $question = $this->fix_image_path($question);

                                preg_match_all('/\{([^}]*)\}/', $question, $matches);
                                $options = $matches[1];

                                $this->answer_docx_data[$index] = [
                                    'question' => $q,
                                    'options' => $options
                                ];

                                $this->add_question(
                                    preg_replace('/\{[^}]*\}/', '______', $question),
                                    $listItem,
                                    $section,
                                    '     [FB]'
                                );
                                // Html::addHtml($listItem, preg_replace('/\{[^}]*\}/', '______', $question) . '     [FB]', false, false);

                                /*
                                foreach ($options as $opt) {
                                    $optionListItem = $section->addListItemRun(0, 'optionList');

                                    // $section->addListItem('', 0, null, 'optionList');
                                    Html::addHtml($optionListItem, $opt, false, false);
                                    //   new WpProQuiz_Model_AnswerTypes()->getAnswer();
                                    // new WpProQuiz_Model_AnswerTypes()->isCorrect();
                                }
                                */
                                $section->addTextBreak();
                            } else if ($q->answer_type == 'free_answer') {

                                $q->question = $this->fix_image_path($q->question);

                                $this->answer_docx_data[$index] = [
                                    'question' => $q,
                                ];

                                $this->add_question(
                                    $q->question,
                                    $listItem,
                                    $section,
                                    '     [FC]'
                                );
                                // Html::addHtml($listItem, $q->question . '     [FC]', false, false);
                                $section->addTextBreak();
                            } else {
                                $q->question = $this->fix_image_path($q->question);
                                $this->answer_docx_data[$index] = [
                                    'question' => $q
                                ];

                                $this->add_question(
                                    $q->question,
                                    $listItem,
                                    $section
                                );
                                // Html::addHtml($listItem, $q->question, false, false);
                            }

                            $this->add_quiz_answer_data($phpWord, $section, $q, $index);
                        }
                    }
                }
            }
        }

        public function add_quiz_answer_data(PhpOffice\PhpWord\PhpWord $phpWord, \PhpOffice\PhpWord\Element\Section $section, $q, $index)
        {

            $character_count = 64;

            if (
                $q->answer_type == 'single'
                || $q->answer_type == 'multiple'
                || $q->answer_type == 'matrix_sorting'
                || $q->answer_type == 'matrix_sort_answer'
                || $q->answer_type == 'sort_answer'
                || $q->answer_type == 'sorting'
                // || $q->answer_type == ''
            ) {

                $list_name = 'optionList_' . $index;
                $phpWord->addNumberingStyle(
                    $list_name,
                    [
                        'type'   => 'multilevel',
                        'levels' => [
                            [
                                'format' => 'upperLetter',
                                'text'   => '%1.',
                                'left'   => 720,
                                'hanging' => 360
                            ],
                        ],
                    ]
                );

                $q->answer_data = unserialize($q->answer_data);

                // $is_first = true;
                foreach ($q->answer_data as $obj) {
                    $character_count++;
                    $listItem = $section->addListItemRun(
                        0,
                        $list_name,
                    );

                    $letter = chr($character_count);

                    $is_ordered_type = in_array($q->answer_type, [
                        'sorting',
                        'sort_answer',
                        'matrix_sorting',
                        'matrix_sort_answer',
                    ], true);
                    $by_points = $obj->getPoints();

                    if ($is_ordered_type || $obj->isCorrect() || $by_points) {

                        if (
                            !isset($this->answer_docx_data[$index]['correct_options'])
                        ) {
                            $this->answer_docx_data[$index]['correct_options'] = [];
                        }

                        $array_len = array_push($this->answer_docx_data[$index]['correct_options'], [
                            'letter' => $letter,
                            'option' => $obj
                        ]);
                        // $this->answer_docx_data[$index]['correct_options'][] = [
                        //     'letter' => chr($character_count),
                        //     'option' => $obj
                        // ];
                        if (!$is_ordered_type && !$obj->isCorrect() && $by_points) {

                            $this->answer_docx_data[$index]['correct_options'][$array_len - 1]['incorrect_answer'] = true;
                        }
                    }

                    if (
                        $q->answer_type == 'matrix_sorting'
                        || $q->answer_type == 'matrix_sort_answer'
                        // || $q->answer_type == 'sort_answer'
                    ) {
                        if (!isset($this->answer_docx_data[$index]['matrix_letters'])) {
                            $this->answer_docx_data[$index]['matrix_letters'] = [];
                        }
                        $this->answer_docx_data[$index]['matrix_letters'][trim($obj->getSortString())] = $letter;
                    }

                    // $lastContainer = $listItem->addTextRun();
                    // $section->addh
                    // $listItem->addText()
                    $this->add_question(
                        $this->fix_image_path($obj->getAnswer()),
                        $listItem,
                        $section
                    );
                    /*
                    Html::addHtml(
                        $listItem,
                        $this->fix_image_path($obj->getAnswer()),
                        false,
                        false
                    );
                    */
                    //   new WpProQuiz_Model_AnswerTypes()->getAnswer();
                    // new WpProQuiz_Model_AnswerTypes()->isCorrect();
                    // new WpProQuiz_Model_AnswerTypes()->getPoints();
                    // new WpProQuiz_Model_AnswerTypes()->getSortString();
                    // new WpProQuiz_Model_AnswerTypes()->getSortString();
                }
                $section->addTextBreak();
            } else if ($q->answer_type == 'free_answer') {
                $q->answer_data = unserialize($q->answer_data);

                $options = explode("\n", $q->answer_data[0]->getAnswer());

                $options = array_filter($options, function ($e) {
                    return trim($e);
                });

                $this->answer_docx_data[$index]['free_options'] = [
                    'options' => $options,
                    'answer_modal' => $q->answer_data[0]
                ];
            }
        }


        public function extract_question_parts($html)
        {

            $this->dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);

            $xpath = new DOMXPath($this->dom);

            // Extract <p> tags (question text)
            // $paragraphs = [];
            $questionText = trim($this->dom->saveHTML($xpath->query('//p')->item(0)));
            // foreach ($xpath->query('//p') as $p) {
            //     $paragraphs[] = trim($dom->saveHTML($p));
            // }

            // Extract <ul> and <ol> blocks (answers/options)
            $lists = [];
            foreach ($xpath->query('//ul | //ol') as $listNode) {
                $tag = strtolower($listNode->nodeName); // "ul" or "ol"
                $items = [];
                foreach ($xpath->query('./li', $listNode) as $li) {
                    $items[] = trim($li->textContent);
                }
                $lists[] = [
                    'type'  => $tag,
                    'items' => $items
                ];
            }

            return [
                'question' => $questionText, // array of <p>…</p>
                'lists'      => $lists       // array of <ul>/<ol>…</ul>/<ol>
            ];
        }

        /*
        public function extract_question_parts_for_docx_old($html)
        {
            $this->dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
            $xpath = new DOMXPath($this->dom);

            $parts = [];

            foreach ($xpath->query('//body/*') as $node) {
                if ($node->nodeName === 'p') {
                    $text = '';
                    foreach ($node->childNodes as $child) {
                        if ($child->nodeName === 'img') {
                            $parts[] = [
                                'type'   => 'image',
                                'method' => 'addImage',
                                'path'   => $child->getAttribute('src'),
                                'options' => [
                                    'width'  =>  200,
                                    'height' =>  160,
                                    'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
                                ]
                            ];
                        } else {
                            $text .= $this->dom->saveHTML($child);
                        }
                    }
                    $text = trim(strip_tags($text, '<b><i><u><sup><sub>'));
                    if ($text !== '') {
                        $parts[] = [
                            'type'    => 'paragraph',
                            'method'  => 'addText',
                            'content' => $text
                        ];
                    }
                } elseif ($node->nodeName === 'ul' || $node->nodeName === 'ol') {
                    foreach ($node->getElementsByTagName('li') as $li) {
                        $content = trim($li->textContent);

                        if ($content) {
                            $parts[] = [
                                'type'    => 'list',
                                'method'  => 'addListItem',
                                'content' => $content,
                                'options' => [
                                    'listType' => $node->nodeName === 'ol'
                                        ? \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER
                                        : \PhpOffice\PhpWord\Style\ListItem::TYPE_BULLET_FILLED
                                ]
                            ];
                        }
                    }
                } elseif ($node->nodeName === 'img') {
                    $parts[] = [
                        'type'   => 'image',
                        'method' => 'addImage',
                        'path'   => $node->getAttribute('src'),
                        'options' => [
                            'width'  => $node->getAttribute('width') ?: 300,
                            'height' => $node->getAttribute('height') ?: null,
                            'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
                        ]
                    ];
                }
            }
            return $parts;
        }
        */

        public function extract_question_parts_for_docx($html)
        {
            // if($this->)
            /**
             * a,
             * blockquete
             * strikethrough
             * hr
             * del
             * 
             */
            // Prevent libxml warnings on malformed HTML
            // libxml_use_internal_errors(true);

            $this->dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
            $xpath = new DOMXPath($this->dom);

            $parts = [];
            $linebreak_count = 0; #not actual line breaks but to make sure
            // when adding new para stimulate a line break
            //$xpath->query('//body/*')
            $parent_style = [];
            foreach ($xpath->query('//body/node()') as $node) {

                // error_log(' main node name '.$node->nodeName);
                // error_log(' main node value '.$node->nodeValue);

                if (
                    $node->nodeName === 'span'

                    || $node->nodeName === 'strong'
                    || $node->nodeName === 'b'  # New  

                    || $node->nodeName === 'em' # New
                    || $node->nodeName === 'i' # New

                    || $node->nodeName === 's' # New
                    || $node->nodeName === 'strike' # New
                    || $node->nodeName === 'del' #New: These 6 are added afterwards

                    || $is_p_or_div = ($node->nodeName === 'div' || $node->nodeName === 'p')
                ) {

                    if ($is_p_or_div) {
                        $linebreak_count++;
                        if ($linebreak_count > 1) {
                            // add line break
                            $parts[] = [
                                'type' => 'linebreak',
                                'method' => 'addTextBreak',
                            ];
                        }
                    }
                    $parent_style =  [];

                    $this->add_element_style($node, $parent_style);

                    /*
                        Removed code
                        $text = '';
                    */

                    foreach ($node->childNodes as $child) {
                        if ($child->nodeName === 'img') {
                            // If we have buffered text, push it first so order is preserved
                            /*
                            Removed code
                            $clean = strip_tags($text, '<b><i><u><sup><sub>');
                            if ($clean !== '') {
                                $parts[] = [
                                    'type'    => 'paragraph',
                                    'method'  => 'addText',
                                    'content' => $clean
                                ];
                                $text = '';
                            }
                            */

                            $width = 200;
                            $height = 160;
                            $img_src = $child->getAttribute('src');
                            $this->get_image_src($img_src, $width, $height);
                            /*
                            $local_path = str_replace($this->upload_dir['baseurl'], $this->upload_dir['basedir'], $img_src);
                            if (file_exists($local_path)) {
                                if (strtolower(pathinfo($local_path, PATHINFO_EXTENSION)) === 'webp') {
                                    $converted_path = $this->convertWebpToLocal($local_path);
                                    error_log('Converted path is here ' . var_export($converted_path, true));
                                    if ($converted_path) {
                                        // error_log('Converted path '.$converted_path);
                                        $img_src =  str_replace($this->upload_dir['basedir'], $this->upload_dir['baseurl'], $converted_path);
                                    }
                                }

                                $image_info = getimagesize($local_path);
                                if ($image_info) {
                                    $width = $image_info[0];
                                    $height = $image_info[1];
                                }
                            }
                            */

                            // Now add the image part
                            $parts[] = [
                                'type'   => 'image',
                                'method' => 'addImage',
                                'path'   => $img_src,
                                'options' => [
                                    'width'     => $width,
                                    'height'    => $height,
                                    'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
                                ]
                            ];
                        } else if ($child->nodeName === 'a') {

                            $this->handle_anchor_node($child, $parent_style, $parts);
                        } else {

                            $fragments = $this->extractTextWithStyle($child, $parent_style);

                            $parts[] = [
                                'method' => 'addTextRun', // <--- notice "Run" here
                                'fragments' => isset($fragments['content']) ? [$fragments] : $fragments,
                            ];
                        }
                    }
                }
                // Handle <ul> and <ol> lists
                elseif ($node->nodeName === 'ul' || $node->nodeName === 'ol') {
                    foreach ($node->getElementsByTagName('li') as $li) {
                        // $liText = '';
                        $textFragments = [];

                        foreach ($li->childNodes as $child) {
                            if ($child->nodeName === 'img') {
                                $width = 200;
                                $height = 160;
                                $img_src = $child->getAttribute('src');
                                $this->get_image_src($img_src, $width, $height);
                                /*
                                $local_path = str_replace($this->upload_dir['baseurl'], $this->upload_dir['basedir'], $img_src);
                                if (file_exists($local_path)) {

                                    if (strtolower(pathinfo($local_path, PATHINFO_EXTENSION)) === 'webp') {
                                        $converted_path = $this->convertWebpToLocal($local_path);
                                        error_log('Converted path is here ' . var_export($converted_path, true));

                                                if ($converted_path) {
                                        // error_log('Converted path '.$converted_path);
                                        $img_src =  str_replace($this->upload_dir['basedir'], $this->upload_dir['baseurl'], $converted_path);
                                    }
                                    }
                                    error_log('Final local_path ' . var_export($local_path, true));

                                    $image_info = getimagesize($local_path);
                                    if ($image_info) {
                                        $width = $image_info[0];
                                        $height = $image_info[1];
                                    }
                                }
                                */
                                $parts[] = [
                                    'type'   => 'image',
                                    'method' => 'addImage',
                                    'path'   => $img_src,
                                    'options' => [
                                        'width'  =>  $width,
                                        'height' =>  $height,
                                        'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
                                    ]
                                ];
                            } else {

                                $fragments = $this->extractTextWithStyle($child, null, 'fontStyle');
                                // $textFragments = array_merge($textFragments,  $fragments); 
                                if (isset($fragments['content'])) {
                                    $textFragments[] = $fragments;
                                } else {
                                    $textFragments = array_merge($textFragments, $fragments);
                                }
                                // error_log('Fragments '.var_export($fragments, true));
                                // $liText .= $this->dom->saveHTML($child);
                                /*
    if(isset($fragments['text'])){
        $fragments = [$fragments];
    }
foreach ($fragments as $frag) {
    $textFragments[] = [
        'type'    => 'text',
        // 'method'  => 'addListItem',
        'content' => $frag['text'],
        'fontStyle' => [
             'bold' => $frag['bold'],
            'italic' => $frag['italic'],
            'underline' => $frag['underline'],
            'strikethrough' => $frag['strike'],
            'superscript' => $frag['superscript'],
            'subscript' => $frag['subscript'],
            'bgColor' => $frag['bgColor'],
            'color' => $frag['color'],
            'size' => $frag['size'],
        ],
        // 'options' => [
        //      'listType' => $node->nodeName === 'ol'
        //                                 ? 'numbering'
        //                                 : 'bullet_p'
        // ]
    ];
}
*/
                            }
                        }
                        // trim()
                        // error_log('LiText before '.var_export($liText, true));
                        // $this->extractTextWithStyle($child);
                        /* $liText = strip_tags($liText, '<b><i><u><sup><sub>');

                        // error_log('LiText after '.var_export($liText, true));

                        if ($liText !== '') {
                            $parts[] = [
                                'type'    => 'list',
                                'method'  => 'addListItem',
                                'content' => $liText,
                                'options' => [
                                    'listType' => $node->nodeName === 'ol'
                                        ? 'numbering'
                                        : 'bullet_p'
                                ]
                            ];
                        }
                        */

                        if (!empty($textFragments)) {
                            $parts[] = [
                                'type' => 'list',
                                'method' => 'addListItemRun', // <--- notice "Run" here
                                'fragments' => $textFragments,
                                'options' => [
                                    'listType' => $node->nodeName === 'ol' ? 'numbering' : 'bullet_p'
                                ]
                            ];
                        }
                    }
                }
                // Handle <img> as standalone node
                elseif ($node->nodeName === 'img') {
                    $width = 200;
                    $height = 160;
                    $img_src = $node->getAttribute('src');
                    $this->get_image_src($img_src, $width, $height);
                    
                    $parts[] = [
                        'type'   => 'image',
                        'method' => 'addImage',
                        'path'   => $img_src,
                        'options' => [
                            'width'  => $width,
                            'height' => $height,
                            'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
                        ]
                    ];
                }
                // 🟢 <blockquote> — Quoted text (with style)
                elseif ($node->nodeName === 'blockquote') {
                    $text = strip_tags($this->dom->saveHTML($node), '<b><i><u><sup><sub><a><s><strike><del>');
                    if (trim($text) !== '') {
                        $parts[] = [
                            'type'    => 'blockquote',
                            'method'  => 'addBlockQuote',
                            'content' => $text,
                            'options' => [
                                'styleName' => 'Quote',
                                'spaceAfter' => 200,
                                'indentation' => ['left' => 720],
                                'italic' => true,
                                'color' => '555555'
                            ]
                        ];
                    }
                }

                // 🟢 <hr> — Horizontal rule
                elseif ($node->nodeName === 'hr') {
                    $parts[] = [
                        'type'   => 'separator',
                        'method' => 'addLine',
                        'options' => [
                            'weight' => 1,
                            'width'  => 400,
                            'height' => 0, // ensures the line stays flat
                            'color'  => '000000',
                            'position' => 2400, // roughly centers the line (in twips)
                            'alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER
                        ]
                    ];
                }
                /*
                //  <del>, <s>, <strike> — Strikethrough text (with style)
                elseif (in_array($node->nodeName, ['del', 's', 'strike'])) {
                    $text = trim(strip_tags($this->dom->saveHTML($node)));
                    if ($text !== '') {
                        $parts[] = [
                            'type'    => 'paragraph',
                            'method'  => 'addStrikethrough',
                            'content' => $text,
                            'options' => [
                                'strikethrough' => true,   //  proper strikethrough style
                                'color' => '#3a3a3a',       // subtle gray to differentiate deletions
                                'italic' => true,          // optional — gives “revision” feel
                            ]
                        ];
                    }
                } 
                */ elseif ($node->nodeName === 'a') {
                    $parent_style = [];
                    $this->handle_anchor_node($node, $parent_style, $parts);
                }
                // Handle stray text directly under <body>
                elseif ($node->nodeType === XML_TEXT_NODE || $node->nodeName === '#text') {
                    /*
                    $r_text_fragments = [[
        // 'type' => 'paragraph',
        // 'method' => 'addText',
        'content' => $frag['text'],
        'options' => [
            'bold' => $frag['bold'],
            'italic' => $frag['italic'],
            'underline' => $frag['underline'],
            'strikethrough' => $frag['strike'],
            'superscript' => $frag['superscript'],
            'subscript' => $frag['subscript'],
            'color' => $frag['color'],
            'bgColor' => $frag['bgColor'],
            'size' => $frag['size']
    ]
                    ]];
                    */

                    $parts[] = [
                        'method' => 'addTextRun',
                        'fragments' => [
                            $this->text_node($node, [])
                        ],
                    ];
                }

                /*
                // ✅ Handle <span> or inline styled fragments outside <p>
                elseif ($node->nodeName === 'span') {
                    $style = $node->getAttribute('style');
                    $color = null;
                    if (preg_match('/color\s*:\s*([^;]+)/i', $style, $m)) {
                        $color = trim($m[1]);
                    }

                    $text = trim($this->dom->saveHTML($node));
                    $text = strip_tags($text, '<b><i><u><sup><sub><s><strike><del>');
                    if ($text !== '') {
                        $parts[] = [
                            'type'    => 'paragraph',
                            'method'  => 'addText',
                            'content' => $text,
                            'options' => [
                                'color' => $color ?? '000000'
                            ]
                        ];
                    }
                    // continue;
                }
                */ elseif ($node->nodeName == 'math') {
                    return [[
                        'type'    => 'paragraph',
                        'method'  => 'addText',
                        'content' => '[latex] ' . $this->convertMathML($html) . ' [/latex]'
                    ]];
                }
                // elseif($node->nodeName == 'strong'){

                // }

            }

            /*
            Was present
            if (count($parts) == 1 && $parts[0]['method'] == 'addListItem') {
                $parts[0]['method'] = 'addText';
                $parts[0]['type'] = 'paragraph';
            }
            */
            // libxml_clear_errors();
            return $parts;
        }


        public function convertWebpToLocal(string $input, ?string $output = null): string
        {
            /*
    if (!file_exists($input)) {
        return false;
        // throw new Exception("Input file does not exist: $input");
    }

    // Validate it's actually a WebP
    $mime = mime_content_type($input);
    if ($mime !== 'image/webp') {
        return false;
        // throw new Exception("File is not a valid WebP image: $input ($mime)");
    }*/

            // Output path
            if ($output === null) {
                $output = preg_replace('/\.webp$/i', '.png', $input);
            }

            // Cache: skip if already converted
            if (file_exists($output) && filesize($output) > 0) {
                return $output;
            }

            // Try Imagick first (best quality + memory handling)
            if (class_exists('Imagick')) {
                try {
                    $imagick = new Imagick();
                    $imagick->readImage($input);
                    $imagick->setImageFormat('png');

                    // Preserve transparency
                    $imagick->setImageBackgroundColor(new ImagickPixel('transparent'));

                    $imagick->writeImage($output);
                    $imagick->clear();
                    $imagick->destroy();

                    if (file_exists($output)) {
                        return $output;
                    }
                } catch (Throwable $e) {
                    // fallback silently
                }
            }

            // Fallback to GD
            if (function_exists('imagecreatefromwebp')) {
                $image = @imagecreatefromwebp($input);
                if (!$image) {
                    return false;
                    // throw new Exception("GD failed to read WebP image");
                }

                // Preserve transparency
                imagepalettetotruecolor($image);
                imagealphablending($image, false);
                imagesavealpha($image, true);

                if (!imagepng($image, $output)) {
                    @imagedestroy($image);
                    return false;
                    // throw new Exception("Failed to save PNG image");
                }


                @imagedestroy($image);
                return $output;
            }
            return false;
            // throw new Exception("No supported image library found (Imagick or GD with WebP)");
        }

        /**
         * To convert .webp to .png
         * @param mixed $img_src
         * @param mixed $width
         * @param mixed $height
         * @return bool
         */
        public function get_image_src(&$img_src, &$width, &$height){
            if (strtolower(pathinfo($img_src, PATHINFO_EXTENSION)) === 'webp') {
                if(!str_starts_with($img_src, $this->upload_dir['baseurl'])){
                    // A remote image

                    if(!empty($this->remote_conv_images[$img_src])){
                        $img_src = $this->remote_conv_images[$img_src]['img_src'];
                        // $width = $this->remote_conv_images[$img_src]['width'];
                        // $height = $this->remote_conv_images[$img_src]['height'];
                        return true;
                    }else{
                        $data = @file_get_contents($img_src);
                        if ($data === false) {
                            return false;
                            // throw new Exception("Failed to download remote image: $input");
                        }

                        $local_path =  sys_get_temp_dir(). '/webp_' . md5($img_src) . '.webp';
                        if(!file_put_contents($local_path, $data)){
                            return false;
                            // $width = $this->remote_conv_images[$img_src]['width'];
                            // $image_info = getimagesize($img_src);
                            // if ($image_info) {
                            //     $width = $image_info[0];
                            //     $height = $image_info[1];
                            // }
                            // $img_src = $local_path;
                            // $this->remote_conv_images[$img_src] = [
                            //     'img_src' => $img_src
                            // ];
                            // return true;
                            // $height = $this->remote_conv_images[$img_src]['height'];
                        }
                    }
                }else{
                    // It's a local image
                        $local_path = str_replace($this->upload_dir['baseurl'], $this->upload_dir['basedir'], $img_src);
                }
                    if (file_exists($local_path)) {
                            $local_path = $this->convertWebpToLocal($local_path);

                            if ($local_path) {
                                $this->remote_conv_images[$img_src] = [
                                'img_src' => $local_path
                            ];
                                $img_src =  $local_path;
                                return true;
                            }
                        }

                        // $image_info = getimagesize($local_path);
                        // if ($image_info) {
                        //     $width = $image_info[0];
                        //     $height = $image_info[1];
                        // }
            }
            return false;
        }
        public function add_element_style($node, &$style)
        {
            switch ($node->nodeName) {
                case 'b':
                case 'strong':
                    $style['bold'] = true;
                    break;
                case 'i':
                case 'em':
                    $style['italic'] = true;
                    break;
                case 'u':
                    $style['underline'] = 'single';
                    break;
                case 's':
                case 'strike':
                case 'del':
                    $style['strikethrough'] = true;
                    break;
                case 'sup':
                    $style['superscript'] = true;
                    break;
                case 'sub':
                    $style['subscript'] = true;
                    break;
                case 'span':
                    $this->addStyle($node, $style);
                    break;
                    // case 'a':
                    //     $href = $node->getAttribute('href');
                    //     break;
            }
        }

        public function add_text_fragments() {}
        private function addStyle($node, &$style)
        {
            if ($node->hasAttribute('style')) {
                $styles = $node->getAttribute('style');
                if (preg_match('/color\s*:\s*([^;]+)/i', $styles, $m)) {
                    $style['color'] = trim($m[1]);
                }
                if (preg_match('/font-size\s*:\s*([^;]+)/i', $styles, $m)) {
                    $style['size'] = trim($m[1]);
                    if (str_ends_with($style['size'], 'px')) {
                        $style['size'] = round(((int) trim(substr($style['size'], 0, -2))) * 0.75, 2);
                    } else if (str_ends_with($style['size'], 'pt')) {
                        $style['size'] = (int) trim(substr($style['size'], 0, -2));
                    }
                }
                if (preg_match('/background-color\s*:\s*([^;]+)/i', $styles, $m)) {
                    $style['bgColor'] = trim($m[1]);
                }
            }
        }

        public function handle_anchor_node($node, $parent_style, &$parts)
        {

            $href = $node->getAttribute('href');

            if (empty($parent_style['color'])) {
                $parent_style['color'] = '0000FF';
            }
            if (empty($parent_style['underline'])) {
                $parent_style['underline'] = 'single';
            }
            $fragments = $this->extractTextWithStyle($node, $parent_style);
            /*                
                            if(isset($fragments['text'])){
        $fragments = [$fragments];
    }

                            foreach ($fragments as $frag) {
                                $a_link_fragments[] = [
                                'link' => $href,
                                // 'method' => 'addLinkRun',
                                'content' => $frag['text'],
                'options' => [
                    'bold' => $frag['bold'],
                    'italic' => $frag['italic'],
                    'underline' => $frag['underline'] ?? 'single',
                    'strikethrough' => $frag['strike'],
                    'superscript' => $frag['superscript'],
                    'subscript' => $frag['subscript'],
                    'color' => $frag['color'] ?? '0000FF',
                    'bgColor' => $frag['bgColor'],
                    'size' => $frag['size']
            ]
                                ];
                            }
                            */
            $parts[] = [
                'link' => $href,
                // 'type' => 'text',
                'method' => 'addLinkRun', // <--- notice "Run" here
                'fragments' => isset($fragments['content']) ? [$fragments] : $fragments,

            ];
        }
        private function extractTextWithStyle($node, $parentStyle = null, $key = 'options')
        {
            if ($parentStyle === null) {
                $parentStyle = [
                    /*
            I commented out as we don't need it
            'bold' => false,
            'italic' => false,
            'underline' => false,
            'strike' => false,
            'superscript' => false,
            'subscript' => false,
            'color' => null,
            'size' => null
            */];
            }

            // Initialize current node style
            $style = $parentStyle;

            // Detect tag-based formatting
            if ($node->nodeType === XML_TEXT_NODE) {
                // if (trim($text) === '') return [];
                return $this->text_node($node, $parentStyle);
            }

            $this->add_element_style($node, $style);

            $results = [];

            foreach ($node->childNodes as $child) {
                if ($child->nodeType === XML_TEXT_NODE) {
                    // $results[] = array_merge(['content' => $child->nodeValue], $style);
                    $results[] = [
                        'content' => $child->nodeValue,
                        $key => $style
                    ];
                } else {
                    $childResults = $this->extractTextWithStyle($child, $style, $key);
                    $results = array_merge($results, $childResults);
                }
            }

            return $results;
        }

        public function text_node($node, $parentStyle)
        {
            return [
                'content' => $node->nodeValue,
                'options' => $parentStyle
            ];
            /*
                return [
                    'text' => $node->nodeValue,
                    'bold' => $parentStyle['bold'],
                    'italic' => $parentStyle['italic'],
                    'underline' => $parentStyle['underline'],
                    'strike' => $parentStyle['strike'],
                    'superscript' => $parentStyle['superscript'],
                    'subscript' => $parentStyle['subscript'],
                    'color' => $parentStyle['color'],
                    'size' => $parentStyle['size']
                ];
                */
        }

        public function add_text_tags($node, $text, $parts)
        {
            $text = strip_tags($text, '<b><i><u><sup><sub>');
            if ($text !== '') {
                $parts[] = [
                    'type'    => 'paragraph',
                    'method'  => 'addText',
                    'content' => $text
                ];
            }
        }


        public function normalizeHtml($html)
        {

            preg_match('/^\s*/', $html, $leading);
            preg_match('/\s*$/', $html, $trailing);
            // Remove excessive <br> tags
            $html = trim($html);
            if (
                str_starts_with($html, '<ul') ||
                ($starts_with_ol = str_starts_with($html, '<ol'))
            ) {

                // $character_len = strlen($html);
                $index = strpos($html, '>');

                if (substr($html,  $index + 1, 3) != '<li') {
                    $html = substr($html, 0, $index + 1) . '<li>' . substr($html, $index + 1);
                }

                $should_end_with = isset($starts_with_ol) && $starts_with_ol ? '</ol>' : '</ul>';

                if (!str_ends_with($html, $should_end_with)) {

                    $html .= $should_end_with;
                }

                $html = preg_replace(
                    '/<li[^>]*>\s*<\/li>\s*<\/ol>$/i',
                    $should_end_with,
                    $html
                );
            }
            // return $html;
            $html = ($leading[0] ?? '') . $html . ($trailing[0] ?? '');
            return $html;
        }
        /*
        public function add_question($question, $listItem, $section, $extra = '')
        {
            $parts = $this->extract_question_parts_for_docx($question);
            error_log(print_r($parts, true));
            $is_first = true;

            foreach ($parts as $part) {
                switch ($part['method']) {
                    case 'addText':
                        $is_first
                            ? $listItem->addText($part['content'])
                            : $section->addText($part['content']);

                        $is_first = false;
                        break;
                    case 'addImage':
                        $is_first
                            ?   $listItem->addImage($part['path'], $part['options'])
                            :   $section->addImage($part['path'], $part['options']);

                        $is_first = false;
                        break;
                    case 'addListItem':
                        $section->addListItem($part['content'], 0, null, $part['options']['listType']);
                        break;
                }
            }

            if ($extra)
                $section->addText($extra);
        }
        */


        public function add_question($question, $listItem, $section, $extra = '', $add_in_start = '', $for_first_image = '')
        {
			$question = $this->maybe_strip_shortcodes($question);
            $parts = $this->extract_question_parts_for_docx($question);
            // error_log('Parts are '.var_export($parts, true));

            $is_first = true;
            $lastContainer = null;

            foreach ($parts as $part) {
                switch ($part['method']) {
                    case 'addText':
                        if ($is_first) {

                            $lastContainer = $listItem->addTextRun();
                            $this->add_new_lines($section, $listItem, $lastContainer, $add_in_start . $part['content'], $part['options'] ?? []);
                            // if($for_first_image == 'new_line'){
                            //     $lastContainer->addTextBreak();
                            // }
                            // $lastContainer->addText($add_in_start . $part['content'], [],  ['preserveLineBreaks' => true]);
                        } else {

                            if (!$lastContainer) {
                                $lastContainer = $section->addTextRun();
                            }
                            $lastContainer->addTextBreak();

                            $this->add_new_lines($section, $listItem, $lastContainer, $part['content'], $part['options'] ?? []);
                        }
                        $is_first = false;
                        break;
                    case 'addTextRun':
                        // error_log('Here inside text run '.var_export($part, true ));
                        if ($is_first) {
                            $lastContainer = $listItem->addTextRun();
                            // $lastContainer->addText();
                            $this->add_new_lines($section, $listItem, $lastContainer, $add_in_start . $part['fragments'][0]['content'], $part['fragments'][0]['options'] ?? []);
                            unset($part['fragments'][0]);
                        } else if (!$lastContainer) {
                            $lastContainer = $section->addTextRun();
                        }

                        foreach ($part['fragments'] as $frag) {
                            $this->add_new_lines($section, $listItem, $lastContainer, $frag['content'], $frag['options'] ?? []);
                        }

                        $is_first = false;
                        break;
                    case 'addImage':
                        try {
                            if ($is_first) {
                                $lastContainer = $listItem->addTextRun();
                                if ($add_in_start) {
                                    $lastContainer->addText($add_in_start);
                                }
                                $lastContainer->addImage($part['path'], $part['options']);
                            } else {
                                if (!$lastContainer) {
                                    $lastContainer = $section->addTextRun();
                                }
                                $lastContainer->addImage($part['path'], $part['options']);
                            }
                        } catch (\Exception $e) {
                            // PHPWord (via library or PHP itself) might fail to fetch remote images or parse them.
                            // We catch it here to prevent a Fatal error.
                            if (!$lastContainer) {
                                $lastContainer = $is_first ? $listItem->addTextRun() : $section->addTextRun();
                            }
                            $lastContainer->addText('[Image Error: ' . basename($part['path']) . ']');
                        }
                        $is_first = false;
                        break;

                    case 'addListItem':
                        // $this->add_new_lines($lastContainer, $add_in_start . $part['content']);

                        //    $listItem = new ListItem(
                        //         trim($part['content']),
                        //         0, // depth level
                        //         null, // font style
                        //         $part['options']['listType'] // bullet or number
                        //     );
                        //     $section->addElement($listItem);
                        $section->addListItem(trim($part['content']), 0, $part['fontStyle'] ?? null, $part['options']['listType']);
                        $lastContainer = null; // reset
                        break;

                    case 'addListItemRun':
                        $listItemRun = $section->addListItemRun(0, null, $part['options']['listType']);

                        // Add each fragment with its own style
                        //  error_log('Fragments are here '.var_export($part['fragments'], true));

                        foreach ($part['fragments'] as $frag) {
                            $listItemRun->addText($frag['content'], $frag['fontStyle'] ?? []);
                        }

                        $lastContainer = null; // reset
                        break;
                    // 🟢 Blockquote
                    case 'addBlockQuote':
                        // case 'addTextBlock':
                        $quoteRun = $section->addTextRun($part['options']);
                        $quoteRun->addText($part['content'], $part['options']);
                        $lastContainer = null;
                        $is_first = false;
                        break;

                    // 🟢 Separator (<hr>)
                    case 'addLine':
                        // if (!$lastContainer) {
                        $lastContainer = $section->addTextRun(['alignment' => \PhpOffice\PhpWord\SimpleType\Jc::CENTER]);
                        // }
                        $lastContainer->addLine($part['options']);
                        $lastContainer = null;
                        $is_first = false;
                        break;

                    // 🟢 Strikethrough (<del>, <s>, <strike>)
                    case 'addStrikethrough':
                        if (!$lastContainer) {
                            $lastContainer = $section->addTextRun();
                        }
                        $lastContainer->addText(
                            $part['content'],
                            [
                                'strikethrough' => true,
                                'color' => $part['options']['color'] ?? '888888',
                                'italic' => $part['options']['italic'] ?? true
                            ]
                        );
                        $is_first = false;
                        break;

                    // 🟢 Hyperlinks (<a>)
                    case 'addLink':
                        if ($is_first) {
                            $lastContainer = $listItem->addTextRun();
                            $lastContainer->addLink(
                                $part['options']['link'],
                                $add_in_start . $part['content'],
                                [
                                    'color' => $part['options']['color'] ?? '0000FF',
                                    'underline' => $part['options']['underline'] ?? 'single'
                                ]
                            );
                        } else {
                            if (!$lastContainer) {
                                $lastContainer = $section->addTextRun();
                            }
                            $lastContainer->addTextBreak();
                            $lastContainer->addLink(
                                $part['options']['link'],
                                $part['content'],
                                [
                                    'color' => $part['options']['color'] ?? '0000FF',
                                    'underline' => $part['options']['underline'] ?? 'single'
                                ]
                            );
                        }
                        $is_first = false;
                        break;

                    case 'addLinkRun':

                        if ($is_first) {
                            $lastContainer = $listItem->addTextRun();
                        } else if (!$lastContainer) {
                            $lastContainer = $section->addTextRun();
                        }

                        foreach ($part['fragments'] as $frag) {
                            $lastContainer->addLink(
                                $part['link'],
                                $frag['content'],
                                $frag['options']
                            );
                            // $this->add_new_lines($section, $listItem, $lastContainer, $frag['content'], $frag['options'] ?? []);
                        }

                        /*
                        if ($is_first) {
                            $lastContainer = $listItem->addTextRun();
                            $lastContainer->addLink(
                                $part['options']['link'],
                                $add_in_start . $part['content'],
                                [
                                    'color' => $part['options']['color'] ?? '0000FF',
                                    'underline' => $part['options']['underline'] ?? 'single'
                                ]
                            );
                        } else {
                            if (!$lastContainer) {
                                $lastContainer = $section->addTextRun();
                            }
                            $lastContainer->addTextBreak();
                            $lastContainer->addLink(
                                $part['options']['link'],
                                $part['content'],
                                [
                                    'color' => $part['options']['color'] ?? '0000FF',
                                    'underline' => $part['options']['underline'] ?? 'single'
                                ]
                            );
                        }
                        */
                        $is_first = false;
                        break;
                    case 'addTextBreak':
                        if ($lastContainer) {
                            // Not actual line breaks but stimulation of them
                            // $lastContainer->addText('                                                                                                                                                                                                                                                                                                                                                                     ');
                            $lastContainer->addTextBreak();
                        } else {
                            $lastContainer = $section->addTextRun();
                            $lastContainer->addTextBreak();
                            // ('                                                                                                                                                                                                                                                                                                                                                                     ');
                        }
                        break;
                }
            }

            if ($extra && $lastContainer) {
                $lastContainer->addText(" " . $extra); // appended inline
            }
        }

        public function add_new_lines($section, $listItem, $lastContainer, $content, $options = [])
        {

            // error_log('add_new_lines '.var_export($content, true));
            $lines = preg_split("/\r\n|\n|\r/", $content);
            // error_log('add_new_lines '.var_export($lines, true));

            foreach ($lines as $i => $line) {
                if ($i > 0) {
                    // $lastContainer->addText('\n');

                    // $lastContainer->addText('<w:br/>');
                    // $lastContainer->addTextBreak();
                    // \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(false);
                    $lastContainer->addTextBreak();
                    // $lastContainer->addTextBreak(); // preserves blank lines too
                    // $lastContainer->addText('                                                                                                                                                                                                                                                  ', null, ['lineBreak' => 'after'] ); // preserves blank lines too

                    // $lastContainer->addText('<w:br/>');
                    // \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);

                    //  $lastContainer =   $listItem->addTextRun();
                    //  $lastContainer->addText($line, $options);
                    // $lastContainer->addTextBreak(2); // simulate spacing

                    if ($line == '') {
                        continue;
                    }
                }
                // else{
                $lastContainer->addText($line, $options);

                // }
                // error_log(var_export($line, true));
            }
            // }else{
            //     $lastContainer->addText($line);
            // }

        }

        public function remove_orphan_closing_p_tags(string $html): string
        {
            // Split into tags and text, keep tags in the result array
            $parts = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
            $openP = 0;
            $out = '';

            foreach ($parts as $part) {
                if ($part === '') continue;

                // Opening <p ...>
                if (preg_match('#^<\s*p\b[^>]*>$#i', $part)) {
                    $openP++;
                    $out .= $part;
                    continue;
                }

                // Closing </p>
                if (preg_match('#^<\s*/\s*p\s*>$#i', $part)) {
                    if ($openP > 0) {
                        // matched — keep it and decrement counter
                        $openP--;
                        $out .= $part;
                    } else {
                        // stray closing tag — skip it.
                        // optionally trim trailing whitespace left in $out
                        $out = rtrim($out);
                    }
                    continue;
                }

                // Any other tag or plain text — keep as-is
                $out .= $part;
            }

            return $out;
        }

        public function fix_image_path($question)
        {
            //preg_replace('/<\/p>\s*<p/', '',
            $question =  preg_replace(
                '/<\/p>\s*<p\s+class="docx-image-para">/i',
                '',
                preg_replace(
                    '/<br\s*\/?>/i',
                    "
",
                    str_replace(
                        [
                            'src="' . $this->upload_dir['baseurl'],
                            "src='" . $this->upload_dir['baseurl']
                        ],
                        [
                            'src="' . $this->upload_dir['basedir'],
                            "src='" . $this->upload_dir['basedir']
                        ],
                        $question
                    )
                )
            );
            return $question;
        }

        
        public function load_category_map(){
            global $wpdb;
            $terms = $wpdb->get_results($wpdb->prepare("SELECT
            t.term_id,
            t.name,
            tt.parent
        FROM {$wpdb->terms} t
        INNER JOIN {$wpdb->term_taxonomy} tt
            ON tt.term_id = t.term_id
        WHERE tt.taxonomy = %s",
        'multi_question_category'
    )
);
            foreach ($terms as $term) {
                $this->category_hierarchical_map[$term->term_id] = [
                    'name'   => $term->name,
                    'parent' => (int) $term->parent,
                ];
            }
        }
        
        public function get_category_str($category_ids){

            
            $category_ids = explode(',', $category_ids);
            $len = count($category_ids);
            
            $category_str = '';
            for ($i=0; $i < $len; $i++) { 
                // 19 
                $hierarchy = [];
                $term_id = trim($category_ids[$i]);

                while (isset($this->category_hierarchical_map[$term_id])) {
                    $hierarchy[] = $this->category_hierarchical_map[$term_id]['name'];
                    $term_id = $this->category_hierarchical_map[$term_id]['parent'];
                }
                $category_str .= implode(' > ', array_reverse($hierarchy)) . ' | ';
            }
            return substr($category_str, 0, -3);
        }
        
    }
}
