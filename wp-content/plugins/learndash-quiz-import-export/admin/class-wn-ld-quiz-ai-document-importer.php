<?php
defined('ABSPATH') || exit;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory as PhpWordIOFactory;

/**
 * AI document pre-processor. It only creates files accepted by existing importers.
 */
class WN_LD_Quiz_AI_Document_Importer {
	const OPTION = 'ld_qie_ai_document_settings';
	const NONCE = 'ld-qie-ai-document';
	const MAX_BYTES = 10485760;
	const MAX_PAGES = 50;
	const MAX_QUESTIONS = 200;
	const RETENTION = DAY_IN_SECONDS;

	public static function get_public_settings() {
		$settings = get_option(self::OPTION, array());
		$provider = self::allowed_provider($settings['provider'] ?? 'openai');
		$openai_key = self::decrypt($settings['openai_api_key'] ?? ($settings['api_key'] ?? ''));
		$gemini_key = self::decrypt($settings['gemini_api_key'] ?? '');
		return array(
			'provider' => $provider,
			'has_keys' => array(
				'openai' => !empty($settings['openai_api_key']) || !empty($settings['api_key']),
				'gemini' => !empty($settings['gemini_api_key']),
			),
			'key_previews' => array(
				'openai' => self::key_preview($openai_key),
				'gemini' => self::key_preview($gemini_key),
			),
			'models' => array(
				'openai' => self::allowed_model('openai', $settings['openai_model'] ?? $settings['model'] ?? ''),
				'gemini' => self::allowed_model('gemini', $settings['gemini_model'] ?? ''),
			),
			'advanced_active' => class_exists('Learndash_Advanced_Quiz'),
		);
	}

	public function save_settings() {
		$this->authorize();
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('Only administrators can change the AI provider settings.', 'wn-ld-quiz-import-export')), 403);
		}

		$current = get_option(self::OPTION, array());
		$provider = self::allowed_provider(isset($_POST['provider']) ? sanitize_key(wp_unslash($_POST['provider'])) : 'openai');
		$model = self::allowed_model($provider, isset($_POST['model']) ? sanitize_text_field(wp_unslash($_POST['model'])) : '');
		$key = isset($_POST['api_key']) ? trim(sanitize_text_field(wp_unslash($_POST['api_key']))) : '';
		$key_name = $provider . '_api_key';

		if (!empty($_POST['delete_key'])) {
			unset($current[$key_name]);
			if ($provider === 'openai') unset($current['api_key']);
		} elseif ($key !== '') {
			if (strlen($key) < 20 || ($provider === 'openai' && strpos($key, 'sk-') !== 0)) {
				wp_send_json_error(array('message' => sprintf(__('Enter a valid %s API key.', 'wn-ld-quiz-import-export'), self::provider_label($provider))), 400);
			}
			$current[$key_name] = $this->encrypt($key);
		}
		$current['provider'] = $provider;
		$current[$provider . '_model'] = $model;
		update_option(self::OPTION, $current, false);
		wp_send_json_success(array('message' => sprintf(__('%s settings saved.', 'wn-ld-quiz-import-export'), self::provider_label($provider)), 'has_key' => !empty($current[$key_name])));
	}

	public function reveal_api_key() {
		$this->authorize();
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('Only administrators can reveal saved API keys.', 'wn-ld-quiz-import-export')), 403);
		}

		$provider = self::allowed_provider(isset($_POST['provider']) ? sanitize_key(wp_unslash($_POST['provider'])) : 'openai');
		$settings = get_option(self::OPTION, array());
		$stored_key = $settings[$provider . '_api_key'] ?? ($provider === 'openai' ? ($settings['api_key'] ?? '') : '');
		$api_key = self::decrypt($stored_key);
		if ($api_key === '') {
			wp_send_json_error(array('message' => sprintf(__('No %s API key is saved.', 'wn-ld-quiz-import-export'), self::provider_label($provider))), 404);
		}

		wp_send_json_success(array('api_key' => $api_key));
	}

	public function analyze_document() {
		$this->authorize();
		$settings = get_option(self::OPTION, array());
		$provider = self::allowed_provider($settings['provider'] ?? 'openai');
		if (empty($_POST['consent'])) wp_send_json_error(array('message' => sprintf(__('Consent is required before sending a document to %s.', 'wn-ld-quiz-import-export'), self::provider_label($provider))), 400);
		if (empty($_FILES['document']) || !is_array($_FILES['document'])) {
			wp_send_json_error(array('message' => __('Select a document to analyze.', 'wn-ld-quiz-import-export')), 400);
		}

		$file = $_FILES['document']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$validated = $this->validate_upload($file);
		if (is_wp_error($validated)) {
			wp_send_json_error(array('message' => $validated->get_error_message()), 400);
		}
		$stored_key = $settings[$provider . '_api_key'] ?? ($provider === 'openai' ? ($settings['api_key'] ?? '') : '');
		$api_key = self::decrypt($stored_key);
		if (!$api_key) {
			wp_send_json_error(array('message' => sprintf(__('Save a %s API key before analyzing a document.', 'wn-ld-quiz-import-export'), self::provider_label($provider))), 400);
		}

		$contents = file_get_contents($file['tmp_name']);
		$mime = $validated['mime'];
		$filename = sanitize_file_name($file['name']);
		$source_text = $mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ? $this->docx_text($contents) : ($mime === 'text/plain' ? $contents : '');
		if (in_array($validated['ext'], array('csv', 'xls', 'xlsx'), true)) {
			$contents = $this->spreadsheet_text($file['tmp_name']);
			if (is_wp_error($contents)) wp_send_json_error(array('message' => $contents->get_error_message()), 400);
			$mime = 'text/plain';
			$filename .= '.txt';
			$source_text = $contents;
		}
		$title = isset($_POST['quiz_title']) ? sanitize_text_field(wp_unslash($_POST['quiz_title'])) : '';
		$points = isset($_POST['default_points']) ? max(0, (float) $_POST['default_points']) : 1;
		$numbered_question_count = $this->numbered_question_count($contents, $mime);

		$content_item = in_array($mime, array('image/jpeg', 'image/png'), true)
			? array('type' => 'input_image', 'image_url' => 'data:' . $mime . ';base64,' . base64_encode($contents), 'detail' => 'high')
			: array('type' => 'input_file', 'filename' => $filename, 'file_data' => 'data:' . $mime . ';base64,' . base64_encode($contents));

		$prompt = sprintf("Extract every top-level quiz question from this document. Numbered question headings define the question boundaries. Keep supplementary material such as examples, alternative wording, and an Alternative Audio Script inside its parent question; do not return it as another question.\nPreferred quiz title: %s\nDefault points: %s\nMaximum questions: %d", $title ?: 'derive from the document', $points, self::MAX_QUESTIONS);
		if ($numbered_question_count) $prompt .= sprintf("\nThe source has exactly %d sequentially numbered top-level questions. Return exactly %d questions.", $numbered_question_count, $numbered_question_count);
		$payload = array(
			'model' => self::allowed_model('openai', $settings['openai_model'] ?? $settings['model'] ?? ''),
			'store' => false,
			'reasoning' => array('effort' => 'low'),
			'safety_identifier' => hash('sha256', 'ldqie:' . get_current_user_id() . ':' . home_url()),
			'instructions' => $this->instructions(),
			'input' => array(array(
				'role' => 'user',
				'content' => array(
					array('type' => 'input_text', 'text' => $prompt),
					$content_item,
				),
			)),
			'text' => array('format' => array(
				'type' => 'json_schema',
				'name' => 'ldqie_quiz_document',
				'strict' => true,
				'schema' => $this->schema(),
			)),
		);

		if ($provider === 'gemini') {
			$result = $this->call_gemini($api_key, self::allowed_model('gemini', $settings['gemini_model'] ?? ''), $prompt, $contents, $mime);
			if (is_wp_error($result)) wp_send_json_error(array('message' => $result->get_error_message()), 502);
			$body = $result['body']; $output_text = $result['text'];
		} else {
		$response = wp_remote_post('https://api.openai.com/v1/responses', array(
			'timeout' => 180,
			'headers' => array('Authorization' => 'Bearer ' . $api_key, 'Content-Type' => 'application/json'),
			'body' => wp_json_encode($payload),
			'data_format' => 'body',
		));
		if (is_wp_error($response)) {
			wp_send_json_error(array('message' => sprintf(__('OpenAI connection failed: %s', 'wn-ld-quiz-import-export'), $response->get_error_message())), 502);
		}
		$body = json_decode(wp_remote_retrieve_body($response), true);
		$code = wp_remote_retrieve_response_code($response);
		if ($code < 200 || $code >= 300) {
			$message = $body['error']['message'] ?? __('OpenAI rejected the request.', 'wn-ld-quiz-import-export');
			wp_send_json_error(array('message' => sanitize_text_field($message)), $code ?: 502);
		}
		$output_text = $this->response_text($body);
		}
		$data = json_decode($output_text, true);
		if (!is_array($data)) {
			wp_send_json_error(array('message' => sprintf(__('%s returned an unreadable structured response.', 'wn-ld-quiz-import-export'), self::provider_label($provider))), 502);
		}
		if ($numbered_question_count && !empty($data['questions']) && is_array($data['questions'])) {
			$data['questions'] = array_slice($data['questions'], 0, $numbered_question_count);
		}
		$data = $this->enrich_advanced_questions_from_source($data, $source_text);
		$data = $this->sanitize_quiz($data);
		$errors = $this->validate_quiz($data);
		if (count($data['questions']) > self::MAX_QUESTIONS) {
			wp_send_json_error(array('message' => __('The document contains more than 200 questions.', 'wn-ld-quiz-import-export')), 400);
		}

		$token = wp_generate_uuid4();
		set_transient('ld_qie_ai_' . get_current_user_id() . '_' . $token, array('created' => time(), 'source' => $filename), self::RETENTION);
		wp_send_json_success(array(
			'token' => $token,
			'quiz' => $data,
			'warnings' => $errors,
			'usage' => $body['usage'] ?? array(),
		));
	}

	public function generate_template() {
		$this->authorize();
		$format = isset($_POST['format']) ? sanitize_key(wp_unslash($_POST['format'])) : '';
		if (!in_array($format, array('xlsx', 'xls'), true)) {
			wp_send_json_error(array('message' => __('Unsupported output format.', 'wn-ld-quiz-import-export')), 400);
		}
		$raw = isset($_POST['quiz']) ? wp_unslash($_POST['quiz']) : '';
		$data = json_decode($raw, true);
		if (!is_array($data)) {
			wp_send_json_error(array('message' => __('Review data is invalid.', 'wn-ld-quiz-import-export')), 400);
		}
		$data = $this->sanitize_quiz($data);
		$errors = $this->validate_quiz($data);
		if ($errors) {
			wp_send_json_error(array('message' => __('Correct the validation errors before generating a template.', 'wn-ld-quiz-import-export'), 'errors' => $errors), 422);
		}
		$data['course'] = $this->resolve_course_reference($data['course']);
		$data['lesson_or_topic'] = $this->resolve_lesson_topic_reference($data['lesson_or_topic']);
		$data['certificate'] = $this->resolve_certificate_reference($data['certificate']);

		$dir = $this->storage_dir();
		if (is_wp_error($dir)) {
			wp_send_json_error(array('message' => $dir->get_error_message()), 500);
		}
		$basename = 'ai-quiz-' . get_current_user_id() . '-' . wp_generate_password(12, false, false);
		try {
			$path = $this->spreadsheet_template($data, $dir, $basename, $format);
		} catch (Throwable $e) {
			wp_send_json_error(array('message' => sprintf(__('Template generation failed: %s', 'wn-ld-quiz-import-export'), $e->getMessage())), 500);
		}
		$download_nonce = wp_create_nonce('ld-qie-ai-download-' . basename($path));
		$url = add_query_arg(array(
			'action' => 'ld_qie_ai_download_template',
			'file' => basename($path),
			'nonce' => $download_nonce,
		), admin_url('admin-ajax.php'));
		wp_send_json_success(array(
			'message' => __('Template generated. Download it, then use the matching existing import option.', 'wn-ld-quiz-import-export'),
			'url' => esc_url_raw($url),
			'filename' => basename($path),
			'importUrl' => admin_url('admin.php?page=wn-ld-quiz-import-export&tab=import_quiz'),
		));
	}

	public function import_now() {
		$this->authorize();
		$data = json_decode(isset($_POST['quiz']) ? wp_unslash($_POST['quiz']) : '', true);
		if (!is_array($data)) wp_send_json_error(array('message' => __('Review data is invalid.', 'wn-ld-quiz-import-export')), 400);
		$data = $this->sanitize_quiz($data); $errors = $this->validate_quiz($data);
		if ($errors) wp_send_json_error(array('message' => __('Correct the validation errors before importing.', 'wn-ld-quiz-import-export'), 'errors' => $errors), 422);
		$data['course'] = $this->resolve_course_reference($data['course']);
		$data['lesson_or_topic'] = $this->resolve_lesson_topic_reference($data['lesson_or_topic']);
		$data['certificate'] = $this->resolve_certificate_reference($data['certificate']);
		$dir = $this->storage_dir();
		if (is_wp_error($dir)) wp_send_json_error(array('message' => $dir->get_error_message()), 500);
		$path = '';
		try {
			$path = $this->spreadsheet_template($data, $dir, 'ai-quiz-' . get_current_user_id() . '-' . wp_generate_password(12, false, false), 'xls');
			$importer = new WN_LD_Quiz_Import_Export_Importer();
			$result = $importer->import_generated_ai_file($path);
		} catch (Throwable $e) { $result = new WP_Error('import', $e->getMessage()); }
		if ($path && is_file($path)) wp_delete_file($path);
		if (is_wp_error($result)) wp_send_json_error(array('message' => $result->get_error_message()), 500);
		if (empty($result['imported'])) wp_send_json_error(array('message' => __('The existing importer could not import the generated quiz.', 'wn-ld-quiz-import-export')), 500);
		wp_send_json_success(array('message' => sprintf(__('%d quiz imported successfully. %d failed.', 'wn-ld-quiz-import-export'), $result['imported'], $result['failed']), 'quizzesUrl' => admin_url('edit.php?post_type=sfwd-quiz')));
	}

	public function download_template() {
		$file = isset($_GET['file']) ? sanitize_file_name(wp_unslash($_GET['file'])) : '';
		$nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';
		if (!$file || !wp_verify_nonce($nonce, 'ld-qie-ai-download-' . $file)) {
			wp_die(esc_html__('The download link is invalid or expired.', 'wn-ld-quiz-import-export'), 403);
		}
		$settings = WN_LD_Quiz_Import_Export_Helper::get_settings();
		$capability = !empty($settings['required_capability']) ? $settings['required_capability'] : 'manage_options';
		if (!current_user_can($capability) || strpos($file, 'ai-quiz-' . get_current_user_id() . '-') !== 0) {
			wp_die(esc_html__('You cannot download this template.', 'wn-ld-quiz-import-export'), 403);
		}
		$dir = $this->storage_dir();
		$path = is_wp_error($dir) ? '' : trailingslashit($dir) . $file;
		if (!$path || !is_file($path)) {
			wp_die(esc_html__('The temporary template has expired.', 'wn-ld-quiz-import-export'), 404);
		}
		$mime = wp_check_filetype($file)['type'] ?: 'application/octet-stream';
		nocache_headers();
		header('Content-Type: ' . $mime);
		header('Content-Disposition: attachment; filename="' . str_replace('"', '', $file) . '"');
		header('Content-Length: ' . filesize($path));
		readfile($path); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	private function authorize() {
		if (!check_ajax_referer(self::NONCE, 'nonce', false)) {
			wp_send_json_error(array('message' => __('Security check failed.', 'wn-ld-quiz-import-export')), 403);
		}
		$settings = WN_LD_Quiz_Import_Export_Helper::get_settings();
		$capability = !empty($settings['required_capability']) ? $settings['required_capability'] : 'manage_options';
		if (!current_user_can($capability)) {
			wp_send_json_error(array('message' => __('You cannot import quizzes.', 'wn-ld-quiz-import-export')), 403);
		}
	}

	private static function allowed_provider($provider) {
		return in_array($provider, array('openai', 'gemini'), true) ? $provider : 'openai';
	}

	private static function provider_label($provider) {
		return array('openai' => 'OpenAI', 'gemini' => 'Google Gemini')[$provider] ?? 'OpenAI';
	}

	private static function allowed_model($provider, $model) {
		$models = array(
			'openai' => array('gpt-5.6-luna', 'gpt-5.6-terra', 'gpt-5.6-sol'),
			'gemini' => array('gemini-3.5-flash-lite', 'gemini-3.6-flash', 'gemini-3.1-pro-preview'),
		);
		$defaults = array('openai' => 'gpt-5.6-luna', 'gemini' => 'gemini-3.6-flash');
		return in_array($model, $models[$provider], true) ? $model : $defaults[$provider];
	}

	private function call_gemini($key, $model, $prompt, $contents, $mime) {
		$document_part = ($mime === 'application/pdf' || strpos($mime, 'image/') === 0)
			? array('inlineData' => array('mimeType' => $mime, 'data' => base64_encode($contents)))
			: array('text' => "Document contents:\n" . ($mime === 'text/plain' ? $contents : $this->docx_text($contents)));
		$payload = array(
			'systemInstruction' => array('parts' => array(array('text' => $this->instructions()))),
			'contents' => array(array('role' => 'user', 'parts' => array(
				array('text' => $prompt),
				$document_part,
			))),
			'generationConfig' => array('responseMimeType' => 'application/json', 'responseJsonSchema' => $this->gemini_schema()),
		);
		$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
		$request = array('timeout' => 180, 'headers' => array('x-goog-api-key' => $key, 'Content-Type' => 'application/json'), 'body' => wp_json_encode($payload), 'data_format' => 'body');
		$response = wp_remote_post($url, $request);
		if (is_wp_error($response)) return new WP_Error('gemini', sprintf(__('Google Gemini connection failed: %s', 'wn-ld-quiz-import-export'), $response->get_error_message()));
		$body = json_decode(wp_remote_retrieve_body($response), true); $code = wp_remote_retrieve_response_code($response);

		// Gemini rejects schemas that exceed the structured-output complexity limit with
		// the unhelpful "Request contains an invalid argument" response. Retry in JSON
		// mode without the schema; the result is still validated locally before import.
		$error_message = $body['error']['message'] ?? '';
		if ($code === 400 && stripos($error_message, 'invalid argument') !== false) {
			unset($payload['generationConfig']['responseJsonSchema']);
			$payload['contents'][0]['parts'][0]['text'] .= "\nReturn only a valid JSON object using the exact structure described in the system instructions.";
			$request['body'] = wp_json_encode($payload);
			$response = wp_remote_post($url, $request);
			if (is_wp_error($response)) return new WP_Error('gemini', sprintf(__('Google Gemini connection failed: %s', 'wn-ld-quiz-import-export'), $response->get_error_message()));
			$body = json_decode(wp_remote_retrieve_body($response), true); $code = wp_remote_retrieve_response_code($response);
		}
		if ($code < 200 || $code >= 300) return new WP_Error('gemini', sanitize_text_field($body['error']['message'] ?? __('Google Gemini rejected the request.', 'wn-ld-quiz-import-export')));
		return array('body' => $body, 'text' => $body['candidates'][0]['content']['parts'][0]['text'] ?? '');
	}

	private function docx_text($contents) {
		$tmp = wp_tempnam('ldqie-docx');
		file_put_contents($tmp, $contents);
		$text = '';
		if (class_exists('ZipArchive')) {
			$zip = new ZipArchive();
			if ($zip->open($tmp) === true) { $xml = $zip->getFromName('word/document.xml'); $zip->close(); if ($xml) $text = html_entity_decode(wp_strip_all_tags(str_replace('</w:p>', "\n", $xml))); }
		}
		wp_delete_file($tmp);
		return $text;
	}

	private function spreadsheet_text($path) {
		try {
			$book = IOFactory::load($path);
			$lines = array();
			foreach ($book->getWorksheetIterator() as $sheet) {
				$lines[] = 'Worksheet: ' . sanitize_text_field($sheet->getTitle());
				foreach ($sheet->toArray('', false, false, false) as $row) {
					$cells = array_map(function($value) { return trim(preg_replace('/\s+/', ' ', wp_strip_all_tags((string) $value))); }, $row);
					if (count(array_filter($cells, 'strlen'))) $lines[] = implode("\t", $cells);
				}
			}
			$book->disconnectWorksheets();
			$text = trim(implode("\n", $lines));
			return $text !== '' ? $text : new WP_Error('empty_spreadsheet', __('The spreadsheet does not contain readable data.', 'wn-ld-quiz-import-export'));
		} catch (Throwable $e) {
			return new WP_Error('spreadsheet_read', sprintf(__('The spreadsheet could not be read: %s', 'wn-ld-quiz-import-export'), $e->getMessage()));
		}
	}

	private function numbered_question_count($contents, $mime) {
		if ($mime === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
			$text = $this->docx_text($contents);
		} elseif ($mime === 'text/plain') {
			$text = $contents;
		} else {
			return 0;
		}
		preg_match_all('/(?:^|\R)\s*(\d{1,3})\.\s+\S[^\r\n]*/', $text, $matches);
		$expected = 1;
		foreach (($matches[1] ?? array()) as $number) {
			if ((int) $number === $expected) $expected++;
		}
		$count = $expected - 1;
		return $count >= 2 ? min($count, self::MAX_QUESTIONS) : 0;
	}

	private function enrich_advanced_questions_from_source($data, $source_text) {
		if (empty($data['questions']) || trim((string) $source_text) === '') return $data;
		preg_match_all('/(?:^|\R)\s*(\d{1,3})\.\s*(.*?)(?=(?:\R)\s*\d{1,3}\.\s|\z)/s', (string) $source_text, $matches, PREG_SET_ORDER);
		$blocks = array();
		foreach ($matches as $match) $blocks[(int) $match[1] - 1] = trim($match[2]);

		foreach ($data['questions'] as $index => &$question) {
			if (!isset($blocks[$index])) continue;
			$type = $this->normalize_question_type($question);
			$lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $blocks[$index])), 'strlen'));
			if ($type === 'laq_jumble_dnd_sentence' && (empty($question['sub_question_text']) || empty($question['groups']))) {
				$word_bank = $sentences = $answers = array();
				$section = '';
				foreach ($lines as $line) {
					if (preg_match('/^word\s+bank\s*:?$/i', $line)) { $section = 'bank'; continue; }
					if (preg_match('/^(?:sentence|sentences|equations?)\s*:?$/i', $line)) { $section = 'sentence'; continue; }
					if (preg_match('/^correct\s+answers?\s*:?$/i', $line)) { $section = 'answers'; continue; }
					if ($section === 'bank') $word_bank[] = $line;
					elseif ($section === 'sentence') $sentences[] = $line;
					elseif ($section === 'answers') $answers[] = preg_replace('/^(?:blank\s*\d+\s*[:\-]\s*)/i', '', $line);
				}
				$sub_question_text = implode("\n", $sentences);
				$blank_index = 0;
				$sub_question_text = preg_replace_callback('/_{2,}|\[\s*blank\s*\]|\{\s*blank\s*\}/i', function() use (&$blank_index) { $blank_index++; return '[blank' . $blank_index . ']'; }, $sub_question_text);
				if ($blank_index && count($answers) >= $blank_index) {
					$question['options'] = $word_bank;
					$question['correct_answers'] = array_slice($answers, 0, $blank_index);
					$question['sub_question_text'] = $sub_question_text;
					$question['groups'] = array();
					for ($answer_index = 0; $answer_index < $blank_index; $answer_index++) $question['groups'][] = array('code' => 'blank' . ($answer_index + 1), 'choices' => $word_bank, 'correct' => $answers[$answer_index]);
				}
			}
			if ($type === 'laq_swipe_questions' && (count((array) ($question['options'] ?? array())) < 2 || count((array) ($question['correct_answers'] ?? array())) < 2)) {
				$options = $answers = array();
				$start = false;
				for ($line_index = 0; $line_index < count($lines); $line_index++) {
					if (preg_match('/^statement\s*$/i', $lines[$line_index])) { $start = true; continue; }
					if (!$start || preg_match('/^correct\s+swipe\s*$/i', $lines[$line_index])) continue;
					if (!isset($lines[$line_index + 1]) || !preg_match('/^(right|left)(?:\s*\((?:true|false)\))?$/i', $lines[$line_index + 1], $swipe)) continue;
					$options[] = $lines[$line_index]; $answers[] = strtolower($swipe[1]); $line_index++;
				}
				if (count($options) >= 2) { $question['options'] = $options; $question['correct_answers'] = $answers; }
			}
		}
		unset($question);
		return $data;
	}

	private function validate_upload($file) {
		if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return new WP_Error('upload', __('The document upload failed.', 'wn-ld-quiz-import-export'));
		if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) return new WP_Error('upload', __('The uploaded file is invalid.', 'wn-ld-quiz-import-export'));
		if (($file['size'] ?? 0) < 1 || $file['size'] > self::MAX_BYTES) return new WP_Error('size', __('The document must be no larger than 10 MB.', 'wn-ld-quiz-import-export'));
		$allowed = array(
			'pdf' => 'application/pdf', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'txt' => 'text/plain', 'csv' => 'text/csv', 'xls' => 'application/vnd.ms-excel',
			'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png',
		);
		$check = wp_check_filetype_and_ext($file['tmp_name'], sanitize_file_name($file['name']), $allowed);
		if (empty($check['ext']) || empty($check['type'])) return new WP_Error('type', __('Use a PDF, DOCX, TXT, CSV, XLS, XLSX, JPG or PNG document.', 'wn-ld-quiz-import-export'));
		if ($check['type'] === 'application/pdf') {
			$pdf = file_get_contents($file['tmp_name']);
			$pages = preg_match_all('/\/Type\s*\/Page\b/', $pdf);
			if ($pages > self::MAX_PAGES) return new WP_Error('pages', __('PDF documents are limited to 50 pages.', 'wn-ld-quiz-import-export'));
		}
		return array('ext' => $check['ext'], 'mime' => $check['type']);
	}

	private function instructions() {
		return 'You extract assessment questions without inventing content. Numbered question headings define top-level question boundaries. Examples, alternative wording, and alternative audio scripts belong to their parent question and must never become additional questions. question_text is student-facing: include only the prompt/instructions and never include a correct answer, correct order, answer key, solution, worked example, grading note, or teacher-only metadata. Store answers only in the structured answer fields. Preserve mathematics as LaTeX, chemistry notation, code whitespace, units, negation, and source wording. Every question must have a concise non-empty title. Use these exact types: single, multiple, free_answer, cloze_answer, essay, sort_answer, matrix_sort_answer, assessment_answer, laq_jumbled_sentence, laq_swipe_questions, laq_calculated_formula, laq_jumble_dnd_sentence, laq_audio_questions, or unsupported. Explanations and open-ended prompts are essay. Matching and classification questions are matrix_sort_answer. Jumbled word questions are laq_jumbled_sentence, and dragging terms into blanks is laq_jumble_dnd_sentence. True/False swipe sets are laq_swipe_questions. For single/multiple/swipe/sort use options and correct_answers. For Swipe, put every statement in options and put one aligned right or left value in correct_answers for every statement. Sorting options must be in correct order. Matrix uses pairs with left/right. Assessment uses the original LearnDash assessment markup in correct_answers. Advanced Jumbled and Drag-and-Drop types use sub_question_text containing [placeholders] and groups containing code, choices and correct. For Drag & Fill, preserve every equation or sentence in sub_question_text, replace each source blank with [blank1], [blank2], etc., and create a corresponding group using the supplied word bank and correct answer. For a Jumbled Sentence word-order task, create one placeholder/group per word in the correct order; each group must contain the supplied word bank and its corresponding correct word. Calculated Formula uses sub_question_text, a parser-ready formula such as [l] * [w], and variables containing name/min/max. Formula must not contain a label, assignment, answer, worked example, or output-format suffix. Audio Response needs no correct answer. All irrelevant fields must be empty arrays or empty strings. If the source does not identify an answer, leave answers empty and add a warning; never solve or guess a missing key. Return no more than 200 questions and follow the schema exactly.';
	}

	private function schema() {
		$strings = array('type' => 'array', 'items' => array('type' => 'string'));
		$pairs = array('type' => 'array', 'items' => array('type' => 'object', 'additionalProperties' => false, 'required' => array('left','right'), 'properties' => array('left' => array('type' => 'string'), 'right' => array('type' => 'string'))));
		$groups = array('type' => 'array', 'items' => array('type' => 'object', 'additionalProperties' => false, 'required' => array('code','choices','correct'), 'properties' => array('code' => array('type' => 'string'), 'choices' => $strings, 'correct' => array('type' => 'string'))));
		$variables = array('type' => 'array', 'items' => array('type' => 'object', 'additionalProperties' => false, 'required' => array('name','min','max'), 'properties' => array('name' => array('type' => 'string'), 'min' => array('type' => 'number'), 'max' => array('type' => 'number'))));
		return array(
			'type' => 'object', 'additionalProperties' => false,
			'required' => array('quiz_title','quiz_description','passing_percentage','materials','certificate_awarded_for','course','lesson_or_topic','certificate','questions'),
			'properties' => array(
				'quiz_title' => array('type' => 'string'),
				'quiz_description' => array('type' => 'string'),
				'passing_percentage' => array('type' => 'number'),
				'materials' => array('type' => 'string'),
				'certificate_awarded_for' => array('type' => array('number','string')),
				'course' => array('type' => 'string'),
				'lesson_or_topic' => array('type' => 'string'),
				'certificate' => array('type' => 'string'),
				'questions' => array('type' => 'array', 'maxItems' => self::MAX_QUESTIONS, 'items' => array(
					'type' => 'object', 'additionalProperties' => false,
					'required' => array('title','question_text','type','options','correct_answers','pairs','sub_question_text','groups','formula','variables','message_with_correct_answer','message_with_incorrect_answer','message_same_text','explanation','hint','points','category','source_reference','confidence','warnings'),
					'properties' => array(
						'title' => array('type' => 'string'), 'question_text' => array('type' => 'string'),
						'type' => array('type' => 'string', 'enum' => $this->supported_types(true)),
						'options' => $strings, 'correct_answers' => $strings, 'pairs' => $pairs,
						'sub_question_text' => array('type' => 'string'), 'groups' => $groups,
						'formula' => array('type' => 'string'), 'variables' => $variables,
						'message_with_correct_answer' => array('type' => 'string'),
						'message_with_incorrect_answer' => array('type' => 'string'),
						'message_same_text' => array('type' => array('string','boolean')),
						'additional_question_settings' => array('type' => 'object', 'additionalProperties' => false),
						'explanation' => array('type' => 'string'), 'hint' => array('type' => 'string'),
						'points' => array('type' => 'number'), 'category' => array('type' => 'string'),
						'source_reference' => array('type' => 'string'), 'confidence' => array('type' => 'number'),
						'warnings' => $strings,
					),
				)),
			),
		);
	}

	private function gemini_schema() {
		return $this->reduce_gemini_schema($this->schema());
	}

	private function reduce_gemini_schema($schema) {
		// Gemini's structured-output endpoint has a lower schema-complexity limit.
		// Property definitions and enums provide the useful constraints; local
		// sanitization supplies omitted optional values after generation.
		unset($schema['additionalProperties'], $schema['required']);
		foreach ($schema as $key => $value) {
			if (is_array($value)) $schema[$key] = $this->reduce_gemini_schema($value);
		}
		return $schema;
	}

	private function response_text($body) {
		if (!empty($body['output_text'])) return $body['output_text'];
		foreach (($body['output'] ?? array()) as $output) {
			foreach (($output['content'] ?? array()) as $content) {
				if (($content['type'] ?? '') === 'output_text' && isset($content['text'])) return $content['text'];
			}
		}
		return '';
	}

	private function supported_types($include_unsupported = false) {
		$types = array('single','multiple','free_answer','cloze_answer','essay','sort_answer','matrix_sort_answer','assessment_answer','laq_jumbled_sentence','laq_swipe_questions','laq_calculated_formula','laq_jumble_dnd_sentence','laq_audio_questions');
		if ($include_unsupported) $types[] = 'unsupported';
		return $types;
	}

	private function normalize_question_type($question) {
		$raw_type = sanitize_key($question['type'] ?? '');
		if (in_array($raw_type, $this->supported_types(false), true)) return $raw_type;

		$aliases = array(
			'single_choice' => 'single', 'single_choice_answer' => 'single', 'true_false' => 'single', 'true_or_false' => 'single',
			'multiple_choice' => 'multiple', 'multiple_choice_answer' => 'multiple', 'checkbox' => 'multiple',
			'free_text' => 'free_answer', 'short_answer' => 'free_answer', 'short_text' => 'free_answer',
			'fill_in_the_blank' => 'cloze_answer', 'fill_blank' => 'cloze_answer', 'cloze' => 'cloze_answer',
			'open_answer' => 'essay', 'open_ended' => 'essay', 'long_answer' => 'essay',
			'sorting' => 'sort_answer', 'ordering' => 'sort_answer', 'matching' => 'matrix_sort_answer', 'matrix' => 'matrix_sort_answer',
			'assessment' => 'assessment_answer',
			'jumbled_sentence' => 'laq_jumbled_sentence', 'swipe' => 'laq_swipe_questions', 'swipe_questions' => 'laq_swipe_questions',
			'calculated_formula' => 'laq_calculated_formula', 'drag_and_drop' => 'laq_jumble_dnd_sentence',
			'drag_and_drop_jumbled_sentence' => 'laq_jumble_dnd_sentence', 'audio_response' => 'laq_audio_questions',
		);
		if (isset($aliases[$raw_type])) return $aliases[$raw_type];

		$pairs = (array) ($question['pairs'] ?? array());
		$options = (array) ($question['options'] ?? array());
		$answers = (array) ($question['correct_answers'] ?? array());
		if ($pairs) return 'matrix_sort_answer';
		if (!empty($question['formula']) && !empty($question['variables'])) return 'laq_calculated_formula';
		if (count($options) >= 2) return count($answers) > 1 ? 'multiple' : 'single';
		if ($answers) return 'free_answer';
		$question_text = trim(wp_strip_all_tags($question['question_text'] ?? ''));
		if (preg_match('/^(explain|state|describe|discuss|define|compare|evaluate|analy[sz]e)\b/i', $question_text)) return 'essay';
		return 'unsupported';
	}

	private function question_title($question, $index) {
		$title = sanitize_text_field($question['title'] ?? '');
		if ($title !== '') return $title;
		$text = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($question['question_text'] ?? '')));
		return $text !== '' ? sanitize_text_field(wp_html_excerpt($text, 100, '…')) : sprintf(__('Question %d', 'wn-ld-quiz-import-export'), $index + 1);
	}

	private function ordered_jumbled_answers($options, $correct_answers) {
		if (count($correct_answers) === count($options)) return $correct_answers;
		if (count($correct_answers) !== 1 || count($options) < 2) return array();
		$answer = $correct_answers[0];
		$positions = array();
		foreach ($options as $index => $option) {
			$position = stripos($answer, $option);
			if ($position === false) return array();
			$positions[] = array('position' => $position, 'index' => $index, 'answer' => $option);
		}
		usort($positions, function($a, $b) {
			return $a['position'] === $b['position'] ? $a['index'] <=> $b['index'] : $a['position'] <=> $b['position'];
		});
		return array_column($positions, 'answer');
	}

	private function student_question_text($text, $type) {
		$html = wp_kses_post((string) $text);
		$has_html = $html !== wp_strip_all_tags($html);
		$plain = html_entity_decode(wp_strip_all_tags(str_ireplace(array('</p>', '<br>', '<br/>', '<br />'), "\n", $html)), ENT_QUOTES, 'UTF-8');
		$metadata_labels = array('correct\s+answers?', 'correct\s+order', 'answer\s+key', 'worked\s+solution', 'solution');
		if ($type === 'laq_jumbled_sentence') $metadata_labels[] = 'words?';
		if ($type === 'laq_jumble_dnd_sentence') array_push($metadata_labels, 'word\s+bank', 'sentence');
		if ($type === 'laq_swipe_questions') array_push($metadata_labels, 'statements?', 'correct\s+swipe');
		if ($type === 'laq_calculated_formula') array_push($metadata_labels, 'formula', 'variables?', 'example\s+instance', 'additional\s+examples?');
		$metadata_pattern = '/\b(?:' . implode('|', $metadata_labels) . ')\s*:/i';
		if ($has_html && preg_match($metadata_pattern, $html, $html_match, PREG_OFFSET_CAPTURE)) {
			$html = force_balance_tags(substr($html, 0, $html_match[0][1]));
			return trim($html);
		}
		if (preg_match($metadata_pattern, $plain, $match, PREG_OFFSET_CAPTURE)) {
			$plain = substr($plain, 0, $match[0][1]);
		}
		$plain = trim(preg_replace("/[ \t]+\n/", "\n", $plain));
		return $plain === '' ? '' : ($has_html ? force_balance_tags($html) : nl2br(esc_html($plain)));
	}

	private function normalize_calculated_formula($sub_question_text, $formula, $variables) {
		$formula = trim(str_replace(array('×', '÷', '−', '–'), array('*', '/', '-', '-'), (string) $formula));
		$formula = preg_replace('/\|\s*(?:yes|no)\s*$/i', '', $formula);
		if (strpos($formula, '=') !== false) $formula = trim(substr($formula, strrpos($formula, '=') + 1));
		$names = array();
		foreach ($variables as &$variable) {
			$variable['name'] = trim(str_replace(array('[', ']'), '', $variable['name']));
			if ($variable['name'] !== '') $names[] = $variable['name'];
		}
		unset($variable);

		if (strpos($formula, '[') === false && $names) {
			preg_match_all('/\b[A-Za-z][A-Za-z0-9_]*\b/', $formula, $matches);
			$identifiers = array_values(array_filter(array_unique($matches[0] ?? array()), function($identifier) {
				return !in_array(strtolower($identifier), array('sin','cos','tan','abs','exp','log','sqrt','round','ceil','floor','pow','min','max','pi'), true);
			}));
			if (count($identifiers) === count($names)) {
				foreach ($identifiers as $index => $identifier) $formula = preg_replace('/\b' . preg_quote($identifier, '/') . '\b/', '[' . $names[$index] . ']', $formula);
			} else {
				foreach ($names as $name) $formula = preg_replace('/\b' . preg_quote($name, '/') . '\b/', '[' . $name . ']', $formula);
			}
		}
		$has_placeholders = false;
		foreach ($names as $name) if (strpos($sub_question_text, '[' . $name . ']') !== false) { $has_placeholders = true; break; }
		if (!$has_placeholders && $formula !== '') $sub_question_text = $formula . ' = ?';
		return array($sub_question_text, $formula, $variables);
	}

	private function sanitize_objects($items, $keys) {
		$out = array();
		foreach ((array) $items as $item) { $clean = array(); foreach ($keys as $key) $clean[$key] = sanitize_textarea_field($item[$key] ?? ''); $out[] = $clean; }
		return $out;
	}

	private function sanitize_groups($groups) {
		$out = array();
		foreach ((array) $groups as $group) $out[] = array('code' => sanitize_text_field($group['code'] ?? ''), 'choices' => array_values(array_map('sanitize_textarea_field', (array) ($group['choices'] ?? array()))), 'correct' => sanitize_textarea_field($group['correct'] ?? ''));
		return $out;
	}

	private function sanitize_variables($variables) {
		$out = array();
		foreach ((array) $variables as $variable) $out[] = array('name' => sanitize_text_field($variable['name'] ?? ''), 'min' => (float) ($variable['min'] ?? 0), 'max' => (float) ($variable['max'] ?? 0));
		return $out;
	}

	private function sanitize_quiz($data) {
		$out = array(
			'quiz_title' => sanitize_text_field($data['quiz_title'] ?? ''),
			'quiz_description' => wp_kses_post($data['quiz_description'] ?? ''),
			'materials' => wp_kses_post($data['materials'] ?? ''),
			'certificate_awarded_for' => $data['certificate_awarded_for'] === '' ? '' : min(100, max(0, (float) ($data['certificate_awarded_for'] ?? 0))),
			'course' => sanitize_text_field($data['course'] ?? ''),
			'lesson_or_topic' => sanitize_text_field($data['lesson_or_topic'] ?? ''),
			'certificate' => sanitize_text_field($data['certificate'] ?? ''),
			'passing_percentage' => min(100, max(0, (float) ($data['passing_percentage'] ?? 80))),
			'questions' => array(),
		);
		foreach (array_slice((array) ($data['questions'] ?? array()), 0, self::MAX_QUESTIONS) as $index => $question) {
			$type = $this->normalize_question_type($question);
			$options = array_values(array_map('sanitize_textarea_field', (array) ($question['options'] ?? array())));
			$correct_answers = array_values(array_map('sanitize_textarea_field', (array) ($question['correct_answers'] ?? array())));
			$sub_question_text = sanitize_textarea_field($question['sub_question_text'] ?? '');
			$groups = $this->sanitize_groups($question['groups'] ?? array());
			$formula = sanitize_text_field($question['formula'] ?? '');
			$variables = $this->sanitize_variables($question['variables'] ?? array());

			// Preserve additional advanced settings when present (may be object or JSON string)
			$additional_question_settings_raw = $question['additional_question_settings'] ?? null;
			if (is_string($additional_question_settings_raw) && $additional_question_settings_raw !== '') {
				$decoded = json_decode($additional_question_settings_raw, true);
				$additional_question_settings = is_array($decoded) ? $decoded : array();
			} elseif (is_array($additional_question_settings_raw)) {
				$additional_question_settings = $additional_question_settings_raw;
			} else {
				$additional_question_settings = array();
			}
			if ($type === 'laq_calculated_formula') list($sub_question_text, $formula, $variables) = $this->normalize_calculated_formula($sub_question_text, $formula, $variables);
			if ($type === 'assessment_answer' && !$correct_answers && $options) {
				$labels = array_map(function($label) { return str_replace(array('[', ']', '{', '}'), '', $label); }, $options);
				$correct_answers = array('{' . implode('', array_map(function($label) { return '[' . $label . ']'; }, $labels)) . '}');
			}
			if ($type === 'laq_jumbled_sentence' && (!$sub_question_text || !$groups) && $options && $correct_answers) {
				$ordered_answers = $this->ordered_jumbled_answers($options, $correct_answers);
				if (count($ordered_answers) === count($options)) {
					$placeholders = array();
					$groups = array();
					foreach ($ordered_answers as $answer_index => $answer) {
						$code = 'word' . ($answer_index + 1);
						$placeholders[] = '[' . $code . ']';
						$groups[] = array('code' => $code, 'choices' => $options, 'correct' => $answer);
					}
					$sub_question_text = implode(' ', $placeholders);
				}
			}
			if ($type === 'laq_jumble_dnd_sentence' && (!$sub_question_text || !$groups) && $correct_answers) {
				$choices = $options ?: array_values(array_unique($correct_answers));
				$source = $sub_question_text !== '' ? $sub_question_text : html_entity_decode(wp_strip_all_tags($question['question_text'] ?? ''), ENT_QUOTES, 'UTF-8');
				$blank_index = 0;
				$source = preg_replace_callback('/_{2,}|\[\s*blank\s*\]|\{\s*blank\s*\}/i', function() use (&$blank_index) {
					$blank_index++;
					return '[blank' . $blank_index . ']';
				}, $source);
				if ($blank_index === 0) {
					$blank_index = count($correct_answers);
					$source = implode(' ', array_map(function($index) { return '[blank' . ($index + 1) . ']'; }, array_keys($correct_answers)));
				}
				$groups = array();
				foreach (array_slice($correct_answers, 0, $blank_index) as $answer_index => $answer) {
					$groups[] = array('code' => 'blank' . ($answer_index + 1), 'choices' => $choices, 'correct' => $answer);
				}
				$sub_question_text = $source;
			}
			$out['questions'][] = array(
				'title' => $this->question_title($question, $index),
				'question_text' => $this->student_question_text($question['question_text'] ?? '', $type),
				'type' => $type,
				'options' => $options,
				'correct_answers' => $correct_answers,
				'pairs' => $this->sanitize_objects($question['pairs'] ?? array(), array('left','right')),
				'sub_question_text' => $sub_question_text,
				'groups' => $groups,
				'formula' => $formula,
				'variables' => $variables,
				'message_with_correct_answer' => wp_kses_post($question['message_with_correct_answer'] ?? ''),
				'message_with_incorrect_answer' => wp_kses_post($question['message_with_incorrect_answer'] ?? ''),
				'message_same_text' => isset($question['message_same_text']) && ($question['message_same_text'] === true || $question['message_same_text'] === 'yes' || $question['message_same_text'] === '1') ? 'yes' : 'no',
				'additional_question_settings' => $additional_question_settings,
				'explanation' => wp_kses_post($question['explanation'] ?? ''),
				'hint' => wp_kses_post($question['hint'] ?? ''),
				'points' => max(0, (float) ($question['points'] ?? 1)),
				'category' => sanitize_text_field($question['category'] ?? ''),
				'source_reference' => sanitize_text_field($question['source_reference'] ?? ''),
				'confidence' => min(1, max(0, (float) ($question['confidence'] ?? 0))),
				'warnings' => array_values(array_map('sanitize_text_field', (array) ($question['warnings'] ?? array()))),
			);
		}
		return $out;
	}

	/**
	 * Resolve a course entered as either a post ID or an exact, unique title.
	 *
	 * @return int|string|WP_Error Empty string, canonical course ID, or an error.
	 */
	private function resolve_course_reference($reference) {
		return $this->resolve_post_reference($reference, array(learndash_get_post_type_slug('course')), __('LearnDash course', 'wn-ld-quiz-import-export'));
	}

	private function resolve_lesson_topic_reference($reference) {
		return $this->resolve_post_reference($reference, array(learndash_get_post_type_slug('lesson'), learndash_get_post_type_slug('topic')), __('LearnDash lesson or topic', 'wn-ld-quiz-import-export'));
	}

	private function resolve_certificate_reference($reference) {
		return $this->resolve_post_reference($reference, array(learndash_get_post_type_slug('certificate')), __('LearnDash certificate', 'wn-ld-quiz-import-export'));
	}

	private function resolve_post_reference($reference, $post_types, $label) {
		$reference = trim((string) $reference);
		if ($reference === '') return '';

		if (ctype_digit($reference)) {
			$post = get_post((int) $reference);
			if (!$post || !in_array($post->post_type, $post_types, true) || $post->post_status === 'trash') {
				return new WP_Error('invalid_post_reference', sprintf(__('ID %1$s does not identify an existing %2$s.', 'wn-ld-quiz-import-export'), $reference, $label));
			}
			return (int) $post->ID;
		}

		$query = new WP_Query(array(
			'post_type' => $post_types,
			'post_status' => array('publish', 'draft', 'pending', 'private', 'future'),
			'title' => $reference,
			'fields' => 'ids',
			'posts_per_page' => 2,
			'orderby' => 'ID',
			'order' => 'ASC',
			'no_found_rows' => true,
		));
		$ids = array_map('absint', $query->posts);
		if (!$ids) return new WP_Error('post_reference_not_found', sprintf(__('No %1$s exists with the exact title "%2$s".', 'wn-ld-quiz-import-export'), $label, $reference));
		if (count($ids) > 1) return new WP_Error('duplicate_post_title', sprintf(__('More than one %1$s has the title "%2$s". Enter the ID instead.', 'wn-ld-quiz-import-export'), $label, $reference));
		return $ids[0];
	}

	private function validate_quiz($data) {
		$errors = array();
		if (empty($data['questions'])) $errors[] = __('At least one question is required.', 'wn-ld-quiz-import-export');
		$course = $this->resolve_course_reference($data['course'] ?? '');
		if (is_wp_error($course)) $errors[] = $course->get_error_message();
		$lesson_or_topic = $this->resolve_lesson_topic_reference($data['lesson_or_topic'] ?? '');
		if (is_wp_error($lesson_or_topic)) $errors[] = $lesson_or_topic->get_error_message();
		$certificate = $this->resolve_certificate_reference($data['certificate'] ?? '');
		if (is_wp_error($certificate)) $errors[] = $certificate->get_error_message();
		foreach ($data['questions'] as $i => $q) {
			$n = $i + 1;
			if (trim(wp_strip_all_tags($q['question_text'])) === '') $errors[] = sprintf(__('Question %d has no question text; please check the source document for the question prompt.', 'wn-ld-quiz-import-export'), $n);
			if (!in_array($q['type'], $this->supported_types(false), true)) $errors[] = sprintf(__('Question %d uses an unsupported question type.', 'wn-ld-quiz-import-export'), $n);
			if ($q['type'] === 'single' && (count($q['options']) < 2 || count($q['correct_answers']) !== 1)) $errors[] = sprintf(__('Question %d must have at least two options and exactly one correct answer.', 'wn-ld-quiz-import-export'), $n);
			if ($q['type'] === 'multiple' && (count($q['options']) < 2 || count($q['correct_answers']) < 1)) $errors[] = sprintf(__('Question %d must have at least two options and a correct answer.', 'wn-ld-quiz-import-export'), $n);
			if (in_array($q['type'], array('single','multiple'), true)) {
				foreach ($q['correct_answers'] as $answer) if (!in_array($answer, $q['options'], true)) $errors[] = sprintf(__('Question %d has a correct answer that is not one of its options.', 'wn-ld-quiz-import-export'), $n);
			}
			if (in_array($q['type'], array('free_answer','cloze_answer'), true) && !$q['correct_answers']) $errors[] = sprintf(__('Question %d appears to be missing accepted answers in the source document; please check the document for example or accepted responses.', 'wn-ld-quiz-import-export'), $n);
			if ($q['type'] === 'sort_answer' && count($q['options']) < 2) $errors[] = sprintf(__('Question %d appears to be missing sortable items in the source document; please check the document includes at least two items to sort.', 'wn-ld-quiz-import-export'), $n);
			if ($q['type'] === 'matrix_sort_answer' && !$q['pairs']) $errors[] = sprintf(__('Question %d appears to be missing matrix pairs (left/right) in the source document; please check the document provides matching pairs for this question.', 'wn-ld-quiz-import-export'), $n);
			if ($q['type'] === 'assessment_answer') {
				$assessment_markup = $this->assessment_question_markup($q['correct_answers'], $q['options']);
				$assessment_data = learndash_question_assessment_fetch_data($assessment_markup);
				if (count($assessment_data['correct'] ?? array()) < 2) $errors[] = sprintf(__('Question %d requires at least two valid assessment choices.', 'wn-ld-quiz-import-export'), $n);
			}
			if (strpos($q['type'], 'laq_') === 0 && !class_exists('Learndash_Advanced_Quiz')) $errors[] = sprintf(__('Question %d requires the LearnDash Advanced Quizzes add-on.', 'wn-ld-quiz-import-export'), $n);
			if (in_array($q['type'], array('laq_jumbled_sentence','laq_jumble_dnd_sentence'), true) && (!$q['sub_question_text'] || !$q['groups'])) $errors[] = sprintf(__('Question %d appears to be missing placeholders (e.g. [blank1]) or answer groups in the source document; please check the original document and add placeholders or groups for this question.', 'wn-ld-quiz-import-export'), $n);
			if ($q['type'] === 'laq_swipe_questions' && (count($q['options']) < 2 || count($q['correct_answers']) !== count($q['options']))) $errors[] = sprintf(__('Question %d requires at least two swipe statements and one Right/Left value for each statement.', 'wn-ld-quiz-import-export'), $n);
			if ($q['type'] === 'laq_calculated_formula') {
				if (!$q['sub_question_text'] || !$q['formula'] || !$q['variables']) {
					$errors[] = sprintf(__('Question %d appears to be missing a parser-ready formula or variable ranges in the source document; please check the document for the formula and variable definitions.', 'wn-ld-quiz-import-export'), $n);
				} else {
					foreach ($q['variables'] as $variable) {
						$placeholder = '[' . $variable['name'] . ']';
						if ($variable['name'] === '' || strpos($q['formula'], $placeholder) === false || strpos($q['sub_question_text'], $placeholder) === false) {
							$errors[] = sprintf(__('Question %d has a calculated variable that does not match its formula placeholders.', 'wn-ld-quiz-import-export'), $n);
							break;
						}
					}
				}
			}
		}
		return array_values(array_unique($errors));
	}

	private function spreadsheet_template($data, $dir, $basename, $format) {
		$template = WN_LD_QUIZ_IMPORT_EXPORT_DIR . 'sample-import-files/standard-template-demo.xls';
		$book = IOFactory::load($template);
		$sheet = $book->getSheet(0);
		$answer_slots = 4;
		foreach ($data['questions'] as $question) {
			$count = $question['type'] === 'matrix_sort_answer' ? count($question['pairs']) : (in_array($question['type'], array('laq_jumbled_sentence','laq_jumble_dnd_sentence','laq_audio_questions'), true) ? count($question['groups']) : (in_array($question['type'], array('single','multiple','sort_answer','laq_swipe_questions'), true) ? count($question['options']) : 0));
			$answer_slots = max($answer_slots, $count);
		}
		if ($answer_slots > 4) {
			$sheet->insertNewColumnBefore('V', ($answer_slots - 4) * 2);
			for ($slot = 5; $slot <= $answer_slots; $slot++) {
				$column = 14 + (($slot - 1) * 2);
				$sheet->setCellValue(Coordinate::stringFromColumnIndex($column) . '1', 'Answer ' . $slot);
				$sheet->setCellValue(Coordinate::stringFromColumnIndex($column + 1) . '1', 'Point ' . $slot);
			}
		}
		$highest = $sheet->getHighestRow();
		// Read header row and build a map of normalized header => column index (0-based)
		$highestColumn = $sheet->getHighestColumn();
		$header_row = $sheet->rangeToArray('A1:' . $highestColumn . '1', NULL, false, false, false);
		$header_row = $header_row[0] ?? array();
		$header_map = array();
		foreach ($header_row as $col => $name) {
			$key = WN_LD_Quiz_Import_Export_Helper::string_replace_spaces_to_underscores((string) $name);
			$header_map[$key] = $col; // rangeToArray returns 0-based numeric keys for columns when returnCellRef is false
		}
		if ($highest > 1) $sheet->removeRow(2, $highest - 1);
		$row = 2;
		$answer_column = 13 + ($answer_slots * 2);
		foreach ($data['questions'] as $q) {
			// Ensure values array is large enough to cover all headers and default columns
			$minSize = 28 + ($answer_slots * 2);
			$size = max($minSize, count($header_row));
			$values = array_fill(0, $size, null);
			if ($row === 2) {
				// Populate quiz-level metadata into header-mapped columns when available
				if (isset($header_map['quiz_title'])) $values[$header_map['quiz_title']] = $data['quiz_title']; else $values[0] = $data['quiz_title'];
				if (isset($header_map['quiz_description'])) $values[$header_map['quiz_description']] = $data['quiz_description']; else $values[1] = $data['quiz_description'];
				if (isset($header_map['materials'])) $values[$header_map['materials']] = $data['materials'];
				if (isset($header_map['certificate_awarded_for'])) $values[$header_map['certificate_awarded_for']] = $data['certificate_awarded_for'];
				if (isset($header_map['course'])) $values[$header_map['course']] = $data['course'];
				if (isset($header_map['lesson_or_topic'])) $values[$header_map['lesson_or_topic']] = $data['lesson_or_topic'];
				if (isset($header_map['certificate'])) $values[$header_map['certificate']] = $data['certificate'];
				// Passing percentage placement (fallback to existing columns near answers)
				if (isset($header_map['passing_percentage'])) $values[$header_map['passing_percentage']] = $data['passing_percentage'];
				$values[$answer_column + 9] = $data['passing_percentage']; $values[$answer_column + 10] = $data['passing_percentage'];
			}
			$values[4] = $q['type']; $values[5] = $q['category']; $values[7] = $q['title'];
			$values[8] = $q['points']; $values[9] = 'no'; $values[$answer_column + 1] = 'no'; $values[$answer_column + 2] = 'no';
			if (isset($header_map['question_text'])) $values[$header_map['question_text']] = $q['question_text'];
			if (isset($header_map['message_with_correct_answer'])) $values[$header_map['message_with_correct_answer']] = $q['message_with_correct_answer'] ?? '';
			if (isset($header_map['message_with_incorrect_answer'])) $values[$header_map['message_with_incorrect_answer']] = $q['message_with_incorrect_answer'] ?? '';
			if (isset($header_map['message_same_text'])) $values[$header_map['message_same_text']] = (!empty($q['message_same_text']) && $q['message_same_text'] === 'yes') ? 'yes' : '';
			if (isset($header_map['hint'])) $values[$header_map['hint']] = $q['hint'];
			if (in_array($q['type'], array('single','multiple'), true)) {
				foreach ($q['options'] as $index => $option) {
					$values[13 + ($index * 2)] = $this->safe_cell($option);
					$values[14 + ($index * 2)] = in_array($option, $q['correct_answers'], true) ? 1 : null;
				}
				$correct_indexes = array();
				foreach ($q['options'] as $index => $option) if (in_array($option, $q['correct_answers'], true)) $correct_indexes[] = $index + 1;
				$values[$answer_column] = implode('|', $correct_indexes);
			} elseif ($q['type'] === 'sort_answer') {
				foreach ($q['options'] as $index => $option) { $values[13 + ($index * 2)] = $this->safe_cell($option); $values[14 + ($index * 2)] = 1; }
			} elseif ($q['type'] === 'matrix_sort_answer') {
				foreach ($q['pairs'] as $index => $pair) { $values[13 + ($index * 2)] = '{' . $pair['left'] . '}{' . $pair['right'] . '}'; $values[14 + ($index * 2)] = 1; }
			} elseif ($q['type'] === 'laq_swipe_questions') {
				$correct_indexes = array();
				foreach ($q['options'] as $index => $option) {
					$values[13 + ($index * 2)] = $this->safe_cell($option);
					$answer = strtolower(trim((string) ($q['correct_answers'][$index] ?? '')));
					if (in_array($answer, array('true','right','yes','correct','1'), true) || in_array($option, $q['correct_answers'], true)) $correct_indexes[] = $index + 1;
				}
				$values[$answer_column] = implode('|', $correct_indexes);
			} elseif (in_array($q['type'], array('laq_jumbled_sentence','laq_jumble_dnd_sentence','laq_audio_questions'), true)) {
				$values[10] = $q['sub_question_text'];
				if ($q['type'] === 'laq_jumbled_sentence') { $values[11] = 'yes'; $values[12] = 'yes'; }
				foreach ($q['groups'] as $index => $group) {
					if ($q['type'] === 'laq_jumble_dnd_sentence') {
						$drag_value = $group['correct'] !== '' ? $group['correct'] : ($group['choices'][0] ?? '');
						$values[13 + ($index * 2)] = wp_json_encode($group['code']) . '|' . wp_json_encode($drag_value) . '|no';
					} else {
						$values[13 + ($index * 2)] = wp_json_encode($group['choices']) . '|no';
					}
				}
				if (in_array($q['type'], array('laq_jumbled_sentence','laq_audio_questions','laq_jumble_dnd_sentence'), true)) {
					$values[$answer_column] = implode('|', array_column($q['groups'], 'correct'));
				}
			} elseif ($q['type'] === 'laq_calculated_formula') {
				$values[10] = $q['sub_question_text'];
				$ranges = array(); foreach ($q['variables'] as $variable) $ranges[] = $variable['min'] . ',' . $variable['max'];
				$values[13] = $q['formula'] . '|' . implode('|', $ranges);
			} else {
				if ($q['type'] === 'essay') {
					$values[$answer_column] = 'text|graded-full';
				} elseif ($q['type'] === 'cloze_answer') {
					$values[$answer_column] = $this->cloze_question_markup($q['question_text'], $q['correct_answers']);
				} elseif ($q['type'] === 'assessment_answer') {
					$values[$answer_column] = $this->assessment_question_markup($q['correct_answers'], $q['options']);
				} else {
					$values[$answer_column] = implode("\n", $q['correct_answers']);
				}
			}
			$sheet->fromArray($values, null, 'A' . $row);
			$row++;
		}
		$extension = $format === 'xlsx' ? 'xlsx' : 'xls';
		$path = trailingslashit($dir) . $basename . '.' . $extension;
		$writer = $format === 'xlsx' ? new Xlsx($book) : new Xls($book);
		$writer->save($path);
		return $path;
	}

	private function safe_cell($value) {
		$value = (string) $value;
		return preg_match('/^[=+\-@]/', ltrim($value)) ? "'" . $value : $value;
	}

	private function safe_cloze_answer($value) {
		return str_replace(array('[', ']', '{', '}'), '', (string) $value);
	}

	private function cloze_question_markup($question_text, $answers) {
		$question_text = wp_strip_all_tags((string) $question_text);
		// Existing LearnDash gaps already contain their accepted answer(s). Preserve
		// them instead of appending the separate review answers to the question.
		if (preg_match('/\{\s*(?!blank\s*\})[^{}]+\}/i', $question_text)) return $question_text;

		$answers = array_values(array_filter(array_map(array($this, 'safe_cloze_answer'), (array) $answers), 'strlen'));
		$answer_index = 0;
		return preg_replace_callback('/_{2,}|\[\s*blank\s*\]|\{\s*blank\s*\}/i', function() use (&$answer_index, $answers) {
			if (!isset($answers[$answer_index])) return '{blank}';
			return '{' . $answers[$answer_index++] . '}';
		}, $question_text);
	}

	private function assessment_question_markup($answers, $options = array()) {
		$raw = trim(implode("\n", array_map('sanitize_textarea_field', (array) $answers)));
		if (preg_match('/\{[^{}]*\[[^\]]+\][^{}]*\}/s', $raw)) return $raw;

		$lines = preg_split('/\r\n|\r|\n/', $raw !== '' ? $raw : implode("\n", (array) $options));
		$items = array();
		foreach ($lines as $line) {
			$line = trim(wp_strip_all_tags($line));
			if ($line === '' || preg_match('/^option\s+score$/i', preg_replace('/\s+/', ' ', $line))) continue;
			$score = null;
			$label = $line;
			if (preg_match('/^(.+?)\s*[|:\-]?\s+(\d+)$/', $line, $match)) {
				$label = trim($match[1]);
				$score = absint($match[2]);
			}
			$label = trim(str_replace(array('[', ']', '{', '}', '|'), '', $label));
			if ($label === '') continue;
			$items[] = '[' . $label . ($score !== null ? '|' . $score : '') . ']';
		}
		return $items ? '{' . implode('', $items) . '}' : $raw;
	}

	private function json_template($data) {
		$quiz = new WpProQuiz_Model_Quiz();
		$quiz->setId(1); $quiz->setName($data['quiz_title']);
		$questions = array();
		foreach ($data['questions'] as $index => $q) {
			$model = new WpProQuiz_Model_Question();
			$model->setId($index + 1); $model->setQuizId(1); $model->setTitle($q['title']);
			$model->setQuestion($q['question_text']); $model->setAnswerType($q['type']);
			$model->setPoints($q['points']);
			// Per-question feedback: prefer explicit message fields, fall back to explanation
			$model->setCorrectMsg($q['message_with_correct_answer'] ?? $q['explanation']);
			$model->setIncorrectMsg($q['message_with_incorrect_answer'] ?? $q['explanation']);
			if (method_exists($model, 'setCorrectSameText')) $model->setCorrectSameText(!empty($q['message_same_text']) && $q['message_same_text'] === 'yes');
			$answers = array();
			$source_answers = in_array($q['type'], array('single','multiple','sort_answer'), true) ? $q['options'] : ($q['type'] === 'matrix_sort_answer' ? $q['pairs'] : ($q['type'] === 'essay' ? array('text|graded-full') : $q['correct_answers']));
			foreach ($source_answers as $answer) {
				$a = new WpProQuiz_Model_AnswerTypes();
				if (is_array($answer)) { $a->setAnswer($answer['left']); $a->setSortString($answer['right']); $correct = true; }
				else { $a->setAnswer($answer); $correct = $q['type'] === 'sort_answer' || in_array($answer, $q['correct_answers'], true); }
				$a->setCorrect($correct); $a->setPoints($correct ? $q['points'] : 0);
				$answers[] = $a->get_object_as_array();
			}
			$array = $model->get_object_as_array(); $array['_answerData'] = $answers;
			$questions[$index + 1] = $array;
		}
		// Build post and post_meta for quiz-level metadata so JSON import can map quiz settings
		$post = array(
			1 => array(
				'post_title' => $data['quiz_title'] ?? '',
				'post_content' => $data['quiz_description'] ?? '',
			),
		);
		$post_meta = array(
			1 => array(
				'sfwd-quiz_quiz_materials' => $data['materials'] ?? '',
				'sfwd-quiz_threshold' => ($data['certificate_awarded_for'] === '' || $data['certificate_awarded_for'] === null) ? null : ((float) $data['certificate_awarded_for'] / 100),
				'sfwd-quiz_course' => $data['course'] ?? '',
				'sfwd-quiz_lesson' => $data['lesson_or_topic'] ?? '',
				'sfwd-quiz_certificate' => $data['certificate'] ?? '',
			),
		);
		return array('version' => LEARNDASH_VERSION, 'exportVersion' => 4, 'master' => array($quiz->get_object_as_array()), 'question' => array(1 => $questions), 'forms' => array(), 'post' => $post, 'post_meta' => $post_meta);
	}

	private function docx_template($data, $dir, $basename) {
		if (!class_exists('PhpOffice\\PhpWord\\PhpWord')) require_once WN_LD_QUIZ_IMPORT_EXPORT_DIR . 'includes/library/vendor/autoload.php';
		$questions = new PhpWord(); $qs = $questions->addSection();
		$answers = new PhpWord(); $as = $answers->addSection();
		$markers = array('single' => '[SC]', 'multiple' => '[MC]', 'free_answer' => '[FC]', 'cloze_answer' => '[FB]', 'essay' => '[ES]', 'sort_answer' => '[SR]', 'matrix_sort_answer' => '[MX]');
		foreach ($data['questions'] as $i => $q) {
			$qs->addText(($i + 1) . '. ' . wp_strip_all_tags($q['question_text']) . ' ' . $markers[$q['type']]);
			$docx_options = $q['type'] === 'matrix_sort_answer' ? array_map(function($pair){ return $pair['left'] . ' | ' . $pair['right']; }, $q['pairs']) : $q['options'];
			foreach ($docx_options as $j => $option) $qs->addText(chr(65 + $j) . '. ' . $option);
			$as->addText(($i + 1) . '. ' . implode(' | ', $q['correct_answers']));
		}
		$qpath = trailingslashit($dir) . $basename . '-questions.docx';
		$apath = trailingslashit($dir) . $basename . '-answers.docx';
		PhpWordIOFactory::createWriter($questions, 'Word2007')->save($qpath);
		PhpWordIOFactory::createWriter($answers, 'Word2007')->save($apath);
		$path = trailingslashit($dir) . $basename . '-docx.zip';
		if (class_exists('ZipArchive')) {
			$zip = new ZipArchive();
			if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new Exception(__('Could not create DOCX ZIP package.', 'wn-ld-quiz-import-export'));
			$zip->addFile($qpath, basename($qpath)); $zip->addFile($apath, basename($apath)); $zip->close();
		} else {
			require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
			$zip = new PclZip($path);
			$result = $zip->create(array($qpath, $apath), PCLZIP_OPT_REMOVE_PATH, $dir);
			if (!$result) throw new Exception(__('Could not create DOCX ZIP package.', 'wn-ld-quiz-import-export'));
		}
		wp_delete_file($qpath); wp_delete_file($apath);
		return $path;
	}

	private function storage_dir() {
		$dir = trailingslashit(get_temp_dir()) . 'ldqie-ai';
		if (!wp_mkdir_p($dir)) return new WP_Error('directory', __('Could not create the AI temporary directory.', 'wn-ld-quiz-import-export'));
		$index = trailingslashit($dir) . 'index.php';
		if (!file_exists($index)) file_put_contents($index, "<?php\n// Silence is golden.\n");
		return $dir;
	}

	public function cleanup_files() {
		$dir = $this->storage_dir();
		if (is_wp_error($dir)) return;
		foreach (glob(trailingslashit($dir) . 'ai-quiz-*') ?: array() as $file) {
			if (is_file($file) && filemtime($file) < time() - self::RETENTION) wp_delete_file($file);
		}
	}

	private function encrypt($plain) {
		if (!function_exists('openssl_encrypt')) return base64_encode($plain);
		$key = hash('sha256', wp_salt('auth'), true); $iv = random_bytes(16);
		return base64_encode($iv . openssl_encrypt($plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv));
	}

	private static function key_preview($key) {
		if ($key === '') return '';
		if (strlen($key) <= 30) return $key;
		return substr($key, 0, 20) . '********' . substr($key, -10);
	}

	private static function decrypt($stored) {
		if (!$stored) return '';
		$raw = base64_decode($stored, true);
		if ($raw === false) return '';
		if (!function_exists('openssl_decrypt') || strlen($raw) <= 16) return $raw;
		$key = hash('sha256', wp_salt('auth'), true);
		$value = openssl_decrypt(substr($raw, 16), 'aes-256-cbc', $key, OPENSSL_RAW_DATA, substr($raw, 0, 16));
		return is_string($value) ? $value : '';
	}
}
