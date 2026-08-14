<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="wn_wrap ld-quiz-import-panel">
    <!-- Start: Import message -->
	<div id="ld_qie_import_messages"></div>
    <!-- End: Import message -->
    <!-- Start: Content wrap -->
    <div id="ld_qie_content_wrap">
        <!-- Start: Spinner -->
        <div id="ld_qie_loader_spinner" style="display: none;">
			<div class="ld_qie_spinner"></div>
		</div>
		<!-- End: Spinner -->
        <!-- Start: Upload file form-->
        <form id="ld_qie_upload_file_form" action="" method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" id="ld_qie_action" value="ld_qie_get_quizzes_list">
            <input type="hidden" name="ld_qie_ajax_nonce" value="<?php echo esc_attr( wp_create_nonce( 'ld-qie-ajax-nonce' ) ); ?>">
		    <div id="ld_qie_import_step1">
                <div><strong><i><?php esc_html_e( "Please select Microsoft Excel file (XLS/XLSX) to import", "wn-ld-quiz-import-export" ); ?></i></strong></div>
                <div class="import-excel-page">
                    <div class="content">
                        <div class="box">
                            <div class="box-lsdie-main">
                                <input type="file" id="ldqie_import_file" name="ldqie_import_file" class="inputfile inputfile-6" accept=".xls, .xlsx, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" />
                                <label for="ldqie_import_file">
                                    <strong>
                                        <svg xmlns='http://www.w3.org/2000/svg' width='20' height='17'
                                            viewBox='0 0 20 17'>
                                            <path d='M10 0l-5.2 4.9h3.3v5.1h3.8v-5.1h3.3l-5.2-4.9zm9.3 11.5l-3.2-2.1h-2l3.4 2.6h-3.5c-.1 0-.2.1-.2.1l-.8 2.3h-6l-.8-2.2c-.1-.1-.1-.2-.2-.2h-3.6l3.4-2.6h-2l-3.2 2.1c-.4.3-.7 1-.6 1.5l.6 3.1c.1.5.7.9 1.2.9h16.3c.6 0 1.1-.4 1.3-.9l.6-3.1c.1-.5-.2-1.2-.7-1.5z'/>
                                        </svg>
                                        <?php esc_html_e('Browse', 'wn-ld-quiz-import-export'); ?>
                                    </strong>
                                    <span></span>
                                </label>
                            </div>
                            <div class="submit" style="text-align: center;">
                                <button class="button button-primary ld-qie-button" type="submit" name="import-btn"><?php esc_html_e('Next','wn-ld-quiz-import-export'); ?> <span class="dashicons dashicons-arrow-right-alt2 no-left-margin"></span></button>
                            </div>
                        </div>
                    </div>
                </div>
		    </div>
        </form>
        <!-- End: Upload file form-->
        <!-- End: Import quiz form-->
        <form id="ld_qie_import_quizzes_form" action="" method="post">
            <input type="hidden" name="action" value="ld_qie_submit_quizzes_data">
            <input type="hidden" name="ld_qie_ajax_nonce" value="<?php echo esc_attr( wp_create_nonce( 'ld-qie-ajax-nonce' ) ); ?>">
            <!-- Start: Quiz table listing -->    
            <div id="ld_qie_import_step2" style="display: none;">
                <div id="ld_qie_quiz_listing_table"></div>
                <div class="submit" style="text-align: center;">
                    <?php if ( $this->options['import_existing_questions'] ): ?>
                        <button class="button button-primary ld-qie-button" id="ld_qie_step3_button"><?php esc_html_e('Next', 'wn-ld-quiz-import-export'); ?> <span class="dashicons dashicons-arrow-right-alt2 no-left-margin"></span></button>
                    <?php else: ?>
                        <button class="button button-primary ld-qie-button ld_qie_import_quizzes_button"><span class="dashicons dashicons-upload"></span> <?php echo esc_html( __('Upload','wn-ld-quiz-import-export') . ' ' . learndash_get_custom_label('Quizzes') ); ?></button>
                    <?php endif; ?>
                    <button class="button button-secondary ld-qie-button ld_qie_cancel_import_button"><span class="dashicons dashicons-dismiss"> </span> <?php esc_html_e( 'Cancel', 'wn-ld-quiz-import-export' ); ?></button>
                </div>
            </div>
            <!-- End: Quiz table listing -->
            <!-- Start: Add existing questions -->
            <?php if ( $this->options['import_existing_questions'] ): ?>
            <div id="ld_qie_import_step3" style="display: none;">
                <h2><?php echo esc_html( sprintf(__( 'Attach existing %s to %s', 'wn-ld-quiz-import-export' ), learndash_get_custom_label('questions'), learndash_get_custom_label('quizzes')) ); ?></h2>
                <div id="ld_qie_search_box">
                    <select id="ld_qie_question_search" data-placeholder="<?php echo esc_attr( sprintf(__('Type %s title to search', 'wn-ld-quiz-import-export'), learndash_get_custom_label_lower('question')) ); ?>" name="selected_question_ids"></select>
                    <input type="hidden" id="ld_qie_selected_question_id" value="">
                    <button id="ld_qie_add_question_button" class="button button-primary ld_qie_float_right"><?php echo esc_html( sprintf(__('Add %s', 'wn-ld-quiz-import-export'), learndash_get_custom_label('Question')) ); ?></button>
                </div>
                    <p class="description"><?php echo esc_html( sprintf(__('Search and select %s and click "Add %s" button.', 'wn-ld-quiz-import-export'), learndash_get_custom_label_lower('question'), learndash_get_custom_label('Question')) ); ?></p>
                <?php $shared_question_default_message = sprintf(__('No %s are selected', 'wn-ld-quiz-import-export'),learndash_get_custom_label_lower('questions')); ?>
                <div class="import-excel-page">
                    <div id="add_questions_table" class="content-full" data-default_message="<?php echo esc_attr( $shared_question_default_message ); ?>">
                        <div class="ld_qie_shared_question_default_message"><?php echo esc_html( $shared_question_default_message ); ?></div>
                    </div>
                    <div class="ld_qie_clear"></div>
                </div>
                <div class="submit">
                    <button class="button button-primary ld-qie-button ld_qie_import_quizzes_button"><span class="dashicons dashicons-upload"></span> <?php echo esc_html( __('Upload', 'wn-ld-quiz-import-export') . ' ' . learndash_get_custom_label('Quizzes') ); ?></button>
                    <button class="button button-secondary ld-qie-button" id="ld_qie_step2_button"><span class="dashicons dashicons-arrow-left-alt2"></span> <?php esc_html_e( 'Back', 'wn-ld-quiz-import-export' ); ?></button>
                    <button class="button button-secondary ld-qie-button ld_qie_cancel_import_button"><span class="dashicons dashicons-dismiss"> </span><?php esc_html_e( "Cancel", 'wn-ld-quiz-import-export'); ?></button>
                </div>
            </div>
            <!-- End: Add existing questions -->
            <?php endif; ?>
        </form>
        <!-- End: Import quiz form-->
        <!-- Start: Import progress -->
        <div id="ld_qie_import_step4" style="display: none;" data-start_message="<?php echo esc_attr( sprintf(__('Importing %s...', 'wn-ld-quiz-import-export'), learndash_get_custom_label('Quizzes')) );?>" data-end_message="<?php esc_attr_e('Import Complete!', 'wn-ld-quiz-import-export');?>">
            <div id="ld_qie_progress">
                <div id="ld_qie_bar" style="width: 0%;">0%</div>
            </div>
            <div id="ld_qie_import_logs">
                <p><?php echo esc_html( sprintf(__('Importing %s...', 'wn-ld-quiz-import-export'), learndash_get_custom_label_lower('quizzes')) );?></p>
            </div>
            <hr>
            <div class="submit" style="text-align: center;">
                <button class="button button-secondary ld-qie-button ld_qie_cancel_import_button" data-cancel_text="<?php esc_attr_e( 'Cancel', 'wn-ld-quiz-import-export' ); ?>" data-done_text="<?php esc_attr_e( 'Done', 'wn-ld-quiz-import-export' ); ?>"><span class="dashicons dashicons-dismiss"> </span> <?php esc_html_e( 'Cancel','wn-ld-quiz-import-export' ); ?></button>
            </div>
        </div>
        <!-- End: Import progress -->
	</div>
    <!-- End: Content wrap -->
    <!-- Start: Template buttons -->
    <div class="ldqie_import_template_buttons">
        <h3>Import/Export Standard Template Files</h3>
        <p>
            <a class="button button-primary ld-qie-button" href="<?php echo esc_url( WN_LD_QUIZ_IMPORT_EXPORT_URL . 'sample-import-files/standard-template-demo.xls' ); ?>">
                <?php esc_html_e( 'LearnDash Default Question Types', 'wn-ld-quiz-import-export' ); ?> 
            </a>
            <a class="button button-primary ld-qie-button" href="<?php echo esc_url( WN_LD_QUIZ_IMPORT_EXPORT_URL .'sample-import-files/sample-template-with-advance-quiz-question-types-demo.xls' ); ?>">
                <?php esc_html_e( 'LearnDash Advanced Quizzes add-on Question Types', 'wn-ld-quiz-import-export' ); ?> 
            </a>
            <a class="button button-primary ld-qie-button" href="<?php echo esc_url( WN_LD_QUIZ_IMPORT_EXPORT_URL .'sample-import-files/sample-template-with-multi-question-category-demo.xls' ); ?>">
                <?php esc_html_e( 'Template - Multi Question Category', 'wn-ld-quiz-import-export' ); ?> 
            </a>
            <a class="button button-primary ld-qie-button" href="https://docs.google.com/spreadsheets/d/1O7Lh5gQ-VI0al7HXWTAw8Knn86RscU-zXSI2IPPpenQ/copy" traget="_blank">
                <?php esc_html_e( 'Copy Default Template to Google Sheet', 'wn-ld-quiz-import-export' ); ?> 
            </a>
        </p>
    </div>
    <!-- End: Template buttons -->
</div>