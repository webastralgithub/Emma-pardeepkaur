<?php

/**
 * License handler for LearnDash Course Import Export
 *
 * This class simplifies the process of adding license information
 * and provides AJAX-based license activation/deactivation.
 *
 * @version 1.1
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * LDCIE_License_Handler Class
 */
class LDCIE_License_Handler {
    private $file;
    private $license;
    private $item_name;
    private $item_shortname;
    private $version;
    private $author;
    private $optname = '';
    private $status_optname = '';
    private $active = false;
    private $expired = false;
    private $last_err = '';
    private $api_url = 'https://wooninjas.com';

    /**
     * @var Learndash_Course_Import_Export_Updater
     */
    private $plugin_updater = null;

    /**
     * Class constructor
     *
     * @param string $_file
     * @param string $_item_name
     * @param string $_version
     * @param string $_author
     * @param string $_optname
     * @param string $_api_url
     */
    function __construct( $_file, $_item_name, $_version, $_author, $_optname = null, $_api_url = null ) {
        $this->file           = $_file;
        $this->item_name      = $_item_name;
        $this->item_shortname = 'ldcie_course_import_export';
        $this->version        = $_version;
        $this->optname        = is_null( $_optname ) ? 'learndash_course_import_export_license_key' : $_optname;
        $this->status_optname = 'learndash_course_import_export_license_status';
        $this->license        = get_option( $this->optname, '' );
        $this->author         = $_author;
        $this->active         = 'valid' == get_option( $this->status_optname );
        $this->api_url        = is_null( $_api_url ) ? $this->api_url : $_api_url;

        // Setup hooks
        $this->includes();
        $this->hooks();
        $this->auto_updater();
        $this->check_license();
    }

    /**
     * Include the updater class if needed
     */
    private function includes() {
        if ( file_exists( plugin_dir_path( $this->file ) . 'admin/license/class-learndash-course-import-export-plugin-updater.php' ) ) {
            include_once plugin_dir_path( $this->file ) . 'admin/license/class-learndash-course-import-export-plugin-updater.php';
        }
    }

    /**
     * Setup hooks
     */
    private function hooks() {
        // Legacy form-submit activate/deactivate
        add_action( 'admin_init', [ $this, 'activate_license' ] );
        add_action( 'admin_init', [ $this, 'deactivate_license' ] );

        // Check License on every admin init (uses transient cache)
        add_action( 'admin_init', [ $this, 'check_license' ], 10 );

        // AJAX Handlers
        add_action( 'wp_ajax_wn_ldcie_activate_license',   [ $this, 'ajax_activate_license' ] );
        add_action( 'wp_ajax_wn_ldcie_deactivate_license', [ $this, 'ajax_deactivate_license' ] );

        // Daily Cron Hook
        add_action( 'ldcie_daily_license_check', [ $this, 'daily_license_check' ] );
    }

    /**
     * Auto updater
     */
    private function auto_updater() {
        if ( ! class_exists( 'Learndash_Course_Import_Export_Updater' ) ) {
            return;
        }
        $this->plugin_updater = new Learndash_Course_Import_Export_Updater(
            $this->api_url,
            $this->file,
            array(
                'version'   => $this->version,
                'license'   => $this->license,
                'item_name' => urlencode( $this->item_name ),
                'author'    => $this->author,
                'beta'      => false,
            )
        );
    }

    /**
     * Activate the license key (legacy form-submit)
     */
    public function activate_license() {
        if ( ! isset( $_POST[ $this->optname . '_activate' ] ) )
            return;

        if ( ! isset( $_POST[ $this->optname ] ) || empty( $_POST[ $this->optname ] ) )
            return;

        if ( 'valid' == get_option( $this->status_optname ) )
            return;

        $license = sanitize_text_field( $_POST[ $this->optname ] );
        update_option( $this->optname, $license );

        $api_params = array(
            'edd_action' => 'activate_license',
            'license'    => $license,
            'item_name'  => urlencode( $this->item_name ),
            'url'        => urlencode( home_url() )
        );

        $response = wp_remote_get(
            esc_url_raw( add_query_arg( $api_params, $this->api_url ) ),
            array(
                'timeout'   => 15,
                'body'      => $api_params,
                'sslverify' => false
            )
        );

        if ( is_wp_error( $response ) )
            return;

        $license_data = json_decode( wp_remote_retrieve_body( $response ) );

        $this->last_err = isset( $license_data->error ) ? $license_data->error : '';
        if ( $license_data !== null ) {
            $this->active = ( 'valid' == $license_data->license );
            if ( isset( $license_data->error ) ) {
                $this->expired = ( 'expired' == $license_data->error );
            }
            update_option( $this->status_optname, $license_data->license );
        }
    }

    /**
     * Deactivate the license key (legacy form-submit)
     */
    public function deactivate_license() {
        if ( ! isset( $_POST[ $this->optname . '_deactivate' ] ) )
            return;

        $license = get_option( $this->optname );

        if ( empty( $license ) )
            return;

        $api_params = array(
            'edd_action' => 'deactivate_license',
            'license'    => $this->license,
            'item_name'  => urlencode( $this->item_name ),
            'url'        => urlencode( home_url() )
        );

        $response = wp_remote_get(
            esc_url_raw( add_query_arg( $api_params, $this->api_url ) ),
            array(
                'timeout'   => 15,
                'sslverify' => false
            )
        );

        if ( is_wp_error( $response ) )
            return;

        $license_data = json_decode( wp_remote_retrieve_body( $response ) );

        $this->last_err = isset( $license_data->error ) ? $license_data->error : '';

        if ( $license_data->license === 'deactivated' || $license_data->license === 'failed' ) {
            delete_option( $this->status_optname );
            $this->active = false;
        }
    }

    /**
     * Check License info (uses transient cache — runs on admin_init)
     */
    public function check_license() {
        if ( isset( $_POST[ $this->optname . '_activate' ] ) || isset( $_POST[ $this->optname . '_deactivate' ] ) )
            return;

        $license = get_option( $this->optname );

        if ( empty( $license ) )
            return;

        $check_license_data = get_transient( 'wn_ldcie_check_license' );

        // Always do a fresh check when viewing the license tab
        $on_license_tab = isset( $_GET['page'] ) && $_GET['page'] === 'learndash-course-import-export'
                       && isset( $_GET['tab'] )  && $_GET['tab']  === 'license';

        if ( $on_license_tab ) {
            delete_transient( 'wn_ldcie_check_license' );
            $check_license_data = false;
        }

        if ( false !== $check_license_data && ! empty( $check_license_data ) ) {
            $license_data = $check_license_data;
        } else {
            $api_params = array(
                'edd_action' => 'check_license',
                'license'    => $this->license,
                'item_name'  => urlencode( $this->item_name ),
                'url'        => urlencode( home_url() )
            );

            $response = wp_remote_get(
                esc_url_raw( add_query_arg( $api_params, $this->api_url ) ),
                array(
                    'timeout'   => 15,
                    'sslverify' => false
                )
            );

            if ( is_wp_error( $response ) )
                return;

            $license_data = json_decode( wp_remote_retrieve_body( $response ) );

            // Cache for 1 hour so server-side revocations are detected within an hour
            set_transient( 'wn_ldcie_check_license', $license_data, HOUR_IN_SECONDS );
        }

        if ( ! isset( $license_data ) || ! isset( $license_data->license ) ) {
            return;
        }

        $this->last_err = isset( $license_data->error ) ? $license_data->error : '';

        $is_valid = ( 'valid' === $license_data->license );

        // Sync the stored DB option whenever the status has changed
        $stored_status = get_option( $this->status_optname );
        if ( $stored_status !== $license_data->license ) {
            if ( $is_valid ) {
                update_option( $this->status_optname, 'valid' );
            } else {
                // Store the actual status (expired / disabled / site_inactive / etc.)
                update_option( $this->status_optname, $license_data->license );
            }
            // Clear the transient so the next load re-checks with fresh data
            delete_transient( 'wn_ldcie_check_license' );
        }

        // Update in-memory state for the current request
        $this->active = $is_valid;

        if ( 'expired' === $license_data->license ) {
            $this->expired = true;
            $this->active  = false;
        }
    }

    /**
     * AJAX: Activate License
     */
    public function ajax_activate_license() {
        check_ajax_referer( 'wn_ldcie_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'learndash-course-import-export' ) ] );
        }

        $license_key = sanitize_text_field( $_POST['license'] ?? '' );

        if ( empty( $license_key ) ) {
            wp_send_json_error( [ 'message' => __( 'Please enter a license key.', 'learndash-course-import-export' ) ] );
        }

        // Clear transient and save new key
        delete_transient( 'wn_ldcie_check_license' );
        update_option( $this->optname, $license_key );
        $this->license = $license_key;

        $api_params = array(
            'edd_action' => 'activate_license',
            'license'    => $license_key,
            'item_name'  => urlencode( $this->item_name ),
            'url'        => home_url()
        );

        $response = wp_remote_post(
            $this->api_url,
            array(
                'timeout'   => 15,
                'body'      => $api_params,
                'sslverify' => false
            )
        );

        if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
            $error_msg = is_wp_error( $response ) ? $response->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code( $response );
            $this->maybe_log( 'Activation: License activation failed: Connection failed. [Error: ' . $error_msg . ']' );
            wp_send_json_error( [ 'message' => __( 'Connection failed. Please try again.', 'learndash-course-import-export' ) ] );
        }

        $body = wp_remote_retrieve_body( $response );
        $license_data = json_decode( $body );

        if ( null === $license_data || ! is_object( $license_data ) ) {
            $body_preview = substr( strip_tags( $body ), 0, 200 );
            $this->maybe_log( 'Activation: License activation failed: Invalid JSON response. [Body: ' . $body_preview . ']' );
            wp_send_json_error( [ 'message' => __( 'Invalid response from the license server. Please verify the API URL is correct or contact support.', 'learndash-course-import-export' ) ] );
        }

        $this->last_err = isset( $license_data->error ) ? $license_data->error : '';
        $is_active = ( $license_data && isset( $license_data->license ) && 'valid' == $license_data->license );

        update_option( $this->status_optname, isset( $license_data->license ) ? $license_data->license : 'invalid' );
        $this->active = $is_active;

        if ( $is_active ) {
            $this->maybe_log( 'Activation: License activated successfully.' );
            $success_msg = sprintf(
                __( 'Your license key has been verified and activated successfully, you will receive new features and improvements for "%s" automatically.', 'learndash-course-import-export' ),
                $this->item_name
            );
            wp_send_json_success( [ 'message' => $success_msg ] );
        } else {
            $message      = $this->get_error_message_from_data( $license_data );
            $error_reason = isset( $license_data->error ) ? $license_data->error : 'Unknown';
            $this->maybe_log( 'Activation: License activation failed: ' . strip_tags( $message ) . ' (' . $error_reason . ') [Error: ' . $this->format_license_data_for_log( $license_data ) . ']' );
            wp_send_json_error( [ 'message' => $message ] );
        }
    }

    /**
     * AJAX: Deactivate License
     */
    public function ajax_deactivate_license() {
        check_ajax_referer( 'wn_ldcie_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'learndash-course-import-export' ) ] );
        }

        $license_key = get_option( $this->optname );

        $api_params = array(
            'edd_action' => 'deactivate_license',
            'license'    => $license_key,
            'item_name'  => urlencode( $this->item_name ),
            'url'        => home_url()
        );

        $response = wp_remote_post(
            $this->api_url,
            array(
                'timeout'   => 15,
                'body'      => $api_params,
                'sslverify' => false
            )
        );

        if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
            // Even if connection fails, deactivate locally to avoid getting stuck
            delete_option( $this->status_optname );
            delete_transient( 'wn_ldcie_check_license' );
            $this->active = false;
            $this->maybe_log( 'Deactivation: License deactivated locally (connection failed).' );
            wp_send_json_success( [ 'message' => __( 'License deactivated locally (connection failed).', 'learndash-course-import-export' ) ] );
        }

        $body = wp_remote_retrieve_body( $response );
        $license_data = json_decode( $body );

        if ( null === $license_data || ! is_object( $license_data ) ) {
            delete_option( $this->status_optname );
            delete_transient( 'wn_ldcie_check_license' );
            $this->active = false;
            $body_preview = substr( strip_tags( $body ), 0, 200 );
            $this->maybe_log( 'Deactivation: License deactivated locally (invalid JSON response). [Body: ' . $body_preview . ']' );
            wp_send_json_success( [ 'message' => __( 'License deactivated locally (invalid API response).', 'learndash-course-import-export' ) ] );
        }

        $this->last_err = isset( $license_data->error ) ? $license_data->error : '';

        if ( $license_data && ( $license_data->license === 'deactivated' || $license_data->license === 'failed' ) ) {
            delete_option( $this->status_optname );
            delete_transient( 'wn_ldcie_check_license' );
            $this->active = false;
            $this->maybe_log( 'Deactivation: License deactivated successfully.' );
            wp_send_json_success( [ 'message' => __( 'License deactivated successfully.', 'learndash-course-import-export' ) ] );
        } else {
            $error_reason = isset( $license_data->error ) ? $license_data->error : 'Unknown';
            $this->maybe_log( 'Deactivation: License deactivation failed. (' . $error_reason . ') [Error: ' . $this->format_license_data_for_log( $license_data ) . ']' );
            wp_send_json_error( [ 'message' => __( 'Deactivation failed.', 'learndash-course-import-export' ) ] );
        }
    }

    /**
     * Daily background license validation check (runs via cron).
     */
    public function daily_license_check() {
        $license = get_option( $this->optname );
        if ( empty( $license ) ) {
            return;
        }

        $api_params = array(
            'edd_action' => 'check_license',
            'license'    => $license,
            'item_name'  => urlencode( $this->item_name ),
            'url'        => home_url()
        );

        $response = wp_remote_post(
            $this->api_url,
            array(
                'timeout'   => 15,
                'body'      => $api_params,
                'sslverify' => false
            )
        );

        if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
            $error_msg = is_wp_error( $response ) ? $response->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code( $response );
            $this->maybe_log( 'Daily Check: Connection failed. [Error: ' . $error_msg . ']' );
            return;
        }

        $license_data = json_decode( wp_remote_retrieve_body( $response ) );
        if ( $license_data && isset( $license_data->license ) ) {
            update_option( $this->status_optname, $license_data->license );
            delete_transient( 'wn_ldcie_check_license' );

            if ( 'valid' === $license_data->license ) {
                $this->maybe_log( 'Daily Check: License is valid.' );
            } else {
                $error_reason = isset( $license_data->error ) ? $license_data->error : 'Unknown';
                $this->maybe_log( 'Daily Check: License is invalid. Reason: ' . $error_reason );
            }
        }
    }

    /**
     * Check if license is active
     *
     * @return bool
     */
    public function is_active() {
        return $this->active;
    }

    /**
     * Check if license is expired
     *
     * @return bool
     */
    public function is_expired() {
        return $this->expired;
    }

    /**
     * Get last error
     *
     * @return string
     */
    public function last_err() {
        return $this->last_err;
    }

    /**
     * @return Learndash_Course_Import_Export_Updater
     */
    public function get_plugin_updater() {
        return $this->plugin_updater;
    }

    /**
     * Get a user-friendly error message from the API response data.
     *
     * @param object $license_data
     * @return string
     */
    private function get_error_message_from_data( $license_data ) {
        $error_code = '';
        if ( isset( $license_data->error ) ) {
            $error_code = $license_data->error;
        } elseif ( isset( $license_data->license ) ) {
            $error_code = $license_data->license;
        } elseif ( isset( $license_data->status ) ) {
            $error_code = $license_data->status;
        }

        if ( ( isset( $license_data->error ) && 'missing' === $license_data->error ) &&
             ( isset( $license_data->license ) && 'invalid' === $license_data->license ) ) {
            $error_code = 'invalid';
        }

        $support_link = '<a href="https://wooninjas.com/open-support-ticket/" target="_blank">' . __( 'support', 'learndash-course-import-export' ) . '</a>';

        switch ( $error_code ) {
            case 'expired':
                return sprintf(
                    // translators: %1$s: expiration date, %2$s: support link
                    __( 'Your license key expired on %1$s. Please contact %2$s for assistance. [Error Code: 1001]', 'learndash-course-import-export' ),
                    date_i18n( get_option( 'date_format' ), strtotime( $license_data->expires, current_time( 'timestamp' ) ) ),
                    $support_link
                );
            case 'disabled':
            case 'revoked':
                return sprintf( __( 'Your license key has been disabled. Please reach out to %s. [Error Code: 2000]', 'learndash-course-import-export' ), $support_link );
            case 'invalid':
            case 'missing':
                return sprintf( __( 'License key is invalid. Please reach out to %s. [Error Code: 1000]', 'learndash-course-import-export' ), $support_link );
            case 'site_inactive':
                return sprintf( __( 'License is not active for this site. Please reach out to %s. [Error Code: 3001]', 'learndash-course-import-export' ), $support_link );
            case 'item_name_mismatch':
                return sprintf( __( 'The product name does not match the provided license key. Please contact %s. [Error Code: 3001]', 'learndash-course-import-export' ), $support_link );
            case 'no_activations_left':
                return sprintf( __( 'License has reached its activation limit. Please contact %s to upgrade your plan. [Error Code: 5001]', 'learndash-course-import-export' ), $support_link );
            default:
                // translators: %1$s: support link, %2$s: error code
                return sprintf( __( 'An error occurred. Please contact %1$s. [Error Code: %2$s]', 'learndash-course-import-export' ), $support_link, $error_code );
        }
    }

    /**
     * Convert response data to log-friendly plain text.
     *
     * @param mixed $license_data
     * @return string
     */
    private function format_license_data_for_log( $license_data ) {
        if ( empty( $license_data ) ) {
            return 'none';
        }
        return urldecode( wp_json_encode( $license_data ) );
    }

    /**
     * Write a debug log entry if the WP Logger class is available.
     *
     * @param string $message
     */
    private function maybe_log( $message ) {
        if ( class_exists( 'LearnDash_Course_Import_Export_WP_Logging' ) ) {
            LearnDash_Course_Import_Export_WP_Logging::add(
                'License',
                $message,
                0,
                'event'
            );
        }
    }
}
