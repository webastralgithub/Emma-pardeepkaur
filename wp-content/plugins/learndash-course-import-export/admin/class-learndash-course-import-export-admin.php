<?php

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://wooninjas.com/
 * @since      1.0.0
 *
 * @package    Learndash_Course_Import_Export
 * @subpackage Learndash_Course_Import_Export/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * @package    Learndash_Course_Import_Export
 * @subpackage Learndash_Course_Import_Export/admin
 * @author     WooNinjas <info@wooninjas.com>
 */
class Learndash_Course_Import_Export_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	private $license;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 * @param      string    $license    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version, $license = null ) {
		$this->plugin_name = $plugin_name;
		$this->version = $version;
		$this->license = $license;

		add_action( 'wp_ajax_ldcie_clear_debug_logs', [ $this, 'ajax_clear_debug_logs' ] );
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {
		if ( isset( $_GET['page'] ) && 'learndash-course-import-export' === rtrim( $_GET['page'] ) ){
			wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/learndash-course-import-export-admin.css', array(), $this->version, 'all' );
			// Font awesome
			wp_enqueue_style( 'learndash-cie-fontawesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css', array(), $this->version );

			if ( isset( $_GET['tab'] ) && 'license' === $_GET['tab'] ) {
				wp_enqueue_style( 'ldcie-license-admin-css', plugin_dir_url( __FILE__ ) . 'css/ldcie-license-admin.css', array(), $this->version, 'all' );
			}
		}
		if ( isset( $_GET['post_type'] ) && $_GET['post_type'] == 'sfwd-courses' ){
			wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/learndash-course-import-export-admin.css', array(), $this->version, 'all' );
		}
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {
		// For progressbar animation
		wp_enqueue_script( $this->plugin_name.'-gsap', plugin_dir_url( __FILE__ ) . 'js/gsap.min.js', array('jquery'), $this->version, true );
		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/learndash-course-import-export-admin.js', array( 'jquery' ), $this->version, false );
		$data = $this->get_localize_data();
		wp_localize_script( $this->plugin_name, 'LDCIEVars', $data );

		if ( isset( $_GET['page'] ) && 'learndash-course-import-export' === rtrim( $_GET['page'] ) && isset( $_GET['tab'] ) && 'license' === $_GET['tab'] ) {
			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}
			$plugin_data = get_plugin_data( LEARNDASH_COURSE_IMPORT_EXPORT_FILE );
			$plugin_name = isset( $plugin_data['Name'] ) ? $plugin_data['Name'] : 'LearnDash Course Import Export';
			$plugin_uri  = isset( $plugin_data['PluginURI'] ) ? $plugin_data['PluginURI'] : 'https://wooninjas.com';

			wp_enqueue_script( 'ldcie-license-admin-js', plugin_dir_url( __FILE__ ) . 'js/ldcie-license-admin.js', array( 'jquery' ), $this->version, true );
			wp_localize_script( 'ldcie-license-admin-js', 'ldcie_license_obj', array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wn_ldcie_nonce' ),
				'labels'  => array(
					'activate'           => __( 'Activate', 'learndash-course-import-export' ),
					'deactivate'         => __( 'Deactivate', 'learndash-course-import-export' ),
					'activating'         => __( 'Activating...', 'learndash-course-import-export' ),
					'deactivating'       => __( 'Deactivating...', 'learndash-course-import-export' ),
					'active_heading'     => __( 'Congratulations! You are receiving automatic updates', 'learndash-course-import-export' ),
					'inactive_heading'   => __( 'License Configuration', 'learndash-course-import-export' ),
					'success_msg_status' => sprintf( __( 'Your license key has been verified and activated successfully, you will receive new features and improvements for "%s" automatically.', 'learndash-course-import-export' ), $plugin_name ),
					'info_msg_status'    => sprintf( __( '<p>Please enter the license key to keep your "%1$s" plugin updated, and receive new features and improvements automatically.</p><p>Don\'t have the license key? Click <a href="%2$s" target="_blank">here</a> to get one.</p>', 'learndash-course-import-export' ), $plugin_name, esc_url( $plugin_uri ) ),
				),
				'messages' => array(
					'empty_key' => __( 'License key is missing.', 'learndash-course-import-export' ),
				),
			) );
		}
	}

	/**
	 * Get the localized data for JavaScript.
	 *
	 * @return array Localized data.
	 */
	public function get_localize_data() {
		$data = array(
			'ajaxurl'      => esc_url( admin_url( 'admin-ajax.php' ) ),
			'debug'        => defined( 'WP_DEBUG' ) ? true : false,
			'siteURL'      => site_url(),
			'_ajax_nonce'  => wp_create_nonce( 'Learndash_Course_Import_Export' ),
			'err_msg1'     => __( 'Invalid format! Please upload XLS/XLSX/JSON/DOCX file only.', 'learndash-course-import-export' ),
			'err_msg2'     => __( 'Error occurred! Please check the format of the uploaded file.', 'learndash-course-import-export' ),
		);
		return $data;
	}

	/**
	 * Add plugin action links
	 *
	 * @param $links
	 *
	 * @return mixed
	 */
	public function plugin_action_links( $links ) {
		$settings_link = '<a href="' . admin_url('admin.php?page=' . $this->plugin_name) . '">'. __( 'Settings' ). '</a>';
		array_unshift($links, $settings_link);
		return $links;
	}

	/**
	 * Add the plugin's menu to the WordPress admin.
	 */
	public function admin_menu() {
		$options = get_option( '__ldcie_plugin_global_settings', array() );

		// Set the default required capability if not set in options.
		if ( ! isset( $options['required_capability'] ) || empty( $options['required_capability'] ) ) {
			$options['required_capability'] = 'manage_options';
		}

		add_submenu_page(
			'learndash-lms',
			__( 'Course Import/Export', 'learndash-course-import-export' ),
			__( 'Course Import/Export', 'learndash-course-import-export' ),
			$options['required_capability'],
			$this->plugin_name,
			[ $this, 'plugin_page' ]
		);

		if ( current_user_can( $options['required_capability'] ) && ! is_admin() ) {
			// Remove submenus if LD Quiz Import/Export is not active.
			if ( ! class_exists( 'WN_LD_Quiz_Import_Export' ) ) {
				remove_submenu_page( 'learndash-lms', 'edit.php?post_type=sfwd-quiz' );
				remove_submenu_page( 'learndash-lms', 'edit.php?post_type=sfwd-question' );
				remove_submenu_page( 'learndash-lms', 'edit.php?post_type=ld-exam' );
			}
			remove_submenu_page( 'learndash-lms', 'edit.php?post_type=sfwd-certificates' );
		}
	}


	/**
	 * Modify the plugin's row meta links displayed on the plugins page.
	 *
	 * @param array  $links Array of existing row meta links.
	 * @param string $file  Path to the plugin file.
	 *
	 * @return array Modified row meta links.
	 */
	public function plugin_row_meta($links, $file) {
		if ( plugin_basename( LEARNDASH_COURSE_IMPORT_EXPORT_FILE ) === $file ) {
			$row_meta = array(
				'docs'    => '<a href="' . esc_url( apply_filters( 'Learndash_Course_Import_Export_docs_url', 'https://wooninjas.com/docs/learndash-addons/learndash-course-import-export/' ) ) . '" aria-label="' . sprintf( esc_attr__( 'View %s documentation', 'learndash-course-import-export' ), $this->plugin_name ) . '" target="_blank">' . esc_html__( 'Docs', 'learndash-course-import-export' ) . '</a>',
				'support' => '<a href="' . esc_url( apply_filters( 'Learndash_Course_Import_Export_support_url', 'https://wooninjas.com/open-support-ticket/' ) ) . '" aria-label="' . esc_attr__( 'Visit premium customer support', 'learndash-course-import-export' ) . '" target="_blank">' . esc_html__( 'Premium support', 'learndash-course-import-export' ) . '</a>',
			);

			return array_merge( $links, $row_meta );
		}

		return (array) $links;
	}


	/**
	 * Display the plugin review notice on the plugin settings page.
	 */
	public function plugin_review_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! is_admin() || ! is_plugin_active( plugin_basename( LEARNDASH_COURSE_IMPORT_EXPORT_FILE ) ) ) {
			return;
		}

		$user_id                   = get_current_user_id();
		$review_dismissed_key      = $this->plugin_name . '_review_dismissed_' . $user_id;
		$review_dismissed_action_key = $this->plugin_name . '_dismiss_notice';

		if ( isset( $_GET[ $review_dismissed_action_key ] ) ) {
			set_transient( $review_dismissed_key, 1, MONTH_IN_SECONDS );
		}

		// Show review notice on plugin setting page.
		$is_settings_page = ( isset( $_GET['page'] ) && $_GET['page'] == $this->plugin_name );

		if ( $is_settings_page ) {
			$user_data        = get_userdata( get_current_user_id() );
			$review_dismissed = get_transient( $review_dismissed_key );
			$dismiss_url      = add_query_arg( $review_dismissed_action_key, 1 );

			if ( ! function_exists( 'get_plugin_data' ) ) {
				require_once ABSPATH . 'wp-admin/includes/plugin.php';
			}

			$plugin_data = get_plugin_data( LEARNDASH_COURSE_IMPORT_EXPORT_FILE );

			$message      = __( 'Hey %s, Thank you for using <strong>%s</strong>. If you find our plugin useful please take some time to leave a review <a href="%s" target="_blank">here</a>, it will really help us to grow our business.' );
			$message      = sprintf( $message, esc_html( $user_data->user_nicename ), $plugin_data['Name'], $plugin_data['PluginURI'] );
			$message_html = sprintf(
				__(
					'<div class="notice notice-info wn-review-notice" style="padding-right: 38px; position: relative;"><p>%s</p><button type="button" class="notice-dismiss" onclick="location.href=\'%s\';"><span class="screen-reader-text">%s</span></button></div>',
					'learndash-course-import-export'
				),
				$message,
				$dismiss_url,
				__( 'Dismiss this notice.', 'learndash-course-import-export' )
			);

			if ( ! $review_dismissed ) {
				echo wp_kses_post( $message_html );
			}
		}
	}


	/**
	 * Add branding to footer
	 *
	 * @param $footer_text
	 *
	 * @return mixed
	 */
	function admin_footer_text( $footer_text ) {
		if( isset( $_GET['page'] ) && ( $_GET['page'] == $this->plugin_name ) ) {
			$allowed_html = array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
				),
				'p' => array(),
			);
			echo wp_kses( __( 'Powered by <a href="http://www.wordpress.org" target="_blank">WordPress</a> | Designed &amp; Developed by <a href="https://wooninjas.com" target="_blank">WooNinjas</a></p>', 'learndash-course-import-export' ), $allowed_html );
		} else {
			return $footer_text;
		}
	}

	/**
	 * Render the plugin's main settings page.
	 */
	public function plugin_page() {
		// Determine the active tab based on user capabilities
		if ( current_user_can( 'manage_options' ) ) {
			$page_tab = isset( $_GET['tab'] ) && ! empty( $_GET['tab'] ) ? $_GET['tab'] : 'import';
		} else {
			$page_tab = isset( $_GET['tab'] ) && ! empty( $_GET['tab'] ) ? $_GET['tab'] : 'import';
		}
		?>
		<div class="wrap wn_wrap wooninjas_addon">

			<?php
			// Display any settings errors
			settings_errors();
			?>
			<div id="icon-options-general" class="icon32"></div>
			<h1 class="wooninjas_addon_main_heading"><?php echo esc_html__( 'LearnDash Course Import/Export', 'learndash-course-import-export' ); ?></h1>

			<div class="wooninjas_addon_top_nav-LDCIE">
				<?php
				// Get the sections for the navigation tabs
				$sections = $this->get_sections();
				$url      = admin_url( 'admin.php?page=' . $this->plugin_name );

				foreach ( $sections as $key => $section ) {
					$url = add_query_arg( 'tab', $key, $url );

					if ( isset( $section['action'] ) ) {
						$url = add_query_arg( 'action', $section['action'], $url );
					} else {
						remove_query_arg( 'action', $url );
					}

					if ( isset( $section['id'] ) ) {
						$url = add_query_arg( 'id', $section['id'], $url );
					} else {
						remove_query_arg( 'id', $url );
					}
					?>
					<a href="<?php echo esc_url( $url ); ?>"
					   class="nav-tab <?php echo $page_tab === $key ? 'nav-tab-active' : ''; ?>">
						<i class="dashicons dashicons-<?php echo esc_attr( $section['icon'] ); ?>" aria-hidden="true"></i>
						<?php echo esc_html( $section['title'] ); ?>
					</a>
					<?php
				}
				?>
			</div>

			<?php
			foreach ( $sections as $key => $section ) {
				if ( $page_tab === $key ) {
					include( 'partials/' . $key . '.php' );
				}
			}
			?>

		</div>
		<?php
	}


	/**
	 * Get the sections for the plugin's navigation tabs.
	 *
	 * @return array The sections array.
	 */
	private function get_sections() {
		$license_tab = array();

		$sections = array(
			'import' => array(
				'title' => sprintf( __( 'Import', 'learndash-course-import-export' ) . ' %s', learndash_get_custom_label( 'Course' ) ),
				'icon'  => 'upload',
			),
			'import_json' => array(
				'title' => __( 'Import JSON', 'learndash-course-import-export' ),
				'icon'  => 'upload',
			),
			'import_docx' => array(
				'title' => __( 'Import DOCX', 'learndash-course-import-export' ),
				'icon'  => 'upload',
			),
		);

		if ( current_user_can( 'manage_options' ) ) {

			$license_tab['settings'] = array(
				'title' => __( 'General Settings', 'learndash-course-import-export' ),
				'icon'  => 'admin-settings',
			);

			$license_tab['license'] = array(
				'title' => __( 'License', 'learndash-course-import-export' ),
				'icon'  => 'update',
			);

			// Load logs and systems information tab when logs are enabled
			$ldcie_settings = get_option( '__ldcie_plugin_global_settings', array() );

			if ( isset( $ldcie_settings['ldcie_wp_log'] ) && '1' === $ldcie_settings['ldcie_wp_log'] ) {

				$license_tab['logs'] = array(
					'title' => __( 'Debug Logs', 'learndash-course-import-export' ),
					'icon'  => 'update',
				);
				
				$license_tab['system_info'] = array(
					'title' => __( 'System Information', 'learndash-course-import-export' ),
					'icon'  => 'admin-settings',
				);

			}

		}

		// Merge the sections arrays
		return array_merge( $sections, $license_tab );
	}


	/**
	 * Save the plugin's settings.
	 */
	public function save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// Check if we are on the plugin settings page.
		if ( isset( $_REQUEST['page'] ) && 'learndash-course-import-export' === rtrim( $_REQUEST['page'] ) ) {
			// Check if the active tab is settings.
			if ( isset( $_REQUEST['tab'] ) && 'settings' === rtrim( $_REQUEST['tab'] ) ) {
				if ( ! empty( $_POST ) ) {
					$ldcie_nonce = isset( $_POST['learndash_course_import_export_nonce'] ) ? $_POST['learndash_course_import_export_nonce'] : -100;
					// Check if the nonce is valid.
					if ( ! wp_verify_nonce( $ldcie_nonce, 'learndash_course_import_export_nonce' ) ) {
						die( 'Process stopped, request could not be verified. Please contact the administrator.' );
					}
					$ldcie_settings = get_option( '__ldcie_plugin_global_settings', array() );
					$prev_schedule = isset($ldcie_settings['google_sheet_import_schedule']) ? $ldcie_settings['google_sheet_import_schedule'] : '';
					$prev_link = isset($ldcie_settings['google_sheet_import_link']) ? $ldcie_settings['google_sheet_import_link'] : '';
					$prev_doc_schedule = isset($ldcie_settings['google_doc_import_schedule']) ? $ldcie_settings['google_doc_import_schedule'] : '';
					$prev_doc_link = isset($ldcie_settings['google_doc_import_link']) ? $ldcie_settings['google_doc_import_link'] : '';
					$prev_doc_enabled = !empty($ldcie_settings['ldcie_gdi_compatibility']);
					// Save Google Sheet settings.
					$new_schedule = isset($_POST['google_sheet_import_schedule']) ? sanitize_text_field($_POST['google_sheet_import_schedule']) : '';
					$new_link = isset($_POST['google_sheet_import_link']) ? esc_url_raw($_POST['google_sheet_import_link']) : '';
					$new_doc_schedule = isset($_POST['google_doc_import_schedule']) ? sanitize_text_field($_POST['google_doc_import_schedule']) : '';
					$new_doc_link = isset($_POST['google_doc_import_link']) ? esc_url_raw($_POST['google_doc_import_link']) : '';
					if(isset($_POST['ldcie_run_import_now']) && $_POST['ldcie_run_import_now'] === 'Import Now'){
						if($new_link != ''){
							$learndash_course_import_manager = new LearnDash_Course_Import_Manager();
							$learndash_course_import_manager->ldcie_import_from_google_sheet($new_link);
						}
					} else if (isset($_POST['ldcie_run_doc_import_now'])) {
						if ($new_doc_link !== '') {
							$learndash_course_import_manager = new LearnDash_Course_Import_Manager();
							$learndash_course_import_manager->ldcie_import_from_google_doc($new_doc_link);
						}
					} else if(isset($_POST['ldcie_save_settings_options']) && $_POST['ldcie_save_settings_options'] === 'Update Settings'){
						$ldcie_settings['required_capability'] = isset( $_POST['required_capability'] ) ? $_POST['required_capability'] : 'manage_options';
						$ldcie_settings['publish_course'] = isset( $_POST['publish_course'] ) ? $_POST['publish_course'] : 'manage_options';
						$ldcie_settings['update_duplicate'] = isset( $_POST['update_duplicate'] ) ? $_POST['update_duplicate'] : '';
						$ldcie_settings['reuse_existing_featured_image'] = isset( $_POST['reuse_existing_featured_image'] ) ? $_POST['reuse_existing_featured_image'] : '';
						$ldcie_settings['ldcie_wp_log'] = isset( $_POST['ldcie_wp_log'] ) ? $_POST['ldcie_wp_log'] : '';
						$ldcie_settings['ldcie_gsi_compatibility'] = isset( $_POST['ldcie_gsi_compatibility'] ) ? (int)$_POST['ldcie_gsi_compatibility'] : '';
						$ldcie_settings['ldcie_gdi_compatibility'] = isset( $_POST['ldcie_gdi_compatibility'] ) ? (int) $_POST['ldcie_gdi_compatibility'] : '';
						// Save into settings.
						$ldcie_settings['google_sheet_import_schedule'] = $new_schedule;
						$ldcie_settings['google_sheet_import_link'] = $new_link;
						$ldcie_settings['google_doc_import_schedule'] = $new_doc_schedule;
						$ldcie_settings['google_doc_import_link'] = $new_doc_link;
						// Update ldcie global settings.
						update_option( '__ldcie_plugin_global_settings', $ldcie_settings );
						// Determine if values have changed
						$values_changed = ( $prev_schedule !== $new_schedule ) || ( $prev_link !== $new_link );
						// Only reschedule if both fields are filled AND values changed
						if ( $values_changed && intval($ldcie_settings['ldcie_gsi_compatibility']) === 1 ) {
							// Clear any existing cron
							// Get ALL scheduled events for our hook and clear them
							$crons = _get_cron_array();
							if ( is_array( $crons ) ) {
								foreach ( $crons as $timestamp => $cron ) {
									if ( isset( $cron['ldcie_google_sheet_import'] ) ) {
										foreach ( $cron['ldcie_google_sheet_import'] as $key => $event ) {
											$args = isset( $event['args'] ) ? $event['args'] : array();
											wp_unschedule_event( $timestamp, 'ldcie_google_sheet_import', $args );
										}
									}
								}
							}
							// Nuclear option to ensure everything is cleared
							wp_clear_scheduled_hook( 'ldcie_google_sheet_import' );
							// Schedule only if valid values provided
							if ( ! empty( $new_schedule ) && ! empty( $new_link ) ) {
								// Schedule cron with args (pass sheet URL)
								wp_schedule_event(
									time() + 60,           // start after 1 minute
									$new_schedule,         // schedule key
									'ldcie_google_sheet_import',  // hook
									array( $new_link )
								);
							}
						}

						$doc_values_changed = ($prev_doc_schedule !== $new_doc_schedule)
							|| ($prev_doc_link !== $new_doc_link)
							|| ($prev_doc_enabled !== !empty($ldcie_settings['ldcie_gdi_compatibility']));
						if ($doc_values_changed) {
							wp_clear_scheduled_hook('ldcie_google_doc_import');
						}

						if (
							!empty($ldcie_settings['ldcie_gdi_compatibility'])
							&& $doc_values_changed
							&& $new_doc_schedule !== ''
							&& $new_doc_link !== ''
							&& isset(wp_get_schedules()[$new_doc_schedule])
						) {
							wp_schedule_event(
								time() + MINUTE_IN_SECONDS,
								$new_doc_schedule,
								'ldcie_google_doc_import',
								array($new_doc_link)
							);
						}
					}
				}
			}
		}
	}


	/**
	 * Adds the extra capabilities to manage the courses/lessons/topics
	 *
	 * @param $all_capabilities
	 *
	 * @return $all_capabilities
	 */
	public function learndash_course_import_export_add_extra_caps( $all_capabilities, $cap, $args ) {

		$options = get_option( '__ldcie_plugin_global_settings', array() );
		
		if( isset( $options['required_capability'] ) && ! empty( trim( $options['required_capability'] ) ) && trim( $options['required_capability'] ) != 'manage_options' ) {
		
			$user = new WP_User( get_current_user_id() );
		
			if( ! in_array( 'administrator', $user->roles ) ) {
				
				$editor_role_test = trim( $options['required_capability'] );
				
				if( trim( $options['required_capability'] ) == 'publish_posts' ) {
					$editor_role_test = 'delete_others_posts';
				}

				if( array_key_exists( $options['required_capability'], $all_capabilities ) || array_key_exists( $editor_role_test, $all_capabilities )  ) {
					
					$all_capabilities[ 'read_course' ] = 1;
					$all_capabilities[ 'edit_published_courses' ] = 1;
					$all_capabilities[ 'delete_published_courses' ] = 1;
					$all_capabilities[ 'edit_courses' ] = 1;
				}
			}
		}

		return $all_capabilities;
	}

	private function get_server_information() {
		
		return array(
	        'PHP Version' 			=> phpversion(),
	        'PHP OS' 				=> PHP_OS,
	        'PHP OS Family' 		=> php_uname('s'),
	        'max_execution_time' 	=> ini_get('max_execution_time'),
	        'max_file_uploads' 		=> ini_get('max_file_uploads'),
	        'max_input_time' 		=> ini_get('max_input_time'),
	        'max_input_vars' 		=> ini_get('max_input_vars'),
	        'post_max_size' 		=> ini_get('post_max_size'),
	        'upload_max_filesize' 	=> ini_get('upload_max_filesize'),
	        'curl Version' 			=> curl_version()['version'],
	        'SSL Version' 			=> curl_version()['ssl_version'],
	        'Libz Version' 			=> curl_version()['libz_version'],
	        'Protocols' 			=> implode(', ', curl_version()['protocols']),
	        'mbstring' 				=> extension_loaded('mbstring') ? 'Yes' : 'No',
	        'WordPress Version' 	=> get_bloginfo('version'),
	        'WordPress Home URL' 	=> home_url(),
	        'WordPress Site URL' 	=> site_url(),
	        'Is Multisite' 			=> is_multisite() ? 'Yes' : 'No',
	        'Site Language' 		=> get_locale(),
	        'Object Cache' 			=> defined('WP_CACHE') && WP_CACHE ? 'Yes' : 'No',
	        'DISABLE_WP_CRON' 		=> defined('DISABLE_WP_CRON') && DISABLE_WP_CRON ? 'Yes' : 'No',
	        'WP_DEBUG' 				=> defined('WP_DEBUG') && WP_DEBUG ? 'Yes' : 'No',
	        'WP_DEBUG_DISPLAY' 		=> defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY ? 'Yes' : 'No',
	        'SCRIPT_DEBUG' 			=> defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? 'Yes' : 'No',
	        'WP_DEBUG_LOG' 			=> defined('WP_DEBUG_LOG') && WP_DEBUG_LOG ? 'Yes' : 'No',
	        'WP_PLUGIN_DIR' 		=> WP_PLUGIN_DIR,
	        'WP_MAX_MEMORY_LIMIT' 	=> WP_MAX_MEMORY_LIMIT,
	        'WP_MEMORY_LIMIT' 		=> WP_MEMORY_LIMIT,
	    );	
	}

	/**
	 * AJAX: Clear all debug logs (posts of type ldcie_wp_log).
	 */
	public function ajax_clear_debug_logs() {
		check_ajax_referer( 'ldcie_clear_logs_nonce', 'security' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'learndash-course-import-export' ) ] );
		}

		global $wpdb;

		// Permanently delete all log posts
		$log_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ldcie_wp_log'" );

		if ( empty( $log_ids ) ) {
			wp_send_json_success( [ 'message' => __( 'No logs to clear.', 'learndash-course-import-export' ) ] );
		}

		$placeholders = implode( ',', array_fill( 0, count( $log_ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->posts} WHERE ID IN ({$placeholders})", $log_ids ) );

		wp_send_json_success( [ 'message' => __( 'Logs cleared successfully.', 'learndash-course-import-export' ) ] );
	}
}
