<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="wrap wn_wrap ld-quiz-import-panel">
    <div id="ld_qie_import_others_messages" style="display: none;"></div>

    <!-- Start: Upload file form-->
    <form method="post" id="ldqie_import_other_files_form" enctype="multipart/form-data">
        <input type="hidden" name="action" id="ld_qie_upload_json_file" value="ld_qie_upload_json_file">
        <input type="hidden" name="ld_qie_ajax_nonce" value="<?php echo esc_attr( wp_create_nonce( 'ld-qie-ajax-nonce' ) ); ?>">
        
        <div>
            <strong>
                <i> <?php esc_html_e( "Please select only file (JSON) to import", "wn-ld-quiz-import-export" ); ?></i>
            </strong>
        </div>
        <div class="import-excel-page json_import_div" >
            <div class="content">
                <div class="box">

                    <div class="box-lsdie-main">
                    <input type="file" id="ldqie_import_file" name="ldqie_import_file" class="inputfile inputfile-6" accept=".json, application/json" />
                    <label for="ldqie_import_file"> 
                        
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
            <button class="button button-primary ld-qie-button" type="submit" name="import-btn">
                <?php esc_html_e( 'Upload', 'wn-ld-quiz-import-export' ); ?>
            </button>
        </div>


                </div>




            </div>
        </div>
     
        
    </form>
    <!-- End: Upload file form-->

    <!-- Start: Template buttons -->
    <div class="ldqie_import_notice">
        <p>Note: LearnDash Advance Quizzes question type are not supported with JSON import/export.</p>
    </div>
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
</style>