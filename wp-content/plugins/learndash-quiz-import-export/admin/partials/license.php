<?php
/**
 * License Options Template
 *
 * @package LearnDash_Quiz_Import_Export
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_plugin_data' ) ) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

$plugin_data     = get_plugin_data( WN_LD_QUIZ_IMPORT_EXPORT_FILE );
$license_handler = $this->license ? $this->license->get_license_handler() : null;
$license         = get_option( 'ld_qie_license_key' );
$is_active       = $license_handler ? $license_handler->is_active() : false;
?>
<div id="ldqie_license_options" class="wn_settings_wrap ld-qei-license">
    <form method="post" class="wn-ldqie-license-form">
        <?php wp_nonce_field( 'wn_ldqie_nonce', 'wn_ldqie_nonce' ); ?>

        <?php if ( $is_active ) : ?>
            <h2 class="ldqie-license-heading">
                <?php esc_html_e( 'Congratulations! You are receiving automatic updates', 'wn-ld-quiz-import-export' ); ?>
            </h2>
        <?php else : ?>
            <h2 class="ldqie-license-heading">
                <?php esc_html_e( 'License Configuration', 'wn-ld-quiz-import-export' ); ?>
            </h2>
        <?php endif; ?>

        <div id="ldqie-license-message" class="<?php echo $is_active ? 'success' : 'info'; ?>" style="display: flex;">
            <span class="dashicons <?php echo $is_active ? 'dashicons-yes-alt' : 'dashicons-info'; ?> ldqie-info-icon"></span>
            <div class="ldqie-info-content">
                <?php if ( $is_active ) : ?>
                    <p><?php printf( esc_html__( 'Your license key has been verified and activated successfully, you will receive new features and improvements for "%s" automatically.', 'wn-ld-quiz-import-export' ), esc_html( $plugin_data['Name'] ) ); ?></p>
                <?php else : ?>
                    <p><?php printf( esc_html__( 'Please enter the license key to keep your "%s" plugin updated, and receive new features and improvements automatically.', 'wn-ld-quiz-import-export' ), esc_html( $plugin_data['Name'] ) ); ?></p>
                    <p><?php printf( wp_kses_post( __( "Don't have the license key? Click <a href=\"%s\" target=\"_blank\">here</a> to get one.", 'wn-ld-quiz-import-export' ) ), esc_url( $plugin_data['PluginURI'] ) ); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="wn-license-field-wrap">
            <label for="wn-ldqie-license-key-field" class="wn-license-field-label">
                <?php esc_html_e( 'License Key', 'wn-ld-quiz-import-export' ); ?>
            </label>
            <div class="wn-license-input-row">
                <input class="regular-text <?php echo $is_active ? 'readonly-field' : ''; ?>"
                    type="text"
                    id="wn-ldqie-license-key-field"
                    placeholder="<?php esc_attr_e( 'Enter license key provided with plugin', 'wn-ld-quiz-import-export' ); ?>"
                    name="ld_qie_license_key"
                    value="<?php echo esc_attr( $license ); ?>"
                    <?php echo $is_active ? 'readonly' : ''; ?>>
                <?php if ( $is_active ) : ?>
                    <span class="dashicons dashicons-saved wn-license-activated-icon"></span>
                <?php endif; ?>
            </div>
        </div>

        <p class="submit">
            <?php if ( ! $is_active ) : ?>
                <input type="submit" name="wn_ldqie_license_activate"
                    value="<?php esc_attr_e( 'Activate', 'wn-ld-quiz-import-export' ); ?>"
                    class="button-primary ldqie-license-btn" id="ldqie-activate-btn" />
            <?php else : ?>
                <input type="submit" name="wn_ldqie_license_deactivate"
                    value="<?php esc_attr_e( 'Deactivate', 'wn-ld-quiz-import-export' ); ?>"
                    class="button-secondary ldqie-license-btn" id="ldqie-deactivate-btn" />
            <?php endif; ?>
        </p>
    </form>
</div>