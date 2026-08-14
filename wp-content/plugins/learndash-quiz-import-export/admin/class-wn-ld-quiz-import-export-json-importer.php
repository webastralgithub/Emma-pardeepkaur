<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.ValidVariableName,WordPress.NamingConventions.ValidFunctionName,WordPress.NamingConventions.ValidHookName,PSR2.Classes.PropertyDeclaration.Underscore
class WN_LD_Quiz_Import_Export_Json_Importer {

	private $_content = null;
	private $_error   = false;

	public $import_post_id = 0;

	public function setImportFileUpload( $file ) {
		if ( ! is_uploaded_file( $file ) ) {
			$this->setError( __( 'File was not uploaded', 'learndash' ) );
			return false;
		}

		$this->_content = file_get_contents( $file );
		//return $this->checkCode();
	}

	public function setImportString( $str ) {
		$this->_content = $str;
		//return $this->checkCode();
	}

	private function setError( $str ) {
		$this->_error = $str;
	}

	public function getError() {
		return $this->_error;
	}

	private function checkCode() {
		return true;
	}

	public function getContent() {
		return $this->_content;
	}

	public function getImportData() {

		if ( null === $this->_content ) {
			$this->setError( __( 'File cannot be processed', 'learndash' ) );
			return false;
		}
		$data = $this->_content;
		return json_decode( $data );
	}

/**
	 * Validate the JSON structure for LearnDash quiz import
	 */
	public function validate_import_json( $json_string ) {
	    $result = array( 'valid' => false, 'error' => '' );
	    
	    // Check if it's valid JSON
	    $data = json_decode( $json_string, true );
	    if ( json_last_error() !== JSON_ERROR_NONE ) {
	        $result['error'] = sprintf( __( 'Invalid JSON format: %s', 'wn-ld-quiz-import-export' ), json_last_error_msg() );
	        return $result;
	    }

	    // Check if data is an array
	    if ( ! is_array( $data ) ) {
	        $result['error'] = __( 'Import data must be an array.', 'wn-ld-quiz-import-export' );
	        return $result;
	    }

	    // Check for required top-level keys
	    $required_keys = array( 'master', 'question' );
	    foreach ( $required_keys as $key ) {
	        if ( ! isset( $data[ $key ] ) ) {
	            $result['error'] = sprintf( __( 'Missing required field: %s', 'wn-ld-quiz-import-export' ), $key );
	            return $result;
	        }
	    }

	    // Check for LearnDash export format version info (optional but good to validate)
	    if ( isset( $data['version'] ) && isset( $data['exportVersion'] ) ) {
	        // This looks like a LearnDash export format
	        if ( ! is_numeric( $data['exportVersion'] ) ) {
	            $result['error'] = __( 'Invalid export version format.', 'wn-ld-quiz-import-export' );
	            return $result;
	        }
	    }

	    // Validate master quiz data
	    if ( ! is_array( $data['master'] ) || empty( $data['master'] ) ) {
	        $result['error'] = __( 'Master quiz data is missing or invalid.', 'wn-ld-quiz-import-export' );
	        return $result;
	    }

	    // Validate each quiz in master
	    foreach ( $data['master'] as $quiz_index => $quiz_data ) {
	        if ( ! is_array( $quiz_data ) ) {
	            $result['error'] = __( 'Quiz data is not an array.', 'wn-ld-quiz-import-export' );
	            return $result;
	        }

	        // Check required quiz fields (LearnDash format uses underscore prefixed fields)
	        $required_quiz_fields = array( '_name', '_id' );
	        foreach ( $required_quiz_fields as $field ) {
	            if ( ! isset( $quiz_data[ $field ] ) ) {
	                $result['error'] = sprintf( __( 'Missing required quiz field: %s', 'wn-ld-quiz-import-export' ), $field );
	                return $result;
	            }
	        }

	        // Validate quiz name
	        if ( empty( trim( $quiz_data['_name'] ) ) ) {
	            $result['error'] = __( 'Quiz name cannot be empty', 'wn-ld-quiz-import-export' );
	            return $result;
	        }

	        // Validate quiz ID
	        if ( ! is_numeric( $quiz_data['_id'] ) ) {
	            $result['error'] = __( 'Quiz ID must be numeric', 'wn-ld-quiz-import-export' );
	            return $result;
	        }

	        // Optional: Validate other important quiz fields
	        $optional_quiz_fields = array( '_timeLimit', '_statisticsOn', '_quizModus' );
	        foreach ( $optional_quiz_fields as $field ) {
	            if ( isset( $quiz_data[ $field ] ) ) {
	                // Validate specific field types if needed
	                if ( $field === '_timeLimit' && ! is_numeric( $quiz_data[ $field ] ) ) {
	                    $result['error'] = __( 'Quiz time limit must be numeric', 'wn-ld-quiz-import-export' );
	                    return $result;
	                }
	            }
	        }
	    }

	    // Validate question data
	    if ( ! is_array( $data['question'] ) ) {
	        $result['error'] = __( 'Question data is missing or invalid.', 'wn-ld-quiz-import-export' );
	        return $result;
	    }

	    // Validate each question set
	    foreach ( $data['question'] as $quiz_id => $question_set ) {
	        if ( ! is_array( $question_set ) ) {
	            $result['error'] = sprintf( __( 'Question set for quiz ID %s is not an array.', 'wn-ld-quiz-import-export' ), $quiz_id );
	            return $result;
	        }

	        if ( empty( $question_set ) ) {
	            $result['error'] = sprintf( __( 'No questions found for quiz ID %s', 'wn-ld-quiz-import-export' ), $quiz_id );
	            return $result;
	        }

	        foreach ( $question_set as $question_index => $question_data ) {
	            if ( ! is_array( $question_data ) ) {
	                $result['error'] = sprintf( __( 'Question data for quiz %s is not an array.', 'wn-ld-quiz-import-export' ), $quiz_id );
	                return $result;
	            }

	            // Check required question fields (LearnDash format uses underscore prefixed fields)
	            $required_question_fields = array( '_title', '_question', '_answerType' );
	            foreach ( $required_question_fields as $field ) {
	                if ( ! isset( $question_data[ $field ] ) ) {
	                    $result['error'] = sprintf( __( 'Missing required question field: %s for quiz %s', 'wn-ld-quiz-import-export' ), $field, $quiz_id );
	                    return $result;
	                }
	            }

	            // Validate question title and content
	            if ( empty( trim( $question_data['_title'] ) ) ) {
	                $result['error'] = sprintf( __( 'Question title cannot be empty for quiz %s', 'wn-ld-quiz-import-export' ), $quiz_id );
	                return $result;
	            }

	            if ( empty( trim( $question_data['_question'] ) ) ) {
	                $result['error'] = sprintf( __( 'Question content cannot be empty for quiz %s', 'wn-ld-quiz-import-export' ), $quiz_id );
	                return $result;
	            }

	            // Validate answer type
	            $valid_answer_types = array( 'single', 'multiple', 'free_answer', 'sort_answer', 'matrix_sort_answer', 'cloze_answer', 'assessment_answer', 'essay' );
	            if ( ! in_array( $question_data['_answerType'], $valid_answer_types ) ) {
	                $result['error'] = sprintf( __( 'Invalid answer type \'%s\' for quiz %s', 'wn-ld-quiz-import-export' ), $question_data['_answerType'], $quiz_id );
	                return $result;
	            }

	            // Validate answer data if present
	            if ( isset( $question_data['_answerData'] ) ) {
	                if ( ! is_array( $question_data['_answerData'] ) ) {
	                    $result['error'] = sprintf( __( 'Answer data must be an array for quiz %s', 'wn-ld-quiz-import-export' ), $quiz_id );
	                    return $result;
	                }

	                // For certain question types, answers are required
	                if ( in_array( $question_data['_answerType'], array( 'single', 'multiple' ) ) && empty( $question_data['_answerData'] ) ) {
	                    $result['error'] = sprintf( __( 'Answer data cannot be empty for %s question type for quiz %s', 'wn-ld-quiz-import-export' ), $question_data['_answerType'], $quiz_id );
	                    return $result;
	                }
	            }

	            // Validate points if present
	            if ( isset( $question_data['_points'] ) && ! is_numeric( $question_data['_points'] ) ) {
	                $result['error'] = sprintf( __( 'Question points must be numeric for quiz %s', 'wn-ld-quiz-import-export' ), $quiz_id );
	                return $result;
	            }
	        }
	    }

	    // Validate post data if present (optional)
	    if ( isset( $data['post'] ) && ! is_array( $data['post'] ) ) {
	        $result['error'] = __( 'Post data must be an array.', 'wn-ld-quiz-import-export' );
	        return $result;
	    }

	    // Validate post_meta data if present (optional)
	    if ( isset( $data['post_meta'] ) && ! is_array( $data['post_meta'] ) ) {
	        $result['error'] = __( 'Post meta data must be an array.', 'wn-ld-quiz-import-export' );
	        return $result;
	    }

	    // Validate forms data if present (optional)
	    if ( isset( $data['forms'] ) && ! is_array( $data['forms'] ) ) {
	        $result['error'] = __( 'Forms data must be an array.', 'wn-ld-quiz-import-export' );
	        return $result;
	    }

	    $result['valid'] = true;
	    return $result;
	}

	// Enhanced saveImport method with better error handling
	public function saveImport( $content ) {
	    try {
	        if ( empty( $content ) ) {
	            throw new Exception( __( 'Import content is empty.', 'wn-ld-quiz-import-export' ) );
	        }

	        $b = $content;
	        $check = $this->saveUnserialize( $b, $o );

	        if ( $check === false || empty( $o ) ) {
	            throw new Exception( __( 'Failed to process import data. Invalid format or corrupted data.', 'wn-ld-quiz-import-export' ) );
	        }

	        return $this->importData( $check, $ids, '4' );

	    } catch ( Exception $e ) {
	        error_log( sprintf( __( 'Quiz Import Error: %s', 'wn-ld-quiz-import-export' ), $e->getMessage() ) );
	        return false;
	    }
	}

	// Enhanced saveUnserialize method with better error handling
	private function saveUnserialize( $str, &$into ) {
	    try {
	        $import = json_decode( $str, true );
	        
	        if ( json_last_error() !== JSON_ERROR_NONE ) {
	            error_log( sprintf( __( 'JSON Decode Error: %s', 'wn-ld-quiz-import-export' ), json_last_error_msg() ) );
	            return false;
	        }

	        $import = learndash_array_sanitize_keys_and_values( $import );
	        
	        if ( ! is_array( $import ) || empty( $import ) ) {
	            error_log( __( 'Import data is not a valid array or is empty.', 'wn-ld-quiz-import-export' ) );
	            return false;
	        }

	        // Process master quiz data
	        if ( isset( $import['master'] ) && ! empty( $import['master'] ) ) {
	            foreach ( $import['master'] as $q_idx => $quiz_array ) {
	                if ( is_array( $quiz_array ) ) {
	                    try {
	                        $quiz_pro = new WpProQuiz_Model_Quiz();
	                        $quiz_pro->set_array_to_object( $quiz_array );
	                        $import['master'][ $q_idx ] = $quiz_pro;
	                    } catch ( Exception $e ) {
	                        error_log( sprintf( __( 'Error processing quiz: %s', 'wn-ld-quiz-import-export' ), $e->getMessage() ) );
	                        return false;
	                    }
	                }
	            }
	        }

	        // Process question data
	        if ( isset( $import['question'] ) && ! empty( $import['question'] ) ) {
	            foreach ( $import['question'] as $quiz_id => $question_set ) {
	                if ( ! empty( $question_set ) ) {
	                    foreach ( $question_set as $question_id => $question_array ) {
	                        if ( is_array( $question_array ) ) {
	                            try {
	                                $question_pro = new WpProQuiz_Model_Question();
	                                $question_pro->set_array_to_object( $question_array );
	                                $import['question'][ $quiz_id ][ $question_id ] = $question_pro;
	                            } catch ( Exception $e ) {
	                                error_log( sprintf( __( 'Error processing question %s for quiz %s: %s', 'wn-ld-quiz-import-export' ), $question_id, $quiz_id, $e->getMessage() ) );
	                                return false;
	                            }
	                        }
	                    }
	                }
	            }
	        }

	        // Process forms data
	        if ( isset( $import['forms'] ) && ! empty( $import['forms'] ) ) {
	            foreach ( $import['forms'] as $quiz_id => $form_set ) {
	                if ( ! empty( $form_set ) ) {
	                    foreach ( $form_set as $form_id => $form_array ) {
	                        if ( is_array( $form_array ) ) {
	                            try {
	                                $form_pro = new WpProQuiz_Model_Form();
	                                $form_pro->set_array_to_object( $form_array );
	                                $import['forms'][ $quiz_id ][ $form_id ] = $form_pro;
	                            } catch ( Exception $e ) {
	                                error_log( sprintf( __( 'Error processing form %s for quiz %s: %s', 'wn-ld-quiz-import-export' ), $form_id, $quiz_id, $e->getMessage() ) );
	                                return false;
	                            }
	                        }
	                    }
	                }
	            }
	        }

	        $into = $import;
	        return $into;

	    } catch ( Exception $e ) {
	        error_log( sprintf( __( 'Unserialize Error: %s', 'wn-ld-quiz-import-export' ), $e->getMessage() ) );
	        return false;
	    }
	}

	// Enhanced importData method with better error handling
	private function importData( $o, $ids = false, $version = '1' ) {
	    global $wpdb;

	    try {
	        if ( empty( $o ) || ! is_array( $o ) ) {
	            throw new Exception( __( 'Import data is empty or invalid.', 'wn-ld-quiz-import-export' ) );
	        }

	        if ( ! isset( $o['master'] ) || ! is_array( $o['master'] ) ) {
	            throw new Exception( __( 'Master quiz data is missing or invalid.', 'wn-ld-quiz-import-export' ) );
	        }

	        $quizMapper     = new WpProQuiz_Model_QuizMapper();
	        $questionMapper = new WpProQuiz_Model_QuestionMapper();
	        $formMapper     = new WpProQuiz_Model_FormMapper();

	        foreach ( $o['master'] as $master ) {
	            if ( get_class( $master ) !== 'WpProQuiz_Model_Quiz' ) {
	                error_log( sprintf( __( 'Invalid master quiz object type: %s', 'wn-ld-quiz-import-export' ), get_class( $master ) ) );
	                continue;
	            }

	            $oldId = $master->getId();

	            $master->setId( 0 );
	            $master->setPostId( 0 );

	            // Version-specific processing
	            if ( 3 == $version ) {
	                if ( $master->isQuestionOnSinglePage() ) {
	                    $master->setQuizModus( WpProQuiz_Model_Quiz::QUIZ_MODUS_SINGLE );
	                } elseif ( $master->isCheckAnswer() ) {
	                    $master->setQuizModus( WpProQuiz_Model_Quiz::QUIZ_MODUS_CHECK );
	                } elseif ( $master->isBackButton() ) {
	                    $master->setQuizModus( WpProQuiz_Model_Quiz::QUIZ_MODUS_BACK_BUTTON );
	                } else {
	                    $master->setQuizModus( WpProQuiz_Model_Quiz::QUIZ_MODUS_NORMAL );
	                }
	            }

	            // Save quiz
	            $quiz_save_result = $quizMapper->save( $master );
	            if ( ! $quiz_save_result ) {
	                throw new Exception( sprintf( __( 'Failed to save quiz: %s', 'wn-ld-quiz-import-export' ), $master->getName() ) );
	            }

	            $user_id = get_current_user_id();
	            if ( empty( $user_id ) ) {
	                throw new Exception( __( 'No valid user found for quiz creation.', 'wn-ld-quiz-import-export' ) );
	            }

	            $quiz_insert_data = array(
	                'post_type'   => learndash_get_post_type_slug( 'quiz' ),
	                'post_title'  => $master->getName(),
	                'post_status' => 'publish',
	                'post_author' => $user_id,
	            );

	            // Process post data if available
	            if ( ( isset( $o['post'][ $oldId ] ) ) && ( ! empty( $o['post'][ $oldId ] ) ) ) {
	                $post_import_keys = array( 'post_title', 'post_content' );
	                $post_import_keys = apply_filters( 'learndash_quiz_import_post_keys', $post_import_keys );
	                
	                if ( ! empty( $post_import_keys ) ) {
	                    foreach ( $post_import_keys as $import_key ) {
	                        if ( isset( $o['post'][ $oldId ][ $import_key ] ) ) {
	                            $quiz_insert_data[ $import_key ] = $o['post'][ $oldId ][ $import_key ];
	                        }
	                    }
	                }
	            }

	            $quiz_insert_data = apply_filters( 'learndash_quiz_import_post_data', $quiz_insert_data, 'json' );
	            $quiz_post_id = wp_insert_post( $quiz_insert_data );

	            if ( is_wp_error( $quiz_post_id ) ) {
	                throw new Exception( sprintf( __( 'Failed to create quiz post: %s', 'wn-ld-quiz-import-export' ), $quiz_post_id->get_error_message() ) );
	            }

	            if ( empty( $quiz_post_id ) ) {
	                throw new Exception( sprintf( __( 'Failed to create quiz post for: %s', 'wn-ld-quiz-import-export' ), $master->getName() ) );
	            }

	            $this->import_post_id = $quiz_post_id;

	            // Process post meta
	            $post_meta_import_keys = array( '_' . get_post_type( $quiz_post_id ), '_viewProfileStatistics', '_timeLimitCookie' );
	            $post_meta_import_keys = apply_filters( 'learndash_quiz_import_post_meta_keys', $post_meta_import_keys );
	            
				if ( ! empty( $post_meta_import_keys ) ) {
				    if ( ( isset( $o['post_meta'][ $oldId ] ) ) && ( ! empty( $o['post_meta'][ $oldId ] ) ) ) {
				        foreach ( $o['post_meta'][ $oldId ] as $_key => $_key_data ) {
				            if ( ( ! empty( $_key ) ) && ( ! empty( $_key_data ) ) && ( in_array( $_key, $post_meta_import_keys, true ) ) ) {
				                foreach ( $_key_data as $_data_set ) {
				                    if ( ( defined( 'LEARNDASH_QUIZ_EXPORT_LEGACY' ) ) && ( true === LEARNDASH_QUIZ_EXPORT_LEGACY ) ) {
				                        $_data_set = maybe_unserialize( $_data_set );
				                    }
				                    update_post_meta( $quiz_post_id, $_key, $_data_set );
				                }
				            }
				        }
				    }
				}

				// Import Quiz Categories and Quiz Tags from post_meta
				if ( ( isset( $o['post_meta'][ $oldId ] ) ) && ( ! empty( $o['post_meta'][ $oldId ] ) ) ) {
				    // Import Quiz Categories
				    if ( isset( $o['post_meta'][ $oldId ]['quiz_category'] ) && ! empty( $o['post_meta'][ $oldId ]['quiz_category'] ) ) {
				        $quiz_category = $o['post_meta'][ $oldId ]['quiz_category'];
				        // Handle if it's an array (WordPress post_meta format)
				        if ( is_array( $quiz_category ) ) {
				            $quiz_category = $quiz_category[0];
				        }
				        if ( ! empty( $quiz_category ) ) {
				            WN_LD_Quiz_Import_Export_Helper::ld_quiz_import_export_category_import( $quiz_category, $quiz_post_id, 'ld_quiz_category' );
				        }
				    }
				    
				    // Import Quiz Tags
				    if ( isset( $o['post_meta'][ $oldId ]['quiz_tags'] ) && ! empty( $o['post_meta'][ $oldId ]['quiz_tags'] ) ) {
				        $quiz_tags = $o['post_meta'][ $oldId ]['quiz_tags'];
				        // Handle if it's an array (WordPress post_meta format)
				        if ( is_array( $quiz_tags ) ) {
				            $quiz_tags = $quiz_tags[0];
				        }
				        if ( ! empty( $quiz_tags ) ) {
				            WN_LD_Quiz_Import_Export_Helper::ld_quiz_import_export_category_import( $quiz_tags, $quiz_post_id, 'ld_quiz_tag' );
				        }
				    }
				}

				learndash_update_setting( $quiz_post_id, 'quiz_pro', $master->getId() );

	            $master->setPostId( $quiz_post_id );

	            if ( $master->isStatisticsOn() ) {
	                learndash_update_setting( $quiz_post_id, 'statisticsOn', '1' );
	            } else {
	                learndash_update_setting( $quiz_post_id, 'statisticsOn', '0' );
	            }

	            // Process forms
	            if ( ( isset( $o['forms'] ) ) && ( isset( $o['forms'][ $oldId ] ) ) && ( is_array( $o['forms'][ $oldId ] ) ) && ( ! empty( $o['forms'][ $oldId ] ) ) ) {
	                foreach ( $o['forms'][ $oldId ] as $form ) {
	                    if ( get_class( $form ) !== 'WpProQuiz_Model_Form' ) {
	                        error_log( sprintf( __( 'Invalid form object type: %s', 'wn-ld-quiz-import-export' ), get_class( $form ) ) );
	                        continue;
	                    }
	                    $form->setFormId( 0 );
	                    $form->setQuizId( $master->getId() );
	                }

	                $form_update_result = $formMapper->update( $o['forms'][ $oldId ] );
	                if ( ! $form_update_result ) {
	                    error_log( sprintf( __( 'Failed to update forms for quiz: %s', 'wn-ld-quiz-import-export' ), $master->getName() ) );
	                }
	            }

	            // Process questions
	            if ( ! isset( $o['question'][ $oldId ] ) || ! is_array( $o['question'][ $oldId ] ) ) {
	                error_log( sprintf( __( 'No questions found for quiz: %s', 'wn-ld-quiz-import-export' ), $master->getName() ) );
	                continue;
	            }

	            $question_idx = 0;
	            $quiz_questions = array();
	            
	            foreach ( $o['question'][ $oldId ] as $question ) {
	                if ( get_class( $question ) !== 'WpProQuiz_Model_Question' ) {
	                    error_log( sprintf( __( 'Invalid question object type: %s', 'wn-ld-quiz-import-export' ), get_class( $question ) ) );
	                    continue;
	                }

	                $question->setQuizId( $master->getId() );
	                $question->setId( 0 );

	                // Process category
	                $pro_category_id = $question->getCategoryId();
	                $pro_category_name = $question->getCategoryName();
	                
	                if ( ! empty( $pro_category_name ) ) {
	                    try {
	                        $categoryMapper = new WpProQuiz_Model_CategoryMapper();
	                        $category = $categoryMapper->fetchByName( $pro_category_name );
	                        $categoryId = $category->getCategoryId();
	                        
	                        if ( ( ! empty( $categoryId ) ) && ( absint( $pro_category_id ) !== absint( $categoryId ) ) ) {
	                            $question->setCategoryId( $category->getCategoryId() );
	                            $question->setCategoryName( $category->getCategoryName() );
	                        } else {
	                            $category->setCategoryName( $question->getCategoryName() );
	                            $category = $categoryMapper->save( $category );
	                            $question->setCategoryId( $category->getCategoryId() );
	                            $question->setCategoryName( $category->getCategoryName() );
	                        }
	                    } catch ( Exception $e ) {
	                        error_log( sprintf( __( 'Error processing category: %s', 'wn-ld-quiz-import-export' ), $e->getMessage() ) );
	                    }
	                }

	                $question_idx++;
	                $question->setSort( $question_idx );
	                $question = $questionMapper->save( $question );

	                if ( ! $question ) {
	                    error_log( __( 'Failed to save question', 'wn-ld-quiz-import-export' ) );
	                    continue;
	                }

	                $question_post_array = array(
	                    'post_type'    => learndash_get_post_type_slug( 'question' ),
	                    'post_title'   => $question->getTitle(),
	                    'post_content' => $question->getQuestion(),
	                    'post_status'  => 'publish',
	                    'post_author'  => $user_id,
	                    'menu_order'   => $question_idx,
	                );
	                
	                $question_post_array = wp_slash( $question_post_array );
	                $question_post_id = wp_insert_post( $question_post_array );
	                
	                if ( is_wp_error( $question_post_id ) ) {
	                    error_log( sprintf( __( 'Failed to create question post: %s', 'wn-ld-quiz-import-export' ), $question_post_id->get_error_message() ) );
	                    continue;
	                }

	                if ( ! empty( $question_post_id ) ) {
	                    update_post_meta( $question_post_id, 'points', (float)( $question->getPoints() ) );
	                    update_post_meta( $question_post_id, 'question_type', $question->getAnswerType() );
	                    update_post_meta( $question_post_id, 'question_pro_id', absint( $question->getId() ) );

	                    learndash_update_setting( $question_post_id, 'quiz', $quiz_post_id );
	                    add_post_meta( $question_post_id, 'ld_quiz_id', $quiz_post_id );

	                    $quiz_questions[ $question_post_id ] = absint( $question->getId() );
	                }
	            }

	            if ( ! empty( $quiz_questions ) ) {
	                update_post_meta( $quiz_post_id, 'ld_quiz_questions', $quiz_questions );
	            }
	        }

	        return true;

	    } catch ( Exception $e ) {
	        error_log( sprintf( __( 'Import Data Error: %s', 'wn-ld-quiz-import-export' ), $e->getMessage() ) );
	        return false;
	    }
	}

}