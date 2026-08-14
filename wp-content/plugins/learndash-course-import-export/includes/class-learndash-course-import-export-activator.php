<?php

/**
 * Fired during plugin activation
 *
 * @link       https://wooninjas.com/
 * @since      1.0.0
 *
 * @package    Learndash_Course_Import_Export
 * @subpackage Learndash_Course_Import_Export/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    Learndash_Course_Import_Export
 * @subpackage Learndash_Course_Import_Export/includes
 * @author     WooNinjas <info@wooninjas.com>
 */
class Learndash_Course_Import_Export_Activator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
		$settings = get_option( '__ldcie_plugin_global_settings', array() );

		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		if ( ! array_key_exists( 'update_duplicate', $settings ) ) {
			$settings['update_duplicate'] = '1';
			update_option( '__ldcie_plugin_global_settings', $settings );
		}
	}

}
