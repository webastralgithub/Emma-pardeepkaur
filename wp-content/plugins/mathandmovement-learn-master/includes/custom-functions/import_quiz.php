<?php
global $wpdb;

function get_url($insert_image3)
{
	global $wpdb;
	$query = $wpdb->prepare(
		"SELECT *
		FROM {$wpdb->posts}
		WHERE post_type = 'attachment'
		AND guid LIKE %s",
		'%' . $wpdb->esc_like($insert_image3) . '%'
	);

	$results = $wpdb->get_results($query);

	if (count($results) === 0) {

		$insert_image_no_extension = pathinfo($insert_image3, PATHINFO_FILENAME);

		$query_no_extension = $wpdb->prepare(
			"SELECT * FROM {$wpdb->posts} WHERE post_type = 'attachment' AND (post_title = %s OR post_title = %s)",
			$insert_image3,
			$insert_image_no_extension
		);

		$results_no_extension = $wpdb->get_results($query_no_extension);

		if ($results_no_extension) {
			$url = $results_no_extension[0]->guid;
		} else {
			$url = NULL;
		}
	} else {
		$url = $results[0]->guid;
	}
	return $url;
}

$h5p_table_content = $wpdb->prefix . "h5p_contents";
$h5p_table_events = $wpdb->prefix . "h5p_events";


$importMessage = '';
$fileName = '';

if (isset($_POST['import_quiz_btn'])) {

	$fileName = $_FILES['import_csv']['name'];
	$extension = pathinfo($_FILES['import_csv']['name'], PATHINFO_EXTENSION);
	if (!empty($_FILES['import_csv']['name']) && $extension == 'csv') {

		$csvFile = fopen($_FILES['import_csv']['tmp_name'], 'r');

		fgetcsv($csvFile);
   
		while (($csvData = fgetcsv($csvFile, 10000, ",")) !== FALSE) {
         //echo"<pre>"; print_r($csvFile); echo"</pre>"; die('test'); 
			if($_POST['assessment_type'] == 'Question of the day'){    
			    
           //  echo 'assessment_type';
         
				$title = $csvData[0];
				$question_type = $csvData[1];
				$question = str_replace('@', "*", $csvData[2]);
				$image = $csvData[3];
				$csv_tags = $csvData[4];
				$csv_catgeories = $csvData[5];
			    $description = $csvData[6];			    
				$answer_options = $csvData[7];
				$correct_answer = $csvData[8];
				$assessment_type = $csvData[9];				
				$grade = strtolower(trim($csvData[10]));
				$course_id = strtolower(trim($csvData[11]));
				$concept_id = (int)(trim($csvData[12]));

			}else{
			  
				$title = $csvData[0];
				$question_type = $csvData[1];
				$question = str_replace('@', "*", $csvData[2]);
				$image = $csvData[3];
				$csv_tags = $csvData[4];
				$description = $csvData[5];			    
				$answer_options = $csvData[6];
				$correct_answer = $csvData[7];
				$assessment_type = $csvData[8];				
				$grade = strtolower(trim($csvData[9]));
				$course_id = strtolower(trim($csvData[10]));
				$concept_id = (int)(trim($csvData[11]));

			}
			
			$created_at = date("Y-m-d H:i:s");

			$current_user_id = get_current_user_id();

			//$title = $csvData[0];

			/****** Mulitple choice library ********/
			$multiple_choice_library_id = 5;
			$multiple_choice_library_version = 1.16;
			$multiple_choice_library_name = "H5P.MultiChoice";


			/****** Fill in the Blanks Library ********/
			$fill_inthe_blanks_library_id = 11;
			$fill_inthe_blanks_library_version = 1.14;
			$fill_inthe_blanks_library_name = "H5P.Blanks";

			$current_timestamp = time();

			$slug = str_replace(" ", "-", $title);

			$assessment_type = strtolower(trim($assessment_type));

			$insert_image = str_replace(" ", "-", $image);
			$insert_image2 = str_replace("(", "", $insert_image);
			$insert_image3 = str_replace(")", "", $insert_image2);

			$upload_directory_url = wp_upload_dir();
			$baseurl = $upload_directory_url['baseurl'];

			if(!$insert_image3){
				$question_image = 'QOTD_student.png';
			}else{
				$question_image = $insert_image3;
			}
			/*** TO ENABLE THE CHECK QUESTION BUTTON FOR THE QOTD QUESTIONS ONLY ***/

			$enableCheckButton = ($assessment_type == 'ques-of-day') ? true : false;
			$autoCheck = ($assessment_type == 'ques-of-day') ? false : true;


			if ($question_type == "fill in the blanks") {

				$selected_library_id = $fill_inthe_blanks_library_id;
				$selected_library_version = $fill_inthe_blanks_library_version;
				$selected_library_name = $fill_inthe_blanks_library_name;

				$question_data_param = json_encode([
					"media" => [
						"type" => [
							"params" => [
								"decorative" => false,
								"contentName" => "Image",
								"file" => [
									"path" => "images/" . $question_image,
									"mime" => "image/jpeg",
									"copyright" => [
										"license" => "U"
									],
									"width" => 300,
									"height" => 200
								],
								"alt" => $title
							],
							"library" => "H5P.Image 1.1",
							"subContentId" => "c2fa2b40-26d3-40e8-8c7f-725c3f0c2f79",
							"metadata" => [
								"contentType" => "Image",
								"license" => "U",
								"title" => "Untitled Image",
								"authors" => [],
								"changes" => []
							]
						],
						"disableImageZooming" => true
					],
					"text" => $description,
					"overallFeedback" => [
						[
							"from" => 0,
							"to" => 100,
							"feedback" => "100"
						]
					],
					"showSolutions" => "Show solution",
					"tryAgain" => "Retry",
					"checkAnswer" => "Submit",
					"submitAnswer" => "Submit",
					"notFilledOut" => "Please fill in all blanks to view solution",
					"answerIsCorrect" => ":ans is correct",
					"answerIsWrong" => ":ans is wrong",
					"answeredCorrectly" => "Answered correctly",
					"answeredIncorrectly" => "Answered incorrectly",
					"solutionLabel" => "Correct answer:",
					"inputLabel" => "Blank input @num of @total",
					"inputHasTipLabel" => "Tip available",
					"tipLabel" => "Tip",
					"behaviour" => [
						"enableRetry" => false,
						"enableSolutionsButton" => false,
						"enableCheckButton" => $enableCheckButton,
						"autoCheck" => $autoCheck,
						"caseSensitive" => true,
						"showSolutionsRequiresInput" => true,
						"separateLines" => false,
						"confirmCheckDialog" => false,
						"confirmRetryDialog" => false,
						"acceptSpellingErrors" => false
					],
					"scoreBarLabel" => "You got :num out of :total points",
					"a11yCheck" => "Check the answers. The responses will be marked as correct, incorrect, or unanswered.",
					"a11yShowSolution" => "Show the solution. The task will be marked with its correct solution.",
					"a11yRetry" => "Retry the task. Reset all responses and start the task over again.",
					"a11yCheckingModeHeader" => "Checking mode",
					"confirmCheck" => [
						"header" => "Finish ?",
						"body" => "Are you sure you wish to finish ?",
						"cancelLabel" => "Cancel",
						"confirmLabel" => "Finish"
					],
					"confirmRetry" => [
						"header" => "Retry ?",
						"body" => "Are you sure you wish to retry ?",
						"cancelLabel" => "Cancel",
						"confirmLabel" => "Confirm"
					],
					"questions" => ["<p>$question</p>"]
				]);



				$filtered_data = json_encode([
					"media" => [
						"type" => [
							"params" => [
								"decorative" => false,
								"contentName" => "Image",
								"file" => [
									"path" => "images/" . $question_image,
									"mime" => "image/jpeg",
									"copyright" => [
										"license" => "U"
									],
									"width" => 300,
									"height" => 200
								],
								"alt" => $title
							],
							"library" => "H5P.Image 1.1",
							"subContentId" => "c2fa2b40-26d3-40e8-8c7f-725c3f0c2f79",
							"metadata" => [
								"contentType" => "Image",
								"license" => "U",
								"title" => "Untitled Image"
							]
						],
						"disableImageZooming" => true
					],
					"text" => $description,
					"overallFeedback" => [
						[
							"from" => 0,
							"to" => 100,
							"feedback" => "100"
						]
					],
					"showSolutions" => "Show solution",
					"tryAgain" => "Retry",
					"checkAnswer" => "Submit",
					"submitAnswer" => "Submit",
					"notFilledOut" => "Please fill in all blanks to view solution",
					"answerIsCorrect" => ":ans is correct",
					"answerIsWrong" => ":ans is wrong",
					"answeredCorrectly" => "Answered correctly",
					"answeredIncorrectly" => "Answered incorrectly",
					"solutionLabel" => "Correct answer:",
					"inputLabel" => "Blank input @num of @total",
					"inputHasTipLabel" => "Tip available",
					"tipLabel" => "Tip",
					"behaviour" => [
						"enableRetry" => false,
						"enableSolutionsButton" => false,
						"enableCheckButton" => $enableCheckButton,
						"autoCheck" => $autoCheck,
						"caseSensitive" => true,
						"showSolutionsRequiresInput" => true,
						"separateLines" => false,
						"confirmCheckDialog" => false,
						"confirmRetryDialog" => false,
						"acceptSpellingErrors" => false
					],
					"scoreBarLabel" => "You got :num out of :total points",
					"a11yCheck" => "Check the answers. The responses will be marked as correct, incorrect, or unanswered.",
					"a11yShowSolution" => "Show the solution. The task will be marked with its correct solution.",
					"a11yRetry" => "Retry the task. Reset all responses and start the task over again.",
					"a11yCheckingModeHeader" => "Checking mode",
					"confirmCheck" => [
						"header" => "Finish ?",
						"body" => "Are you sure you wish to finish ?",
						"cancelLabel" => "Cancel",
						"confirmLabel" => "Finish"
					],
					"confirmRetry" => [
						"header" => "Retry ?",
						"body" => "Are you sure you wish to retry ?",
						"cancelLabel" => "Cancel",
						"confirmLabel" => "Confirm"
					],
					"questions" => ["<p>$question</p>"]
				]);
			}


			/************ Mulitple choice questions **************/
			if ($question_type == "multiple choice") {

				$selected_library_id = $multiple_choice_library_id;
				$selected_library_version = $multiple_choice_library_version;
				$selected_library_name = $multiple_choice_library_name;


				$csv_options_data = explode(",", 
					$answer_options);
				$answers = array();
				foreach ($csv_options_data as $key => $single_option) {

					$single_option = trim($single_option);
    
					// Check if this option is the correct answer
					$correct_ans = ($single_option == $correct_answer);
					
					// if ($single_option == $csvData[7]) {
					// 	$correct_ans = true;
					// } else {
					// 	$correct_ans = false;
					// }
					$array = [
						"correct" => $correct_ans,
						"tipsAndFeedback" => [
							"tip" => "",
							"chosenFeedback" => "",
							"notChosenFeedback" => ""
						],
						"text" => "<div>" . $single_option . "</div>"
					];
					array_push($answers, $array);
				}

				$question_data_param = json_encode([
					"media" => [
						"type" => [
							"params" => [
								"decorative" => false,
								"contentName" => "Image",
								"file" => [
									"path" => "images/" . $question_image,
									"mime" => "image/jpeg",
									"copyright" => [
										"license" => "U"
									],
									"width" => 300,
									"height" => 200
								],
								"alt" => $title
							],
							"library" => "H5P.Image 1.1",
							"subContentId" => "1706aa4c-4205-4789-bdd8-d3362f051512",
							"metadata" => [
								"contentType" => "Image",
								"license" => "U",
								"title" => "Untitled Image",
								"authors" => [],
								"changes" => []
							]
						],
						"disableImageZooming" => true
					],
					"answers" => $answers,
					"text" => $description,
					"overallFeedback" => [
						[
							"from" => 0,
							"to" => 100,
							"feedback" => "100"
						]
					],
					"behaviour" => [
						"enableRetry" => false,
						"enableSolutionsButton" => false,
						"enableCheckButton" => $enableCheckButton,
						"type" => "auto",
						"singlePoint" => false,
						"randomAnswers" => false,
						"showSolutionsRequiresInput" => true,
						"confirmCheckDialog" => false,
						"confirmRetryDialog" => false,
						"autoCheck" => $autoCheck,
						"passPercentage" => 100,
						"showScorePoints" => false
					],
					"UI" => [
						"checkAnswerButton" => "Submit",
						"submitAnswerButton" => "Submit",
						"showSolutionButton" => "Show solution",
						"tryAgainButton" => "Retry",
						"tipsLabel" => "Show tip",
						"scoreBarLabel" => "You got :num out of :total points",
						"tipAvailable" => "Tip available",
						"feedbackAvailable" => "Feedback available",
						"readFeedback" => "Read feedback",
						"wrongAnswer" => "Wrong answer",
						"correctAnswer" => "Correct answer",
						"shouldCheck" => "Should have been checked",
						"shouldNotCheck" => "Should not have been checked",
						"noInput" => "Please answer before viewing the solution",
						"a11yCheck" => "Check the answers. The responses will be marked as correct, incorrect, or unanswered.",
						"a11yShowSolution" => "Show the solution. The task will be marked with its correct solution.",
						"a11yRetry" => "Retry the task. Reset all responses and start the task over again."
					],
					"confirmCheck" => [
						"header" => "Finish ?",
						"body" => "Are you sure you wish to finish ?",
						"cancelLabel" => "Cancel",
						"confirmLabel" => "Finish"
					],
					"confirmRetry" => [
						"header" => "Retry ?",
						"body" => "Are you sure you wish to retry ?",
						"cancelLabel" => "Cancel",
						"confirmLabel" => "Confirm"
					],
					"question" => "<p>" . htmlentities($question) . "</p>"
				]);



				$filtered_data = json_encode([
					"media" => [
						"type" => [
							"params" => [
								"decorative" => false,
								"contentName" => "Image",
								"file" => [
									"path" => "images/" . $question_image,
									"mime" => "image/jpeg",
									"copyright" => [
										"license" => "U"
									],
									"width" => 300,
									"height" => 200
								],
								"alt" => $title
							],
							"library" => "H5P.Image 1.1",
							"subContentId" => "1706aa4c-4205-4789-bdd8-d3362f051512",
							"metadata" => [
								"contentType" => "Image",
								"license" => "U",
								"title" => "Untitled Image",
								"authors" => [],
								"changes" => []
							]
						],
						"disableImageZooming" => true
					],
					"answers" => $answers,
					"text" => $description,
					"overallFeedback" => [
						[
							"from" => 0,
							"to" => 100,
							"feedback" => "100"
						]
					],
					"behaviour" => [
						"enableRetry" => false,
						"enableSolutionsButton" => false,
						"enableCheckButton" => $enableCheckButton,
						"type" => "auto",
						"singlePoint" => false,
						"randomAnswers" => false,
						"showSolutionsRequiresInput" => true,
						"confirmCheckDialog" => false,
						"confirmRetryDialog" => false,
						"autoCheck" => $autoCheck,
						"passPercentage" => 100,
						"showScorePoints" => false
					],
					"UI" => [
						"checkAnswerButton" => "Submit",
						"submitAnswerButton" => "Submit",
						"showSolutionButton" => "Show solution",
						"tryAgainButton" => "Retry",
						"tipsLabel" => "Show tip",
						"scoreBarLabel" => "You got :num out of :total points",
						"tipAvailable" => "Tip available",
						"feedbackAvailable" => "Feedback available",
						"readFeedback" => "Read feedback",
						"wrongAnswer" => "Wrong answer",
						"correctAnswer" => "Correct answer",
						"shouldCheck" => "Should have been checked",
						"shouldNotCheck" => "Should not have been checked",
						"noInput" => "Please answer before viewing the solution",
						"a11yCheck" => "Check the answers. The responses will be marked as correct, incorrect, or unanswered.",
						"a11yShowSolution" => "Show the solution. The task will be marked with its correct solution.",
						"a11yRetry" => "Retry the task. Reset all responses and start the task over again."
					],
					"confirmCheck" => [
						"header" => "Finish ?",
						"body" => "Are you sure you wish to finish ?",
						"cancelLabel" => "Cancel",
						"confirmLabel" => "Finish"
					],
					"confirmRetry" => [
						"header" => "Retry ?",
						"body" => "Are you sure you wish to retry ?",
						"cancelLabel" => "Cancel",
						"confirmLabel" => "Confirm"
					],
					"question" => "<p>" . htmlentities($question) . "</p>"
				]);

			}

			$query1 = $wpdb->prepare(
				"INSERT INTO `$h5p_table_content` (
					`created_at`, 
					`updated_at`, 
					`user_id`, 
					`title`, 
					`library_id`, 
					`parameters`, 
					`filtered`, 
					`slug`, 
					`embed_type`, 
					`disable`, 
					`content_type`, 
					`authors`, 
					`source`, 
					`year_from`, 
					`year_to`, 
					`license`, 
					`license_version`, 
					`license_extras`, 
					`author_comments`, 
					`changes`, 
					`default_language`, 
					`a11y_title`
				) VALUES (
					%s, %s, %d, %s, %d, %s, %s, %s, %s, %d, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s
				)",
				$created_at,
				$created_at,
				$current_user_id,
				$title,
				$selected_library_id,
				$question_data_param,
				$filtered_data,
				$slug,
				'div',
				0,
				null,
				'[]',
				null,
				null,
				null,
				'U',
				null,
				null,
				null,
				'[]',
				null,
				null
			);

			$wpdb->query($query1);

			$content_id = $wpdb->insert_id;
			$current_dir = dirname(__FILE__);
			$root_directory = substr($current_dir, 0, strpos($current_dir, "wp-content"));


			// $url = get_url($question_image);


			// if($url === NULL){
			// 	$insert_image3_without_scaled = str_replace('-scaled', '', $question_image);
			// 	$url = get_url($insert_image3_without_scaled);
			// }
			
			// $data = file_get_contents($url);

			$url = get_url($question_image);

			if (empty($url)) {
				$insert_image3_without_scaled = str_replace('-scaled', '', $question_image);
				$url = get_url($insert_image3_without_scaled);
			}

			// ✅ Guard against still-empty URL after both attempts
			if (empty($url)) {
				error_log("import_quiz: Could not resolve URL for image: " . $question_image);
				// Skip this image or handle the error gracefully
				continue; // or return / throw, depending on your context
			}

			$data = file_get_contents($url);
			
			if (!file_exists($root_directory . "/wp-content/uploads/h5p/content/" . $content_id)) {
				mkdir($root_directory . "/wp-content/uploads/h5p/content/" . $content_id);
				mkdir($root_directory . "/wp-content/uploads/h5p/content/" . $content_id . "/images");
			}
			$new = $root_directory . "/wp-content/uploads/h5p/content/" . $content_id . "/images/" . $question_image;
			file_put_contents($new, $data);


			$query2 = "INSERT INTO `" . $h5p_table_events . "` (`id`, `user_id`, `created_at`, `type`, `sub_type`, `content_id`, `content_title`, `library_name`, `library_version`) VALUES (NULL, '" . $current_user_id . "', '" . $current_timestamp . "', 'content', 'create', '" . $content_id . "', '" . $title . "', '" . $selected_library_name . "', '" . $selected_library_version . "')";


			$wpdb->query($query2);

			/******************* Mat(s)/ Tags *******************/
			$tags_table = $wpdb->prefix . "h5p_tags";
			$tags_assignment_table = $wpdb->prefix . "h5p_contents_tags";

			$csv_tags_array = explode(",", $csv_tags);

			foreach ($csv_tags_array as $key => $single_tag_name) {
				$check_tag_sql = $wpdb->get_row("SELECT * FROM " . $tags_table . " WHERE name = '" . $single_tag_name . "'");

				if (empty($check_tag_sql)) {
					$insert_tag_sql = $wpdb->query("INSERT INTO " . $tags_table . " (name)VALUES('" . $single_tag_name . "')");

					$inserted_tag_id = $wpdb->insert_id;

					$assign_new_tag = $wpdb->query("INSERT INTO " . $tags_assignment_table . " (content_id, tag_id)VALUES(" . $content_id . " ," . $inserted_tag_id . ")");
				}

				if (!empty($check_tag_sql)) {
					$assign_existing_tag = $wpdb->query("INSERT INTO " . $tags_assignment_table . " (content_id, tag_id)VALUES(" . $content_id . " ," . $check_tag_sql->id . ")");
				}
			}



			/******************* Categories *******************/

			if($csv_catgeories){

				$categories_table = $wpdb->prefix . "custom_h5p_categories";
				$categories_assignment_table = $wpdb->prefix . "h5p_contents_categories";

				$csv_categories_array = explode(",", $csv_categories);

				//foreach ($csv_categories_array as $key => $single_category_name) {
					$check_categories_sql = $wpdb->get_row("SELECT * FROM " . $categories_table . " WHERE name = '" . $csv_catgeories . "'");

					if (empty($check_categories_sql)) {
						$insert_category_sql = $wpdb->query("INSERT INTO " . $categories_table . " (name)VALUES('" . $csv_catgeories . "')");

						$inserted_category_id = $wpdb->insert_id;

						$assign_new_category = $wpdb->query("INSERT INTO " . $categories_assignment_table . " (content_id, category_id)VALUES(" . $content_id . " ," . $inserted_category_id . ")");
					}

					if (!empty($check_categories_sql)) {
						$assign_existing_catgeory = $wpdb->query("INSERT INTO " . $categories_assignment_table . " (content_id, category_id)VALUES(" . $content_id . " ," . $check_categories_sql->id . ")");
					}

			}
			
			//}


			/************** ASSIGN META DATA TO THE ASSESSMENT ******************/

			if ($assessment_type == 'pre-post' || $assessment_type == 'beg-mid-end' || $assessment_type == 'ques-of-day') {
				$assessment_metadata_table = $wpdb->prefix . "custom_h5p_questions_metadata";


				if ($assessment_type == 'pre-post') {
					$data_to_insert = array(
						array($content_id, 'assessment_type', $assessment_type),
						array($content_id, 'course_id', $course_id),
						array($content_id, 'concept_id', $concept_id),
					);
				} elseif ($assessment_type == 'beg-mid-end' || $assessment_type == 'ques-of-day') {
					$data_to_insert = array(
						array($content_id, 'assessment_type', $assessment_type),
						array($content_id, 'grade', $grade),
					);
				}

				$placeholders = implode(', ', array_fill(0, count($data_to_insert), '(%d, %s, %s)'));

				$sql = $wpdb->prepare(
					"INSERT INTO $assessment_metadata_table (content_id, meta_key, meta_value) VALUES $placeholders",
					...array_reduce($data_to_insert, 'array_merge', array())
				);

				$inserted_rows = $wpdb->query($sql);

				if ($inserted_rows === false) {
					$error_message = $wpdb->last_error;
					throw new Exception("Error inserting data into the database: $error_message");
				}else{
					$importMessage = 'Successfully Imported!';
				}
			}
		}
	}else{
		$importMessage = 'Error: Please upload a valid CSV file.';
	}
}
?>

<script>
    function updateFileName() {
        const fileInput = document.getElementById('file-input');
        const fileNameDisplay = document.getElementById('file-name');
        // Display the selected file name
        fileNameDisplay.textContent = fileInput.files.length > 0 ? fileInput.files[0].name : '';
    }
</script>


<style type="text/css">
	input.import_quiz_btn {
		height: 40px;
		width: 110px;
		font-size: 16px;
		background: grey;
		border: none;
		color: #ffff;
		font-weight: 700;
		margin-top: 20px;
		cursor: pointer;
	}

	input.import_quiz_btn:hover {
		background: #808080cc;
	}

	.custom_import_quiz_main {
		margin-top: 10px;
	}

	.header_import_quiz {
		display: flex;
		align-items: center;
		justify-content: space-between;
	}

	.header_import_quiz_content {
		padding-right: 40px;
	}

	.header_import_quiz_content p {
		font-size: 18px;
		font-weight: 600;
	}

	.header_import_quiz img {
		width: 100%;
	}

	.header_import_quiz a {
		width: 10%;
	}

	.custom_import_quiz_main .inner-content {
		text-align: center;
	}

	.custom_import_quiz_main .inner-content .heading h2 {
		font-size: 26px;
		color: #FFF;
		text-align: start;
	}

	.custom_import_quiz_main .inner-content form input.import_with_csv {
		display: inline-block;
		width: 16%;
	}

	.custom_import_quiz_main .inner-content form input.import_with_csv {
		padding: 20px 20px;
		width: 200px;
		position: relative;
		/* opacity: 0; */
		z-index: 1;
		background-color: transparent;
	}

	.custom_import_quiz_main .inner-content form input.import_with_csv::before {
		position: absolute;
		content: "Choose file";
		background-color: #ffd400;
		width: 100%;
		height: 100%;
		top: 0;
		left: 0;
		border-radius: 16px;
		color: #fff;
		z-index: 99999;
		display: flex;
		justify-content: center;
		align-items: center;
		font-size: 18px;
		font-weight: 600;
	}

	.custom_import_quiz_main .inner-content input.import_quiz_btn {
		border-radius: 7px;
		background-color: #f26c6c;
	}

	.custom_import_quiz_main .inner-content input.import_quiz_btn:hover {
		background-color: #c74b4b;
		transition: all 0.5s;
	}

	.custom_import_quiz_main .heading {
		background: linear-gradient(347deg, rgba(242, 108, 108, 1) 14%, rgba(242, 108, 108, 1) 20%, rgba(251, 205, 15, 1) 19%, rgba(251, 205, 15, 1) 32%, rgba(239, 198, 26, 1) 33%, rgba(68, 98, 173, 1) 32%);
		padding: 40px 40px 30px;
		border-radius: 18px;
		margin-bottom: 30px;
		margin-top: 0px;
	}


	@media (max-width:600px) {
		.header_import_quiz a {
			width: 20%;
		}

		.header_import_quiz_content {
			padding-right: 20px;
			width: 70%;
		}

		.header_import_quiz_content p {
			font-size: 14px;
		}
	}
</style>
<div class="custom_import_quiz_main">
	<div class="inner-content">
		<div class="heading">
			<h2>Import Your Assessment to H5P</h2>
		</div>

		<form method="post" action='<?= $_SERVER['REQUEST_URI']; ?>' enctype='multipart/form-data'>
			<select name="assessment_type" required>
				<option value="">Select Assessment Type</option>
				<option name="qotd">Question of the day</option>
				<option name="grade_level">Grade level Assessment</option>
				<option name="pre_post">Pre-Post Assessment</option>
			</select>
			<br><br>
			<input type="file" name="import_csv" class="import_with_csv" id="file-input" onchange="updateFileName()" required>
			<br>
			<span id="file-name"><?php echo $fileName; ?></span>
			<br>
			<input type="submit" name="import_quiz_btn" value="Import" class="import_quiz_btn">
		</form>
		<br>

		<?php if ($importMessage): ?>
            <div class="import-message"><?php echo $importMessage; ?></div>
        <?php endif; ?>

	</div>
</div>


