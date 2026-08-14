<?php

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if( !class_exists('Learndash_Course_Import_Export_License') ) {
	class Learndash_Course_Import_Export_License {
		private $plugin_name;
		private $license_option_prefix;
		private $api_url = 'https://wooninjas.com';
		private $version;
		private $page_tab, $setting_menu_slug, $options;

		/**
		 * @var LDCIE_License_Handler
		 */
		private $license_handler = null;

		/**
		 * Initialize the class and set its properties.
		 *
		 * @since    1.0.0
		 * @param      string    $plugin_name       The name of this plugin.
		 * @param      string    $version    The version of this plugin.
		 */
		public function __construct( $plugin_name, $version ) {
			$this->plugin_name = $plugin_name;
			$this->license_option_prefix = 'learndash_course_import_export';
			$this->version = $version;
			$this->page_tab = ( isset($_GET['tab']) && !empty($_GET['tab']) ) ? $_GET['tab'] : 'license';
			$this->setting_menu_slug = 'learndash-course-import-export';
			$this->options = [];

			$this->plugin_init();
		}

		public function plugin_init() {
			if ( ! class_exists( 'LDCIE_License_Handler' ) ) {
				include_once plugin_dir_path( __FILE__ ) . 'class-license-handler.php';
			}

			if ( class_exists( 'LDCIE_License_Handler' ) ) {
				$this->license_handler = new LDCIE_License_Handler(
					LEARNDASH_COURSE_IMPORT_EXPORT_FILE,
					LEARNDASH_COURSE_IMPORT_EXPORT_PLUGIN_NAME,
					$this->version,
					'WooNinjas',
					"{$this->license_option_prefix}_license_key"
				);
			}

			// Schedule daily license check cron if not already scheduled
			if ( ! wp_next_scheduled( 'ldcie_daily_license_check' ) ) {
				wp_schedule_event( time(), 'daily', 'ldcie_daily_license_check' );
			}
		}

		public function get_license_handler() {
			return $this->license_handler;
		}

		function plugin_updater() {
			// Handled internally by LDCIE_License_Handler
		}

		function register_license_option() {
			register_setting("{$this->license_option_prefix}_license", "{$this->license_option_prefix}_license_key", [$this, 'sanitize_license_key'] );
		}

		function sanitize_license_key( $new ) {
			$new = trim($new);
			$old = get_option( "{$this->license_option_prefix}_license_key" );

			if( $old && $old != $new ) {
				delete_option( "{$this->license_option_prefix}_license_status" );
				delete_transient( 'wn_ldcie_check_license' );
			}
			return $new;
		}

		function activate_license() {
			// LDCIE_License_Handler handles the action check
		}

		function deactivate_license() {
			// LDCIE_License_Handler handles the action check
		}

		function check_license() {
			if ( $this->license_handler ) {
				return $this->license_handler->is_active() ? 'valid' : 'invalid';
			}
			return 'invalid';
		}

		function license_activation_notices() {
			if( isset($_GET['page']) && $_GET['page'] !== $this->plugin_name) {
				return;
			}

			if ( isset( $_GET['sl_activation'] ) && ! empty( $_GET['message'] ) ) {
				switch( $_GET['sl_activation'] ) {
					case 'false':
						$message = urldecode( $_GET['message'] );
						?>
						<div class="notice notice-error wn-notice-error wn-license-error">
							<p><?php echo esc_html( $message ); ?></p>
						</div>
						<?php
						break;

					case 'true':
					default:
						?>
						<div class="notice notice-success">
							<p><?php esc_html_e( 'Your license has been activated successfully.', 'learndash-course-import-export' ); ?></p>
						</div>
						<?php
						break;
				}
			}
		}

		function admin_notices() {
			if ( ! $this->license_handler ) {
				return;
			}

			$is_active = $this->license_handler->is_active();
			$is_expired = $this->license_handler->is_expired();

			if ( $is_active ) {
				return;
			}

			if( ! function_exists('get_plugin_data') ) {
				require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
			}

			$plugin_data = get_plugin_data( LEARNDASH_COURSE_IMPORT_EXPORT_FILE );
			$license_setting_url = add_query_arg( array( 'page' => $this->plugin_name, 'tab' => 'license' ), admin_url( 'admin.php' ) );

			if ( $is_expired ) {
				?>
				<div class="notice notice-error">
					<p><?php echo wp_kses( sprintf( __( 'Your license key for <strong>%s</strong> has expired. Please go to the <a href="%s">License</a> page to fix this issue.', 'learndash-course-import-export' ), esc_html( $plugin_data['Name'] ), esc_url( $license_setting_url ) ), array( 'strong' => array(), 'a' => array( 'href' => array() ) ) ); ?></p>
				</div>
				<?php
			} else {
				?>
				<div class="notice notice-error">
					<p><?php echo wp_kses( sprintf( __( 'Your license key for <strong>%s</strong> is invalid or expired. Please go to the <a href="%s">License</a> page to fix this issue.', 'learndash-course-import-export' ), esc_html( $plugin_data['Name'] ), esc_url( $license_setting_url ) ), array( 'strong' => array(), 'a' => array( 'href' => array() ) ) ); ?></p>
				</div>
				<?php
			}
		}

		function weekly_license_check() {
			if ( $this->license_handler ) {
				$this->license_handler->check_license();
			}
		}
	}
}