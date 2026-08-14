<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="wrap wn_wrap ld-quiz-import-panel">
    <div id="ld_qie_import_messages" style="display: none;"></div>

    <!-- Start: Upload file form-->
     <div id="ld_qie_content_wrap">
        <div id="ld_qie_loader_spinner" style="display: none;">
			<div class="ld_qie_spinner"></div>
		</div>

        <form method="post" id="ldqie_import_docx_files_form" enctype="multipart/form-data">
        <div class="quiz-alert alert-success" style="display:none;"></div>
<div class="quiz-alert alert-error" style="display:none;"></div>   
        <input type="hidden" name="action" id="ld_qie_upload_json_file" value="ld_qie_upload_json_file">
            <input type="hidden" name="ld_qie_ajax_nonce" value="<?php echo esc_attr( wp_create_nonce( 'ld-qie-ajax-nonce' ) ); ?>">
            <input type="hidden" name="docx_import_source" value="upload">
            
            <div>
                <strong>
                    <i> <?php esc_html_e( "Upload your questions and answers DOCX file", "wn-ld-quiz-import-export" ); ?></i>
                </strong>
            </div>
            <div class="import-excel-page json_import_div" >
                <div class="content">
                    <div class="box">
    
                        <div class="box-lsdie-main">
                        <p class="box-label-file"><?php esc_html_e('Quiz questions docx file', 'wn-ld-quiz-import-export');?></p>
                        <input type="file" id="ldqie_question_import_file" name="wn_ld_quiz_question_docx_file" class="inputfile inputfile-6" accept=".docx" />
                        <label for="ldqie_question_import_file"> 
                            
                            <strong>
                            <svg xmlns='http://www.w3.org/2000/svg' width='20' height='17'
                                 viewBox='0 0 20 17'>
                                <path d='M10 0l-5.2 4.9h3.3v5.1h3.8v-5.1h3.3l-5.2-4.9zm9.3 11.5l-3.2-2.1h-2l3.4 2.6h-3.5c-.1 0-.2.1-.2.1l-.8 2.3h-6l-.8-2.2c-.1-.1-.1-.2-.2-.2h-3.6l3.4-2.6h-2l-3.2 2.1c-.4.3-.7 1-.6 1.5l.6 3.1c.1.5.7.9 1.2.9h16.3c.6 0 1.1-.4 1.3-.9l.6-3.1c.1-.5-.2-1.2-.7-1.5z'/>
                            </svg>
                            <?php esc_html_e( 'Browse', 'wn-ld-quiz-import-export' ); ?>
                            </strong><span></span> 
                        </label>
                        </div>
                        <div class="box-lsdie-main">
                        <p class="box-label-file"><?php esc_html_e('Quiz answers docx file', 'wn-ld-quiz-import-export');?></p>
                        <input type="file" id="ldqie_answer_import_file" name="wn_ld_quiz_answer_docx_file" class="inputfile inputfile-6" accept=".docx" />
                        <label for="ldqie_answer_import_file"> 
                            
                            <strong>
                            <svg xmlns='http://www.w3.org/2000/svg' width='20' height='17'
                                 viewBox='0 0 20 17'>
                                <path d='M10 0l-5.2 4.9h3.3v5.1h3.8v-5.1h3.3l-5.2-4.9zm9.3 11.5l-3.2-2.1h-2l3.4 2.6h-3.5c-.1 0-.2.1-.2.1l-.8 2.3h-6l-.8-2.2c-.1-.1-.1-.2-.2-.2h-3.6l3.4-2.6h-2l-3.2 2.1c-.4.3-.7 1-.6 1.5l.6 3.1c.1.5.7.9 1.2.9h16.3c.6 0 1.1-.4 1.3-.9l.6-3.1c.1-.5-.2-1.2-.7-1.5z'/>
                            </svg>
                            <?php esc_html_e( 'Browse', 'wn-ld-quiz-import-export' ); ?>
                            </strong><span></span> 
                        </label>
                        </div>
    
                        <div class="submit" style="text-align: center;">
                <button class="button button-primary ld-qie-button" type="submit" name="import-docx-btn">
                    <?php esc_html_e( 'Upload', 'wn-ld-quiz-import-export' ); ?>
                </button>
            </div>
    
    
                    </div>
    
    
    
    
    
                </div>
            </div>
         
            
        </form>

         <!-- Start: Template buttons -->
    <div class="ldqie_import_template_buttons">
        <!-- <button class="btn button-primary mt-4 import-from-docx import-from-docx-css"><?php esc_html_e('Import from docx file','wn-ld-quiz-import-export' ) ?></button> -->
        <h3>Import/Export Standard Template Files</h3>
        <p>
            <a class="button button-primary ld-qie-button" href="<?php echo esc_url( WN_LD_QUIZ_IMPORT_EXPORT_URL . 'sample-import-files/simple-docx.zip' ); ?>">
                <?php esc_html_e( 'Simple Question & Answer Docx File', 'wn-ld-quiz-import-export' ); ?> 
            </a>
            <a class="button button-primary ld-qie-button" href="<?php echo esc_url( WN_LD_QUIZ_IMPORT_EXPORT_URL .'sample-import-files/granular-points.zip' ); ?>">
                <?php esc_html_e( 'Docx Files with Granular Points', 'wn-ld-quiz-import-export' ); ?> 
            </a>
            <a class="button button-primary ld-qie-button" target="_blank" rel="noopener noreferrer" href="https://docs.google.com/document/d/1b5X9Atz6nwrKcCU5UG__2M3vQblvCPZU0z3gZBL1hEs/copy">
                <?php esc_html_e('Google Docs Questions Template', 'wn-ld-quiz-import-export'); ?>
            </a>
            <a class="button button-primary ld-qie-button" target="_blank" rel="noopener noreferrer" href="https://docs.google.com/document/d/11mPeGhhe_HbLzCjCVGw80zrxdg9GXLU_2z8Friu2oTA/copy">
                <?php esc_html_e('Google Docs Answers Template', 'wn-ld-quiz-import-export'); ?>
            </a>
        </p>                
    </div>
    <!-- End: Template buttons -->
     </div>
    <!-- End: Upload file form-->

    <!-- Start: Template buttons
    <div class="ldqie_import_notice">
        <p>Note: LearnDash Advance Quizzes question type are not supported with JSON import/export.</p>
    </div> -->
    <!-- End: Template buttons -->
</div>

<style type="text/css">
#ld_qie_import_others_messages {
    font-size: 20px;
    color: #fff;
    width: 100%;
    padding: 10px;
    margin: 0px auto;

}
.success_msg {
    background-color: green;
    color: #fff;
}   
.error_msg {
    background-color: #f85050;
    color: #fff;
}
.ldqie_import_notice {
    font-size: 14px;
    font-weight: bold;
}

/*  */

.content .box{
    display: flex;
    width: 100%;
    align-items: flex-end;
    flex-direction: column;
}
.ld-quiz-import-panel .submit .ld-qie-button {
    height: 46px !important;
}
.box-label-file{
    /* margin-bottom: -6px; */
    text-align: center;
    font-size: 16px;

    color: #000;
}
.submit{
    align-self: center;
    margin-top: 21px !important;
}
</style>
