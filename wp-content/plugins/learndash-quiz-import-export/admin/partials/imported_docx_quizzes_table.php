<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div id="ld_qie_loader_spinner" style="display: none;">
    <div class="ld_qie_spinner"></div>
</div>

<div class="quiz-alert alert-success" style="display:none;"></div>
<div class="quiz-alert alert-error" style="display:none;"></div>

<div class="import-para">
    <div class="inner-div" style="flex-direction: column;">
        <p>Select the quiz you want to import questions or answers into, or <a target="_blank" href='<?php echo esc_url( admin_url("post-new.php?post_type=" . learndash_get_post_type_slug("quiz")) ); ?>'>create a new quiz here</a>.</p>
        <select name="quiz-select" id="quiz-select" class="ld_qie_admin_input ld_qie_select2" style="width: 300px !important;">
            <option value="none">Select Quiz</option>
        </select>

    </div>

    <div class="inner-div">
        <p>Show the same message for incorrect answer</p>
        <label for="ld_qie_publish_quiz_on_import">
            <input name="ld_qie_settings[publish_quiz_on_import]" type="checkbox" id="ld_quiz_check" value="1">
        </label>
    </div>
    <div class="inner-div">
        <p>Points for the correct answer</p>
        <input min="0"  type="number" name="points_number" id="point_number_quiz">
    </div>
    <!-- <tr> -->
    <!-- <th scope="row" class="qst-mrk-tbl-ldqie">Publish quiz on import                    <i class="fas fa-question"></i> -->
    <!-- <p class="description">If checked quizzes will be published immediately on import, uncheck will keep quiz status as pending.</p> -->
    <!-- </th>
                    <td>  -->
    <!-- <fieldset>
                            <legend class="screen-reader-text">
                                <span>Publish quiz on import?</span>
                            </legend>
                            <label for="ld_qie_publish_quiz_on_import">
                                <input name="ld_qie_settings[publish_quiz_on_import]" type="checkbox" id="ld_qie_publish_quiz_on_import" value="1">
								Yes                            </label>
                            
                        </fieldset> -->
    <!-- </td>
                </tr> -->
    <div class="submit">
        <button class="btn btn-primary upload-docx-quizzes">Upload Quizzes</button>
    </div>
    <input type="hidden" id="ld_qie_setting_quiz_post_id" value="">

    <div class="ld-qie-log-progress" style="display: none;">
        <div id="ld_qie_progress">
            <div id="ld_qie_bar" style="width: 0%;"><span>0%</span></div>
        </div>
        <div id="ld_qie_import_logs">
            <p>Importing Quizzes...</p>
        </div>
    </div>
</div>