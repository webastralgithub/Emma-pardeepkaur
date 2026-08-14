<?php
/**
 * License Options
 */

defined( "ABSPATH" ) || exit;

//( new Error_Log() )->display(); exit;

?>
<div class="ld-qie-error-logs">
    <header>
        <h3><?php esc_html_e( 'Activity Log', 'wn-ld-quiz-import-export' ); ?></h3>
    </header>


    <div class="des-row-debug">
    <p class="description">
	    <?php
	    printf(
	    // Translators: placeholder is a link to WP_DEBUG documentation.
		    esc_html__( '%s activity logs allows WooNinja\'s support team to identify the issue easily.', 'wn-ld-quiz-import-export' ),
		    esc_html__('LearnDash Quiz Import/Export', 'wn-ld-quiz-import-export')
	    );
	    ?>
    </p>

    <div class="site-health-copy-buttons">
        <div class="copy-button-wrapper">
            <button type="button" class="button ld-qie-debug-copy-button" data-clipboard-text=""><?php esc_html_e('Copy to Clipboard', 'wn-ld-quiz-import-export'); ?></button>
            <span class="success hidden" aria-hidden="true">Copied!</span>
        </div>
    </div>
    </div>
    <div id="error-log-wrapper">

        <textarea  rows="16" cols="80" class="code large-text ld-qie-code-box" class="large-text" rows="15" name="wn-ld-qie-debug-logs"><?php echo esc_textarea( (new WN_LD_Quiz_Import_Export_Logging())->get_log() ); ?></textarea>

    </div>
    <div class="error-log-info" style="margin-top: 1rem;">
        <a class="ld-qie-debug-clear-button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'wn-ld-quiz-import-export', 'tab' => 'activity_log', 'action' => 'clear_debug_log' ), admin_url( 'admin.php' ) ) );?>"><?php esc_html_e('Clear Log', 'wn-ld-quiz-import-export'); ?></a>
    </div>
</div>