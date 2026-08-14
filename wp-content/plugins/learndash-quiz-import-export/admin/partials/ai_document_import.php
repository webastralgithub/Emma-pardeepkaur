<?php
if ( ! defined( 'ABSPATH' ) ) exit;
$ai_settings = WN_LD_Quiz_AI_Document_Importer::get_public_settings();
?>
<div class="ldqie-ai-wrap wn_wrap ld-quiz-import-panel">
	<div id="ldqie-ai-notice" class="notice inline" hidden><p></p></div>

	<section class="ldqie-ai-card">
		<h2><?php esc_html_e('AI provider', 'wn-ld-quiz-import-export'); ?></h2>
		<p><?php esc_html_e('Each customer uses their own API key. Only a masked preview (the first 20 and last 10 characters) is shown in the browser; the full key is sent only from this server to the selected provider.', 'wn-ld-quiz-import-export'); ?></p>
		<form id="ldqie-ai-settings-form">
			<table class="form-table">
				<tr><th class="qst-mrk-tbl-ldqie"><label for="ldqie-ai-provider"><?php esc_html_e('Provider', 'wn-ld-quiz-import-export'); ?></label><i class="fas fa-question"></i><p class="description"><?php esc_html_e('Select the AI service that will analyze and extract questions from the document.', 'wn-ld-quiz-import-export'); ?></p></th><td><select id="ldqie-ai-provider" name="provider"><?php foreach (array('openai' => 'ChatGPT / OpenAI', 'gemini' => 'Google Gemini AI') as $value => $label): ?><option value="<?php echo esc_attr($value); ?>" <?php selected($ai_settings['provider'], $value); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></td></tr>
				<tr>
					<th class="qst-mrk-tbl-ldqie"><label for="ldqie-ai-api-key"><?php esc_html_e('API key', 'wn-ld-quiz-import-export'); ?></label><i class="fas fa-question"></i><p class="description"><?php esc_html_e('Enter the API key for the selected provider. It is saved encrypted on this WordPress installation.', 'wn-ld-quiz-import-export'); ?></p></th>
					<td><span class="ldqie-ai-key-field"><input type="password" id="ldqie-ai-api-key" name="api_key" autocomplete="new-password"><button type="button" id="ldqie-ai-toggle-key" class="button" aria-label="<?php esc_attr_e('Show API key', 'wn-ld-quiz-import-export'); ?>" aria-pressed="false"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></button></span></td>
				</tr>
				<tr>
					<th class="qst-mrk-tbl-ldqie"><label for="ldqie-ai-model"><?php esc_html_e('AI model', 'wn-ld-quiz-import-export'); ?></label><i class="fas fa-question"></i><p class="description"><?php esc_html_e('Select the model the provider will use to extract and format the quiz questions.', 'wn-ld-quiz-import-export'); ?></p></th>
					<td><select id="ldqie-ai-model" name="model"></select></td>
				</tr>
				<tr><th class="qst-mrk-tbl-ldqie"><?php esc_html_e('Remove API key', 'wn-ld-quiz-import-export'); ?><i class="fas fa-question"></i><p class="description"><?php esc_html_e('Enable this option to delete the saved key for the selected provider.', 'wn-ld-quiz-import-export'); ?></p></th><td><label><input type="checkbox" name="delete_key" value="1"> <?php esc_html_e('Remove the currently saved key', 'wn-ld-quiz-import-export'); ?></label></td></tr>
			</table>
			<p class="submit"><button type="submit" class="button button-primary ld-qie-button"><?php esc_html_e('Save provider settings', 'wn-ld-quiz-import-export'); ?></button></p>
		</form>
	</section>

	<section class="ldqie-ai-card">
		<h2><?php esc_html_e('1. Upload and analyze', 'wn-ld-quiz-import-export'); ?></h2>
		<div class="ldqie-ai-support-notice">
			<p><strong><?php esc_html_e('Supported source file extensions:', 'wn-ld-quiz-import-export'); ?></strong> PDF, DOCX, TXT, CSV, XLS, XLSX, JPG, JPEG, PNG</p>
			<p><strong><?php esc_html_e('Generated import extensions:', 'wn-ld-quiz-import-export'); ?></strong> XLSX, XLS</p>
			<p><strong><?php esc_html_e('Supported LearnDash types:', 'wn-ld-quiz-import-export'); ?></strong> Single choice, Multiple choice, Free answer, Fill in the blank, Essay/Open answer, Sorting, Matrix Sorting, Assessment</p>
			<p><strong><?php esc_html_e('Supported Advanced Quizzes types:', 'wn-ld-quiz-import-export'); ?></strong> Jumbled Sentence, Swipe, Calculated Formula, Drag-and-Drop Jumbled Sentence, Audio Response <?php echo $ai_settings['advanced_active'] ? esc_html__('(add-on active)', 'wn-ld-quiz-import-export') : esc_html__('(requires the add-on)', 'wn-ld-quiz-import-export'); ?></p>
			<p class="description"><?php esc_html_e('Advanced types use XLSX or XLS so the existing spreadsheet importer creates their required metadata. Format-specific unsupported questions are listed and excluded during review.', 'wn-ld-quiz-import-export'); ?></p>
		</div>
		<form id="ldqie-ai-upload-form" enctype="multipart/form-data">
			<table class="form-table">
				<tr><th class="qst-mrk-tbl-ldqie"><?php esc_html_e('Source document', 'wn-ld-quiz-import-export'); ?><i class="fas fa-question"></i><p class="description"><?php esc_html_e('Select a supported document, spreadsheet or image containing the quiz questions to analyze.', 'wn-ld-quiz-import-export'); ?></p></th><td><input type="file" name="document" required accept=".pdf,.docx,.txt,.csv,.xls,.xlsx,.jpg,.jpeg,.png,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,image/jpeg,image/png"></td></tr>
				<tr><th class="qst-mrk-tbl-ldqie"><?php esc_html_e('Quiz title', 'wn-ld-quiz-import-export'); ?><i class="fas fa-question"></i><p class="description"><?php esc_html_e('Enter a preferred quiz title, or leave it blank so the AI can derive one from the document.', 'wn-ld-quiz-import-export'); ?></p></th><td><input type="text" name="quiz_title" maxlength="200"></td></tr>
				<tr><th class="qst-mrk-tbl-ldqie"><?php esc_html_e('Default points', 'wn-ld-quiz-import-export'); ?><i class="fas fa-question"></i><p class="description"><?php esc_html_e('Set the points assigned to each extracted question when the document does not specify them.', 'wn-ld-quiz-import-export'); ?></p></th><td><input type="number" name="default_points" min="0" max="1000" step="0.5" value="1"></td></tr>
			</table>
			<label class="ldqie-ai-consent"><input type="checkbox" name="consent" value="1" required> <?php esc_html_e('I understand that this document will be sent to the selected AI provider for analysis.', 'wn-ld-quiz-import-export'); ?></label>
			<p class="description"><?php esc_html_e('PDF, DOCX, TXT, CSV, XLS, XLSX, JPG or PNG. Maximum 10 MB, 50 PDF pages and 200 detected questions. Temporary data is deleted within 24 hours.', 'wn-ld-quiz-import-export'); ?></p>
			<p class="submit"><button type="submit" class="button button-primary ld-qie-button"><?php esc_html_e('Analyze document', 'wn-ld-quiz-import-export'); ?></button></p>
		</form>
	</section>

	<section id="ldqie-ai-review" class="ldqie-ai-card" hidden>
		<h2><?php esc_html_e('2. Review questions', 'wn-ld-quiz-import-export'); ?></h2>
		<p><?php esc_html_e('Review is mandatory. Correct any question, option or answer before generating an import template.', 'wn-ld-quiz-import-export'); ?></p>
		<p class="description"><?php esc_html_e('Update quiz metadata here before generating the import template.', 'wn-ld-quiz-import-export'); ?></p>
		<div class="ldqie-ai-quiz-fields">
			<label><?php esc_html_e('Quiz title', 'wn-ld-quiz-import-export'); ?><input id="ldqie-ai-review-title" type="text"></label>
			<label><?php esc_html_e('Passing percentage', 'wn-ld-quiz-import-export'); ?><input id="ldqie-ai-review-pass" type="number" min="0" max="100" value="80"></label>
			<label class="ldqie-ai-rich-label"><?php esc_html_e('Materials', 'wn-ld-quiz-import-export'); ?><textarea id="ldqie-ai-review-materials" class="ldqie-ai-rich-text"></textarea></label>
			<label><?php esc_html_e('Certificate awarded for', 'wn-ld-quiz-import-export'); ?><input id="ldqie-ai-review-certificate-awarded" type="number" min="0" max="100" step="1"></label>
			<label><?php esc_html_e('Course', 'wn-ld-quiz-import-export'); ?><input id="ldqie-ai-review-course" type="text" placeholder="<?php esc_attr_e('Course ID or unique exact title', 'wn-ld-quiz-import-export'); ?>"></label>
			<label><?php esc_html_e('Lesson or topic', 'wn-ld-quiz-import-export'); ?><input id="ldqie-ai-review-lesson-or-topic" type="text" placeholder="<?php esc_attr_e('Lesson/topic ID or unique exact title', 'wn-ld-quiz-import-export'); ?>"></label>
			<label><?php esc_html_e('Certificate', 'wn-ld-quiz-import-export'); ?><input id="ldqie-ai-review-certificate" type="text" placeholder="<?php esc_attr_e('Certificate ID or unique exact title', 'wn-ld-quiz-import-export'); ?>"></label>
		</div>
		<div id="ldqie-ai-import-summary" class="ldqie-ai-summary">
			<div><strong id="ldqie-ai-found-count">0</strong><span><?php esc_html_e('Questions found', 'wn-ld-quiz-import-export'); ?></span></div>
			<div class="is-imported"><strong id="ldqie-ai-import-count">0</strong><span><?php esc_html_e('Will be imported', 'wn-ld-quiz-import-export'); ?></span></div>
			<div class="is-excluded"><strong id="ldqie-ai-excluded-count">0</strong><span><?php esc_html_e('Will be excluded', 'wn-ld-quiz-import-export'); ?></span></div>
		</div>
		<div id="ldqie-ai-excluded-wrap" class="import-excel-page" hidden>
			<h3><?php esc_html_e('Questions not being imported', 'wn-ld-quiz-import-export'); ?></h3>
			<table class="table ld_qie_table widefat striped">
				<thead><tr><th><?php esc_html_e('Question title', 'wn-ld-quiz-import-export'); ?></th><th><?php esc_html_e('Reason', 'wn-ld-quiz-import-export'); ?></th></tr></thead>
				<tbody id="ldqie-ai-excluded-list"></tbody>
			</table>
		</div>
		<div id="ldqie-ai-pagination-top" class="ldqie-ai-pagination"></div>
		<div id="ldqie-ai-questions"></div>
		<div id="ldqie-ai-pagination-bottom" class="ldqie-ai-pagination"></div>
		<button type="button" id="ldqie-ai-add-question" class="button button-secondary ld-qie-button"><?php esc_html_e('Add question', 'wn-ld-quiz-import-export'); ?></button>
	</section>

	<section id="ldqie-ai-generate" class="ldqie-ai-card" hidden>
		<h2><?php esc_html_e('3. Generate an existing import template', 'wn-ld-quiz-import-export'); ?></h2>
		<label for="ldqie-ai-output"><?php esc_html_e('Output format', 'wn-ld-quiz-import-export'); ?></label>
		<select id="ldqie-ai-output">
			<option value="xlsx">XLSX</option>
			<option value="xls">XLS</option>
		</select>
		<p class="description"><?php esc_html_e('The counts and exclusions above update for the selected output format.', 'wn-ld-quiz-import-export'); ?></p>
		<button type="button" id="ldqie-ai-generate-button" class="button button-primary ld-qie-button"><?php esc_html_e('Validate and generate', 'wn-ld-quiz-import-export'); ?></button>
		<button type="button" id="ldqie-ai-import-now" class="button button-primary ld-qie-button"><?php esc_html_e('Generate and import quiz now', 'wn-ld-quiz-import-export'); ?></button>
		<div id="ldqie-ai-download" hidden></div>
	</section>
</div>
