<?php
/**
 * License Options Template
 *
 * @package LearnDash_Course_Import_Export
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_plugin_data' ) ) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

$plugin_data     = get_plugin_data( LEARNDASH_COURSE_IMPORT_EXPORT_FILE );
$license_handler = $this->license ? $this->license->get_license_handler() : null;
$license         = get_option( 'learndash_course_import_export_license_key' );
$is_active       = $license_handler ? $license_handler->is_active() : false;
?>
<div id="ldcie_license_options" class="wn_settings_wrap ldcie-gen-panel">
    <form method="post" class="wn-ldcie-license-form">
        <?php wp_nonce_field( 'wn_ldcie_nonce', 'wn_ldcie_nonce' ); ?>

        <?php if ( $is_active ) : ?>
            <h2 class="ldcie-license-heading">
                <?php esc_html_e( 'Congratulations! You are receiving automatic updates', 'learndash-course-import-export' ); ?>
            </h2>
        <?php else : ?>
            <h2 class="ldcie-license-heading">
                <?php esc_html_e( 'License Configuration', 'learndash-course-import-export' ); ?>
            </h2>
        <?php endif; ?>

        <div id="ldcie-license-message" class="<?php echo $is_active ? 'success' : 'info'; ?>" style="display: flex;">
            <span class="dashicons <?php echo $is_active ? 'dashicons-yes-alt' : 'dashicons-info'; ?> ldcie-info-icon"></span>
            <div class="ldcie-info-content">
                <?php if ( $is_active ) : ?>
                    <p><?php printf( esc_html__( 'Your license key has been verified and activated successfully, you will receive new features and improvements for "%s" automatically.', 'learndash-course-import-export' ), esc_html( $plugin_data['Name'] ) ); ?></p>
                <?php else : ?>
                    <p><?php printf( esc_html__( 'Please enter the license key to keep your "%s" plugin updated, and receive new features and improvements automatically.', 'learndash-course-import-export' ), esc_html( $plugin_data['Name'] ) ); ?></p>
                    <p><?php printf( wp_kses_post( __( "Don't have the license key? Click <a href=\"%s\" target=\"_blank\">here</a> to get one.", 'learndash-course-import-export' ) ), esc_url( $plugin_data['PluginURI'] ) ); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="wn-license-field-wrap">
            <label for="wn-ldcie-license-key-field" class="wn-license-field-label">
                <?php esc_html_e( 'License Key', 'learndash-course-import-export' ); ?>
            </label>
            <div class="wn-license-input-row">
                <input class="regular-text <?php echo $is_active ? 'readonly-field' : ''; ?>"
                    type="text"
                    id="wn-ldcie-license-key-field"
                    placeholder="<?php esc_attr_e( 'Enter license key provided with plugin', 'learndash-course-import-export' ); ?>"
                    name="learndash_course_import_export_license_key"
                    value="<?php echo esc_attr( $license ); ?>"
                    <?php echo $is_active ? 'readonly' : ''; ?>>
                <?php if ( $is_active ) : ?>
                    <span class="dashicons dashicons-saved wn-license-activated-icon"></span>
                <?php endif; ?>
            </div>
        </div>

        <p class="submit">
            <?php if ( ! $is_active ) : ?>
                <input type="submit" name="wn_ldcie_license_activate"
                    value="<?php esc_attr_e( 'Activate', 'learndash-course-import-export' ); ?>"
                    class="button-primary ldcie-license-btn" id="ldcie-activate-btn" />
            <?php else : ?>
                <input type="submit" name="wn_ldcie_license_deactivate"
                    value="<?php esc_attr_e( 'Deactivate', 'learndash-course-import-export' ); ?>"
                    class="button-secondary ldcie-license-btn" id="ldcie-deactivate-btn" />
            <?php endif; ?>
        </p>
    </form>
</div>